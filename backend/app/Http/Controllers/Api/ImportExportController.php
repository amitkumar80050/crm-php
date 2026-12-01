<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExportLog;
use App\Models\ExportTemplate;
use App\Models\ImportLog;
use App\Models\Lead;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportExportController extends Controller
{
    public function importFields(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'fields' => ['name', 'company', 'email', 'phone', 'source', 'status', 'project_value', 'notes'],
        ]);
    }

    public function uploadCsv(Request $request): JsonResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt']]);
        $file = $request->file('file');
        $rows = array_map('str_getcsv', file($file->getRealPath()));
        $headers = array_shift($rows) ?: [];

        $log = ImportLog::create([
            'user_id' => $request->user()->id,
            'module' => 'leads',
            'file_name' => $file->getClientOriginalName(),
            'file_size' => $file->getSize(),
            'file_type' => 'csv',
            'total_records' => count($rows),
            'status' => 'preview',
        ]);

        return response()->json([
            'success' => true,
            'importId' => $log->id,
            'headers' => $headers,
            'preview' => array_slice($rows, 0, 10),
        ]);
    }

    public function uploadExcel(Request $request): JsonResponse
    {
        return $this->uploadCsv($request);
    }

    public function selectSheet(Request $request): JsonResponse
    {
        return response()->json(['success' => true]);
    }

    public function importPreview(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'valid' => [], 'invalid' => []]);
    }

    public function importProcess(Request $request): JsonResponse
    {
        $rows = $request->input('rows', []);
        $imported = 0;
        foreach ($rows as $row) {
            if (!empty($row['name'])) {
                Lead::create([
                    'lead_code' => 'LD-' . strtoupper(Str::random(6)),
                    'name' => $row['name'],
                    'company' => $row['company'] ?? null,
                    'email' => $row['email'] ?? null,
                    'phone' => $row['phone'] ?? null,
                    'source' => $row['source'] ?? 'import',
                    'status' => $row['status'] ?? 'new',
                    'created_by' => $request->user()->id,
                ]);
                $imported++;
            }
        }
        return response()->json(['success' => true, 'imported' => $imported]);
    }

    public function importHistory(): JsonResponse
    {
        return response()->json(['success' => true, 'data' => ImportLog::orderByDesc('created_at')->get()]);
    }

    public function importTemplate(): StreamedResponse
    {
        return response()->streamDownload(function () {
            echo "name,company,email,phone,source,status,project_value,notes\n";
            echo "Sample Lead,Sample Co,lead@example.com,9876543210,website,new,100000,Initial note\n";
        }, 'leads-template.csv', ['Content-Type' => 'text/csv']);
    }

    public function importErrors(string $id): StreamedResponse
    {
        $log = ImportLog::with('errors')->findOrFail($id);
        return response()->streamDownload(function () use ($log) {
            echo "row,column,value,reason\n";
            foreach ($log->errors as $err) {
                echo "{$err->row_num},{$err->column_name},{$err->raw_value},{$err->reason}\n";
            }
        }, "import-{$id}-errors.csv", ['Content-Type' => 'text/csv']);
    }

    public function exportModules(): JsonResponse
    {
        return response()->json(['success' => true, 'modules' => ['leads', 'users', 'remarks', 'reminders']]);
    }

    public function exportPreview(Request $request): JsonResponse
    {
        $leads = Lead::limit(20)->get();
        return response()->json(['success' => true, 'data' => $leads, 'total' => Lead::count()]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $leads = Lead::all();
        ExportLog::create([
            'user_id' => $request->user()->id,
            'role' => $request->user()->role,
            'module' => $request->input('module', 'leads'),
            'format' => 'csv',
            'record_count' => $leads->count(),
            'status' => 'completed',
        ]);

        return response()->streamDownload(function () use ($leads) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Code', 'Name', 'Company', 'Email', 'Phone', 'Status', 'Project Value']);
            foreach ($leads as $lead) {
                fputcsv($out, [$lead->id, $lead->lead_code, $lead->name, $lead->company, $lead->email, $lead->phone, $lead->status, $lead->project_value]);
            }
            fclose($out);
        }, 'leads-export.csv', ['Content-Type' => 'text/csv']);
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        return $this->exportCsv($request);
    }

    public function exportPdf(Request $request): StreamedResponse
    {
        return $this->exportCsv($request);
    }

    public function exportHistory(): JsonResponse
    {
        return response()->json(['success' => true, 'data' => ExportLog::orderByDesc('created_at')->get()]);
    }

    public function exportTemplates(): JsonResponse
    {
        return response()->json(['success' => true, 'data' => ExportTemplate::orderByDesc('created_at')->get()]);
    }

    public function createExportTemplate(Request $request): JsonResponse
    {
        $tpl = ExportTemplate::create([
            'name' => $request->input('name'),
            'module' => $request->input('module', 'leads'),
            'columns' => $request->input('columns', []),
            'filters' => $request->input('filters', []),
            'scope' => $request->input('scope', 'all'),
            'created_by' => $request->user()->id,
        ]);
        return response()->json(['success' => true, 'data' => $tpl], 201);
    }

    public function updateExportTemplate(Request $request, string $id): JsonResponse
    {
        $tpl = ExportTemplate::findOrFail($id);
        $tpl->update($request->only(['name', 'module', 'columns', 'filters', 'scope']));
        return response()->json(['success' => true, 'data' => $tpl]);
    }

    public function deleteExportTemplate(string $id): JsonResponse
    {
        ExportTemplate::findOrFail($id)->delete();
        return response()->json(['success' => true, 'message' => 'Template deleted']);
    }
}
