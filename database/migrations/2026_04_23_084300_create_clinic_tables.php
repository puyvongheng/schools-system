<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // ── 1. Doctors ───────────────────────────────────────────────────────
        Schema::create('clinic_doctors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('specialization', 100)->nullable();
            $table->integer('experience_years')->default(0);
            $table->timestamps();
        });

        // ── 2. Patients ──────────────────────────────────────────────────────
        Schema::create('clinic_patients', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 100);
            $table->enum('gender', ['male', 'female', 'other']);
            $table->string('phone', 12)->nullable();
            $table->text('address')->nullable();
            $table->date('dob')->nullable();
            $table->timestamps();
        });

        // ── 3. Appointments ──────────────────────────────────────────────────
        Schema::create('clinic_appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('clinic_patients')->onDelete('cascade');
            $table->foreignId('doctor_id')->constrained('clinic_doctors')->onDelete('cascade');
            $table->dateTime('appointment_date');
            $table->enum('status', ['pending', 'completed', 'cancelled'])->default('pending');
            $table->timestamps();
        });

        // ── 4. Consultations ─────────────────────────────────────────────────
        Schema::create('clinic_consultations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->constrained('clinic_appointments')->onDelete('cascade');
            $table->text('symptoms')->nullable();
            $table->text('diagnosis')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // ── 5. Prescriptions ─────────────────────────────────────────────────
        Schema::create('clinic_prescriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultation_id')->constrained('clinic_consultations')->onDelete('cascade');
            $table->string('medicine_name', 150);
            $table->string('dosage', 100)->nullable();
            $table->string('duration', 100)->nullable();
            $table->timestamps();
        });

        // ── 6a. Medicine Categories ──────────────────────────────────────────
        Schema::create('clinic_medicine_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 100)->unique();
            $table->timestamps();
        });

        Schema::create('clinic_inventory', function (Blueprint $table) {
            $table->id();
            $table->string('medicine_name', 150);
            $table->string('image')->nullable();
            $table->foreignId('category_id')->nullable()->constrained('clinic_medicine_categories')->onDelete('set null');
            $table->json('tags')->nullable();

            // Unit conversion
            $table->string('unit_name', 50)->default('Box'); // e.g., Box, Strip
            $table->string('subunit_name', 50)->default('Tablet'); // e.g., Tablet, Piece
            $table->integer('conversion_factor')->default(1); // e.g., 10 (1 Box = 10 Tablets)

            $table->text('description')->nullable();
            $table->timestamps();
        });

        // ── 6c. Inventory Batches (Stock tracking) ───────────────────────────
        Schema::create('clinic_inventory_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_id')->constrained('clinic_inventory')->onDelete('cascade');
            $table->string('batch_number', 50)->nullable();
            $table->string('supplier_name', 150)->nullable();
            $table->date('purchase_date')->nullable();
            $table->date('expiry_date')->nullable();

            $table->decimal('cost_price', 10, 2)->default(0); // Price they bought from supplier
            $table->decimal('selling_price', 10, 2)->default(0); // Default selling price for the whole UNIT

            $table->integer('qty_units')->default(0); // Number of Boxes/Strips
            $table->integer('qty_subunits')->default(0); // Number of remaining loose tablets

            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // ── 7. Billing ───────────────────────────────────────────────────────
        Schema::create('clinic_billing', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->nullable()->constrained('clinic_patients')->onDelete('cascade');
            $table->foreignId('consultation_id')->nullable()->constrained('clinic_consultations')->onDelete('cascade');
            $table->decimal('consultation_fee', 10, 2)->default(0);
            $table->decimal('medicine_fee', 10, 2)->default(0);
            $table->decimal('total', 10, 2)->default(0);
            $table->enum('payment_method', ['cash', 'aba', 'wing', 'card'])->nullable();
            $table->enum('status', ['paid', 'unpaid'])->default('unpaid');
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();
        });

        // ── 8. Billing Items (for POS/Prescriptions) ────────────────────────
        Schema::create('clinic_billing_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('billing_id')->constrained('clinic_billing')->onDelete('cascade');
            $table->foreignId('inventory_id')->constrained('clinic_inventory')->onDelete('cascade');
            $table->integer('qty');
            $table->decimal('price', 10, 2);
            $table->decimal('subtotal', 10, 2);
            $table->timestamps();
        });

        // ── 9. Medical Records ───────────────────────────────────────────────
        Schema::create('clinic_medical_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('clinic_patients')->onDelete('cascade');
            $table->text('record');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinic_billing_items');
        Schema::dropIfExists('clinic_inventory_batches');
        Schema::dropIfExists('clinic_inventory');
        Schema::dropIfExists('clinic_medicine_categories');
        Schema::dropIfExists('clinic_medical_records');
        Schema::dropIfExists('clinic_billing');
        Schema::dropIfExists('clinic_prescriptions');
        Schema::dropIfExists('clinic_consultations');
        Schema::dropIfExists('clinic_appointments');
        Schema::dropIfExists('clinic_patients');
        Schema::dropIfExists('clinic_doctors');
    }
};
