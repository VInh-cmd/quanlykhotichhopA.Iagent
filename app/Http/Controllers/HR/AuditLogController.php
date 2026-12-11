<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\AiLog;
use App\Models\AuditLog;
use App\Services\AI\AIService;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $logs = AuditLog::with('user')
            ->when($request->query('table'), fn ($q, $t) => $q->where('target_table', $t))
            ->when($request->query('event'), fn ($q, $e) => $q->where('event', $e))
            ->when($request->query('from'), fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->query('to'), fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        $tables = AuditLog::query()->distinct()->orderBy('target_table')->pluck('target_table');

        return view('hr.audit-logs.index', compact('logs', 'tables'));
    }

    public function aiLogs(Request $request)
    {
        $logs = AiLog::query()
            ->when($request->query('agent'), fn ($q, $a) => $q->where('agent_name', $a))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('hr.audit-logs.ai', ['logs' => $logs, 'agents' => array_keys(AIService::AGENTS)]);
    }

    /** Chạy lại AI Agent cho 1 bản ghi. */
    public function rerunAi(Request $request, AIService $ai)
    {
        $data = $request->validate([
            'agent' => ['required', 'in:'.implode(',', array_keys(AIService::AGENTS))],
            'reference_type' => ['required', 'in:leave,onboarding,purchase'],
            'reference_id' => ['required', 'integer'],
        ]);

        $ai->analyze($data['agent'], $data['reference_type'], (int) $data['reference_id']);

        return back()->with('success', 'Đã gửi yêu cầu phân tích lại. Tải lại trang sau vài giây.');
    }
}
