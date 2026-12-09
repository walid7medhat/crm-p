@php
    $c = $b['colors'];
    $email = trim((string) ($s->company_email ?? ''));
    // WhatsApp first, website last, everything else in the admin's order.
    $rank = fn (array $l) => $l['platform'] === 'whatsapp' ? 0 : ($l['platform'] === 'website' ? 2 : 1);
    $links = collect($links)->values()->sortBy(fn ($l, $i) => $rank($l) * 1000 + $i)->values()->all();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="{{ $c['secondary'] }}">
<title>{{ $b['company'] }}</title>
<meta property="og:title" content="{{ $b['company'] }}">
<meta property="og:description" content="Follow {{ $b['company'] }}">
@if($b['logo'])<meta property="og:image" content="{{ asset(ltrim($b['logo'], '/')) }}">@endif
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Lato:wght@400;700;900&display=swap" rel="stylesheet">
<style>
:root{--navy:{{ $c['secondary'] }};--pur:{{ $c['primary'] }};--gold:{{ $c['accent'] }}}
*{box-sizing:border-box;min-width:0}
html,body{margin:0;background:var(--navy);color:#fff;font:16px/1.5 Lato,system-ui,-apple-system,sans-serif;-webkit-font-smoothing:antialiased}
.wrap{max-width:520px;margin:0 auto;min-height:100vh;min-height:100svh;padding-bottom:env(safe-area-inset-bottom);background:var(--navy);overflow:hidden}
.sky{position:relative;height:calc(230px + env(safe-area-inset-top));overflow:hidden;background:radial-gradient(80% 70% at 50% 0%,color-mix(in srgb,var(--pur) 85%,transparent) 0,transparent 75%),var(--navy)}
.sky svg{position:absolute;left:50%;bottom:0;width:520px;height:230px;margin-left:-260px}
.sky::after{content:"";position:absolute;left:0;right:0;bottom:0;height:70px;background:linear-gradient(180deg,transparent,var(--navy))}
.share{position:absolute;z-index:2;top:calc(12px + env(safe-area-inset-top));right:14px;width:36px;height:36px;border-radius:50%;display:grid;place-items:center;padding:0;background:#ffffff1a;border:1px solid #ffffff33;color:#fff;cursor:pointer}
.share:focus-visible,.card:focus-visible{outline:2px solid var(--gold);outline-offset:2px}
.logo{position:absolute;z-index:1;left:50%;bottom:12px;width:84px;height:84px;margin-left:-42px;border-radius:50%;display:grid;place-items:center;background:var(--pur);box-shadow:0 0 0 3px var(--navy),0 0 0 4.5px var(--gold),0 14px 30px -10px #000c}
.logo img{width:66%;height:auto;max-height:66%;object-fit:contain}
.logo span{font:900 32px Lato,sans-serif}
.top{text-align:center;padding:10px 20px 18px}
h1{font:900 21px/1.15 Lato,sans-serif;margin:0 0 8px}
.mail{display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border-radius:999px;background:#ffffff14;border:1px solid #ffffff2e;color:#fff;font-size:12px;text-decoration:none;max-width:100%}
.mail span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.list{display:grid;gap:8px;padding:0 18px}
.card{display:grid;grid-template-columns:36px minmax(0,1fr) 16px;gap:10px;align-items:center;padding:7px 12px 7px 7px;border-radius:14px;background:#ffffff0f;border:1px solid #ffffff1f;color:#fff;text-decoration:none;transition:transform .15s}
.card:active{transform:scale(.98)}
.gl{width:36px;height:36px;display:grid;place-items:center;border-radius:50%;background:#ffffff14;border:1.5px solid color-mix(in srgb,var(--gold) 60%,transparent)}
.gl svg{width:16px;height:16px}
.gl svg [fill]:not([fill="none"]),.gl svg[fill]:not([fill="none"]){fill:#fff}
.gl svg [stroke],.gl svg[stroke]{stroke:#fff}
.gl svg rect[fill="#FF0000"][x]{fill:none;stroke:#fff;stroke-width:2}
.card.wa{background:#25D3661f;border-color:#25D36680}
.card.wa .gl{background:#25D366;border-color:#25D366}
.card.wa em{color:#25D366}
.card.web{background:color-mix(in srgb,var(--gold) 10%,transparent);border-color:color-mix(in srgb,var(--gold) 50%,transparent)}
.card.web .gl{background:var(--gold);border-color:var(--gold)}
.card.web .gl svg [stroke],.card.web .gl svg[stroke]{stroke:#1b1206}
.card b{display:block;font-size:13px;line-height:1.25;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.card small{display:block;font-size:11px;color:#ffffffa0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.card em{display:grid;place-items:center;color:var(--gold);font-style:normal}
.empty{text-align:center;opacity:.7;padding:10px 20px;font-size:13px}
.foot{padding:24px 20px 20px;text-align:center;font-size:11px;opacity:.55}
.toast{position:fixed;left:50%;bottom:calc(24px + env(safe-area-inset-bottom));transform:translateX(-50%);padding:8px 14px;border-radius:999px;background:#fff;color:#1a1430;font-size:13px;font-weight:700;opacity:0;pointer-events:none;transition:opacity .2s}
.toast.on{opacity:1}
@media(prefers-reduced-motion:reduce){.card,.toast{transition:none}}
</style>
</head>
<body>
<main class="wrap">
  <div class="sky">
    {{-- Gold line skyline: the real-estate cue behind the logo. --}}
    <svg viewBox="0 0 520 230" aria-hidden="true">
      <g fill="none" stroke="{{ $c['accent'] }}" stroke-width="1.2" stroke-linejoin="round">
        <path stroke-opacity=".35" d="M0 196 H40 V160 H56 V196 H66 V152 H82 V132 H96 V196 H106 V164 H124 V196 H136 V112 H144 V104 H152 V112 H160 V196 H172 V142 L184 128 L196 142 V196 H208 V170 H220 V196"></path>
        <path stroke-opacity=".35" d="M300 196 V166 H314 V196 H326 V122 H334 V82 L340 52 L346 82 V122 H354 V196 H366 V140 H382 V196 H392 V158 H406 L414 146 L422 158 V196 H434 V132 H444 V122 H454 V132 H464 V196 H476 V150 H492 V196 H520"></path>
        <path stroke-opacity=".55" d="M220 196 V84 L228 78 V50 L236 46 V18 L260 0 L284 18 V46 L292 50 V78 L300 84 V196"></path>
        <path stroke-opacity=".25" d="M236 60 H284 M232 100 H288 M232 140 H288 M232 176 H288"></path>
      </g>
      <rect x="0" y="196" width="520" height="1.2" fill="{{ $c['accent'] }}" fill-opacity=".5"></rect>
      <g fill="{{ $c['accent'] }}" fill-opacity=".55"><rect x="86" y="142" width="3" height="3"/><rect x="146" y="122" width="3" height="3"/><rect x="146" y="142" width="3" height="3"/><rect x="372" y="152" width="3" height="3"/><rect x="448" y="142" width="3" height="3"/><rect x="338" y="132" width="3" height="3"/><rect x="338" y="162" width="3" height="3"/></g>
    </svg>
    <button type="button" class="share" id="share" aria-label="Share" title="Share">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 10.5l6.8-4M8.6 13.5l6.8 4"/></svg>
    </button>
    <div class="logo">
      @if($b['logo'])<img src="{{ asset(ltrim($b['logo'], '/')) }}" alt="{{ $b['company'] }}">@else<span>{{ mb_substr($b['company'], 0, 1) }}</span>@endif
    </div>
  </div>

  <header class="top">
    <h1>{{ $b['company'] }}</h1>
    @if($email !== '')
      <a class="mail" href="mailto:{{ $email }}">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
        <span>{{ $email }}</span>
      </a>
    @endif
  </header>

  @if(count($links))
    <nav class="list" aria-label="{{ $b['company'] }} links">
      @foreach($links as $l)
        <a class="card {{ $l['platform'] === 'whatsapp' ? 'wa' : ($l['platform'] === 'website' ? 'web' : '') }}" href="{{ $l['url'] }}" target="_blank" rel="noopener">
          <i class="gl">@include('qr-card._icon', ['platform' => $l['platform']])</i>
          <span><b>{{ $l['label'] }}</b><small>{{ \App\Services\QrCardService::handle($l['url']) }}</small></span>
          <em aria-hidden="true"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M7 17L17 7M9 7h8v8"/></svg></em>
        </a>
      @endforeach
    </nav>
  @else
    <p class="empty">Links are coming soon.</p>
  @endif

  <p class="foot">© {{ date('Y') }} {{ $b['company'] }}</p>
</main>
<div class="toast" id="toast" role="status" aria-live="polite">Link copied</div>
<script>
(function () {
  var btn = document.getElementById('share'), toast = document.getElementById('toast');
  var data = { title: @json($b['company']), url: location.href.split('#')[0] };
  function done() { toast.classList.add('on'); setTimeout(function () { toast.classList.remove('on'); }, 1800); }
  function fallback() {
    var t = document.createElement('textarea'); t.value = data.url; t.setAttribute('readonly', ''); t.style.position = 'fixed'; t.style.opacity = '0';
    document.body.appendChild(t); t.select(); try { document.execCommand('copy'); done(); } catch (e) {} document.body.removeChild(t);
  }
  function copy() {
    if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(data.url).then(done, fallback); } else { fallback(); }
  }
  btn.addEventListener('click', function () {
    if (navigator.share) { navigator.share(data).catch(function (e) { if (e && e.name !== 'AbortError') copy(); }); } else { copy(); }
  });
})();
</script>
</body>
</html>
