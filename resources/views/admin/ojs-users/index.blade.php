<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Kelola akun OJS</title>
<link rel="stylesheet" href="/admin.css">
<script src="/manager.js?v=3" defer></script><script src="/cdn.min.js" defer></script>
</head>
<body><main x-data="manager">
<header><strong>Pengelola Jurnal</strong><form method="post" action="/logout">@csrf<button class="secondary">Keluar</button></form></header>
<h1>Kelola akun OJS</h1><small>Cari akun untuk mereset password atau mengubah statusnya.</small>
<form class="search"><input name="q" autofocus minlength="2" maxlength="120" placeholder="Username, email, atau nama" aria-label="Cari akun" value="{{ $q }}"><button>Cari akun</button></form>
<p>{{ $errors->first() }}</p>
<section><h2>{{ $q === '' ? 'Daftar author' : 'Hasil pencarian akun' }}</h2>
<p>Halaman {{ $rows->currentPage() }} &middot; {{ count($rows) }} akun
@if($q !== '') &middot; <a href="/admin/ojs-users">Kembali ke daftar author</a>
@else &middot; ID terbaru dahulu. Cari untuk melihat akun dari semua peran yang diizinkan.
@endif</p>
<table><thead><tr>@foreach(['ID','Username','Email','Nama lengkap','Status','Login terakhir','Tindakan'] as $title)<th>{{ $title }}</th>@endforeach</tr></thead>
<tbody>@forelse($rows as $u)
<tr><td>{{ $u->user_id }}</td><td>{{ $u->username }}</td><td>{{ $u->email }}</td><td>{{ ($u->full_name??'') ?: '—' }}</td>
<td>{{ $u->disabled?'Disabled':'Aktif' }}</td><td>{{ $u->date_last_login??'—' }}</td>
<td data-account="{{ json_encode($u) }}"><button @click="openPanel($el,'reset')">Reset Password</button>
<button class="secondary" @click="openPanel($el,'status')">{{ $u->disabled?'Aktifkan':'Nonaktifkan' }}</button></td></tr>
@empty<tr><td colspan="7">Akun tidak ditemukan.</td></tr>@endforelse</tbody></table>
<nav style="display:flex;justify-content:space-between;margin-top:16px">
@if($rows->previousPageUrl())<a href="{{ $rows->previousPageUrl() }}">Sebelumnya</a>@endif
@if($rows->nextPageUrl())<a style="margin-left:auto" href="{{ $rows->nextPageUrl() }}">Berikutnya</a>@endif
</nav></section>
<dialog x-ref="panel" @cancel.prevent="closePanel()">
<h2 x-text="confirmed || (action==='reset'?'Reset Password':Number(user.disabled)?'Aktifkan akun':'Nonaktifkan akun')"></h2>
<p x-text="'#'+user.user_id+' · '+user.username+' · '+user.email"></p>
<div role="status" x-show="confirmed" style="background:#dcfce7;color:#14532d;padding:14px;border-radius:8px">
<b>Berhasil</b> &middot; Perubahan sudah diverifikasi di database OJS dan dicatat di riwayat.
<div x-show="action==='reset' && Number(user.disabled)">Akun masih nonaktif.</div>
</div>
<p role="alert" x-show="notice && !confirmed" style="background:#fff1e7;color:#872f09;padding:14px;font-weight:bold" x-text="notice"></p>
<form x-show="!confirmed && !uncertain"  @submit.prevent="save" autocomplete="off">
<template x-if="action==='reset'"><div>
<label>Password baru<input type="password" autocomplete="new-password" required minlength="8" maxlength="72" x-model="password" :type="visible?'text':'password'"></label>
<button type="button" @click="generate">Generate Password Acak</button>
<button type="button" class="secondary" @click="visible=!visible" x-text="visible?'Sembunyikan':'Tampilkan'"></button>
<label><input type="checkbox" x-model="force"> Wajibkan user ganti password saat login pertama</label>
</div></template>
<label x-text="action==='reset'?'Alasan / Catatan Reset':'Alasan perubahan status'" for="reason"></label>
<input id="reason" required minlength="3" maxlength="230" x-model="reason" placeholder="Permintaan author via WA">
<button :disabled="busy" x-text="busy ? 'Sedang menyimpan...' : 'Konfirmasi dan simpan'">Konfirmasi dan simpan</button>
</form>
<div x-show="result"><h3>Template Pesan Siap Kirim</h3><textarea readonly rows="7" x-ref="message" :value="result"></textarea><button @click="copy">Copy Pesan</button></div>
<p role="status" x-show="confirmed" x-text="notice"></p>
<button class="secondary" :disabled="busy" @click="closePanel">Tutup</button>
</dialog>
<section><h2>10 Riwayat Reset Terakhir</h2>
<p>Termasuk perubahan status akun · UTC</p>
<table><thead><tr>@foreach(['Waktu','Admin','Akun OJS','Tindakan','Alasan','Hasil'] as $title)<th>{{ $title }}</th>@endforeach</tr></thead>
<tbody>@forelse($logs as $log)<tr><td>{{ $log->created_at }}</td><td>{{ $log->operator }}</td>
<td>#{{ $log->ojs_user_id }} · {{ $log->ojs_username }}</td><td>{{ $log->action_type==='password_reset'?'Reset password':'Ubah status' }}</td><td>{{ $log->reason }}</td><td>@if($log->outcome==='success')<strong>Berhasil</strong>@else<b style="color:#92400e">Belum terkonfirmasi</b>@endif</td></tr>
@empty<tr><td colspan="6">Belum ada aktivitas.</td></tr>@endforelse</tbody></table></section>
</main></body></html>
