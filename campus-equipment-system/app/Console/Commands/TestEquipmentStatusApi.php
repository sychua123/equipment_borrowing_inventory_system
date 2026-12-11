<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class TestEquipmentStatusApi extends Command
{
    protected $signature = 'test:equipment-status
                            {equipmentId : The equipment ID}
                            {status : borrowed, under_maintenance, available or retired}';

    protected $description = 'Test the Module 1 equipment status API';

    public function handle(): int
    {
        $equipmentId = (int) $this->argument('equipmentId');
        $status = (string) $this->argument('status');

        $allowedStatuses = [
            'borrowed',
            'under_maintenance',
            'available',
            'retired',
        ];

        if (! in_array($status, $allowedStatuses, true)) {
            $this->error('Invalid status.');

            return self::FAILURE;
        }

        $baseUrl = rtrim(config('app.url'), '/');

        $url = $baseUrl . '/api/m1/equipment/'
            . $equipmentId . '/status';

        $payload = [
            'requestID' => (string) Str::uuid(),
            'timeStamp' => now()->format('Y-m-d H:i:s'),
            'data' => [
                'status' => $status,
                'remarks' => 'Tested using Laravel Artisan command.',
            ],
        ];

        $this->info('Testing Module 1 Equipment Status API...');
        $this->line('URL: ' . $url);
        $this->line('Equipment ID: ' . $equipmentId);
        $this->line('Requested status: ' . $status);

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->withHeaders([
                    'X-API-KEY' => config('module4.api_key'),
                ])
                ->timeout(10)
                ->patch($url, $payload);

            $this->line('HTTP Status: ' . $response->status());

            $result = $response->json();

            if (! is_array($result)) {
                $this->error('Invalid API response.');
                $this->line($response->body());

                return self::FAILURE;
            }

            $this->newLine();
            $this->info('API Response:');
            $this->line(
                json_encode(
                    $result,
                    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
                )
            );

            if (
                $response->successful()
                && ($result['status'] ?? null) === 'S'
                && ($result['data']['currentStatus'] ?? null) === $status
            ) {
                $this->newLine();
                $this->info('Equipment status updated successfully!');

                return self::SUCCESS;
            }

            $this->newLine();
            $this->error('Equipment status update failed.');

            return self::FAILURE;

        } catch (Throwable $exception) {
            $this->error('API request failed: ' . $exception->getMessage());

            return self::FAILURE;
        }
    }
}
