<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_review_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->restrictOnDelete();
            $table->unsignedInteger('version_number');
            $table->date('reviewed_on');
            $table->string('outcome', 16);
            $table->text('conclusion');
            $table->text('recommendation_note')->nullable();
            $table->string('source_reference', 500);
            $table->foreignId('reviewed_document_id')->nullable()->constrained('project_documents')->restrictOnDelete();
            $table->foreignId('recorded_by_user_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('recorded_at');
            $table->text('correction_reason')->nullable();

            $table->unique(['project_id', 'version_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_review_results');
    }
};
