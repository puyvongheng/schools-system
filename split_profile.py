import os

base_dir = r"E:\laravel\laravel _vue\New folder\myapp\routes\students"

files = {
    'my-transcripts.php': '''<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Score\TranscriptController;

Route::get('/myTranscript', [TranscriptController::class, 'myTranscript'])
    ->name('transcript.myTranscript');
''',

    'student-portals.php': '''<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Student\Portal\StudentPortalController;

Route::get('/myAttendance', [StudentPortalController::class, 'myAttendance'])
    ->name('student.myAttendance');

Route::get('/myPayment', [StudentPortalController::class, 'myPayment'])
    ->name('student.myPayment');
''',

    'student-timetables.php': '''<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Student\Portal\StudentTimetableController;

Route::get('/myTimetables', [StudentTimetableController::class, 'myTimetables'])
    ->name('student.myTimetables');
'''
}

for filename, content in files.items():
    filepath = os.path.join(base_dir, filename)
    with open(filepath, 'w', encoding='utf-8') as f:
        f.write(content)
    print(f"Created {filename}")

profile_file = os.path.join(base_dir, "my_profile.php")
if os.path.exists(profile_file):
    os.remove(profile_file)
    print("Removed my_profile.php")
