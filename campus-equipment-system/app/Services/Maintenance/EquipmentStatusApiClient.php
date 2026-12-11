<?php

namespace App\Services\Maintenance;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class EquipmentStatusApiClient
{
    public function updateStatus(
        int $equipmentId,
        string $status,
        ?string $remarks = null
    ): array {
        $baseUrl = rtrim(
            (string) config('module4.module1.base_url'),
            '/'
        );

        $path = (string) config(
            'module4.module1.paths.update_status'
        );

        $path = str_replace(
            '{equipmentId}',
            (string) $equipmentId,
            $path
        );

        $url = $baseUrl . $path;

        $payload = [
            'requestID' => (string) Str::uuid(),
            'timeStamp' => now()->format('Y-m-d H:i:s'),
            'data' => [
                'status' => $status,
                'remarks' => $remarks,
            ],
        ];

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->withHeaders([
                    'X-API-KEY' => config('module4.api_key'),
                ])
                ->timeout((int) config('module4.api_timeout', 10))
                ->patch($url, $payload);

        } catch (ConnectionException $exception) {
            throw new RuntimeException(
                'Unable to communicate with Module 1. '
                . 'The equipment status could not be synchronized. '
                . 'Check the equipment status before retrying.',
                0,
                $exception
            );
        }

        $result = $response->json();

        if (! is_array($result)) {
            throw new RuntimeException(
                'Module 1 returned an invalid API response.'
            );
        }

        if (
            ! $response->successful()
            || ($result['status'] ?? null) !== 'S'
        ) {
            throw new RuntimeException(
                $result['message']
                ?? 'Module 1 rejected the equipment status update.'
            );
        }

        $data = $result['data'] ?? null;

        if (
            ! is_array($data)
            || (int) ($data['equipmentID'] ?? 0) !== $equipmentId
            || ($data['currentStatus'] ?? null) !== $status
        ) {
            throw new RuntimeException(
                'Module 1 returned an unexpected equipment status.'
            );
        }

        return $result;
    }
}
