<?php

namespace App\Http\Controllers\Api\AreaManager;

use App\Http\Controllers\Controller;
use App\Models\{Branch, User, Target, Sale};
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RegionStatsController extends Controller
{
    /**
     * 📊 ملخص الفروع الخاصة بمدير المنطقة الحالي فقط
     */
  public function branchesSummary()
{
    $regionManager = Auth::user();

    if ($regionManager->type !== 'region-manager') {
        return response()->json(['message' => '❌ غير مصرح لك بعرض هذه البيانات.'], 403);
    }

    $branches = Branch::where('region_id', $regionManager->region_id)
        ->withCount('employees')
        ->with(['targets.participants.services'])
        ->get();

    $branchesSummary = $branches->map(function ($branch) {
        $totalTarget = 0;
        $totalAchieved = 0;

        foreach ($branch->targets as $target) {
            foreach ($target->participants as $participant) {
                foreach ($participant->services as $service) {
                    $totalTarget += $service->target_quantity;
                    $totalAchieved += $service->sold;
                }
            }
        }

        $progress = $totalTarget > 0 ? round(($totalAchieved / $totalTarget) * 100, 2) : 0;

        return [
            'branch_id' => $branch->id,
            'branch_name' => $branch->name,
            'city_name' => $branch->city->name ?? null,
            'employees_count' => $branch->employees_count,
            'target_services' => $totalTarget,
            'achieved_services' => $totalAchieved,
            'progress_percent' => $progress,
        ];
    });

    return response()->json(['branches_summary' => $branchesSummary]);
}


    /**
     * 👥 تفاصيل الموظفين داخل فرع يتبع مدير المنطقة فقط
     */


public function branchEmployees(Request $request, $branchId)
{
    $regionManager = $request->user();

    // التأكد أن المستخدم هو مدير منطقة
    if ($regionManager->type !== 'region-manager') {
        return response()->json(['message' => '❌ غير مصرح لك بعرض هذه البيانات.'], 403);
    }

    // 🔒 جلب الفرع مع التأكد أنه تابع لمنطقة المدير فقط عبر region_id
    $branch = Branch::where('id', $branchId)
        ->where('region_id', $regionManager->region_id)
        ->first();

    if (!$branch) {
        return response()->json(['error' => '❌ لا يمكنك الوصول إلى هذا الفرع.'], 403);
    }

    // جلب الموظفين فقط التابعين لهذا الفرع
    $employees = User::where('branch_id', $branch->id)
        ->where('type', 'employee')
        ->with(['targetParticipants.services', 'challenges'])
        ->get();

    $result = $employees->map(function ($emp) {
        $participant = $emp->targetParticipants->sortByDesc('created_at')->first();

        $totalAssigned = $participant?->services->sum('target_quantity') ?? 0;
        $totalSold = $participant?->services->sum('sold') ?? 0;
        $progress = $totalAssigned > 0 ? round(($totalSold / $totalAssigned) * 100, 2) : 0;

        return [
            'employee_id' => $emp->id,
            'employee_name' => trim($emp->fname . ' ' . $emp->lname),
            'salary' => $emp->salary ?? 0,
            'commission_salary' => $emp->commission_salary ?? 0,
            'services_sold' => $totalSold,
            'total_assigned_services' => $totalAssigned,
            'progress_percent' => $progress,
            'has_sub_target' => $totalAssigned > 0,
            'is_in_challenge' => $emp->challenges->count() > 0,
        ];
    });

    return response()->json([
        'branch_id' => $branch->id,
        'employees' => $result,
    ]);
}



/**
 * 💰 مبيعات الفروع الخاصة بمدير المنطقة فقط
 */
public function branchSales(Request $request, $branchId)
{
    $regionManager = Auth::user();

    if ($regionManager->type !== 'region-manager') {
        return response()->json(['message' => '❌ غير مصرح لك بعرض هذه البيانات.'], 403);
    }

    $branch = Branch::where('id', $branchId)
        ->where('region_id', $regionManager->region_id)
        ->first();

    if (!$branch) {
        return response()->json(['error' => '❌ لا يمكنك الوصول إلى هذا الفرع.'], 403);
    }

    $employeeIds = User::where('branch_id', $branch->id)
        ->where('type', 'employee')
        ->pluck('id');

    $sales = Sale::with(['client', 'items.service', 'employee'])
        ->whereIn('employee_id', $employeeIds)
        ->get();

    $result = $sales->flatMap(function ($sale) {
        return $sale->items->map(function ($item) use ($sale) {
            return [
                'employee_name' => trim(($sale->employee->fname ?? '-') . ' ' . ($sale->employee->lname ?? '')),
                'client_name' => $sale->client->name ?? '-',
                'service_name' => $item->service->name ?? '-',
                'quantity' => $item->quantity,
                'unit_price' => $item->price,
                'total' => $item->total,
                'sold_at' => $sale->created_at->format('Y-m-d H:i'),
            ];
        });
    });

    return response()->json($result);
}

/**
 * 📤 تصدير بيانات المنطقة كـ CSV
 */
public function exportRegionDashboardCsv(Request $request)
{
    $regionManager = Auth::user();

    if ($regionManager->type !== 'region-manager') {
        return response()->json(['error' => 'غير مصرح لك بالوصول'], 403);
    }

    $branchesSummary = $this->branchesSummary($request)->getData()->branches_summary ?? [];

    $csvData = "Branch ID,Branch Name,City,Employees Count,Target Services,Achieved Services,Progress %\n";

    foreach ($branchesSummary as $branch) {
        $csvData .= "{$branch->branch_id},{$branch->branch_name},{$branch->city_name},{$branch->employees_count},{$branch->target_services},{$branch->achieved_services},{$branch->progress_percent}\n";
    }

    return response($csvData, 200, [
        'Content-Type' => 'text/csv',
        'Content-Disposition' => 'attachment; filename=region_dashboard_' . $regionManager->id . '.csv',
    ]);
}

/**
 * 📄 تصدير بيانات المنطقة كـ PDF (Inline HTML في الـ Controller)
 */
public function exportRegionDashboardPdf(Request $request)
{
    $regionManager = Auth::user();

    if ($regionManager->type !== 'region-manager') {
        return response()->json(['error' => 'غير مصرح لك بالوصول'], 403);
    }

    $branchesSummary = $this->branchesSummary($request)->getData()->branches_summary ?? [];

    $html = '<html dir="rtl" lang="ar">
    <head>
        <meta charset="utf-8">
        <style>
            body { font-family: DejaVu Sans, Arial, sans-serif; direction: rtl; text-align: right; font-size: 12px; }
            table { width: 100%; border-collapse: collapse; margin-top: 10px; }
            th, td { border: 1px solid #000; padding: 6px; }
            th { background-color: #f2f2f2; }
            h2, h3 { text-align: center; margin-top: 20px; }
        </style>
    </head>
    <body>
        <h2>📊 لوحة تحكم مدير المنطقة</h2>
        <h3>ملخص الفروع</h3>
        <table>
            <thead>
                <tr>
                    <th>الفرع</th>
                    <th>المدينة</th>
                    <th>عدد الموظفين</th>
                    <th>إجمالي التارجت</th>
                    <th>الخدمات المحققة</th>
                    <th>نسبة الإنجاز</th>
                </tr>
            </thead>
            <tbody>';

    foreach ($branchesSummary as $branch) {
        $html .= "<tr>
            <td>{$branch->branch_name}</td>
            <td>{$branch->city_name}</td>
            <td>{$branch->employees_count}</td>
            <td>{$branch->target_services}</td>
            <td>{$branch->achieved_services}</td>
            <td>{$branch->progress_percent}%</td>
        </tr>";
    }

    $html .= '</tbody></table></body></html>';

    $pdf = Pdf::loadHTML($html)->setPaper('a4', 'landscape');

    return $pdf->download("region_dashboard_{$regionManager->id}.pdf");
}
}
