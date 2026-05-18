<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\structure\DepartmentController;

Route::get('educational/departments-export-pdf', [DepartmentController::class, 'pdf'])->name('departments.pdf')->middleware('permission:academic.structures.view');
Route::post('departments/batch-destroy', [DepartmentController::class, 'batchDestroy'])->name('departments.batch-destroy')->middleware('permission:academic.structures.view');
Route::post('departments/{id}/restore', [DepartmentController::class, 'restore'])->name('departments.restore')->middleware('permission:academic.structures.delete');
Route::resource('departments', DepartmentController::class)->middleware('permission:academic.structures.view');
Route::get('departments/faculty/{faculty}', [DepartmentController::class, 'departmentsByFaculty'])->middleware('permission:academic.structures.view');
