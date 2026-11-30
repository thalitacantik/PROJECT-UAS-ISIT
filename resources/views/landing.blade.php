@extends('layouts.app')
@section('title', 'Beranda')

@section('body')
<nav class="nav">
    <div class="container">
        <a href="{{ route('landing') }}" class="logo">SEWA</a>
        <div class="nav-links">
            <a href="#cara-kerja">Cara kerja</a>
            <a href="#coba">Coba sekarang</a>
            <a href="#tingkat">Tingkat risiko</a>
            <a href="{{ route('privasi') }}">Privasi</a>
            <a href="#tanya-jawab">Tanya jawab</a>
        </div>
        <a href="{{ $waUrl }}" class="btn btn-primary">Buka di WhatsApp</a>
    </div>
</nav>

<main>
<div class="container hero">
    <div>
        <h1>Ragu sama pesan ini? Teruskan ke SEWA.</h1>
        <p class="lead">Dapatkan pendapat kedua dalam hitungan detik: tingkat risiko, alasannya, dan langkah aman berikutnya. Semua di WhatsApp, tanpa aplikasi baru.</p>
        <div class="btn-row">
            <a href="{{ $waUrl }}" class="btn btn-primary">Teruskan pesan sekarang</a>
            <a href="#coba" class="btn btn-ghost">Coba simulasi dulu</a>
        </div>
        <p class="muted">Hasil berupa perkiraan otomatis dan dapat keliru. Keputusan akhir tetap di tangan Anda.</p>
    </div>
    <div class="phone" aria-label="Contoh percakapan dengan SEWA">
        <div class="phone-head"><div class="avatar">S</div><div><strong>SEWA</strong><span>akun bisnis</span></div></div>
        <div class="chat-body">
            <div class="bubble out"><span class="fwd">↪ Diteruskan</span>Halo, ini Andi nomor baru. Bisa transfer Rp2 juta dulu? Nanti aku ganti.<span class="time">09.40 ✓✓</span></div>
            <div class="bubble in"><strong>Tingkat risiko: SEDANG</strong>
Mengaku kerabat dengan nomor baru dan meminta transfer.

Jangan membalas atau transfer. Hubungi kerabat lewat nomor lama.<span class="time">09.41</span></div>
        </div>
    </div>
</div>

<section class="section deep" id="cara-kerja">
    <div class="container">
        <h2>Cara kerja</h2>
        <p class="section-sub">Tiga langkah, tidak perlu daftar.</p>
        <div class="grid grid-3">
            <div class="card"><div class="step-num">1</div><h3>Teruskan pesan</h3><p>Tekan lama pesan yang mencurigakan, pilih Teruskan, lalu kirim ke nomor SEWA.</p></div>
            <div class="card"><div class="step-num">2</div><h3>SEWA menilai</h3><p>Model dan aturan memeriksa pola seperti permintaan OTP, tautan, desakan, dan hadiah.</p></div>
            <div class="card"><div class="step-num">3</div><h3>Terima balasan</h3><p>Anda mendapat tingkat risiko, alasan, dan saran tindakan dengan bahasa sehari-hari.</p></div>
        </div>
    </div>
</section>

<section class="section alt" id="coba">
    <div class="container">
        <h2>Coba sekarang</h2>
        <p class="section-sub">Tempel contoh pesan. Simulasi ini berjalan di peramban Anda dan tidak mengirim apa pun ke server.</p>
        <div class="grid grid-2">
            <div>
                <label for="sim-input" class="small muted">Isi pesan</label>
                <textarea id="sim-input" placeholder="Tempel pesan yang mencurigakan di sini" maxlength="4000"></textarea>
                <div class="btn-row">
                    <button class="btn btn-primary" id="sim-check" type="button">Periksa pesan</button>
                    <button class="btn btn-ghost" type="button" data-example="Selamat! Nomor Anda menang undian Rp50.000.000. Klik bit.ly/xxxx dan kirim kode OTP hari ini juga agar tidak hangus.">Contoh hadiah</button>
                    <button class="btn btn-ghost" type="button" data-example="Halo, ini Andi nomor baru. Bisa transfer Rp2 juta dulu? Nanti aku ganti.">Contoh kerabat</button>
                    <button class="btn btn-ghost" type="button" data-example="Nanti sore jadi kumpul kelompok di perpustakaan jam 4 ya, jangan lupa bawa laptop.">Contoh biasa</button>
                </div>
                <p class="small muted">Simulasi di peramban hanya memakai aturan indikator pada laporan. Penilaian lewat chat SEWA memakai model machine learning dan aturan sekaligus.</p>
            </div>
            <div class="card result" id="sim-result" aria-live="polite">
                <p>Hasil penilaian akan muncul di sini. Tempel pesan atau pilih salah satu contoh.</p>
            </div>
        </div>
    </div>
</section>

<section class="section deep" id="tingkat">
    <div class="container">
        <h2>Tiga tingkat risiko</h2>
        <p class="section-sub">SEWA tidak memberi label “penipuan” atau “aman”, karena bisa keliru dan tidak berhak menuduh siapa pun.</p>
        @php
            $fmt = fn ($v) => number_format($v, 2, ',', '');
        @endphp
        <div class="grid grid-3">
            <div class="card"><span class="badge low">RENDAH · skor &lt; {{ $fmt($thresholds['sedang']) }}</span><h3 style="margin-top:12px">Tetap waspada</h3><p>Periksa pengirim sebelum membuka tautan atau mengirim uang.</p></div>
            <div class="card"><span class="badge mid">SEDANG · {{ $fmt($thresholds['sedang']) }} sampai &lt; {{ $fmt($thresholds['tinggi']) }}</span><h3 style="margin-top:12px">Jangan balas dulu</h3><p>Jangan membalas atau membuka tautan. Hubungi pihak terkait lewat kanal resmi.</p></div>
            <div class="card"><span class="badge high">TINGGI · skor ≥ {{ $fmt($thresholds['tinggi']) }}</span><h3 style="margin-top:12px">Hentikan sekarang</h3><p>Jangan klik tautan atau kirim kode dan uang. Blokir dan laporkan nomor pengirim.</p></div>
        </div>
    </div>
</section>

<section class="section alt" id="privasi">
    <div class="container">
        <h2>Pesan Anda tidak kami simpan</h2>
        <p class="section-sub">Karena pesan yang diteruskan bisa memuat data orang lain, privasi kami rancang dari awal.</p>
        <div class="grid grid-3">
            <div class="card"><h3>Hanya di memori</h3><p>Isi pesan dibuang setelah balasan terkirim.</p></div>
            <div class="card"><h3>Data pribadi disamarkan</h3><p>Nomor, email, dan rekening diganti token sebelum dianalisis.</p></div>
            <div class="card"><h3>Hapus kapan saja</h3><p>Kirim HAPUS di chat untuk menghapus data Anda.</p></div>
        </div>
        <p style="margin-top:20px"><a href="{{ route('privasi') }}">Baca kebijakan privasi lengkap →</a></p>
    </div>
</section>

<section class="section deep" id="tanya-jawab">
    <div class="container" style="max-width:820px">
        <h2>Tanya jawab</h2>
        <details>
            <summary>Apakah SEWA pasti benar?</summary>
            <p>Tidak. SEWA memberi perkiraan otomatis berdasarkan pola yang umum dipakai penipu. Hasilnya bisa keliru, jadi keputusan akhir tetap di tangan Anda. Jika ragu, hubungi pihak terkait lewat kanal resmi.</p>
        </details>
        <details>
            <summary>Kenapa saya diminta setuju dulu?</summary>
            <p>Pesan yang Anda teruskan bisa berisi data pribadi orang lain. Sesuai UU Pelindungan Data Pribadi, kami menjelaskan dulu bagaimana pesan diproses dan baru menganalisis setelah Anda setuju. Anda boleh menolak.</p>
        </details>
        <details>
            <summary>Bisakah saya kirim tangkapan layar atau berkas?</summary>
            <p>Saat ini SEWA hanya membaca teks. Salin isi pesan dari tangkapan layar lalu kirim. Berkas .apk tidak dibuka, tetapi langsung diberi peringatan karena sering dipakai untuk mencuri data.</p>
        </details>
        <details>
            <summary>Bagaimana cara menghapus data saya?</summary>
            <p>Kirim kata HAPUS di chat SEWA. ID tersamar Anda dihapus dan status persetujuan kembali ke awal.</p>
        </details>
    </div>
</section>
</main>

<footer class="footer">
    <div class="container">SEWA · Proyek UTS Inovasi Sistem Informasi dan Teknologi · Kelompok 11 · Universitas Airlangga · <a href="{{ route('privasi') }}">Privasi</a></div>
</footer>
@endsection

@push('scripts')
<script>
    window.SEWA_CONFIG = {!! json_encode($simConfig, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!};
</script>
<script src="{{ asset('js/sewa-rules.js') }}"></script>
<script src="{{ asset('js/simulasi.js') }}"></script>
@endpush
