<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maintenance_records', function (Blueprint $table) {
            $table->enum('equipment_sync_status', [
                'not_required',
                'pending',
                'synchronized',
                'failed',
            ])->default('not_required')->after('status');

            $table->text('equipment_sync_error')
                ->nullable()
                ->after('equipment_sync_status');

            $table->timestamp('equipment_synced_at')
                ->nullable()
                ->after('equipment_sync_error');
        });
    }

    public function down(): void
    {
        Schema::table('maintenance_records', function (Blueprint $table) {
            $table->dropColumn([
                'equipment_sync_status',
                'equipment_sync_error',
                'equipment_synced_at',
            ]);
        });
    }
};
