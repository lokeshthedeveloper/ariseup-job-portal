<?php

namespace App\Http\Controllers\Frontend;

use App\Exceptions\QuotaExceededException;
use App\Http\Controllers\Controller;
use App\Models\ExportLog;
use App\Models\GmailConnection;
use App\Models\ImportBatch;
use App\Models\ImportItem;
use App\Services\BillingAndQuotaService;
use App\Services\CompanyPortalContext;
use App\Services\GmailImportService;
use App\Services\ResumeImportExportService;
use App\Services\SpreadsheetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CompanyImportExportController extends Controller
{
    public function __construct(
        private readonly SpreadsheetService $spreadsheet,
        private readonly ResumeImportExportService $importExport,
        private readonly GmailImportService $gmailService,
        private readonly BillingAndQuotaService $billing,
    ) {}

    public function index()
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company, 403);

        $plan = $this->billing->effectivePlanForCompany($company);
        $gmailConnection = GmailConnection::where('company_id', $company->id)
            ->where('is_active', true)
            ->latest('id')
            ->first();

        $batches = ImportBatch::where('company_id', $company->id)
            ->with(['items' => fn ($q) => $q->orderBy('row_number')->limit(100)])
            ->latest('id')
            ->limit(15)
            ->get();

        $exports = ExportLog::where('company_id', $company->id)
            ->latest('id')
            ->limit(20)
            ->get();

        return view('company.imports.index', compact(
            'company',
            'plan',
            'gmailConnection',
            'batches',
            'exports'
        ));
    }

    public function downloadTemplate(Request $request)
    {
        $format = strtolower($request->query('format', 'csv')) === 'xlsx' ? 'xlsx' : 'csv';
        $headers = $this->spreadsheet->sampleTemplateHeaders();
        $rows = $this->spreadsheet->sampleTemplateRows();

        if ($format === 'xlsx') {
            $binary = $this->spreadsheet->buildXlsx($headers, $rows, 'Candidate Import Template');

            return response($binary, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="candidate-import-template.xlsx"',
            ]);
        }

        $csv = $this->spreadsheet->buildCsv($headers, $rows);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="candidate-import-template.csv"',
        ]);
    }

    public function previewSpreadsheet(Request $request)
    {
        $company = CompanyPortalContext::company();
        $actor = CompanyPortalContext::user();
        abort_if(! $company, 403);

        $request->validate([
            'file' => 'required|file|max:20480',
        ]);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, ['csv', 'xlsx', 'txt'], true)) {
            return back()->with('error', 'Please upload a valid .csv or .xlsx file.');
        }

        try {
            $batch = $this->importExport->previewSpreadsheet(
                $company,
                $actor,
                (string) $file->get(),
                $file->getClientOriginalName()
            );
        } catch (QuotaExceededException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to parse spreadsheet: '.$e->getMessage());
        }

        return back()->with(
            'success',
            "Preview ready ({$batch->total_checked} rows checked: {$batch->eligible_count} eligible, {$batch->duplicate_count} duplicates, {$batch->failed_count} invalid). Review below and confirm import."
        );
    }

    public function confirmBatch(Request $request, ImportBatch $batch)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $batch->company_id !== (int) $company->id, 404);

        if ($batch->source === 'gmail') {
            $selected = array_map('intval', (array) $request->input('selected_item_ids', []));
            $this->gmailService->confirmAndImportGmailBatch($batch, $selected);
        } else {
            $this->importExport->confirmAndQueueBatch($batch);
        }

        return back()->with('success', 'Import confirmed and processed.');
    }

    public function retryBatch(ImportBatch $batch)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $batch->company_id !== (int) $company->id, 404);

        $this->importExport->retryFailedItems($batch);

        return back()->with('success', 'Failed rows retried.');
    }

    public function retryItem(Request $request, ImportItem $item)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $item->company_id !== (int) $company->id, 404);

        $validated = $request->validate([
            'candidate_name' => 'required|string|max:180',
            'candidate_email' => 'nullable|email|max:190',
            'candidate_phone' => 'nullable|string|max:40',
        ]);

        $this->importExport->updateAndRetryItem($item, $validated);

        return back()->with('success', 'Row updated and retried.');
    }

    public function gmailRedirect()
    {
        $company = CompanyPortalContext::company();
        $actor = CompanyPortalContext::user();
        abort_if(! $company, 403);

        try {
            $this->gmailService->authorizeGmailImport($company, $actor);
            $state = Str::random(24);
            session(['gmail_oauth_state' => $state]);
            $url = $this->gmailService->getOAuthUrl($company, route('company.imports.gmail.callback'), $state);

            return redirect()->away($url);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function gmailCallback(Request $request)
    {
        $company = CompanyPortalContext::company();
        $actor = CompanyPortalContext::user();
        abort_if(! $company, 403);

        $expectedState = (string) session()->pull('gmail_oauth_state', '');
        if ($expectedState !== '' && ! hash_equals($expectedState, (string) $request->query('state', ''))) {
            return redirect()->route('company.imports.index')->with('error', 'Invalid Gmail authorization state. Please try connecting again.');
        }

        $code = (string) $request->query('code', '');
        if ($code === '') {
            return redirect()->route('company.imports.index')->with('error', 'Gmail authorization cancelled.');
        }

        try {
            $conn = $this->gmailService->exchangeOAuthCode(
                $company,
                $actor,
                $code,
                route('company.imports.gmail.callback')
            );

            return redirect()->route('company.imports.index')->with('success', "Connected Gmail: {$conn->google_email}");
        } catch (\Throwable $e) {
            return redirect()->route('company.imports.index')->with('error', $e->getMessage());
        }
    }

    public function gmailPreview(Request $request)
    {
        $company = CompanyPortalContext::company();
        $actor = CompanyPortalContext::user();
        abort_if(! $company, 403);

        $connection = GmailConnection::where('company_id', $company->id)
            ->where('is_active', true)
            ->latest('id')
            ->first();

        if (! $connection) {
            return back()->with('error', 'Connect a Gmail account first.');
        }

        $filters = $request->validate([
            'label' => 'nullable|string|max:60',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
            'max_results' => 'nullable|integer|min:5|max:50',
        ]);

        try {
            $batch = $this->gmailService->previewMessages($connection, $actor, $filters);

            return back()->with(
                'success',
                "Gmail preview ready ({$batch->total_checked} emails scanned, {$batch->eligible_count} eligible resumes, {$batch->duplicate_count} duplicates)."
            );
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function gmailDisconnect(GmailConnection $connection)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $connection->company_id !== (int) $company->id, 404);

        $this->gmailService->disconnect($connection);

        return back()->with('success', 'Gmail account disconnected and OAuth token revoked.');
    }

    public function exportCandidates(Request $request)
    {
        $company = CompanyPortalContext::company();
        $actor = CompanyPortalContext::user();
        abort_if(! $company, 403);

        $validated = $request->validate([
            'format' => 'required|in:csv,xlsx',
            'approval_status' => 'nullable|in:pending,approved,rejected,suspended',
            'q' => 'nullable|string|max:120',
        ]);

        try {
            $log = $this->importExport->queueExport(
                $company,
                $actor,
                array_filter([
                    'approval_status' => $validated['approval_status'] ?? null,
                    'q' => $validated['q'] ?? null,
                ]),
                $validated['format']
            );

            return back()->with('success', "Export #{$log->id} ({$log->record_count} records) completed.");
        } catch (QuotaExceededException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function downloadExport(ExportLog $exportLog)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company || (int) $exportLog->company_id !== (int) $company->id, 404);

        try {
            $this->importExport->authorizeExport($company, CompanyPortalContext::user());
        } catch (QuotaExceededException $e) {
            abort(403, $e->getMessage());
        }

        abort_if(! $exportLog->file_path || ! Storage::disk('local')->exists($exportLog->file_path), 404);

        return Storage::disk('local')->download(
            $exportLog->file_path,
            'candidates-export-'.$exportLog->id.'.'.$exportLog->format
        );
    }

    public function updateExportSettings(Request $request)
    {
        $company = CompanyPortalContext::company();
        abort_if(! $company, 403);

        $validated = $request->validate([
            'allow_candidate_export' => 'nullable|boolean',
            'mask_exported_contacts' => 'nullable|boolean',
            'max_monthly_exports' => 'nullable|integer|min:1',
        ]);

        $company->update([
            'allow_candidate_export' => $request->boolean('allow_candidate_export'),
            'mask_exported_contacts' => $request->boolean('mask_exported_contacts'),
            'max_monthly_exports' => $validated['max_monthly_exports'] ?? null,
        ]);

        return back()->with('success', 'Company candidate export settings updated.');
    }
}
