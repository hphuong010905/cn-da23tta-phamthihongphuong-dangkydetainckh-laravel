<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_contracts', function (Blueprint $table) {
            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by_user_id')->nullable()
                ->constrained('users', indexName: 'contracts_publication_staff_fk')->restrictOnDelete();
        });
        Schema::table('project_lifecycle_events', function (Blueprint $table) {
            $table->foreignId('contract_id')->nullable()
                ->constrained('project_contracts', indexName: 'lifecycle_execution_contract_fk')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('project_lifecycle_events')->whereNotNull('contract_id')->exists()
            || DB::table('project_contracts')->whereNotNull('published_at')->orWhereNotNull('published_by_user_id')->exists()) {
            throw new RuntimeException('Không thể hoàn tác khi đã có căn cứ thực hiện hoặc lịch sử công bố hợp đồng.');
        }

        Schema::table('project_lifecycle_events', function (Blueprint $table) {
            $table->dropForeign(DB::getDriverName() === 'sqlite' ? ['contract_id'] : 'lifecycle_execution_contract_fk');
        });
        Schema::table('project_lifecycle_events', fn (Blueprint $table) => $table->dropColumn('contract_id'));
        Schema::table('project_contracts', function (Blueprint $table) {
            $table->dropForeign(DB::getDriverName() === 'sqlite' ? ['published_by_user_id'] : 'contracts_publication_staff_fk');
        });
        Schema::table('project_contracts', fn (Blueprint $table) => $table->dropColumn(['published_at', 'published_by_user_id']));
    }
};
