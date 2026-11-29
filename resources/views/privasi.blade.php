@extends('layouts.app')
@section('title', 'Privasi & hak data')

@section('body')
<nav class="nav">
    <div class="container">
        <a href="{{ route('landing') }}" class="logo" title="Kembali ke beranda">SEWA</a>
        <span class="muted small">Privasi &amp; hak data</span>
    </div>
</nav>

<main>
<section class="section">
    <div class="container">
        <h1>Apa yang terjadi pada pesan Anda</h1>
        <p class="section-sub" style="max-width:720px">Halaman ini menjelaskan data apa yang kami pakai, berapa lama, dan bagaimana Anda bisa menghapusnya.</p>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Jenis data</th><th>Disimpan?</th><th>Perlakuan</th></tr></thead>
                <tbody>
                    <tr><td>Isi pesan yang diteruskan</td><td><span class="badge low">Tidak</span></td><td>Diproses di memori, disamarkan sebelum masuk model, dibuang setelah balasan terkirim.</td></tr>
                    <tr><td>Nomor telepon Anda</td><td><span class="badge mid">Hanya ID tersamar</span></td><td>Dipakai untuk membalas dan membatasi laju. Dihapus saat Anda mengirim HAPUS.</td></tr>
                    <tr><td>Data pribadi di isi pesan</td><td><span class="badge low">Tidak</span></td><td>Nomor, email, dan rekening diganti token sebelum analisis.</td></tr>
                    <tr><td>Hasil analisis</td><td><span class="badge mid">Ya, anonim</span></td><td>Disimpan sebagai metadata anonim (waktu, tingkat risiko, versi model) untuk memantau kinerja.</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</section>

<section class="section alt">
    <div class="container">
        <h2>Lima janji rancangan kami</h2>
        <p class="section-sub">Berdasarkan prinsip UU PDP Pasal 16 ayat (2) dan SE Menkominfo No. 9 Tahun 2023.</p>
        <div class="grid grid-3">
            <div class="card"><h3>Persetujuan di awal</h3><p>Tidak ada pesan diproses sebelum Anda setuju.</p></div>
            <div class="card"><h3>Data secukupnya</h3><p>Kami hanya memakai yang dibutuhkan untuk menilai.</p></div>
            <div class="card"><h3>Isi pesan tidak disimpan</h3><p>Hanya ada di memori selama analisis.</p></div>
            <div class="card"><h3>Hapus lewat HAPUS</h3><p>Kirim satu kata, data Anda kami hapus.</p></div>
            <div class="card"><h3>Nomor diamankan</h3><p>Nomor Anda diganti ID tersamar sebelum disimpan.</p></div>
            <div class="card highlight"><h3>Punya pertanyaan?</h3><p>Kirim BANTUAN di chat SEWA, atau hubungi penanggung jawab data di <a href="mailto:privasi@sewa.test">privasi@sewa.test</a>.</p></div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <h2>Orang yang pesannya Anda teruskan</h2>
        <p class="section-sub" style="max-width:760px">Pengirim pesan tidak ikut memberi persetujuan. Karena itu kami menyamarkan datanya dan tidak menyimpan isinya. Teruskan hanya pesan yang benar-benar Anda terima.</p>
        <a href="{{ $waUrl }}" class="btn btn-primary">Saya mengerti, lanjut ke WhatsApp</a>
    </div>
</section>
</main>

<footer class="footer">
    <div class="container">SEWA · Pemilik produk · Penanggung jawab data · Pengelola model · Pengelola keamanan · <a href="{{ route('landing') }}">Beranda</a></div>
</footer>
@endsection
