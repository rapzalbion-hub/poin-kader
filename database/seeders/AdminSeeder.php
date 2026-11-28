<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        if (User::withTrashed()->where('role', UserRole::Admin->value)->exists()) {
            $this->command->info('Admin Utama sudah ada, dilewati.');

            return;
        }

        $config = config('poinkader.admin');

        $name = trim((string) ($config['name'] ?? '')) ?: 'Admin Utama';
        $username = strtolower(trim((string) ($config['username'] ?? '')));
        $email = trim((string) ($config['email'] ?? '')) ?: null;
        $password = (string) ($config['password'] ?? '');

        if ($username === '' || $password === '') {
            throw new RuntimeException('ADMIN_USERNAME dan ADMIN_PASSWORD wajib diisi di .env.');
        }

        if (! preg_match('/^[a-z0-9._-]{3,50}$/', $username)) {
            throw new RuntimeException('ADMIN_USERNAME hanya boleh huruf, angka, titik, garis bawah, dan strip (3-50 karakter).');
        }

        if (strlen($password) < 12) {
            throw new RuntimeException('ADMIN_PASSWORD minimal 12 karakter.');
        }

        if ($email !== null && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('ADMIN_EMAIL tidak valid.');
        }

        $admin = new User([
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'password' => $password, // di-hash otomatis oleh cast 'hashed'
        ]);

        // role dan is_active tidak fillable, jadi diatur eksplisit.
        $admin->role = UserRole::Admin;
        $admin->is_active = true;
        $admin->email_verified_at = now();
        $admin->save();

        $this->command->info("Admin Utama dibuat dengan username: {$username}");
    }
}