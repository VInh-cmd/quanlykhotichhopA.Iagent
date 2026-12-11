<?php

namespace Tests\Feature\Core;

use App\Models\ApprovalRequest;
use App\Models\Department;
use App\Models\LeaveRequest;
use App\Models\Role;
use App\Models\User;
use App\Models\Workflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CoreFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        Queue::fake();
    }

    private function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }

    private function leave(string $username, int $weeksAhead = 2, int $extraDays = 0): void
    {
        $start = now()->addWeeks($weeksAhead)->startOfWeek();
        $this->actingAs($this->user($username))->post(route('hr.leaves.store'), [
            'leave_type' => 'annual',
            'start_date' => $start->toDateString(),
            'end_date' => $start->copy()->addDays($extraDays)->toDateString(),
            'reason' => 'Test',
        ]);
    }

    public function test_user_management_and_locked_login(): void
    {
        $admin = $this->user('admin');
        $staffRole = Role::where('slug', 'staff')->first();

        $this->actingAs($admin)->get(route('core.users.index'))->assertOk()->assertSee('staff');
        $this->actingAs($admin)->get(route('core.users.create'))->assertOk();
        $this->actingAs($admin)->post(route('core.users.store'), [
            'name' => 'Nguyễn Văn Mới', 'username' => 'nvmoi', 'email' => 'nvmoi@smbplus.vn',
            'role_id' => $staffRole->id, 'department_id' => Department::first()->id, 'status' => 'active',
            'password' => 'matkhau123', 'password_confirmation' => 'matkhau123',
        ])->assertRedirect(route('core.users.index'));

        $new = User::where('username', 'nvmoi')->firstOrFail();
        $this->actingAs($admin)->get(route('core.users.edit', $new))->assertOk();
        $this->actingAs($admin)->post(route('core.users.toggle', $new))->assertSessionHas('success');
        $this->assertSame('locked', $new->refresh()->status);

        auth()->logout();
        $this->post('/login', ['username' => 'nvmoi', 'password' => 'matkhau123'])->assertSessionHasErrors('username');
        $this->assertGuest();

        // Không tự khoá mình
        $this->actingAs($admin)->post(route('core.users.toggle', $admin))->assertSessionHas('error');
        // Staff không vào được
        $this->actingAs($this->user('staff'))->get(route('core.users.index'))->assertForbidden();
    }

    public function test_departments_and_roles(): void
    {
        $hr = $this->user('hr');
        $this->actingAs($hr)->get(route('core.departments.index'))->assertOk();
        $this->actingAs($hr)->post(route('core.departments.store'), ['name' => 'Kế toán', 'code' => 'kt'])->assertSessionHas('success');
        $kt = Department::where('code', 'KT')->firstOrFail();
        $this->actingAs($hr)->put(route('core.departments.update', $kt), ['name' => 'Phòng Kế toán', 'code' => 'KT'])->assertSessionHas('success');
        $this->actingAs($hr)->delete(route('core.departments.destroy', $kt))->assertSessionHas('success');

        $it = Department::where('code', 'IT')->first();
        $this->actingAs($hr)->delete(route('core.departments.destroy', $it))->assertSessionHas('error');

        $this->actingAs($hr)->get(route('core.roles.index'))->assertOk();
        $staff = $this->user('staff');
        $approver = Role::where('slug', 'approver')->first();
        $this->actingAs($hr)->post(route('core.roles.assign'), ['user_id' => $staff->id, 'role_id' => $approver->id])->assertSessionHas('success');
        $this->assertSame($approver->id, $staff->refresh()->role_id);
    }

    public function test_workflow_builder_with_condition(): void
    {
        $admin = $this->user('admin');
        $wf = Workflow::where('type', 'leave')->firstOrFail();
        $manager = Role::where('slug', 'manager')->first();
        $hr = Role::where('slug', 'hr')->first();

        $this->actingAs($admin)->get(route('core.workflows.index'))->assertOk();
        $this->actingAs($admin)->get(route('core.workflows.edit', $wf))->assertOk();
        $this->actingAs($this->user('hr'))->get(route('core.workflows.index'))->assertForbidden();

        // Manager luôn duyệt; HR chỉ duyệt khi nghỉ > 2 ngày
        $this->actingAs($admin)->put(route('core.workflows.update', $wf), [
            'name' => 'Duyệt nghỉ phép', 'is_active' => 1,
            'steps' => [
                ['role_id' => $manager->id, 'field' => '', 'op' => '>', 'value' => ''],
                ['role_id' => $hr->id, 'field' => 'days', 'op' => '>', 'value' => '2'],
            ],
        ])->assertRedirect(route('core.workflows.index'));
        $this->assertSame(['field' => 'days', 'op' => '>', 'value' => 2], $wf->steps()->where('step_order', 2)->first()->condition_rule);

        // Nghỉ 1 ngày: manager duyệt là xong, bỏ qua HR
        $this->leave('staff');
        $req = ApprovalRequest::firstOrFail();
        $this->actingAs($this->user('manager'))->post(route('hr.approvals.approve', $req));
        $this->assertSame('approved', $req->refresh()->status);

        // Có đơn đang chờ -> không cho đổi bước
        $this->leave('it', 3);
        $this->actingAs($admin)->put(route('core.workflows.update', $wf), [
            'name' => 'Duyệt nghỉ phép', 'is_active' => 1,
            'steps' => [['role_id' => $hr->id]],
        ])->assertSessionHas('error');

        // Tắt luồng -> tạo đơn báo lỗi
        $this->actingAs($admin)->post(route('core.workflows.toggle', $wf));
        $this->actingAs($this->user('warehouse'))->post(route('hr.leaves.store'), [
            'leave_type' => 'annual', 'start_date' => now()->addWeeks(5)->startOfWeek()->toDateString(),
            'end_date' => now()->addWeeks(5)->startOfWeek()->toDateString(), 'reason' => 'x',
        ])->assertSessionHas('error');
        $this->assertSame(0, LeaveRequest::where('user_id', $this->user('warehouse')->id)->count());
    }

    public function test_dashboard_reports_history_export_and_api(): void
    {
        $this->leave('staff', 2, 1);
        $req = ApprovalRequest::firstOrFail();
        $this->actingAs($this->user('manager'))->post(route('hr.approvals.approve', $req));
        $this->actingAs($this->user('hr'))->post(route('hr.approvals.approve', $req));

        foreach (['admin', 'staff', 'warehouse', 'hr', 'manager'] as $u) {
            $this->actingAs($this->user($u))->get(route('dashboard'))->assertOk()->assertSee('Thống kê nhanh');
        }
        $this->actingAs($this->user('admin'))->get(route('dashboard'))->assertSee('Nhập / xuất kho 6 tháng');

        $this->actingAs($this->user('admin'))->get(route('core.reports.index'))->assertOk()->assertSee('Nghỉ phép');
        $this->actingAs($this->user('hr'))->get(route('core.reports.history'))->assertOk()->assertSee('Nghỉ phép #'.$req->reference_id);
        $this->actingAs($this->user('staff'))->get(route('core.reports.index'))->assertForbidden();

        $csv = $this->actingAs($this->user('admin'))->get(route('core.reports.export'));
        $csv->assertOk();
        $this->assertStringContainsString('Đã duyệt', $csv->streamedContent());

        $this->actingAs($this->user('staff'))->getJson(route('core.api.stats'))
            ->assertOk()
            ->assertJsonStructure(['summary' => ['pending_for_me', 'low_stock'], 'series' => ['labels', 'stock_in', 'approvals'], 'approvals', 'low_stock']);
        $this->assertSame(1, $this->actingAs($this->user('admin'))->getJson(route('core.api.stats'))->json('approvals.leave.approved'));
    }
}
