<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Product;
use App\Models\RepairTicket;
use App\Models\User;
use App\Services\Sales;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\CreatesRepairs;
use Tests\TestCase;

class TrackingTest extends TestCase
{
    use CreatesRepairs, RefreshDatabase;

    private function offer(): RepairTicket
    {
        $owner = User::factory()->create();

        $product = Product::factory()->create(['merchant_id' => $owner->merchant_id, 'price' => 35000, 'track_stock' => true, 'stock' => 2]);

        return $this->repairTicket($owner->merchant, $owner, [
            'brand' => 'Model khusus QR', 'serial' => 'IMEI-PRIVATE', 'photo' => 'photos/private.jpg',
            'internal_note' => 'CATATAN PRIVAT', 'public_note' => 'Catatan <b>publik</b>',
            'extra' => ['Catatan' => 'KHUSUS TOKO'], 'status' => 'approval',
            'lines' => [['name' => 'Jasa pengecekan', 'quantity' => 2, 'price' => 35000, 'product_id' => $product->id, 'catalog_key' => Sales::catalogKey($product)]],
            'diagnosis' => 'Periksa mesin', 'approval_token' => Str::random(48),
            'approval_expires_at' => now()->addHour(), 'decision' => 'pending',
            'quote_version' => 2, 'total' => 70000, 'deposit' => 30000,
        ]);
    }

    public function test_manual_result_is_limited_and_does_not_issue_a_ticket_or_approval_link(): void
    {
        $ticket = $this->offer();
        $merchant = $ticket->merchant;
        $merchant->update(['phone' => '086669911122', 'repair_phone' => '628991233344']);
        $url = route('tracking.lookup', $merchant->repair_slug);
        $this->get($url)->assertOk()->assertHeader('Referrer-Policy', 'no-referrer')->assertSee('https://wa.me/628991233344')->assertDontSee('086669911122');
        $input = ['number' => strtolower($ticket->number), 'last_four' => '7890'];
        foreach ([['number' => 'SRV-XXXXX'], ['last_four' => '7891'], ['last_four' => '%890'], ['last_four' => ['7890']]] as $wrong) {
            $this->post($url, $wrong + $input)->assertStatus(422)->assertSee('Data belum cocok')->assertDontSee('Televisi');
        }
        $this->post($url, $input)->assertOk()->assertSee('Televisi')->assertSee('Perlu persetujuan')
            ->assertDontSee('Rp70.000')->assertDontSee('Model khusus QR')->assertDontSee('Catatan')
            ->assertDontSee($ticket->token)->assertDontSee($ticket->approval_token)->assertDontSee('6281234567890');
        $other = $this->offer();
        $this->post(route('tracking.lookup', $other->merchant->repair_slug), $input)->assertStatus(422);
    }

    public function test_manual_lookups_are_throttled_and_a_temporarily_blocked_number_does_not_block_the_qr_link(): void
    {
        $ticket = $this->offer();
        $url = route('tracking.lookup', $ticket->merchant->repair_slug);
        $input = ['number' => $ticket->number, 'last_four' => '1111'];
        foreach (range(1, 8) as $attempt) {
            $this->post($url, $input)->assertStatus(422);
        }
        $this->post($url, $input)->assertTooManyRequests();
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.19']);
        foreach (range(1, 4) as $attempt) {
            $this->post($url, $input)->assertStatus(422);
        }
        $this->post($url, $input)->assertTooManyRequests();
        $this->get($ticket->trackingUrl())->assertOk();
    }

    public function test_tracking_and_approval_disclose_only_public_fields_and_never_accept_each_others_tokens(): void
    {
        $ticket = $this->offer();
        $merchant = $ticket->merchant;
        $merchant->update(['repair_labels' => ['Datang', 'Menunggu', 'Ditangani', 'Ambil']]);
        $ticket->record('queued');
        $ticket->record('inspecting');
        $this->get($ticket->trackingUrl())->assertOk()->assertSee('no-referrer')->assertSee('noindex')
            ->assertSeeInOrder(['Datang', 'Menunggu', 'Ditangani', 'Ambil'])->assertSee('Catatan <b>publik</b>')
            ->assertDontSee('<b>publik</b>', false)->assertSee('Model khusus QR')->assertSee('Rp40.000')
            ->assertDontSee('Periksa mesin')->assertDontSee($ticket->approval_token);
        $this->get($ticket->approvalUrl())->assertOk()->assertSee('Jasa pengecekan')->assertSee('Periksa mesin')
            ->assertSee('Rp70.000')->assertDontSee('FINGERPRINT')->assertDontSee($ticket->token);
        foreach ([$ticket->trackingUrl(), $ticket->approvalUrl()] as $url) {
            $response = $this->get($url)->assertOk();
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
            foreach (['CATATAN PRIVAT', 'IMEI-PRIVATE', 'KHUSUS TOKO', 'photos/private.jpg', 'Tidak menyala', '6281234567890', 'Rani'] as $value) {
                $response->assertDontSee($value);
            }
        }
        $this->get(route('tracking.show', [$merchant->repair_slug, $ticket->approval_token]))->assertNotFound();
        $this->get(route('tracking.approval', [$merchant->repair_slug, $ticket->token]))->assertStatus(410);
        $this->assertSame('pending', $ticket->fresh()->decision);
    }

    public function test_decision_needs_confirmation_is_single_use_and_preserves_the_offered_amount(): void
    {
        $ticket = $this->offer();
        $url = $ticket->approvalUrl();
        $this->post($url, ['decision' => 'approved'])->assertStatus(422);
        $this->post($url, ['decision' => 'invalid', 'confirmed' => '1'])->assertStatus(422);
        $this->actingAs(User::factory()->create())
            ->post($url, ['decision' => 'approved', 'confirmed' => '1', 'total' => 500])
            ->assertOk()->assertSee('Perbaikan disetujui')->assertSee('Rp70.000');
        $this->post($url, ['decision' => 'rejected', 'confirmed' => '1'])->assertStatus(410);
        $this->get($url)->assertStatus(410)->assertDontSee('Periksa mesin');
        $ticket->refresh();
        $this->assertNull($ticket->approval_token);
        $this->assertNotNull($ticket->decided_at);
        $this->assertSame('approved', $ticket->decision);
        $this->assertSame('inspecting', $ticket->status);
        $this->assertSame(1, $ticket->events()->count());
        $audit = AuditLog::forMerchant($ticket->merchant_id)->where('action', 'repair.approved')->sole();
        $this->assertNull($audit->user_id);
        $this->assertSame(2, $audit->details['quote_version']);
        $this->assertSame(70000, $audit->details['total']);
    }

    public function test_superseded_expired_or_foreign_offers_cannot_be_accepted_and_customer_can_reject_current_offer(): void
    {
        $ticket = $this->offer();
        $input = ['decision' => 'approved', 'confirmed' => '1'];
        $slug = $this->offer()->merchant->repair_slug;
        $this->get(route('tracking.show', [$slug, $ticket->token]))->assertNotFound();
        $this->post(route('tracking.decide', [$slug, $ticket->approval_token]), $input)->assertStatus(410);
        $old = $ticket->approvalUrl();
        $ticket->update(['approval_token' => Str::random(48), 'quote_version' => 3]);
        $this->post($old, $input)->assertStatus(410);
        $this->travel(2)->hours();
        $this->get($ticket->approvalUrl())->assertStatus(410);
        $this->post($ticket->approvalUrl(), $input)->assertStatus(410);
        $this->assertSame('pending', $ticket->fresh()->decision);
        $ticket->update(['approval_token' => Str::random(48), 'approval_expires_at' => now()->addHour()]);
        $this->post($ticket->approvalUrl(), ['decision' => 'rejected', 'confirmed' => '1'])->assertOk()->assertSee('Penawaran ditolak');
        $this->assertSame('rejected', $ticket->fresh()->status);
        $this->assertSame('rejected', $ticket->fresh()->decision);
    }

    public function test_public_access_checks_logo_consent_and_active_merchant_status_even_on_decision(): void
    {
        Storage::fake('local');
        $ticket = $this->offer();
        $merchant = $ticket->merchant;
        $merchant->update(['logo' => "logos/{$merchant->id}/store.jpg"]);
        Storage::disk('local')->put($merchant->logo, 'logo');
        $logo = route('tracking.logo', $merchant->repair_slug);
        $this->get($logo)->assertNotFound();
        $merchant->update(['repair_show_logo' => true]);
        $this->get($logo)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $merchant->update(['logo' => 'logos/9999/store.jpg']);
        Storage::disk('local')->put($merchant->logo, 'other logo');
        $this->get($logo)->assertNotFound();

        foreach ([['repairs_enabled' => false], ['suspended_at' => now()], ['trial_ends_at' => today()->subDay()]] as $overrides) {
            $merchant->update($overrides + ['repairs_enabled' => true, 'suspended_at' => null]);
            $this->get(route('tracking.index', $merchant->repair_slug))->assertNotFound();
            $this->get($ticket->trackingUrl())->assertNotFound();
            $this->get($ticket->approvalUrl())->assertNotFound();
            $this->post($ticket->approvalUrl(), ['decision' => 'approved', 'confirmed' => '1'])->assertNotFound();
        }
        $this->assertSame('pending', $ticket->fresh()->decision);
    }

    public function test_closed_tickets_show_warranty_or_cancellation_without_a_balance_due(): void
    {
        $ticket = $this->offer();
        $ticket->update(['status' => 'completed', 'decision' => 'approved', 'completed_at' => now(), 'warranty_until' => today()->addDays(7)]);
        $this->get($ticket->trackingUrl())->assertOk()->assertSee('Garansi berlaku hingga')->assertSee(today()->addDays(7)->format('d/m/Y'));
        $this->travel(9)->days();
        $this->get($ticket->trackingUrl())->assertOk()->assertSee('Garansi berakhir');
        $ticket->update(['status' => 'cancelled']);
        $this->get($ticket->trackingUrl())->assertOk()->assertSee('Dibatalkan')->assertDontSee('Rp70.000')->assertDontSee('Garansi');
    }
}
