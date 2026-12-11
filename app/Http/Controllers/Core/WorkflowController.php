<?php

namespace App\Http\Controllers\Core;

use App\Http\Controllers\Controller;
use App\Models\ApprovalRequest;
use App\Models\Role;
use App\Models\Workflow;
use App\Models\WorkflowStep;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Workflow Builder: cấu hình các bước duyệt (vai trò + điều kiện) cho từng loại yêu cầu.
 */
class WorkflowController extends Controller
{
    /** Các trường được phép dùng trong điều kiện, theo loại workflow. */
    public const CONDITION_FIELDS = [
        'leave' => ['days' => 'Số ngày nghỉ', 'leave_type' => 'Loại nghỉ (annual/sick/unpaid)'],
        'purchase' => ['total' => 'Tổng tiền (đ)'],
        'onboarding' => [],
    ];

    public const OPERATORS = ['>' => '>', '>=' => '≥', '<' => '<', '<=' => '≤', '=' => '=', '!=' => '≠'];

    public const TYPE_LABELS = ['leave' => 'Nghỉ phép', 'purchase' => 'Mua hàng', 'onboarding' => 'Onboarding'];

    public function index()
    {
        $workflows = Workflow::with('steps.role')->orderBy('id')->get();
        $pending = ApprovalRequest::where('status', 'pending')
            ->selectRaw('workflow_id, COUNT(*) as c')->groupBy('workflow_id')->pluck('c', 'workflow_id');

        return view('core.workflows.index', compact('workflows', 'pending'));
    }

    public function edit(Workflow $workflow)
    {
        $workflow->load('steps.role');

        return view('core.workflows.edit', [
            'workflow' => $workflow,
            'roles' => Role::orderBy('id')->get(),
            'fields' => self::CONDITION_FIELDS[$workflow->type] ?? [],
            'operators' => self::OPERATORS,
            'pendingCount' => $this->pendingCount($workflow),
        ]);
    }

    public function update(Request $request, Workflow $workflow)
    {
        $fields = array_keys(self::CONDITION_FIELDS[$workflow->type] ?? []);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'is_active' => ['nullable', 'boolean'],
            'steps' => ['nullable', 'array', 'max:10'],
            'steps.*.role_id' => ['required', 'exists:roles,id'],
            'steps.*.field' => ['nullable', 'in:'.implode(',', $fields ?: ['_'])],
            'steps.*.op' => ['nullable', 'in:'.implode(',', array_keys(self::OPERATORS))],
            'steps.*.value' => ['nullable', 'string', 'max:50'],
        ], [], ['steps.*.role_id' => 'vai trò duyệt']);

        $steps = array_values($data['steps'] ?? []);
        $stepsChanged = $this->stepsSignature($workflow) !== $this->signatureFromInput($steps);

        if ($stepsChanged && $this->pendingCount($workflow) > 0) {
            return back()->withInput()->with('error',
                'Còn '.$this->pendingCount($workflow).' yêu cầu đang chờ duyệt theo luồng này. Hãy xử lý xong trước khi đổi các bước duyệt (tên và trạng thái bật/tắt vẫn đổi được).');
        }

        DB::transaction(function () use ($workflow, $data, $steps, $stepsChanged) {
            $workflow->update(['name' => $data['name'], 'is_active' => (bool) ($data['is_active'] ?? false)]);

            if (! $stepsChanged) {
                return;
            }

            $workflow->steps()->delete();
            foreach ($steps as $i => $step) {
                $rule = null;
                if (! empty($step['field']) && ($step['value'] ?? '') !== '') {
                    $value = $step['value'];
                    $rule = [
                        'field' => $step['field'],
                        'op' => $step['op'] ?? '=',
                        'value' => is_numeric($value) ? $value + 0 : $value,
                    ];
                }
                WorkflowStep::create([
                    'workflow_id' => $workflow->id,
                    'step_order' => $i + 1,
                    'role_id' => $step['role_id'],
                    'condition_rule' => $rule,
                ]);
            }
        });

        return redirect()->route('core.workflows.index')->with('success', 'Đã lưu luồng duyệt '.$workflow->name.'.');
    }

    public function toggle(Workflow $workflow)
    {
        $workflow->update(['is_active' => ! $workflow->is_active]);

        return back()->with('success', ($workflow->is_active ? 'Đã bật ' : 'Đã tắt ').'luồng '.$workflow->name.'.');
    }

    public static function describeRule(?array $rule): ?string
    {
        if (empty($rule['field'])) {
            return null;
        }
        $label = collect(self::CONDITION_FIELDS)->collapse()->get($rule['field'], $rule['field']);
        $value = is_numeric($rule['value'] ?? null) && $rule['value'] >= 1000 ? number_format($rule['value']) : ($rule['value'] ?? '');

        return 'Khi '.$label.' '.(self::OPERATORS[$rule['op'] ?? '='] ?? $rule['op']).' '.$value;
    }

    protected function pendingCount(Workflow $workflow): int
    {
        return ApprovalRequest::where('workflow_id', $workflow->id)->where('status', 'pending')->count();
    }

    protected function stepsSignature(Workflow $workflow): string
    {
        return json_encode($workflow->steps()->orderBy('step_order')->get()
            ->map(fn ($s) => [(int) $s->role_id, $s->condition_rule ?: null])->all());
    }

    protected function signatureFromInput(array $steps): string
    {
        return json_encode(array_map(function ($s) {
            $rule = null;
            if (! empty($s['field']) && ($s['value'] ?? '') !== '') {
                $rule = ['field' => $s['field'], 'op' => $s['op'] ?? '=', 'value' => is_numeric($s['value']) ? $s['value'] + 0 : $s['value']];
            }

            return [(int) $s['role_id'], $rule];
        }, $steps));
    }
}
