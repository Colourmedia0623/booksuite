<?php

namespace App\Console\Commands;

use App\Models\Restaurant;
use App\Support\SiteBuilder;
use Illuminate\Console\Command;

/**
 * The web addresses that need a secure certificate, one a line: every venue's BookSuite address,
 * and each own domain whose DNS points here (with its www or bare twin when that points here too).
 * Read by the server's certificate script, /usr/local/sbin/booksuite-certs.
 */
class SiteHosts extends Command
{
    protected $signature = 'sites:hosts';
    protected $description = 'List venue addresses and own domains that need a secure certificate';

    public function handle(): int
    {
        $base = parse_url(config('booksuite.app_url'), PHP_URL_HOST);
        $ips = SiteBuilder::serverIps();
        $hosts = [];
        Restaurant::query()->whereNotNull('settings->subdomain')->orderByDesc('updated_at')->get(['id', 'settings'])
            ->each(function (Restaurant $r) use (&$hosts, $base, $ips) {
                $sub = (string) $r->setting('subdomain');
                if ($base && preg_match('/^[a-z0-9](?:[a-z0-9-]{0,38}[a-z0-9])?$/', $sub)) {
                    $hosts[] = $sub . '.' . $base;
                }
                $d = (string) $r->setting('site_domain');
                if ($d !== '' && $r->setting('site_domain_ok') && SiteBuilder::validDomain($d)) {
                    $hosts[] = $d;
                    $twin = str_starts_with($d, 'www.') ? substr($d, 4) : 'www.' . $d;
                    $found = @gethostbynamel($twin) ?: [];
                    if ($found && ! array_diff($found, $ips)) {
                        $hosts[] = $twin;
                    }
                }
            });
        foreach (array_unique($hosts) as $h) {
            $this->line($h);
        }
        return self::SUCCESS;
    }
}
