<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    //សម្រាប់កាលវិភាគសិក្សា
    public function up(): void
    {

        //ម៉ោងសិក្សា
        Schema::create('time_slots', function (Blueprint $table) {
            $table->id()->comment('លេខសម្គាល់ម៉ោងសិក្សា (Primary Key)');
            $table->foreignId('shift_id')->nullable()->constrained('study_shifts')->nullOnDelete()->comment('វេនសិក្សា ឧ. ព្រឹក / ល្ងាច / យប់');
            $table->enum('slot_type', ['official', 'short_course', 'mixed'])->default('mixed')->comment('ប្រភេទម៉ោងសិក្សា: official=វគ្គផ្លូវការ, short_course=វគ្គខ្លី, mixed=ប្រើសម្រាប់ទាំងពីរ');
            $table->string('label', 100)->comment('ឧ. Session 1, Period 1, Slot A');
            $table->time('session_time_start')->comment('ម៉ោងចាប់ផ្តើម ឧ. 07:30');
            $table->time('session_time_end')->comment('ម៉ោងបញ្ចប់ ឧ. 09:00');
            $table->enum('session_day', ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'])->comment('ថ្ងៃសិក្សា ឧ. ចន្ទ, អង្គារ, ពុធ...');
            $table->boolean('is_active')->default(true)->comment('សកម្ម ឬមិនប្រើទៀត');
            $table->timestamps();
        });
        //ម៉ោងដែលគ្រូអាចបង្រៀនបាន
        Schema::create('teacher_teaching_time', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained()->onDelete('cascade');
            $table->foreignId('time_slot_id')->constrained('time_slots')->onDelete('cascade');
            $table->string('note')->nullable();
            $table->timestamps();
        });
        //កាវិភាគ
        Schema::create('timetables', function (Blueprint $table) {
            $table->id()->comment('លេខសម្គាល់តារាងម៉ោងសិក្សា (Primary Key)');
            $table->foreignId('major_id')->nullable()->constrained('majors')->nullOnDelete()->comment('ជំនាញសិក្សា (Major) ឧ. Computer Science, Accounting');
            $table->foreignId('major_degree_level_id')->constrained('major_degree_levels')->onDelete('cascade')->comment('ជំនាញ និងសញ្ញាបត្រដែលតម្លៃនេះប្រើប្រាស់');
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete()->comment('ឆ្នាំសិក្សា ឧ. 2024-2025');
            $table->foreignId('time_slots_id')->nullable()->constrained('time_slots')->nullOnDelete()->comment('time_slots');
            $table->foreignId('room_id')->nullable()->constrained('rooms')->nullOnDelete()->comment('បន្ទប់សិក្សា');
            $table->foreignId('shift_id')->nullable()->constrained('study_shifts')->nullOnDelete()->comment('វេនសិក្សា ឧ. ព្រឹក / ល្ងាច / យប់');
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete()->comment('មុខវិជ្ជា (Subject)');
            $table->foreignId('teacher_id')->nullable()->constrained('teachers')->nullOnDelete()->comment('គ្រូដែលបង្រៀនម៉ោងនេះ');
            $table->foreignId('semester_id')->nullable()->constrained('semesters')->nullOnDelete()->comment('ឧ. Semester 1, Term 2 ឬ ឆមាសទី១');
            $table->unsignedBigInteger('batch')->nullable()->comment('Batch number 1,2,3');
            // add
            $table->enum('year_level', ['1', '2', '3', '4'])->nullable()->comment('ឆ្នាំសិក្សា (ឆ្នាំទី១,២,៣...)');
            $table->foreignId('generation_id')->nullable()->constrained('academic_years')->nullOnDelete()->comment('ជំនាន់សិក្សា (ឧ. ជំនាន់ទី១៦)');
            $table->timestamps();
        });



        Schema::create('student_attendances', function (Blueprint $table) {

            $table->id();

            $table->foreignId('student_id')
                ->constrained('students')
                ->cascadeOnDelete();

            $table->foreignId('student_enrollment_id')
                ->constrained('student_enrollments')
                ->cascadeOnDelete();

            $table->foreignId('subject_id')
                ->constrained('subjects')
                ->cascadeOnDelete();

            $table->foreignId('time_slots_id')
                ->nullable()
                ->constrained('time_slots')
                ->cascadeOnDelete();

            // ដើម្បីឱ្យប្រើបានទាំងពីរ បងអាចអនុញ្ញាតឱ្យ subject_id ទៅជា nullable()។ បើវា null មានន័យថាជាការស្រង់វត្តមានរួមប្រចាំថ្ងៃ (សម្រាប់បឋម)។

            $table->date('attendance_date');
            $table->integer('session')->default(1)->comment('1, 2, 3...');

            $table->enum('status', [
                'present',
                'absent',
                'late',
                'excused',
                'permission',
                'teacher_absent'
            ])->default('present');

            $table->text('remarks')->nullable();

            $table->timestamps();

            $table->unique(
                ['student_id', 'student_enrollment_id', 'subject_id', 'attendance_date', 'session'],
                'student_attendance_master_unique'
            );
        });




    }


    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('time_slots');
        Schema::dropIfExists('timetables');
        Schema::dropIfExists('timetable_sessions');
        Schema::enableForeignKeyConstraints();

    }
};
