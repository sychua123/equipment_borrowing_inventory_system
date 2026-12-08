<?php

namespace App\Services\Borrowing;

use App\Services\Api\ApiResult;
use App\Services\Api\ModuleApiClient;
use App\Services\Api\MockModuleData;
use App\Support\Ifa;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class BorrowableEquipmentService
{
    public function __construct(
        private ModuleApiClient $client,
        private MockModuleData $mock
    ) {
    }

    /**
     * Retrieve available equipment for displaying the borrowing form.
     * This method uses ModuleApiClient's normal caching behaviour.
     */
    public function availableEquipment(): ApiResult
    {
        $result = $this->client->get('module1', 'equipment');

        if (! $result->ok) {
            return $result;
        }

        if ($result->stale) {
            return ApiResult::failed(
                $result->notice() ??
                'Equipment availability cannot be verified. Please try again.'
            );
        }

        return ApiResult::fresh(
            $this->filterAvailable($result->data),
            $result->fetchedAt ?? now()
        );
    }

    /**
     * Retrieve equipment availability directly from Module 1,
     * bypassing ModuleApiClient's five-minute cache.
     *
     * Use this method immediately before submitting a request.
     */
    public function availableEquipmentForSubmission(): ApiResult
    {
        try {
            $settings = config('module4.module1');

            $path = $settings['paths']['equipment'];

            $query = [
                'requestID' => (string) Str::uuid(),
                'timeStamp' => now()->format(Ifa::TIME_FORMAT),
            ];

            if ($settings['mock']) {
                $body = $this->mock->respond($path, $query);
            } else {
                $body = Http::timeout(config('module4.api_timeout'))
                    ->connectTimeout(config('module4.api_timeout'))
                    ->acceptJson()
                    ->withHeaders([
                        'X-API-KEY' => config('module4.api_key'),
                    ])
                    ->get(
                        rtrim($settings['base_url'], '/').$path,
                        $query
                    )
                    ->throw()
                    ->json();
            }

            if (
                ! is_array($body) ||
                ($body['status'] ?? null) !== 'S' ||
                ! is_array($body['data'] ?? null)
            ) {
                return ApiResult::failed(
                    'Module 1 returned an invalid equipment availability response.'
                );
            }

            return ApiResult::fresh(
                $this->filterAvailable($body['data']),
                now()
            );

        } catch (Throwable $e) {
            Log::warning(
                'Module 2 could not verify equipment availability: '.
                $e->getMessage()
            );

            return ApiResult::failed(
                'Equipment availability cannot be verified right now. Please try again later.'
            );
        }
    }

    /**
     * Keep equipment with Available status only.
     */
    private function filterAvailable(array $equipment): array
    {
        return array_values(array_filter(
            $equipment,
            function (array $item): bool {
                return strtolower(trim(
                    (string) ($item['status'] ?? '')
                )) === 'available';
            }
        ));
    }
}
