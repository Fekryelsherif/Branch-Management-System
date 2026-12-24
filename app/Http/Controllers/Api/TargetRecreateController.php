<?php

namespace App\Http\Controllers\Api;

use \App\Notifications\SimpleNotification;
use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\Target;
use App\Models\User;
use App\Notifications\BranchTargetUpdatedNotification;
use Illuminate\Http\Request;

class TargetRecreateController extends Controller
{
    /**
     * عرض كل التارجتات الإضافية الخاصة بالموظف
     */
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->type === 'employee') {
            $targets = Target::where('employee_id', $user->id)->latest()->get();
        } elseif ($user->type === 'branch-manager') {
            $targets = Target::where('branch_id', $user->branch_id)->latest()->get();
        } elseif ($user->type === 'region-manager') {
            $branchIds = User::where('area_manager_id', $user->id)->pluck('branch_id');
            $targets = Target::whereIn('branch_id', $branchIds)->latest()->get();
        } else {
            return response()->json(['message' => '❌ غير مصرح لك بعرض التارجتات.'], 403);
        }

        return response()->json(['data' => $targets]);
    }

    /**
     * عرض تفاصيل تارجت إضافي واحد
     */
   public function show(Request $request, $id)
    {
        $user = $request->user();
        $target = Target::findOrFail($id);

        $allowed = match ($user->type) {
            'owner' => true,
            'employee' => $target->employee_id === $user->id,
            'branch-manager' => $target->branch_id === $user->branch_id,
            'region-manager' => $target->branch?->region_id === $user->region?->id,
            default => false,
        };
        if (!$allowed) {
            return response()->json(['message' => '❌ لا تملك صلاحية عرض هذا التارجت.'], 403);
        }

        return response()->json(['data' => $target]);
    }

    /**
     * إنشاء تارجت إضافي جديد بناءً على هدف مالي
     */
 public function store(Request $request)
{
    $user = $request->user();

    if ($user->type !== 'employee') {
        return response()->json(['message' => '❌ غير مصرح لك بإنشاء تارجت إضافي.'], 403);
    }

    $data = $request->validate([
        'amount' => 'required|numeric|min:100',
    ]);

    // 🔹 جلب التارجت الأساسي المرتبط بالموظف
    $mainTarget = \App\Models\Target::where('employee_id', $user->id)
        ->whereIn('status', ['active', 'pending'])
        ->latest()
        ->first();

    if (!$mainTarget) {
        return response()->json(['message' => '❌ لا يوجد تارجت أساسي مرتبط بك.'], 400);
    }

    // 🔹 جلب مدير الفرع للموظف
    $branchManager = \App\Models\User::where('branch_id', $user->branch_id)
        ->where('type', 'branch-manager')
        ->first();

    if (!$branchManager) {
        return response()->json(['message' => '❌ لا يوجد مدير فرع مرتبط بهذا الفرع.'], 400);
    }

    // 🔹 جلب الخدمات مع نسب العمولة الخاصة بمدير الفرع
    $services = \App\Models\Service::select('services.id', 'services.name', 'sc.commission_rate')
        ->join('service_commissions as sc', 'sc.service_id', '=', 'services.id')
        ->where('sc.branch_manager_id', $branchManager->id)
        ->get();

    if ($services->isEmpty()) {
        return response()->json(['message' => '❌ لا توجد خدمات متاحة أو لم يتم تحديد نسب العمولة لهذا الفرع.'], 400);
    }

    $requestedAmount = $data['amount'];
    $serviceCount = $services->count();
    $amountPerServiceType = $requestedAmount / $serviceCount;

    $details = [];
    $totalServicesRequired = 0;

    foreach ($services as $service) {
        $commissionRate = $service->commission_rate;

        if ($commissionRate <= 0) continue;

        // 🧮 نحسب عدد الخدمات المطلوبة بناءً على نسبة العمولة فقط
        $required = $amountPerServiceType / ($commissionRate / 100);

        $details[] = [
            'service_id' => $service->id,
            'service_name' => $service->name,
            'commission_rate' => $commissionRate,
            'required_sales' => ceil($required),
        ];

        $totalServicesRequired += $required;
    }

    // 🔹 إنشاء التارجت الإضافي
    $recreatedTarget = \App\Models\Target::create([
        'employee_id' => $user->id,
        'branch_id' => $user->branch_id,
        'target_services' => ceil($totalServicesRequired),
        'achieved_services' => 0,
        'progress' => 0,
        'recreated_goal_amount' => $requestedAmount,
        'recreated_from_target_id' => $mainTarget->id,
        'status' => 'active',
        'title' => "نسخة من: {$mainTarget->title} - {$requestedAmount} جنيه",
        'start_date' => $mainTarget->start_date,
        'end_date' => $mainTarget->end_date,
    ]);

    // 🔔 إشعارات
    if ($branchManager) {
        $branchManager->notify(new \App\Notifications\SimpleNotification(
            "📊 تم إنشاء تارجت فرعي جديد بقيمة {$requestedAmount} جنيه للموظف {$user->fname}."
        ));
    }

     // 🔔 إشعار لمدير المنطقة
        $branch = $user->branch;
        if ($branch && $branch->area_manager_id) {
            $areaManager = User::find($branch->area_manager_id);
            if ($areaManager && $areaManager->type === 'region-manager') {
                $areaManager->notify(new BranchTargetUpdatedNotification(
                    $branch->name,
                    'created'
                ));
            }
        }

    return response()->json([
        'message' => '✅ تم إنشاء تارجت إضافي جديد بنجاح.',
        'target' => $recreatedTarget,
        'calculation' => [
            'requested_amount' => $requestedAmount,
            'total_required_services' => ceil($totalServicesRequired),
            'services_breakdown' => $details,
        ],
    ], 201);
}




    /**
     * تعديل التارجت الإضافي (مثلاً تغيير المبلغ أو الاسم)
     */
   public function update(Request $request, $id)
    {
        $user = $request->user();
        $target = Target::findOrFail($id);

        if ($user->type !== 'employee' || $target->employee_id !== $user->id || $target->recreated_from_target_id === null) {
            return response()->json(['message' => '❌ لا يمكنك تعديل هذا التارجت.'], 403);
        }

        $data = $request->validate([
            'amount' => 'nullable|numeric|min:100',
            'status' => 'nullable|string|in:active,completed,cancelled',
        ]);

        $target->update($data);

        return response()->json([
            'message' => '✅ تم تعديل التارجت بنجاح.',
            'target' => $target,
        ]);
    }

    /**
     * حذف تارجت إضافي
     */
   public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $target = Target::findOrFail($id);

        if ($user->type !== 'employee' || $target->employee_id !== $user->id || $target->recreated_from_target_id === null) {
            return response()->json(['message' => '❌ لا يمكنك حذف هذا التارجت.'], 403);
        }

        $target->delete();

        return response()->json(['message' => '🗑️ تم حذف التارجت بنجاح.']);
    }
}