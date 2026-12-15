<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>{{ $title ?? 'Laravel' }}</title>

<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />

@vite(['resources/css/app.css', 'resources/js/app.js'])
@auth
<script>
    (function () {
        var mode = @json((bool) (auth()->user()?->dark_mode ?? false) ? 'dark' : 'light');
        try {
            window.localStorage.setItem('flux.appearance', mode);
        } catch (e) {}
        document.documentElement.classList.toggle('dark', mode === 'dark');
        document.documentElement.classList.toggle('light', mode !== 'dark');
    })();
</script>
@endauth
@fluxAppearance
