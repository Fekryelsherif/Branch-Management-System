<?php

namespace App\Http\Controllers\Api\AreaManager;

use App\Http\Controllers\Controller;
use App\Models\Target;
use App\Models\Service;
use Illuminate\Http\Request;

class RegionTargetController extends Controller
{
    private array $availableServices = [];

    private function serviceName(int $id): string
    {
        if ($this->availableServices === []) {
            $this->availableServices = Service::pluck('name', 'id')->toArray();
        }

        return $this->availableServices[$id] ?? 'غير معروف';
    }

    /**
     * 🧾 عرض جميع التارجتات الخاصة بالمستخدم
     */
    public function index(Request $request)
    {
        $user = $request->user();

        // ✅ السماح فقط للمالك أو مدير المنطقة
        if (!in_array($user->type, ['owner', 'region-manager'])) {
            return response()->json(['message' => '❌ غير مصرح لك بعرض التارجتات.'], 403);
        }

        // ✅ بناء الاستعلام حسب نوع المستخدم
        $query = Target::with('branch')->latest();

        if ($user->type === 'region-manager') {
            $query->where('region_manager_id', $user->id);
        }

        $targets = $query->get()->map(fn($target) => [
            'id' => $target->id,
            'branch' => $target->branch->name ?? 'غير معروف',
            'region_manager_id' => $target->region_manager_id,
            'target_services' => $target->target_services,
            'achieved_services' => $target->achieved_services,
            'progress' => $target->progress,
            'status' => $target->status,
            'start_date' => $target->start_date,
            'end_date' => $target->end_date,
            'service_distribution' => json_decode($target->service_distribution, true) ?? [],
        ]);

        return response()->json([
            'message' => '✅ تم عرض التارجتات بنجاح.',
            'targets' => $targets,
        ]);
    }

    /**
     * 👁️ عرض تارجت واحد
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();

        if (!in_array($user->type, ['owner', 'region-manager'])) {
            return response()->json(['message' => '❌ غير مصرح لك بعرض هذا التارجت.'], 403);
        }

        $query = Target::with('branch')->where('id', $id);

        if ($user->type === 'region-manager') {
            $query->where('region_manager_id', $user->id);
        }

        $target = $query->first();

        if (!$target) {
            return response()->json(['message' => '❌ التارجت غير موجود.'], 404);
        }

        return response()->json([
            'message' => '✅ تم عرض تفاصيل التارجت بنجاح.',
            'target' => [
                'id' => $target->id,
                'branch' => $target->branch->name ?? 'غير معروف',
                'region_manager_id' => $target->region_manager_id,
                'target_services' => $target->target_services,
                'achieved_services' => $target->achieved_services,
                'progress' => $target->progress,
                'status' => $target->status,
                'start_date' => $target->start_date,
                'end_date' => $target->end_date,
                'service_distribution' => collect(json_decode($target->service_distribution, true) ?? [])
                    ->map(fn($count, $serviceName) => ['service' => $serviceName, 'count' => $count])
                    ->values(),
            ],
        ]);
    }

    /**
     * ➕ إنشاء تارجت جديد
     */
public function store(Request $request)
{
    $user = $request->user();

    if ($user->type !== 'region-manager') {
        return response()->json(['message' => '❌ غير مصرح لك بإنشاء تارجت.'], 403);
    }

    $validated = $request->validate([
        'branch_id' => 'required|exists:branches,id',
        'target_services' => 'required|integer|min:1',
        'service_ratios' => 'required|array|min:1',
        'service_ratios.*.service_id' => 'required|exists:services,id',
        'service_ratios.*.ratio' => 'required|numeric|min:0',
    ]);

    $branch = \App\Models\Branch::findOrFail($validated['branch_id']);
    if ($branch->region_id !== $user->region?->id) {
        return response()->json(['message' => '❌ هذا الفرع لا يتبع منطقتك.'], 403);
    }

    // التأكد من أن النسبة الإجمالية تساوي 100%
    $totalRatio = collect($validated['service_ratios'])->sum('ratio');
    if (round($totalRatio, 2) !== 100.00) {
        return response()->json(['message' => '❌ مجموع النسب المئوية للخدمات يجب أن يساوي 100%.', 'total_ratio' => $totalRatio], 422);
    }

    // التأكد من عدم وجود تارجت نشط لنفس الفرع والشهر
    $currentMonth = now()->month;
    $currentYear = now()->year;

    $exists = Target::where([
        ['branch_id', $validated['branch_id']],
        ['region_manager_id', $user->id],
        ['status', 'active']
    ])->whereMonth('start_date', $currentMonth)
      ->whereYear('start_date', $currentYear)
      ->exists();

    if ($exists) {
        return response()->json(['message' => '⚠️ يوجد تارجت نشط لهذا الفرع لهذا الشهر بالفعل.'], 400);
    }

    // توزيع التارجت حسب النسب
    $distribution = [];
    foreach ($validated['service_ratios'] as $item) {
        $serviceName = $this->serviceName((int) $item['service_id']);
        $distribution[$serviceName] = round(($item['ratio'] / 100) * $validated['target_services']);
    }

    $target = Target::create([
        'branch_id' => $validated['branch_id'],
        'region_manager_id' => $user->id,
        'target_services' => $validated['target_services'], // ثابتة لكل الشهر
        'achieved_services' => 0,
        'progress' => 0,
        'status' => 'active',
        'title' => 'تارجت فرع ' . $validated['branch_id'],
        'start_date' => now(),
        'end_date' => now()->addMonth(),
        'service_distribution' => json_encode($distribution, JSON_UNESCAPED_UNICODE),
    ]);

    return response()->json([
        'message' => '✅ تم إنشاء التارجت بنجاح.',
        'target' => $target,
        'service_distribution' => $distribution,
    ], 201);
}


    /**
     * 📝 تعديل تارجت
     */
public function update(Request $request, $id)
{
    $user = $request->user();

    if ($user->type !== 'region-manager') {
        return response()->json(['message' => '❌ غير مصرح لك بتعديل التارجت.'], 403);
    }

    $target = Target::where('id', $id)
        ->where('region_manager_id', $user->id)
        ->first();

    if (!$target) {
        return response()->json(['message' => '❌ التارجت غير موجود.'], 404);
    }

    $validated = $request->validate([
        'target_services' => 'sometimes|integer|min:1',
        'service_ratios' => 'sometimes|array|min:1',
        'service_ratios.*.service_id' => 'required_with:service_ratios|exists:services,id',
        'service_ratios.*.ratio' => 'required_with:service_ratios|numeric|min:0',
        'status' => 'sometimes|in:active,inactive,completed,expired',
        'title' => 'sometimes|string|max:255',
        'start_date' => 'sometimes|date',
        'end_date' => 'sometimes|date|after:start_date',
    ]);

    // تحديث توزيع الخدمات إذا وُجد
    if (isset($validated['service_ratios'])) {
        $totalRatio = collect($validated['service_ratios'])->sum('ratio');
        if (round($totalRatio, 2) !== 100.00) {
            return response()->json([
                'message' => '❌ مجموع النسب المئوية للخدمات يجب أن يساوي 100%.',
            ], 422);
        }

        $newTarget = $validated['target_services'] ?? $target->target_services;
        $newDist = [];

        foreach ($validated['service_ratios'] as $item) {
            $serviceName = $this->serviceName((int) $item['service_id']);
            $newDist[$serviceName] = round(($item['ratio'] / 100) * $newTarget);
        }

        $target->service_distribution = json_encode($newDist, JSON_UNESCAPED_UNICODE);
    }

    $target->fill($validated);
    $target->save();

    // تحميل المشاركين والخدمات للعرض
    $target->load(['participants.employee', 'participants.services.service']);

    return response()->json([
        'message' => '✅ تم تحديث التارجت بنجاح.',
        'data' => $target,
        'service_distribution' => json_decode($target->service_distribution, true),
    ]);
}


    /**
     * 🗑️ حذف تارجت
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();

        if ($user->type !== 'region-manager') {
            return response()->json(['message' => '❌ غير مصرح لك بحذف التارجت.'], 403);
        }

        $target = Target::where('id', $id)
            ->where('region_manager_id', $user->id)
            ->first();

        if (!$target) {
            return response()->json(['message' => '❌ التارجت غير موجود.'], 404);
        }

        $target->delete();

        return response()->json(['message' => '🗑️ تم حذف التارجت بنجاح.']);
    }
}
