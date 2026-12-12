<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maintenance_records', function (Blueprint $table) {
            $table->string('damage_fine_sync_status', 20)
                ->nullable()
                ->after('equipment_synced_at');

            $table->text('damage_fine_sync_error')
                ->nullable()
                ->after('damage_fine_sync_status');

            $table->timestamp('damage_fine_synced_at')
                ->nullable()
                ->after('damage_fine_sync_error');

            $table->index(
                'damage_fine_sync_status',
                'maintenance_damage_fine_sync_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('maintenance_records', function (Blueprint $table) {
            $table->dropIndex(
                'maintenance_damage_fine_sync_status_index'
            );

            $table->dropColumn([
                'damage_fine_sync_status',
                'damage_fine_sync_error',
                'damage_fine_synced_at',
            ]);
        });
    }
};
