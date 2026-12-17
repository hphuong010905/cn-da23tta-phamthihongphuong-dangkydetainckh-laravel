<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reference_templates', function (Blueprint $table) {
            $table->id();
            $table->string('template_code', 50);
            $table->string('template_name');
            $table->string('category', 40);
            $table->text('description')->nullable();
            $table->unsignedInteger('version_number');
            $table->string('original_name');
            $table->string('stored_path');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->foreignId('uploaded_by_user_id');
            $table->timestamp('published_at')->nullable();
            $table->timestamp('retired_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->unique(['template_code', 'version_number'], 'uq_reference_templates_template_code_version_number');
            $table->unique('stored_path', 'uq_reference_templates_stored_path');
            $table->index(['category', 'published_at'], 'ix_reference_templates_category_published_at');
            $table->index('uploaded_by_user_id', 'ix_reference_templates_uploaded_by_user_id');

            $table->foreign('uploaded_by_user_id', 'fk_reference_templates_uploaded_by_user_id')
                ->references('id')->on('users')->restrictOnDelete()->restrictOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reference_templates');
    }
};
