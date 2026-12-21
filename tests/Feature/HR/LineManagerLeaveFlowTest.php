<?php

namespace Tests\Feature\HR;

use App\Models\ApprovalHistory;
use App\Models\ApprovalRequest;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Services\ApprovalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * Quy trình nghỉ phép: người duyệt bước 1 là QUẢN LÝ TRỰC TIẾP;
 * quản lý đang nghỉ -> chuyển lên quản lý cấp trên; sau đó HR duyệt bước cuối.
 */
class LineManagerLeaveFlowTest extends TestCase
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

    /** Quản lý trực tiếp đang nghỉ phép hôm nay. */
    private function putOnLeaveToday(User $user): void
    {
        LeaveRequest::create([
            'user_id' => $user->id,
            'leave_type' => 'annual',
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addDay()->toDateString(),
            'days' => 3,
            'status' => 'approved',
        ]);
    }

    private function submitLeave(User $staff, string $reason = 'Việc gia đình'): LeaveRequest
    {
        $day = now()->addWeeks(3)->startOfWeek()->toDateString(); // Thứ 2 tuần sau 3 tuần
        $this->actingAs($staff)->post(route('hr.leaves.store'), [
            'leave_type' => 'sick', 'start_date' => $day, 'end_date' => $day, 'reason' => $reason,
        ])->assertSessionHasNoErrors();

        return LeaveRequest::where('user_id', $staff->id)->latest('id')->firstOrFail();
    }

    private function approvalOf(LeaveRequest $leave): ApprovalRequest
    {
        return ApprovalRequest::where('reference_type', 'leave')->where('reference_id', $leave->id)->firstOrFail();
    }

    public function test_seeded_employees_have_line_managers(): void
    {
        $this->assertSame($this->user('manager')->id, $this->user('staff')->manager_id);
        $this->assertSame($this->user('approver')->id, $this->user('manager')->manager_id);
        $this->assertNull($this->user('admin')->manager_id);
    }

    public function test_line_manager_approves_then_hr_approves(): void
    {
        $staff = $this->user('staff');
        $leave = $this->submitLeave($staff);
        $approval = $this->approvalOf($leave);

        $this->assertSame(1, $approval->current_step);
        $this->assertSame($this->user('manager')->id, $approval->current_approver_id);

        // Người khác (kể cả HR, cùng vai trò quản lý) không duyệt được bước 1
        $this->actingAs($this->user('hr'))->post(route('hr.approvals.approve', $approval))->assertSessionHas('error');
        $this->actingAs($this->user('approver'))->post(route('hr.approvals.approve', $approval))->assertSessionHas('error');

        $this->actingAs($this->user('manager'))->post(route('hr.approvals.approve', $approval))->assertSessionHas('success');
        $this->assertSame(2, $approval->refresh()->current_step);
        $this->assertNull($approval->current_approver_id); // bước HR không gắn người cụ thể

        $this->actingAs($this->user('hr'))->post(route('hr.approvals.approve', $approval))->assertSessionHas('success');
        $this->assertSame('approved', $leave->refresh()->status);
    }

    public function test_request_goes_to_grand_manager_when_line_manager_is_on_leave(): void
    {
        $this->putOnLeaveToday($this->user('manager'));

        $leave = $this->submitLeave($this->user('staff'));
        $approval = $this->approvalOf($leave);

        $this->assertSame($this->user('approver')->id, $approval->current_approver_id);

        // Quản lý đang nghỉ: không duyệt được và không còn thấy trong danh sách chờ
        $this->actingAs($this->user('manager'))->post(route('hr.approvals.approve', $approval))->assertSessionHas('error');
        $this->assertSame(0, app(ApprovalService::class)->pendingFor($this->user('manager'))->count());

        $this->actingAs($this->user('approver'))->post(route('hr.approvals.approve', $approval))->assertSessionHas('success');
        $this->assertSame(2, $approval->refresh()->current_step);
    }

    public function test_pending_request_moves_to_grand_manager_when_line_manager_starts_leave(): void
    {
        $leave = $this->submitLeave($this->user('staff'));
        $approval = $this->approvalOf($leave);
        $this->assertSame($this->user('manager')->id, $approval->current_approver_id);
        $this->assertSame(1, app(ApprovalService::class)->pendingFor($this->user('manager'))->count());

        // Quản lý bắt đầu nghỉ phép khi đơn vẫn đang chờ
        $this->putOnLeaveToday($this->user('manager'));

        $this->assertSame(0, app(ApprovalService::class)->pendingFor($this->user('manager'))->count());
        $this->assertSame(1, app(ApprovalService::class)->pendingFor($this->user('approver'))->count());

        // Trang chi tiết đơn cũng đã đồng bộ và ghi lại việc chuyển người duyệt
        $this->actingAs($this->user('staff'))->get(route('hr.leaves.show', $leave))->assertOk()->assertSee('Chuyển người duyệt');
        $this->assertSame($this->user('approver')->id, $approval->refresh()->current_approver_id);
        $this->assertTrue(ApprovalHistory::where('request_id', $approval->id)->where('action', 'reassigned')->exists());

        $this->actingAs($this->user('approver'))->post(route('hr.approvals.approve', $approval))->assertSessionHas('success');
    }

    public function test_falls_back_to_admin_when_no_line_manager_is_available(): void
    {
        $this->putOnLeaveToday($this->user('manager'));
        $this->putOnLeaveToday($this->user('approver'));

        $leave = $this->submitLeave($this->user('staff'));
        $approval = $this->approvalOf($leave);

        $this->assertNull($approval->current_approver_id);
        $this->actingAs($this->user('manager'))->post(route('hr.approvals.approve', $approval))->assertSessionHas('error');

        // Chỉ Admin xử lý được
        $this->actingAs($this->user('admin'))->post(route('hr.approvals.approve', $approval))->assertSessionHas('success');
        $this->assertSame(2, $approval->refresh()->current_step);
    }

    public function test_locked_line_manager_is_skipped(): void
    {
        $this->user('manager')->update(['status' => 'locked']);

        $leave = $this->submitLeave($this->user('staff'));

        $this->assertSame($this->user('approver')->id, $this->approvalOf($leave)->current_approver_id);
    }

    public function test_employee_without_manager_goes_to_admin(): void
    {
        $this->user('staff')->update(['manager_id' => null]);

        $leave = $this->submitLeave($this->user('staff'));

        $this->assertNull($this->approvalOf($leave)->current_approver_id);
    }

    public function test_annual_leave_deducts_balance_in_leave_year(): void
    {
        $staff = $this->user('staff');
        $day = now()->addWeeks(3)->startOfWeek()->toDateString();
        $this->actingAs($staff)->post(route('hr.leaves.store'), [
            'leave_type' => 'annual', 'start_date' => $day, 'end_date' => $day, 'reason' => 'Nghỉ phép năm',
        ]);
        $leave = LeaveRequest::where('user_id', $staff->id)->firstOrFail();

        $this->actingAs($this->user('manager'))->post(route('hr.approvals.approve', $this->approvalOf($leave)));
        $this->actingAs($this->user('hr'))->post(route('hr.approvals.approve', $this->approvalOf($leave)));

        $this->assertSame('approved', $leave->refresh()->status);
        $this->assertEquals(1.0, (float) LeaveBalance::where('user_id', $staff->id)
            ->where('year', $leave->start_date->year)->value('used_days'));
    }

    public function test_admin_can_set_line_manager_but_not_self(): void
    {
        $admin = $this->user('admin');
        $staff = $this->user('staff');
        $payload = ['name' => $staff->name, 'username' => $staff->username, 'email' => $staff->email,
            'role_id' => $staff->role_id, 'status' => 'active'];

        $this->actingAs($admin)->put(route('core.users.update', $staff), $payload + ['manager_id' => $staff->id])
            ->assertSessionHasErrors('manager_id');

        $this->actingAs($admin)->put(route('core.users.update', $staff), $payload + ['manager_id' => $this->user('it')->id])
            ->assertSessionHasNoErrors();
        $this->assertSame($this->user('it')->id, $staff->refresh()->manager_id);
    }
}
