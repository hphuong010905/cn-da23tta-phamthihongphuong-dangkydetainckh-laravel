<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('principal_student_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('supervisor_lecturer_id')->constrained('users')->restrictOnDelete();
            $table->string('title');
            $table->string('status', 32);
            $table->timestamp('submitted_at');
            $table->timestamps();

            $table->index(['principal_student_id', 'submitted_at']);
            $table->index('supervisor_lecturer_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
