<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
            $table->timestamp('account_status_changed_at', 6)->nullable();
            $table->foreignId('account_status_changed_by_user_id')->nullable()
                ->constrained(table: 'users', indexName: 'users_account_status_actor_fk')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign('users_account_status_actor_fk');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_active', 'account_status_changed_at', 'account_status_changed_by_user_id']);
        });
    }
};
