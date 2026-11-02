<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_review_result_publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_review_result_id')
                ->unique('prr_publications_result_unique')
                ->constrained('project_review_results', indexName: 'prr_publications_result_fk')
                ->restrictOnDelete();
            $table->foreignId('published_by_user_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('published_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_review_result_publications');
    }
};
