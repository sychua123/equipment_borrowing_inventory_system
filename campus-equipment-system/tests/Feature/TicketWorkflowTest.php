<?php
// Author: Lai Chee Kit
// Module 4: tests for the ticket status flow (State Pattern), replies, notifications and auto-close

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use App\States\InvalidTicketTransition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $admin;
    private Ticket $ticket;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\PlaceholderEquipmentSeeder::class);

        $this->owner = User::factory()->create();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->ticket = $this->owner->tickets()->create([
            'subject' => 'Broken projector',
            'description' => 'No image on screen.',
            'category' => 'Fault',
            'priority' => 'high',
            'equipment_id' => 6,
        ]);
    }

    private function act(User $user, string $action)
    {
        return $this->actingAs($user)->post("/tickets/{$this->ticket->id}/status", ['action' => $action]);
    }

    public function test_notifications_show_five_per_page(): void
    {
        foreach (range(1, 6) as $i) {
            $this->owner->ticketNotifications()->create([
                'ticket_id' => $this->ticket->id, 'notification_type' => 'new_reply',
                'title' => 'Reply', 'message' => "Reply number $i",
            ]);
        }

        $this->actingAs($this->owner)->get('/notifications')->assertOk()
            ->assertSee('Reply number 2')->assertDontSee('Reply number 1')->assertSee('page=2');
        $this->get('/notifications?page=2')->assertSee('Reply number 1')->assertDontSee('Reply number 2');
    }

    public function test_full_flow_open_to_closed(): void
    {
        $this->act($this->admin, 'start')->assertSessionHas('success');
        $this->assertSame('in_progress', $this->ticket->fresh()->status);

        $this->act($this->admin, 'resolve');
        $this->assertSame('resolved', $this->ticket->fresh()->status);
        $this->assertNotNull($this->ticket->fresh()->resolved_at);

        $this->act($this->owner, 'close');
        $this->assertSame('closed', $this->ticket->fresh()->status);
        $this->assertNotNull($this->ticket->fresh()->closed_at);
    }

    public function test_owner_can_reopen_a_resolved_ticket(): void
    {
        $this->act($this->admin, 'start');
        $this->act($this->admin, 'resolve');
        $this->act($this->owner, 'reopen');

        $ticket = $this->ticket->fresh();
        $this->assertSame('in_progress', $ticket->status);
        $this->assertNull($ticket->resolved_at);
    }

    public function test_owner_can_withdraw_only_while_open(): void
    {
        $this->act($this->admin, 'start');
        $this->act($this->owner, 'withdraw')->assertSessionHas('error');
        $this->assertSame('in_progress', $this->ticket->fresh()->status);

        $second = $this->owner->tickets()->create($this->ticket->only(['subject', 'description', 'category', 'priority', 'equipment_id']));
        $this->actingAs($this->owner)->post("/tickets/{$second->id}/status", ['action' => 'withdraw']);
        $this->assertSame('closed', $second->fresh()->status);
    }

    public function test_policy_stops_the_wrong_person(): void
    {
        $stranger = User::factory()->create();

        // Only the Admin may start or resolve
        $this->act($this->owner, 'start')->assertForbidden();
        // Only the submitter may withdraw, close or reopen
        $this->act($this->admin, 'withdraw')->assertForbidden();
        $this->act($stranger, 'withdraw')->assertForbidden();

        $this->assertSame('open', $this->ticket->fresh()->status);
    }

    public function test_state_stops_a_wrong_step_and_unknown_actions_are_rejected(): void
    {
        // Open -> Resolved skips "In Progress": the state refuses
        $this->act($this->admin, 'resolve')->assertSessionHas('error');
        $this->assertSame('open', $this->ticket->fresh()->status);

        // Only the five action names are accepted
        $this->act($this->admin, 'delete')->assertSessionHasErrors('action');
        $this->act($this->admin, 'moveTo')->assertSessionHasErrors('action');
    }

    public function test_state_objects_throw_on_invalid_transitions(): void
    {
        $this->assertSame(['start', 'withdraw'], $this->ticket->state()->availableActions());
        $this->assertTrue($this->ticket->state()->canEdit());

        $this->ticket->state()->withdraw($this->ticket);
        $this->assertSame('closed', $this->ticket->status);
        $this->assertFalse($this->ticket->state()->canReply());
        $this->assertSame([], $this->ticket->state()->availableActions());

        $this->expectException(InvalidTicketTransition::class);
        $this->ticket->state()->reopen($this->ticket);
    }

    public function test_status_cannot_be_set_through_the_edit_form(): void
    {
        $this->actingAs($this->owner)->put("/tickets/{$this->ticket->id}", [
            'title' => 'Broken projector', 'description' => 'x', 'category' => 'Fault', 'priority' => 'low',
            'equipment_id' => 6, 'status' => 'closed',
        ]);

        $this->assertSame('open', $this->ticket->fresh()->status);
    }

    // ---------- Replies ----------

    public function test_owner_and_admin_can_reply_and_the_other_side_is_notified(): void
    {
        $this->actingAs($this->admin)->post("/tickets/{$this->ticket->id}/replies", ['body' => 'We are checking it.'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('notifications', ['user_id' => $this->owner->id, 'notification_type' => 'new_reply']);

        $this->actingAs($this->owner)->post("/tickets/{$this->ticket->id}/replies", ['body' => 'Thank you.']);
        $this->assertDatabaseHas('notifications', ['user_id' => $this->admin->id, 'notification_type' => 'new_reply']);

        $this->actingAs($this->owner)->get("/tickets/{$this->ticket->id}")
            ->assertSee('We are checking it.')->assertSee('Thank you.');
    }

    public function test_stranger_cannot_reply_and_closed_ticket_takes_no_replies(): void
    {
        $stranger = User::factory()->create();
        $this->actingAs($stranger)->post("/tickets/{$this->ticket->id}/replies", ['body' => 'Hello'])->assertForbidden();

        $this->act($this->owner, 'withdraw');
        $this->actingAs($this->owner)->post("/tickets/{$this->ticket->id}/replies", ['body' => 'One more thing'])->assertForbidden();

        $this->assertDatabaseCount('ticket_replies', 0);
    }

    public function test_replies_cannot_be_edited_or_deleted(): void
    {
        $this->actingAs($this->owner)->post("/tickets/{$this->ticket->id}/replies", ['body' => 'First']);
        $replyId = $this->ticket->replies()->first()->id;

        // No such routes exist
        $this->actingAs($this->owner)->put("/tickets/{$this->ticket->id}/replies/{$replyId}", ['body' => 'Changed'])->assertStatus(404);
        $this->actingAs($this->owner)->delete("/tickets/{$this->ticket->id}/replies/{$replyId}")->assertStatus(404);
        $this->actingAs($this->owner)->delete("/tickets/{$this->ticket->id}")->assertStatus(405);
    }

    // ---------- Notifications ----------

    public function test_status_change_notifies_the_owner_and_opening_marks_it_read(): void
    {
        $this->act($this->admin, 'start');

        $notification = $this->owner->ticketNotifications()->first();
        $this->assertSame('status_changed', $notification->notification_type);
        $this->assertTrue($notification->isUnread());

        $this->actingAs($this->owner)->get('/notifications')->assertSee('In Progress');

        // Another user cannot open it
        $this->actingAs($this->admin)->get("/notifications/{$notification->id}")->assertForbidden();

        $this->actingAs($this->owner)->get("/notifications/{$notification->id}")
            ->assertRedirect("/tickets/{$this->ticket->id}");
        $this->assertFalse($notification->fresh()->isUnread());
    }

    public function test_mark_all_as_read(): void
    {
        $this->act($this->admin, 'start');
        $this->act($this->admin, 'resolve');
        $this->assertSame(2, $this->owner->ticketNotifications()->where('is_read', false)->count());

        $this->actingAs($this->owner)->post('/notifications/read-all');
        $this->assertSame(0, $this->owner->ticketNotifications()->where('is_read', false)->count());

        // The result message is shown on the notification page
        $this->followingRedirects()->actingAs($this->owner)
            ->post('/notifications/read-all')
            ->assertSee('All notifications were marked as read.');
    }

    // ---------- Auto-close ----------

    public function test_resolved_ticket_closes_itself_after_seven_days(): void
    {
        $this->act($this->admin, 'start');
        $this->act($this->admin, 'resolve');

        // 6 days later: still Resolved
        $this->travel(6)->days();
        $this->actingAs($this->owner)->get('/tickets');
        $this->assertSame('resolved', $this->ticket->fresh()->status);

        // After the 7th day: closed when someone opens the ticket list
        $this->travel(2)->days();
        $this->actingAs($this->owner)->get('/tickets');
        $this->assertSame('closed', $this->ticket->fresh()->status);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->owner->id,
            'message' => "Your ticket #{$this->ticket->id} was changed to Closed automatically",
        ]);
    }

    // ---------- Admin bulk action ----------

    private function newTicket(string $status): Ticket
    {
        $ticket = $this->owner->tickets()->create([
            'subject' => 'Bulk test '.$status,
            'description' => 'Bulk action test.',
            'category' => 'Fault',
            'priority' => 'low',
            'equipment_id' => 6,
        ]);
        $ticket->forceFill(['status' => $status, 'resolved_at' => $status === 'resolved' ? now() : null])->save();

        return $ticket;
    }

    private function bulk(User $user, string $action, array $ids)
    {
        return $this->actingAs($user)->from('/tickets')->post('/tickets/bulk-status', ['action' => $action, 'ticket_ids' => $ids]);
    }

    public function test_admin_can_start_many_open_tickets_and_wrong_ones_are_skipped(): void
    {
        $second = $this->newTicket('open');
        $resolved = $this->newTicket('resolved');

        $this->bulk($this->admin, 'start', [$this->ticket->id, $second->id, $resolved->id])
            ->assertRedirect('/tickets')
            ->assertSessionHas('success', "2 ticket(s) started: #{$this->ticket->id}, #{$second->id}.")
            ->assertSessionHas('error', "1 ticket(s) skipped because only Open tickets can be started: #{$resolved->id} (Resolved).");

        $this->assertSame('in_progress', $this->ticket->fresh()->status);
        $this->assertSame('in_progress', $second->fresh()->status);
        $this->assertSame('resolved', $resolved->fresh()->status);
        $this->assertSame(2, $this->owner->ticketNotifications()->count());
    }

    public function test_admin_cannot_bulk_close_tickets(): void
    {
        // Only the submitter closes a ticket (or the 7-day auto-close), never the Admin in bulk
        $resolved = $this->newTicket('resolved');

        $this->bulk($this->admin, 'close', [$resolved->id])->assertSessionHasErrors('action', null, 'bulk');

        $this->assertSame('resolved', $resolved->fresh()->status);
    }

    public function test_student_cannot_use_bulk_action(): void
    {
        $this->bulk($this->owner, 'start', [$this->ticket->id])->assertForbidden();
        $this->assertSame('open', $this->ticket->fresh()->status);
    }

    public function test_bulk_action_rejects_bad_input(): void
    {
        $this->bulk($this->admin, 'start', [])->assertSessionHasErrors('ticket_ids', null, 'bulk');
        $this->bulk($this->admin, 'resolve', [$this->ticket->id])->assertSessionHasErrors('action', null, 'bulk');
        $this->bulk($this->admin, 'start', range(1, 51))->assertSessionHasErrors('ticket_ids', null, 'bulk');
        $this->assertSame('open', $this->ticket->fresh()->status);
    }

    public function test_admin_list_shows_bulk_controls_and_student_list_does_not(): void
    {
        $this->actingAs($this->admin)->get('/tickets')
            ->assertSee('Start selected')
            ->assertSee('name="ticket_ids[]"', false);

        $this->actingAs($this->owner)->get('/tickets')
            ->assertDontSee('Start selected')
            ->assertDontSee('name="ticket_ids[]"', false);
    }
}
