@php
    $c = $p['colors'];
    // Icon tile background + brand tint per platform.
    $tiles = \App\Services\QrCardService::tiles($c['primary']);
    $handle = fn (string $url) => \App\Services\QrCardService::handle($url);
    $showActs = ($s->show_mobile && $p['mobile_digits']) || ($s->show_whatsapp && $p['mobile_digits']) || ($s->show_email && $p['email']);
    $showInfo = ($s->show_mobile && $p['mobile']) || ($s->show_email && $p['email']) || ($s->show_branch && $p['branch']);
    $subtitle = trim(($p['title'] ?? '') !== '' ? $p['title'] : '');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="{{ $c['secondary'] }}">
<title>{{ $p['name'] }} · {{ $p['company'] }}</title>
<meta property="og:title" content="{{ $p['name'] }} · {{ $p['company'] }}">
@if($subtitle)<meta property="og:description" content="{{ $subtitle }}">@endif
@if($p['avatar'])<meta property="og:image" content="{{ $p['avatar'] }}">@endif
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Lato:wght@400;700;900&display=swap" rel="stylesheet">
<style>
:root{--navy:{{ $c['secondary'] }};--pur:{{ $c['primary'] }};--gold:{{ $c['accent'] }}}
*{box-sizing:border-box;min-width:0}
html,body{margin:0;background:var(--navy);color:#fff;font:16px/1.5 Lato,system-ui,-apple-system,sans-serif;-webkit-font-smoothing:antialiased}
.wrap{max-width:480px;margin:0 auto;min-height:100vh;min-height:100svh;padding-bottom:env(safe-area-inset-bottom);background:radial-gradient(90% 40% at 50% 0%,color-mix(in srgb,var(--pur) 55%,transparent) 0,transparent 75%),var(--navy)}
.hero{padding:calc(40px + env(safe-area-inset-top)) 20px 22px;text-align:center}
.ph{width:136px;height:136px;margin:0 auto;border-radius:50%;padding:5px;border:2px solid var(--gold)}
.ph img,.ph span{width:100%;height:100%;border-radius:50%;display:grid;place-items:center;object-fit:cover;background:linear-gradient(140deg,#cbb6d6,var(--pur));font:900 46px Lato,sans-serif;color:#fff}
h1{font:900 26px/1.15 Lato,sans-serif;margin:16px 0 2px;letter-spacing:-.01em}
.tt{margin:0;opacity:.85}
.co{display:inline-flex;align-items:center;gap:8px;margin-top:12px;font-size:14px;opacity:.85}
.co img{height:20px;width:auto}
.acts{display:flex;justify-content:center;gap:16px;margin:22px 0 4px}
.ic{width:56px;height:56px;border-radius:50%;display:grid;place-items:center;background:#ffffff18;border:1px solid #ffffff30;color:#fff;text-decoration:none;transition:transform .15s}
.ic:active{transform:scale(.92)}
.ic svg{width:24px;height:24px}
.ic.wa{background:#25D366;border-color:#25D366}
.save{display:flex;align-items:center;justify-content:center;gap:8px;margin:18px 0 0;height:52px;border-radius:14px;background:var(--gold);color:#1b1206;font-weight:900;font-size:16px;text-decoration:none}
.info{margin:6px 18px 0;border-radius:18px;background:#ffffff10;border:1px solid #ffffff1c}
.info a,.info div{padding:13px 16px;display:block;color:#fff;text-decoration:none;overflow-wrap:anywhere}
.info>*+*{border-top:1px solid #ffffff14}
.info small{display:block;opacity:.65;font-size:13px}
.h3{margin:26px 20px 14px;font-weight:900;font-size:15px;opacity:.9;text-align:center}
.icons{display:flex;flex-wrap:wrap;justify-content:center;gap:14px;padding:0 18px}
.icons a{width:58px;height:58px;border-radius:18px;display:grid;place-items:center;box-shadow:0 8px 18px -8px #000a;transition:transform .15s}
.icons a:active{transform:scale(.92)}
.icons svg{width:30px;height:30px}
.cards{display:grid;gap:12px;padding:0 18px}
.pill{position:relative;display:grid;grid-template-columns:52px minmax(0,1fr) 32px;gap:12px;align-items:center;min-height:68px;padding:8px 10px 8px 8px;border-radius:20px;background:#fff;color:#1a1430;text-decoration:none;overflow:hidden;box-shadow:0 10px 24px -14px #000c;transition:transform .15s}
.pill::before{content:"";position:absolute;inset:0 auto 0 0;width:84px;background:linear-gradient(90deg,var(--c),transparent);opacity:.16}
.pill:active{transform:scale(.98)}
.pill i{position:relative;width:52px;height:52px;border-radius:16px;display:grid;place-items:center}
.pill i svg{width:28px;height:28px}
.pill b{display:block;font-size:15px;line-height:1.2;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.pill small{display:block;font-size:13px;color:#6b6380;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.go{width:32px;height:32px;border-radius:50%;display:grid;place-items:center;background:#f2eef6;color:var(--pur)}
.foot{padding:30px 20px 34px;text-align:center;font-size:13px;opacity:.6}
.topbar{position:sticky;top:0;z-index:5;display:flex;align-items:center;gap:10px;padding:calc(10px + env(safe-area-inset-top)) 16px 10px;background:color-mix(in srgb,var(--navy) 82%,transparent);-webkit-backdrop-filter:blur(10px);backdrop-filter:blur(10px);border-bottom:1px solid #ffffff1a;color:#fff;text-decoration:none}
.topbar img{height:24px;width:auto;max-width:120px;object-fit:contain}
.topbar b{flex:1;font-size:15px;letter-spacing:.01em}
.topbar em,.cobtn em{width:30px;height:30px;border-radius:50%;display:grid;place-items:center;background:var(--gold);color:#1b1206;font-style:normal;flex:none}
.cobtn{display:flex;align-items:center;gap:12px;margin:14px 18px 0;padding:10px 12px 10px 10px;border-radius:18px;background:linear-gradient(135deg,var(--pur),color-mix(in srgb,var(--pur) 60%,#000));border:1px solid color-mix(in srgb,var(--gold) 45%,transparent);color:#fff;text-decoration:none;box-shadow:0 12px 26px -16px #000d;transition:transform .15s}
.cobtn:active{transform:scale(.98)}
.cobtn img{width:46px;height:46px;border-radius:50%;object-fit:contain;padding:9px;background:#ffffff1f;flex:none}
.cobtn b{flex:1;font-size:16px}
.has-top .hero{padding-top:28px}
@media(prefers-reduced-motion:reduce){.ic,.icons a,.pill{transition:none}}
</style>
</head>
<body>
@php $arrow = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M7 17L17 7M9 7h8v8"/></svg>'; @endphp
<main class="wrap {{ $s->show_company_link ? 'has-top' : '' }}">
  @if($s->show_company_link)
    <a class="topbar" href="{{ $p['links_url'] }}">
      @if($p['logo'])<img src="{{ asset(ltrim($p['logo'], '/')) }}" alt="">@endif
      <b>{{ $p['company'] }}</b>
      <em>{!! $arrow !!}</em>
    </a>
  @endif
  <section class="hero">
    <div class="ph">
      @if($p['avatar'])
        <img src="{{ $p['avatar'] }}" alt="{{ $p['name'] }}" onerror="this.outerHTML='<span>{{ e($p['initials']) }}</span>'">
      @else
        <span>{{ $p['initials'] }}</span>
      @endif
    </div>
    <h1>{{ $p['name'] }}</h1>
    @if($subtitle)<p class="tt">{{ $subtitle }}</p>@endif
    <div class="co">
      @if($p['logo'])<img src="{{ asset(ltrim($p['logo'], '/')) }}" alt="">@endif
      <span>{{ $p['company'] }}@if($s->show_branch && $p['branch']) · {{ $p['branch'] }}@endif</span>
    </div>

    @if($showActs)
    <div class="acts">
      @if($s->show_mobile && $p['mobile_digits'])
        <a class="ic" href="tel:+{{ $p['mobile_digits'] }}" aria-label="Call {{ $p['name'] }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2"/></svg></a>
      @endif
      @if($s->show_whatsapp && $p['mobile_digits'])
        <a class="ic wa" href="https://wa.me/{{ $p['mobile_digits'] }}" target="_blank" rel="noopener" aria-label="WhatsApp {{ $p['name'] }}">@include('qr-card._icon', ['platform' => 'whatsapp'])</a>
      @endif
      @if($s->show_email && $p['email'])
        <a class="ic" href="mailto:{{ $p['email'] }}" aria-label="Email {{ $p['name'] }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg></a>
      @endif
    </div>
    @endif

    @if($s->show_save_contact)
      <a class="save" href="{{ route('qr-card.vcard', $token) }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><circle cx="10" cy="8" r="4"/><path d="M2 21a8 8 0 0116 0M19 8v6M16 11h6"/></svg>Save contact</a>
    @endif
  </section>

  @if($showInfo)
  <section class="info">
    @if($s->show_mobile && $p['mobile'])<a href="tel:+{{ $p['mobile_digits'] }}"><small>Mobile</small>{{ $p['mobile'] }}</a>@endif
    @if($s->show_email && $p['email'])<a href="mailto:{{ $p['email'] }}"><small>Email</small>{{ $p['email'] }}</a>@endif
    @if($s->show_branch && $p['branch'])<div><small>Branch</small>{{ $p['branch'] }}</div>@endif
  </section>
  @endif

  @if($s->show_company_link)
    <a class="cobtn" href="{{ $p['links_url'] }}">
      @if($p['logo'])<img src="{{ asset(ltrim($p['logo'], '/')) }}" alt="">@endif
      <b>{{ $p['company'] }}</b>
      <em>{!! $arrow !!}</em>
    </a>
  @endif

  @if(($s->show_social_links ?? true) && count($links))
    <p class="h3">Follow {{ $p['company'] }}</p>
    @if($s->link_style === 'cards')
      <nav class="cards" aria-label="{{ $p['company'] }} links">
        @foreach($links as $l)
          @php [$bg, $tint] = $tiles[$l['platform']] ?? $tiles['website']; @endphp
          <a class="pill" href="{{ $l['url'] }}" target="_blank" rel="noopener" style="--c:{{ $tint }}">
            <i style="background:{{ $bg }};@if($bg === '#ffffff') box-shadow:0 0 0 1px #eee inset; @endif">@include('qr-card._icon', ['platform' => $l['platform']])</i>
            <span><b>{{ $l['label'] }}</b><small>{{ $handle($l['url']) }}</small></span>
            <span class="go" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M7 17L17 7M9 7h8v8"/></svg></span>
          </a>
        @endforeach
      </nav>
    @else
      <nav class="icons" aria-label="{{ $p['company'] }} links">
        @foreach($links as $l)
          @php [$bg] = $tiles[$l['platform']] ?? $tiles['website']; @endphp
          <a href="{{ $l['url'] }}" target="_blank" rel="noopener" aria-label="{{ $l['label'] }}" title="{{ $l['label'] }}" style="background:{{ $bg }}">@include('qr-card._icon', ['platform' => $l['platform']])</a>
        @endforeach
      </nav>
    @endif
  @endif

  <p class="foot">© {{ date('Y') }} {{ $p['company'] }}</p>
</main>
</body>
</html>
