import os

base_dir = r"E:\laravel\laravel _vue\New folder\myapp\routes\teachers"
portal_file = os.path.join(base_dir, "portal.php")
profile_file = os.path.join(base_dir, "my_profile.php")
timetable_file = os.path.join(base_dir, "teacher-timetables.php")

# Read portal
with open(portal_file, 'r', encoding='utf-8') as f:
    portal_content = f.read()

# Append myAttendance to portal
new_portal_route = '''
Route::get('/myAttendance_teacher', [TeacherPortalController::class, 'myAttendance'])
    ->middleware(['auth', 'role:Teacher'])
    ->name('teacher.myAttendance');
'''
if 'myAttendance_teacher' not in portal_content:
    with open(portal_file, 'a', encoding='utf-8') as f:
        f.write(new_portal_route)

# Create teacher-timetables.php
timetable_content = '''<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Teacher\TeacherTimetableController;

Route::get('/myTimetables_teachers', [TeacherTimetableController::class, 'myTimetables'])
    ->name('teacher.myTimetables');
'''
with open(timetable_file, 'w', encoding='utf-8') as f:
    f.write(timetable_content)

# Delete my_profile.php
if os.path.exists(profile_file):
    os.remove(profile_file)

print("Done splitting teachers routes.")
