<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\User;
use App\Models\City;
use App\Models\Region;
use Illuminate\Http\Request;

class BranchController extends Controller
{
    /**
     * ✅ التحقق من أن المستخدم له صلاحية (مالك أو مدير منطقة)
     */
    private function authorizeAccess()
    {
        $user = auth()->user();
        if (!in_array($user->type, ['owner', 'region-manager'])) {
            abort(403, 'Access denied. Only owner or region-manager can manage branches.');
        }
    }

    /**
     * 📋 عرض جميع الفروع
     */
    public function index()
    {
        $this->authorizeAccess();

        $user = auth()->user();

        // لو مدير منطقة، يعرض فقط الفروع التابعة لمنطقته
        if ($user->type === 'region-manager') {
            $branches = Branch::with(['city', 'region', 'manager'])
                ->where('region_id', $user->region?->id)
                ->get();
        } else {
            $branches = Branch::with(['city', 'region', 'manager'])->get();
        }

        return response()->json(['branches' => $branches]);
    }

    /**
     * 🏙️ عرض قائمة المدن كـ dropdown
     */
    public function getCities()
    {
        $cities = City::select('id', 'name')->orderBy('name')->get();

        return response()->json([
            'status' => true,
            'cities' => $cities
        ]);
    }

    /**
     * ➕ إنشاء فرع جديد
     */
    public function store(Request $request)
    {
        $this->authorizeAccess();

        $user = auth()->user();

        $rules = [
            'name' => 'required|string|max:255|unique:branches,name',
            'city_id' => 'required|exists:cities,id',
            'branch_manager_id' => 'nullable|exists:users,id',
            'address' => 'required|string|max:255',
        ];

        // إذا كان المالك، يقدر يحدد region_id يدويًا
        if ($user->type === 'owner') {
            $rules['region_id'] = 'required|exists:regions,id';
            $validated = $request->validate($rules);
        } else {
            $validated = $request->validate($rules);
            // تحديد region_id تلقائيًا من منطقة المدير
            $validated['region_id'] = $user->region?->id;
        }

        $branch = Branch::create($validated);

        return response()->json([
            'message' => 'Branch created successfully',
            'branch' => $branch->load(['city', 'region', 'manager']),
            'address' => $validated['address'],
        ], 201);
    }

    /**
     * 🔍 عرض فرع معين
     */
    public function show($id)
    {
        $this->authorizeAccess();

        $user = auth()->user();
        $branch = Branch::with(['city', 'region', 'manager'])->findOrFail($id);

        // إذا كان مدير منطقة، يجب أن يكون الفرع تابع لمنطقته
        if ($user->type === 'region-manager' && $branch->region_id !== $user->region?->id) {
            return response()->json(['error' => '❌ لا يمكنك الوصول إلى هذا الفرع.'], 403);
        }

        return response()->json($branch);
    }

    /**
     * ✏️ تعديل فرع
     */
    public function update(Request $request, $id)
    {
        $this->authorizeAccess();

        $user = auth()->user();
        $branch = Branch::findOrFail($id);

        // إذا كان مدير منطقة، يجب أن يكون الفرع تابع لمنطقته
        if ($user->type === 'region-manager' && $branch->region_id !== $user->region?->id) {
            return response()->json(['error' => '❌ لا يمكنك تعديل هذا الفرع.'], 403);
        }

        $rules = [
            'name' => 'sometimes|string|max:255|unique:branches,name,' . $branch->id,
            'city_id' => 'sometimes|exists:cities,id',
            'branch_manager_id' => 'nullable|exists:users,id',
            'address' => 'sometimes|string|max:255',
        ];

        // إذا كان المالك، يقدر يعدل region_id
        if ($user->type === 'owner') {
            $rules['region_id'] = 'sometimes|exists:regions,id';
        }

        $validated = $request->validate($rules);

        // لو مدير منطقة، region_id يبقى ثابت من جدول regions
        if ($user->type === 'region-manager') {
            $validated['region_id'] = $user->region?->id;
        }

        $branch->update($validated);

        return response()->json([
            'message' => 'Branch updated successfully',
            'branch' => $branch->load(['city', 'region', 'manager']),
            'address' => $validated['address'] ?? $branch->address,
        ]);
    }

    /**
     * 🗑️ حذف فرع
     */
    public function destroy($id)
    {
        $this->authorizeAccess();

        $user = auth()->user();
        $branch = Branch::findOrFail($id);

        // إذا كان مدير منطقة، يجب أن يكون الفرع تابع لمنطقته
        if ($user->type === 'region-manager' && $branch->region_id !== $user->region?->id) {
            return response()->json(['error' => '❌ لا يمكنك حذف هذا الفرع.'], 403);
        }

        $branch->delete();

        return response()->json(['message' => 'Branch deleted successfully']);
    }
}