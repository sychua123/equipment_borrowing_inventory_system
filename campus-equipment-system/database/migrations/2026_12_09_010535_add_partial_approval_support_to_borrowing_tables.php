<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add partially_approved to borrowing request statuses.
        DB::statement("
            ALTER TABLE borrowing_requests
            MODIFY COLUMN status ENUM(
                'pending',
                'approved',
                'partially_approved',
                'rejected',
                'issued',
                'partially_returned',
                'returned',
                'cancelled'
            ) NOT NULL DEFAULT 'pending'
        ");

        // Add rejected status to individual borrowing items.
        DB::statement("
            ALTER TABLE borrowing_items
            MODIFY COLUMN status ENUM(
                'pending',
                'approved',
                'rejected',
                'issued',
                'returned',
                'overdue',
                'lost',
                'cancelled'
            ) NOT NULL DEFAULT 'pending'
        ");

        // Store the rejection reason for each equipment item.
        Schema::table('borrowing_items', function ($table) {
            $table->string('rejection_reason', 1000)
                ->nullable()
                ->after('status');
        });
    }

    public function down(): void
    {
        // Restore rejected items to cancelled before removing the status.
        DB::table('borrowing_items')
            ->where('status', 'rejected')
            ->update(['status' => 'cancelled']);

        // Restore partially approved requests to pending.
        DB::table('borrowing_requests')
            ->where('status', 'partially_approved')
            ->update(['status' => 'pending']);

        Schema::table('borrowing_items', function ($table) {
            $table->dropColumn('rejection_reason');
        });

        DB::statement("
            ALTER TABLE borrowing_requests
            MODIFY COLUMN status ENUM(
                'pending',
                'approved',
                'rejected',
                'issued',
                'partially_returned',
                'returned',
                'cancelled'
            ) NOT NULL DEFAULT 'pending'
        ");

        DB::statement("
            ALTER TABLE borrowing_items
            MODIFY COLUMN status ENUM(
                'pending',
                'approved',
                'issued',
                'returned',
                'overdue',
                'lost',
                'cancelled'
            ) NOT NULL DEFAULT 'pending'
        ");
    }
};
