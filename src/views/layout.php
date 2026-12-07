<?php
/** @var array $t @var callable $e @var string $title @var string $content @var string $cspNonce */
if (!isset($t, $e)) {
	http_response_code(404);
	exit;
}
?><!DOCTYPE html>
<html lang="<?php echo $e($t['lang']); ?>" dir="<?php echo $t['dir'] === 'rtl' ? 'rtl' : 'ltr'; ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="referrer" content="no-referrer">
<link rel="icon" href="data:,">
<title><?php echo $e($title); ?></title>
<style nonce="<?php echo $e($cspNonce); ?>">
:root{--bg:#f4f6f9;--card:#fff;--text:#1f2937;--muted:#5b6472;--line:#dfe3ea;--accent:#1e6fd9;--accent-text:#fff;--danger:#b42318;--danger-bg:#fdecea;--ok:#146c2e;--ok-bg:#e8f5ec;--code-bg:#f1f4f8}
@media (prefers-color-scheme:dark){:root{--bg:#14171c;--card:#1d2128;--text:#e6e9ee;--muted:#a2abb8;--line:#323843;--accent:#5b9cf2;--accent-text:#0b1220;--danger:#ff9a8f;--danger-bg:#3a1f1d;--ok:#8fdaa5;--ok-bg:#183323;--code-bg:#262b33}}
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px 16px;background:var(--bg);color:var(--text);font:16px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif}
main{width:100%;max-width:440px;background:var(--card);border:1px solid var(--line);border-radius:14px;padding:28px 24px;box-shadow:0 10px 30px rgba(0,0,0,.06)}
h1{margin:0 0 8px;font-size:22px;line-height:1.3}
p{margin:0 0 16px;color:var(--muted)}
a{color:var(--accent)}
.icon{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;background:var(--code-bg);margin-bottom:16px}
label{display:block;font-weight:600;margin:0 0 6px}
label.spaced{margin-top:12px}form.spaced{margin-top:18px}p.note{margin:14px 0 0}
input[type=text]{width:100%;font:inherit;font-size:20px;letter-spacing:.12em;padding:12px 14px;border:1px solid var(--line);border-radius:10px;background:var(--card);color:var(--text)}
input[type=text]:focus{outline:3px solid color-mix(in srgb,var(--accent) 35%,transparent);border-color:var(--accent)}
button,.button{display:inline-flex;align-items:center;justify-content:center;gap:8px;width:100%;min-height:46px;margin-top:14px;padding:10px 16px;border:0;border-radius:10px;background:var(--accent);color:var(--accent-text);font:inherit;font-weight:600;text-decoration:none;cursor:pointer}
button.secondary,.button.secondary{background:transparent;color:var(--accent);border:1px solid var(--line)}
button:focus-visible,.button:focus-visible,a:focus-visible,summary:focus-visible{outline:3px solid var(--accent);outline-offset:2px}
.row{display:flex;gap:8px}.row>*{flex:1}
.alert{padding:10px 12px;border-radius:10px;margin:0 0 16px;font-size:15px}
.alert.error{background:var(--danger-bg);color:var(--danger)}.alert.ok{background:var(--ok-bg);color:var(--ok)}
details{margin-top:18px;border-top:1px solid var(--line);padding-top:14px}
summary{cursor:pointer;color:var(--accent)}
.foot{display:flex;justify-content:space-between;gap:12px;margin-top:22px;font-size:14px;color:var(--muted)}
.foot a{color:var(--accent)}
ol.steps{padding-left:20px;margin:0 0 16px;color:var(--muted)}ol.steps li{margin-bottom:6px}
.qr{display:flex;justify-content:center;margin:8px 0 12px}.qr svg{width:220px;height:220px;max-width:100%;border-radius:8px}
.key{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;background:var(--code-bg);padding:10px 12px;border-radius:8px;overflow-wrap:anywhere;text-wrap:balance;text-align:center;font-size:17px;letter-spacing:.06em;margin:0 0 6px}
.center{text-align:center}
ul.codes{list-style:none;padding:0;margin:0 0 8px;display:grid;grid-template-columns:1fr 1fr;gap:8px}
ul.codes li{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;background:var(--code-bg);padding:8px;border-radius:8px;text-align:center;font-size:16px}
@media print{body{background:#fff;color:#000}main{border:0;box-shadow:none}.noprint{display:none!important}}
</style>
</head>
<body>
<main>
<div class="icon" aria-hidden="true"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg></div>
<?php echo $content; ?>
</main>
</body>
</html>
