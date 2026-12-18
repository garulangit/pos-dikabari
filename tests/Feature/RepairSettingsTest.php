<?php

namespace Tests\Feature;

use App\Models\Merchant;
use App\Models\RepairTechnician;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreatesRepairs;
use Tests\TestCase;

final class RepairSettingsTest extends TestCase
{
    use CreatesRepairs;
    use RefreshDatabase;

    public function test_owner_customizes_tracking_and_intake_for_only_their_own_store(): void
    {
        $owner = User::factory()->create();
        $other = Merchant::factory()->create()->refresh();
        $this->assertFalse($owner->merchant->repairs_enabled);
        $this->actingAs($owner)->get('/settings?tab=repairs')->assertOk()->assertSee('Aktifkan servis')
            ->assertDontSee('Tambah teknisi');
        $this->get(route('repairs.settings'))->assertRedirect(route('settings.index', ['tab' => 'repairs']));
        $labels = ['Dicatat', 'Antre', 'Diperiksa', 'Siap diserahkan'];
        $this->put(route('settings.repairs'), [
            'merchant_id' => $other->id, 'name' => 'Nama pengganti',
            'repairs_enabled' => 1, 'repair_slug' => 'Jaya-Bengkel', 'repair_prefix' => 'jyr',
            'repair_labels' => $labels, 'repair_warranty_days' => 45, 'repair_show_logo' => 1,
            'repair_terms' => 'Bawa nota.', 'repair_phone' => '081234567890',
            'repair_fields' => "Warna\r\n  Ukuran\n\n", 'repair_categories' => "TV\nHP",
            'repair_message' => 'Lacak {nomor} di {tautan}',
        ])->assertRedirect(route('settings.index', ['tab' => 'repairs']))->assertSessionHasNoErrors();

        $merchant = $owner->merchant->refresh();
        $this->assertTrue($merchant->repairs_enabled);
        $this->assertTrue($merchant->repair_show_logo);
        $this->assertNotSame('Nama pengganti', $merchant->name);
        $this->assertSame('jaya-bengkel', $merchant->repair_slug);
        $this->assertSame('JYR', $merchant->repair_prefix);
        $this->assertSame(45, $merchant->repair_warranty_days);
        $this->assertSame('6281234567890', $merchant->repair_phone);
        $this->assertSame($labels, $merchant->repairLabels());
        $this->assertSame(['Warna', 'Ukuran'], $merchant->repair_fields);
        $this->assertSame(['TV', 'HP'], $merchant->repair_categories);
        $this->assertSame('Bawa nota.', $merchant->repair_terms);
        $this->assertSame('Lacak {nomor} di {tautan}', $merchant->repairMessage());
        $this->assertFalse($other->refresh()->repairs_enabled);
        $this->get('/settings?tab=repairs')->assertOk()->assertSee('/cek/jaya-bengkel')->assertSee('Tambah teknisi');
        $this->assertDatabaseHas('audit_logs', ['action' => 'repair.settings', 'merchant_id' => $merchant->id]);
    }

    public function test_settings_validate_slugs_phone_fields_and_distinct_labels(): void
    {
        $owner = User::factory()->create();
        Merchant::factory()->create(['repair_slug' => 'sudah-ada']);
        $this->actingAs($owner);
        $base = ['repairs_enabled' => 1, 'repair_slug' => 'baru'];
        foreach ([
            'repair_slug' => ['Sudah-Ada', '../toko', 'salah--tanda', 'x', null],
            'repair_phone' => ['+1234567890', '08123xxx'],
            'repair_prefix' => ['#', 'TERLALUPANJANG'],
            'repair_fields' => ["Nama\nnama", 'data.x', '3', implode("\n", range('a', 'k'))],
            'repair_labels' => [['A', 'B', 'C'], ['Sama', 'sama', 'lain', 'beda']],
            'repair_message' => ['Halo {nama}'],
            'repair_warranty_days' => [-1, 3651],
        ] as $field => $invalid) {
            foreach ($invalid as $value) {
                $this->putJson(route('settings.repairs'), [$field => $value] + $base)
                    ->assertUnprocessable()->assertJsonValidationErrors(
                        $field === 'repair_labels' && count($value) === 4 ? 'repair_labels.0' : $field
                    );
            }
        }
        $this->assertFalse($owner->merchant->refresh()->repairs_enabled);
    }

    public function test_existing_tickets_keep_their_tracking_address_and_block_disable_until_closed(): void
    {
        $owner = User::factory()->create();
        $ticket = $this->repairTicket($owner->merchant, $owner);
        $slug = $owner->merchant->repair_slug;
        $this->actingAs($owner)->put(route('settings.repairs'), ['repairs_enabled' => 1, 'repair_slug' => 'changed'])
            ->assertSessionHasErrors('repair_slug');
        $this->put(route('settings.repairs'), ['repairs_enabled' => 0])->assertSessionHasErrors('repairs_enabled');
        $this->assertTrue($owner->merchant->refresh()->repairs_enabled);
        $ticket->update(['status' => 'cancelled']);
        $this->put(route('settings.repairs'), ['repairs_enabled' => 0])->assertSessionHas('success');
        $this->assertFalse($owner->merchant->refresh()->repairs_enabled);
        $this->assertSame($slug, $owner->merchant->repair_slug);
        $this->put(route('settings.repairs'), ['repairs_enabled' => 1])->assertSessionHas('success');
        $this->assertTrue($owner->merchant->refresh()->repairs_enabled);
    }

    public function test_roster_is_scoped_per_store_and_technicians_can_be_disabled(): void
    {
        $owner = User::factory()->create();
        $other = Merchant::factory()->create();
        $foreign = $other->technicians()->create(['name' => 'Rama']);
        $this->actingAs($owner)->post(route('settings.technicians.store'), ['name' => 'Bima'])->assertNotFound();
        $owner->merchant->update(['repairs_enabled' => true, 'repair_slug' => 'toko']);
        $this->post(route('settings.technicians.store'), ['name' => 'Rama', 'merchant_id' => $other->id])->assertSessionHas('success');
        $own = RepairTechnician::forMerchant($owner->merchant_id)->sole();
        $this->assertTrue($own->active);
        $this->post(route('settings.technicians.store'), ['name' => 'Rama'])->assertSessionHasErrors('name');
        $this->put(route('settings.technicians.update', $foreign->id), ['name' => 'Rama', 'active' => 0])->assertNotFound();
        $this->assertTrue($foreign->refresh()->active);
        $this->put(route('settings.technicians.update', $own->id), ['name' => 'Bima', 'active' => 0])->assertSessionHas('success');
        $this->assertFalse($own->refresh()->active);
        $this->get('/settings?tab=repairs')->assertOk()->assertSee('Bima')->assertDontSee('Rama');
        $this->assertDatabaseHas('audit_logs', ['action' => 'technician.update', 'merchant_id' => $owner->merchant_id]);
    }

    public function test_only_an_active_owner_controls_the_repair_module(): void
    {
        $owner = User::factory()->create();
        $cashier = User::factory()->for($owner->merchant)->create(['role' => 'cashier']);
        $admin = User::factory()->create(['role' => 'superadmin', 'merchant_id' => null]);
        $owner->merchant->update(['repairs_enabled' => true, 'repair_slug' => 'toko']);
        foreach ([$cashier, $admin] as $user) {
            $this->actingAs($user)->get('/settings?tab=repairs')->assertForbidden();
            $this->get(route('repairs.settings'))->assertForbidden();
            $this->put(route('settings.repairs'), ['repairs_enabled' => 0])->assertForbidden();
            $this->post(route('settings.technicians.store'), ['name' => 'Bima'])->assertForbidden();
        }
        $owner->merchant->update(['suspended_at' => now()]);
        $this->actingAs($owner)->put(route('settings.repairs'), ['repairs_enabled' => 0])->assertForbidden();
        $this->assertTrue($owner->merchant->refresh()->repairs_enabled);
    }
}
