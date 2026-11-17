<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_review_minute_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_review_minute_id')
                ->constrained('project_review_minutes', indexName: 'prmr_minute_fk')->restrictOnDelete();
            $table->foreignId('project_review_result_id')
                ->constrained('project_review_results', indexName: 'prmr_result_fk')->restrictOnDelete();
            $table->foreignId('linked_by_user_id')
                ->constrained('users', indexName: 'prmr_linked_by_fk')->restrictOnDelete();
            $table->timestamp('linked_at');

            $table->unique(['project_review_minute_id', 'project_review_result_id'], 'prmr_minute_result_unique');
            $table->index('project_review_result_id', 'prmr_result_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_review_minute_results');
    }
};
