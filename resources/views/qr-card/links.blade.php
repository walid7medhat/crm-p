@php
    $c = $b['colors'];
    $tiles = \App\Services\QrCardService::tiles($c['primary']);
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
.top{position:relative;text-align:center;padding:calc(52px + env(safe-area-inset-top)) 20px 28px}
.ring{position:absolute;left:50%;top:-150px;width:440px;height:440px;margin-left:-220px;border-radius:50%;border:1px solid #ffffff12;pointer-events:none}
.ring2{top:-95px;width:330px;height:330px;margin-left:-165px;border-color:color-mix(in srgb,var(--gold) 18%,transparent)}
.logo{position:relative;width:120px;height:120px;margin:0 auto;border-radius:50%;display:grid;place-items:center;background:linear-gradient(150deg,color-mix(in srgb,var(--pur) 80%,#fff),color-mix(in srgb,var(--pur) 60%,#000));box-shadow:0 0 0 3px var(--navy),0 0 0 5px var(--gold),0 18px 40px -14px #000c}
.logo img{width:68%;height:auto;max-height:68%;object-fit:contain}
.logo span{font:900 44px Lato,sans-serif}
h1{position:relative;font:900 28px/1.1 Lato,sans-serif;margin:20px 0 12px;letter-spacing:-.01em}
.mail{position:relative;display:inline-flex;align-items:center;gap:8px;padding:9px 16px;border-radius:999px;background:#ffffff14;border:1px solid #ffffff26;color:#fff;font-size:15px;text-decoration:none;max-width:100%}
.mail span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.list{display:grid;gap:12px;padding:6px 18px 0}
.card{position:relative;display:grid;grid-template-columns:52px minmax(0,1fr) 32px;gap:12px;align-items:center;min-height:72px;padding:10px 12px 10px 10px;border-radius:22px;background:#fff;color:#1a1430;text-decoration:none;overflow:hidden;box-shadow:0 12px 26px -16px #000d;transition:transform .15s}
.card::after{content:"";position:absolute;left:0;top:0;bottom:0;width:4px;background:var(--c)}
.card:active{transform:scale(.98)}
.card i{width:52px;height:52px;border-radius:16px;display:grid;place-items:center}
.card i svg{width:28px;height:28px}
.card b{display:block;font-size:16px;line-height:1.2;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.card small{display:block;font-size:13px;color:#6b6380;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.card em{width:32px;height:32px;border-radius:50%;display:grid;place-items:center;background:#f2eef6;color:var(--pur);font-style:normal}
.empty{text-align:center;opacity:.7;padding:10px 20px}
.foot{padding:34px 20px 36px;text-align:center;font-size:13px;opacity:.6}
@media(prefers-reduced-motion:reduce){.card{transition:none}}
</style>
</head>
<body>
<main class="wrap">
  <header class="top">
    <span class="ring"></span><span class="ring ring2"></span>
    <div class="logo">
      @if($b['logo'])<img src="{{ asset(ltrim($b['logo'], '/')) }}" alt="{{ $b['company'] }}">@else<span>{{ mb_substr($b['company'], 0, 1) }}</span>@endif
    </div>
    <h1>{{ $b['company'] }}</h1>
    @if($email !== '')
      <a class="mail" href="mailto:{{ $email }}">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
        <span>{{ $email }}</span>
      </a>
    @endif
  </header>

  @if(count($links))
    <nav class="list" aria-label="{{ $b['company'] }} links">
      @foreach($links as $l)
        @php [$bg, $tint] = $tiles[$l['platform']] ?? $tiles['website']; @endphp
        <a class="card" href="{{ $l['url'] }}" target="_blank" rel="noopener" style="--c:{{ $tint }}">
          <i style="background:{{ $bg }};@if($bg === '#ffffff') box-shadow:0 0 0 1px #eee inset; @endif">@include('qr-card._icon', ['platform' => $l['platform']])</i>
          <span><b>{{ $l['label'] }}</b><small>{{ \App\Services\QrCardService::handle($l['url']) }}</small></span>
          <em aria-hidden="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M7 17L17 7M9 7h8v8"/></svg></em>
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
