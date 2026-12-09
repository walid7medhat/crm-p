@php
    $c = $p['colors'];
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
.hero{padding:calc(30px + env(safe-area-inset-top)) 20px 4px;text-align:center}
.ph{width:96px;height:96px;margin:0 auto;border-radius:50%;padding:3px;border:2px solid var(--gold)}
.ph img,.ph span{width:100%;height:100%;border-radius:50%;display:grid;place-items:center;object-fit:cover;background:linear-gradient(140deg,#cbb6d6,var(--pur));font:900 32px Lato,sans-serif;color:#fff}
h1{font:900 20px/1.2 Lato,sans-serif;margin:12px 0 2px}
.tt{margin:0;font-size:13px;opacity:.8}
.co{display:inline-flex;align-items:center;gap:6px;margin-top:6px;font-size:12px;opacity:.7}
.acts{display:flex;flex-wrap:wrap;justify-content:center;gap:12px;margin:16px 0 0}
.ic{width:42px;height:42px;border-radius:50%;display:grid;place-items:center;padding:0;background:#ffffff18;border:1px solid #ffffff33;color:#fff;text-decoration:none;cursor:pointer;transition:transform .15s}
.ic:active{transform:scale(.92)}
.ic svg{width:18px;height:18px}
.ic.wa{background:#25D366;border-color:#25D366}
.ic.sv{color:var(--gold);border-color:color-mix(in srgb,var(--gold) 60%,transparent)}
.info{margin:18px 18px 0;border-radius:14px;background:#ffffff0f;border:1px solid #ffffff1a;font-size:13px}
.info a,.info div{padding:9px 14px;display:block;color:#fff;text-decoration:none;overflow-wrap:anywhere}
.info>*+*{border-top:1px solid #ffffff14}
.info small{display:block;opacity:.6;font-size:11px}
.h3{margin:20px 20px 10px;font-weight:700;font-size:13px;opacity:.85;text-align:center}
.icons{display:flex;flex-wrap:wrap;justify-content:center;gap:10px;padding:0 18px}
.gl{display:grid;place-items:center;border-radius:50%;background:#ffffff14;border:1.5px solid color-mix(in srgb,var(--gold) 60%,transparent);color:#fff}
.gl svg [fill]:not([fill="none"]),.gl svg[fill]:not([fill="none"]){fill:#fff}
.gl svg [stroke],.gl svg[stroke]{stroke:#fff}
.gl svg rect[fill="#FF0000"][x]{fill:none;stroke:#fff;stroke-width:2}
.icons a{width:40px;height:40px;transition:transform .15s}
.icons a:active{transform:scale(.92)}
.icons svg{width:18px;height:18px}
.cards{display:grid;gap:8px;padding:0 18px}
.pill{display:grid;grid-template-columns:36px minmax(0,1fr) 16px;gap:10px;align-items:center;padding:7px 12px 7px 7px;border-radius:14px;background:#ffffff0f;border:1px solid #ffffff1f;color:#fff;text-decoration:none;transition:transform .15s}
.pill:active{transform:scale(.98)}
.pill i{width:36px;height:36px}
.pill i svg{width:16px;height:16px}
.pill b{display:block;font-size:13px;line-height:1.25;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.pill small{display:block;font-size:11px;color:#ffffffa0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.go{color:var(--gold);display:grid;place-items:center}
.foot{padding:26px 20px 22px;text-align:center;font-size:11px;opacity:.55}
.topbar{position:sticky;top:0;z-index:5;display:flex;align-items:center;gap:8px;padding:calc(8px + env(safe-area-inset-top)) 14px 8px;background:color-mix(in srgb,var(--navy) 82%,transparent);-webkit-backdrop-filter:blur(10px);backdrop-filter:blur(10px);border-bottom:1px solid #ffffff1a;color:#fff;text-decoration:none}
.topbar img{height:18px;width:auto;max-width:100px;object-fit:contain}
.topbar b{flex:1;font-size:13px}
.topbar em,.cobtn em{width:24px;height:24px;border-radius:50%;display:grid;place-items:center;background:var(--gold);color:#1b1206;font-style:normal;flex:none}
.topbar em svg,.cobtn em svg{width:12px;height:12px}
.cobtn{display:flex;align-items:center;gap:10px;margin:12px 18px 0;padding:8px 10px 8px 8px;border-radius:14px;background:var(--pur);border:1px solid color-mix(in srgb,var(--gold) 40%,transparent);color:#fff;text-decoration:none;transition:transform .15s}
.cobtn:active{transform:scale(.98)}
.cobtn img{width:32px;height:32px;border-radius:50%;object-fit:contain;padding:6px;background:#ffffff26;flex:none}
.cobtn b{flex:1;font-size:14px}
.toast{position:fixed;left:50%;bottom:calc(24px + env(safe-area-inset-bottom));transform:translateX(-50%);padding:8px 14px;border-radius:999px;background:#fff;color:#1a1430;font-size:13px;font-weight:700;box-shadow:0 8px 20px -8px #000c;opacity:0;pointer-events:none;transition:opacity .2s}
.toast.on{opacity:1}
.has-top .hero{padding-top:24px}
@media(prefers-reduced-motion:reduce){.ic,.icons a,.pill,.toast{transition:none}}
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
    @if($s->show_branch && $p['branch'])
    <div class="co"><span>{{ $p['branch'] }}</span></div>
    @endif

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
      @if($s->show_save_contact)
        <a class="ic sv" href="{{ route('qr-card.vcard', $token) }}" aria-label="Save contact" title="Save contact"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="10" cy="8" r="4"/><path d="M2 21a8 8 0 0116 0M19 8v6M16 11h6"/></svg></a>
      @endif
      <button type="button" class="ic" id="share" aria-label="Share" title="Share"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 10.5l6.8-4M8.6 13.5l6.8 4"/></svg></button>
    </div>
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
          <a class="pill" href="{{ $l['url'] }}" target="_blank" rel="noopener">
            <i class="gl">@include('qr-card._icon', ['platform' => $l['platform']])</i>
            <span><b>{{ $l['label'] }}</b><small>{{ $handle($l['url']) }}</small></span>
            <span class="go" aria-hidden="true"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M7 17L17 7M9 7h8v8"/></svg></span>
          </a>
        @endforeach
      </nav>
    @else
      <nav class="icons" aria-label="{{ $p['company'] }} links">
        @foreach($links as $l)
          <a class="gl" href="{{ $l['url'] }}" target="_blank" rel="noopener" aria-label="{{ $l['label'] }}" title="{{ $l['label'] }}">@include('qr-card._icon', ['platform' => $l['platform']])</a>
        @endforeach
      </nav>
    @endif
  @endif

  <p class="foot">© {{ date('Y') }} {{ $p['company'] }}</p>
</main>
<div class="toast" id="toast" role="status" aria-live="polite">Link copied</div>
<script>
(function () {
  var btn = document.getElementById('share'), toast = document.getElementById('toast');
  var data = { title: @json($p['name']), text: @json($p['name'] . ($subtitle ? ' · ' . $subtitle : '')), url: location.href.split('#')[0] };
  function done() { toast.classList.add('on'); setTimeout(function () { toast.classList.remove('on'); }, 1800); }
  function copy() {
    if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(data.url).then(done, fallback); } else { fallback(); }
  }
  function fallback() {
    var t = document.createElement('textarea'); t.value = data.url; t.setAttribute('readonly', ''); t.style.position = 'fixed'; t.style.opacity = '0';
    document.body.appendChild(t); t.select(); try { document.execCommand('copy'); done(); } catch (e) {} document.body.removeChild(t);
  }
  btn.addEventListener('click', function () {
    if (navigator.share) { navigator.share(data).catch(function (e) { if (e && e.name !== 'AbortError') copy(); }); } else { copy(); }
  });
})();
</script>
</body>
</html>
