<?php

use App\Models\User;
use App\Rules\AccountPassword;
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
