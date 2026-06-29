<?php

namespace App\Http\Controllers\Educational\timetable;

use App\Http\Controllers\Controller;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\timetable\Room;
use App\Models\Educational\Timetable\StudyShift;
use App\Models\Educational\Timetable\TimeSlot;
use App\Models\Educational\Timetable\Timetable;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;

class RoomUsageController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:timetables.timetables.view', only: ['index', 'pdf']),
        ];
    }

    public function index(Request $request)
    {
        $data = $this->getRoomUsageData($request);

        return Inertia::render('Educational/timetables/RoomUsage', $data);
    }

    public function pdf(Request $request)
    {
        $data = $this->getRoomUsageData($request);

        $mpdf = PdfService::createMpdf([
            'format' => 'A4-L',
            'margin_top' => 10,
            'margin_bottom' => 10,
            'margin_left' => 10,
            'margin_right' => 10,
        ]);

        $html = view('educational.pdf.timetable.room_usage_pdf', $data)->render();
        $mpdf->WriteHTML($html);

        return $mpdf->Output('room-usage-'.now()->format('Ymd_His').'.pdf', 'I');
    }

    private function getRoomUsageData(Request $request)
    {
        $selectedAcademicYearId = $request->input('academic_year_id') ?? AcademicYear::latest('id')->value('id');
        $selectedSemesterId = $request->input('semester_id') ?? Semester::where('academic_year_id', $selectedAcademicYearId)->first()?->id;
        $selectedShiftId = $request->input('shift_id') ?? StudyShift::first()?->id;

        $rooms = Room::select('id', 'name')->orderBy('name')->get();
        $timeSlots = TimeSlot::where('shift_id', $selectedShiftId)
            ->orderBy('session_time_start')
            ->get()
            ->map(fn ($ts) => [
                'id' => $ts->id,
                'session_day' => trim($ts->session_day),
                'session_time_start' => substr($ts->session_time_start, 0, 5),
                'session_time_end' => substr($ts->session_time_end, 0, 5),
                'label' => trim($ts->label),
            ]);

        $timetables = Timetable::with(['room', 'subject', 'teacher.userInformation'])
            ->where('academic_year_id', $selectedAcademicYearId)
            ->where('semester_id', $selectedSemesterId)
            ->where('shift_id', $selectedShiftId)
            ->get();

        $grouped = [];
        $existingDays = $timeSlots->pluck('session_day')->unique()->toArray();

        foreach ($existingDays as $day) {
            $daySlots = $timeSlots->filter(fn ($ts) => $ts['session_day'] === $day);
            if ($daySlots->isEmpty()) {
                continue;
            }

            $grouped[$day] = [];
            foreach ($daySlots as $ts) {
                $timeKey = $ts['session_time_start'].' - '.$ts['session_time_end'];
                $grouped[$day][$timeKey] = [
                    'label' => $ts['label'],
                    'rooms' => [],
                ];

                foreach ($rooms as $room) {
                    $match = $timetables->filter(fn ($t) => $t->time_slots_id == $ts['id'] &&
                        $t->room_id == $room->id
                    )->first();

                    $grouped[$day][$timeKey]['rooms'][$room->id] = $match ? [
                        'subject' => $match->subject->name ?? '-',
                        'teacher' => $match->teacher->userInformation->last_name ?? '-',
                    ] : null;
                }
            }
        }

        return [
            'grouped' => $grouped,
            'rooms' => $rooms,
            'options' => [
                'academic_years' => AcademicYear::getCachedList(),
                'semesters' => Semester::getCachedList($selectedAcademicYearId),
                'shifts' => StudyShift::getCachedList(),
            ],
            'filters' => [
                'academic_year_id' => (int) $selectedAcademicYearId,
                'semester_id' => (int) $selectedSemesterId,
                'shift_id' => (int) $selectedShiftId,
                'academic_year_name' => AcademicYear::find($selectedAcademicYearId)?->name,
                'semester_name' => Semester::find($selectedSemesterId)?->name,
                'shift_name' => StudyShift::find($selectedShiftId)?->name,
            ],
        ];
    }
}
