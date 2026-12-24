<?php

namespace App\Http\Controllers\Api\Employee;

use App\Models\Loan;
use App\Models\User;
use App\Notifications\LoanRequestNotification;
use App\Notifications\LoanStatusNotification;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class LoanController extends Controller
{
    /**
     * 💰 الموظف يطلب سلفة من مدير فرعه
     */
    public function store(Request $request)
    {
        $employee = $request->user();

        if ($employee->type !== 'employee') {
            return response()->json(['error' => '❌ غير مصرح لك بطلب سلفة.'], 403);
        }

        $branchManager = $employee->branch?->manager;

        if (!$branchManager) {
            return response()->json(['error' => '⚠️ لا يوجد مدير لهذا الفرع حالياً.'], 400);
        }

        $validated = $request->validate([
            'amount' => 'required|numeric|min:1',
            'reason' => 'required|string|max:500',
        ]);

        $loan = Loan::create([
            'employee_id' => $employee->id,
            'branch_manager_id' => $branchManager->id,
            'amount' => $validated['amount'],
            'reason' => $validated['reason'],
        ]);

        $branchManager->notify(new LoanRequestNotification($loan));

        return response()->json([
            'message' => '✅ تم إرسال طلب السلفة بنجاح.',
            'loan' => $loan
        ], 201);
    }

    /**
     * 📋 مدير الفرع يعرض طلبات السلف لموظفي فرعه فقط
     */
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->type !== 'branch-manager') {
            return response()->json(['error' => '❌ غير مصرح لك بعرض السلف.'], 403);
        }

        $loans = Loan::with('employee')
            ->where('branch_manager_id', $user->id)
            ->latest()
            ->get();

        return response()->json(['loans' => $loans]);
    }

    /**
     * ✅ الموافقة على السلفة
     */
    public function approve($id)
    {
        $loan = Loan::findOrFail($id);
        $user = auth()->user();

        if ($user->type !== 'branch-manager' || $loan->branch_manager_id !== $user->id) {
            return response()->json(['error' => '❌ غير مصرح لك بالموافقة على هذه السلفة.'], 403);
        }
        if ($loan->status !== 'pending') {
            return response()->json(['error' => '❌ تم البت في هذه السلفة بالفعل.'], 422);
        }

        $loan->update(['status' => 'approved']);
        $loan->employee->notify(new LoanStatusNotification($loan));

        return response()->json(['message' => '✅ تم الموافقة على السلفة.']);
    }

    /**
     * ❌ رفض السلفة
     */
    public function reject($id)
    {
        $loan = Loan::findOrFail($id);
        $user = auth()->user();

        if ($user->type !== 'branch-manager' || $loan->branch_manager_id !== $user->id) {
            return response()->json(['error' => '❌ غير مصرح لك برفض هذه السلفة.'], 403);
        }
        if ($loan->status !== 'pending') {
            return response()->json(['error' => '❌ تم البت في هذه السلفة بالفعل.'], 422);
        }

        $loan->update(['status' => 'rejected']);
        $loan->employee->notify(new LoanStatusNotification($loan));

        return response()->json(['message' => '🚫 تم رفض السلفة.']);
    }

    /**
     * 📋 عرض كل السلف الخاصة بالموظف نفسه
     */
    public function myLoans(Request $request)
    {
        $employee = $request->user();

        if ($employee->type !== 'employee') {
            return response()->json(['error' => '❌ غير مصرح لك بعرض السلف.'], 403);
        }

        $loans = Loan::where('employee_id', $employee->id)
            ->latest()
            ->get();

        return response()->json(['loans' => $loans]);
    }

    /**
     * 🔍 عرض سلفة واحدة خاصة بالموظف
     */
    public function show($id, Request $request)
    {
        $employee = $request->user();
        $loan = Loan::where('id', $id)
            ->where('employee_id', $employee->id)
            ->first();

        if (!$loan) {
            return response()->json(['error' => '⚠️ السلفة غير موجودة أو غير تابعة لك.'], 404);
        }

        return response()->json(['loan' => $loan]);
    }

    /**
     * ✏️ تعديل السلفة (فقط إذا لم تُقبل أو تُرفض بعد)
     */
    public function update(Request $request, $id)
    {
        $employee = $request->user();

        $loan = Loan::where('id', $id)
            ->where('employee_id', $employee->id)
            ->first();

        if (!$loan) {
            return response()->json(['error' => '⚠️ السلفة غير موجودة أو غير تابعة لك.'], 404);
        }

        if (in_array($loan->status, ['approved', 'rejected'])) {
            return response()->json(['error' => '🚫 لا يمكن تعديل سلفة تم البت فيها.'], 403);
        }

        $validated = $request->validate([
            'amount' => 'sometimes|numeric|min:1',
            'reason' => 'sometimes|string|max:500',
        ]);

        $loan->update($validated);

        return response()->json([
            'message' => '✅ تم تعديل السلفة بنجاح.',
            'loan' => $loan
        ]);
    }

    /**
     * 🗑️ حذف السلفة (فقط إذا لم تُقبل أو تُرفض بعد)
     */
    public function destroy($id, Request $request)
    {
        $employee = $request->user();

        $loan = Loan::where('id', $id)
            ->where('employee_id', $employee->id)
            ->first();

        if (!$loan) {
            return response()->json(['error' => '⚠️ السلفة غير موجودة أو غير تابعة لك.'], 404);
        }

        if (in_array($loan->status, ['approved', 'rejected'])) {
            return response()->json(['error' => '🚫 لا يمكن حذف سلفة تم البت فيها.'], 403);
        }

        $loan->delete();

        return response()->json(['message' => '🗑️ تم حذف السلفة بنجاح.']);
    }
}