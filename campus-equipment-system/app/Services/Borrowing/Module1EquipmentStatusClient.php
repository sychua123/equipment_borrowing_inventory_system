<?php

namespace App\Services\Borrowing;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class Module1EquipmentStatusClient
{
    /**
     * Tell Module 1 that equipment has been issued.
     *
     * PATCH /api/m1/equipment/{equipmentId}/status
     */
    public function markAsBorrowed(int $equipmentId): array
    {
        $baseUrl = rtrim(
            (string) config('module4.module1.base_url'),
            '/'
        );

        $path = (string) config('module4.module1.paths.update_status');

        $path = str_replace(
            '{equipmentId}',
            (string) $equipmentId,
            $path
        );

        $url = $baseUrl . $path;

        $requestId = (string) Str::uuid();

        $payload = [
            'requestID' => $requestId,
            'timeStamp' => now()->format('Y-m-d H:i:s'),
            'data' => [
                'status' => 'borrowed',
                'remarks' => 'Equipment issued through Module 2.',
            ],
        ];

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->withHeaders([
                    'X-API-KEY' => config('module4.api_key'),
                ])
                ->timeout((int) config('module4.api_timeout', 5))
                ->patch($url, $payload);
        } catch (ConnectionException $exception) {
            // The remote server may have processed the request
            // even though Module 2 did not receive its response.
            throw new RuntimeException(
                'Unable to confirm the equipment status with Module 1. '
                . 'Check the equipment status before retrying.',
                0,
                $exception
            );
        }

        $result = $response->json();

        if (! is_array($result)) {
            throw new RuntimeException(
                'Module 1 returned an invalid response.'
            );
        }

        if (! $response->successful() || ($result['status'] ?? null) !== 'S') {
            throw new RuntimeException(
                $result['message'] ?? 'Module 1 rejected the equipment status update.'
            );
        }

        $data = $result['data'] ?? null;

        if (
            ! is_array($data)
            || (int) ($data['equipmentID'] ?? 0) !== $equipmentId
            || ($data['currentStatus'] ?? null) !== 'borrowed'
        ) {
            throw new RuntimeException(
                'Module 1 returned an unexpected equipment status response.'
            );
        }

        return $result;
    }
}
