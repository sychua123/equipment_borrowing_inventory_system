<?php

namespace App\Services\Maintenance;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class Module2DamageFineClient
{
    /**
     * Notify Module 2 when corrective maintenance is completed.
     *
     * POST /api/m2/damage-repair-completed
     */
    public function notifyRepairCompleted(
        int $borrowingItemId,
        int $damageReportId,
        float $repairCost,
        string $repairOutcome
    ): array {

        $baseUrl = rtrim(
            (string) config('module4.module2.base_url'),
            '/'
        );

        $path = (string) config(
            'module4.module2.paths.damage_repair_completed'
        );

        $url = $baseUrl . $path;

        $requestId = (string) Str::uuid();

        $payload = [
            'requestID' => $requestId,
            'timeStamp' => now()->format('Y-m-d H:i:s'),
            'data' => [
                'borrowingItemID' => $borrowingItemId,
                'damageReportID' => $damageReportId,
                'repairCost' => round($repairCost, 2),
                'repairOutcome' => $repairOutcome,
            ],
        ];

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->withHeaders([
                    'X-API-KEY' => config('module4.api_key'),
                ])
                ->timeout((int) config('module4.api_timeout', 10))
                ->post($url, $payload);

        } catch (ConnectionException $exception) {
            throw new RuntimeException(
                'Unable to contact Module 2 to update the damage fine. '
                . 'The maintenance record has already been completed. '
                . 'Please retry the damage fine synchronization.',
                0,
                $exception
            );
        }

        $result = $response->json();

        if (! is_array($result)) {
            throw new RuntimeException(
                'Module 2 returned an invalid damage fine response.'
            );
        }

        if (
            ! $response->successful()
            || ($result['status'] ?? null) !== 'S'
        ) {
            throw new RuntimeException(
                $result['message']
                ?? 'Module 2 rejected the damage fine update.'
            );
        }

        $data = $result['data'] ?? null;

        if (
            ! is_array($data)
            || (int) ($data['borrowingItemID'] ?? 0) !== $borrowingItemId
            || (int) ($data['damageReportID'] ?? 0) !== $damageReportId
        ) {
            throw new RuntimeException(
                'Module 2 returned an unexpected damage fine response.'
            );
        }

        return $result;
    }
}
