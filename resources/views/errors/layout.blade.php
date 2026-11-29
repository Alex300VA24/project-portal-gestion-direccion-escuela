{{-- Autónoma a propósito: sin base de datos, sesión ni Vite, para que también funcione cuando algo falla. --}}
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $code }} · {{ $title }}</title>
    <link rel="icon" type="image/png" href="{{ asset('img/logo-informatica.png') }}">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; color: #fff; font: 400 1rem/1.6 'Source Sans 3', system-ui, sans-serif; background: linear-gradient(160deg, #101b33 0%, #17284d 60%, #1d3157 100%); }
        main { width: min(100%, 560px); padding: 40px 28px; text-align: center; color: #142342; background: #fffefc; border-bottom: 5px solid #c99735; border-radius: 18px; box-shadow: 0 24px 70px rgb(0 0 0 / .35); }
        img { width: 96px; height: 96px; object-fit: contain; }
        .code { margin: 12px 0 0; color: #a66d0a; font: 700 clamp(3.6rem, 16vw, 5.5rem)/1 'Libre Baskerville', Georgia, serif; }
        h1 { margin: 12px 0 8px; font: 700 1.6rem/1.25 'Libre Baskerville', Georgia, serif; }
        p { margin: 0; color: #46536a; }
        .actions { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; margin-top: 26px; }
        a, button { display: inline-flex; align-items: center; min-height: 44px; padding: 8px 22px; font: 700 1rem 'Source Sans 3', system-ui, sans-serif; text-decoration: none; border: 1px solid #142342; border-radius: 9px; cursor: pointer; }
        a { color: #fff; background: #142342; }
        button { color: #142342; background: transparent; }
        a:focus-visible, button:focus-visible { outline: 3px solid #315b9c; outline-offset: 3px; }
        small { display: block; margin-top: 22px; color: #66728a; }
    </style>
</head>
<body>
    <main>
        <img src="{{ asset('img/logo-informatica.png') }}" alt="Escuela de Ingeniería Informática">
        <p class="code">{{ $code }}</p>
        <h1>{{ $title }}</h1>
        <p>{{ $message }}</p>
        <div class="actions">
            <a href="{{ url('/') }}">Ir al inicio</a>
            <button type="button" onclick="history.length > 1 ? history.back() : location.assign('{{ url('/') }}')">Volver atrás</button>
        </div>
        <small>Portal de Gestión · Escuela de Ingeniería Informática · UNT</small>
    </main>
</body>
</html>
