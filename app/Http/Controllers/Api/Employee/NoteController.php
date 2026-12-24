<?php

namespace App\Http\Controllers\Api\Employee;

use App\Models\Note;
use App\Models\User;
use App\Notifications\NewNoteNotification;
use App\Notifications\NoteReviewedNotification;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class NoteController extends Controller
{
    /**
     *  الموظف يرسل ملاحظة لمدير الفرع الخاص به
     */
    public function store(Request $request)
    {
        $employee = $request->user();

        if ($employee->type !== 'employee') {
            return response()->json(['error' => ' غير مصرح لك بإرسال ملاحظات.'], 403);
        }

        //  جلب مدير الفرع من خلال الفرع المرتبط بالموظف
        $branchManager = $employee->branch?->manager;

        if (!$branchManager) {
            return response()->json(['error' => '⚠️ لا يوجد مدير لهذا الفرع حالياً.'], 400);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:1000',
        ]);

        $note = Note::create([
            'employee_id' => $employee->id,
            'branch_manager_id' => $branchManager->id,
            'title' => $validated['title'],
            'description' => $validated['description'],
        ]);

        $branchManager->notify(new NewNoteNotification($note));

        return response()->json([
            'message' => '✅ تم إرسال الملاحظة بنجاح.',
            'note' => $note
        ], 201);
    }

    /**
     * 👀 مدير الفرع يعرض الملاحظات الخاصة بموظفي فرعه فقط
     */
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->type !== 'branch-manager') {
            return response()->json(['error' => ' غير مصرح لك بعرض هذه الملاحظات.'], 403);
        }

        $notes = Note::with('employee')
            ->where('branch_manager_id', $user->id)
            ->latest()
            ->get();

        return response()->json(['notes' => $notes]);
    }

    /**
     * 🟢 تعليم الملاحظة كمراجعة
     */
    public function markReviewed($id)
    {
        $note = Note::findOrFail($id);
        $user = auth()->user();

        if ($user->type !== 'branch-manager' || $note->branch_manager_id !== $user->id) {
            return response()->json(['error' => ' غير مصرح لك بمراجعة هذه الملاحظة.'], 403);
        }
        if ($note->status === 'reviewed') {
            return response()->json(['error' => ' تمت مراجعة هذه الملاحظة بالفعل.'], 422);
        }

        $note->update(['status' => 'reviewed']);
        $note->employee->notify(new NoteReviewedNotification($note));

        return response()->json(['message' => '✅ تم مراجعة الملاحظة بنجاح.']);
    }

    /**
     * 📋 عرض كل الملاحظات الخاصة بالموظف نفسه
     */
    public function myNotes(Request $request)
    {
        $employee = $request->user();

        if ($employee->type !== 'employee') {
            return response()->json(['error' => ' غير مصرح لك بعرض هذه الملاحظات.'], 403);
        }

        $notes = Note::where('employee_id', $employee->id)
            ->latest()
            ->get();

        return response()->json(['notes' => $notes]);
    }

    /**
     * 🔍 عرض ملاحظة واحدة خاصة بالموظف
     */
    public function show($id, Request $request)
    {
        $employee = $request->user();
        $note = Note::where('id', $id)
            ->where('employee_id', $employee->id)
            ->first();

        if (!$note) {
            return response()->json(['error' => '⚠️ الملاحظة غير موجودة أو غير تابعة لك.'], 404);
        }

        return response()->json(['note' => $note]);
    }

    /**
     * ✏️ تعديل ملاحظة خاصة بالموظف (فقط إذا لم تُراجع بعد)
     */
    public function update(Request $request, $id)
    {
        $employee = $request->user();

        $note = Note::where('id', $id)
            ->where('employee_id', $employee->id)
            ->first();

        if (!$note) {
            return response()->json(['error' => '⚠️ الملاحظة غير موجودة أو غير تابعة لك.'], 404);
        }

        if ($note->status === 'reviewed') {
            return response()->json(['error' => ' لا يمكن تعديل ملاحظة تم مراجعتها.'], 403);
        }

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'sometimes|string|max:1000',
        ]);

        $note->update($validated);

        return response()->json([
            'message' => '✅ تم تعديل الملاحظة بنجاح.',
            'note' => $note
        ]);
    }

    /**
     * 🗑️ حذف ملاحظة خاصة بالموظف (فقط إذا لم تُراجع بعد)
     */
    public function destroy($id, Request $request)
    {
        $employee = $request->user();

        $note = Note::where('id', $id)
            ->where('employee_id', $employee->id)
            ->first();

        if (!$note) {
            return response()->json(['error' => '⚠️ الملاحظة غير موجودة أو غير تابعة لك.'], 404);
        }

        if ($note->status === 'reviewed') {
            return response()->json(['error' => ' لا يمكن حذف ملاحظة تم مراجعتها.'], 403);
        }

        $note->delete();

        return response()->json(['message' => ' تم حذف الملاحظة بنجاح.']);
    }
}
