<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script>
            (function() {
                const appearance = '{{ $appearance ?? "system" }}';

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: oklch(1 0 0);
            }

            html.dark {
                background-color: oklch(0.145 0 0);
            }

            #app:not(:empty) ~ #loading-shell {
                display: none;
            }

            #loading-shell {
                background-color: #fff;
            }

            #loading-shell .shell-brand,
            #loading-shell .shell-title {
                color: #0f172a;
            }

            #loading-shell .shell-sub {
                color: #475569;
            }

            html.dark #loading-shell {
                background-color: oklch(0.145 0 0);
            }

            html.dark #loading-shell .shell-brand,
            html.dark #loading-shell .shell-title {
                color: oklch(0.95 0 0);
            }

            html.dark #loading-shell .shell-sub {
                color: oklch(0.75 0 0);
            }
        </style>

        <title inertia>D'Quizz — Custom quizzes and surveys that turn readers into leads</title>
        <meta name="description" content="Custom quizzes and surveys that turn readers into leads. Starter $29, Pro $99, Agency $399.">

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.png" type="image/png">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />

        @viteReactRefresh
        @vite(['resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        <noscript>
            <div style="max-width:720px;margin:0 auto;padding:40px 24px 8px;text-align:center;font-family:ui-sans-serif,system-ui,-apple-system,'Segoe UI',sans-serif;color:#0f172a;">
                <div style="font-size:28px;font-weight:800;letter-spacing:-0.02em;">D'Quizz</div>
                <p style="margin-top:16px;font-size:18px;line-height:1.5;">Custom quizzes and surveys that turn readers into leads. Starter $29, Pro $99, Agency $399.</p>
                <ul style="list-style:none;margin:20px 0 0;padding:0;font-size:16px;line-height:1.8;">
                    <li>Starter — $29</li>
                    <li>Pro — $99</li>
                    <li>Agency — $399</li>
                </ul>
                <p style="margin-top:20px;font-size:16px;"><a href="https://app.dvaughnhouse.com" style="color:#B84A2B;">Visit D'Quizz</a></p>
            </div>
        </noscript>
        @inertia
        <div id="loading-shell" style="min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:48px 24px;font-family:ui-sans-serif,system-ui,-apple-system,'Segoe UI',sans-serif;">
            <div class="shell-brand" style="font-size:28px;font-weight:800;letter-spacing:-0.02em;">D'Quizz</div>
            <div class="shell-title" style="margin-top:16px;font-size:32px;line-height:1.15;font-weight:800;letter-spacing:-0.02em;max-width:640px;">Turn Curious Visitors<br><span style="color:#B84A2B;">Into Ready Buyers</span></div>
            <div class="shell-sub" style="margin-top:16px;font-size:16px;">Loading…</div>
        </div>
        <div style="background:#fff;text-align:center;padding:16px 0 28px;">
            <a href="https://marketingdb.live" target="_blank" rel="noopener noreferrer nofollow sponsored"><img src="https://marketingdb.live/badge.svg" alt="Launched on MarketingDB" width="190" height="44"/></a>
            <a href="https://www.uneed.best/tool/dquizz" target="_blank" rel="noopener" style="margin-left:16px;"><img src="https://www.uneed.best/EMBED3B.png" alt="Launching Soon on Uneed" style="width: 250px;" /></a>
        </div>
    </body>
</html>
