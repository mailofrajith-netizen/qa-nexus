<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Test Docs · QA Nexus</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@400;700;900&display=swap" rel="stylesheet">
    <style>
        :root{--bg:#f4f6fb;--surface:#fff;--text:#0f1b33;--muted:#5b6782;--border:#d9e0ec;--brand:#14306b;--hover:#e3edfc}
        @media (prefers-color-scheme: dark){:root{--bg:#0c1322;--surface:#131c2f;--text:#e6ebf5;--muted:#9aa6c0;--border:#2a3653;--brand:#8fb1ff;--hover:#1a2540}}
        *{box-sizing:border-box}
        body{margin:0;background:var(--bg);color:var(--text);font:15px/1.55 Lato,system-ui,"Segoe UI",sans-serif}
        header{background:linear-gradient(135deg,#0d1f4a,#14306b 55%,#0e5f73);color:#fff;padding:28px 0 24px}
        .wrap{max-width:900px;margin:0 auto;padding:0 16px}
        h1{margin:0 0 6px;font-size:26px;font-weight:900}
        header p{margin:0;color:#c9d6f2}
        .list{display:grid;gap:12px;margin:24px 0}
        a.doc{display:block;background:var(--surface);border:1px solid var(--border);border-radius:14px;padding:16px 18px;color:inherit;text-decoration:none}
        a.doc:hover{border-color:var(--brand);background:var(--hover)}
        a.doc b{display:block;font-size:17px;color:var(--brand)}
        a.doc span{color:var(--muted);font-size:14px}
        .foot{color:var(--muted);font-size:13px}
        .foot a{color:var(--brand)}
    </style>
</head>
<body>
<header><div class="wrap">
    <h1 data-testid="docs-heading">QA Nexus Test Docs</h1>
    <p>Test cases and learning plan for automating QA Nexus Bank with Playwright.</p>
</div></header>
<main class="wrap">
    <div class="list" data-testid="docs-list">
        @foreach ($docs as $slug => $doc)
            <a class="doc" href="{{ route('docs.show', $slug) }}" data-testid="doc-link-{{ $slug }}">
                <b>{{ $doc['title'] }}</b>
                <span>{{ $doc['description'] }}</span>
            </a>
        @endforeach
    </div>
    <p class="foot"><a href="/login" data-testid="docs-back-login">← Back to QA Nexus Bank</a></p>
</main>
</body>
</html>
