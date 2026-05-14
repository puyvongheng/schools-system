<?php

namespace App\Http\Controllers\Educational\Leave;

use App\Http\Controllers\Controller;
use App\Models\Educational\Leave\TeacherLeaveRequest;
use App\Models\Educational\Leave\TeacherLeaveApproval;
use App\Models\Educational\Teacher\Teacher;
use App\Models\Educational\Timetable\Timetable;
use App\Models\Educational\Student\StudentEnrollment;
use App\Models\Educational\Curriculum\Curriculum;
use App\Models\UserInformation\TelegramUser;
use App\Services\Notification\TelegramFluent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Carbon\Carbon;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class TeacherLeaveRequestController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('auth'),
            new Middleware('permission:academic.leaves.view', only: ['approvalIndex']),
            new Middleware('permission:academic.leaves.edit', only: ['approve']),
        ];
    }
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = TeacherLeaveRequest::with(['teacher.userInformation', 'approvals.approver']);

        // If user is a teacher, show only their requests
        if ($user->teacher) {
            $query->where('teacher_id', $user->teacher->id);
        }

        if ($request->status && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $leaveRequests = $query->orderBy('created_at', 'desc')->get();

        return Inertia::render('Educational/Leave/teachers/Index', [
            'leaveRequests' => $leaveRequests,
            'filters' => $request->all(),
        ]);
    }

    public function approvalIndex(Request $request)
    {
        // Only for admins/dept heads
        $query = TeacherLeaveRequest::with(['teacher.userInformation', 'approvals.approver']);

        if ($request->status && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $leaveRequests = $query->orderBy('created_at', 'desc')->get();

        return Inertia::render('Educational/Leave/teachers/Approval', [
            'leaveRequests' => $leaveRequests,
            'filters' => $request->all(),
        ]);
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        if (!$user->teacher) {
            return back()->with('error', 'Only teachers can request leave.');
        }

        $validated = $request->validate([
            'leave_type' => 'required|string',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ]);

        $start = Carbon::parse($request->start_date);
        $end = Carbon::parse($request->end_date);
        $validated['total_days'] = $start->diffInDays($end) + 1;
        $validated['teacher_id'] = $user->teacher->id;
        $validated['status'] = 'pending';

        if ($request->hasFile('attachment')) {
            $path = $request->file('attachment')->store('teacher_leave_attachments', 'public');
            $validated['attachment'] = $path;
        }

        TeacherLeaveRequest::create($validated);

        return back()->with('success', 'Leave request submitted successfully.');
    }

    public function approve(Request $request, TeacherLeaveRequest $leaveRequest)
    {
        $validated = $request->validate([
            'status' => 'required|in:approved,rejected',
            'comment' => 'nullable|string',
        ]);

        DB::transaction(function () use ($leaveRequest, $validated) {
            // 1. Record approval
            TeacherLeaveApproval::create([
                'leave_request_id' => $leaveRequest->id,
                'approver_id' => Auth::id(),
                'status' => $validated['status'],
                'comment' => $validated['comment'],
                'is_final' => true,
            ]);

            // 2. Update status
            $leaveRequest->update(['status' => $validated['status']]);

            // 3. If approved, process student notifications
            if ($validated['status'] === 'approved') {
                $this->notifyStudentsOfAbsence($leaveRequest);
            }
        });

        return back()->with('success', 'Leave request processed.');
    }

    protected function notifyStudentsOfAbsence(TeacherLeaveRequest $leaveRequest)
    {
        $startDate = Carbon::parse($leaveRequest->start_date);
        $endDate = Carbon::parse($leaveRequest->end_date);
        $teacher = $leaveRequest->teacher;
        $teacherName = $teacher->userInformation->full_name ?? 'គ្រូ';

        // Get all timetable entries for this teacher
        $timetables = Timetable::with(['timeSlot', 'subject'])->where('teacher_id', $teacher->id)->get();

        $notifiedStudentIds = [];

        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            $dayName = strtolower($date->format('l')); // 'monday', 'tuesday', etc.

            foreach ($timetables as $timetable) {
                if (strtolower($timetable->timeSlot->session_day ?? '') === $dayName) {

                    // Find matching curriculum to get students
                    $curriculums = Curriculum::where([
                        'major_degree_level_id' => $timetable->major_degree_level_id,
                        'academic_year_id' => $timetable->academic_year_id,
                        'generation_id' => $timetable->generation_id,
                        'semester_id' => $timetable->semester_id,
                        'year_level' => $timetable->year_level,
                    ])->get();

                    foreach ($curriculums as $curriculum) {
                        $enrollments = StudentEnrollment::where('curriculum_id', $curriculum->id)
                            ->where('status', 'active')
                            ->with('student.userInformation')
                            ->get();

                        foreach ($enrollments as $enrollment) {
                            $student = $enrollment->student;
                            if (in_array($student->id, $notifiedStudentIds))
                                continue;

                            $userId = $student->userInformation->user_id;
                            if ($userId) {
                                $tgUser = TelegramUser::where('user_id', $userId)->first();
                                if ($tgUser) {
                                    $this->sendAbsenceNotification($tgUser->telegram_id, $teacherName, $timetable->subject->name ?? 'មិនស្គាល់', $date->format('d-m-Y'));
                                    $notifiedStudentIds[] = $student->id;
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    protected function sendAbsenceNotification($chatId, $teacherName, $subjectName, $date)
    {
        $msg = "📢 <b>ដំណឹងអំពីការឈប់សម្រាករបស់គ្រូ (Teacher Absence)</b>\n\n";
        $msg .= "👨‍🏫 <b>លោកគ្រូ/អ្នកគ្រូ:</b> {$teacherName}\n";
        $msg .= "📚 <b>មុខវិជ្ជា:</b> {$subjectName}\n";
        $msg .= "📅 <b>ថ្ងៃឈប់:</b> {$date}\n\n";
        $msg .= "សូមប្អូនៗនិស្សិតទាំងអស់ជ្រាបជាដំណឹង និងតាមដានរង់ចាំព័ត៌មានបន្ថែម។ សាកលវិទ្យាល័យជាតិមានជ័យ សូមអរគុណ។";

        TelegramFluent::make()
            ->chat($chatId)
            ->message($msg)
            ->send();
    }

    public function destroy(TeacherLeaveRequest $teacherLeaveRequest)
    {
        if ($teacherLeaveRequest->status !== 'pending') {
            return back()->with('error', 'Cannot delete processed leave request.');
        }

        $teacherLeaveRequest->delete();
        return back()->with('success', 'Leave request cancelled.');
    }
}
