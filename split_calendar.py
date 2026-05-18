import os

base_dir = r"E:\laravel\laravel _vue\New folder\myapp\routes\Educational\Calendar"

files = {
    'academic-years.php': '''<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Calendar\AcademicYearController;

Route::middleware(['auth'])->group(function () {
    Route::get('academic-years/export/pdf', [AcademicYearController::class, 'pdf'])->name('academic-years.pdf');
    Route::get('academic-years/export/excle', [AcademicYearController::class, 'excle'])->name('academic-years.xls');
    Route::get('academic-years/export/csv', [AcademicYearController::class, 'csv'])->name('academic-years.csv');
    Route::post('academic-years/import', [AcademicYearController::class, 'import'])->name('academic-years.import');
    Route::post('academic-years/batch-destroy', [AcademicYearController::class, 'batchDestroy'])->name('academic-years.batch-destroy');
    Route::resource('academic-years', AcademicYearController::class);
    Route::patch('academic-years/{id}/status', [AcademicYearController::class, 'updateStatus'])->name('academic-years.update-status');
    Route::post('academic-years/{id}/restore', [AcademicYearController::class, 'restore'])->name('academic-years.restore');
});
''',

    'semesters.php': '''<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Calendar\SemesterController;

Route::middleware(['auth'])->group(function () {
    Route::get('semesters/export/pdf', [SemesterController::class, 'pdf'])->name('semesters.pdf');
    Route::get('semesters/export/excle', [SemesterController::class, 'excle'])->name('semesters.xls');
    Route::get('semesters/export/csv', [SemesterController::class, 'csv'])->name('semesters.csv');
    Route::post('semesters/import', [SemesterController::class, 'import'])->name('semesters.import');
    Route::post('semesters/batch-destroy', [SemesterController::class, 'batchDestroy'])->name('semesters.batch-destroy');
    Route::resource('semesters', SemesterController::class);
    Route::patch('semesters/{id}/status', [SemesterController::class, 'updateStatus'])->name('semesters.update-status');
});
'''
}

for filename, content in files.items():
    filepath = os.path.join(base_dir, filename)
    with open(filepath, 'w', encoding='utf-8') as f:
        f.write(content)
    print(f"Created {filename}")

calendar_file = os.path.join(base_dir, "Calendar.php")
if os.path.exists(calendar_file):
    os.remove(calendar_file)
    print("Removed Calendar.php")
