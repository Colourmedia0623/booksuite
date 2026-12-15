<?php

namespace App\Support;

/** Time-based one-time codes (RFC 6238), as made by Google Authenticator, Microsoft Authenticator and similar apps. */
class Totp
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function newSecret(): string
    {
        $bytes = random_bytes(20);
        $bits = '';
        foreach (str_split($bytes) as $b) { $bits .= str_pad(decbin(ord($b)), 8, '0', STR_PAD_LEFT); }
        $out = '';
        foreach (str_split($bits, 5) as $chunk) { $out .= self::ALPHABET[bindec(str_pad($chunk, 5, '0'))]; }
        return $out;
    }

    private static function decode(string $secret): string
    {
        $bits = '';
        foreach (str_split(strtoupper(preg_replace('/[^A-Z2-7]/i', '', $secret))) as $c) { $bits .= str_pad(decbin(strpos(self::ALPHABET, $c)), 5, '0', STR_PAD_LEFT); }
        $out = '';
        foreach (str_split($bits, 8) as $byte) { if (strlen($byte) === 8) { $out .= chr(bindec($byte)); } }
        return $out;
    }

    public static function code(string $secret, ?int $at = null): string
    {
        $counter = intdiv($at ?? time(), 30);
        $h = hash_hmac('sha1', pack('N2', 0, $counter), self::decode($secret), true);
        $o = ord($h[19]) & 0xf;
        $n = ((ord($h[$o]) & 0x7f) << 24) | (ord($h[$o + 1]) << 16) | (ord($h[$o + 2]) << 8) | ord($h[$o + 3]);
        return str_pad((string) ($n % 1000000), 6, '0', STR_PAD_LEFT);
    }

    /** Accepts the code for now, or 30 seconds either side (phone clocks drift). */
    public static function verify(string $secret, string $code): bool
    {
        $code = preg_replace('/\D/', '', $code);
        if (strlen($code) !== 6) { return false; }
        foreach ([-1, 0, 1] as $w) {
            if (hash_equals(self::code($secret, time() + $w * 30), $code)) { return true; }
        }
        return false;
    }

    public static function uri(string $secret, string $email): string
    {
        return 'otpauth://totp/' . rawurlencode('BookSuite admin:' . $email) . '?secret=' . $secret . '&issuer=BookSuite&digits=6&period=30';
    }
}
