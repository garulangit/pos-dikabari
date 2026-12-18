<?php

use App\Models\User;
use App\Rules\AccountPassword;
use App\Services\AccountSecurity;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

Artisan::command('admin:create {email}', function () {
    $email = mb_strtolower($this->argument('email'));
    $validator = Validator::make(['email' => $email], ['email' => 'required|email|max:254|unique:users,email']);
    if ($validator->fails()) {
        $this->error('Email tidak valid atau sudah digunakan.');

        return 1;
    }
    $this->line(AccountPassword::HINT);
    $validator = Validator::make([
        'password' => $this->secret('Kata sandi baru'),
        'password_confirmation' => $this->secret('Ulangi kata sandi'),
    ], ['password' => ['required', 'confirmed', new AccountPassword]]);
    if ($validator->fails()) {
        $this->error('Kata sandi tidak memenuhi syarat atau konfirmasi tidak sama.');

        return 1;
    }

    DB::transaction(function () use ($email, $validator) {
        $user = User::create([
            'name' => 'Administrator', 'email' => $email, 'role' => 'superadmin',
            'password' => Hash::make($validator->validated()['password']),
        ]);
        audit('platform.admin', ['account' => $user->id]);
    });
    $this->info('Superadmin berhasil dibuat.');

    return 0;
})->purpose('Buat akun superadmin dengan kata sandi melalui terminal interaktif');

Artisan::command('owner:reset {username}', function () {
    $username = strtolower($this->argument('username'));
    $owner = User::where('username', $username)->where('role', 'owner')->where('active', true)->firstOrFail();
    if (! $this->confirm("Identitas pemilik usaha #{$owner->merchant_id} sudah diverifikasi secara terpisah?")) {
        return 1;
    }
    $credentials = Validator::make([
        'password' => $this->secret('Kata sandi baru'),
        'password_confirmation' => $this->secret('Ulangi kata sandi'),
    ], ['password' => ['required', 'confirmed', new AccountPassword]])->validate();
    DB::transaction(function () use ($owner, $credentials) {
        $user = User::where('role', 'owner')->where('active', true)->lockForUpdate()->findOrFail($owner->id);
        AccountSecurity::revoke($user, $credentials['password']);
        audit('account.manual_reset', ['account' => $user->id], $user->merchant_id);
    });
    $this->info('Kata sandi diperbarui. Sesi lama dicabut.');

    return 0;
})->purpose('Pulihkan akun pemilik setelah verifikasi identitas oleh administrator');
