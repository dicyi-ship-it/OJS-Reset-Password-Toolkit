<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kelola akun OJS | OJS Toolkit</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon-i-tech.svg') }}">
    <link rel="stylesheet" href="{{ asset('admin.css') }}?v=12">
    <script src="{{ asset('manager.js') }}?v=3" defer></script>
    <script src="{{ asset('cdn.min.js') }}" defer></script>
</head>
<body class="admin" x-data="manager">
    <a class="skip-link" href="#main">Lewati ke konten</a>
    <header class="app-header">
        <div class="frame header-content">
            <a class="brand" href="{{ url('/admin/ojs-users') }}">
                <x-ojs-icon name="brand" />
                <span>OJS Toolkit</span>
            </a>
            <nav class="main-nav" aria-label="Navigasi utama">
                <a href="#accounts" aria-current="page"><x-ojs-icon name="users" /> Akun OJS</a>
                <a href="{{ route('admin.ojs-reviewers.index') }}"><x-ojs-icon name="mail" /> Apresiasi reviewer</a>
                <a href="#history"><x-ojs-icon name="history" /> Riwayat</a>
            </nav>
            <form method="post" action="{{ url('/logout') }}">
                @csrf
                <button class="button secondary" type="submit"><x-ojs-icon name="logout" /> Keluar</button>
            </form>
        </div>
    </header>

    <main id="main" class="frame workspace">
        <div class="page-heading review-heading">
            <div>
                <h1>Kelola akun OJS</h1>
                <p>Temukan akun, reset password, atau ubah status akses.</p>
            </div>
            <a class="button secondary" href="{{ route('admin.ojs-reviewers.index', ['smtp' => 1]) }}#uji-smtp"><x-ojs-icon name="mail" /> Uji SMTP</a>
        </div>

        <section id="accounts" class="panel" aria-labelledby="accounts-title">
            <div class="panel-heading">
                <div class="panel-title">
                    <span class="section-icon blue"><x-ojs-icon name="users" /></span>
                    <div>
                        <h2 id="accounts-title">{{ $q === '' ? 'Daftar author' : 'Hasil pencarian akun' }}</h2>
                        <p>{{ count($rows) }} akun di halaman ini</p>
                    </div>
                </div>
                <form class="search" role="search" action="{{ url('/admin/ojs-users') }}">
                    <div class="field-control">
                        <x-ojs-icon name="search" />
                        <input name="q" minlength="2" maxlength="120" placeholder="Username, email, atau nama" aria-label="Cari akun" value="{{ $q }}">
                    </div>
                    <button class="button primary" type="submit">Cari akun</button>
                </form>
            </div>
            @if ($errors->first('q') || $errors->first('page'))
                <p class="feedback feedback-error panel-feedback" role="alert">{{ $errors->first('q') ?: $errors->first('page') }}</p>
            @endif
            @if ($q !== '')
                <div class="panel-note"><a href="{{ url('/admin/ojs-users') }}">Kembali ke daftar author</a></div>
            @endif
            <div class="table-scroll" tabindex="0" role="region" aria-labelledby="accounts-title">
                <table>
                    <thead>
                        <tr>
                            @foreach (['ID', 'Username', 'Email', 'Nama lengkap', 'Status', 'Login terakhir', 'Tindakan'] as $title)
                                <th scope="col">{{ $title }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $u)
                            <tr>
                                <td class="table-meta">{{ $u->user_id }}</td>
                                <th class="row-name" scope="row">{{ $u->username }}</th>
                                <td>{{ $u->email }}</td>
                                <td>{{ ($u->full_name ?? '') ?: '—' }}</td>
                                <td><span class="status {{ $u->disabled ? 'status-muted' : 'status-success' }}">{{ $u->disabled ? 'Nonaktif' : 'Aktif' }}</span></td>
                                <td class="table-meta">{{ $u->date_last_login ?? '—' }}</td>
                                <td>
                                    <div class="row-actions" data-account="{{ json_encode($u) }}">
                                        <button class="button action-reset" type="button" @click="openPanel($el, 'reset')"><x-ojs-icon name="key" /> Reset password</button>
                                        <button class="button {{ $u->disabled ? 'action-enable' : 'action-disable' }}" type="button" @click="openPanel($el, 'status')">{{ $u->disabled ? 'Aktifkan' : 'Nonaktifkan' }}</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td class="empty" colspan="7">Akun tidak ditemukan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="panel-footer">
                <span>Halaman {{ $rows->currentPage() }}</span>
                @if ($rows->hasPages())
                    <nav class="pagination" aria-label="Halaman daftar akun">
                        @if ($rows->previousPageUrl())
                            <a class="button secondary" href="{{ $rows->previousPageUrl() }}">Sebelumnya</a>
                        @endif
                        @if ($rows->nextPageUrl())
                            <a class="button secondary" href="{{ $rows->nextPageUrl() }}">Berikutnya <x-ojs-icon name="arrow" /></a>
                        @endif
                    </nav>
                @endif
            </div>
        </section>

        <section id="history" class="panel" aria-labelledby="history-title">
            <div class="panel-heading">
                <div class="panel-title">
                    <span class="section-icon purple"><x-ojs-icon name="history" /></span>
                    <div>
                        <h2 id="history-title">Riwayat aktivitas</h2>
                        <p>10 tindakan terakhir · UTC</p>
                    </div>
                </div>
            </div>
            <div class="table-scroll" tabindex="0" role="region" aria-labelledby="history-title">
                <table>
                    <thead>
                        <tr>
                            @foreach (['Waktu', 'Admin', 'Akun OJS', 'Tindakan', 'Alasan', 'Hasil'] as $title)
                                <th scope="col">{{ $title }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($logs as $log)
                            <tr>
                                <td class="table-meta">{{ $log->created_at }}</td>
                                <td>{{ $log->operator }}</td>
                                <th class="row-name" scope="row">#{{ $log->ojs_user_id }} · {{ $log->ojs_username }}</th>
                                <td>{{ $log->action_type === 'password_reset' ? 'Reset password' : 'Ubah status' }}</td>
                                <td>{{ $log->reason }}</td>
                                <td>
                                    <span class="status {{ $log->outcome === 'success' ? 'status-success' : 'status-warning' }}">
                                        {{ $log->outcome === 'success' ? 'Berhasil' : 'Belum terkonfirmasi' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td class="empty" colspan="6">Belum ada aktivitas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <dialog class="action-dialog" x-ref="panel" @cancel.prevent="closePanel()" aria-labelledby="dialog-title" aria-describedby="dialog-account">
            <div class="dialog-heading">
                <h2 id="dialog-title" x-text="confirmed || (action === 'reset' ? 'Reset password' : Number(user.disabled) ? 'Aktifkan akun' : 'Nonaktifkan akun')"></h2>
                <p id="dialog-account" x-text="'#' + user.user_id + ' · ' + user.username + ' · ' + user.email"></p>
            </div>

            <div class="feedback feedback-success" role="status" x-show="confirmed">
                Perubahan sudah diverifikasi di database OJS dan dicatat di riwayat.
                <div x-show="action === 'reset' && Number(user.disabled)">Akun masih nonaktif.</div>
            </div>
            <p class="feedback feedback-error" role="alert" x-show="notice && !confirmed" x-text="notice"></p>

            <form class="dialog-form" x-show="!confirmed && !uncertain" @submit.prevent="save" autocomplete="off">
                <template x-if="action === 'reset'">
                    <div class="field">
                        <label for="new-password">Password baru</label>
                        <input id="new-password" type="password" autocomplete="new-password" required minlength="8" maxlength="72" x-model="password" :type="visible ? 'text' : 'password'">
                        <div class="dialog-actions">
                            <button class="button action-reset" type="button" @click="generate"><x-ojs-icon name="key" /> Buat password acak</button>
                            <button class="button secondary" type="button" aria-controls="new-password" @click="visible = !visible" x-text="visible ? 'Sembunyikan' : 'Tampilkan'"></button>
                        </div>
                        <label class="checkbox"><input type="checkbox" x-model="force"> Wajib ganti password saat login pertama</label>
                    </div>
                </template>
                <div class="field">
                    <label for="reason" x-text="action === 'reset' ? 'Alasan reset password' : 'Alasan perubahan status'"></label>
                    <input id="reason" required minlength="3" maxlength="230" x-model="reason">
                </div>
                <button class="button primary" type="submit" :disabled="busy" x-text="busy ? 'Sedang menyimpan…' : 'Konfirmasi dan simpan'">Konfirmasi dan simpan</button>
            </form>

            <div class="field" x-show="result">
                <label for="message">Template pesan siap kirim</label>
                <textarea id="message" readonly rows="7" x-ref="message" :value="result"></textarea>
                <button class="button action-reset" type="button" @click="copy">Salin pesan</button>
            </div>
            <p role="status" x-show="confirmed && notice" x-text="notice"></p>
            <div class="dialog-footer">
                <button class="button secondary" type="button" :disabled="busy" @click="closePanel">Tutup</button>
            </div>
        </dialog>
    </main>
</body>
</html>
