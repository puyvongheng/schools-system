<?php

namespace App\Http\Controllers\Educational\Applicants;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Educational\Curriculum\Curriculum;
use App\Models\Educational\Structure\{Major, DegreeLevel};
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Student\{
    Student,
    StudentEducation,
    StudentDocument,
    StudentEnrollment,
    StudentPayment,
    StudentRegistration,
};
use App\Models\Educational\PublicRegister\Applicant;
use App\Models\Educational\Timetable\StudyShift;
use App\Models\UserInformation\{UserInformation, Address};
use Illuminate\Support\Facades\{Storage,DB};
use Illuminate\Database\Eloquent\Builder;
use App\Helpers\FileHelper;
use App\Services\PdfService;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class AdminApplicantController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.applicants.view', only: ['index', 'show', 'pdf']),
            new Middleware('permission:academic.applicants.edit', only: ['update', 'updateStatus']),
            new Middleware('permission:academic.applicants.delete', only: ['destroy']),
        ];
    }
    private function applyFilters(Builder $query, Request $request)
    {
        $query->when($request->filled('search'), function ($q) use ($request) {
            $search = $request->search;
            $q->where(function ($subQ) use ($search) {
                $subQ->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('latin_first_name', 'like', "%{$search}%")
                    ->orWhere('latin_last_name', 'like', "%{$search}%")
                    ->orWhere('app_no', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhereHas('user', fn($u) => $u->where('email', 'like', "%{$search}%"))
                    ->orWhereHas('details', function ($d) use ($search) {
                        $d->where('father_phone', 'like', "%{$search}%")
                          ->orWhere('mother_phone', 'like', "%{$search}%");
                    });
            });
        });

        $query->when($request->status, function ($q, $status) {
            $statuses = is_array($status) ? $status : [$status];
            $q->whereIn('status', $statuses);
        });

        $query->when($request->program_id, fn($q, $v) => $q->where('major_degree_level_id', $v));
        $query->when($request->shift_id, fn($q, $v) => $q->where('shift_id', $v));

        $allowedSorts = ['id', 'created_at', 'updated_at', 'app_no', 'status'];

        if ($request->filled('sort_field') && in_array($request->sort_field, $allowedSorts)) {
            $direction = $request->sort_order === 'ascend' ? 'asc' : 'desc';
            if ($request->sort_order) {
                $query->orderBy($request->sort_field, $direction);
            }
        } else {
            $query->orderBy('created_at', 'desc');
        }
    }

    public function index(Request $request)
    {
        $query = Applicant::query()->with([
            'majorDegreeLevel:id,major_id,degree_level_id',
            'majorDegreeLevel.major:id,name',
            'majorDegreeLevel.degreeLevel:id,name',
            'shift:id,name',
            'user:id,email',
        ]);

        if ($request->filled('details')) {
            $query->with('details');
        }

        $this->applyFilters($query, $request);

        $applicants = $query
            ->paginate($request->per_page ?? 10)
            ->withQueryString();

        $dropdowns = [
            'academicYears' => AcademicYear::orderBy('name')->get(['id', 'name', 'generations']),
            'majors'        => Major::orderBy('name')->get(['id', 'name']),
            'degreeLevels'  => DegreeLevel::orderBy('name')->get(['id', 'name']),
            'shifts'        => StudyShift::orderBy('name')->get(['id', 'name']),
        ];

            $activities = \Spatie\Activitylog\Models\Activity::where('log_name', 'applicant')
            ->with('causer')
            ->latest()
            ->take(10)
            ->get()
            ->map(fn($a) => [
                'id' => $a->id,
                'description' => $a->description,
                'event' => $a->event,
                'causer_name' => $a->causer?->name ?? $a->causer?->email ?? 'System',
                'properties' => $a->properties,
                'created_at' => $a->created_at?->format('d/m/Y H:i'),
            ]);

        return Inertia::render('Educational/Applicants/Index', [
            'applicants' => $applicants,
            'dropdowns'  => $dropdowns,
            'activities' => $activities,
            'filters'    => $request->only([
                'search', 'status', 'program_id', 'shift_id', 'sort_field', 'sort_order',
            ]),
        ]);
    }

    public function pdf(Request $request)
    {
        $query = Applicant::query()->with([
            'majorDegreeLevel.major',
            'majorDegreeLevel.degreeLevel',
            'shift',
            'user',
        ]);

        $this->applyFilters($query, $request);
        $applicants = $query->get();

        $html = view('Educational.pdf.applicants.index', [
            'applicants' => $applicants,
            'exportedBy' => auth()->user()->email ?? 'System',
            'date'       => now()->format('d/m/Y'),
        ])->render();

        $mpdf = PdfService::createMpdf([
            'format' => 'A4-L',
        ]);

        $mpdf->SetTitle('របាយការណ៍បញ្ជីឈ្មោះអ្នកចុះឈ្មោះ');
        $mpdf->WriteHTML($html);
        return $mpdf->Output('applicants_report.pdf', 'I');
    }

    public function show($id)
    {
        $applicant = Applicant::with([
            'details',
            'payment',
            'user',
            'majorDegreeLevel.major',
            'majorDegreeLevel.degreeLevel',
            'shift',
        ])->findOrFail($id);

        $dropdowns = [
            'academicYears' => AcademicYear::orderBy('name')->get(['id', 'name']),
            'majors'        => Major::orderBy('name')->get(['id', 'name']),
            'degreeLevels'  => DegreeLevel::orderBy('name')->get(['id', 'name']),
            'shifts'        => StudyShift::orderBy('name')->get(['id', 'name']),
            'majorDegreeLevels' => \App\Models\Educational\Structure\MajorDegreeLevel::with(['major', 'degreeLevel'])->get(),
            'curriculums'   => Curriculum::where('major_degree_level_id', $applicant->major_degree_level_id)
                                ->where('shift_id', $applicant->shift_id)
                                ->where('year_level', $applicant->year_level ?: 1)
                                ->where('is_active', true)
                                ->with(['academicYear', 'semester', 'studyShift'])
                                ->get(),
        ];

        return Inertia::render('Educational/Applicants/Show', [
            'applicant' => $applicant,
            'dropdowns'  => $dropdowns,
        ]);
    }

    public function update(Request $request, $id)
    {
        $applicant = Applicant::findOrFail($id);
        
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'latin_first_name' => 'nullable|string|max:255',
            'latin_last_name' => 'nullable|string|max:255',
            'gender' => 'required|string',
            'dob' => 'nullable|date',
            'phone' => 'nullable|string|max:20',
            'job' => 'nullable|string|max:255',
            'shift_id' => 'nullable|exists:study_shifts,id',
            'year_level' => 'nullable|integer|min:1|max:6',
            'major_degree_level_id' => 'nullable|exists:major_degree_levels,id',
        ]);

        $applicant->update($validated);

        return redirect()->back()->with('success', 'Applicant updated successfully');
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:verified,rejected,admitted,pending',
            'note'   => 'nullable|string|max:500',
            'curriculum_id' => 'nullable|exists:curriculums,id',
            'with_registration' => 'nullable|boolean',
        ]);

        $applicant = Applicant::with(['details', 'user'])->findOrFail($id);

        try {
            return DB::transaction(function () use ($request, $applicant) {

                if ($request->status === 'verified' && $applicant->status !== 'verified') {

                    $curriculumId = $request->curriculum_id ?? $applicant->curriculum_id;

                    // Decrement available seats
                    if ($curriculumId) {
                        $curriculum = Curriculum::lockForUpdate()->find($curriculumId);

                        if ($curriculum) {
                            if ($curriculum->max_students <= 0) {
                                throw new \Exception('No seats left for this program/class.');
                            }
                            $curriculum->decrement('max_students');
                        }
                    }

                    $academicYear = AcademicYear::currentYear();
                    if (!$academicYear) {
                        throw new \Exception('No active academic year configured.');
                    }

                    $avatar = FileHelper::copyToStudent($applicant->photo, 'avatars');

                    $userInfo = UserInformation::updateOrCreate(
                        ['user_id' => $applicant->user_id],
                        [
                            'first_name'       => $applicant->first_name,
                            'last_name'        => $applicant->last_name,
                            'latin_first_name' => $applicant->latin_first_name,
                            'latin_last_name'  => $applicant->latin_last_name,
                            'gender'           => $applicant->gender,
                            'dob'              => $applicant->dob,
                            'profession'       => $applicant->job,
                            'phone'            => $applicant->phone,
                            'avatar'           => $avatar,
                        ]
                    );

                    $birthAddress = Address::updateOrCreate(
                        ['id' => $userInfo->birth_address_id],
                        [
                            'address_line1' => $applicant->details->pob_address_detail,
                            'village'       => $applicant->details->pob_village,
                            'commune'       => $applicant->details->pob_commune,
                            'district'      => $applicant->details->pob_district,
                            'province'      => $applicant->details->pob_province,
                            'country'       => 'Cambodia',
                        ]
                    );

                    $currentAddress = Address::updateOrCreate(
                        ['id' => $userInfo->current_address_id],
                        [
                            'address_line1' => $applicant->details->current_address_detail,
                            'village'       => $applicant->details->current_village,
                            'commune'       => $applicant->details->current_commune,
                            'district'      => $applicant->details->current_district,
                            'province'      => $applicant->details->current_province,
                            'country'       => 'Cambodia',
                        ]
                    );

                    $userInfo->update([
                        'birth_address_id'   => $birthAddress->id,
                        'current_address_id' => $currentAddress->id,
                    ]);

                    $student = Student::updateOrCreate(
                        ['code' => $applicant->app_no],
                        [
                            'user_information_id' => $userInfo->id,
                            'academic_year_id'    => $academicYear->id,
                            'status'              => 'active',
                        ]
                    );

                    // --- ASSIGN ROLE 'Student' ---
                    if ($applicant->user && !$applicant->user->hasRole('Student')) {
                        $applicant->user->assignRole('Student');
                    }

                    if ($request->with_registration && $curriculumId) {
                        $curriculum = Curriculum::find($curriculumId);
                        $mdl = $applicant->majorDegreeLevel;

                        // 🔍 Find correct fee from tuition_fees table
                        $tuitionFeeRecord = \App\Models\Educational\TuitionFee\TuitionFee::where([
                            'major_degree_level_id' => $mdl?->id,
                            'academic_year_id'      => $academicYear->id,
                            'year_level'            => $curriculum?->year_level,
                        ])->first();

                        $baseFee = (float) ($tuitionFeeRecord ? $tuitionFeeRecord->fee_amount : ($curriculum?->price ?? $mdl?->tuition_fee ?? 0));
                        
                        // Calculate final fee with discount if any
                        $discount = (float) ($curriculum?->discount_value ?? 0);
                        $finalFee = $curriculum?->discount_type === 'percent' 
                            ? ($baseFee - ($baseFee * $discount / 100))
                            : ($baseFee - $discount);

                        // Create Student Registration (Financial Record)
                        $registration = StudentRegistration::updateOrCreate(
                            [
                                'student_id'            => $student->id,
                                'academic_year_id'      => $academicYear->id,
                                'major_degree_level_id' => $mdl?->id,
                                'year_level'            => $curriculum?->year_level ?? 1,
                            ],
                            [
                                'total_fee'       => $baseFee,
                                'discount_amount' => $curriculum?->discount_type === 'percent' ? ($baseFee * $discount / 100) : $discount,
                                'final_fee'       => $finalFee,
                                'status'          => 'pending',
                            ]
                        );

                        // Link Enrollment to Registration
                        $studentEnrollment = StudentEnrollment::updateOrCreate(
                            [
                                'student_id'       => $student->id,
                                'curriculum_id'    => $curriculumId,
                            ],
                            [
                                'student_registration_id' => $registration->id,
                                'academic_year_id'        => $academicYear->id,
                                'semester_id'             => $curriculum?->semester_id,
                                'status'                  => 'active',
                            ]
                        );
                    }

                    if ($applicant->details) {
                        StudentEducation::updateOrCreate(
                            ['student_id' => $student->id],
                            [
                                'high_school_name' => $applicant->details->high_school_name,
                                'high_school_year' => $applicant->details->high_school_year,
                                'diploma_no'       => $applicant->details->diploma_no,
                                'diploma_grade'    => $applicant->details->diploma_grade,
                            ]
                        );

                        $identityCardPhoto = FileHelper::copyToStudent(
                            $applicant->details->identity_card_photo,
                            'students/identity_cards'
                        );
                        $diplomaImage = FileHelper::copyToStudent(
                            $applicant->details->high_school_diploma_image,
                            'students/diplomas'
                        );

                        StudentDocument::updateOrCreate(
                            ['student_id' => $student->id],
                            [
                                'identity_card_no'          => $applicant->details->identity_card_no,
                                'identity_card_photo'       => $identityCardPhoto,
                                'high_school_diploma_image' => $diplomaImage,
                            ]
                        );

                        // Dad
                        if ($applicant->details->father_first_name) {
                            $query = UserInformation::where('gender', 'male');
                            
                            if (!empty($applicant->details->father_phone)) {
                                $query->where('phone', $applicant->details->father_phone);
                            } else {
                                $query->where('first_name', $applicant->details->father_first_name)
                                      ->where('last_name', $applicant->details->father_last_name);
                            }
                            
                            $dadInfo = $query->first();

                            if (!$dadInfo) {
                                $dadInfo = UserInformation::create([
                                    'first_name' => $applicant->details->father_first_name,
                                    'last_name'  => $applicant->details->father_last_name,
                                    'profession' => $applicant->details->father_job ?? null,
                                    'phone'      => $applicant->details->father_phone,
                                    'gender'     => 'male',
                                ]);
                            }
                            $userInfo->update(['dad_user_information_id' => $dadInfo->id]);
                        }

                        // Mom
                        if ($applicant->details->mother_first_name) {
                            $query = UserInformation::where('gender', 'female');
                            
                            if (!empty($applicant->details->mother_phone)) {
                                $query->where('phone', $applicant->details->mother_phone);
                            } else {
                                $query->where('first_name', $applicant->details->mother_first_name)
                                      ->where('last_name', $applicant->details->mother_last_name);
                            }
                            
                            $momInfo = $query->first();

                            if (!$momInfo) {
                                $momInfo = UserInformation::create([
                                    'first_name' => $applicant->details->mother_first_name,
                                    'last_name'  => $applicant->details->mother_last_name,
                                    'profession' => $applicant->details->mother_job ?? null,
                                    'phone'      => $applicant->details->mother_phone,
                                    'gender'     => 'female',
                                ]);
                            }
                            $userInfo->update(['mom_user_information_id' => $momInfo->id]);
                        }
                    }

                    if ($applicant->payment?->receipt_image) {
                        Storage::disk('public')->delete($applicant->payment->receipt_image);
                    }
                    optional($applicant->payment)->delete();
                    optional($applicant->details)->delete();
                    $applicant->delete();

                    return redirect()
                        ->route('admin.applicants.index')
                        ->with('success', 'Applicant has been verified and moved to Student list successfully.');

                } else {
                    $applicant->update([
                        'status' => $request->status,
                        'note'   => $request->note ?? $applicant->note,
                    ]);

                    return redirect()->back()
                        ->with('success', 'Status updated to ' . strtoupper($request->status));
                }
            });

        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $applicant = Applicant::with('details', 'user')->findOrFail($id);

        if ($applicant->status !== 'rejected') {
            return redirect()->back()->with('error', 'Only rejected applicants can be deleted.');
        }

        DB::transaction(function () use ($applicant) {
            if ($applicant->photo) {
                Storage::disk('public')->delete($applicant->photo);
            }

            if ($applicant->details) {
                foreach (['identity_card_photo', 'high_school_diploma_image'] as $field) {
                    if ($applicant->details->$field) {
                        Storage::disk('public')->delete($applicant->details->$field);
                    }
                }
            }

            if ($applicant->payment?->receipt_image) {
                Storage::disk('public')->delete($applicant->payment->receipt_image);
            }

            if ($applicant->user) {
                $hasUserInformation = $applicant->user->userInformation !== null;
                $hasStudent         = $applicant->user->student !== null;
                $hasTeacher         = $applicant->user->teacher !== null;

                if (!$hasUserInformation && !$hasStudent && !$hasTeacher) {
                    $applicant->user->delete();
                }
            }

            optional($applicant->details)->delete();
            $applicant->delete();
        });

        return redirect()
            ->route('admin.applicants.index')
            ->with('success', 'Rejected applicant deleted successfully.');
    }
}
