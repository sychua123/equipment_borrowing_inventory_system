<?php
// Author: Lai Chee Kit
// Module 4: changes the status of a ticket (start, resolve, close, reopen, withdraw).
// This controller is the "client" of the State Pattern: it has no if/else about statuses.
// It only asks the ticket's current state object to do the action.

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Services\NotificationService;
use App\States\InvalidTicketTransition;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TicketStatusController extends Controller
{
    // The only method names that may be called on a state object
    private const ACTIONS = ['start', 'resolve', 'close', 'reopen', 'withdraw'];

    public function update(Request $request, Ticket $ticket, NotificationService $notifications): RedirectResponse
    {
        $action = $request->validate([
            'action' => ['required', Rule::in(self::ACTIONS)],
        ])['action'];

        // 1) Is this USER allowed? (TicketPolicy has one method per action)
        Gate::authorize($action, $ticket);

        // 2) Does the current STATE allow it? (the state throws when it does not)
        try {
            $ticket->state()->{$action}($ticket);
        } catch (InvalidTicketTransition $e) {
            return redirect()->route('tickets.show', $ticket)->with('error', $e->getMessage());
        }

        $notifications->statusChanged($ticket, $request->user());

        return redirect()->route('tickets.show', $ticket)->with('success', 'The ticket is now '.Ticket::label($ticket->status).'.');
    }

    // The actions an Admin may run on many tickets at once from the ticket list
    private const BULK_ACTIONS = ['start', 'close'];

    // Most tickets one bulk request may change
    private const BULK_LIMIT = 50;

    /**
     * Admin bulk action: Start (Open -> In Progress) or Close (Resolved -> Closed) the ticked tickets.
     * Each ticket still goes through its own state object, so a ticket whose status does not allow
     * the action is skipped and left unchanged. Closing here works like the 7-day auto-close,
     * done early by the Admin, so only Resolved tickets can be closed this way.
     */
    public function bulk(Request $request, NotificationService $notifications): RedirectResponse
    {
        Gate::authorize('bulkUpdate', Ticket::class);

        $data = $request->validateWithBag('bulk', [
            'action' => ['required', Rule::in(self::BULK_ACTIONS)],
            'ticket_ids' => ['required', 'array', 'max:'.self::BULK_LIMIT],
            'ticket_ids.*' => ['integer', 'distinct'],
        ], [
            'ticket_ids.required' => 'Tick at least one ticket first.',
            'ticket_ids.max' => 'You can change at most '.self::BULK_LIMIT.' tickets at once.',
        ]);

        $action = $data['action'];
        $tickets = Ticket::query()->whereIn('id', $data['ticket_ids'])->orderBy('id')->get();
        $changed = [];
        $skipped = [];

        foreach ($tickets as $ticket) {
            // Same State Pattern call as a single change; the state refuses a wrong step
            try {
                $ticket->state()->{$action}($ticket);
            } catch (InvalidTicketTransition) {
                $skipped[] = '#'.$ticket->id.' ('.Ticket::label($ticket->status).')';
                continue;
            }

            $notifications->statusChanged($ticket, $request->user());
            $changed[] = '#'.$ticket->id;
        }

        $redirect = redirect()->back(fallback: route('tickets.index'));

        if ($changed !== []) {
            $verb = $action === 'start' ? 'started' : 'closed';
            $redirect->with('success', count($changed).' ticket(s) '.$verb.': '.implode(', ', $changed).'.');
        }

        if ($skipped !== []) {
            $rule = $action === 'start' ? 'only Open tickets can be started' : 'only Resolved tickets can be closed';
            $redirect->with('error', count($skipped).' ticket(s) skipped because '.$rule.': '.implode(', ', $skipped).'.');
        }

        return $redirect;
    }
}
