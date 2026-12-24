<?php

namespace App\Http\Controllers\Api;

use App\Events\SaleCreated;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\{
    ChallengeParticipantService,
    Service,
    TargetParticipantService,
    Sale,
    SaleItem,
    User,
    ServiceCommission,
    Challenge,
    Target,
    TargetService,
    ChallengeParticipant,
    TargetParticipant
};
use App\Services\{
    TargetService as TargetServiceHandler,
    ChallengeService as ChallengeServiceHandler
};
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class SalesController extends Controller
{
    /**
     * 📋 Get all sales operations
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!in_array($user->type, ['employee', 'branch-manager'])) {
            abort(403, '❌ غير مصرح لك بعرض عمليات البيع.');
        }

        $sales = Sale::with(['items.service:id,name,base_price', 'employee:id,fname,lname'])
            ->when($user->type === 'employee', function ($query) use ($user) {
                $query->where('employee_id', $user->id);
            })
            ->when($user->type === 'branch-manager', function ($query) use ($user) {
                $query->where('branch_id', $user->branch_id);
            })
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'sales_count' => $sales->count(),
            'sales' => $sales
        ]);
    }

    /**
     * 🧾 Create a new sale operation
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user || $user->type !== 'employee') {
            return response()->json(['message' => '❌ فقط الموظفين يمكنهم إنشاء عمليات البيع.'], 403);
        }

        $data = $request->validate([
            'client_id'   => 'required|exists:clients,id',
            'source_type' => 'required|in:target,challenge',
            'source_id'   => 'required|integer',
            'items'       => 'required|array|min:1',
            'items.*.service_id' => 'required|exists:services,id',
            'items.*.quantity'   => 'required|integer|min:1|max:1000',
        ]);

        if (!Client::where('id', $data['client_id'])->where('created_by', $user->id)->exists()) {
            throw ValidationException::withMessages(['client_id' => 'Client does not belong to you.']);
        }

        DB::beginTransaction();

        try {
            $employee = $user;

            $sale = Sale::create([
                'employee_id' => $employee->id,
                'branch_id'   => $employee->branch_id,
                'client_id'   => $data['client_id'],
                'source_type' => $data['source_type'],
                'source_id'   => $data['source_id'],
                'total_amount' => 0,
                'total_commission' => 0,
            ]);

            $totalAmount = 0;
            $totalCommission = 0;
            $responseItems = [];

            foreach ($data['items'] as $item) {
                $service = Service::findOrFail($item['service_id']);
                $quantity = $item['quantity'];
                $basePrice = $service->base_price ?? 0;
                $serviceTotal = $basePrice * $quantity;

                $commissionRate = $this->getServiceCommissionRate($employee, $service->id);
                $commissionValue = ($serviceTotal * $commissionRate) / 100;

                // Handle challenge source
                if ($data['source_type'] === 'challenge') {
                    $this->handleChallengeSale($employee, $data['source_id'], $service->id, $quantity);
                }

                // Handle target source
                if ($data['source_type'] === 'target') {
                    $this->handleTargetSale($employee, $data['source_id'], $service->id, $quantity);
                }

                // Create sale item
                SaleItem::create([
                    'sale_id' => $sale->id,
                    'service_id' => $service->id,
                    'quantity' => $quantity,
                    'price' => $basePrice,
                    'total' => $serviceTotal,
                ]);

                $totalAmount += $serviceTotal;
                $totalCommission += $commissionValue;

                $responseItems[] = [
                    'service_name' => $service->name,
                    'quantity' => $quantity,
                    'unit_price' => $basePrice,
                    'total_price' => $serviceTotal,
                    'commission_rate' => $commissionRate,
                    'commission_value' => $commissionValue,
                ];
            }

            // Update sale data
            $sale->update([
                'total_amount' => $totalAmount,
                'total_commission' => $totalCommission,
                'total_services' => collect($data['items'])->sum('quantity'),
            ]);

            $employee->increment('commission_salary', $totalCommission);

            DB::commit();

            // Progress/commission were updated transactionally above; the
            // event only notifies the branch manager (see listener).
            SaleCreated::dispatch($sale->fresh(['employee', 'items']));

            return response()->json([
                'message' => '✅ تمت إضافة عملية البيع بنجاح.',
                'sale_summary' => [
                    'total_amount' => $totalAmount,
                    'total_commission' => $totalCommission,
                    'employee_total_commission' => $employee->commission_salary,
                ],
                'details' => $responseItems,
            ], 201);

        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (Throwable $e) {
            DB::rollBack();
            Log::error('❌ خطأ أثناء تنفيذ عملية البيع:', [
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json([
                'message' => '❌ حدث خطأ أثناء إنشاء عملية البيع.',
            ], 500);
        }
    }

    /**
     * 📄 Display a single sale operation
     *
     * @param int $id
     * @param Request $request
     * @return JsonResponse
     */
    public function show(int $id, Request $request): JsonResponse
    {
        $user = $request->user();

        $sale = Sale::with([
            'items.service:id,name,base_price',
            'employee:id,fname,lname,branch_id'
        ])->findOrFail($id);

        if (!in_array($user->type, ['employee', 'branch-manager'])) {
            abort(403, '❌ غير مصرح لك بعرض عملية البيع.');
        }

        if ($user->type === 'employee' && $sale->employee_id !== $user->id) {
            abort(403, '❌ لا يمكنك عرض عملية بيع ليست خاصة بك.');
        }

        if ($user->type === 'branch-manager' && $sale->branch_id !== $user->branch_id) {
            abort(403, '❌ لا يمكنك عرض عملية بيع من فرع آخر.');
        }

        return response()->json(['sale' => $sale]);
    }

    /**
     * ✏️ Update a sale operation
     *
     * @param Request $request
     * @param int $saleId
     * @return JsonResponse
     */
    public function update(Request $request, int $saleId): JsonResponse
    {
        $user = $request->user();

        if (!$user || $user->type !== 'employee') {
            return response()->json(['message' => '❌ فقط الموظفين يمكنهم تعديل عمليات البيع.'], 403);
        }

        $sale = Sale::where('id', $saleId)
            ->where('employee_id', $user->id)
            ->firstOrFail();

        $data = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.service_id' => 'required|exists:services,id',
            'items.*.quantity' => 'required|integer|min:1|max:1000',
        ]);

        DB::beginTransaction();

        try {
            // Restore old quantities
            $this->restoreOldQuantities($sale, $user);

            // Delete old items
            $sale->items()->delete();

            $totalAmount = 0;
            $totalCommission = 0;
            $responseItems = [];

            // Add new items
            foreach ($data['items'] as $item) {
                $service = Service::findOrFail($item['service_id']);
                $quantity = $item['quantity'];
                $basePrice = $service->base_price ?? 0;
                $serviceTotal = $basePrice * $quantity;

                $commissionRate = $this->getServiceCommissionRate($user, $service->id);
                $commissionValue = ($serviceTotal * $commissionRate) / 100;

                if ($sale->source_type === 'target') {
                    $this->handleTargetSaleUpdate($user, $sale->source_id, $service->id, $quantity);
                } elseif ($sale->source_type === 'challenge') {
                    $this->handleChallengeSaleUpdate($user, $sale->source_id, $service->id, $quantity);
                }

                // Create SaleItem
                SaleItem::create([
                    'sale_id' => $sale->id,
                    'service_id' => $service->id,
                    'quantity' => $quantity,
                    'price' => $basePrice,
                    'total' => $serviceTotal,
                ]);

                $totalAmount += $serviceTotal;
                $totalCommission += $commissionValue;

                $responseItems[] = [
                    'service_name' => $service->name,
                    'quantity' => $quantity,
                    'unit_price' => $basePrice,
                    'total_price' => $serviceTotal,
                    'commission_rate' => $commissionRate,
                    'commission_value' => $commissionValue,
                ];
            }

            $commissionDelta = $totalCommission - (float) $sale->total_commission;

            $sale->update([
                'total_amount' => $totalAmount,
                'total_commission' => $totalCommission,
                'total_services' => collect($data['items'])->sum('quantity'),
            ]);

            if ($commissionDelta != 0.0) {
                $user->increment('commission_salary', $commissionDelta);
            }

            DB::commit();

            return response()->json([
                'message' => '✅ تم تحديث عملية البيع بنجاح.',
                'sale_summary' => [
                    'total_amount' => $totalAmount,
                    'total_commission' => $totalCommission,
                    'employee_total_commission' => $user->commission_salary,
                ],
                'details' => $responseItems,
            ], 200);

        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (Throwable $e) {
            DB::rollBack();
            Log::error('❌ خطأ أثناء تحديث عملية البيع:', [
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => '❌ حدث خطأ أثناء تحديث عملية البيع.',
            ], 500);
        }
    }

    public function destroy(Request $request, int $saleId): JsonResponse
    {
        $user = $request->user();

        $sale = Sale::where('id', $saleId)
            ->where('employee_id', $user->id)
            ->firstOrFail();

        DB::transaction(function () use ($sale, $user) {
            $this->restoreOldQuantities($sale, $user);
            if ((float) $sale->total_commission != 0.0) {
                $user->decrement('commission_salary', (float) $sale->total_commission);
            }
            $sale->items()->delete();
            $sale->delete();
        });

        return response()->json(['message' => 'Sale deleted successfully']);
    }

    /**
     * 📤 Export sales to CSV
     *
     * @param Request $request
     * @return StreamedResponse
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $user = $request->user();

        if ($user->type === 'branch-manager') {
            $employeeIds = User::where('branch_id', $user->branch_id)
                ->where('type', 'employee')
                ->pluck('id');

            $sales = Sale::with(['employee', 'client', 'items.service'])
                ->whereIn('employee_id', $employeeIds)
                ->get();
        } elseif ($user->type === 'employee') {
            $sales = Sale::with(['items.service', 'client'])
                ->where('employee_id', $user->id)
                ->get();
        } else {
            abort(403, 'غير مصرح لك.');
        }

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="sales.csv"',
        ];

        $callback = function () use ($sales) {
            $file = fopen('php://output', 'w');
            fputcsv($file, [
                'الموظف', 'العميل', 'الخدمات', 'الكميات', 'أسعار الوحدة', 'الإجمالي لكل خدمة',
                'المجموع الكلي', 'عمولة الخدمة', 'إجمالي العمولة', 'تاريخ البيع'
            ]);

            foreach ($sales as $sale) {
                $services = $sale->items->pluck('service.name')->join(' | ');
                $quantities = $sale->items->pluck('quantity')->join(' | ');
                $unitPrices = $sale->items->pluck('price')->join(' | ');
                $totals = $sale->items->pluck('total')->join(' | ');

                fputcsv($file, [
                    $sale->employee->fname ?? '-',
                    $sale->client->name ?? '-',
                    $services,
                    $quantities,
                    $unitPrices,
                    $totals,
                    $sale->total_amount,
                    $sale->items->pluck('total_commission')->join(' | '),
                    $sale->total_commission,
                    $sale->created_at->format('Y-m-d H:i'),
                ]);
            }

            fclose($file);
        };

        return new StreamedResponse($callback, 200, $headers);
    }

    /**
     * 📄 Export sales to PDF
     *
     * @param Request $request
     * @return mixed
     */
    public function exportPdf(Request $request)
    {
        $user = $request->user();

        if ($user->type === 'branch-manager') {
            $employeeIds = User::where('branch_id', $user->branch_id)
                ->where('type', 'employee')
                ->pluck('id');

            $sales = Sale::with(['employee', 'client', 'items.service'])
                ->whereIn('employee_id', $employeeIds)
                ->get();
        } elseif ($user->type === 'employee') {
            $sales = Sale::with(['items.service', 'client'])
                ->where('employee_id', $user->id)
                ->get();
        } else {
            return response()->json(['message' => 'غير مصرح لك.'], 403);
        }

        $totalSales = $sales->sum('total_amount');

        $html = '
        <html dir="rtl" lang="ar">
        <head>
            <meta charset="utf-8">
            <style>
                body { font-family: DejaVu Sans, Arial, sans-serif; direction: rtl; text-align: right; font-size: 12px; }
                table { width: 100%; border-collapse: collapse; margin-top: 15px; }
                th, td { border: 1px solid #000; padding: 6px; }
                th { background-color: #f2f2f2; }
                h2 { text-align: center; }
            </style>
        </head>
        <body>
            <h2>تقرير المبيعات</h2>
            <table>
                <thead>
                    <tr>
                        <th>الموظف</th>
                        <th>العميل</th>
                        <th>الخدمات</th>
                        <th>الكمية</th>
                        <th>سعر الوحدة</th>
                        <th>الإجمالي لكل خدمة</th>
                        <th>المجموع الكلي</th>
                        <th>عمولة الخدمة</th>
                        <th>إجمالي العمولة</th>
                        <th>تاريخ البيع</th>
                    </tr>
                </thead>
                <tbody>';

        foreach ($sales as $sale) {
            $services = $sale->items->pluck('service.name')->join(' | ');
            $quantities = $sale->items->pluck('quantity')->join(' | ');
            $unitPrices = $sale->items->pluck('price')->join(' | ');
            $totals = $sale->items->pluck('total')->join(' | ');
            $commissions = $sale->items->pluck('total_commission')->join(' | ');

            $html .= '<tr>
                <td>' . ($sale->employee->fname ?? '-') . '</td>
                <td>' . ($sale->client->name ?? '-') . '</td>
                <td>' . $services . '</td>
                <td>' . $quantities . '</td>
                <td>' . $unitPrices . '</td>
                <td>' . $totals . '</td>
                <td>' . $sale->total_amount . '</td>
                <td>' . $commissions . '</td>
                <td>' . $sale->total_commission . '</td>
                <td>' . Carbon::parse($sale->created_at)->format('Y-m-d H:i') . '</td>
            </tr>';
        }

        $html .= '</tbody></table>
            <h3 style="margin-top:20px;">إجمالي المبيعات: ' . number_format($totalSales, 2) . ' ج.م</h3>
        </body></html>';

        $pdf = Pdf::loadHTML($html);
        return $pdf->download('sales-report.pdf');
    }

    /**
     * 🔹 Handle challenge sale logic
     *
     * @param User $employee
     * @param int $sourceId
     * @param int $serviceId
     * @param int $quantity
     * @return void
     * @throws ValidationException
     */
    private function handleChallengeSale(User $employee, int $sourceId, int $serviceId, int $quantity): void
    {
        $participant = ChallengeParticipant::where('employee_id', $employee->id)
            ->where('challenge_id', $sourceId)
            ->first();

        if (!$participant) {
            throw ValidationException::withMessages([
                'challenge' => '❌ أنت لست مشاركًا في هذا التحدي.',
            ]);
        }

        if (!in_array($participant->status, ['in_progress', 'accepted'])) {
            throw ValidationException::withMessages([
                'status' => '❌ لا يمكنك البيع إلا إذا كانت حالتك جارية أو قابل للتحدى.',
            ]);
        }

        $challenge = $participant->challenge;
        if (!$challenge || $challenge->status !== 'active'
            || now()->toDateString() < $challenge->start_date
            || now()->toDateString() > $challenge->end_date) {
            throw ValidationException::withMessages([
                'challenge' => '❌ هذا التحدي غير نشط حاليًا.',
            ]);
        }

        $serviceRecord = ChallengeParticipantService::where('challenge_participant_id', $participant->id)
            ->where('service_id', $serviceId)
            ->lockForUpdate()
            ->first();

        if (!$serviceRecord) {
            throw ValidationException::withMessages([
                'service_id' => "❌ الخدمة غير مرتبطة بهذا التحدي.",
            ]);
        }

        $newSold = $serviceRecord->sold + $quantity;

        if ($newSold > $serviceRecord->target_quantity) {
            throw ValidationException::withMessages([
                'quantity' => "❌ لا يمكنك بيع أكثر من الكمية المحددة ({$serviceRecord->target_quantity})."
            ]);
        }

        $serviceRecord->update(['sold' => $newSold]);
        $this->recalculateChallengeProgress($participant);
    }

    /**
     * 🔹 Handle target sale logic
     *
     * @param User $employee
     * @param int $sourceId
     * @param int $serviceId
     * @param int $quantity
     * @return void
     * @throws ValidationException
     */
    private function handleTargetSale(User $employee, int $sourceId, int $serviceId, int $quantity): void
    {
        $participant = TargetParticipant::where('employee_id', $employee->id)
            ->where('target_id', $sourceId)
            ->firstOrFail();

        $target = $participant->target;
        if (!$target || $target->status !== 'active'
            || now()->toDateString() < $target->start_date
            || now()->toDateString() > $target->end_date) {
            throw ValidationException::withMessages([
                'target' => '❌ هذا التارجت غير نشط حاليًا.',
            ]);
        }

        $targetService = TargetParticipantService::where('target_participant_id', $participant->id)
            ->where('service_id', $serviceId)
            ->lockForUpdate()
            ->first();

        if (!$targetService) {
            throw ValidationException::withMessages([
                'service_id' => "❌ لا يوجد تارجت محدد لهذه الخدمة.",
            ]);
        }

        $newSold = $targetService->sold + $quantity;
        if ($newSold > $targetService->target_quantity) {
            throw ValidationException::withMessages([
                'quantity' => "❌ لا يمكنك بيع أكثر من الكمية المحددة ({$targetService->target_quantity})."
            ]);
        }

        $targetService->update(['sold' => $newSold]);
        $this->recalculateTargetProgress($participant);
    }

    /**
     * 🔹 Handle challenge sale update logic
     *
     * @param User $user
     * @param int $sourceId
     * @param int $serviceId
     * @param int $quantity
     * @return void
     * @throws ValidationException
     */
    private function handleChallengeSaleUpdate(User $user, int $sourceId, int $serviceId, int $quantity): void
    {
        $participant = ChallengeParticipant::where('employee_id', $user->id)
            ->where('challenge_id', $sourceId)
            ->firstOrFail();

        if (!in_array($participant->status, ['in_progress', 'accepted'])) {
            throw ValidationException::withMessages([
                'status' => '❌ لا يمكنك البيع إلا إذا كانت حالتك جارية أو مقبولة.',
            ]);
        }

        $serviceRecord = ChallengeParticipantService::where('challenge_participant_id', $participant->id)
            ->where('service_id', $serviceId)
            ->firstOrFail();

        $newSold = $serviceRecord->sold + $quantity;
        if ($newSold > $serviceRecord->target_quantity) {
            throw ValidationException::withMessages([
                'quantity' => "❌ لا يمكنك بيع أكثر من الكمية المحددة ({$serviceRecord->target_quantity})."
            ]);
        }

        $serviceRecord->update(['sold' => $newSold]);
        $this->recalculateChallengeProgress($participant);
    }

    /**
     * 🔹 Handle target sale update logic
     *
     * @param User $user
     * @param int $sourceId
     * @param int $serviceId
     * @param int $quantity
     * @return void
     * @throws ValidationException
     */
    private function handleTargetSaleUpdate(User $user, int $sourceId, int $serviceId, int $quantity): void
    {
        $participant = TargetParticipant::where('employee_id', $user->id)
            ->where('target_id', $sourceId)
            ->firstOrFail();

        $targetService = TargetParticipantService::where('target_participant_id', $participant->id)
            ->where('service_id', $serviceId)
            ->firstOrFail();

        $newSold = $targetService->sold + $quantity;
        if ($newSold > $targetService->target_quantity) {
            throw ValidationException::withMessages([
                'quantity' => "❌ لا يمكنك بيع أكثر من الكمية المحددة ({$targetService->target_quantity})."
            ]);
        }

        $targetService->update(['sold' => $newSold]);
        $this->recalculateTargetProgress($participant);
    }

    /**
     * 🔹 Restore old quantities when updating sale
     *
     * @param Sale $sale
     * @param User $user
     * @return void
     */
    private function restoreOldQuantities(Sale $sale, User $user): void
    {
        foreach ($sale->items as $item) {
            $serviceId = $item->service_id;
            $quantity = $item->quantity;

            if ($sale->source_type === 'target') {
                $participant = TargetParticipant::where('employee_id', $user->id)
                    ->where('target_id', $sale->source_id)
                    ->first();

                if ($participant) {
                    $targetService = TargetParticipantService::where('target_participant_id', $participant->id)
                        ->where('service_id', $serviceId)
                        ->first();

                    if ($targetService) {
                        $targetService->decrement('sold', $quantity);
                    }

                    $this->recalculateTargetProgress($participant);
                }
            } elseif ($sale->source_type === 'challenge') {
                $participant = ChallengeParticipant::where('employee_id', $user->id)
                    ->where('challenge_id', $sale->source_id)
                    ->first();

                if ($participant) {
                    $serviceRecord = ChallengeParticipantService::where('challenge_participant_id', $participant->id)
                        ->where('service_id', $serviceId)
                        ->first();

                    if ($serviceRecord) {
                        $serviceRecord->decrement('sold', $quantity);
                    }

                    $this->recalculateChallengeProgress($participant);
                }
            }
        }
    }

    /**
     * 🔹 Recalculate target progress
     *
     * @param TargetParticipant $participant
     * @return void
     */
    private function recalculateTargetProgress(TargetParticipant $participant): void
    {
        $services = TargetParticipantService::where('target_participant_id', $participant->id)->get();
        $totalProgress = 0;
        $totalServices = $services->count();

        foreach ($services as $service) {
            if ($service->target_quantity > 0) {
                $totalProgress += ($service->sold / $service->target_quantity) * 100;
            }
        }

        $avgProgress = $totalServices > 0 ? $totalProgress / $totalServices : 0;

        $participant->update([
            'progress' => $avgProgress,
            'status' => $avgProgress >= 100 ? 'completed' : ($avgProgress > 0 ? 'in_progress' : 'pending'),
        ]);
    }

    /**
     * 🔹 Recalculate challenge progress
     *
     * @param ChallengeParticipant $participant
     * @return void
     */
    private function recalculateChallengeProgress(ChallengeParticipant $participant): void
    {
        $services = ChallengeParticipantService::where('challenge_participant_id', $participant->id)->get();
        $totalProgress = 0;
        $totalServices = $services->count();

        foreach ($services as $service) {
            if ($service->target_quantity > 0) {
                $totalProgress += ($service->sold / $service->target_quantity) * 100;
            }
        }

        $avgProgress = $totalServices > 0 ? $totalProgress / $totalServices : 0;

        $participant->update([
            'progress' => $avgProgress,
            'status' => $avgProgress >= 100 ? 'completed' : 'in_progress',
        ]);
    }

    /**
     * 🔹 Get service commission rate
     *
     * @param User $employee
     * @param int $serviceId
     * @return float
     */
    private function getServiceCommissionRate(User $employee, int $serviceId): float
    {
        $commission = ServiceCommission::query()
            ->where('service_id', $serviceId)
            ->where(function ($query) use ($employee) {
                $query->where('employee_id', $employee->id)
                      ->orWhere(function ($q) use ($employee) {
                          $q->whereNull('employee_id')
                            ->where('branch_manager_id', $employee->branch_manager_id);
                      });
            })
            ->orderByRaw('CASE WHEN employee_id IS NOT NULL THEN 1 ELSE 2 END')
            ->first();

        return $commission ? (float) $commission->commission_rate : 0.0;
    }
}
