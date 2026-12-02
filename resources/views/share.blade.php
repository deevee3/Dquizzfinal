<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $scoreText = $maxScore ? $submission->total_score . '/' . $maxScore : (string) $submission->total_score;
        $ogTitle = 'I scored ' . $scoreText . ' on "' . $quiz->title . '"';
        $ogDescription = ($outcome ? $outcome->name . '. ' : '') . 'Take the quiz and see where you land.';
        $primaryColor = $quiz->brand_settings['primary_color'] ?? '#E97451';
    @endphp
    <title>{{ $ogTitle }}</title>
    <meta name="description" content="{{ $ogDescription }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $ogTitle }}">
    <meta property="og:description" content="{{ $ogDescription }}">
    <meta property="og:url" content="{{ url()->current() }}">
    @if ($cardUrl)
        <meta property="og:image" content="{{ $cardUrl }}">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:image" content="{{ $cardUrl }}">
    @else
        <meta name="twitter:card" content="summary">
    @endif
    <meta name="twitter:title" content="{{ $ogTitle }}">
    <meta name="twitter:description" content="{{ $ogDescription }}">
    <style>
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; background: #f8fafc; color: #0f172a; }
        .wrap { max-width: 640px; margin: 0 auto; padding: 48px 20px; text-align: center; }
        .card-img { width: 100%; max-width: 560px; border-radius: 16px; box-shadow: 0 10px 30px rgba(15, 23, 42, 0.12); }
        .score { font-size: 56px; font-weight: 800; margin: 24px 0 4px; color: {{ $primaryColor }}; }
        .outcome { font-size: 22px; font-weight: 700; margin: 8px 0; }
        .sub { color: #475569; margin: 8px 0 28px; }
        .btn { display: inline-block; padding: 14px 28px; border-radius: 10px; background: {{ $primaryColor }}; color: #fff; font-weight: 700; text-decoration: none; }
        .foot { margin-top: 32px; font-size: 13px; color: #94a3b8; }
    </style>
</head>
<body>
    <div class="wrap">
        @if ($cardUrl)
            <img class="card-img" src="{{ $cardUrl }}" alt="Quiz result card: scored {{ $scoreText }}">
        @endif
        <div class="score">{{ $scoreText }}</div>
        @if ($outcome)
            <div class="outcome">{{ $outcome->name }}</div>
        @endif
        <p class="sub">That is a result on "{{ $quiz->title }}". Two minutes and you get your own call.</p>
        <a class="btn" href="{{ $quizUrl }}">Take the quiz</a>
        <div class="foot">Powered by D'Quizz</div>
    </div>
    <script>
        // Humans go to the quiz. Crawlers do not run this, so the OG tags above stand.
        setTimeout(function () { window.location.href = @json($quizUrl); }, 2500);
    </script>
</body>
</html>
