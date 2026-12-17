<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_acceptance_result_publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_acceptance_result_id');
            $table->foreignId('published_by_user_id');
            $table->timestamp('published_at');

            $table->unique('project_acceptance_result_id', 'uq_project_acceptance_result_publications_project_ac_cec09997');
            $table->index('published_at', 'ix_project_acceptance_result_publications_published_at');
            $table->index('published_by_user_id', 'ix_project_acceptance_result_publications_published_by_user_id');

            $table->foreign('project_acceptance_result_id', 'fk_project_acceptance_result_publications_project_ac_1b646eef')
                ->references('id')->on('project_acceptance_results')->restrictOnDelete()->restrictOnUpdate();
            $table->foreign('published_by_user_id', 'fk_project_acceptance_result_publications_published_by_user_id')
                ->references('id')->on('users')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_acceptance_result_publications');
    }
};
