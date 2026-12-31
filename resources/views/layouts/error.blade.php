{{-- Páginas de error (resources/views/errors). A propósito NO usa @vite, sesión, base de datos ni
     rutas con nombre: debe verse bien aunque falte public/build o falle la BD. Estilos en línea,
     con la misma composición del inicio de sesión (.mera-auth en app.css).
     Variables: $code, $title, $message, $actions ([['label' => …, 'url' => …], …]; la primera es la
     principal), $art (ilustración, partials/error-art), $note (opcional) y $back (bool: ofrece "Regresar a la página anterior"). --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="light">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    @include('partials.favicon')
    @include('partials.brand-fonts')
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; color: #33403A; background: #fff; font: 400 1rem/1.6 'Montserrat', Arial, sans-serif; }
        .mera-error { display: grid; min-height: 100vh; grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr); }
        .mera-error-brand { position: relative; display: flex; flex-direction: column; align-items: center; justify-content: center; overflow: hidden; padding: 3rem; color: #fff; background: linear-gradient(135deg, #024D25 0%, #55882B 45%, #8CBCC4 80%, #81CFF4 100%); }
        /* "Amanecer" del rebranding: el mismo arco del inicio de sesión, en dos capas. */
        .mera-error-brand::before, .mera-error-brand::after { content: ''; position: absolute; right: -20%; left: -20%; border-radius: 50% 50% 0 0; background: rgba(255, 255, 255, .08); }
        .mera-error-brand::before { bottom: -30%; height: 80%; }
        .mera-error-brand::after { bottom: -45%; height: 80%; }
        .mera-error-art { position: relative; z-index: 1; width: min(72%, 400px); height: auto; }
        .mera-error-tagline { position: absolute; bottom: 3rem; left: 3rem; z-index: 1; font-size: .8rem; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: #024D25; }
        .mera-error-panel { display: flex; align-items: center; justify-content: center; padding: 2rem 1.25rem; }
        .mera-error-card { width: 100%; max-width: 440px; }
        .mera-error-logo { display: block; width: auto; height: 64px; margin: 0 0 2.5rem; }
        .mera-error-label { margin: 0 0 .5rem; color: #024D25; font-size: .875rem; font-weight: 600; }
        h1 { margin: 0 0 .75rem; color: #024D25; font-size: clamp(1.5rem, 3vw, 2rem); font-weight: 700; line-height: 1.2; letter-spacing: -.01em; text-wrap: balance; }
        p { margin: 0 0 1rem; }
        .mera-error-note { color: #5A665F; font-size: .875rem; }
        .mera-error-actions { display: flex; flex-wrap: wrap; gap: .75rem; margin: 1.75rem 0 1rem; }
        .mera-error-btn { display: inline-flex; align-items: center; justify-content: center; min-height: 48px; padding: .625rem 1.5rem; border: 2px solid #024D25; border-radius: 999px; color: #024D25; background: #fff; font-weight: 600; text-align: center; text-decoration: none; }
        .mera-error-btn:first-child { color: #fff; background: #024D25; }
        .mera-error-btn:hover { color: #fff; border-color: #55882B; background: #55882B; }
        .mera-error-back { min-height: 44px; padding: 0; border: 0; color: #024D25; background: none; font: inherit; font-weight: 600; text-decoration: underline; text-underline-offset: 3px; cursor: pointer; }
        .mera-error-back[hidden] { display: none; }
        .mera-error-btn:focus-visible, .mera-error-back:focus-visible, .mera-error-home:focus-visible { outline: 3px solid #81CFF4; outline-offset: 3px; }
        @media (max-width: 860px) {
            .mera-error { grid-template-columns: 1fr; grid-template-rows: auto 1fr; }
            .mera-error-brand { padding: 1rem; }
            .mera-error-art { width: 168px; }
            .mera-error-tagline { display: none; }
            .mera-error-panel { align-items: flex-start; padding: 2rem 1.5rem; }
            .mera-error-logo { height: 52px; margin-bottom: 1.75rem; }
        }
        @media (max-width: 480px) { .mera-error-btn { width: 100%; } }
    </style>
</head>
<body>
    @include('partials.test-environment')
    <div class="mera-error">
        <div class="mera-error-brand" aria-hidden="true">
            @include('partials.error-art')
            <div class="mera-error-tagline">Vision · Values · Results</div>
        </div>
        <main class="mera-error-panel">
            <div class="mera-error-card">
                <a class="mera-error-home" href="{{ url('/') }}"><img class="mera-error-logo" src="{{ asset('images/logo_university.svg') }}" alt="MERA University, ir al inicio"></a>
                <p class="mera-error-label">Error {{ $code }}</p>
                <h1>{{ $title }}</h1>
                <p>{{ $message }}</p>
                @isset($note)
                    <p class="mera-error-note">{{ $note }}</p>
                @endisset
                <div class="mera-error-actions">
                    @foreach ($actions as $action)
                        <a class="mera-error-btn" href="{{ $action['url'] }}">{{ $action['label'] }}</a>
                    @endforeach
                </div>
                @if ($back ?? false)
                    <button type="button" class="mera-error-back" hidden>Regresar a la página anterior</button>
                    <script>
                        // Solo si se llegó desde otra página de este sitio (un link abierto directo no tiene a dónde volver).
                        (function () {
                            var button = document.querySelector('.mera-error-back');
                            if (history.length > 1 && document.referrer.indexOf(location.origin + '/') === 0) {
                                button.hidden = false;
                                button.addEventListener('click', function () { history.back(); });
                            }
                        })();
                    </script>
                @endif
            </div>
        </main>
    </div>
</body>
</html>
