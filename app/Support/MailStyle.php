<?php

namespace App\Support;

use App\Models\Restaurant;

/** Shared styles for the guest emails (mail.pro frame): buttons, labels, panels, in the venue's colours. */
class MailStyle
{
    public static function for(Restaurant $r): array
    {
        $st = $r->emailDesign()['style'];
        $font = "-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif";
        $ink = '#1f2420';
        $muted = '#6b7068';
        $line = '#e7e3dc';
        return [
            'accent' => $st['accent'], 'accentInk' => $st['accentInk'], 'ink' => $ink, 'muted' => $muted, 'line' => $line, 'soft' => '#f6f4ef',
            'btn' => 'display:inline-block;background:' . $st['accent'] . ';color:' . $st['accentInk'] . ';text-decoration:none;font-weight:700;font-size:15px;padding:14px 28px;border-radius:8px;font-family:' . $font,
            'btn2' => 'display:inline-block;background:#ffffff;color:' . $ink . ';text-decoration:none;font-weight:600;font-size:14px;padding:12px 22px;border-radius:8px;border:1px solid ' . $line . ';font-family:' . $font,
            'lbl' => 'font-size:11px;letter-spacing:.08em;text-transform:uppercase;color:' . $muted . ';padding-bottom:4px',
            'val' => 'font-size:15px;color:' . $ink . ';font-weight:600;line-height:1.4',
            'h1' => 'margin:0 0 14px;font-size:26px;line-height:1.25;font-weight:700;color:' . $ink,
            'p' => 'margin:0 0 10px;font-size:15px;line-height:1.6;color:' . $ink,
        ];
    }
}
