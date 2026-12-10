<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function index(): View
    {
        $locations = Location::orderBy('location_name')->get();

        $counts = Equipment::selectRaw('location_id, COUNT(*) as total')
            ->groupBy('location_id')
            ->pluck('total', 'location_id');

        return view('locations.index', compact('locations', 'counts'));
    }

    public function store(Request $request): RedirectResponse
    {
        Location::forceCreate($request->validate($this->rules()));

        return redirect()->route('locations.index')->with('success', 'Location added.');
    }

    public function edit(Location $location): View
    {
        return view('locations.edit', compact('location'));
    }

    public function update(Request $request, Location $location): RedirectResponse
    {
        $location->forceFill($request->validate($this->rules()))->save();

        return redirect()->route('locations.index')->with('success', 'Location updated.');
    }

    public function destroy(Location $location): RedirectResponse
    {
        if (Equipment::where('location_id', $location->id)->exists()) {
            return redirect()->route('locations.index')
                ->withErrors(['delete' => 'This location is used by equipment and cannot be deleted.']);
        }

        $location->delete();

        return redirect()->route('locations.index')->with('success', 'Location deleted.');
    }

    private function rules(): array
    {
        return [
            'location_name' => ['required', 'string', 'max:100'],
            'building' => ['nullable', 'string', 'max:80'],
            'room_number' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }
}