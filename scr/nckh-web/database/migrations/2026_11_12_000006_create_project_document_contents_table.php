<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_document_contents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_document_id')
                ->unique('pdc_document_unique')
                ->constrained('project_documents', indexName: 'pdc_document_fk')->restrictOnDelete();
            $table->string('declared_title')->nullable();
            $table->string('research_field')->nullable();
            $table->text('objectives')->nullable();
            $table->text('research_methods')->nullable();
            $table->text('expected_products')->nullable();
            $table->foreignId('entered_by_user_id')
                ->constrained('users', indexName: 'pdc_entered_by_fk')->restrictOnDelete();
            $table->timestamp('captured_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_document_contents');
    }
};
