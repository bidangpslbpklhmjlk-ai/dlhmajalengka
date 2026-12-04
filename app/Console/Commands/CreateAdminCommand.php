<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdminCommand extends Command
{
    protected $signature = 'ritasi:create-admin';

    protected $description = 'Membuat akun administrator pertama pada instalasi baru';

    /**
     * Membuat akun administrator pertama melalui prompt terminal.
     */
    public function handle(): int
    {
        if (User::query()->where('role', User::ROLE_ADMIN)->exists()) {
            $this->error('Akun administrator sudah ada; command ini hanya untuk membuat administrator pertama.');

            return self::FAILURE;
        }

        $fullname = trim((string) $this->ask('Nama lengkap administrator'));
        $email = strtolower(trim((string) $this->ask('Email administrator')));
        $password = $this->secret('Kata sandi administrator');
        $passwordConfirmation = $this->secret('Konfirmasi kata sandi administrator');

        $validator = Validator::make([
            'fullname' => $fullname,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'fullname' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100'],
            'password' => ['required', 'string', Password::min(8)->mixedCase()->numbers()->symbols()],
            'password_confirmation' => ['required', 'string', 'same:password'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        if (User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            $this->error('Email sudah digunakan oleh akun lain.');

            return self::FAILURE;
        }

        $admin = new User;
        $admin->fullname = $fullname;
        $admin->email = $email;
        $admin->phone = null;
        $admin->password = (string) $password;
        $admin->bio = '';
        $admin->photo_path = null;
        $admin->role = User::ROLE_ADMIN;
        $admin->save();

        $this->info("Administrator pertama berhasil dibuat: {$admin->email}");

        return self::SUCCESS;
    }
}
