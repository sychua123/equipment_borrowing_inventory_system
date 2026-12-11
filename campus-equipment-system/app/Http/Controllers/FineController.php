<?php

namespace App\Http\Controllers;

use App\Models\Fine;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FineController extends Controller
{
    /**
     * Display fines belonging to the authenticated borrower.
     */
    public function index(Request $request): View
    {
        $fines = Fine::query()
            ->with([
                'borrowingItem.equipment',
            ])
            ->whereHas(
                'borrowingItem.borrowingRequest',
                function ($query) use ($request) {
                    $query->where('user_id', $request->user()->id);
                }
            )
            ->latest('issued_at')
            ->paginate(10);

        return view('fines.index', [
            'fines' => $fines,
        ]);
    }
}
