@php $c = $p['colors']; @endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="{{ $c['secondary'] }}">
<title>Save {{ $p['name'] }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Lato:wght@400;700;900&display=swap" rel="stylesheet">
<style>
:root{--navy:{{ $c['secondary'] }};--pur:{{ $c['primary'] }};--gold:{{ $c['accent'] }}}
*{box-sizing:border-box}
html,body{margin:0;min-height:100%;background:var(--navy);color:#fff;font:16px/1.5 Lato,system-ui,-apple-system,sans-serif;-webkit-font-smoothing:antialiased}
main{max-width:420px;min-height:100vh;min-height:100svh;margin:0 auto;padding:calc(40px + env(safe-area-inset-top)) 20px calc(28px + env(safe-area-inset-bottom));display:flex;flex-direction:column;align-items:center;text-align:center;background:radial-gradient(90% 40% at 50% 0%,color-mix(in srgb,var(--pur) 55%,transparent) 0,transparent 75%),var(--navy)}
.ph{width:96px;height:96px;border-radius:50%;padding:3px;border:2px solid var(--gold)}
.ph img,.ph span{width:100%;height:100%;border-radius:50%;display:grid;place-items:center;object-fit:cover;background:linear-gradient(140deg,#cbb6d6,var(--pur));font:900 32px Lato,sans-serif;color:#fff}
h1{font:900 20px/1.2 Lato,sans-serif;margin:12px 0 2px}
.tt{margin:0;font-size:13px;opacity:.8}
.btn{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;min-height:50px;margin-top:24px;border-radius:14px;background:var(--gold);color:#1b1206;font-weight:900;font-size:16px;text-decoration:none}
.alt{display:flex;align-items:center;justify-content:center;gap:6px;width:100%;min-height:44px;margin-top:10px;border-radius:14px;border:1px solid #ffffff33;background:#ffffff12;color:#fff;font-weight:700;font-size:14px;text-decoration:none}
.hint{margin:14px 0 0;font-size:12px;opacity:.6;max-width:34ch}
.view{margin-top:auto;padding-top:24px;font-size:13px;color:#fff;opacity:.8}
</style>
</head>
<body>
<main>
  <div class="ph">
    @if($p['avatar'])
      <img src="{{ $p['avatar'] }}" alt="{{ $p['name'] }}" onerror="this.outerHTML='<span>{{ e($p['initials']) }}</span>'">
    @else
      <span>{{ $p['initials'] }}</span>
    @endif
  </div>
  <h1>{{ $p['name'] }}</h1>
  @if($p['title'])<p class="tt">{{ $p['title'] }}</p>@endif

  <a class="btn" id="add" href="{{ $intent }}">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><circle cx="10" cy="8" r="4"/><path d="M2 21a8 8 0 0116 0M19 8v6M16 11h6"/></svg>
    Add to contacts
  </a>
  <a class="alt" href="{{ $vcfUrl }}">Download contact file</a>
  <p class="hint">If Contacts doesn't open, download the file and tap it to save.</p>

  <a class="view" href="{{ $pageUrl }}">View full profile</a>
</main>
<script>
// Try opening Android's "Create contact" screen straight away; the button is the fallback.
(function () { try { location.href = document.getElementById('add').href; } catch (e) {} })();
</script>
</body>
</html>
