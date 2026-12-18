<?php

namespace App\Services;

use App\Exceptions\QuotaExceededException;
use App\Jobs\ImportGmailResumesJob;
use App\Models\Company;
use App\Models\CompanyUser;
use App\Models\Employer;
use App\Models\GmailConnection;
use App\Models\ImportBatch;
use App\Models\ImportItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class GmailImportService
{
    public const MINIMAL_SCOPE = 'https://www.googleapis.com/auth/gmail.readonly';

    public function __construct(
        private readonly BillingAndQuotaService $billing,
        private readonly FeatureAuthorizationService $authService,
        private readonly ResumeParserService $resumeParser,
        private readonly ResumeImportExportService $importExport,
    ) {}

    public function authorizeGmailImport(Company $company, mixed $actor = null): void
    {
        $plan = $this->billing->effectivePlanForCompany($company);
        if ($plan && ! $plan->allow_gmail_import) {
            throw new QuotaExceededException(
                'Gmail resume import is disabled by your current subscription plan.',
                'GMAIL_IMPORT_DISABLED',
                403
            );
        }

        if ($actor instanceof CompanyUser || ($actor instanceof Employer && $actor->parent_employer_id !== null)) {
            if (! $this->authService->actorCan($actor, 'employee_management.edit', $company->id)) {
                throw new QuotaExceededException(
                    'Your role does not permit Gmail resume imports.',
                    'GMAIL_IMPORT_FORBIDDEN',
                    403
                );
            }
        }
    }

    public function getOAuthUrl(Company $company, string $redirectUri, string $state): string
    {
        $clientId = (string) config('services.google.client_id', '');
        if ($clientId === '') {
            throw new InvalidArgumentException('Google OAuth client_id is not configured in services.google.');
        }

        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => self::MINIMAL_SCOPE.' https://www.googleapis.com/auth/userinfo.email',
            'access_type' => 'offline',
            'prompt' => 'consent',
            'state' => $state,
        ]);
    }

    public function exchangeOAuthCode(
        Company $company,
        mixed $actor,
        string $code,
        string $redirectUri
    ): GmailConnection {
        $this->authorizeGmailImport($company, $actor);

        $tokenRes = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'client_id' => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
            'code' => $code,
            'grant_type' => 'authorization_code',
            'redirect_uri' => $redirectUri,
        ]);

        if (! $tokenRes->successful() || ! $tokenRes->json('access_token')) {
            throw new InvalidArgumentException('Failed to authenticate with Google Gmail OAuth.');
        }

        $accessToken = (string) $tokenRes->json('access_token');
        $refreshToken = $tokenRes->json('refresh_token');
        $expiresIn = (int) $tokenRes->json('expires_in', 3600);

        $profileRes = Http::withToken($accessToken)->get('https://gmail.googleapis.com/gmail/v1/users/me/profile');
        $googleEmail = (string) ($profileRes->json('emailAddress') ?: 'connected-gmail@google.com');

        GmailConnection::where('company_id', $company->id)
            ->where('google_email', $googleEmail)
            ->update(['is_active' => false]);

        return GmailConnection::create([
            'company_id' => $company->id,
            'connected_by_type' => $actor instanceof Model ? $actor->getMorphClass() : Company::class,
            'connected_by_id' => $actor instanceof Model ? $actor->getKey() : $company->id,
            'google_email' => strtolower($googleEmail),
            'access_token_encrypted' => Crypt::encryptString($accessToken),
            'refresh_token_encrypted' => $refreshToken ? Crypt::encryptString((string) $refreshToken) : null,
            'token_expires_at' => now()->addSeconds(max(60, $expiresIn - 30)),
            'scopes' => [self::MINIMAL_SCOPE],
            'is_active' => true,
        ]);
    }

    public function refreshAccessToken(GmailConnection $connection): GmailConnection
    {
        $refreshToken = $connection->decryptRefreshToken();
        if (! $refreshToken) {
            throw new InvalidArgumentException('No Gmail refresh token stored; reconnect Gmail account.');
        }

        $res = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'client_id' => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
            'refresh_token' => $refreshToken,
            'grant_type' => 'refresh_token',
        ]);

        if (! $res->successful() || ! $res->json('access_token')) {
            throw new InvalidArgumentException('Unable to refresh Gmail OAuth token.');
        }

        $connection->update([
            'access_token_encrypted' => Crypt::encryptString((string) $res->json('access_token')),
            'token_expires_at' => now()->addSeconds(max(60, (int) $res->json('expires_in', 3600) - 30)),
        ]);

        return $connection->fresh();
    }

    public function disconnect(GmailConnection $connection): void
    {
        $token = $connection->decryptAccessToken();
        if ($token) {
            try {
                Http::asForm()->post('https://oauth2.googleapis.com/revoke', ['token' => $token]);
            } catch (\Throwable) {
                // Best-effort Google revoke
            }
        }

        $connection->update([
            'is_active' => false,
            'revoked_at' => now(),
        ]);
    }

    public function previewMessages(
        GmailConnection $connection,
        mixed $actor,
        array $filters = []
    ): ImportBatch {
        $company = $connection->company()->firstOrFail();
        $this->authorizeGmailImport($company, $actor);

        if (! $connection->is_active || $connection->revoked_at) {
            throw new InvalidArgumentException('Gmail connection is inactive or revoked.');
        }

        if ($connection->token_expires_at && $connection->token_expires_at->isPast() && $connection->refresh_token_encrypted) {
            $connection = $this->refreshAccessToken($connection);
        }

        $accessToken = (string) $connection->decryptAccessToken();

        $queryParts = ['has:attachment'];
        if (! empty($filters['date_from'])) {
            $queryParts[] = 'after:'.str_replace('-', '/', (string) $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $queryParts[] = 'before:'.str_replace('-', '/', (string) $filters['date_to']);
        }

        $params = [
            'q' => implode(' ', $queryParts),
            'maxResults' => min(50, max(5, (int) ($filters['max_results'] ?? 25))),
        ];
        if (! empty($filters['label'])) {
            $params['labelIds'] = (string) $filters['label'];
        }

        $listRes = Http::withToken($accessToken)
            ->get('https://gmail.googleapis.com/gmail/v1/users/me/messages', $params);

        if (! $listRes->successful()) {
            throw new InvalidArgumentException('Failed to list Gmail messages: '.$listRes->body());
        }

        $messages = (array) ($listRes->json('messages') ?? []);

        $batch = ImportBatch::create([
            'company_id' => $company->id,
            'batch_uuid' => (string) Str::uuid(),
            'source' => 'gmail',
            'initiator_type' => $actor instanceof Model ? $actor->getMorphClass() : Company::class,
            'initiator_id' => $actor instanceof Model ? $actor->getKey() : $company->id,
            'gmail_connection_id' => $connection->id,
            'filters' => $filters,
            'status' => 'previewed',
            'total_checked' => count($messages),
        ]);

        $eligible = 0;
        $duplicates = 0;
        $rowNum = 0;

        foreach ($messages as $m) {
            $msgId = (string) ($m['id'] ?? '');
            if ($msgId === '') {
                continue;
            }

            $msgRes = Http::withToken($accessToken)
                ->get("https://gmail.googleapis.com/gmail/v1/users/me/messages/{$msgId}", ['format' => 'full']);

            if (! $msgRes->successful()) {
                continue;
            }

            $payload = (array) $msgRes->json('payload');
            $headers = $this->extractHeaders((array) ($payload['headers'] ?? []));
            $sender = $this->parseSender($headers['from'] ?? '');
            $subject = $headers['subject'] ?? 'Resume Submission';

            $attachments = $this->extractResumeAttachments($payload);
            foreach ($attachments as $att) {
                $rowNum++;
                $extRef = $msgId.':'.$att['attachment_id'];

                $alreadyImported = ImportItem::where('company_id', $company->id)
                    ->where('external_ref', $extRef)
                    ->whereIn('status', ['imported', 'queued'])
                    ->exists();

                if ($alreadyImported) {
                    $duplicates++;
                } else {
                    $eligible++;
                }

                ImportItem::create([
                    'import_batch_id' => $batch->id,
                    'company_id' => $company->id,
                    'row_number' => $rowNum,
                    'external_ref' => $extRef,
                    'candidate_name' => $sender['name'] ?: $subject,
                    'candidate_email' => $sender['email'],
                    'headline' => $subject,
                    'resume_filename' => $att['filename'],
                    'parsed_payload' => [
                        'gmail_message_id' => $msgId,
                        'attachment_id' => $att['attachment_id'],
                        'mime_type' => $att['mime_type'],
                        'sender' => $sender,
                        'subject' => $subject,
                    ],
                    'status' => $alreadyImported ? 'duplicate' : 'preview',
                    'is_duplicate' => $alreadyImported,
                    'error_message' => $alreadyImported ? 'Attachment already imported in a prior batch.' : null,
                ]);
            }
        }

        $batch->update([
            'eligible_count' => $eligible,
            'duplicate_count' => $duplicates,
        ]);

        return $batch->fresh('items');
    }

    public function confirmAndImportGmailBatch(ImportBatch $batch, array $selectedItemIds = []): ImportBatch
    {
        if (! empty($selectedItemIds)) {
            $batch->items()
                ->where('status', 'preview')
                ->whereNotIn('id', $selectedItemIds)
                ->update(['status' => 'skipped']);

            $batch->items()
                ->where('status', 'preview')
                ->whereIn('id', $selectedItemIds)
                ->update(['status' => 'queued']);
        } else {
            $batch->items()->where('status', 'preview')->update(['status' => 'queued']);
        }

        $batch->update([
            'status' => 'queued',
            'confirmed_at' => now(),
        ]);

        ImportGmailResumesJob::dispatch($batch->id);

        return $batch->fresh('items');
    }

    public function executeGmailBatch(ImportBatch $batch): ImportBatch
    {
        $batch->update(['status' => 'processing']);
        $company = $batch->company()->firstOrFail();
        $connection = $batch->gmailConnection()->first();

        if (! $connection || ! $connection->is_active) {
            $batch->update([
                'status' => 'failed',
                'error_summary' => 'Gmail connection missing or revoked.',
            ]);

            return $batch->fresh('items');
        }

        if ($connection->token_expires_at && $connection->token_expires_at->isPast() && $connection->refresh_token_encrypted) {
            $connection = $this->refreshAccessToken($connection);
        }

        $accessToken = (string) $connection->decryptAccessToken();

        $batch->items()->where('status', 'queued')->chunkById(50, function ($items) use ($company, $accessToken) {
            foreach ($items as $item) {
                if ($item->external_ref && ImportItem::where('company_id', $company->id)
                    ->where('external_ref', $item->external_ref)
                    ->where('status', 'imported')
                    ->where('id', '!=', $item->id)
                    ->exists()) {
                    $item->update([
                        'status' => 'duplicate',
                        'is_duplicate' => true,
                        'error_message' => 'Duplicate attachment already imported earlier.',
                    ]);

                    continue;
                }

                $payload = (array) ($item->parsed_payload ?? []);
                $msgId = (string) ($payload['gmail_message_id'] ?? '');
                $attId = (string) ($payload['attachment_id'] ?? '');

                if ($msgId === '' || $attId === '') {
                    $item->update(['status' => 'failed', 'error_message' => 'Missing Gmail attachment metadata.']);

                    continue;
                }

                $res = Http::withToken($accessToken)
                    ->get("https://gmail.googleapis.com/gmail/v1/users/me/messages/{$msgId}/attachments/{$attId}");

                if (! $res->successful() || ! $res->json('data')) {
                    $item->update(['status' => 'failed', 'error_message' => 'Failed to fetch attachment from Gmail API.']);

                    continue;
                }

                $rawB64 = strtr((string) $res->json('data'), '-_', '+/');
                $binary = base64_decode($rawB64, true);
                if ($binary === false || $binary === '') {
                    $item->update(['status' => 'failed', 'error_message' => 'Empty or invalid base64 attachment payload.']);

                    continue;
                }

                $rawFilename = basename((string) ($item->resume_filename ?: 'resume.pdf'));
                $ext = strtolower(pathinfo($rawFilename, PATHINFO_EXTENSION));
                if (! in_array($ext, ['pdf', 'doc', 'docx', 'txt'], true)) {
                    $item->update(['status' => 'failed', 'error_message' => 'Unsupported or unsafe attachment file extension.']);

                    continue;
                }

                $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $rawFilename) ?: 'resume.'.$ext;
                $storagePath = "resumes/imports/{$company->id}/".Str::uuid().'_'.$safeName;
                Storage::disk('local')->put($storagePath, $binary);

                $parsed = $this->resumeParser->parseFromStorage($storagePath, (string) $item->resume_filename);

                $resolvedName = trim((string) (($parsed['first_name'] ?? '').' '.($parsed['last_name'] ?? ''))) ?: $item->candidate_name;
                $resolvedEmail = $parsed['email'] ?: $item->candidate_email;

                $item->update([
                    'candidate_name' => $resolvedName,
                    'candidate_email' => $resolvedEmail,
                    'candidate_phone' => $parsed['mobile_number'] ?: $item->candidate_phone,
                    'experience_years' => $parsed['experience_years'] ?? $item->experience_years,
                    'location_text' => $parsed['address'] ?? $item->location_text,
                    'skills_text' => ! empty($parsed['skills'])
                        ? implode(', ', array_column($parsed['skills'], 'skill_name'))
                        : $item->skills_text,
                    'resume_storage_path' => $storagePath,
                    'parsed_payload' => array_merge($payload, ['parsed_resume' => $parsed]),
                ]);

                $this->importExport->importSingleItem($company, $item->fresh(), $binary);
            }
        });

        $connection->update(['last_synced_at' => now()]);

        return $this->importExport->refreshBatchCounters($batch);
    }

    private function extractHeaders(array $rawHeaders): array
    {
        $map = [];
        foreach ($rawHeaders as $h) {
            if (! empty($h['name'])) {
                $map[strtolower((string) $h['name'])] = (string) ($h['value'] ?? '');
            }
        }

        return $map;
    }

    private function parseSender(string $from): array
    {
        if (preg_match('/^(.*)<([^>]+)>$/', trim($from), $m)) {
            return [
                'name' => trim(trim($m[1]), "\"' "),
                'email' => strtolower(trim($m[2])),
            ];
        }

        $clean = strtolower(trim($from));

        return [
            'name' => null,
            'email' => filter_var($clean, FILTER_VALIDATE_EMAIL) ? $clean : null,
        ];
    }

    private function extractResumeAttachments(array $part): array
    {
        $found = [];
        $filename = (string) ($part['filename'] ?? '');
        $body = (array) ($part['body'] ?? []);

        if ($filename !== '' && ! empty($body['attachmentId'])) {
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            if (in_array($ext, ['pdf', 'doc', 'docx', 'txt'], true)) {
                $found[] = [
                    'filename' => $filename,
                    'attachment_id' => (string) $body['attachmentId'],
                    'mime_type' => (string) ($part['mimeType'] ?? 'application/octet-stream'),
                ];
            }
        }

        foreach ((array) ($part['parts'] ?? []) as $subPart) {
            $found = array_merge($found, $this->extractResumeAttachments((array) $subPart));
        }

        return $found;
    }
}
