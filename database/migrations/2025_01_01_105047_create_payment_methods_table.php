<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {

    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name', 30)->comment('ឈ្មោះ');
            $table->string('icon')->nullable()->comment('រូបតំណាង');
            $table->string('slug')->unique()->comment('ស្លាក');
            $table->text('description')->nullable()->comment('សារ');
            $table->boolean('status')->default(true);
            // បន្ថែម SoftDeletes (សំខាន់សម្រាប់ទិន្នន័យហិរញ្ញវត្ថុ)
            $table->softDeletes();
            $table->timestamps();
        });

        // Schema::create('payments', function (Blueprint $table) {

        //     $table->id();

        //     $table->decimal('amount', 12, 2);

        //     $table->enum('status', [
        //         'pending',
        //         'completed',
        //         'failed',
        //         'refunded'
        //     ])->default('pending');

        //     $table->text('notes')->nullable();

        //     $table->foreignId('order_id')
        //         ->constrained('orders')
        //         ->cascadeOnDelete();

        //     $table->foreignId('payment_method_id')
        //         ->nullable()
        //         ->constrained('payment_methods')
        //         ->nullOnDelete();

        //     $table->timestamps();
        // });



    }
    public function down(): void
    {
        Schema::dropIfExists('payment_methods');

    }
};
