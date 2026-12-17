<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reference_templates', function (Blueprint $table) {
            $table->foreignId('published_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('retired_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('reference_templates', function (Blueprint $table) {
            $table->dropForeign(['published_by_user_id']);
            $table->dropForeign(['retired_by_user_id']);
        });

        Schema::table('reference_templates', function (Blueprint $table) {
            $table->dropColumn(['published_by_user_id', 'retired_by_user_id']);
        });
    }
};
