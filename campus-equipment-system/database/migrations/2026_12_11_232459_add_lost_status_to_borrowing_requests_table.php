<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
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
                'cancelled',
                'lost'
            ) NOT NULL DEFAULT 'pending'
        ");
    }

    public function down(): void
    {
        // Convert lost requests before removing the enum value.
        DB::table('borrowing_requests')
            ->where('status', 'lost')
            ->update(['status' => 'partially_returned']);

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
    }
};