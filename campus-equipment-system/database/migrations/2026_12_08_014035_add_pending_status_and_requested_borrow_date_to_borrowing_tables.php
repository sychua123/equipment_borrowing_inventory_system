<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Store the date requested by the borrower.
        Schema::table('borrowing_requests', function (Blueprint $table) {
            $table->date('requested_borrow_date')
                ->nullable()
                ->after('request_date');
        });

        // Add pending status and make it the default for new items.
        DB::statement("
            ALTER TABLE borrowing_items
            MODIFY status ENUM(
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

    public function down(): void
    {
        // Do not remove pending status while pending records still exist.
        $pendingItems = DB::table('borrowing_items')
            ->where('status', 'pending')
            ->count();

        if ($pendingItems > 0) {
            throw new \RuntimeException(
                'Cannot rollback: pending borrowing items still exist.'
            );
        }

        DB::statement("
            ALTER TABLE borrowing_items
            MODIFY status ENUM(
                'approved',
                'issued',
                'returned',
                'overdue',
                'lost',
                'cancelled'
            ) NOT NULL DEFAULT 'approved'
        ");

        Schema::table('borrowing_requests', function (Blueprint $table) {
            $table->dropColumn('requested_borrow_date');
        });
    }
};
