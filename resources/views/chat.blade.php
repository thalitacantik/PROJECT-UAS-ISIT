@extends('layouts.app')
@section('title', 'Simulator chat')

@push('head')
<style>
    .sim-wrap{max-width:1080px;margin:0 auto;padding:32px 20px;display:grid;grid-template-columns:420px 1fr;gap:32px;align-items:start}
    @media(max-width:900px){.sim-wrap{grid-template-columns:1fr}}
    .phone{height:min(760px,calc(100vh - 120px));display:flex;flex-direction:column}
    .chat-body{flex:1;overflow-y:auto}
    .composer{display:flex;gap:8px;padding:10px;border-top:1px solid var(--line);background:var(--card)}
    .composer input{flex:1;border-radius:999px;padding:10px 16px}
    .composer button{border-radius:999px}
    .tools{display:flex;flex-direction:column;gap:10px}
    .tools .btn{justify-content:flex-start}
    .day{align-self:center;font-size:.75rem;color:var(--muted);background:var(--card);padding:2px 10px;border-radius:6px}
</style>
@endpush

@section('body')
<nav class="nav">
    <div class="container">
        <a href="{{ route('landing') }}" class="logo">SEWA</a>
        <span class="muted small">Simulator WhatsApp (lokal)</span>
    </div>
</nav>

<div class="sim-wrap">
    <div class="phone">
        <div class="phone-head"><div class="avatar">S</div><div><strong>SEWA</strong><span>akun bisnis</span></div></div>
        <div class="chat-body" id="chat" aria-live="polite"><span class="day">Hari ini</span></div>
        <form class="composer" id="composer" autocomplete="off">
            <input type="text" id="msg" placeholder="Ketik pesan" maxlength="4000" aria-label="Ketik pesan">
            <button class="btn btn-primary" type="submit">Kirim</button>
        </form>
    </div>

    <div>
        <h2>Coba alur SEWA</h2>
        <p class="muted">Halaman ini meniru chat WhatsApp dengan nomor bisnis SEWA. Pesan diproses oleh server Laravel memakai alur yang sama dengan webhook WhatsApp: persetujuan, penyamaran, penilaian, lalu balasan. Isi pesan tidak disimpan, hanya metadata anonim yang tampil di dashboard.</p>
        <div class="tools">
            <button class="btn btn-ghost" data-send="Halo">Sapa SEWA ("Halo")</button>
            <button class="btn btn-ghost" data-fwd="Selamat! Nomor Anda menang undian Rp50.000.000. Klik bit.ly/xxxx dan kirim kode OTP hari ini juga agar tidak hangus.">Teruskan contoh pesan undian + OTP</button>
            <button class="btn btn-ghost" data-fwd="Halo, ini Andi nomor baru. Bisa transfer Rp2 juta dulu? Nanti aku ganti.">Teruskan contoh pesan kerabat</button>
            <button class="btn btn-ghost" data-fwd="Dibuka lowongan kerja online paruh waktu, gaji harian Rp300rb, cukup like dan subscribe. Hubungi 081234567890.">Teruskan contoh lowongan kerja</button>
            <button class="btn btn-ghost" data-image>Kirim tangkapan layar</button>
            <button class="btn btn-ghost" data-file="resi_paket_anda.apk">Kirim berkas resi_paket_anda.apk</button>
            <button class="btn btn-ghost" data-send="BANTUAN">Kirim BANTUAN</button>
            <button class="btn btn-ghost" data-send="HAPUS">Kirim HAPUS</button>
            <button class="btn btn-ghost" id="reset">Mulai sebagai nomor baru</button>
        </div>
        <p class="small muted" style="margin-top:16px">Batas laju: maksimal {{ config('sewa.rate_limit.max') }} pesan per {{ intdiv(config('sewa.rate_limit.seconds'), 60) }} menit per pengguna. Kirim banyak pesan berturut-turut untuk melihat pesan pembatasan.</p>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/chat.js') }}"></script>
@endpush
