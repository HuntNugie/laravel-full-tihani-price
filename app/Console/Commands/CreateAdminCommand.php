<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreateAdminCommand extends Command
{
    protected $signature = 'tihani:create-admin
        {--name= : Nama lengkap Admin}
        {--email= : Alamat email unik untuk login Admin}
        {--password= : Kata sandi Admin (minimal 8 karakter)}';

    protected $description = 'Membuat akun Admin pertama untuk aplikasi TIHANI PRICE secara aman tanpa password polos di source code.';

    public function handle(): int
    {
        $isOptionDriven = $this->option('email') !== null && $this->option('password') !== null;

        $name = (string) ($this->option('name') ?: ($isOptionDriven ? 'Admin Tihani' : $this->ask('Nama lengkap Admin', 'Admin Tihani')));
        $email = Str::lower(trim((string) ($this->option('email') ?: $this->ask('Email Admin'))));
        $password = (string) ($this->option('password') ?: $this->secret('Kata sandi Admin (minimal 8 karakter)'));

        if (! $this->option('password')) {
            $confirmation = (string) $this->secret('Konfirmasi kata sandi Admin');
            if ($password !== $confirmation) {
                $this->error('Konfirmasi kata sandi tidak cocok.');

                return self::FAILURE;
            }
        }

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ], [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $admin = User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ]);

        $this->info("Akun Admin '{$admin->email}' berhasil dibuat.");

        return self::SUCCESS;
    }
}
