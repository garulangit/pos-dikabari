<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QrisTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_owner_can_set_or_replace_the_private_qris_image_with_password_confirmation(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $staff = User::factory()->create(['merchant_id' => $owner->merchant_id, 'role' => 'cashier']);
        $image = fn () => UploadedFile::fake()->image('kode.jpg', 800, 800);
        $url = '/settings/qris';

        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($staff)->put($url, ['qris' => $image(), 'current_password' => 'password'])->assertForbidden();
        $this->actingAs($owner)->put($url, ['qris' => $image(), 'current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->put($url, ['current_password' => 'password', 'qris' => UploadedFile::fake()->image('small.png', 40, 40)])->assertSessionHasErrors('qris');
        $this->put($url, ['current_password' => 'password', 'qris' => UploadedFile::fake()->create('code.svg')])->assertSessionHasErrors('qris');
        $this->put($url, ['current_password' => 'password', 'qris' => $image(), 'remove_qris' => '1'])->assertSessionHasErrors('qris');
        $this->assertEmpty(Storage::disk('local')->allFiles());
        $this->put($url, ['current_password' => 'password', 'qris' => $image()])->assertSessionHasNoErrors()->assertRedirect();
        $path = $owner->merchant->refresh()->qris_image;
        $this->assertStringStartsWith("qris/{$owner->merchant_id}/", $path);
        $this->assertSame('image/png', Storage::disk('local')->mimeType($path));
        $this->get('/settings?tab=business')->assertOk()->assertSee('QRIS statis');
        $this->actingAs($staff)->get($url)->assertOk()->assertHeader('Content-Type', 'image/png')
            ->assertHeaderContains('Cache-Control', 'no-store');
        $this->actingAs($staff)->put($url, ['current_password' => 'password', 'remove_qris' => '1'])->assertForbidden();
        $this->travel(61)->seconds();
        $this->actingAs($owner)->put($url, ['current_password' => 'password', 'qris' => $image()])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($path);
        $this->get($url.'?v='.hash('sha256', $path))->assertNotFound();
        $this->put($url, ['current_password' => 'password', 'remove_qris' => '1'])->assertSessionHasNoErrors();
        $this->assertNull($owner->merchant->refresh()->qris_image);
        $this->assertEmpty(Storage::disk('local')->allFiles());
        $this->assertSame(3, AuditLog::forMerchant($owner->merchant_id)->where('action', 'business.qris')->count());
    }

    public function test_another_shop_cannot_display_or_remove_a_foreign_image(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($owner)->put('/settings/qris', ['current_password' => 'password',
            'qris' => UploadedFile::fake()->image('merchant.png', 256, 256)])->assertSessionHasNoErrors();
        $path = $owner->merchant->refresh()->qris_image;
        $this->actingAs($other)->get('/settings/qris?merchant_id='.$owner->merchant_id)->assertNotFound();
        $other->merchant->update(['qris_image' => $path]);
        $this->get('/settings/qris')->assertNotFound();
        $this->put('/settings/qris', ['current_password' => 'password', 'remove_qris' => '1'])->assertSessionHasNoErrors();
        Storage::disk('local')->assertExists($path);
        $this->actingAs($owner)->get('/settings/qris')->assertOk();
    }
}
