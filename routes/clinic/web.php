<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\clinic\ClinicDashboardController;
use App\Http\Controllers\clinic\DoctorController;
use App\Http\Controllers\clinic\PatientController;
use App\Http\Controllers\clinic\AppointmentController;
use App\Http\Controllers\clinic\ConsultationController;
use App\Http\Controllers\clinic\BillingController;
use App\Http\Controllers\clinic\InventoryController;
use App\Http\Controllers\clinic\ClinicPOSController;

Route::prefix('clinic')->name('clinic.')->middleware(['auth', 'verified'])->group(function () {

    // ── Dashboard ────────────────────────────────────────────────────────────
    Route::get('/dashboard', [ClinicDashboardController::class, 'index'])->name('dashboard');

    // ── Doctors ───────────────────────────────────────────────────────────────
    Route::get('/doctors', [DoctorController::class, 'index'])->name('doctors.index');
    Route::post('/doctors', [DoctorController::class, 'store'])->name('doctors.store');
    Route::put('/doctors/{doctor}', [DoctorController::class, 'update'])->name('doctors.update');
    Route::delete('/doctors/{doctor}', [DoctorController::class, 'destroy'])->name('doctors.destroy');

    // ── Patients ──────────────────────────────────────────────────────────────
    Route::get('/patients', [PatientController::class, 'index'])->name('patients.index');
    Route::get('/patients/{patient}', [PatientController::class, 'show'])->name('patients.show');
    Route::post('/patients', [PatientController::class, 'store'])->name('patients.store');
    Route::put('/patients/{patient}', [PatientController::class, 'update'])->name('patients.update');
    Route::delete('/patients/{patient}', [PatientController::class, 'destroy'])->name('patients.destroy');
    Route::post('/patients/{patient}/records', [PatientController::class, 'addRecord'])->name('patients.records.store');

    // ── Appointments ──────────────────────────────────────────────────────────
    Route::get('/appointments', [AppointmentController::class, 'index'])->name('appointments.index');
    Route::post('/appointments', [AppointmentController::class, 'store'])->name('appointments.store');
    Route::post('/appointments/{appointment}/status', [AppointmentController::class, 'updateStatus'])->name('appointments.status');
    Route::delete('/appointments/{appointment}', [AppointmentController::class, 'destroy'])->name('appointments.destroy');

    // ── Consultations ─────────────────────────────────────────────────────────
    Route::get('/appointments/{appointment}/consultation', [ConsultationController::class, 'show'])->name('consultations.show');
    Route::post('/appointments/{appointment}/consultation', [ConsultationController::class, 'store'])->name('consultations.store');
    Route::post('/consultations/{consultation}/prescriptions', [ConsultationController::class, 'addPrescription'])->name('prescriptions.store');
    Route::delete('/prescriptions/{prescription}', [ConsultationController::class, 'destroyPrescription'])->name('prescriptions.destroy');

    // ── Billing ───────────────────────────────────────────────────────────────
    Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
    Route::post('/consultations/{consultation}/billing', [BillingController::class, 'store'])->name('billing.store');
    Route::post('/billing/{bill}/pay', [BillingController::class, 'markPaid'])->name('billing.pay');

    // ── Inventory ─────────────────────────────────────────────────────────────
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::post('/inventory', [InventoryController::class, 'store'])->name('inventory.store');
    Route::put('/inventory/{inventory}', [InventoryController::class, 'update'])->name('inventory.update');
    Route::delete('/inventory/{inventory}', [InventoryController::class, 'destroy'])->name('inventory.destroy');
    Route::post('/inventory/batch', [InventoryController::class, 'addBatch'])->name('inventory.batch.store');
    Route::post('/inventory/category', [InventoryController::class, 'storeCategory'])->name('inventory.category.store');

    // ── POS ───────────────────────────────────────────────────────────────────
    Route::get('/pos', [ClinicPOSController::class, 'index'])->name('pos.index');
    Route::get('/pos/history', [ClinicPOSController::class, 'history'])->name('pos.history');
    Route::post('/pos', [ClinicPOSController::class, 'store'])->name('pos.store');
});
