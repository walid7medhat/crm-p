<?php

namespace App\Services;

use App\Models\QrCardSetting;
use App\Models\User;
use App\Support\Brand\BrandIsolation;
use App\Support\Brand\BrandUrl;
use Illuminate\Support\Str;

/**
 * Agent QR business card: token, public URL, the agent's public profile and
 * the company settings that shape the public /card/{token} page.
 */
class QrCardService
{
    private const PLATFORM_NAMES = [
        'whatsapp' => 'WhatsApp', 'instagram' => 'Instagram', 'facebook' => 'Facebook', 'tiktok' => 'TikTok',
        'youtube' => 'YouTube', 'linkedin' => 'LinkedIn', 'x' => 'X', 'snapchat' => 'Snapchat',
        'telegram' => 'Telegram', 'website' => 'Website',
    ];

    /** The agent's unguessable card code, created on first use. */
    public function tokenFor(User $user): string
    {
        if (filled($user->card_token)) {
            return $user->card_token;
        }

        do {
            $token = Str::lower(Str::random(12));
        } while (User::query()->where('card_token', $token)->exists());

        // Quiet save: no activity-log noise / observers for a technical column.
        User::withoutEvents(fn () => User::query()->whereKey($user->id)->update(['card_token' => $token]));
        $user->card_token = $token;

        return $token;
    }

    /** Public link of the card, on the agent's own company site. */
    public function cardUrl(User $user): string
    {
        return BrandUrl::forUser($user).'/card/'.$this->tokenFor($user);
    }

    /** What the QR code encodes: scanning opens the phone's "Add contact" screen directly. */
    public function scanUrl(User $user): string
    {
        return $this->cardUrl($user).'/save';
    }

    /** Public company links page of a brand (also the "homepage" in saved contacts). */
    public function linksUrl(string $brandKey): string
    {
        // A brand can host its company page on its own website (e.g. https://oiaproperties.com/links).
        $external = trim((string) config('brands.brands.'.$brandKey.'.company_links_url', ''));

        return $external !== '' ? $external : BrandUrl::base($brandKey).'/links';
    }

    /**
     * Public data for the company links page, for a brand website that shows
     * the page on its own domain (/links.json). WhatsApp first, website last.
     */
    public function companyLinksFeed(string $brandKey, QrCardSetting $settings): array
    {
        $b = $this->brandInfo($brandKey);
        $rank = fn (array $l) => $l['platform'] === 'whatsapp' ? 0 : ($l['platform'] === 'website' ? 2 : 1);
        $links = collect($settings->visibleLinks())->values()
            ->sortBy(fn ($l, $i) => $rank($l) * 1000 + $i)->values()
            ->map(fn ($l) => [
                'platform' => $l['platform'],
                'label' => $l['label'],
                'url' => $l['url'],
                'handle' => self::handle($l['url']),
            ])->all();

        return [
            'company' => $b['company'],
            'logo' => $b['logo'] ? asset(ltrim($b['logo'], '/')) : null,
            'colors' => $b['colors'],
            'email' => filled($settings->company_email) ? trim($settings->company_email) : null,
            'links' => $links,
        ];
    }

    /** Brand identity for the public pages: name, logo on dark, colours. */
    public function brandInfo(string $brandKey): array
    {
        $brand = config('brands.brands.'.$brandKey, config('brands.brands.oia'));

        return [
            'key' => $brandKey,
            'company' => $brand['company_name'] ?? 'Oia Properties',
            'logo' => $brand['logos']['on_dark'] ?? ($brand['logos']['primary'] ?? null),
            'colors' => [
                'primary' => $brand['colors']['primary'] ?? '#733E87',
                'secondary' => $brand['colors']['secondary'] ?? '#0B0736',
                'accent' => $brand['colors']['accent'] ?? '#d4af37',
            ],
        ];
    }

    public function brandKeyOf(User $user): string
    {
        return BrandIsolation::brandKeyOfUser($user);
    }

    /** Active agent behind a card code, or null (unknown code / inactive user). */
    public function findActiveByToken(string $token): ?User
    {
        if (! preg_match('/^[a-z0-9]{8,32}$/', $token)) {
            return null;
        }

        return User::query()
            ->where('card_token', $token)
            ->where('status', 'active')
            ->with(['employeeProfile.designation', 'employeeProfile.companyBranch'])
            ->first();
    }

    /** What the public page may show about the agent (before settings are applied). */
    public function profile(User $user): array
    {
        $user->loadMissing(['employeeProfile.designation', 'employeeProfile.companyBranch']);
        $ep = $user->employeeProfile;

        $name = Str::title(trim(preg_replace('/\s+/', ' ', (string) $user->name)));
        $parts = array_values(array_filter(explode(' ', $name)));
        $initials = Str::upper(Str::substr($parts[0] ?? '', 0, 1).(count($parts) > 1 ? Str::substr(end($parts), 0, 1) : ''));

        $mobile = trim((string) ($user->company_mobile ?: $user->phone));
        $digits = preg_replace('/\D+/', '', $mobile);
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '05') && strlen($digits) === 10) {
            $digits = '971'.substr($digits, 1); // local UAE mobile → international
        }

        $brandKey = $this->brandKeyOf($user);
        $brand = $this->brandInfo($brandKey);

        return [
            'name' => $name,
            'initials' => $initials ?: 'A',
            'title' => $this->jobTitle($user),
            'branch' => optional(optional($ep)->companyBranch)->name,
            'mobile' => $digits ? $this->formatPhone($digits) : null,
            'mobile_digits' => $digits ?: null,
            'email' => $user->email,
            'avatar' => $user->avatar ? asset('storage/'.ltrim($user->avatar, '/')) : null,
            'company' => $brand['company'],
            'logo' => $brand['logo'],
            'colors' => $brand['colors'],
            'links_url' => $this->linksUrl($brandKey),
        ];
    }

    /** Role → job title used when the employee profile has no designation (first match wins). */
    private const ROLE_TITLES = [
        'branch_admin' => 'Branch Manager',
        'manager' => 'Sales Manager',
        'team_lead' => 'Sales Team Leader',
        'accountant' => 'Accountant',
        'hr' => 'HR Specialist',
        'IT' => 'IT Specialist',
        'sales' => 'Property Consultant',
        'listing with project access' => 'Listing Specialist',
        'project adder' => 'Listing Specialist',
        'super_admin' => 'Administrator',
        'admin' => 'Administrator',
    ];

    /** Job shown under the agent's name: HR designation, else a title from their role. */
    public function jobTitle(User $user): ?string
    {
        $designation = trim((string) optional(optional($user->employeeProfile)->designation)->name);
        if ($designation !== '') {
            return $designation;
        }

        $roles = method_exists($user, 'getRoleNames') ? $user->getRoleNames()->all() : [];
        foreach (self::ROLE_TITLES as $role => $title) {
            if (in_array($role, $roles, true)) {
                return $title;
            }
        }

        return null;
    }

    /** [icon tile background, brand tint] per platform for the public pages. */
    public static function tiles(string $primary): array
    {
        return [
            'whatsapp' => ['#25D366', '#25D366'], 'instagram' => ['#ffffff', '#d6249f'], 'facebook' => ['#1877F2', '#1877F2'],
            'tiktok' => ['#000000', '#111111'], 'youtube' => ['#ffffff', '#FF0000'], 'linkedin' => ['#0A66C2', '#0A66C2'],
            'x' => ['#000000', '#111111'], 'snapchat' => ['#FFFC00', '#e6c700'], 'telegram' => ['#229ED9', '#229ED9'],
            'website' => [$primary, $primary],
        ];
    }

    /** Short line under a link: @page, a phone number for WhatsApp, or the site name. */
    public static function handle(string $url): string
    {
        if (preg_match('#wa\.me/(\d+)#', $url, $m)) {
            $d = $m[1];

            return (str_starts_with($d, '971') && strlen($d) === 12)
                ? '+971 '.substr($d, 3, 2).' '.substr($d, 5, 3).' '.substr($d, 8)
                : '+'.$d;
        }
        $host = preg_replace('/^www\./', '', (string) parse_url($url, PHP_URL_HOST));
        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
        if ($path === '') {
            return $host;
        }
        $last = basename($path);

        return str_starts_with($last, '@') ? $last : '@'.$last;
    }

    /** +971 50 123 4567 for UAE numbers, +<digits> otherwise. */
    public function formatPhone(string $digits): string
    {
        if (str_starts_with($digits, '971') && strlen($digits) === 12) {
            return '+971 '.substr($digits, 3, 2).' '.substr($digits, 5, 3).' '.substr($digits, 8);
        }

        return '+'.$digits;
    }

    /** vCard 3.0 text for "Save contact". */
    /** Agent photo for the saved contact (base64, folded per RFC 2426), if a small JPEG/PNG exists locally. */
    private function vcardPhoto(User $user): ?string
    {
        $rel = ltrim((string) $user->avatar, '/');
        if ($rel === '' || str_contains($rel, '..')) {
            return null;
        }
        foreach ([storage_path('app/public/'.$rel), public_path('storage/'.$rel)] as $path) {
            if (! is_file($path) || filesize($path) > 8 * 1024 * 1024) {
                continue;
            }
            $jpeg = $this->smallJpeg((string) file_get_contents($path));
            if ($jpeg === null) {
                return null;
            }
            $line = 'PHOTO;ENCODING=b;TYPE=JPEG:'.base64_encode($jpeg);

            return rtrim(chunk_split($line, 74, "\r\n "));
        }

        return null;
    }

    /** Re-encode a photo as a ~300px JPEG so the contact file stays small. */
    private function smallJpeg(string $bytes): ?string
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }
        $src = @imagecreatefromstring($bytes);
        if (! $src) {
            return null;
        }
        $w = imagesx($src);
        $h = imagesy($src);
        $side = min($w, $h);
        $size = min(300, $side);
        $dst = imagecreatetruecolor($size, $size);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        // Centre square crop, like the round photo on the card.
        imagecopyresampled($dst, $src, 0, 0, (int) (($w - $side) / 2), (int) (($h - $side) / 2), $size, $size, $side, $side);
        ob_start();
        imagejpeg($dst, null, 80);
        $out = ob_get_clean();
        imagedestroy($src);
        imagedestroy($dst);

        return $out ?: null;
    }

    /**
     * Android intent that opens the native "Create contact" screen pre-filled
     * (ContactsContract.Intents.Insert extras). The website goes in the notes,
     * as the insert screen has no website extra. No browser fallback: a failed
     * intent must not turn into a file download.
     */
    public function androidContactIntent(array $p): string
    {
        $extra = fn (string $key, ?string $value) => filled($value) ? 'S.'.$key.'='.rawurlencode($value).';' : '';

        return 'intent:#Intent;'
            .'action=android.intent.action.INSERT;'
            .'type=vnd.android.cursor.dir/contact;'
            .$extra('name', $p['name'] ?? null)
            .$extra('phone', ! empty($p['mobile_digits']) ? '+'.$p['mobile_digits'] : null)
            .(! empty($p['mobile_digits']) ? 'i.phone_type=2;' : '')
            .$extra('email', $p['email'] ?? null)
            .$extra('company', $p['company'] ?? null)
            .$extra('job_title', $p['title'] ?? null)
            .$extra('notes', $p['links_url'] ?? null)
            .'end';
    }

    /**
     * The contact itself, encoded straight into the QR: every Android and iPhone
     * camera then offers "Add contact" with no web page or download. No photo
     * (it would make the QR too dense); the website is the company links page.
     */
    public function qrVcard(User $user): string
    {
        return $this->vcardText($user, false);
    }

    /** The downloadable contact file (with photo). */
    public function vcard(User $user): string
    {
        return $this->vcardText($user, true);
    }

    private function vcardText(User $user, bool $withPhoto): string
    {
        $p = $this->profile($user);
        $esc = fn ($v) => str_replace(["\\", ";", ",", "\r", "\n"], ["\\\\", "\\;", "\\,", '', ' '], (string) $v);
        $parts = explode(' ', $p['name']);
        $last = count($parts) > 1 ? array_pop($parts) : '';
        $first = implode(' ', $parts);

        $lines = [
            'BEGIN:VCARD',
            'VERSION:3.0',
            'N:'.$esc($last).';'.$esc($first).';;;',
            'FN:'.$esc($p['name']),
            'ORG:'.$esc($p['company']),
        ];
        if ($p['title']) {
            $lines[] = 'TITLE:'.$esc($p['title']);
        }
        if ($p['mobile_digits']) {
            $lines[] = 'TEL;TYPE=CELL:+'.$p['mobile_digits'];
        }
        if ($p['email']) {
            $lines[] = 'EMAIL:'.$esc($p['email']);
        }
        // Homepage = the company links page (like a Linktree link on a business card).
        $lines[] = 'URL:'.$esc($p['links_url']);
        if ($withPhoto && ($photo = $this->vcardPhoto($user))) {
            $lines[] = $photo;
        }
        $lines[] = 'END:VCARD';

        return implode("\r\n", $lines)."\r\n";
    }

    /**
     * Clean the admin's links: known platform, trimmed label, http(s) URL only
     * (javascript:, data: and friends are dropped), WhatsApp numbers → wa.me.
     */
    public function sanitizeLinks(array $links): array
    {
        $out = [];
        foreach (array_slice($links, 0, QrCardSetting::MAX_LINKS) as $link) {
            $platform = Str::lower((string) ($link['platform'] ?? ''));
            if (! in_array($platform, QrCardSetting::PLATFORMS, true)) {
                continue;
            }
            $url = $this->normalizeUrl($platform, (string) ($link['url'] ?? ''));
            if ($url === null) {
                continue;
            }
            $label = Str::limit(trim(strip_tags((string) ($link['label'] ?? ''))), 60, '');

            $out[] = [
                'id' => preg_match('/^[A-Za-z0-9_-]{1,40}$/', (string) ($link['id'] ?? '')) ? $link['id'] : Str::lower(Str::random(10)),
                'platform' => $platform,
                'label' => $label !== '' ? $label : (self::PLATFORM_NAMES[$platform] ?? Str::headline($platform)),
                'url' => $url,
                'enabled' => (bool) ($link['enabled'] ?? true),
            ];
        }

        return $out;
    }

    public function normalizeUrl(string $platform, string $url): ?string
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }

        // WhatsApp: a bare phone number becomes a wa.me link.
        if ($platform === 'whatsapp' && preg_match('/^\+?[\d\s()-]{7,20}$/', $url)) {
            $digits = preg_replace('/\D+/', '', $url);
            $digits = str_starts_with($digits, '00') ? substr($digits, 2) : $digits;

            return 'https://wa.me/'.$digits;
        }

        if (! preg_match('#^[a-z][a-z0-9+.-]*://#i', $url)) {
            $url = 'https://'.ltrim($url, '/');
        }

        $scheme = Str::lower((string) parse_url($url, PHP_URL_SCHEME));
        $host = parse_url($url, PHP_URL_HOST);
        if (! in_array($scheme, ['http', 'https'], true) || ! $host || strlen($url) > 500) {
            return null;
        }

        return $url;
    }
}
