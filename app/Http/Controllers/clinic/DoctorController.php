<?php

namespace App\Http\Controllers\clinic;

use App\Http\Controllers\Controller;
use App\Models\clinic\ClinicDoctor;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DoctorController extends Controller
{
    public function index()
    {
        return Inertia::render('clinic/Doctors/Index', [
            'doctors' => ClinicDoctor::with('user')->orderBy('id', 'desc')->get(),
            'users' => User::orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'specialization' => 'nullable|string|max:100',
            'experience_years' => 'nullable|integer|min:0',
        ]);
        ClinicDoctor::create($validated);
        return redirect()->back()->with('success', 'Doctor added.');
    }

    public function update(Request $request, ClinicDoctor $doctor)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'specialization' => 'nullable|string|max:100',
            'experience_years' => 'nullable|integer|min:0',
        ]);
        $doctor->update($validated);
        return redirect()->back()->with('success', 'Doctor updated.');
    }

    public function destroy(ClinicDoctor $doctor)
    {
        $doctor->delete();
        return redirect()->back()->with('success', 'Doctor removed.');
    }
}
