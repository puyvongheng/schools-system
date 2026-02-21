<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
            //កាជូនដំណឹង

        Schema::create('announcements', function (Blueprint $table) {
            $table->id();

            $table->string('title')->comment('ចំណងជើងដំណឹង');
            $table->text('content')->comment('ខ្លឹមសារដំណឹង');

            $table->string('image')->nullable()
                ->comment('រូបភាពដំណឹង (path ឬ filename)');

            $table->enum('type', ['global', 'group'])->default('global')->comment('global=សិស្សទាំងអស់, group=ក្រុមជាក់លាក់');
            $table->date('publish_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
