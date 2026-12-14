<?php
// Author: Lai Chee Kit
// Module 4: tests for submit / list / detail / edit of tickets and their photos

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TicketTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\PlaceholderEquipmentSeeder::class);
    }

    // In the built-in fake data: 6 = PRJ-0001 (Available), 9 = PRJ-0004 (Retired)
    // The form field is "title"; the tickets table stores it in the "subject" column.
    private function validTicket(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Broken projector',
            'description' => 'No image on screen.',
            'category' => 'Fault',
            'priority' => 'high',
            'equipment_id' => 6,
        ], $overrides);
    }

    // Saves a ticket straight into the database (no HTTP form), mapping "title" to "subject"
    private function createTicket(User $owner, array $overrides = []): Ticket
    {
        $data = $this->validTicket($overrides);
        $data['subject'] = $data['title'];
        unset($data['title']);

        return $owner->tickets()->create($data);
    }

    public function test_ticket_pages_keep_search_and_sort(): void
    {
        $owner = User::factory()->create();
        foreach (range(1, 6) as $i) {
            $this->createTicket($owner, ['title' => "Screen $i"]);
        }

        $url = '/tickets?q=Screen&sort=oldest';
        $this->actingAs($owner)->get($url)->assertOk()
            ->assertSee('Screen 5')->assertDontSee('Screen 6')
            ->assertSee('q=Screen&sort=oldest&page=2');
        $this->get($url.'&page=2')->assertSee('Screen 6')->assertDontSee('Screen 5');
    }

    private function photo(string $name = 'photo.jpg'): UploadedFile
    {
        return UploadedFile::fake()->create($name, 100, 'image/jpeg');
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/tickets')->assertRedirect('/login');
    }

    public function test_user_can_submit_a_ticket_and_it_starts_open(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($user)->post('/tickets', $this->validTicket())->assertRedirect();

        $this->assertDatabaseHas('tickets', [
            'user_id' => $user->id,
            'subject' => 'Broken projector',
            'equipment_id' => 6,
            'status' => 'open',
        ]);
        // The Admin gets a bell notification
        $this->assertDatabaseHas('notifications', ['user_id' => $admin->id, 'notification_type' => 'new_ticket']);
    }

    // Every item in the equipment dropdown must have a row the ticket can point at,
    // otherwise saving hits the tickets -> equipment foreign key and shows a 500 error.
    public function test_fault_ticket_can_be_submitted_for_every_listed_equipment(): void
    {
        $user = User::factory()->create();
        $ids = array_column(app(\App\Services\EquipmentService::class)->selectable(), 'id');

        foreach ($ids as $id) {
            $this->actingAs($user)
                ->post('/tickets', $this->validTicket(['equipment_id' => $id]))
                ->assertSessionHasNoErrors()
                ->assertRedirect();
        }

        $this->assertDatabaseCount('tickets', count($ids));
    }

    // An item Module 1 lists but that has no row in the equipment table (an old seed) must
    // give a validation message, not a foreign key error (SQLSTATE 1452) and a 500 page.
    public function test_listed_equipment_missing_from_the_table_gives_a_friendly_error(): void
    {
        \Illuminate\Support\Facades\DB::table('equipment')->where('id', 1)->delete();

        $this->actingAs(User::factory()->create())
            ->from('/tickets/create')
            ->post('/tickets', $this->validTicket(['equipment_id' => 1]))
            ->assertRedirect('/tickets/create')
            ->assertSessionHasErrors(['equipment_id' => 'This equipment item is not in the equipment records yet. Please choose another item.']);

        $this->assertDatabaseCount('tickets', 0);
    }

    // Module 1's real API sends the database value ("retired"), not "Retired".
    // Retired equipment must still be hidden from the dropdown and marked on old tickets.
    public function test_lowercase_status_from_module1_api_is_understood(): void
    {
        config(['module4.module1.mock' => false]);
        \Illuminate\Support\Facades\Cache::flush();
        \Illuminate\Support\Facades\Http::fake([
            '*/api/m1/equipment*' => \Illuminate\Support\Facades\Http::response(['status' => 'S', 'data' => [
                ['equipmentID' => 6, 'assetTag' => 'PRJ-0001', 'name' => 'Epson Projector', 'category' => 'Projector', 'location' => 'Lab 1', 'status' => 'available'],
                ['equipmentID' => 9, 'assetTag' => 'PRJ-0004', 'name' => 'BenQ Projector', 'category' => 'Projector', 'location' => 'Store Room', 'status' => 'retired'],
                ['equipmentID' => 4, 'assetTag' => 'LAP-0004', 'name' => 'ThinkPad', 'category' => 'Laptop', 'location' => 'Lab 2', 'status' => 'under_maintenance'],
            ]]),
        ]);

        $equipment = app(\App\Services\EquipmentService::class);

        $this->assertSame([6, 4], array_column($equipment->selectable(), 'id'));
        $this->assertSame('Under Maintenance', $equipment->find(4)['status']);
        $this->assertStringEndsWith('(retired)', $equipment->label(9));
    }

    public function test_fault_ticket_needs_equipment(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/tickets', $this->validTicket(['equipment_id' => '']))
            ->assertSessionHasErrors('equipment_id');

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_feedback_ticket_does_not_need_equipment(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/tickets', $this->validTicket(['category' => 'General Feedback', 'equipment_id' => '']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('tickets', 1);
    }

    public function test_bad_values_from_the_browser_are_rejected_or_ignored(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/tickets', $this->validTicket(['equipment_id' => 999]))
            ->assertSessionHasErrors('equipment_id');

        // Retired equipment cannot be chosen for a new ticket
        $this->actingAs($user)
            ->post('/tickets', $this->validTicket(['equipment_id' => 9]))
            ->assertSessionHasErrors('equipment_id');

        $this->actingAs($user)
            ->post('/tickets', $this->validTicket(['category' => 'Hacking']))
            ->assertSessionHasErrors('category');

        $this->actingAs($user)
            ->post('/tickets', $this->validTicket(['priority' => 'urgent']))
            ->assertSessionHasErrors('priority');

        // A "status" or "user_id" sent by the browser must not be saved
        $other = User::factory()->create();
        $this->actingAs($user)->post('/tickets', $this->validTicket(['status' => 'closed', 'user_id' => $other->id]));
        $this->assertDatabaseHas('tickets', ['user_id' => $user->id, 'status' => 'open']);
        $this->assertDatabaseMissing('tickets', ['user_id' => $other->id]);
    }

    public function test_user_sees_only_own_tickets_but_admin_sees_all(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->createTicket($alice, ['title' => 'Alice ticket']);
        $this->createTicket($bob, ['title' => 'Bob ticket']);

        $this->actingAs($alice)->get('/tickets')->assertSee('Alice ticket')->assertDontSee('Bob ticket');
        $this->actingAs($admin)->get('/tickets')->assertSee('Alice ticket')->assertSee('Bob ticket');
    }

    public function test_user_cannot_open_another_users_ticket(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $ticket = $this->createTicket($bob);

        $this->actingAs($alice)->get("/tickets/{$ticket->id}")->assertForbidden();
        $this->actingAs($bob)->get("/tickets/{$ticket->id}")->assertOk()->assertSee('PRJ-0001');
        $this->actingAs($admin)->get("/tickets/{$ticket->id}")->assertOk();
    }

    public function test_retired_equipment_still_shows_on_an_old_ticket(): void
    {
        $user = User::factory()->create();
        $ticket = $this->createTicket($user, ['equipment_id' => 9]);

        $this->actingAs($user)->get("/tickets/{$ticket->id}")->assertSee('PRJ-0004')->assertSee('(retired)');
    }

    public function test_description_is_escaped_in_the_detail_page(): void
    {
        $user = User::factory()->create();
        $ticket = $this->createTicket($user, ['description' => '<script>alert(1)</script>']);

        $this->actingAs($user)->get("/tickets/{$ticket->id}")
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    // ---------- Filters and search (SQL Injection defence) ----------

    public function test_list_can_be_filtered_and_searched(): void
    {
        $user = User::factory()->create();
        $this->createTicket($user, ['title' => 'Projector lamp']);
        $this->createTicket($user, ['title' => 'Counter hours', 'category' => 'General Feedback', 'equipment_id' => null]);

        $this->actingAs($user)->get('/tickets?category=Fault')->assertSee('Projector lamp')->assertDontSee('Counter hours');
        $this->actingAs($user)->get('/tickets?q=counter')->assertSee('Counter hours')->assertDontSee('Projector lamp');
    }

    public function test_sql_injection_text_in_search_is_treated_as_plain_text(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $this->createTicket($alice, ['title' => 'Alice ticket']);
        $this->createTicket($bob, ['title' => 'Bob ticket']);

        // If the keyword were glued into the SQL, "OR 1=1" would show every ticket
        $this->actingAs($alice)->get('/tickets?q='.urlencode("' OR 1=1 --"))
            ->assertOk()->assertDontSee('Alice ticket')->assertDontSee('Bob ticket');

        // % is a LIKE wildcard; escaped, it only matches a real "%" character
        $this->actingAs($alice)->get('/tickets?q='.urlencode('%'))->assertOk()->assertDontSee('Alice ticket');

        $this->assertDatabaseCount('tickets', 2);
    }

    public function test_unknown_sort_or_status_value_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/tickets?sort='.urlencode('id; DROP TABLE tickets'))->assertSessionHasErrors('sort');
        $this->actingAs($user)->get('/tickets?status=Hacked')->assertSessionHasErrors('status');
        $this->actingAs($user)->get('/tickets?sort=oldest')->assertOk();
    }

    // ---------- Photos ----------

    public function test_photos_are_saved_privately_and_only_viewers_of_the_ticket_can_open_them(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $stranger = User::factory()->create();

        $this->actingAs($owner)
            ->post('/tickets', $this->validTicket(['photos' => [$this->photo(), $this->photo('second.png')]]))
            ->assertSessionHasNoErrors();

        $ticket = Ticket::first();
        $this->assertCount(2, $ticket->photos);
        Storage::disk('local')->assertExists($ticket->photos[0]->file_path);

        $url = '/attachments/'.$ticket->photos[0]->id;
        $this->actingAs($owner)->get($url)->assertOk();
        $this->actingAs($stranger)->get($url)->assertForbidden();
    }

    public function test_wrong_file_type_and_too_many_photos_are_rejected(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/tickets', $this->validTicket(['photos' => [UploadedFile::fake()->create('virus.php', 10, 'text/x-php')]]))
            ->assertSessionHasErrors('photos.0');

        $this->actingAs($user)
            ->post('/tickets', $this->validTicket(['photos' => [UploadedFile::fake()->create('big.jpg', 3000, 'image/jpeg')]]))
            ->assertSessionHasErrors('photos.0');

        $this->actingAs($user)
            ->post('/tickets', $this->validTicket(['photos' => [$this->photo(), $this->photo(), $this->photo(), $this->photo()]]))
            ->assertSessionHasErrors('photos');

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_every_photo_error_is_shown_as_a_toast(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/tickets/create')
            ->followingRedirects()
            ->post('/tickets', $this->validTicket(['photos' => [
                UploadedFile::fake()->create('note.txt', 5, 'text/plain'),
                UploadedFile::fake()->create('big.jpg', 3000, 'image/jpeg'),
            ]]))
            ->assertSee('id="m4-toasts"', false)
            // Both messages are passed to the toast script, not only the first one
            ->assertSee('Photos must be JPG or PNG files.')
            ->assertSee('Each photo must be 2 MB or smaller.');
    }

    public function test_photo_inputs_carry_the_limits_for_the_instant_check(): void
    {
        $this->actingAs(User::factory()->create())->get('/tickets/create')
            ->assertSee('data-max-kb="'.config('module4.max_photo_kb').'"', false)
            ->assertSee('data-max-count="'.config('module4.max_photos').'"', false)
            ->assertSee('data-used="0"', false);
    }

    public function test_reply_photo_picker_starts_empty_even_when_the_ticket_has_photos(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->actingAs($user)->post('/tickets', $this->validTicket(['photos' => [$this->photo(), $this->photo()]]));
        $ticket = Ticket::first();

        // The ticket has 2 photos, but a new reply still gets all 3 of its own
        $this->actingAs($user)->get("/tickets/{$ticket->id}")
            ->assertSee('data-used="0"', false);
    }

    // ---------- Edit ----------

    public function test_owner_can_edit_an_open_ticket_and_swap_photos(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->actingAs($user)->post('/tickets', $this->validTicket(['photos' => [$this->photo(), $this->photo(), $this->photo()]]));
        $ticket = Ticket::first();
        $oldPhoto = $ticket->photos[0];

        // Already 3 photos: adding one more without removing one is refused
        $this->actingAs($user)
            ->put("/tickets/{$ticket->id}", $this->validTicket(['photos' => [$this->photo()]]))
            ->assertSessionHasErrors('photos');

        $this->actingAs($user)
            ->put("/tickets/{$ticket->id}", $this->validTicket([
                'title' => 'Changed title',
                'remove_photos' => [$oldPhoto->id],
                'photos' => [$this->photo('new.jpg')],
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tickets', ['id' => $ticket->id, 'subject' => 'Changed title']);
        $this->assertCount(3, $ticket->fresh()->photos);
        Storage::disk('local')->assertMissing($oldPhoto->file_path);
    }

    public function test_ticket_cannot_be_edited_by_others_or_after_work_started(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $ticket = $this->createTicket($owner);

        // Not the owner (even the Admin cannot rewrite a user's ticket)
        $this->actingAs($admin)->put("/tickets/{$ticket->id}", $this->validTicket(['title' => 'Hacked']))->assertForbidden();

        // Once the Admin starts, the owner cannot edit any more
        $this->actingAs($admin)->post("/tickets/{$ticket->id}/status", ['action' => 'start']);
        $this->actingAs($owner)->get("/tickets/{$ticket->id}/edit")->assertForbidden();
        $this->actingAs($owner)->put("/tickets/{$ticket->id}", $this->validTicket(['title' => 'Too late']))->assertForbidden();

        $this->assertDatabaseHas('tickets', ['id' => $ticket->id, 'subject' => 'Broken projector']);
    }

    // ---------- Photos on replies ----------

    // Module 4 (Lai Chee Kit): each reply has its own 3 photos, so a long chat can keep sending photos
    public function test_each_reply_has_its_own_three_photo_limit(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $ticket = $this->createTicket($owner);

        $three = fn (string $p) => [$this->photo($p.'1.jpg'), $this->photo($p.'2.jpg'), $this->photo($p.'3.jpg')];

        // Two replies with 3 photos each are both fine
        $this->actingAs($owner)
            ->post("/tickets/{$ticket->id}/replies", ['body' => 'First reply', 'photos' => $three('a')])
            ->assertSessionHasNoErrors();
        $this->actingAs($owner)
            ->post("/tickets/{$ticket->id}/replies", ['body' => 'Second reply', 'photos' => $three('b')])
            ->assertSessionHasNoErrors();

        // But one reply cannot carry 4
        $this->actingAs($owner)
            ->post("/tickets/{$ticket->id}/replies", ['body' => 'Too many', 'photos' => [...$three('c'), $this->photo('c4.jpg')]])
            ->assertSessionHasErrors('photos');

        $this->assertDatabaseCount('ticket_replies', 2);
        $this->assertDatabaseCount('ticket_attachments', 6);
    }

    // Module 4 (Lai Chee Kit): photos in replies do not use up the ticket's own 3 photos
    public function test_reply_photos_do_not_block_editing_the_ticket_photos(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $ticket = $this->createTicket($owner);

        $this->actingAs($owner)
            ->post("/tickets/{$ticket->id}/replies", ['body' => 'Photos of the fault', 'photos' => [$this->photo('a.jpg'), $this->photo('b.jpg'), $this->photo('c.jpg')]])
            ->assertSessionHasNoErrors();

        $this->actingAs($owner)
            ->put("/tickets/{$ticket->id}", $this->validTicket(['photos' => [$this->photo('d.jpg')]]))
            ->assertSessionHasNoErrors();

        $this->assertCount(1, $ticket->fresh()->photos);
        $this->assertDatabaseCount('ticket_attachments', 4);
    }

    public function test_ticket_and_report_filters_apply_by_themselves(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/tickets')->assertOk()
            ->assertSee('class="filters" data-auto-apply', false)
            ->assertSee("form[data-auto-apply]", false);

        $this->actingAs($admin)->get('/reports/tickets')->assertOk()
            ->assertSee('class="filters" data-auto-apply', false)
            ->assertSee("form[data-auto-apply]", false);
    }

    public function test_withdraw_button_asks_for_confirmation_first(): void
    {
        $owner = User::factory()->create();
        $ticket = $this->createTicket($owner);

        $this->actingAs($owner)->get("/tickets/{$ticket->id}")->assertOk()
            ->assertSee('Withdraw ticket')
            ->assertSee('data-confirm-title="Withdraw ticket #'.$ticket->id.'?"', false)
            ->assertSee('data-confirm-ok="Yes, withdraw it"', false)
            ->assertSee('m4-confirm', false);
    }
}
