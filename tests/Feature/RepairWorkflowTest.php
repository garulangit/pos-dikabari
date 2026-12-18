<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\RepairTicket;
use App\Models\User;
use App\Services\Sales;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\CreatesRepairs;
use Tests\TestCase;

class RepairWorkflowTest extends TestCase
{
    use CreatesRepairs, RefreshDatabase;

    private User $owner;

    private RepairTicket $ticket;

    private Product $labor;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeSecond();
        $this->owner = User::factory()->create();
        $this->ticket = $this->repairTicket($this->owner->merchant, $this->owner, ['warranty_days' => 30]);
        $this->url = '/servis/'.$this->ticket->id;
        $this->labor = Product::factory()->create([
            'merchant_id' => $this->owner->merchant_id, 'name' => 'Pemeriksaan', 'price' => 90000,
            'cost' => 23457, 'kind' => 'service', 'flexible_price' => true,
        ]);
    }

    private function revision(): int
    {
        return (int) $this->ticket->events()->max('id');
    }

    private function offer(int $price = 80000): array
    {
        return [
            'revision' => $this->revision(), 'diagnosis' => 'Perlu perbaikan modul daya',
            'lines' => [['product_id' => $this->labor->id, 'quantity' => 1, 'price' => $price]],
        ];
    }

    private function progress(string $status, array $fields = []): TestResponse
    {
        return $this->postJson($this->url.'/progres', $fields + [
            'status' => $status, 'revision' => $this->revision(),
        ]);
    }

    public function test_staff_routes_require_an_active_shop_with_the_module_and_a_matching_merchant(): void
    {
        $this->getJson('/servis')->assertUnauthorized();
        $this->actingAs(User::factory()->create(['role' => 'superadmin', 'merchant_id' => null]))
            ->get('/servis')->assertForbidden();
        $other = User::factory()->create();
        $this->actingAs($other)->get('/servis')->assertForbidden();
        $this->progress('queued')->assertForbidden();
        $this->postJson($this->url.'/penawaran', $this->offer())->assertForbidden();
        $this->repairTicket($other->merchant, $other);
        $this->get($this->url)->assertNotFound();
        $this->get($this->url.'/nota')->assertNotFound();
        $this->progress('queued')->assertNotFound();
        $this->postJson($this->url.'/penawaran', $this->offer())->assertNotFound();

        $technician = $other->merchant->technicians()->create(['name' => 'Toni']);
        $inactive = $this->owner->merchant->technicians()->create(['name' => 'Ana', 'active' => false]);
        $this->actingAs($this->owner);
        foreach ([$technician, $inactive] as $tech) {
            $this->progress('queued', ['technician_id' => $tech->id])->assertNotFound();
        }
        $this->owner->merchant->update(['suspended_at' => now()]);
        $this->progress('queued')->assertForbidden();
        $this->assertSame('received', $this->ticket->fresh()->status);
        $this->assertDatabaseCount('repair_events', 0);
    }

    public function test_estimates_reject_unavailable_cross_shop_and_customized_items_and_spoofed_prices(): void
    {
        $this->actingAs($this->owner);
        foreach ([
            ['merchant_id' => User::factory()->create()->merchant_id],
            ['active' => false], ['available' => false], ['archived_at' => now()],
            ['variants' => [['name' => 'XL', 'price' => 5000]]],
            ['modifiers' => [['name' => 'Paket']]],
            ['kind' => 'part', 'price' => 90000],
            ['kind' => 'service', 'price' => 100000, 'flexible_price' => false],
        ] as $fields) {
            $product = Product::factory()->create($fields + ['merchant_id' => $this->owner->merchant_id, 'price' => 80000]);
            $input = $this->offer();
            $input['lines'][0]['product_id'] = $product->id;
            $this->postJson($this->url.'/penawaran', $input)->assertJsonValidationErrors('lines');
        }
        $duplicate = $this->offer();
        $duplicate['lines'][] = $duplicate['lines'][0];
        $this->postJson($this->url.'/penawaran', $duplicate)->assertJsonValidationErrors('lines.1.product_id');
        $this->postJson($this->url.'/penawaran', $this->offer(0))->assertJsonValidationErrors('lines.0.price');
        $this->assertNull($this->ticket->fresh()->approval_token);
        $this->assertDatabaseCount('repair_events', 0);
    }

    public function test_stale_updates_are_rejected_and_internal_notes_never_become_public_events(): void
    {
        $this->actingAs($this->owner);
        $stale = $this->offer();
        $tech = $this->owner->merchant->technicians()->create(['name' => 'Nina']);
        $update = ['technician_id' => $tech->id, 'public_note' => 'Diterima oleh teknisi', 'internal_note' => 'Informasi rahasia'];
        $this->progress('queued', $update)->assertRedirect($this->url);
        $this->progress('queued', $update)->assertRedirect($this->url);
        $this->progress('inspecting', ['revision' => 0])->assertJsonValidationErrors('revision');
        $this->postJson($this->url.'/penawaran', $stale)->assertJsonValidationErrors('revision');
        $this->assertSame($tech->id, $this->ticket->refresh()->technician_id);
        $this->assertSame($update['public_note'], $this->ticket->events()->sole()->message);
        $this->get($this->ticket->trackingUrl())->assertOk()->assertSee($update['public_note'])->assertDontSee($update['internal_note']);
    }

    public function test_revision_revokes_old_links_and_preserves_original_consent_without_tokens(): void
    {
        $this->actingAs($this->owner);
        $this->progress('inspecting')->assertRedirect();
        $this->progress('repairing', ['decision' => 'approved'])->assertJsonValidationErrors('status');
        $input = $this->offer();
        $this->postJson($this->url.'/penawaran', $input)->assertRedirect();
        $this->postJson($this->url.'/penawaran', $input)->assertJsonValidationErrors('revision');
        $old = $this->ticket->refresh()->approvalUrl();
        $oldToken = $this->ticket->approval_token;
        $this->assertNotSame($this->ticket->token, $oldToken);
        $this->postJson($this->url.'/penawaran', $this->offer(100000))->assertRedirect();
        $accept = ['decision' => 'approved', 'confirmed' => '1'];
        $this->post($old, $accept)->assertGone();
        $this->post($this->ticket->refresh()->approvalUrl(), $accept)->assertForbidden();
        auth()->forgetGuards();
        $this->post($this->ticket->refresh()->approvalUrl(), $accept)->assertOk();
        $this->actingAs($this->owner);
        $this->progress('repairing')->assertRedirect();

        $this->postJson($this->url.'/penawaran', $this->offer(120000))->assertRedirect();
        $this->assertNull($this->ticket->refresh()->decided_at);
        $this->assertSame('pending', $this->ticket->decision);
        $this->progress('repairing')->assertJsonValidationErrors('status');
        $versions = DB::table('repair_quote_history')->where('ticket_id', $this->ticket->id)->pluck('snapshot', 'version');
        $this->assertCount(2, $versions);
        $this->assertStringNotContainsString($oldToken, $versions[1]);
        $approved = json_decode($versions[2], true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('approved', $approved['decision']);
        $this->assertSame(100000, $approved['total']);
        $this->assertNotEmpty($approved['decided_at']);
        $this->travel(73)->hours();
        $this->post($this->ticket->approvalUrl(), $accept)->assertGone();
        $this->progress('cancelled')->assertRedirect();
        $this->assertNull($this->ticket->fresh()->approval_token);
    }

    public function test_approved_work_with_deposit_requires_full_payment_for_handover_and_warranty(): void
    {
        $this->actingAs($this->owner);
        $shift = app(Sales::class)->open($this->owner, 0);
        $payment = ['shift_id' => $shift->id, 'payment_method' => 'cash'];
        $this->postJson($this->url.'/uang-muka', $payment + [
            'quote_version' => 0, 'amount' => 50000, 'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();
        $this->postJson($this->url.'/penawaran', $this->offer(45000))->assertJsonValidationErrors('lines');
        $this->progress('cancelled')->assertJsonValidationErrors('status');
        $this->progress('unrepairable')->assertJsonValidationErrors('status');
        $this->postJson($this->url.'/penawaran', $this->offer())->assertRedirect();
        auth()->forgetGuards();
        $this->post($this->ticket->refresh()->approvalUrl(), ['confirmed' => '1', 'decision' => 'approved'])->assertOk();
        $this->actingAs($this->owner);
        foreach (['waiting_parts', 'repairing', 'testing', 'ready'] as $status) {
            $this->progress($status)->assertRedirect($this->url);
        }
        $this->progress('completed', ['sale_id' => 1])->assertJsonValidationErrors('status');
        $this->postJson($this->url.'/bayar', $payment + [
            'quote_version' => 1, 'deposit_id' => $this->ticket->deposits()->sole()->id, 'paid' => 30000,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();
        $this->assertSame(80000, $this->ticket->refresh()->sale->total);
        $this->assertNull($this->ticket->warranty_until);
        $this->postJson($this->url.'/penawaran', $this->offer())->assertJsonValidationErrors('lines');
        $this->progress('repairing')->assertJsonValidationErrors('status');
        $this->travel(2)->days();
        $this->progress('completed')->assertRedirect();
        $this->assertTrue($this->ticket->refresh()->completed_at->isToday());
        $this->assertTrue($this->ticket->warranty_until->isSameDay(today()->addDays(30)));
        $this->progress('completed')->assertJsonValidationErrors('revision');
        $this->assertSame(1, $this->ticket->events()->where('status', 'completed')->count());
        $this->assertDatabaseCount('sales', 1);
    }

    public function test_overview_scopes_search_counts_and_finances_to_the_merchant_and_actor(): void
    {
        $this->ticket->update(['expected_date' => today()->subDay(), 'serial' => 'REF-123', 'internal_note' => 'Biaya rahasia']);
        $other = User::factory()->create();
        $foreign = $this->repairTicket($other->merchant, $other, ['expected_date' => today()->subDay(), 'serial' => 'REF-123']);
        $ready = $this->repairTicket($this->owner->merchant, $this->owner, [
            'expected_date' => today()->subDay(), 'status' => 'ready', 'total' => 85000, 'decision' => 'approved', 'deposit' => 35000,
        ]);
        $response = $this->actingAs($this->owner)->get('/servis?group=late&q=REF-123')->assertOk()
            ->assertSee($this->ticket->number)->assertDontSee($foreign->number)->assertDontSee($ready->number);
        $this->assertSame(1, $response->viewData('totals')['late']);
        $this->assertSame(35000, $response->viewData('income')['deposit']);
        $this->assertSame(50000, $response->viewData('income')['due']);
        $cashier = User::factory()->create(['merchant_id' => $this->owner->merchant_id, 'role' => 'cashier']);
        $this->actingAs($cashier)->get('/servis?q=Rani')->assertOk()->assertViewHas('income', fn ($value) => $value === null)
            ->assertSee($ready->number)->assertDontSee($foreign->number);
    }

    public function test_cashier_ticket_omits_costs_and_printed_receipt_protects_private_notes_and_phone(): void
    {
        $this->ticket->update(['internal_note' => 'Biaya rahasia']);
        $cashier = User::factory()->create(['merchant_id' => $this->owner->merchant_id, 'role' => 'cashier']);
        $this->actingAs($cashier);
        $this->get($this->url.'/nota')->assertOk()->assertSee($this->ticket->number)
            ->assertSee('data:image/svg+xml;base64,', false)->assertDontSee('Biaya rahasia')
            ->assertDontSee($this->ticket->customer->phone)->assertSee('****7890');
        $catalog = $this->get($this->url)->assertOk()->assertDontSee('Rp23.457')->viewData('catalog');
        $this->assertSame([$this->labor->id], array_column($catalog, 'id'));
        $this->assertSame([], array_column($catalog, 'cost'));
    }
}
