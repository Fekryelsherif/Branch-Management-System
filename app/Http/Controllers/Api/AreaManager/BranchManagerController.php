<?php

namespace App\Http\Controllers\Api\AreaManager;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class BranchManagerController extends Controller
{
    /**
     * ✅ عرض جميع مديري الفروع
     */
    public function index()
    {
        $authUser = auth()->user();

        $query = User::where('type', 'branch-manager')->with('managedBranch');

        // لو مدير منطقة، عرض فقط مديري الفروع التابعة لمنطقته
        if ($authUser->type === 'region-manager') {
            $regionId = $authUser->region?->id;
            $query->whereHas('managedBranch', function($q) use ($regionId) {
                $q->where('region_id', $regionId);
            });
        }

        $managers = $query->get();

        return response()->json([
            'status' => true,
            'data' => $managers
        ]);
    }

    /**
     * ✅ إنشاء مدير فرع جديد (مسموح للمالك أو مدير المنطقة فقط)
     */
    public function store(Request $request)
    {
        $authUser = auth()->user();

        if (!in_array($authUser->type, ['owner', 'region-manager'])) {
            return response()->json(['message' => '❌ غير مصرح لك بإنشاء مدير فرع.'], 403);
        }

        $rules = [
            'fname' => 'required|string|max:100',
            'lname' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'phone' => 'required|string|max:20',
            'salary' => 'required|numeric|min:0',
            'department' => 'required|string|max:100',
            'position' => 'required|string|max:100',
            'branch_id' => 'required|exists:branches,id',
        ];

        // المالك يحدد region_id، مدير المنطقة لا
        if ($authUser->type === 'owner') {
            $rules['region_id'] = 'required|exists:regions,id';
        }

        $validated = $request->validate($rules);

        // تحديد region_id تلقائيًا إذا كان مدير المنطقة
        if ($authUser->type === 'region-manager') {
            $validated['region_id'] = $authUser->region?->id;
        }

        $manager = User::create([
            ...$validated,
            'password' => Hash::make($validated['password']),
            'type' => 'branch-manager',
        ]);

        // ربط الفرع بمدير الفرع
        $branch = Branch::find($validated['branch_id']);
        $branch->update([
            'branch_manager_id' => $manager->id,
            'region_id' => $validated['region_id'], // تأكد أن الفرع مرتبط بالمنطقة الصحيحة
        ]);

        return response()->json([
            'message' => '✅ تم إنشاء مدير الفرع بنجاح.',
            'manager' => $manager,
            'branch' => $branch
        ], 201);
    }

    /**
     * ✅ عرض مدير فرع محدد
     */
    public function show($id)
    {
        $authUser = auth()->user();

        $manager = User::where('type', 'branch-manager')
            ->with('managedBranch')
            ->findOrFail($id);

        // لو مدير منطقة، يجب أن يكون مدير الفرع تابع لمنطقته
        if ($authUser->type === 'region-manager' && $manager->managedBranch?->region_id !== $authUser->region?->id) {
            return response()->json(['error' => '❌ لا يمكنك الوصول إلى هذا المدير.'], 403);
        }

        return response()->json([
            'status' => true,
            'data' => $manager
        ]);
    }

    /**
     * ✅ تحديث بيانات مدير فرع
     */
    public function update(Request $request, $id)
    {
        $authUser = auth()->user();

        if (!in_array($authUser->type, ['owner', 'region-manager'])) {
            return response()->json(['message' => '❌ غير مصرح لك بتحديث بيانات مدير الفرع.'], 403);
        }

        $manager = User::where('type', 'branch-manager')->findOrFail($id);

        // لو مدير منطقة، يجب أن يكون المدير تابع لمنطقته
        if ($authUser->type === 'region-manager' && $manager->managedBranch?->region_id !== $authUser->region?->id) {
            return response()->json(['error' => '❌ لا يمكنك تعديل هذا المدير.'], 403);
        }

        $rules = [
            'fname' => 'sometimes|string|max:100',
            'lname' => 'sometimes|string|max:100',
            'email' => 'sometimes|email|unique:users,email,' . $manager->id,
            'phone' => 'sometimes|string|max:20',
            'address' => 'nullable|string|max:255',
            'salary' => 'sometimes|numeric|min:0',
            'department' => 'sometimes|string|max:100',
            'position' => 'sometimes|string|max:100',
            'branch_id' => 'sometimes|exists:branches,id',
        ];

        // المالك يمكنه تعديل region_id
        if ($authUser->type === 'owner') {
            $rules['region_id'] = 'sometimes|exists:regions,id';
        }

        $validated = $request->validate($rules);

        // لو مدير منطقة، region_id يبقى ثابت من جدول regions
        if ($authUser->type === 'region-manager') {
            $validated['region_id'] = $authUser->region?->id;
        }

        $manager->update($validated);

        // تحديث الفرع وربطه بالمدير الجديد
        if (isset($validated['branch_id'])) {
            $branch = Branch::find($validated['branch_id']);
            $branch->update([
                'branch_manager_id' => $manager->id,
                'region_id' => $validated['region_id'] ?? $branch->region_id
            ]);
        }

        return response()->json([
            'message' => '✅ تم تحديث بيانات مدير الفرع بنجاح.',
            'manager' => $manager
        ]);
    }

    /**
     * ✅ حذف مدير فرع (مسموح للمالك أو مدير المنطقة فقط)
     */
    public function destroy($id)
    {
        $authUser = auth()->user();

        if (!in_array($authUser->type, ['owner', 'region-manager'])) {
            return response()->json(['message' => '❌ غير مصرح لك بحذف مدير الفرع.'], 403);
        }

        $manager = User::where('type', 'branch-manager')->findOrFail($id);

        // لو مدير منطقة، يجب أن يكون المدير تابع لمنطقته
        if ($authUser->type === 'region-manager' && $manager->managedBranch?->region_id !== $authUser->region?->id) {
            return response()->json(['error' => '❌ لا يمكنك حذف هذا المدير.'], 403);
        }

        // إزالة الربط بالفرع
        Branch::where('branch_manager_id', $manager->id)
            ->update(['branch_manager_id' => null]);

        $manager->delete();

        return response()->json(['message' => '🗑️ تم حذف مدير الفرع بنجاح.']);
    }
}