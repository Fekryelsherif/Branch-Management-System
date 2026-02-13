<?php

namespace App\Http\Controllers\Api\BranchManager;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\{
    Target,
    TargetService,
    TargetParticipant,
    TargetParticipantService,
    Branch,
    User
};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TargetController extends Controller
{
    /**
     * 🧾 عرض جميع التارجتات الخاصة بالفرع
     */
   public function index()
{
    $user = Auth::user();

    // 🔹 التأكد من النوع
    if (!in_array($user->type, ['branch-manager', 'region-manager'])) {
        return response()->json(['message' => '❌ غير مصرح لك بعرض التارجتات.'], 403);
    }

    $query = Target::with([
        'services.service',
        'participants.employee',
        'participants.services.service'
    ])->orderBy('created_at', 'desc');

    // 🔹 فلترة حسب الفرع وحقوق المدير
    if ($user->type === 'branch-manager') {
        $query->where('branch_id', $user->branch_id);
    } elseif ($user->type === 'region-manager') {
        // نجيب كل الفروع اللي يديرها مدير المنطقة
        $managedBranchIds = $user->managedBranches->pluck('id');
        $query->whereIn('branch_id', $managedBranchIds);
    }

    $targets = $query->get();

    return response()->json([
        'message' => '✅ تم عرض التارجتات بنجاح.',
        'data' => $targets
    ]);
}
    /**
     * 👁️ عرض تارجت واحد بالتفصيل
     */
 public function show($id)
{
    $user = Auth::user();

    if (!in_array($user->type, ['branch-manager', 'region-manager'])) {
        return response()->json(['message' => '❌ غير مصرح لك بعرض هذا التارجت.'], 403);
    }

    $target = Target::with([
        'services.service',
        'participants.employee',
        'participants.services.service'
    ])->findOrFail($id);

    // 🔹 تحقق من الصلاحية حسب النوع
    if ($user->type === 'branch-manager' && $target->branch_id !== $user->branch_id) {
        return response()->json(['message' => '🚫 لا يمكنك عرض تارجت من فرع آخر.'], 403);
    }

    if ($user->type === 'region-manager') {
        $managedBranchIds = $user->managedBranches->pluck('id');
        if (!$managedBranchIds->contains($target->branch_id)) {
            return response()->json(['message' => '🚫 هذا الفرع ليس ضمن نطاق إدارتك.'], 403);
        }
    }

    return response()->json([
        'message' => '✅ تم عرض تفاصيل التارجت بنجاح.',
        'data' => $target
    ]);
}
    /**
     * ➕ إنشاء تارجت جديد
     */
public function store(Request $request)
{
    $manager = Auth::user();

    if ($manager->type !== 'branch-manager') {
        return response()->json(['message' => '❌ غير مصرح لك بإنشاء تارجت.'], 403);
    }

    if (!$manager->branch_id) {
        return response()->json(['message' => '❌ مدير الفرع ليس له فرع مرتبط.'], 400);
    }

    $validated = $request->validate([
        'title' => 'required|string|max:255',
        'start_date' => 'required|date',
        'end_date' => 'required|date|after:start_date',
        'participants' => 'required|array|min:1',
        'participants.*.employee_id' => 'required|array|min:1',
        'participants.*.employee_id.*' => 'required|numeric|exists:users,id',
        'participants.*.services' => 'required|array|min:1',
        'participants.*.services.*.service_id' => 'required|numeric|exists:services,id',
        'participants.*.services.*.target_quantity' => 'required|numeric|min:1',
    ]);

    DB::beginTransaction();

    try {
        $branchId = $manager->branch_id;
        $currentMonth = now()->month;
        $currentYear = now()->year;

        // جلب تارجت مدير المنطقة لنفس الشهر
        $regionTarget = Target::where('branch_id', $branchId)
            ->whereNull('employee_id')
            ->where('status', 'active')
            ->whereMonth('start_date', $currentMonth)
            ->whereYear('start_date', $currentYear)
            ->latest()
            ->first();

        if (!$regionTarget) {
            return response()->json([
                'message' => '⚠️ لا يوجد تارجت لمدير المنطقة لهذا الشهر. يرجى إنشاء تارجت أولاً.'
            ], 400);
        }

        // حساب إجمالي الخدمات من المشاركين
        $serviceTotals = [];
        foreach ($validated['participants'] as $participant) {
            foreach ($participant['services'] as $svc) {
                $serviceTotals[$svc['service_id']] = ($serviceTotals[$svc['service_id']] ?? 0) + $svc['target_quantity'];
            }
        }

        // تحقق من تجاوز الحد المسموح به لكل خدمة
        if ($regionTarget->service_distribution) {
            $distribution = json_decode($regionTarget->service_distribution, true);
            foreach ($serviceTotals as $serviceId => $quantity) {
                $service = \App\Models\Service::find($serviceId);
                $serviceName = $service->name ?? "خدمة رقم {$serviceId}";

                $existingQuantity = TargetParticipantService::whereHas('targetParticipant', function ($q) use ($branchId) {
                    $q->where('branch_id', $branchId);
                })->where('service_id', $serviceId)->sum('target_quantity');

                $allowedLimit = $distribution[$serviceName] ?? 0;
                if (($existingQuantity + $quantity) > $allowedLimit) {
                    DB::rollBack();
                    return response()->json([
                        'message' => "⚠️ لا يمكن تجاوز الحد المسموح لخدمة [{$serviceName}]. الحد الأقصى {$allowedLimit}، والموزع حاليًا {$existingQuantity}.",
                    ], 400);
                }
            }
        }

        // حساب target_value إذا كان null
        $targetValue = $regionTarget->target_value ?? 0;
        if ($targetValue === 0 || $targetValue === null) {
            // حساب target_value بناءً على الخدمات والأسعار
            $totalValue = 0;
            foreach ($serviceTotals as $serviceId => $quantity) {
                $service = \App\Models\Service::find($serviceId);
                $servicePrice = $service->price ?? 0;
                $totalValue += $quantity * $servicePrice;
            }
            $targetValue = $totalValue;
        }

        // إنشاء التارجت الرئيسي للفرع
        $mainTarget = Target::create([
            'branch_id' => $branchId,
            'title' => $validated['title'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'status' => 'active',
            'target_services' => $regionTarget->target_services,
            'target_value' => $targetValue,
            'achieved_services' => 0,
            'achieved_value' => 0,
        ]);

        // مصفوفة لتخزين بيانات المشاركين للـ response
        $participantsData = [];

        // إنشاء التارجتات الفرعية لكل موظف
        foreach ($validated['participants'] as $participant) {
            foreach ($participant['employee_id'] as $empId) {
                $employee = User::with('branch')
                    ->where('id', $empId)
                    ->where('branch_manager_id', $manager->id)
                    ->first();

                if (!$employee) {
                    DB::rollBack();
                    return response()->json(['message' => "❌ الموظف ID {$empId} ليس تابعًا لفرعك."], 403);
                }

                // حساب target_value للموظف
                $employeeTargetValue = 0;
                $employeeTargetServices = 0;
                $servicesData = [];

                foreach ($participant['services'] as $svc) {
                    $service = \App\Models\Service::find($svc['service_id']);
                    $servicePrice = $service->price ?? 0;
                    $serviceValue = $svc['target_quantity'] * $servicePrice;

                    $employeeTargetValue += $serviceValue;
                    $employeeTargetServices += $svc['target_quantity'];

                    $servicesData[] = [
                        'service_id' => $svc['service_id'],
                        'service_name' => $service->name ?? 'خدمة غير معروفة',
                       // 'service_price' => $servicePrice,
                        'target_quantity' => $svc['target_quantity'],
                       // 'estimated_value' => $serviceValue,
                    ];
                }

                $subTarget = Target::create([
                    'branch_id' => $branchId,
                    'employee_id' => $empId,
                    'title' => $validated['title'] . ' - ' . ($employee->name ?? 'موظف'),
                    'start_date' => $validated['start_date'],
                    'end_date' => $validated['end_date'],
                    'status' => 'active',
                    'recreated_from_target_id' => $mainTarget->id,
                    'target_services' => $employeeTargetServices,
                    'target_value' => $employeeTargetValue,
                    'achieved_services' => 0,
                    'achieved_value' => 0,
                ]);

                $participantRecord = TargetParticipant::create([
                    'target_id' => $subTarget->id,
                    'employee_id' => $empId,
                    'progress' => 0,
                    'status' => 'pending',
                    'branch_id' => $branchId,
                ]);

                foreach ($servicesData as $serviceData) {
                    TargetParticipantService::create([
                        'target_participant_id' => $participantRecord->id,
                        'service_id' => $serviceData['service_id'],
                        'target_quantity' => $serviceData['target_quantity'],
                        'sold' => 0,
                       // 'estimated_value' => $serviceData['estimated_value'],
                    ]);
                }

                $participantsData[] = [
                    'employee' => [
                        'id' => $employee->id,
                        'name' => $employee->name ?? $employee->fname . ' ' . $employee->lname,
                        'email' => $employee->email ?? 'لا يوجد بريد',
                        'phone' => $employee->phone ?? 'لا يوجد هاتف',
                        'branch_name' => $employee->branch->name ?? 'فرع غير معروف',
                    ],
                    'target_details' => [
                        'target_services' => $employeeTargetServices,
                        'target_value' => $employeeTargetValue,
                        'sub_target_id' => $subTarget->id,
                    ],
                    'services' => $servicesData,
                ];
            }
        }

        // تحديث التارجت الرئيسي بالقيم الإجمالية
        $mainTarget->update([
            'target_services' => $regionTarget->target_services,
            'target_value' => $targetValue,
        ]);

        DB::commit();

        return response()->json([
            'message' => '✅ تم إنشاء التارجت بنجاح.',
            'data' => [
                'id' => $mainTarget->id,
                'branch_id' => $mainTarget->branch_id,
                'branch_name' => $manager->branch->name ?? 'فرع غير معروف',
                'title' => $mainTarget->title,
                'start_date' => $mainTarget->start_date,
                'end_date' => $mainTarget->end_date,
                'status' => $mainTarget->status,
                'target_services' => $mainTarget->target_services,
                'target_value' => (float) $mainTarget->target_value,
                'achieved_services' => $mainTarget->achieved_services,
                'achieved_value' => (float) $mainTarget->achieved_value,
                'region_target_reference' => [
                    'region_target_id' => $regionTarget->id,
                    'region_target_title' => $regionTarget->title,
                ],
                'participants_count' => count($participantsData),
               // 'total_estimated_value' => $targetValue,
                'participants' => $participantsData,
            ]
        ], 201);

    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('❌ خطأ أثناء إنشاء التارجت:', ['error' => $e->getMessage()]);
        return response()->json([
            'message' => '❌ حدث خطأ أثناء إنشاء التارجت.',
            'error' => $e->getMessage()
        ], 500);
    }
}

    /**
     * ✏️ تحديث تارجت
     */
/**
 * ✏️ تحديث تارجت
 */
public function update(Request $request, $id)
{
    $manager = Auth::user();

    if ($manager->type !== 'branch-manager') {
        return response()->json(['message' => '❌ غير مصرح لك بتعديل التارجت.'], 403);
    }

    $validated = $request->validate([
        'title' => 'sometimes|string|max:255|unique:targets,title,' . $id,
        'start_date' => 'sometimes|date',
        'end_date' => 'sometimes|date|after:start_date',
        'participants' => 'sometimes|array|min:1',
        'participants.*.employee_id' => 'required_with:participants|array|min:1',
        'participants.*.employee_id.*' => 'required_with:participants|numeric|exists:users,id',
        'participants.*.services' => 'required_with:participants|array|min:1',
        'participants.*.services.*.service_id' => 'required_with:participants|exists:services,id',
        'participants.*.services.*.target_quantity' => 'required_with:participants|numeric|min:1',
    ]);

    DB::beginTransaction();

    try {
        $target = Target::with(['participants.services', 'branch'])
            ->where('id', $id)
            ->where('branch_id', $manager->branch_id)
            ->firstOrFail();

        // تحديث بيانات التارجت الأساسي
        $updateData = [];
        if (isset($validated['title'])) $updateData['title'] = $validated['title'];
        if (isset($validated['start_date'])) $updateData['start_date'] = $validated['start_date'];
        if (isset($validated['end_date'])) $updateData['end_date'] = $validated['end_date'];

        if (!empty($updateData)) {
            $target->update($updateData);
        }

        $participantsData = [];

        // تحديث المشاركين إذا وُجدوا
        if (isset($validated['participants'])) {
            // حذف التارجتات الفرعية والمشاركين السابقين
            $subTargets = Target::where('recreated_from_target_id', $target->id)->get();
            foreach ($subTargets as $subTarget) {
                TargetParticipant::where('target_id', $subTarget->id)->delete();
                $subTarget->delete();
            }

            $target->participants()->delete();

            $totalTargetValue = 0;
            $totalTargetServices = 0;

            foreach ($validated['participants'] as $participant) {
                foreach ($participant['employee_id'] as $empId) {
                    $employee = User::with('branch')
                        ->where('id', $empId)
                        ->where('branch_manager_id', $manager->id)
                        ->first();

                    if (!$employee) {
                        DB::rollBack();
                        return response()->json(['message' => "❌ الموظف ID {$empId} ليس تابعًا لفرعك."], 403);
                    }

                    // حساب target_value للموظف
                    $employeeTargetValue = 0;
                    $employeeTargetServices = 0;
                    $servicesData = [];

                    foreach ($participant['services'] as $svc) {
                        $service = Service::find($svc['service_id']);
                        $servicePrice = $service->price ?? 0;
                        $serviceValue = $svc['target_quantity'] * $servicePrice;

                        $employeeTargetValue += $serviceValue;
                        $employeeTargetServices += $svc['target_quantity'];

                        $servicesData[] = [
                            'service_id' => $svc['service_id'],
                            'service_name' => $service->name ?? 'خدمة غير معروفة',
                           // 'service_price' => $servicePrice,
                            'target_quantity' => $svc['target_quantity'],
                           // 'estimated_value' => $serviceValue,
                        ];
                    }

                    $totalTargetValue += $employeeTargetValue;
                    $totalTargetServices += $employeeTargetServices;

                    $subTarget = Target::create([
                        'branch_id' => $manager->branch_id,
                        'employee_id' => $empId,
                        'title' => ($validated['title'] ?? $target->title) . ' - ' . ($employee->name ?? 'موظف'),
                        'start_date' => $validated['start_date'] ?? $target->start_date,
                        'end_date' => $validated['end_date'] ?? $target->end_date,
                        'status' => $target->status,
                        'recreated_from_target_id' => $target->id,
                        'target_services' => $employeeTargetServices,
                        'target_value' => $employeeTargetValue,
                        'achieved_services' => 0,
                        'achieved_value' => 0,
                    ]);

                    $participantRecord = TargetParticipant::create([
                        'target_id' => $subTarget->id,
                        'employee_id' => $empId,
                        'progress' => 0,
                        'status' => 'pending',
                        'branch_id' => $manager->branch_id,
                    ]);

                    foreach ($servicesData as $serviceData) {
                        TargetParticipantService::create([
                            'target_participant_id' => $participantRecord->id,
                            'service_id' => $serviceData['service_id'],
                            'target_quantity' => $serviceData['target_quantity'],
                            'sold' => 0,
                           // 'estimated_value' => $serviceData['estimated_value'],
                        ]);
                    }

                    $participantsData[] = [
                        'employee' => [
                            'id' => $employee->id,
                            'name' => $employee->name ?? $employee->fname . ' ' . $employee->lname,
                            'email' => $employee->email ?? 'لا يوجد بريد',
                            'phone' => $employee->phone ?? 'لا يوجد هاتف',
                            'branch_name' => $employee->branch->name ?? 'فرع غير معروف',
                        ],
                        'target_details' => [
                            'target_services' => $employeeTargetServices,
                            'target_value' => $employeeTargetValue,
                            'sub_target_id' => $subTarget->id,
                        ],
                        'services' => $servicesData,
                    ];
                }
            }

            // تحديث التارجت الرئيسي بالقيم الجديدة
            $target->update([
                'target_services' => $totalTargetServices,
                'target_value' => $totalTargetValue,
            ]);
        }

        DB::commit();

        // جلب البيانات المحدثة
        $updatedTarget = Target::with(['participants.services.service', 'branch'])
            ->find($target->id);

        return response()->json([
            'message' => '✅ تم تحديث التارجت بنجاح.',
            'data' => [
                'id' => $updatedTarget->id,
                'branch_id' => $updatedTarget->branch_id,
                'branch_name' => $updatedTarget->branch->name ?? 'فرع غير معروف',
                'title' => $updatedTarget->title,
                'start_date' => $updatedTarget->start_date,
                'end_date' => $updatedTarget->end_date,
                'status' => $updatedTarget->status,
                'target_services' => $updatedTarget->target_services,
                'target_value' => (float) $updatedTarget->target_value,
                'achieved_services' => $updatedTarget->achieved_services,
                'achieved_value' => (float) $updatedTarget->achieved_value,
                'participants_count' => count($participantsData),
                //'total_estimated_value' => (float) $updatedTarget->target_value,
                'participants' => $participantsData,
            ],
        ]);

    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('❌ خطأ أثناء تعديل التارجت:', ['error' => $e->getMessage()]);
        return response()->json([
            'message' => '❌ حدث خطأ أثناء تعديل التارجت.',
            'error' => $e->getMessage()
        ], 500);
    }

}

    /**
     * 🗑️ حذف تارجت
     */
    public function destroy($id)
    {
        $manager = Auth::user();

        if ($manager->type !== 'branch-manager') {
            return response()->json(['message' => '❌ غير مصرح لك بحذف التارجت.'], 403);
        }

        $target = Target::where('id', $id)
            ->where('branch_id', $manager->branch_id)
            ->first();

        if (!$target) {
            return response()->json(['message' => '⚠️ التارجت غير موجود أو لا يخص فرعك.'], 404);
        }

        DB::beginTransaction();

        try {
            TargetService::where('target_id', $target->id)->delete();

            $participants = TargetParticipant::where('target_id', $target->id)->get();
            foreach ($participants as $participant) {
                TargetParticipantService::where('target_participant_id', $participant->id)->delete();
                $participant->delete();
            }

            $target->delete();

            DB::commit();

            return response()->json(['message' => '✅ تم حذف التارجت بنجاح.']);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('❌ خطأ أثناء حذف التارجت:', ['error' => $e->getMessage()]);
            return response()->json([
                'message' => '❌ حدث خطأ أثناء حذف التارجت.',
                'error' => $e->getMessage()
            ], 500);
        }
    }


    /**
 * 🎯 عرض كل التارجت الخاصة بموظف معين
 */
public function getEmployeeTargets($employeeId)
{
    $user = Auth::user();

    // 🔒 التحقق من صلاحية المستخدم
    if (!in_array($user->type, ['branch-manager', 'region-manager'])) {
        return response()->json(['message' => '❌ غير مصرح لك بعرض التارجت.'], 403);
    }

    // 🔍 التحقق من وجود الموظف
    $employee = User::find($employeeId);
    if (!$employee) {
        return response()->json(['message' => '⚠️ الموظف غير موجود.'], 404);
    }

    // 🔹 تحقق من أن الموظف تابع للفرع أو المنطقة الخاصة بالمستخدم الحالي
    if ($user->type === 'branch-manager' && $employee->branch_id !== $user->branch_id) {
        return response()->json(['message' => ' هذا الموظف ليس تابعًا لفرعك.'], 403);
    }

    if ($user->type === 'region-manager') {
        $managedBranchIds = $user->managedBranches->pluck('id');
        if (!$managedBranchIds->contains($employee->branch_id)) {
            return response()->json(['message' => ' هذا الموظف ليس ضمن نطاق إدارتك.'], 403);
        }
    }

    // ✅ جلب كل التارجتات اللي الموظف مشارك فيها
    $targets = \App\Models\Target::with([
        'services.service',
        'participants.services.service'
    ])
        ->where('employee_id', $employeeId)
        ->orWhereHas('participants', function ($q) use ($employeeId) {
            $q->where('employee_id', $employeeId);
        })
        ->orderBy('created_at', 'desc')
        ->get();

    if ($targets->isEmpty()) {
        return response()->json(['message' => ' لا توجد تارجتات لهذا الموظف.']);
    }

    return response()->json([
        'message' => '✅ تم عرض التارجت الخاصة بالموظف بنجاح.',
        'employee' => [
            'id' => $employee->id,
            'name' => $employee->fname . ' ' . $employee->lname,
            'branch' => $employee->branch?->name,
        ],
        'data' => $targets
    ]);
}

    /**
     * 👤 عرض كل التارجتات الخاصة بالموظف الحالي
     */
    public function myTargets()
    {
        $user = Auth::user();

        if ($user->type !== 'employee') {
            return response()->json(['message' => '❌ غير مصرح لك بعرض هذه البيانات.'], 403);
        }

        $targets = Target::with([
            'services.service',
            'participants.services.service',
            'participants.employee'
        ])
            ->where('employee_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();

        if ($targets->isEmpty()) {
            return response()->json([
                'message' => '⚠️ لا توجد تارجتات مخصصة لك حالياً.'
            ]);
        }

        return response()->json([
            'message' => '✅ تم عرض كل التارجتات الخاصة بك بنجاح.',
            'data' => $targets
        ]);
    }

    /**
     * 👁️ عرض تارجت واحد فقط خاص بالموظف الحالي
     */
    public function showMyTarget($id)
    {
        $user = Auth::user();

        if ($user->type !== 'employee') {
            return response()->json(['message' => '❌ غير مصرح لك بعرض هذه البيانات.'], 403);
        }

        $target = Target::with([
            'services.service',
            'participants.services.service',
            'participants.employee'
        ])
            ->where('employee_id', $user->id)
            ->where('id', $id)
            ->first();

        if (!$target) {
            return response()->json([
                'message' => '⚠️ لا يوجد تارجت بهذا الرقم خاص بك.'
            ], 404);
        }

        return response()->json([
            'message' => '✅ تم عرض تفاصيل التارجت بنجاح.',
            'data' => $target
        ]);
    }

}