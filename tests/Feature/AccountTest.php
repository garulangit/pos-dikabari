<?php

namespace Tests\Feature;

use App\Http\Controllers\AdminController;
use App\Models\AuditLog;
use App\Models\Platform;
use App\Models\User;
use App\Notifications\PasswordReset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'superadmin', 'merchant_id' => null]);
    }

    private function newPassword(): array
    {
        $password = 'Uji9'.Str::random(15);

        return ['password' => $password, 'password_confirmation' => $password];
    }

    public function test_registration_sets_owner_and_configured_trial_atomically(): void
    {
        $this->freezeSecond();
        Platform::settings()->update(['trial_days' => 7]);
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/register')->assertOk()->assertSee('7 hari');
        $registration = ['business_name' => 'Kedai A', 'name' => 'Rani', 'username' => 'Rani', 'phone' => '08123456789',
            'merchant_id' => 500, 'role' => 'superadmin'] + $this->newPassword();
        $this->post('/register', ['password' => '123', 'password_confirmation' => '123'] + $registration)
            ->assertSessionHasErrors('password');
        $this->assertDatabaseCount('merchants', 0);
        $this->post('/register', $registration)->assertRedirect(route('login'));
        $owner = User::sole();
        $this->assertGuest();
        $login = ['email' => 'Rani', 'password' => $registration['password']];
        $this->post('/login', $login)->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertNull($owner->merchant->trial_ends_at);
        $this->assertSame('pending', $owner->merchant->status());
        $this->travel(2)->days();
        $url = '/admin/merchants/'.$owner->merchant_id;
        $decision = ['action' => 'trial', 'revision' => AdminController::revision($owner->merchant)];
        $this->actingAs($this->admin())->post($url, $decision)->assertSessionHasNoErrors();
        $this->post($url, $decision)->assertSessionHasErrors('revision');
        $this->post('/logout');
        $this->post('/login', $login)->assertRedirect(route('dashboard'));
        $owner->refresh();
        $this->assertAuthenticatedAs($owner);
        $this->assertSame('owner', $owner->role);
        $this->assertSame('rani', $owner->username);
        $this->assertTrue(Hash::check($registration['password'], $owner->password));
        $this->assertSame('Kedai A', $owner->merchant->name);
        $this->assertTrue($owner->merchant->trial_ends_at->equalTo(now()->addDays(7)));
        $this->get('/dashboard')->assertOk();
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->post('/register', ['username' => 'rani'] + $registration)->assertSessionHasErrors('username');
        $this->assertDatabaseCount('merchants', 1);
        $this->post('/login', $login)->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($owner);
    }

    public function test_admin_can_reject_or_activate_paid_without_consuming_a_trial(): void
    {
        Platform::settings()->update(['trial_days' => 0]);
        $registration = ['business_name' => 'Usaha', 'name' => 'Rani', 'phone' => '08123456789'] + $this->newPassword();
        foreach (['paid', 'rejected'] as $name) {
            $this->post('/register', ['username' => $name] + $registration)->assertSessionHasNoErrors();
        }
        $this->actingAs($this->admin());
        foreach (['paid' => 'renew', 'rejected' => 'reject'] as $name => $action) {
            $owner = User::where('username', $name)->sole();
            $merchant = $owner->merchant;
            $url = '/admin/merchants/'.$merchant->id;
            $decision = ['revision' => AdminController::revision($merchant)];
            $this->post($url, ['action' => 'trial'] + $decision)->assertSessionHasErrors('action');
            $this->assertFalse($owner->refresh()->active);
            $this->post($url, ['action' => $action, 'months' => 3, 'amount' => 105000] + $decision)->assertSessionHasNoErrors();
            $this->assertSame($action === 'renew', $owner->refresh()->active);
            $this->assertSame($action === 'renew' ? 'active' : 'rejected', $merchant->refresh()->status());
            $this->assertNull($merchant->trial_ends_at);
            $this->post($url, ['action' => 'renew', 'months' => 3] + $decision)->assertSessionHasErrors('revision');
        }
        $this->assertSame(105000, AuditLog::where('action', 'platform.renew')->sole()->details['amount']);
    }

    public function test_owner_recovery_requires_confirmation_and_invalidates_existing_sessions(): void
    {
        $owner = User::factory()->create(['username' => 'pemilik', 'email' => null]);
        $password = $this->newPassword()['password'];
        $this->artisan('owner:reset pemilik')
            ->expectsConfirmation("Identitas pemilik usaha #{$owner->merchant_id} sudah diverifikasi secara terpisah?", 'yes')
            ->expectsQuestion('Kata sandi baru', $password)->expectsQuestion('Ulangi kata sandi', $password)
            ->assertSuccessful();
        $this->assertSame(2, $owner->refresh()->session_version);
        $this->post('/login', ['username' => 'PEMILIK', 'password' => $password])->assertRedirect(route('dashboard'));
        $this->get('/settings?tab=audit')->assertOk()->assertSee('account.manual_reset');
    }

    public function test_login_returns_local_destination_even_when_proxy_scheme_is_missing(): void
    {
        config(['app.url' => 'https://pos.example.test']);
        $owner = User::factory()->create(['username' => 'pemilik']);
        $this->postJson('http://pos.example.test/login', ['email' => 'pemilik', 'password' => 'password'])
            ->assertOk()->assertExactJson(['destination' => '/dashboard']);
        $this->assertAuthenticatedAs($owner);
        $this->get('http://pos.example.test/dashboard')->assertOk();
    }

    public function test_login_rate_limit_blocks_correction_until_timeout(): void
    {
        $user = User::factory()->create();
        $this->get('/login')->assertOk();
        for ($n = 0; $n < 5; $n++) {
            $this->post('/login', ['email' => $user->email, 'password' => Str::random(22)])
                ->assertSessionHasErrors('email');
        }
        $valid = ['email' => $user->email, 'password' => 'password'];
        $this->post('/login', $valid)->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->travel(61)->seconds();
        $this->post('/login', $valid)->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_superadmin_session_and_reset_are_isolated_by_host(): void
    {
        config(['app.admin_url' => 'https://admin.dikabari.my.id']);
        $admin = $this->admin();
        $data = ['email' => $admin->email, 'password' => 'password'];
        $this->post('/login', $data)->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->get('https://admin.dikabari.my.id/register')->assertNotFound();
        $this->get('https://admin.dikabari.my.id/login')->assertOk()->assertSee('Masuk sebagai admin');
        Notification::fake();
        $this->post('https://pos.dikabari.my.id/forgot-password', $data)->assertSessionHas('success');
        Notification::assertNothingSent();
        $this->post('https://admin.dikabari.my.id/forgot-password', $data)->assertSessionHas('success');
        Notification::assertSentTo($admin, PasswordReset::class, function ($notification) use ($admin) {
            return str_starts_with($notification->toMail($admin)->viewData['link'], 'https://admin.dikabari.my.id/reset-password/');
        });
        $this->post('https://admin.dikabari.my.id/login', $data)->assertRedirect('https://admin.dikabari.my.id/admin');
        $this->assertAuthenticatedAs($admin);
        $this->get('https://admin.dikabari.my.id/admin')->assertOk();
        $this->get('https://pos.dikabari.my.id/admin')->assertForbidden();
    }

    public function test_secure_password_reset_is_single_use_and_revokes_sessions(): void
    {
        Notification::fake();
        $user = User::factory()->create()->refresh();
        $this->get('/forgot-password')->assertOk();
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('success');
        Notification::assertSentTo($user, PasswordReset::class);
        $notification = Notification::sent($user, PasswordReset::class)->sole();
        $this->get('/reset-password/'.$notification->token)->assertOk();
        $form = ['email' => $user->email, 'token' => $notification->token] + $this->newPassword();
        $this->post('/reset-password', ['token' => Str::random(32)] + $form)->assertSessionHasErrors('email');
        $this->post('/reset-password', $form)->assertRedirect(route('login'));
        $this->assertTrue(Hash::check($form['password'], $user->refresh()->password));
        $this->assertSame(2, $user->session_version);
        $this->post('/reset-password', $form)->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($user)->withSession(['account_version' => 1])->get('/settings')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_change_password_requires_current_password_and_preserves_current_session(): void
    {
        $user = User::factory()->create()->refresh();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('dashboard'));
        $token = Password::createToken($user);
        $this->get('/settings?tab=security')->assertOk();
        $form = $this->newPassword();
        $this->put('/settings/password', $form + ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->put('/settings/password', $form + ['current_password' => 'password'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check($form['password'], $user->refresh()->password));
        $this->assertFalse(Password::tokenExists($user, $token));
        $this->get('/settings')->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_only_owner_can_manage_own_cashiers_and_deactivation_revokes_sessions_and_tokens(): void
    {
        $owner = User::factory()->create();
        $foreign = User::factory()->create(['role' => 'cashier']);
        $this->actingAs($owner);
        $this->post('/settings/cashiers', [
            'current_password' => 'password', 'name' => 'Ayu', 'email' => 'ayu@example.test', 'role' => 'owner', 'merchant_id' => $foreign->merchant_id,
        ] + $this->newPassword())->assertSessionHasNoErrors()->assertRedirect(route('settings.index', ['tab' => 'cashiers']));
        $cashier = User::where('email', 'ayu@example.test')->sole();
        $this->assertSame('cashier', $cashier->role);
        $this->assertSame($owner->merchant_id, $cashier->merchant_id);
        $this->get('/settings?tab=cashiers')->assertOk()->assertSee($cashier->email)->assertDontSee($foreign->email);
        $changes = ['name' => 'Ayu', 'active' => false];
        $password = ['current_password' => 'password'] + $this->newPassword();
        foreach ([$owner, $foreign] as $outside) {
            $this->put('/settings/cashiers/'.$outside->id, $changes)->assertNotFound();
            $this->put('/settings/cashiers/'.$outside->id.'/password', $password)->assertNotFound();
            $this->assertTrue($outside->refresh()->active);
        }
        $url = '/settings/cashiers/'.$cashier->id;
        $this->put($url.'/password', ['current_password' => 'wrong'] + $password)->assertSessionHasErrors('current_password');
        $this->put($url.'/password', $password)->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check($password['password'], $cashier->refresh()->password));
        $token = Password::createToken($cashier);
        $version = $cashier->session_version;
        $this->put($url, $changes)->assertSessionHasNoErrors();
        $this->assertFalse($cashier->refresh()->active);
        $this->assertFalse(Password::tokenExists($cashier, $token));
        $this->post('/logout');
        $this->post('/login', ['email' => $cashier->email, 'password' => $password['password']])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($owner)->put($url, ['active' => true] + $changes)->assertSessionHasNoErrors();
        $this->post('/logout');
        $this->actingAs($cashier->refresh())->withSession(['account_version' => $version])->get('/settings')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_cashier_is_denied_administration_and_billing_access(): void
    {
        $cashier = User::factory()->create(['role' => 'cashier']);
        $this->post('/login', ['email' => $cashier->email, 'password' => 'password'])->assertRedirect(route('pos'));
        $this->get('/settings')->assertOk()->assertSee('Ubah kata sandi')->assertDontSee('Langganan');
        foreach (['/settings?tab=business', '/settings?tab=plan', '/settings?tab=cashiers', '/admin', '/dashboard'] as $path) {
            $this->get($path)->assertForbidden();
        }
        $this->post('/settings/cashiers')->assertForbidden();
        $this->put('/settings/business')->assertForbidden();
        $this->put('/admin/platform')->assertForbidden();
    }

    public function test_profile_receipt_and_private_logo_are_scoped_to_current_merchant(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $form = ['name' => 'Warung Sari', 'prevent_negative' => 0, 'paper_width' => 80, 'receipt_footer' => 'Sampai jumpa',
            'merchant_id' => $other->merchant_id, 'subscription_ends_at' => now()->addYear()];
        $this->actingAs($owner);
        $this->put('/settings/business', $form + ['logo' => UploadedFile::fake()->create('logo.svg', 1, 'image/svg+xml')])
            ->assertSessionHasErrors('logo');
        $this->put('/settings/business', $form + ['logo' => UploadedFile::fake()->image('logo.png')])->assertSessionHasNoErrors();
        $merchant = $owner->merchant->refresh();
        $this->assertSame('Warung Sari', $merchant->name);
        $this->assertNull($merchant->subscription_ends_at);
        $this->assertFalse($merchant->prevent_negative);
        $this->assertSame(80, $merchant->paper_width);
        $this->assertSame('Sampai jumpa', $merchant->receipt_footer);
        Storage::disk('local')->assertExists($merchant->logo);
        $this->get('/settings/logo')->assertOk()->assertHeader('content-type', 'image/jpeg');
        $this->actingAs($other)->get('/settings/logo')->assertNotFound();
        $this->assertNull($other->merchant->logo);
    }

    public function test_admin_search_filters_and_price_changes_are_audited_without_private_sales_data(): void
    {
        $admin = $this->admin();
        $first = User::factory()->create(['email' => 'owner@example.test']);
        $second = User::factory()->create();
        $second->merchant->update(['subscription_ends_at' => now()->addMonth()]);
        $this->actingAs($first)->get('/admin')->assertForbidden();
        $this->put('/admin/platform')->assertForbidden();
        audit('sale.completed', ['sensitive' => 'Rahasia transaksi']);
        $this->actingAs($admin)->get('/dashboard')->assertForbidden();
        $this->get('/admin?q=owner%40example.test')->assertOk()->assertSee($first->email)->assertDontSee($second->email);
        $this->get('/admin?status=active')->assertOk()->assertSee($second->email)->assertDontSee($first->email);
        $this->put('/admin/platform', ['monthly_price' => 0, 'trial_days' => -1])->assertSessionHasErrors(['monthly_price', 'trial_days']);
        $this->put('/admin/platform', ['monthly_price' => 45000, 'trial_days' => 0])->assertSessionHasNoErrors();
        $this->assertSame(45000, Platform::settings()->monthly_price);
        $this->assertSame(0, Platform::settings()->trial_days);
        $this->get('/admin')->assertOk()->assertSee('Rp45.000')->assertDontSee('Rahasia transaksi');
        $this->assertDatabaseHas('audit_logs', ['action' => 'platform.settings', 'user_id' => $admin->id]);
    }

    public function test_subscription_grants_time_once_and_rejects_stale_activation_or_suspension(): void
    {
        $this->freezeSecond();
        $admin = $this->admin();
        $owner = User::factory()->create()->refresh();
        $merchant = $owner->merchant;
        $url = '/admin/merchants/'.$merchant->id;
        $renew = ['action' => 'renew', 'months' => 2, 'revision' => AdminController::revision($merchant)];
        $this->actingAs($owner)->post($url, $renew)->assertForbidden();
        $this->actingAs($admin)->post($url, $renew)->assertSessionHasNoErrors();
        $this->assertSame('active', $merchant->refresh()->status());
        $this->assertTrue($merchant->subscription_ends_at->equalTo($merchant->trial_ends_at->copy()->addMonthsNoOverflow(2)));
        $this->post($url, $renew)->assertSessionHasErrors('revision');
        $this->assertSame(1, AuditLog::where('action', 'platform.renew')->count());
        $this->post($url, ['action' => 'suspend', 'revision' => AdminController::revision($merchant)])->assertSessionHasNoErrors();
        $this->assertSame('suspended', $merchant->refresh()->status());
        $this->post($url, ['revision' => AdminController::revision($merchant)] + $renew)->assertForbidden();
        $this->post($url, ['action' => 'resume', 'revision' => AdminController::revision($merchant)])->assertSessionHasNoErrors();
        $this->assertSame('active', $merchant->refresh()->status());
        $this->assertSame(2, $owner->refresh()->session_version);
        $this->get('/admin')->assertOk()->assertSee('2 bulan sampai')->assertSee('Penangguhan dicabut');
    }

    public function test_expired_and_suspended_merchants_can_only_access_plan_and_account_security(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);
        foreach (['expired', 'suspended'] as $state) {
            $owner->merchant->update($state === 'expired' ? ['trial_ends_at' => now()->subMinute()] : ['suspended_at' => now(), 'trial_ends_at' => now()->addMonth()]);
            $this->assertSame($state, $owner->merchant->status());
            $this->get('/settings')->assertOk()->assertSee('Langganan');
            $this->get('/settings?tab=cashiers')->assertForbidden();
            $this->get('/pos')->assertRedirect(route('settings.index'));
            $this->getJson('/reports/export')->assertForbidden();
            $this->post('/sales')->assertForbidden();
            $this->put('/settings/business')->assertForbidden();
        }
    }
}
