<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('borrowing_items', function (Blueprint $table) {
            $table->enum('damage_report_sync_status', [
                'not_required',
                'pending',
                'synced',
                'failed',
            ])->default('not_required')->after('return_condition');

            $table->timestamp('damage_report_synced_at')
                ->nullable()
                ->after('damage_report_sync_status');

            $table->text('damage_report_sync_error')
                ->nullable()
                ->after('damage_report_synced_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('borrowing_items', function (Blueprint $table) {
            $table->dropColumn([
                'damage_report_sync_status',
                'damage_report_synced_at',
                'damage_report_sync_error',
            ]);
        });
    }
};
