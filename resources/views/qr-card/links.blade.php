@php
    $c = $b['colors'];
    $email = trim((string) ($s->company_email ?? ''));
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
.wrap{max-width:520px;margin:0 auto;min-height:100vh;min-height:100svh;padding-bottom:env(safe-area-inset-bottom);background:radial-gradient(120% 45% at 50% -5%,color-mix(in srgb,var(--pur) 75%,transparent) 0,transparent 70%),radial-gradient(80% 35% at 100% 100%,color-mix(in srgb,var(--pur) 35%,transparent) 0,transparent 70%),var(--navy);overflow:hidden}
.top{position:relative;text-align:center;padding:calc(38px + env(safe-area-inset-top)) 20px 20px}
.logo{position:relative;width:84px;height:84px;margin:0 auto;border-radius:50%;display:grid;place-items:center;background:var(--pur);box-shadow:0 0 0 3px var(--navy),0 0 0 4.5px var(--gold)}
.logo img{width:66%;height:auto;max-height:66%;object-fit:contain}
.logo span{font:900 32px Lato,sans-serif}
h1{position:relative;font:900 21px/1.15 Lato,sans-serif;margin:14px 0 8px}
.mail{position:relative;display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border-radius:999px;background:#ffffff14;border:1px solid #ffffff2e;color:#fff;font-size:12px;text-decoration:none;max-width:100%}
.mail span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.list{display:grid;gap:8px;padding:0 18px}
.card{display:grid;grid-template-columns:36px minmax(0,1fr) 16px;gap:10px;align-items:center;padding:7px 12px 7px 7px;border-radius:14px;background:#ffffff0f;border:1px solid #ffffff1f;color:#fff;text-decoration:none;transition:transform .15s}
.card:active{transform:scale(.98)}
.gl{width:36px;height:36px;display:grid;place-items:center;border-radius:50%;background:#ffffff14;border:1.5px solid color-mix(in srgb,var(--gold) 60%,transparent)}
.gl svg{width:16px;height:16px}
.gl svg [fill]:not([fill="none"]),.gl svg[fill]:not([fill="none"]){fill:#fff}
.gl svg [stroke],.gl svg[stroke]{stroke:#fff}
.gl svg rect[fill="#FF0000"][x]{fill:none;stroke:#fff;stroke-width:2}
.card b{display:block;font-size:13px;line-height:1.25;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.card small{display:block;font-size:11px;color:#ffffffa0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.card em{display:grid;place-items:center;color:var(--gold);font-style:normal}
.empty{text-align:center;opacity:.7;padding:10px 20px;font-size:13px}
.foot{padding:26px 20px 22px;text-align:center;font-size:11px;opacity:.55}
@media(prefers-reduced-motion:reduce){.card{transition:none}}
</style>
</head>
<body>
<main class="wrap">
  <header class="top">
    <div class="logo">
      @if($b['logo'])<img src="{{ asset(ltrim($b['logo'], '/')) }}" alt="{{ $b['company'] }}">@else<span>{{ mb_substr($b['company'], 0, 1) }}</span>@endif
    </div>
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
        <a class="card" href="{{ $l['url'] }}" target="_blank" rel="noopener">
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
</body>
</html>
