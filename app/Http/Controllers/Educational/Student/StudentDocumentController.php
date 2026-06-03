<?php

namespace App\Http\Controllers\Educational\Student;

use App\Http\Controllers\Controller;
use App\Models\Educational\Student\StudentDocument;
use Illuminate\Http\Request;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class StudentDocumentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.students.view', only: ['show']),
            new Middleware('permission:academic.students.edit', only: ['update']),
        ];
    }

    public function show($studentId)
    {
        $document = StudentDocument::where('student_id', $studentId)->first();
        return response()->json([
            'success' => true,
            'data' => $document,
        ]);
    }
    public function update(Request $request, $studentId)
    {
        $data = $request->validate([
            'identity_card_no'          => 'nullable|string|max:50',
            'identity_card_photo'        => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'high_school_diploma_image'  => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        $document = StudentDocument::where('student_id', $studentId)->first();

        if ($request->hasFile('identity_card_photo')) {
            $data['identity_card_photo'] =
                $request->file('identity_card_photo')->store('documents/identity_cards', 'public');
        }

        if ($request->hasFile('high_school_diploma_image')) {
            $data['high_school_diploma_image'] =
                $request->file('high_school_diploma_image')->store('documents/diplomas', 'public');
        }

        $document = StudentDocument::updateOrCreate(
            ['student_id' => $studentId],
            $data
        );

        return response()->json([
            'success' => true,
            'data' => $document,
            'message' => 'ឯកសារសិស្សត្រូវបានរក្សាទុកដោយជោគជ័យ!',
        ]);
    }
}
