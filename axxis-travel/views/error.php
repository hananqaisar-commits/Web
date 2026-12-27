<!doctype html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?=h($errorTitle)?> | Axxis Travels</title>
    <style>
        body{margin:0;min-height:100svh;display:grid;place-items:center;background:#fbe9d7;color:#371b16;font:1rem/1.55 system-ui,sans-serif}
        main{max-width:34rem;padding:2rem} small{font-weight:650;letter-spacing:.12em;color:#72091a}
        h1{margin:.55em 0;font:500 clamp(2.5rem,6vw,4rem)/1 Georgia,serif;color:#650719}
        a{display:inline-block;margin:1em 1em 0 0;color:#650719;font-weight:600;padding: .8rem 0}
        a:first-of-type{background:#72091a;border-radius:2rem;padding:.8rem 1.4rem;color:#fffaf0;text-decoration:none}
    </style>
</head>
<body>
    <main>
        <small>AXXIS TRAVELS &nbsp; / &nbsp; <?=$status?></small>
        <h1><?=h($errorTitle)?></h1>
        <p><?=h($errorText)?></p>
        <a href="/">Back to home</a><a href="/umrah-packages/">Explore packages →</a>
    </main>
</body>
</html>
