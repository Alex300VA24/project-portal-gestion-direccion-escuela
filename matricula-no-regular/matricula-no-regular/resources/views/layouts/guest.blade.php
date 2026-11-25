<!DOCTYPE html>
<html lang="es" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title', 'Acceso') · Matrícula No Regular</title>
  <script>try{var t=localStorage.getItem('theme');if(t)document.documentElement.dataset.theme=t}catch(e){}</script>
  <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<main class="auth-wrap">
  <div class="auth-card card">
    <div class="brand auth-brand">
      <div class="brand-mark">M</div>
      <div><b>Matrícula No Regular</b><span>Seguimiento académico</span></div>
    </div>
    @yield('content')
  </div>
</main>
</body>
</html>
