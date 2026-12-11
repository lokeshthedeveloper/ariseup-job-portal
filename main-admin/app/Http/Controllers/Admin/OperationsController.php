<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\DatabaseBackup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class OperationsController extends Controller
{
    public function activityLogs(Request $request)
    {
        $logs = ActivityLog::with('company:id,name')
            ->when($request->filled('company_id'), fn ($q) => $q->where('company_id', (int) $request->input('company_id')))
            ->when($request->filled('action'), fn ($q) => $q->where('action', 'like', '%' . $request->string('action')->toString() . '%'))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $companies = Company::orderBy('name')->get(['id', 'name']);

        return view('admin.operations.activity-logs', compact('logs', 'companies'));
    }

    public function backups()
    {
        $backups = DatabaseBackup::with('createdByAdmin:id,name')->latest('id')->paginate(15);
        return view('admin.operations.backups', compact('backups'));
    }

    public function createBackup(Request $request)
    {
        $driver = config('database.default', 'pgsql');
        $timestamp = now()->format('Ymd_His');
        $filename = "backup_{$driver}_{$timestamp}.json";
        $relativePath = "backups/{$filename}";

        $snapshot = [
            'generated_at' => now()->toIso8601String(),
            'connection' => $driver,
            'counts' => [
                'companies' => DB::table('companies')->count(),
                'employers' => DB::table('employers')->count(),
                'employees' => DB::table('employees')->count(),
                'job_postings' => DB::table('job_postings')->count(),
                'job_applications' => DB::table('job_applications')->count(),
                'subscriptions' => DB::table('subscriptions')->count(),
                'transactions' => DB::table('transactions')->count(),
            ],
            'data' => [
                'companies' => DB::table('companies')->select(['id', 'name', 'email', 'subdomain', 'approval_status', 'subscription_plan_id'])->get()->all(),
                'subscription_plans' => DB::table('subscription_plans')->get()->all(),
            ],
        ];

        $payload = json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        Storage::disk('local')->put($relativePath, $payload ?: '{}');

        $backup = DatabaseBackup::create([
            'created_by_admin_id' => Auth::guard('admin')->id(),
            'filename' => $filename,
            'disk' => 'local',
            'file_path' => $relativePath,
            'size_bytes' => strlen((string) $payload),
            'driver' => $driver . '_snapshot',
            'status' => 'completed',
            'notes' => $request->input('notes') ?: 'Manual snapshot created via Super Admin Operations',
        ]);

        ActivityLog::record('admin.backup.created', Auth::guard('admin')->user(), $backup, null, ['filename' => $filename], $request);

        return back()->with('success', "Backup snapshot {$filename} created (" . number_format($backup->size_bytes) . ' bytes).');
    }

    public function downloadBackup(DatabaseBackup $backup)
    {
        abort_unless(Storage::disk($backup->disk)->exists($backup->file_path), 404);
        return Storage::disk($backup->disk)->download($backup->file_path, $backup->filename);
    }

    public function destroyBackup(Request $request, DatabaseBackup $backup)
    {
        if (Storage::disk($backup->disk)->exists($backup->file_path)) {
            Storage::disk($backup->disk)->delete($backup->file_path);
        }
        $backup->delete();

        ActivityLog::record('admin.backup.deleted', Auth::guard('admin')->user(), $backup, null, [], $request);

        return back()->with('success', 'Backup archive removed.');
    }
}
