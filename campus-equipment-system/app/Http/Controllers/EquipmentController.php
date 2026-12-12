<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;
use App\Models\Category;
use App\Models\Equipment;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EquipmentController extends Controller
{
    public const STATUSES = ['available', 'borrowed', 'under_maintenance', 'lost', 'retired'];
    public const CONDITIONS = ['good', 'minor_damage', 'major_damage'];

    public function index(Request $request)
    {
        $statuses = ['available', 'borrowed', 'under_maintenance', 'lost', 'retired'];
        $categories = Category::orderBy('category_name')->get();

        // Whitelist of sortable columns to prevent SQL injection via column names
        $allowedSorts = [
            'asset_tag' => 'equipment.asset_tag',
            'equipment_name' => 'equipment.equipment_name',
            'category' => 'categories.category_name',
            'location' => 'locations.location_name',
            'status' => 'equipment.status',
        ];

        $sort = array_key_exists($request->input('sort'), $allowedSorts)
            ? $request->input('sort')
            : 'asset_tag';

        $direction = strtolower((string) $request->input('direction')) === 'desc' ? 'desc' : 'asc';

        $query = Equipment::query()
            ->with(['category', 'location'])
            ->leftJoin('categories', 'equipment.category_id', '=', 'categories.id')
            ->leftJoin('locations', 'equipment.location_id', '=', 'locations.id')
            ->select('equipment.*');

        // Keyword search and filter conditions
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('equipment.equipment_name', 'like', "%{$search}%")
                    ->orWhere('equipment.asset_tag', 'like', "%{$search}%")
                    ->orWhere('equipment.serial_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status') && in_array($request->input('status'), $statuses, true)) {
            $query->where('equipment.status', $request->input('status'));
        }

        if ($request->filled('category_id')) {
            $query->where('equipment.category_id', $request->input('category_id'));
        }

        // Apply sorting and preserve all active query parameters across pagination links
        $equipment = $query
            ->orderBy($allowedSorts[$sort], $direction)
            ->paginate(10)
            ->withQueryString();

        return view('equipment.index', compact('equipment', 'statuses', 'categories', 'sort', 'direction'));
    }

    public function create(): View
    {
        return view('equipment.create', [
            'equipment' => new Equipment(),
            'categories' => Category::orderBy('category_name')->get(),
            'locations' => Location::orderBy('location_name')->get(),
            'statuses' => self::STATUSES,
            'conditions' => self::CONDITIONS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());

        $data = collect($validated)->except(['image'])->all();

        if ($request->hasFile('image')) {
            $data['image_path'] = $this->storeImage($request);
        }

        // status is not submitted here: the database default (available) applies.
        Equipment::create($data);

        return redirect()->route('equipment.index')->with('success', 'Equipment added successfully.');
    }

    public function show(Equipment $equipment): View
    {
        $equipment->load(['category', 'location']);

        $histories = $equipment->statusHistories()
            ->with('changedBy')
            ->orderByDesc('changed_at')
            ->get();

        // Module 1 consumes Module 4's web service
        $faultCheck = $this->openFaultTickets($equipment->id);

        return view('equipment.show', compact('equipment', 'histories', 'faultCheck'));
    }

    public function edit(Equipment $equipment): View
    {
        return view('equipment.edit', [
            'equipment' => $equipment,
            'categories' => Category::orderBy('category_name')->get(),
            'locations' => Location::orderBy('location_name')->get(),
            'statuses' => self::STATUSES,
            'conditions' => self::CONDITIONS,
        ]);
    }

    public function update(Request $request, Equipment $equipment): RedirectResponse
    {
        $validated = $request->validate($this->rules($equipment) + [
            'status' => ['required', Rule::in(self::STATUSES)],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $newStatus = $validated['status'];
        $remarks = $validated['remarks'] ?? null;

        $data = collect($validated)->except(['image', 'status', 'remarks'])->all();

        if ($request->hasFile('image')) {
            if ($equipment->image_path) {
                Storage::disk('local')->delete($equipment->image_path);
            }
            $data['image_path'] = $this->storeImage($request);
        }

        $equipment->update($data);

        // Status changes always go through changeStatus() so the observers are notified.
        $equipment->changeStatus($newStatus, Auth::id(), $remarks);

        return redirect()->route('equipment.show', $equipment)->with('success', 'Equipment updated successfully.');
    }

    /**
     * Serve the equipment image from private storage (login required).
     */
    public function image(Equipment $equipment)
    {
        abort_unless($equipment->image_path, 404);

        // 1. Serve newly uploaded images from private local storage (storage/app/private/...)
        if (Storage::disk('local')->exists($equipment->image_path)) {
            return response()->file(Storage::disk('local')->path($equipment->image_path));
        }

        // 2. Fallback to shared default images stored in public/ for seeded records
        $publicFile = public_path($equipment->image_path);
        if (is_file($publicFile)) {
            return response()->file($publicFile);
        }

        abort(404);
    }


    /**
     * Module 1 consumes Module 4's web service: ask Module 4 for the open fault
     * tickets of one equipment item. Returns the "data" block, or null when
     * Module 4 does not answer (the page must still open normally).
     */
    private function openFaultTickets(int $equipmentId): ?array
    {
        try {
            $response = Http::acceptJson()
                ->withHeaders(['X-API-KEY' => config('module4.api_key')])
                ->timeout(5)
                ->get(
                    rtrim(config('services.module4.url'), '/') . "/api/m4/equipment/{$equipmentId}/open-fault-tickets",
                    [
                        'requestID' => (string) Str::uuid(),
                        'timeStamp' => now()->format('Y-m-d H:i:s'),
                    ]
                );

            $body = $response->json();

            // IFA: only trust "data" when status is "S" (success)
            if (is_array($body) && ($body['status'] ?? null) === 'S') {
                return $body['data'] ?? null;
            }

            return null;
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    private function rules(?Equipment $equipment = null): array
    {
        return [
            'category_id' => ['required', 'exists:categories,id'],
            'location_id' => ['required', 'exists:locations,id'],
            'asset_tag' => ['required', 'string', 'max:40', Rule::unique('equipment', 'asset_tag')->ignore($equipment?->id)],
            'equipment_name' => ['required', 'string', 'max:100'],
            'brand' => ['nullable', 'string', 'max:60'],
            'model' => ['nullable', 'string', 'max:80'],
            'serial_number' => ['nullable', 'string', 'max:80', Rule::unique('equipment', 'serial_number')->ignore($equipment?->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'purchase_date' => ['nullable', 'date', 'before_or_equal:today'],
            'purchase_cost' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'equipment_condition' => ['required', Rule::in(self::CONDITIONS)],
            // File upload defence: server-side type whitelist + size and dimension limits.
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=5000,max_height=5000'],
        ];
    }

    /**
     * File upload defence: random server-side file name, private (non-public) disk.
     */
    private function storeImage(Request $request): string
    {
        return $request->file('image')->store('equipment', 'local');
    }
}