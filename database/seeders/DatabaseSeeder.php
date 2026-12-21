<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Department;
use App\Models\LeaveBalance;
use App\Models\Product;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowStep;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed 8 Roles
        $roles = [
            ['name' => 'Quản trị hệ thống', 'slug' => 'admin', 'description' => 'Cấu hình vai trò, workflow và nhật ký hệ thống'],
            ['name' => 'Nhân viên', 'slug' => 'staff', 'description' => 'Tạo đơn nghỉ phép, nộp hồ sơ onboarding'],
            ['name' => 'Quản lý trực tiếp', 'slug' => 'manager', 'description' => 'Duyệt đơn nghỉ, xác nhận việc bộ phận'],
            ['name' => 'Bộ phận Nhân sự', 'slug' => 'hr', 'description' => 'Quản lý hồ sơ, checklist, chính sách phép'],
            ['name' => 'Bộ phận IT', 'slug' => 'it', 'description' => 'Cấp tài khoản, thiết bị, quyền truy cập'],
            ['name' => 'Bộ phận Kho', 'slug' => 'warehouse', 'description' => 'Theo dõi tồn kho, nhập/xuất, tạo đề xuất mua hàng'],
            ['name' => 'Mua hàng / Kế toán', 'slug' => 'procurement', 'description' => 'Kiểm tra báo giá, ngân sách, chứng từ'],
            ['name' => 'Cấp phê duyệt', 'slug' => 'approver', 'description' => 'Phê duyệt yêu cầu theo hạn mức thẩm quyền'],
        ];

        $roleMap = [];
        foreach ($roles as $r) {
            $roleMap[$r['slug']] = Role::updateOrCreate(['slug' => $r['slug']], $r);
        }

        // 2. Seed Departments
        $deptIT = Department::updateOrCreate(['code' => 'IT'], ['name' => 'Phòng Công nghệ thông tin']);
        $deptHR = Department::updateOrCreate(['code' => 'HR'], ['name' => 'Phòng Nhân sự']);
        $deptWH = Department::updateOrCreate(['code' => 'WH'], ['name' => 'Bộ phận Kho & Mua hàng']);

        // 3. Seed 8 Test Users (Password: password)
        $users = [
            ['name' => 'Admin Hệ Thống', 'username' => 'admin', 'email' => 'admin@smbplus.vn', 'role' => 'admin', 'dept' => $deptIT->id],
            ['name' => 'Nhân Viên Test', 'username' => 'staff', 'email' => 'staff@smbplus.vn', 'role' => 'staff', 'dept' => $deptIT->id],
            ['name' => 'Quản Lý Trực Tiếp', 'username' => 'manager', 'email' => 'manager@smbplus.vn', 'role' => 'manager', 'dept' => $deptIT->id],
            ['name' => 'Nhân Sự HR', 'username' => 'hr', 'email' => 'hr@smbplus.vn', 'role' => 'hr', 'dept' => $deptHR->id],
            ['name' => 'Kỹ Thuật IT', 'username' => 'it', 'email' => 'it@smbplus.vn', 'role' => 'it', 'dept' => $deptIT->id],
            ['name' => 'Thủ Kho', 'username' => 'warehouse', 'email' => 'warehouse@smbplus.vn', 'role' => 'warehouse', 'dept' => $deptWH->id],
            ['name' => 'Mua Hàng Kế Toán', 'username' => 'procurement', 'email' => 'procurement@smbplus.vn', 'role' => 'procurement', 'dept' => $deptWH->id],
            ['name' => 'Ban Giám Đốc', 'username' => 'approver', 'email' => 'approver@smbplus.vn', 'role' => 'approver', 'dept' => $deptIT->id],
        ];

        foreach ($users as $u) {
            $user = User::updateOrCreate(
                ['email' => $u['email']],
                [
                    'name' => $u['name'],
                    'username' => $u['username'],
                    'password' => Hash::make('password'),
                    'role_id' => $roleMap[$u['role']]->id,
                    'department_id' => $u['dept'],
                    'status' => 'active',
                ]
            );

            LeaveBalance::updateOrCreate(
                ['user_id' => $user->id, 'year' => (int) date('Y')],
                ['total_days' => 12, 'used_days' => 0]
            );
        }

        // Quản lý trực tiếp (line manager): mỗi nhân viên đều có 1 người quản lý.
        // Chuỗi: staff -> manager -> approver (Ban Giám đốc, cấp cao nhất trong dữ liệu demo).
        $lineManagers = [
            'staff' => 'manager',
            'manager' => 'approver',
            'hr' => 'approver',
            'it' => 'approver',
            'warehouse' => 'approver',
            'procurement' => 'approver',
        ];
        foreach ($lineManagers as $employee => $manager) {
            User::where('username', $employee)->update([
                'manager_id' => User::where('username', $manager)->value('id'),
            ]);
        }

        // 4. Seed 3 Default Workflows
        $wfLeave = Workflow::updateOrCreate(['type' => 'leave'], ['name' => 'Quy trình Xin nghỉ phép', 'is_active' => true]);
        WorkflowStep::updateOrCreate(['workflow_id' => $wfLeave->id, 'step_order' => 1], ['role_id' => $roleMap['manager']->id]);
        WorkflowStep::updateOrCreate(['workflow_id' => $wfLeave->id, 'step_order' => 2], ['role_id' => $roleMap['hr']->id]);

        $wfPurchase = Workflow::updateOrCreate(['type' => 'purchase'], ['name' => 'Quy trình Phê duyệt mua hàng', 'is_active' => true]);
        WorkflowStep::updateOrCreate(['workflow_id' => $wfPurchase->id, 'step_order' => 1], ['role_id' => $roleMap['procurement']->id]);
        WorkflowStep::updateOrCreate(['workflow_id' => $wfPurchase->id, 'step_order' => 2], ['role_id' => $roleMap['approver']->id]);

        Workflow::updateOrCreate(['type' => 'onboarding'], ['name' => 'Quy trình Onboarding nhân viên mới', 'is_active' => true]);

        // 5. Seed Warehouse Sample Data (for DEV 1)
        $unitCai = Unit::updateOrCreate(['name' => 'Cái'], ['symbol' => 'Cái']);
        $unitHop = Unit::updateOrCreate(['name' => 'Hộp'], ['symbol' => 'Hộp']);

        $catIT = Category::updateOrCreate(['slug' => 'thiet-bi-it'], ['name' => 'Thiết bị IT']);
        $catOffice = Category::updateOrCreate(['slug' => 'van-phong-pham'], ['name' => 'Văn phòng phẩm']);

        Supplier::updateOrCreate(
            ['email' => 'sales@phongvu-demo.vn'],
            [
                'name' => 'Công ty Thiết bị Tin học Demo',
                'contact_person' => 'Nguyễn Văn A',
                'phone' => '02812345678',
                'address' => 'TP. Hồ Chí Minh',
            ]
        );

        Product::updateOrCreate(
            ['sku' => 'LAP-001'],
            [
                'category_id' => $catIT->id,
                'unit_id' => $unitCai->id,
                'name' => 'Laptop Dell Latitude 5430',
                'purchase_price' => 18000000,
                'selling_price' => 18000000,
                'quantity' => 5,
                'min_stock' => 2,
                'is_active' => true,
            ]
        );

        Product::updateOrCreate(
            ['sku' => 'VPP-001'],
            [
                'category_id' => $catOffice->id,
                'unit_id' => $unitHop->id,
                'name' => 'Giấy in A4 Double A',
                'purchase_price' => 85000,
                'selling_price' => 85000,
                'quantity' => 3,
                'min_stock' => 5, // Low stock sample for alert testing
                'is_active' => true,
            ]
        );
    }
}
