<?php
// Author: Lai Chee Kit
// Module 4: reads equipment data from Module 1's web service.
// Equipment belongs to Module 1, so Module 4 never reads the equipment table directly.

namespace App\Services;

use App\Services\Api\ApiResult;
use App\Services\Api\ModuleApiClient;

class EquipmentService
{
    // Remember the list for the rest of this page load
    private ?ApiResult $listResult = null;

    public function __construct(private ModuleApiClient $client)
    {
    }

    // Every equipment item, including Retired ones (old tickets still need their names)
    public function all(): ApiResult
    {
        return $this->listResult ??= $this->client->get('module1', 'equipment');
    }

    /** Equipment as simple rows: id, asset_tag, name, category, location, status */
    public function list(): array
    {
        return array_map([$this, 'mapEquipment'], $this->all()->data);
    }

    // For the "submit ticket" dropdown: Retired equipment is hidden
    public function selectable(): array
    {
        return array_values(array_filter($this->list(), fn (array $e) => $e['status'] !== 'Retired'));
    }

    /** Find one equipment item by ID, or null when it is unknown or Module 1 is unavailable. */
    public function find(?int $id): ?array
    {
        foreach ($this->list() as $equipment) {
            if ($equipment['id'] === $id) {
                return $equipment;
            }
        }

        return null;
    }

    // Text to show for an equipment ID, for example "PRJ-0001 · Epson Projector (retired)"
    public function label(?int $id): string
    {
        if ($id === null) {
            return 'None';
        }

        $equipment = $this->find($id);

        if ($equipment === null) {
            return "Equipment #{$id} (details unavailable)";
        }

        return $equipment['asset_tag'].' · '.$equipment['name'].($equipment['status'] === 'Retired' ? ' (retired)' : '');
    }

    // Stock per category: category, total, available, borrowed, under_maintenance, lost, retired.
    // Uses Module 1's stock summary service. When that service gives no current answer,
    // the same figures are counted from Module 1's equipment list instead.
    public function stockSummary(): ApiResult
    {
        $summary = $this->client->get('module1', 'stock_summary');

        if ($summary->ok && ! $summary->stale) {
            return $summary;
        }

        $list = $this->all();

        if (! $list->ok) {
            return $summary;
        }

        $data = $this->countStock($this->list());

        return $list->stale
            ? ApiResult::snapshot($data, $list->fetchedAt, $list->error)
            : ApiResult::fresh($data, $list->fetchedAt);
    }

    // One row per category, in the same shape as Module 1's stock summary answer
    private function countStock(array $equipment): array
    {
        $fields = [
            'Available' => 'available',
            'Borrowed' => 'borrowed',
            'Under Maintenance' => 'underMaintenance',
            'Lost' => 'lost',
            'Retired' => 'retired',
        ];
        $rows = [];

        foreach ($equipment as $item) {
            $category = $item['category'];
            $rows[$category] ??= ['category' => $category, 'total' => 0, 'available' => 0, 'borrowed' => 0, 'underMaintenance' => 0, 'lost' => 0, 'retired' => 0];
            $rows[$category]['total']++;

            // A status this report does not know is still counted in the total
            if (isset($fields[$item['status']])) {
                $rows[$category][$fields[$item['status']]]++;
            }
        }

        ksort($rows);

        return array_values($rows);
    }

    public function stockRows(ApiResult $result): array
    {
        return array_map([$this, 'mapStock'], $result->data);
    }

    // ----- PLACEHOLDER: field names of Module 1's JSON. Change the right-hand side only. -----

    private function mapEquipment(array $row): array
    {
        return [
            'id' => (int) ($row['equipmentID'] ?? 0),
            'asset_tag' => (string) ($row['assetTag'] ?? ''),
            'name' => (string) ($row['name'] ?? ''),
            'category' => (string) ($row['category'] ?? ''),
            'location' => (string) ($row['location'] ?? ''),
            'status' => $this->statusLabel((string) ($row['status'] ?? '')),
        ];
    }

    // Module 1's API sends the database value ("under_maintenance"); the fake data sends
    // "Under Maintenance". Both become "Under Maintenance" so the Retired checks work either way.
    private function statusLabel(string $status): string
    {
        return ucwords(str_replace('_', ' ', strtolower(trim($status))));
    }

    private function mapStock(array $row): array
    {
        return [
            'category' => (string) ($row['category'] ?? ''),
            'total' => (int) ($row['total'] ?? 0),
            'available' => (int) ($row['available'] ?? 0),
            'borrowed' => (int) ($row['borrowed'] ?? 0),
            'under_maintenance' => (int) ($row['underMaintenance'] ?? 0),
            'lost' => (int) ($row['lost'] ?? 0),
            'retired' => (int) ($row['retired'] ?? 0),
        ];
    }
}
