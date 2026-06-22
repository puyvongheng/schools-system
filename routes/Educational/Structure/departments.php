<?php

use App\Http\Controllers\Educational\structure\DepartmentController;
use Illuminate\Support\Facades\Route;

Route::get('educational/departments-export-pdf', [DepartmentController::class, 'pdf'])->name('departments.pdf');
Route::post('departments/batch-destroy', [DepartmentController::class, 'batchDestroy'])->name('departments.batch-destroy');
Route::post('departments/{id}/restore', [DepartmentController::class, 'restore'])->name('departments.restore');
Route::resource('departments', DepartmentController::class);
Route::get('departments/faculty/{faculty}', [DepartmentController::class, 'departmentsByFaculty']);
