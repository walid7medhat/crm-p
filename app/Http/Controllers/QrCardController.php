<?php

namespace App\Http\Controllers;

use App\Models\QrCardSetting;
use App\Services\QrCardService;
use App\Support\Brand\BrandContext;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Agent QR business card.
 *  - me / settings / updateSettings: CRM API (JWT).
 *  - show / vcard: public web pages behind /card/{token} (no login).
 */
class QrCardController extends Controller
{
    public function __construct(private QrCardService $cards) {}

    /** The signed-in user's own card: link for the QR + profile shown on it. */
    public function me(Request $request)
    {
        $user = $request->user();

        if (! $this->enabledFor($user)) {
            return response()->json(['enabled' => false, 'message' => 'The QR card is not active yet.'], 403);
        }

        return response()->json([
            'enabled' => true,
            'url' => $this->cards->cardUrl($user),
            'qr_url' => $this->cards->scanUrl($user),
            'qr_text' => $this->cards->qrVcard($user),
            'profile' => $this->cards->profile($user),
        ]);
    }

    /** Is the QR card switched on for this user's company? Drives the sidebar/profile entries. */
    public function status(Request $request)
    {
        return response()->json(['enabled' => $this->enabledFor($request->user())]);
    }

    private function enabledFor($user): bool
    {
        return (bool) QrCardSetting::forBrand($this->cards->brandKeyOf($user))->is_enabled;
    }

    /** Admin: the current company's settings + the admin's own profile for the live preview. */
    public function settings(Request $request, BrandContext $brand)
    {
        return response()->json([
            'settings' => QrCardSetting::forBrand($brand->key())->toFrontendArray(),
            'platforms' => QrCardSetting::PLATFORMS,
            'preview_profile' => $this->cards->profile($request->user()),
            'preview_url' => $this->cards->cardUrl($request->user()),
            'preview_qr_url' => $this->cards->scanUrl($request->user()),
            'preview_qr_text' => $this->cards->qrVcard($request->user()),
            'company' => $brand->companyName(),
        ]);
    }

    public function updateSettings(Request $request, BrandContext $brand)
    {
        $data = $request->validate([
            'is_enabled' => ['required', 'boolean'],
            'link_style' => ['required', Rule::in([QrCardSetting::STYLE_ICONS, QrCardSetting::STYLE_CARDS])],
            'show_mobile' => ['required', 'boolean'],
            'show_whatsapp' => ['required', 'boolean'],
            'show_email' => ['required', 'boolean'],
            'show_branch' => ['required', 'boolean'],
            'show_save_contact' => ['required', 'boolean'],
            'show_social_links' => ['required', 'boolean'],
            'show_company_link' => ['required', 'boolean'],
            'company_email' => ['nullable', 'email:rfc', 'max:190'],
            'links' => ['present', 'array', 'max:'.QrCardSetting::MAX_LINKS],
            'links.*.platform' => ['required', Rule::in(QrCardSetting::PLATFORMS)],
            'links.*.label' => ['nullable', 'string', 'max:60'],
            'links.*.url' => ['required', 'string', 'max:500'],
            'links.*.enabled' => ['boolean'],
        ]);

        $links = $this->cards->sanitizeLinks($data['links']);
        $dropped = count($data['links']) - count($links);

        $setting = QrCardSetting::query()->updateOrCreate(
            ['brand_key' => $brand->key()],
            [
                'is_enabled' => $data['is_enabled'],
                'link_style' => $data['link_style'],
                'show_mobile' => $data['show_mobile'],
                'show_whatsapp' => $data['show_whatsapp'],
                'show_email' => $data['show_email'],
                'show_branch' => $data['show_branch'],
                'show_save_contact' => $data['show_save_contact'],
                'show_social_links' => $data['show_social_links'],
                'show_company_link' => $data['show_company_link'],
                'company_email' => filled($data['company_email'] ?? null) ? trim($data['company_email']) : null,
                'links' => $links,
                'updated_by' => $request->user()->id,
            ]
        );

        return response()->json([
            'settings' => $setting->toFrontendArray(),
            'dropped' => $dropped,
        ]);
    }

    /** Public card page. */
    public function show(string $token)
    {
        $user = $this->cards->findActiveByToken($token);
        if (! $user) {
            return response()->view('qr-card.missing', [], 404);
        }

        $settings = QrCardSetting::forBrand($this->cards->brandKeyOf($user));
        if (! $settings->is_enabled) {
            return response()->view('qr-card.missing', [], 404);
        }

        return response()
            ->view('qr-card.show', [
                'p' => $this->cards->profile($user),
                's' => $settings,
                'links' => $settings->visibleLinks(),
                'token' => $user->card_token,
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store');
    }

    /** Public company links page of the site's brand (/links). */
    public function links(BrandContext $brand)
    {
        $settings = QrCardSetting::forBrand($brand->key());
        if (! $settings->is_enabled) {
            return response()->view('qr-card.missing', [], 404);
        }

        return response()
            ->view('qr-card.links', [
                'b' => $this->cards->brandInfo($brand->key()),
                's' => $settings,
                'links' => $settings->visibleLinks(),
            ])
            ->header('Cache-Control', 'no-store');
    }

    /** Public JSON of the company links page, read server-to-server by the brand website. */
    public function linksJson(BrandContext $brand)
    {
        $settings = QrCardSetting::forBrand($brand->key());
        if (! $settings->is_enabled) {
            return response()->json(['enabled' => false], 404);
        }

        return response()
            ->json(['enabled' => true] + $this->cards->companyLinksFeed($brand->key(), $settings))
            ->header('Cache-Control', 'public, max-age=300');
    }

    /** "Save contact" — vCard download. */
    public function vcard(string $token)
    {
        $user = $this->cards->findActiveByToken($token);
        $settings = $user ? QrCardSetting::forBrand($this->cards->brandKeyOf($user)) : null;
        if (! $settings || ! $settings->is_enabled || ! $settings->show_save_contact) {
            abort(404);
        }

        return $this->vcardResponse($user);
    }

    /**
     * What the QR encodes: opens the phone's "Add contact" screen straight away
     * (always, whatever the Save contact button setting). Inactive agent or
     * QR card switched off → the "no longer available" page.
     */
    public function scan(Request $request, string $token)
    {
        $user = $this->cards->findActiveByToken($token);
        $settings = $user ? QrCardSetting::forBrand($this->cards->brandKeyOf($user)) : null;
        if (! $settings || ! $settings->is_enabled) {
            return response()->view('qr-card.missing', [], 404);
        }

        // Android browsers only download a .vcf, they don't open Contacts, so
        // Android gets a page whose button opens the native "Create contact" screen.
        if (str_contains(strtolower((string) $request->userAgent()), 'android')) {
            $p = $this->cards->profile($user);
            $pageUrl = $this->cards->cardUrl($user);
            $vcfUrl = $pageUrl.'/save.vcf';

            return response()
                ->view('qr-card.save', [
                    'p' => $p,
                    'intent' => $this->cards->androidContactIntent($p),
                    'vcfUrl' => $vcfUrl,
                    'pageUrl' => $pageUrl,
                ])
                ->header('X-Robots-Tag', 'noindex, nofollow')
                ->header('Cache-Control', 'no-store');
        }

        return $this->vcardResponse($user);
    }

    /** The contact file behind the QR (Android fallback), whatever the Save contact button setting. */
    public function download(string $token)
    {
        $user = $this->cards->findActiveByToken($token);
        $settings = $user ? QrCardSetting::forBrand($this->cards->brandKeyOf($user)) : null;
        if (! $settings || ! $settings->is_enabled) {
            return response()->view('qr-card.missing', [], 404);
        }

        return $this->vcardResponse($user);
    }

    private function vcardResponse($user)
    {
        $file = trim(preg_replace('/[^A-Za-z0-9]+/', '-', $user->name ?: 'contact'), '-') ?: 'contact';

        return response($this->cards->vcard($user), 200, [
            'Content-Type' => 'text/vcard; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$file.'.vcf"',
            'X-Robots-Tag' => 'noindex, nofollow',
            'Cache-Control' => 'no-store',
        ]);
    }
}
