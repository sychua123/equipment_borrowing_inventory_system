<?php

namespace App\Console\Commands;

use App\Models\BorrowingItem;
use App\Services\Borrowing\Module3DamageReportClient;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class RetryDamageReportSync extends Command
{
    protected $signature = 'app:retry-damage-report-sync';

    protected $description = 'Retry failed Module 3 damage report synchronization';

    public function handle(Module3DamageReportClient $damageReportClient): int
    {
        $processed = 0;
        $succeeded = 0;
        $failed = 0;

        BorrowingItem::query()
            ->where('status', 'returned')
            ->whereIn('damage_report_sync_status', ['pending', 'failed'])
            ->whereIn('return_condition', ['minor_damage', 'major_damage'])
            ->whereNotNull('damage_report_description')
            ->whereNotNull('received_by')
            ->orderBy('id')
            ->chunkById(100, function ($items) use (
                $damageReportClient,
                &$processed,
                &$succeeded,
                &$failed
            ) {
                foreach ($items as $item) {
                    $processed++;

                    try {
                        $damageReportClient->createDamageReport(
                            (int) $item->equipment_id,
                            (int) $item->id,
                            (int) $item->received_by,
                            $item->return_condition,
                            $item->damage_report_description,
                            $item->damage_report_evidence_url
                        );

                        $item->damage_report_sync_status = 'synced';
                        $item->damage_report_synced_at = now();
                        $item->damage_report_sync_error = null;
                        $item->saveOrFail();

                        $succeeded++;

                    } catch (Throwable $exception) {
                        $item->damage_report_sync_status = 'failed';
                        $item->damage_report_sync_error = $exception->getMessage();
                        $item->saveOrFail();

                        $failed++;

                        Log::error('Damage report synchronization retry failed.', [
                            'borrowing_item_id' => $item->id,
                            'exception' => $exception->getMessage(),
                        ]);
                    }
                }
            });

        $this->info("Processed: {$processed}");
        $this->info("Synchronized: {$succeeded}");
        $this->info("Failed: {$failed}");

        return self::SUCCESS;
    }
}
