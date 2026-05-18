filepath = r"E:\laravel\laravel _vue\New folder\myapp\app\Http\Controllers\Dashboard\DashboardTeacherController.php"
with open(filepath, 'r', encoding='utf-8') as f:
    content = f.read()

old_ay_sem_logic = """        // Current Academic Year Selection logic
        if (!$academicYearId) {
            $currentAY = AcademicYear::where('start_date', '<=', now())
                ->where('end_date', '>=', now())
                ->first();
            
            if (!$currentAY) {
                $currentAY = AcademicYear::orderByDesc('id')->first();
            }
            $academicYearId = $currentAY ? $currentAY->id : null;
        }

        $selectedAY = AcademicYear::with(['semesters' => function($q) {
            $q->orderBy('id');
        }])->find($academicYearId);

        if (!$semesterId && $selectedAY && $selectedAY->semesters->isNotEmpty()) {
            $semesterId = $selectedAY->semesters->first()->id;
        }

        $selectedSemester = \App\Models\Educational\Calendar\Semester::find($semesterId);"""

new_ay_sem_logic = """        $allAYs = AcademicYear::getCachedList();
        $allSemesters = \\App\\Models\\Educational\\Calendar\\Semester::getCachedList();

        // Current Academic Year Selection logic
        if (!$academicYearId) {
            $currentAY = $allAYs->first(function($ay) {
                return $ay->start_date <= now() && $ay->end_date >= now();
            }) ?? $allAYs->sortByDesc('id')->first();
            
            $academicYearId = $currentAY ? $currentAY->id : null;
        }

        $selectedAY = $allAYs->firstWhere('id', $academicYearId);
        $aySemesters = $academicYearId ? $allSemesters->where('academic_year_id', $academicYearId)->sortBy('id')->values() : collect();

        if (!$semesterId && $aySemesters->isNotEmpty()) {
            $semesterId = $aySemesters->first()->id;
        }

        $selectedSemester = $allSemesters->firstWhere('id', $semesterId);"""

content = content.replace(old_ay_sem_logic, new_ay_sem_logic)

old_map = """            ->map(function($item) {
                $ay = AcademicYear::find($item->academic_year_id);
                $sem = \App\Models\Educational\Calendar\Semester::find($item->semester_id);"""
new_map = """            ->map(function($item) use ($allAYs, $allSemesters) {
                $ay = $allAYs->firstWhere('id', $item->academic_year_id);
                $sem = $allSemesters->firstWhere('id', $item->semester_id);"""
content = content.replace(old_map, new_map)

old_opt = """            'options' => [
                'academicYears' => AcademicYear::orderByDesc('id')->get(['id', 'name']),
                'semesters' => $selectedAY ? $selectedAY->semesters()->orderBy('id')->get(['id', 'name']) : []
            ],"""
new_opt = """            'options' => [
                'academicYears' => $allAYs->map(fn($ay) => ['id' => $ay->id, 'name' => $ay->name])->values(),
                'semesters' => $aySemesters->map(fn($s) => ['id' => $s->id, 'name' => $s->name])->values()
            ],"""
content = content.replace(old_opt, new_opt)

# myEvaluation method replace
old_my_eval_opt = """            'options' => [
                'academicYears' => AcademicYear::orderByDesc('id')->get(['id', 'name']),
                'semesters' => Semester::orderBy('name')->get(['id', 'name', 'academic_year_id'])
            ]"""
new_my_eval_opt = """            'options' => [
                'academicYears' => AcademicYear::getCachedList()->map(fn($ay) => ['id' => $ay->id, 'name' => $ay->name])->values(),
                'semesters' => \\App\\Models\\Educational\\Calendar\\Semester::getCachedList()->map(fn($s) => ['id' => $s->id, 'name' => $s->name, 'academic_year_id' => $s->academic_year_id])->values()
            ]"""
content = content.replace(old_my_eval_opt, new_my_eval_opt)

with open(filepath, 'w', encoding='utf-8') as f:
    f.write(content)
