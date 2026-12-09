<?php

namespace App\Services\Borrowing;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class Module3DamageReportClient
{
    /**
     * Send an equipment damage report to Module 3.
     *
     * POST /api/m3/damage-reports
     */
    public function createDamageReport(
        int $equipmentId,
        int $borrowingItemId,
        int $reportedBy,
        string $incidentType,
        string $description,
        ?string $evidenceUrl = null
    ): array {
        $baseUrl = rtrim(
            (string) config('module4.module3.base_url'),
            '/'
        );

        $path = (string) config('module4.module3.paths.damage_reports');

        $url = $baseUrl . $path;

        $requestId = (string) Str::uuid();

        $payload = [
            'requestID' => $requestId,
            'timeStamp' => now()->format('Y-m-d H:i:s'),
            'data' => [
                'equipmentID' => $equipmentId,
                'borrowingItemID' => $borrowingItemId,
                'reportedBy' => $reportedBy,
                'incidentType' => $incidentType,
                'description' => $description,
                'evidenceUrl' => $evidenceUrl,
            ],
        ];

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->withHeaders([
                    'X-API-KEY' => config('module4.api_key'),
                ])
                ->timeout((int) config('module4.api_timeout', 5))
                ->post($url, $payload);

        } catch (ConnectionException $exception) {
            throw new RuntimeException(
                'Unable to contact Module 3 to create the damage report. '
                . 'The equipment return has not been completed. '
                . 'Check the damage report before retrying.',
                0,
                $exception
            );
        }

        $result = $response->json();

        if (! is_array($result)) {
            throw new RuntimeException(
                'Module 3 returned an invalid damage report response.'
            );
        }

        if (! $response->successful() || ($result['status'] ?? null) !== 'S') {
            throw new RuntimeException(
                $result['message'] ?? 'Module 3 rejected the damage report.'
            );
        }

        $data = $result['data'] ?? null;

        if (
            ! is_array($data)
            || empty($data['reportID'])
            || (int) ($data['equipmentID'] ?? 0) !== $equipmentId
            || (int) ($data['borrowingItemID'] ?? 0) !== $borrowingItemId
            || ($data['incidentType'] ?? null) !== $incidentType
        ) {
            throw new RuntimeException(
                'Module 3 returned an unexpected damage report response.'
            );
        }

        return $result;
    }
}
