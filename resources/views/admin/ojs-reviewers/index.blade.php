<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Apresiasi reviewer | OJS Toolkit</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon-i-tech.svg') }}">
    <link rel="stylesheet" href="{{ asset('admin.css') }}?v=12">
    <script src="{{ asset('reviewers.js') }}?v=2" defer></script>
    <script src="{{ asset('cdn.min.js') }}" defer></script>
</head>
<body class="admin" x-data="reviewerAcknowledgment">
    <a class="skip-link" href="#main">Lewati ke konten</a>
    <header class="app-header">
        <div class="frame header-content">
            <a class="brand" href="{{ url('/admin/ojs-users') }}"><x-ojs-icon name="brand" /> OJS Toolkit</a>
            <nav class="main-nav" aria-label="Navigasi utama">
                <a href="{{ url('/admin/ojs-users') }}"><x-ojs-icon name="users" /> Akun OJS</a>
                <a href="{{ route('admin.ojs-reviewers.index') }}" aria-current="page"><x-ojs-icon name="mail" /> Apresiasi reviewer</a>
                <a href="#history"><x-ojs-icon name="history" /> Riwayat</a>
            </nav>
            <form method="post" action="{{ url('/logout') }}">
                @csrf
                <button class="button secondary" type="submit"><x-ojs-icon name="logout" /> Keluar</button>
            </form>
        </div>
    </header>

    <main class="frame workspace" id="main">
        <div class="page-heading review-heading">
            <div>
                <h1>Apresiasi reviewer</h1>
                <p>Pengirim <strong>{{ config('mail.from.address') }}</strong></p>
            </div>
            <x-ojs-smtp-test :sample="$smtpSample" />
        </div>
        @if (session('smtp_status'))
            <p class="feedback feedback-success review-feedback" role="status">{{ session('smtp_status') }}</p>
        @endif
        @foreach (['tab', 'q', 'per_page', 'page'] as $filter)
            @error($filter)
                <p class="feedback feedback-error review-feedback" role="alert">{{ $message }}</p>
            @enderror
        @endforeach

        <dl class="review-metrics">
            @foreach (['pending' => ['Belum diapresiasi', 'warning', 'history'], 'acknowledged' => ['Sudah diapresiasi', 'success', 'check'], 'sent_today' => ['Terkirim via portal hari ini', 'blue', 'mail']] as $key => [$label, $color, $icon])
                <div class="panel metric">
                    <span class="section-icon {{ $color }}"><x-ojs-icon :name="$icon" /></span>
                    <div><dt>{{ $label }}</dt><dd>{{ number_format($counts[$key], 0, ',', '.') }}</dd></div>
                </div>
            @endforeach
        </dl>

        <section class="panel" aria-labelledby="review-title">
            <div class="panel-heading">
                <div class="panel-title">
                    <span class="section-icon blue"><x-ojs-icon name="users" /></span>
                    <div><h2 id="review-title">Review selesai</h2><p x-ref="reviewCount">{{ $rows->total() }} hasil</p></div>
                </div>
                <form class="review-search" role="search" action="{{ route('admin.ojs-reviewers.index') }}" x-ref="reviewSearch" @submit.prevent="filterReviews()" @input.debounce.450ms="filterReviews()">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    <div class="field-control search">
                        <x-ojs-icon name="search" />
                        <input name="q" maxlength="120" placeholder="Reviewer, judul, atau ID naskah" aria-label="Cari review" value="{{ $q }}">
                    </div>
                    <select class="review-select" name="per_page" aria-label="Hasil per halaman">
                        @foreach ([10, 20, 50] as $size)
                            <option value="{{ $size }}" @selected($perPage == $size)>{{ $size }} / halaman</option>
                        @endforeach
                    </select>
                    <button class="button primary" type="submit">Cari</button>
                </form>
            </div>
            <p class="review-search-status" role="status" x-text="searchStatus"></p>
            <div x-ref="reviewResults">
            <nav class="review-tabs" aria-label="Filter status apresiasi">
                @foreach (['pending' => 'Belum diapresiasi', 'acknowledged' => 'Sudah diapresiasi'] as $key => $label)
                    <a href="{{ route('admin.ojs-reviewers.index', ['tab' => $key, 'q' => $q, 'per_page' => $perPage]) }}" @if ($tab === $key) aria-current="page" @endif>
                        {{ $label }}
                        <span class="status {{ $key === 'pending' ? 'status-warning' : 'status-success' }}">{{ $counts[$key] }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="table-scroll" tabindex="0" role="region" aria-labelledby="review-title">
                <table>
                    <thead>
                        <tr>
                            @foreach (['Review', 'Reviewer', 'Naskah & jurnal', 'Selesai review', 'Status apresiasi', 'Tindakan'] as $column)
                                <th scope="col">{{ $column }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $review)
                            <tr>
                                <td class="table-meta">#{{ $review->review_id }}<small>Round {{ $review->round }}</small></td>
                                <th scope="row" class="row-name">{{ $review->reviewer_name }}<small>{{ $review->reviewer_email }}</small></th>
                                <td>{{ $review->submission_title }}<small>#{{ $review->submission_id }} · {{ $review->journal_name }}</small></td>
                                <td class="table-meta">{{ $review->date_completed }}</td>
                                <td>
                                    <span class="status {{ $review->date_acknowledged ? 'status-success' : 'status-warning' }}">
                                        {{ $review->date_acknowledged ? 'Sudah diapresiasi' : 'Belum diapresiasi' }}
                                    </span>
                                    @if ($review->date_acknowledged)
                                        <small>{{ $review->date_acknowledged }}</small>
                                    @endif
                                </td>
                                <td>
                                    <button type="button" class="button {{ $review->date_acknowledged ? 'secondary' : 'action-reset' }}"
                                        data-preview-url="{{ route('admin.ojs-reviewers.preview', ['reviewId' => $review->review_id], false) }}"
                                        data-send-url="{{ route('admin.ojs-reviewers.send', ['reviewId' => $review->review_id], false) }}"
                                        @click="openReviewerPreview($el)" x-cloak>
                                        <x-ojs-icon name="mail" /> {{ $review->date_acknowledged ? 'Kirim ulang' : 'Preview & kirim' }}
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr><td class="empty" colspan="6">Tidak ada review untuk filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="panel-footer">
                <span>Halaman {{ $rows->currentPage() }} dari {{ $rows->lastPage() }}</span>
                @if ($rows->hasPages())
                    <nav class="pagination" aria-label="Halaman daftar review">
                        @if ($rows->previousPageUrl())
                            <a class="button secondary" href="{{ $rows->previousPageUrl() }}">Sebelumnya</a>
                        @endif
                        @if ($rows->nextPageUrl())
                            <a class="button secondary" href="{{ $rows->nextPageUrl() }}">Berikutnya <x-ojs-icon name="arrow" /></a>
                        @endif
                    </nav>
                @endif
            </div>
            </div>
        </section>

        <section id="history" class="panel" aria-labelledby="review-history-title">
            <div class="panel-heading">
                <div class="panel-title">
                    <span class="section-icon purple"><x-ojs-icon name="history" /></span>
                    <div><h2 id="review-history-title">10 Riwayat Pengiriman Terakhir</h2><p>Waktu audit · {{ config('app.timezone') }}</p></div>
                </div>
            </div>
            <div class="table-scroll" tabindex="0" role="region" aria-labelledby="review-history-title">
                <table>
                    <thead><tr>
                        @foreach (['Waktu', 'Admin', 'Reviewer & email', 'Naskah', 'Status'] as $column)
                            <th scope="col">{{ $column }}</th>
                        @endforeach
                    </tr></thead>
                    <tbody>
                        @forelse ($logs as $log)
                            <tr>
                                <td class="table-meta">{{ $log->sent_at ?? $log->created_at }}</td>
                                <td>{{ $log->operator }}</td>
                                <th scope="row" class="row-name">{{ $log->reviewer_name }}<small>{{ $log->reviewer_email }}</small></th>
                                <td>{{ $log->submission_title }}</td>
                                <td>
                                    @if ($log->status === 'sent' && $log->synced_at)
                                        <span class="status status-success">Terkirim</span>
                                    @elseif ($log->status === 'failed')
                                        <span class="status status-warning">Gagal</span>
                                        <details><summary>Detail</summary>{{ $log->error_message }}</details>
                                    @else
                                        <span class="status status-warning">{{ $log->status === 'sent' ? 'Terkirim · OJS belum terkonfirmasi' : 'Pengiriman belum terkonfirmasi' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td class="empty" colspan="5">Belum ada riwayat pengiriman.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <dialog class="action-dialog reviewer-dialog" x-ref="previewDialog" @cancel.prevent="close()" aria-labelledby="preview-title">
            <div class="dialog-heading"><h2 id="preview-title">Preview email reviewer</h2></div>
            <p x-show="loading" role="status">Memuat preview…</p>
            <p class="feedback feedback-error" x-show="error" x-text="error" role="alert"></p>
            <p class="feedback feedback-success" x-show="sent" x-text="message" role="status"></p>

            <template x-if="preview && !sent">
                <form class="dialog-form" @submit.prevent="send()">
                    <dl class="mail-metadata">
                        <dt>Kepada</dt><dd x-text="preview.to"></dd>
                        <dt>Dari</dt><dd x-text="preview.from"></dd>
                        <template x-if="preview.cc.length"><div><dt>CC</dt><dd x-text="preview.cc.join(', ')"></dd></div></template>
                        <template x-if="preview.reply_to"><div><dt>Balas ke</dt><dd x-text="preview.reply_to"></dd></div></template>
                        <dt>Subjek</dt><dd x-text="preview.subject"></dd>
                        <dt>Naskah</dt><dd x-text="preview.title"></dd>
                    </dl>

                    <iframe class="mail-preview" title="Isi email untuk reviewer" sandbox referrerpolicy="no-referrer" :srcdoc="preview.html"></iframe>

                    <div class="field">
                        <label for="reviewer-note">Catatan tambahan untuk reviewer</label>
                        <textarea id="reviewer-note" rows="3" maxlength="1000" x-model="note" :disabled="sending || attempted"></textarea>
                        <button class="button secondary" type="button" @click="load()" :disabled="loading || sending || attempted || note === previewedNote">Perbarui preview</button>
                    </div>
                    <p class="feedback feedback-error" x-show="preview.blocked">Pengiriman sebelumnya belum terkonfirmasi. Periksa riwayat sebelum mengirim lagi.</p>
                    <p class="feedback feedback-error" x-show="!preview.valid_email">Alamat email reviewer tidak valid.</p>
                    <p class="feedback feedback-error" x-show="!preview.smtp_ready">SMTP belum siap untuk pengiriman.</p>
                    <label class="checkbox" x-show="preview.ack_date">
                        <input type="checkbox" x-model="confirmed" :disabled="sending || attempted">
                        Saya mengonfirmasi pengiriman ulang karena apresiasi sudah dicatat di OJS.
                    </label>
                    <button class="button primary" type="submit" :disabled="!canSend" x-text="sending ? 'Mengirim email…' : 'Kirim email & tandai selesai'"></button>
                </form>
            </template>
            <div class="dialog-footer">
                <button class="button secondary" type="button" :disabled="loading || sending" @click="close()">Tutup</button>
            </div>
        </dialog>
    </main>
</body>
</html>
