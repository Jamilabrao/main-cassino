<?php

namespace App\Support;

class PixKey
{
    public static function destination(string $pix, ?string $ownerDocument = null): array
    {
        $pix = trim($pix);
        $digits = preg_replace('/\D/', '', $pix) ?? '';
        $owner = preg_replace('/\D/', '', (string) $ownerDocument) ?? '';

        if (str_contains($pix, '@')) {
            $payload = [
                'pix_key' => $pix,
                'pix_key_type' => 'email',
            ];
        } elseif (strlen($digits) === 11) {
            return [
                'pix_key' => $digits,
                'pix_key_type' => 'cpf',
            ];
        } elseif (strlen($digits) === 14) {
            return [
                'pix_key' => $digits,
                'pix_key_type' => 'cnpj',
            ];
        } elseif (str_starts_with($pix, '+') || strlen($digits) >= 12) {
            $payload = [
                'pix_key' => '+' . ltrim($digits, '+'),
                'pix_key_type' => 'phone',
            ];
        } else {
            $payload = [
                'pix_key' => $pix,
                'pix_key_type' => 'evp',
            ];
        }

        if ($owner !== '') {
            $payload['key_owner_document'] = $owner;
        }

        return $payload;
    }
}
