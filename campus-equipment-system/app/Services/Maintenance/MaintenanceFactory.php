<?php

namespace App\Services\Maintenance;

use App\Services\Maintenance\Templates\MaintenanceTemplate;
use App\Services\Maintenance\Types\PreventiveMaintenance;
use App\Services\Maintenance\Types\CorrectiveMaintenance;
use InvalidArgumentException;

class MaintenanceFactory
{
    public static function create(string $type): MaintenanceTemplate
    {
        return match ($type) {
            'preventive' => new PreventiveMaintenance(),
            'corrective' => new CorrectiveMaintenance(),

            default => throw new InvalidArgumentException(
                'Unsupported maintenance type.'
            ),
        };
    }
}
