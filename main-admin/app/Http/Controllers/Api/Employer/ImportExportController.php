<?php

namespace App\Http\Controllers\Api\Employer;

use App\Exceptions\QuotaExceededException;
use App\Http\Controllers\Controller;
use App\Models\ExportLog;
use App\Models\GmailConnection;
use App\Models\ImportBatch;
use App\Models\ImportItem;
use App\Services\GmailImportService;
use App\Services\ResumeImportExportService;
use App\Services\SpreadsheetService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImportExportController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly SpreadsheetService $spreadsheet,
        private readonly ResumeImportExportService $importExport,
        private readonly GmailImportService $gmailService,
    ) {
    }

    public function template(Request $request)
    {
        $format = strtolower((string) $request->query('format', 'csv')) === 'xlsx' ? 'xlsx' : 'csv';
        $headers = $this->spreadsheet->sampleTemplateHeaders();
        $rows = $this->spreadsheet->sampleTemplateRows();

        if ($format === 'xlsx') {
            return response($this->spreadsheet->buildXlsx($headers, $rows), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="candidate-import-template.xlsx"',
            ]);
        }

        return response($this->spreadsheet->buildCsv($headers, $rows), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="candidate-import-template.csv"',
        ]);
    }

    public function batches(): JsonResponse
    {
        $company = $this->tenantContext->company();

        $batches = ImportBatch::where('company_id', $company->id)
            ->with('items')
            ->latest('id')
            ->paginate(15);

        return response()->json(['success' => true, 'data' => $batches]);
    }

    public function previewSpreadsheet(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        $employer = $request->user();

        $request->validate([
            'file' => 'required|file|max:20480',
        ]);

        $file = $request->file('file');

        try {
            $batch = $this->importExport->previewSpreadsheet(
                $company,
                $employer,
                (string) $file->get(),
                $file->getClientOriginalName()
            );

            return response()->json(['success' => true, 'data' => $batch], 201);
        } catch (QuotaExceededException $e) {
            return response()->json(['success' => false, 'code' => $e->errorCode, 'message' => $e->getMessage()], $e->statusCode);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function confirmBatch(Request $request, int $batchId): JsonResponse
    {
        $company = $this->tenantContext->company();
        $batch = ImportBatch::where('company_id', $company->id)->findOrFail($batchId);

        try {
            if ($batch->source === 'gmail') {
                $this->gmailService->authorizeGmailImport($company, $request->user());
                $selected = array_map('intval', (array) $request->input('selected_item_ids', []));
                $updated = $this->gmailService->confirmAndImportGmailBatch($batch, $selected);
            } else {
                $this->importExport->authorizeCsvImport($company, $request->user());
                $updated = $this->importExport->confirmAndQueueBatch($batch);
            }

            return response()->json(['success' => true, 'data' => $updated]);
        } catch (QuotaExceededException $e) {
            return response()->json(['success' => false, 'code' => $e->errorCode, 'message' => $e->getMessage()], $e->statusCode);
        }
    }

    public function retryBatch(Request $request, int $batchId): JsonResponse
    {
        $company = $this->tenantContext->company();
        $batch = ImportBatch::where('company_id', $company->id)->findOrFail($batchId);

        $itemIds = array_map('intval', (array) $request->input('item_ids', []));
        $updated = $this->importExport->retryFailedItems($batch, $itemIds);

        return response()->json(['success' => true, 'data' => $updated]);
    }

    public function retryItem(Request $request, int $itemId): JsonResponse
    {
        $company = $this->tenantContext->company();
        $item = ImportItem::where('company_id', $company->id)->findOrFail($itemId);

        $validated = $request->validate([
            'candidate_name' => 'required|string|max:180',
            'candidate_email' => 'nullable|email|max:190',
            'candidate_phone' => 'nullable|string|max:40',
        ]);

        $updated = $this->importExport->updateAndRetryItem($item, $validated);

        return response()->json(['success' => true, 'data' => $updated]);
    }

    public function gmailStatus(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        $connection = GmailConnection::where('company_id', $company->id)->where('is_active', true)->latest('id')->first();

        return response()->json([
            'success' => true,
            'data' => [
                'connected' => (bool) $connection,
                'connection' => $connection,
            ],
        ]);
    }

    public function gmailOAuthUrl(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        $employer = $request->user();

        try {
            $this->gmailService->authorizeGmailImport($company, $employer);
            $redirectUri = (string) ($request->query('redirect_uri') ?: config('services.google.redirect') ?: url('/company/imports/gmail/callback'));
            $url = $this->gmailService->getOAuthUrl($company, $redirectUri, Str::random(24));

            return response()->json(['success' => true, 'data' => ['url' => $url]]);
        } catch (QuotaExceededException $e) {
            return response()->json(['success' => false, 'code' => $e->errorCode, 'message' => $e->getMessage()], $e->statusCode);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function gmailCallback(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        $employer = $request->user();

        $validated = $request->validate([
            'code' => 'required|string',
            'redirect_uri' => 'nullable|url',
        ]);

        try {
            $redirectUri = (string) ($validated['redirect_uri'] ?? config('services.google.redirect') ?? url('/company/imports/gmail/callback'));
            $conn = $this->gmailService->exchangeOAuthCode($company, $employer, $validated['code'], $redirectUri);

            return response()->json(['success' => true, 'data' => $conn], 201);
        } catch (QuotaExceededException $e) {
            return response()->json(['success' => false, 'code' => $e->errorCode, 'message' => $e->getMessage()], $e->statusCode);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function gmailDisconnect(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        $connection = GmailConnection::where('company_id', $company->id)->where('is_active', true)->latest('id')->first();

        if ($connection) {
            $this->gmailService->disconnect($connection);
        }

        return response()->json(['success' => true, 'message' => 'Gmail account disconnected.']);
    }

    public function gmailPreview(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        $employer = $request->user();

        $connection = GmailConnection::where('company_id', $company->id)->where('is_active', true)->latest('id')->first();
        if (!$connection) {
            return response()->json(['success' => false, 'message' => 'No active Gmail connection found.'], 422);
        }

        $filters = $request->validate([
            'label' => 'nullable|string|max:60',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
            'max_results' => 'nullable|integer|min:5|max:50',
        ]);

        try {
            $batch = $this->gmailService->previewMessages($connection, $employer, $filters);

            return response()->json(['success' => true, 'data' => $batch], 201);
        } catch (QuotaExceededException $e) {
            return response()->json(['success' => false, 'code' => $e->errorCode, 'message' => $e->getMessage()], $e->statusCode);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function exports(): JsonResponse
    {
        $company = $this->tenantContext->company();

        $logs = ExportLog::where('company_id', $company->id)
            ->latest('id')
            ->paginate(15);

        return response()->json(['success' => true, 'data' => $logs]);
    }

    public function exportCandidates(Request $request): JsonResponse
    {
        $company = $this->tenantContext->company();
        $employer = $request->user();

        $validated = $request->validate([
            'format' => 'required|in:csv,xlsx',
            'approval_status' => 'nullable|in:pending,approved,rejected,suspended',
            'q' => 'nullable|string|max:120',
        ]);

        try {
            $log = $this->importExport->queueExport(
                $company,
                $employer,
                array_filter([
                    'approval_status' => $validated['approval_status'] ?? null,
                    'q' => $validated['q'] ?? null,
                ]),
                $validated['format']
            );

            return response()->json(['success' => true, 'data' => $log], 201);
        } catch (QuotaExceededException $e) {
            return response()->json(['success' => false, 'code' => $e->errorCode, 'message' => $e->getMessage()], $e->statusCode);
        }
    }

    public function downloadExport(Request $request, int $exportLogId)
    {
        $company = $this->tenantContext->company();
        $log = ExportLog::where('company_id', $company->id)->findOrFail($exportLogId);

        try {
            $this->importExport->authorizeExport($company, $request->user());
        } catch (QuotaExceededException $e) {
            return response()->json(['success' => false, 'code' => $e->errorCode, 'message' => $e->getMessage()], $e->statusCode);
        }

        if (!$log->file_path || !Storage::disk('local')->exists($log->file_path)) {
            return response()->json(['success' => false, 'message' => 'Export file unavailable.'], 404);
        }

        return Storage::disk('local')->download(
            $log->file_path,
            'candidates-export-' . $log->id . '.' . $log->format
        );
    }
}
