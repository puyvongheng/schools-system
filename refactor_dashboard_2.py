filepath = r"E:\laravel\laravel _vue\New folder\myapp\app\Http\Controllers\Dashboard\DashboardTeacherController.php"
with open(filepath, 'r', encoding='utf-8') as f:
    content = f.read()

old_ay = "            $ay = AcademicYear::find($myRecord->academic_year_id);"
new_ay = "            $ay = AcademicYear::getCachedList()->firstWhere('id', $myRecord->academic_year_id);"
content = content.replace(old_ay, new_ay)

old_sem = "            $sem = Semester::find($myRecord->semester_id);"
new_sem = "            $sem = \\App\\Models\\Educational\\Calendar\\Semester::getCachedList()->firstWhere('id', $myRecord->semester_id);"
content = content.replace(old_sem, new_sem)

with open(filepath, 'w', encoding='utf-8') as f:
    f.write(content)
