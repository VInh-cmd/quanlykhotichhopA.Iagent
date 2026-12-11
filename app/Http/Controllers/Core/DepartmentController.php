<?php

namespace App\Http\Controllers\Core;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DepartmentController extends Controller
{
    public function index()
    {
        return view('core.departments.index', [
            'departments' => Department::with('manager')->withCount('users')->orderBy('name')->get(),
            'managers' => User::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request)
    {
        Department::create($this->validated($request));

        return back()->with('success', 'Đã thêm phòng ban.');
    }

    public function update(Request $request, Department $department)
    {
        $department->update($this->validated($request, $department));

        return back()->with('success', 'Đã cập nhật phòng ban '.$department->name.'.');
    }

    public function destroy(Department $department)
    {
        if ($department->users()->exists()) {
            return back()->with('error', 'Phòng ban còn nhân viên, hãy chuyển nhân viên sang phòng khác trước.');
        }

        $department->delete();

        return back()->with('success', 'Đã xoá phòng ban.');
    }

    protected function validated(Request $request, ?Department $department = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:20', 'alpha_dash', Rule::unique('departments')->ignore($department)],
            'manager_id' => ['nullable', 'exists:users,id'],
        ], [], ['name' => 'tên phòng ban', 'code' => 'mã phòng ban', 'manager_id' => 'trưởng phòng']);
        $data['code'] = strtoupper($data['code']);

        return $data;
    }
}
