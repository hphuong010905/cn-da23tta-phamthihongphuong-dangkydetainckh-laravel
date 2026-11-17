<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_review_minutes', function (Blueprint $table) {
            $table->id();
            $table->string('reference_code', 100)->nullable();
            $table->string('source_reference', 500)->nullable();
            $table->date('meeting_on')->nullable();
            $table->string('meeting_location', 500)->nullable();
            $table->string('original_name');
            $table->string('stored_path')->unique('prm_stored_path_unique');
            $table->string('mime_type', 127);
            $table->unsignedBigInteger('size_bytes');
            $table->foreignId('recorded_by_user_id')
                ->constrained('users', indexName: 'prm_recorded_by_fk')->restrictOnDelete();
            $table->timestamp('recorded_at');

            $table->index('recorded_at', 'prm_recorded_at_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_review_minutes');
    }
};
