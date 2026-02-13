<?php

namespace App\Http\Controllers\Api\BranchManager;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class EmployeeController extends Controller
{
    /**
     * ✅ عرض جميع الموظفين التابعين لمدير الفرع
     */
    public function index(Request $request)
    {
        $branchManager = $request->user();

        if ($branchManager->type !== 'branch-manager') {
            return response()->json(['message' => '❌ غير مصرح لك بالوصول.'], 403);
        }

        $employees = User::where('type', 'employee')
            ->where('branch_id', $branchManager->branch_id)
            ->get(['id', 'fname', 'lname', 'email', 'phone', 'department', 'position', 'salary', 'commission_salary']);

        return response()->json([
            'message' => '✅ قائمة الموظفين التابعين لك',
            'employees' => $employees
        ]);
    }

    /**
     * ✅ إضافة موظف جديد — يتم ربطه تلقائيًا بفرع مدير الفرع
     */
    public function store(Request $request)
    {
        $branchManager = $request->user();

        if ($branchManager->type !== 'branch-manager') {
            return response()->json(['message' => '❌ غير مصرح لك بإضافة موظفين.'], 403);
        }

        $data = $request->validate([
            'fname' => 'required|string|max:100',
            'lname' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'phone' => 'required|string|max:20',
            'department' => 'nullable|string|max:100',
            'position' => 'nullable|string|max:100',
            'salary' => 'required|numeric|min:0',
            'commission_salary' => 'nullable|numeric|min:0'
        ]);

        $data['password'] = Hash::make($data['password']);
        $data['type'] = 'employee';
        $data['branch_id'] = $branchManager->branch_id;
        $data['branch_manager_id'] = $branchManager->id;

        $employee = User::create($data);

        return response()->json([
            'message' => '✅ تم إضافة الموظف بنجاح.',
            'employee' => $employee
        ], 201);
    }

    /**
     * ✅ عرض موظف محدد تابع لمدير الفرع
     */
    public function show(Request $request, $id)
    {
        $branchManager = $request->user();

        if ($branchManager->type !== 'branch-manager') {
            return response()->json(['message' => '❌ غير مصرح لك بالوصول.'], 403);
        }

        $employee = User::where('id', $id)
            ->where('branch_manager_id', $branchManager->id)
            ->first();

        if (!$employee) {
            return response()->json(['message' => '❌ الموظف غير موجود أو لا يتبعك.'], 404);
        }

        return response()->json([
            'message' => '✅ تفاصيل الموظف',
            'employee' => $employee
        ]);
    }

    /**
     * ✅ تحديث بيانات موظف تابع لمدير الفرع
     */
    public function update(Request $request, $id)
{
    $branchManager = $request->user();

    if ($branchManager->type !== 'branch-manager') {
        return response()->json(['message' => '❌ غير مصرح لك بالتعديل.'], 403);
    }

    // التأكد أن الموظف تابع للمدير
    $employee = User::where('id', $id)
        ->where('branch_manager_id', $branchManager->id)
        ->first();

    if (!$employee) {
        return response()->json(['message' => '❌ الموظف غير موجود أو لا يتبعك.'], 404);
    }

    // التحقق من البيانات القادمة
    $data = $request->validate([
        'fname' => 'sometimes|string|max:100',
        'lname' => 'sometimes|string|max:100',
        'email' => 'sometimes|email|unique:users,email,' . $employee->id,
       // 'password' => 'sometimes|string|min:6',
        'phone' => 'sometimes|string|max:20',
        'department' => 'sometimes|string|max:100',
        'position' => 'sometimes|string|max:100',
        'salary' => 'sometimes|numeric|min:0',
        'commission_salary' => 'sometimes|numeric|min:0'
    ]);

    // تحديث كلمة المرور فقط إذا تم إرسالها
    if (isset($data['password'])) {
        $data['password'] = Hash::make($data['password']);
    }

    // الاحتفاظ بالـ branch و branch_manager تلقائيًا
    $data['branch_id'] = $branchManager->branch_id;
    $data['branch_manager_id'] = $branchManager->id;

    $employee->update($data);

    return response()->json([
        'message' => '✅ تم تحديث بيانات الموظف بنجاح.',
        'employee' => $employee
    ]);
}


    /**
     * ✅ حذف موظف تابع لمدير الفرع
     */
    public function destroy(Request $request, $id)
    {
        $branchManager = $request->user();

        if ($branchManager->type !== 'branch-manager') {
            return response()->json(['message' => '❌ غير مصرح لك بالحذف.'], 403);
        }

        $employee = User::where('id', $id)
            ->where('branch_manager_id', $branchManager->id)
            ->first();

        if (!$employee) {
            return response()->json(['message' => '❌ الموظف غير موجود أو لا يتبعك.'], 404);
        }

        $employee->delete();

        return response()->json(['message' => '🗑️ تم حذف الموظف بنجاح.']);
    }
}
