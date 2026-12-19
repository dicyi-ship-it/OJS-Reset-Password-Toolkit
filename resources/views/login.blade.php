<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk | OJS Toolkit</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon-i-tech.svg') }}">
    <link rel="stylesheet" href="{{ asset('admin.css') }}?v=12">
    <script src="{{ asset('cdn.min.js') }}" defer></script>
</head>
<body class="login">
    <aside class="login-brand">
        <div class="brand">
            <x-ojs-icon name="brand" />
            <span>OJS Toolkit</span>
        </div>
        <div class="login-brand-copy">
            <p>Pengelola Jurnal</p>
            <h2>Kelola akses<br>akun jurnal.</h2>
        </div>
        <div class="login-art" aria-hidden="true">
            <div class="art-sheet"></div>
            <div class="art-account">
                <span class="art-avatar"><x-ojs-icon name="user" /></span>
                <span class="art-lines"></span>
                <span class="art-check"><x-ojs-icon name="check" /></span>
            </div>
            <span class="art-lock"><x-ojs-icon name="lock" /></span>
        </div>
        <span class="login-platform">Open Journal Systems</span>
    </aside>

    <main class="login-main">
        <div class="login-content">
            <h1>Masuk ke OJS Toolkit</h1>
            <p class="login-intro">Gunakan akun OJS yang memiliki izin untuk mengelola akun jurnal.</p>

            <form class="login-form" method="post" action="{{ route('login') }}">
                @csrf
                @if ($errors->any())
                    <p class="feedback feedback-error" role="alert">Gagal masuk. Periksa username, password, dan izin akses akun OJS Anda.</p>
                @endif

                <div class="field">
                    <label for="username">Username OJS</label>
                    <div class="field-control">
                        <x-ojs-icon name="user" />
                        <input id="username" name="username" value="{{ old('username') }}" autocomplete="username" autocapitalize="none" spellcheck="false" required>
                    </div>
                </div>

                <div class="field" x-data="{ visible: false }">
                    <label for="password">Password OJS</label>
                    <div class="field-control field-with-button">
                        <x-ojs-icon name="lock" />
                        <input id="password" type="password" :type="visible ? 'text' : 'password'" name="password" autocomplete="current-password" required>
                        <button class="field-toggle" type="button" aria-controls="password" @click="visible = !visible" x-text="visible ? 'Sembunyikan' : 'Lihat'" x-cloak>Lihat</button>
                    </div>
                </div>

                <button class="button primary login-submit" type="submit">Masuk <x-ojs-icon name="arrow" /></button>
            </form>
        </div>
    </main>
</body>
</html>
