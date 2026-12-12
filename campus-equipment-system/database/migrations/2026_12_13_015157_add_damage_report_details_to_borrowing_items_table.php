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
            $table->text('damage_report_description')
                ->nullable()
                ->after('damage_report_sync_error');

            $table->string('damage_report_evidence_url', 1000)
                ->nullable()
                ->after('damage_report_description');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('borrowing_items', function (Blueprint $table) {
            $table->dropColumn([
                'damage_report_description',
                'damage_report_evidence_url',
            ]);
        });
    }
};
