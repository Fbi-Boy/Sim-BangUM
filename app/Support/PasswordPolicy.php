<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

/** Aturan password baru. Password lama tetap bisa dipakai login. */
class PasswordPolicy
{
    public const HINT = 'Minimal 10 karakter, berisi huruf besar, huruf kecil, dan angka.';

    public const MESSAGES = [
        'current_password.current_password' => 'Password saat ini salah.',
        'password.min' => 'Password minimal 10 karakter.',
        'password.max' => 'Password maksimal 72 karakter.',
        'password.letters' => 'Password harus berisi huruf.',
        'password.mixed' => 'Password harus berisi huruf besar dan huruf kecil.',
        'password.numbers' => 'Password harus berisi angka.',
        'password.confirmed' => 'Konfirmasi password tidak sama.',
        'password.different' => 'Password baru harus berbeda dari password saat ini.',
    ];

    /** Password sekali pakai yang mudah dibacakan. Wajib diganti saat pertama masuk. */
    public static function temporary(): string
    {
        $pick = fn (string $characters, int $length) => implode('', array_map(fn () => $characters[random_int(0, strlen($characters) - 1)], range(1, $length)));

        return $pick('ABCDEFGHJKMNPQRSTUVWXYZ', 2).$pick('abcdefghjkmnpqrstuvwxyz', 5).'-'.$pick('23456789', 5);
    }

    public static function rule(): Password
    {
        return Password::min(10)->max(72)->letters()->mixedCase()->numbers();
    }
}
