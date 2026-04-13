<?php

namespace App\Http\Controllers\Educational\Student;

use App\Http\Controllers\Controller;
use App\Models\Educational\Student\{StudentLeaveRequest, LeaveApproval};
use App\Models\Educational\Calendar\{AcademicYear, Semester};
use App\Models\Educational\Student\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Carbon\Carbon;
use App\Services\Notification\TelegramFluent;
use App\Models\UserInformation\TelegramUser;
use App\Models\Educational\Teacher\Teacher;

class StudentLeaveRequestController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = StudentLeaveRequest::with(['student.userInformation', 'approvals.approver', 'academicYear', 'semester', 'teacher.userInformation', 'subject']);

        if ($user->student) {
            $query->where('student_id', $user->student->id);
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        $leaveRequests = $query->orderBy('created_at', 'desc')->get();

        return Inertia::render('Educational/Student/Leave/Index', [
            'leaveRequests' => $leaveRequests,
            'academicYears' => AcademicYear::all(),
            'semesters' => Semester::all(),
            'students' => Student::with('userInformation')->get(),
            'subjects' => \App\Models\Educational\Structure\Subject::all(),
            'teachers' => \App\Models\Educational\Teacher\Teacher::with('userInformation')->get(),
            'filters' => $request->all(),
        ]);
    }

    public function approvalIndex(Request $request)
    {
        $query = StudentLeaveRequest::with(['student.userInformation', 'approvals.approver', 'teacher.userInformation', 'subject']);

        if ($request->status && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $leaveRequests = $query->orderBy('created_at', 'desc')->get();

        return Inertia::render('Educational/Teacher/Leave/Approval', [
            'leaveRequests' => $leaveRequests,
            'filters' => $request->all(),
        ]);
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        if (!$user->student) {
            return back()->with('error', 'Only students can request leave.');
        }

        $validated = $request->validate([
            'leave_type' => 'required|string',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string',
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'semester_id' => 'nullable|exists:semesters,id',
            'teacher_id' => 'nullable|exists:teachers,id',
            'subject_id' => 'nullable|exists:subjects,id',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ]);
        $start = Carbon::parse($request->start_date);
        $end = Carbon::parse($request->end_date);
        $validated['total_days'] = $start->diffInDays($end) + 1;
        $validated['student_id'] = $user->student->id;
        $validated['status'] = 'pending';

        if ($request->hasFile('attachment')) {
            $path = $request->file('attachment')->store('leave_attachments', 'public');
            $validated['attachment'] = $path;
        }

        $leaveRequest = StudentLeaveRequest::create($validated);

        // Send Telegram Notification to Teacher
        if ($leaveRequest->teacher_id) {
            $teacher = Teacher::with('userInformation')->find($leaveRequest->teacher_id);
            if ($teacher && $teacher->userInformation && $teacher->userInformation->user_id) {
                $telegramUser = TelegramUser::where('user_id', $teacher->userInformation->user_id)->first();
                if ($telegramUser) {
                    $studentName = $user->student->userInformation->full_name ?? 'សិស្ស';
                    $startDate = Carbon::parse($leaveRequest->start_date)->format('d-m-Y');
                    $endDate = Carbon::parse($leaveRequest->end_date)->format('d-m-Y');

                    $msg = "📢 <b>ពាក្យសុំច្បាប់ថ្មី (New Leave Request)</b>\n\n";
                    $msg .= "👤 <b>សិស្ស:</b> {$studentName}\n";
                    $msg .= "📅 <b>កាលបរិច្ឆេទ:</b> {$startDate} ដល់ {$endDate}\n";
                    $msg .= "⏳ <b>ចំនួនថ្ងៃ:</b> {$leaveRequest->total_days} ថ្ងៃ\n";
                    $msg .= "📝 <b>មូលហេតុ:</b> {$leaveRequest->reason}\n";

                    TelegramFluent::make()
                        ->chat($telegramUser->telegram_id)
                        ->message($msg)
                        ->buttons([
                            ['text' => '✅ យល់ព្រម (Approve)', 'callback_data' => "approve_leave_{$leaveRequest->id}"],
                            ['text' => '❌ បដិសេធ (Reject)', 'callback_data' => "reject_leave_{$leaveRequest->id}"]
                        ])
                        ->send();
                }
            }
        }

        return back()->with('success', 'Leave request submitted successfully.');
    }

    public function approve(Request $request, StudentLeaveRequest $leaveRequest)
    {
        $validated = $request->validate([
            'status' => 'required|in:approved,rejected',
            'comment' => 'nullable|string',
        ]);

        // 1. Log the approval action
        LeaveApproval::create([
            'leave_request_id' => $leaveRequest->id,
            'approver_id' => Auth::id(),
            'status' => $validated['status'],
            'comment' => $validated['comment'],
            'is_final' => true,
        ]);

        // 2. Update the main request status
        $leaveRequest->update([
            'status' => $validated['status']
        ]);

        return back()->with('success', 'Leave request processed.');
    }

    public function destroy(StudentLeaveRequest $leaveRequest)
    {
        // Only student (owner) can cancel/delete if still pending
        if ($leaveRequest->status !== 'pending') {
            return back()->with('error', 'Cannot delete processed leave request.');
        }

        $leaveRequest->delete();
        return back()->with('success', 'Leave request cancelled.');
    }
}
