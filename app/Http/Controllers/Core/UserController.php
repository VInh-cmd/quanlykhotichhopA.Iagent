<?php

namespace App\Http\Controllers\Core;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Quản lý nhân viên: thêm/sửa, đổi vai trò, khoá/mở tài khoản.
 */
class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::with(['role', 'department'])
            ->when($request->query('q'), fn ($q, $s) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$s}%")
                ->orWhere('email', 'like', "%{$s}%")
                ->orWhere('username', 'like', "%{$s}%")))
            ->when($request->query('role_id'), fn ($q, $r) => $q->where('role_id', $r))
            ->when($request->query('department_id'), fn ($q, $d) => $q->where('department_id', $d))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('core.users.index', [
            'users' => $users,
            'roles' => Role::orderBy('name')->get(),
            'departments' => Department::orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('core.users.form', $this->formData(new User(['status' => 'active'])));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        User::create($data);

        return redirect()->route('core.users.index')->with('success', 'Đã thêm nhân viên '.$data['name'].'.');
    }

    public function edit(User $user)
    {
        return view('core.users.form', $this->formData($user));
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validated($request, $user);

        if ($user->id === $request->user()->id && ($data['status'] ?? 'active') !== 'active') {
            return back()->withInput()->with('error', 'Không thể tự khoá tài khoản của chính mình.');
        }
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()->route('core.users.index')->with('success', 'Đã cập nhật '.$user->name.'.');
    }

    public function toggleStatus(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Không thể tự khoá tài khoản của chính mình.');
        }

        $user->update(['status' => $user->status === 'active' ? 'locked' : 'active']);

        return back()->with('success', $user->status === 'active'
            ? "Đã mở khoá tài khoản {$user->name}."
            : "Đã khoá tài khoản {$user->name}.");
    }

    protected function validated(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('users')->ignore($user)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'role_id' => ['required', 'exists:roles,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'manager_id' => ['nullable', 'exists:users,id', function ($attribute, $value, $fail) use ($user) {
                if ($user && (int) $value === $user->id) {
                    $fail('Quản lý trực tiếp không thể là chính nhân viên đó.');
                }
            }],
            'status' => ['required', 'in:active,locked'],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(8)],
        ], [], [
            'name' => 'họ tên', 'username' => 'tên đăng nhập', 'role_id' => 'vai trò',
            'department_id' => 'phòng ban', 'manager_id' => 'quản lý trực tiếp', 'password' => 'mật khẩu',
        ]);
    }

    protected function formData(User $user): array
    {
        return [
            'user' => $user,
            'roles' => Role::orderBy('name')->get(),
            'departments' => Department::orderBy('name')->get(),
            'managers' => User::where('status', 'active')->orderBy('name')->get(['id', 'name']),
        ];
    }
}
