<?php

namespace App\Support;

use App\Models\Restaurant;

/**
 * The payer's full address, asked for wherever a guest pays: street, town and postcode, with their phone and email.
 * Shared by every checkout, so the fields, the rules and the wording are the same everywhere.
 */
class BillingAddress
{
    /** Validation rules. With $required false (nothing to pay) the fields stay optional. */
    public static function rules(bool $required = true): array
    {
        $r = $required ? 'required' : 'nullable';
        return [
            'address' => $r . '|string|max:200',
            'town' => $r . '|string|max:80',
            'postcode' => $r . '|string|max:12',
            'phone' => $r . '|string|max:40',
            'email' => $r . '|email|max:190',
        ];
    }

    /** The same messages without the venue's own word for postcode. */
    public const MESSAGES = [
        'address.required' => 'Please add your address: house number or name, and street.',
        'town.required' => 'Please add your town or city.',
        'postcode.required' => 'Please add your postcode.',
        'phone.required' => 'Please add your phone number.',
        'email.required' => 'Please add your email address.',
    ];

    public static function messages(?Restaurant $r = null): array
    {
        $pc = $r ? strtolower(Region::of($r)['postcode']) : 'postcode';
        return [
            'address.required' => 'Please add your address: house number or name, and street.',
            'town.required' => 'Please add your town or city.',
            'postcode.required' => 'Please add your ' . $pc . '.',
            'phone.required' => 'Please add your phone number.',
            'email.required' => 'Please add your email address.',
        ];
    }

    /** The address on one line, for records that keep it in a single field. */
    public static function line(array $d): ?string
    {
        $parts = array_filter(array_map(fn ($k) => trim((string) ($d[$k] ?? '')), ['address', 'town', 'postcode']), fn ($v) => $v !== '');
        return $parts ? mb_substr(implode(', ', $parts), 0, 300) : null;
    }

    /** For records with only address and postcode (spa appointments): street and town together. */
    public static function twoColumns(array $d): array
    {
        $c = self::columns($d);
        return ['address' => trim(implode(', ', array_filter([$c['address'], $c['town']]))) ?: null, 'postcode' => $c['postcode']];
    }

    /** The columns to save on a booking, stay, appointment or order that has address, town and postcode. */
    public static function columns(array $d): array
    {
        return [
            'address' => ($d['address'] ?? '') !== '' ? mb_substr(trim((string) $d['address']), 0, 200) : null,
            'town' => ($d['town'] ?? '') !== '' ? mb_substr(trim((string) $d['town']), 0, 80) : null,
            'postcode' => ($d['postcode'] ?? '') !== '' ? mb_strtoupper(mb_substr(trim((string) $d['postcode']), 0, 12)) : null,
        ];
    }
}
