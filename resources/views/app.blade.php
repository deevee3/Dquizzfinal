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
            /* Self-hosted Instrument Sans (previously Bunny Fonts) */
            @font-face {
                font-family: 'Instrument Sans';
                font-style: normal;
                font-weight: 400;
                font-display: swap;
                src: url(/fonts/instrument-sans-latin-ext-400-normal.woff2) format('woff2');
                unicode-range: U+0100-02BA, U+02BD-02C5, U+02C7-02CC, U+02CE-02D7, U+02DD-02FF, U+0304, U+0308, U+0329, U+1D00-1DBF, U+1E00-1E9F, U+1EF2-1EFF, U+2020, U+20A0-20AB, U+20AD-20C0, U+2113, U+2C60-2C7F, U+A720-A7FF;
            }
            @font-face {
                font-family: 'Instrument Sans';
                font-style: normal;
                font-weight: 400;
                font-display: swap;
                src: url(/fonts/instrument-sans-latin-400-normal.woff2) format('woff2');
                unicode-range: U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD;
            }
            @font-face {
                font-family: 'Instrument Sans';
                font-style: normal;
                font-weight: 500;
                font-display: swap;
                src: url(/fonts/instrument-sans-latin-ext-500-normal.woff2) format('woff2');
                unicode-range: U+0100-02BA, U+02BD-02C5, U+02C7-02CC, U+02CE-02D7, U+02DD-02FF, U+0304, U+0308, U+0329, U+1D00-1DBF, U+1E00-1E9F, U+1EF2-1EFF, U+2020, U+20A0-20AB, U+20AD-20C0, U+2113, U+2C60-2C7F, U+A720-A7FF;
            }
            @font-face {
                font-family: 'Instrument Sans';
                font-style: normal;
                font-weight: 500;
                font-display: swap;
                src: url(/fonts/instrument-sans-latin-500-normal.woff2) format('woff2');
                unicode-range: U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD;
            }
            @font-face {
                font-family: 'Instrument Sans';
                font-style: normal;
                font-weight: 600;
                font-display: swap;
                src: url(/fonts/instrument-sans-latin-ext-600-normal.woff2) format('woff2');
                unicode-range: U+0100-02BA, U+02BD-02C5, U+02C7-02CC, U+02CE-02D7, U+02DD-02FF, U+0304, U+0308, U+0329, U+1D00-1DBF, U+1E00-1E9F, U+1EF2-1EFF, U+2020, U+20A0-20AB, U+20AD-20C0, U+2113, U+2C60-2C7F, U+A720-A7FF;
            }
            @font-face {
                font-family: 'Instrument Sans';
                font-style: normal;
                font-weight: 600;
                font-display: swap;
                src: url(/fonts/instrument-sans-latin-600-normal.woff2) format('woff2');
                unicode-range: U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD;
            }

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

        <title inertia>D'Quizz: Custom quizzes and surveys that turn readers into leads</title>
        <meta name="description" content="D'Quizz turns readers into leads with custom quizzes and surveys. Build one, share a link, and capture the lead at the end. No sign-in to take one.">
        <meta property="og:title" content="D'Quizz: Custom quizzes and surveys that turn readers into leads">
        <meta property="og:description" content="D'Quizz turns readers into leads with custom quizzes and surveys. Build one, share a link, and capture the lead at the end. No sign-in to take one.">
        <meta property="og:url" content="https://dquizz.glenride.com/">
        <meta property="og:type" content="website">
        <meta property="og:image" content="https://dquizz.glenride.com/og-card.png">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="D'Quizz: Custom quizzes and surveys that turn readers into leads">
        <meta name="twitter:description" content="D'Quizz turns readers into leads with custom quizzes and surveys. Build one, share a link, and capture the lead at the end. No sign-in to take one.">
        <meta name="twitter:image" content="https://dquizz.glenride.com/og-card.png">

        @php($markdownHead = \App\Support\MarkdownRegistry::headSignals(request()->path()))
        @if ($markdownHead)
            <meta name="ai-summary" content="{{ $markdownHead['ai_summary'] }}">
            <link rel="alternate" type="text/markdown" href="{{ $markdownHead['markdown_url'] }}">
        @endif
        @if (request()->path() === '/')
            <script type="application/ld+json">{!! json_encode(\App\Support\MarkdownRegistry::jsonLdGraph(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
        @endif

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.png" type="image/png">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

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
                <p style="margin-top:20px;font-size:16px;"><a href="https://dquizz.glenride.com" style="color:#B84A2B;">Visit D'Quizz</a></p>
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
