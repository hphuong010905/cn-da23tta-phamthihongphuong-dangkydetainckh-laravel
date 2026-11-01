<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_review_schedule_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->restrictOnDelete();
            $table->unsignedInteger('version_number');
            $table->string('event_type', 16);
            $table->dateTime('scheduled_at')->nullable();
            $table->string('location')->nullable();
            $table->text('note')->nullable();
            $table->foreignId('recorded_by_user_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at');

            $table->unique(['project_id', 'version_number']);
            $table->index(['project_id', 'created_at', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_review_schedule_events');
    }
};
