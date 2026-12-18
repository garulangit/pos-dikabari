<?php

namespace Tests\Feature;

use App\Models\RepairCustomer;
use App\Models\RepairTechnician;
use App\Models\RepairTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class RepairIntakeTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $role = 'owner'): User
    {
        $staff = User::factory()->create(['role' => $role]);
        $staff->merchant->update([
            'repairs_enabled' => true,
            'repair_slug' => 'toko-'.$staff->merchant_id,
            'repair_prefix' => 'TV',
            'repair_categories' => ['Televisi', 'Kulkas'],
            'repair_fields' => ['Nomor segel'],
            'repair_warranty_days' => 30,
        ]);

        return $staff;
    }

    private function payload(): array
    {
        return [
            'intake_key' => (string) Str::uuid(), 'name' => 'Rani', 'phone' => '0812-3456-7890',
            'device' => 'Televisi', 'brand' => 'Samsung', 'model' => 'LED', 'complaint' => 'Suara hilang',
            'condition' => 'Lecet ringan', 'accessories' => 'Kabel, remote', 'serial' => 'TEST-0007',
            'extra' => ['Nomor segel' => '012'], 'priority' => '1', 'expected_date' => now()->addDays(2)->toDateString(),
            'public_note' => 'Kami akan mengabari setelah pengecekan.', 'internal_note' => 'Rak nomor 9',
        ];
    }

    public function test_cashier_can_receive_once_and_retry_an_identical_intake_with_a_private_photo(): void
    {
        Storage::fake('local');
        $staff = $this->staff('cashier');
        $technician = $staff->merchant->technicians()->create(['name' => 'Budi']);
        $this->actingAs($staff);
        $this->get(route('repairs.create'))->assertOk()->assertSee('Kulkas')->assertSee('Nomor segel')->assertSee('Budi');
        $payload = $this->payload() + [
            'image' => UploadedFile::fake()->image('kondisi.png', 128, 96),
            'technician_id' => $technician->id, 'status' => 'completed', 'user_id' => 12345,
            'merchant_id' => 12345, 'deposit' => 350000, 'total' => 350000, 'decision' => 'approved',
        ];
        $this->post(route('repairs.store'), $payload)->assertSessionHasNoErrors();
        $ticket = RepairTicket::sole();
        $this->assertMatchesRegularExpression('/^TV-[0-9]{6}-[A-Z0-9]{8}$/', $ticket->number);
        $this->assertSame(48, strlen($ticket->token));
        $this->assertSame('6281234567890', $ticket->customer->phone);
        $this->assertSame($staff->merchant_id, $ticket->merchant_id);
        $this->assertSame($staff->id, $ticket->user_id);
        $this->assertSame($technician->id, $ticket->technician_id);
        $this->assertSame('received', $ticket->status);
        $this->assertNull($ticket->decision);
        $this->assertSame(0, $ticket->total);
        $this->assertSame(0, $ticket->deposit);
        $this->assertSame(30, $ticket->warranty_days);
        $this->assertTrue($ticket->priority);
        $this->assertSame($payload['extra'], $ticket->extra);
        $this->assertSame($payload['internal_note'], $ticket->internal_note);
        $this->assertSame($payload['public_note'], $ticket->events()->sole()->message);
        $this->assertDatabaseHas('audit_logs', ['action' => 'repair.received', 'user_id' => $staff->id]);
        Storage::disk('local')->assertExists($ticket->photo);
        $this->assertStringStartsWith("repairs/{$staff->merchant_id}/", $ticket->photo);
        $this->get(route('repairs.photo', $ticket->id))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->post(route('repairs.store'), ['intent' => 'print'] + $payload)->assertRedirect(route('repairs.print', $ticket->id));
        $this->post(route('repairs.store'), ['intent' => 'share'] + $payload)
            ->assertRedirect(route('repairs.show', ['id' => $ticket->id, 'share' => 1]));
        $this->post(route('repairs.store'), ['complaint' => 'Lain'] + $payload)->assertSessionHasErrors('intake_key');
        $this->post(route('repairs.store'), ['image' => UploadedFile::fake()->image('lain.jpg')] + $payload)->assertSessionHasErrors('intake_key');
        $this->assertDatabaseCount('repair_tickets', 1);
        $this->assertDatabaseCount('repair_customers', 1);
        $this->assertDatabaseCount('repair_events', 1);
        $this->assertSame([$ticket->photo], Storage::disk('local')->allFiles());
    }

    public function test_customer_lookup_and_history_cover_multiple_tickets_without_overwriting_contact_information(): void
    {
        $this->actingAs($this->staff());
        $this->post(route('repairs.store'), $this->payload())->assertSessionHasNoErrors();
        $customer = RepairCustomer::sole();
        $this->get(route('repairs.customers', ['q' => '0812']))->assertOk()->assertSee('Rani')->assertSee('1 tiket');
        $this->get(route('repairs.create', ['customer' => $customer->id]))->assertOk()->assertSee('Rani')->assertSee('6281234567890');
        $this->from(route('repairs.create'))->post(route('repairs.store'), ['phone' => '+62 812 3456 7890'] + $this->payload())
            ->assertSessionHasErrors('phone');
        $this->get(route('repairs.create'))->assertOk()->assertSee('Gunakan data');
        $this->post(route('repairs.store'), [
            'customer_id' => $customer->id, 'name' => 'Ganti', 'phone' => '082222222222',
            'device' => 'Radio', 'warranty_days' => '0',
        ] + $this->payload())->assertSessionHasNoErrors();
        $this->assertSame('Rani', RepairCustomer::sole()->name);
        $this->assertSame('6281234567890', $customer->refresh()->phone);
        $this->assertSame(0, $customer->tickets()->latest('id')->first()->warranty_days);
        $this->get(route('repairs.customer', $customer->id))->assertOk()->assertSee('2 tiket')
            ->assertSee('Radio')->assertSee('Televisi')->assertSee('TEST-0007');
    }

    public function test_customer_data_technicians_and_photos_cannot_cross_merchant_boundaries(): void
    {
        Storage::fake('local');
        $other = $this->staff();
        $technician = $other->merchant->technicians()->create(['name' => 'Budi-Teknisi-Lintas-Toko']);
        $this->actingAs($other)->post(route('repairs.store'), $this->payload() + ['image' => UploadedFile::fake()->image('unit.jpg')])->assertSessionHasNoErrors();
        $customer = RepairCustomer::sole();
        $ticket = RepairTicket::sole();
        $this->actingAs($this->staff());
        $this->get(route('repairs.customers'))->assertOk()->assertDontSee('Rani');
        $this->get(route('repairs.create'))->assertOk()->assertDontSee('Budi-Teknisi-Lintas-Toko')->assertViewHas('technicians', fn ($rows) => ! $rows->contains($technician));
        $this->get(route('repairs.customer', $customer->id))->assertNotFound();
        $this->get(route('repairs.create', ['customer' => $customer->id]))->assertNotFound();
        $this->get(route('repairs.photo', $ticket->id))->assertNotFound();
        $this->post(route('repairs.store'), ['customer_id' => $customer->id] + $this->payload())->assertNotFound();
        $this->post(route('repairs.store'), ['technician_id' => $technician->id] + $this->payload())->assertNotFound();
        $this->assertDatabaseCount('repair_tickets', 1);
        $this->assertDatabaseCount('repair_customers', 1);
        $this->post(route('repairs.store'), $this->payload())->assertSessionHasNoErrors();
        $this->assertDatabaseCount('repair_customers', 2);
    }

    public function test_invalid_or_unavailable_fields_block_intake_without_leaving_customer_or_photo_data(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());
        $this->get(route('repairs.create'))->assertForbidden();
        $this->post(route('repairs.store'), $this->payload())->assertForbidden();
        $staff = $this->staff();
        $this->actingAs($staff);
        $invalid = [
            'device' => '', 'complaint' => '', 'warranty_days' => -1, 'expected_date' => today()->subDay()->toDateString(),
            'image' => UploadedFile::fake()->create('virus.jpg', 40, 'text/plain'), 'phone' => '62abc',
        ];
        $this->post(route('repairs.store'), $invalid + $this->payload())->assertSessionHasErrors(array_keys($invalid));
        $technician = RepairTechnician::create(['merchant_id' => $staff->merchant_id, 'name' => 'Raka', 'active' => false]);
        $this->post(route('repairs.store'), ['technician_id' => $technician->id] + $this->payload())->assertNotFound();
        $this->post(route('repairs.store'), [
            'extra' => ['Unknown' => 'Value'], 'image' => UploadedFile::fake()->image('foto.jpg'),
        ] + $this->payload())->assertSessionHasErrors('extra');
        $this->assertDatabaseCount('repair_customers', 0);
        $this->assertDatabaseCount('repair_tickets', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }
}
