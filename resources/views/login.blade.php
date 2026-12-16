<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk | Pengelola Jurnal OJS</title>
    <link rel="stylesheet" href="/admin.css?v=6">
</head>
<body class="login">
<main>
    <div class="identity">
        <svg width="36" height="36" viewBox="0 0 36 36" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true">
            <path d="M18 10Q11 5 3 7V27Q11 25 18 30Q25 25 33 27V7Q25 5 18 10V30"/>
            <path d="M7 13L14 15M7 18L14 20M22 15L29 13M22 20L29 18"/>
        </svg>
        Pengelola Jurnal
    </div>
    <h1>Kelola akun OJS</h1>
    <p>Masuk dengan akun pengelola yang memiliki izin untuk mereset password dan mengubah status akun.</p>
    <form method="post" action="/login">
        @csrf
        @if ($errors->any())
            <p class="error" role="alert">Gagal masuk. Periksa username, password, dan izin akses akun OJS Anda.</p>
        @endif
        <label>Username OJS
            <input name="username" autocomplete="username" autocapitalize="none" spellcheck="false" required>
        </label>
        <label>Password OJS
            <input type="password" name="password" autocomplete="current-password" required>
        </label>
        <button type="submit">Masuk</button>
    </form>
</main>
</body>
</html>
