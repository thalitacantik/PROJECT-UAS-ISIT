@extends('layouts.app')
@section('title', 'Dashboard pengelola')

@push('head')
<style>
    .admin{display:grid;grid-template-columns:240px 1fr;min-height:100vh}
    .side{background:var(--bg-alt);border-right:1px solid var(--line);padding:20px 16px;position:sticky;top:0;height:100vh;display:flex;flex-direction:column}
    .side nav a{display:block;padding:10px 14px;border-radius:8px;color:var(--muted);text-decoration:none;margin-bottom:4px;font-size:.95rem}
    .side nav a:hover,.side nav a.active{background:var(--accent-soft);color:var(--accent)}
    .side form{margin-top:auto}
    .main{padding:28px 32px;max-width:1180px}
    .stat{padding:18px 22px} .stat .v{font:800 2rem var(--font-head);margin:4px 0} .stat .l{font-size:.85rem;color:var(--muted)}
    .grid-4{grid-template-columns:repeat(4,1fr)}
    .chart{display:flex;align-items:flex-end;gap:12px;height:190px;padding-top:8px}
    .col{flex:1;display:flex;flex-direction:column;align-items:center;height:100%;justify-content:flex-end}
    .stack{width:100%;display:flex;flex-direction:column-reverse;border-radius:4px;overflow:hidden;cursor:default}
    .stack span{display:block}
    .col small{margin-top:6px;color:var(--muted);font-size:.75rem}
    .legend{display:flex;flex-wrap:wrap;gap:6px 16px;font-size:.8rem;color:var(--muted);margin-top:12px}
    .legend span{white-space:nowrap} .legend i{display:inline-block;width:10px;height:10px;border-radius:2px;margin-right:6px}
    .ind{display:grid;grid-template-columns:110px 1fr 46px;align-items:center;gap:12px;margin:8px 0;font-size:.92rem}
    .bar{height:8px;background:var(--bg-deep);border-radius:99px;overflow:hidden} .bar span{display:block;height:100%;background:var(--accent);border-radius:99px}
    .ind .crit{font-size:.65rem;color:var(--high);margin-left:4px}
    .slider{margin:14px 0}
    .slider .top{display:flex;justify-content:space-between;font-weight:600;font-size:.92rem}
    input[type=range]{-webkit-appearance:none;appearance:none;width:100%;height:8px;border-radius:99px;margin:10px 0 2px;cursor:pointer;
        background:linear-gradient(to right,var(--accent) 0%,var(--accent) var(--fill,50%),var(--bg-deep) var(--fill,50%),var(--bg-deep) 100%)}
    input[type=range]::-webkit-slider-thumb{-webkit-appearance:none;width:20px;height:20px;border-radius:50%;background:#fff;border:3px solid var(--accent);box-shadow:0 1px 4px rgba(0,0,0,.4)}
    input[type=range]::-moz-range-thumb{width:16px;height:16px;border-radius:50%;background:#fff;border:3px solid var(--accent)}
    .switch{display:flex;align-items:center;gap:10px;margin:16px 0;font-size:.92rem}
    @media(max-width:1000px){.admin{grid-template-columns:1fr}.side{position:static;height:auto}.grid-4{grid-template-columns:1fr 1fr}}
    section.block{scroll-margin-top:20px}
</style>
@endpush

@section('body')
@php
    $f = fn ($v, $d = 2) => number_format((float) $v, $d, ',', '.');
@endphp
<div class="admin">
    <aside class="side">
        <a href="{{ route('landing') }}" class="logo" style="padding:0 14px 18px">SEWA</a>
        <nav id="side-nav">
            <a href="#ringkasan" class="active">Ringkasan</a>
            <a href="#kinerja">Kinerja model</a>
            <a href="#aturan">Aturan &amp; ambang</a>
            <a href="#log">Log metadata</a>
            <a href="#risiko">Risiko &amp; mitigasi</a>
            <a href="#terhapus">Pengguna terhapus</a>
        </nav>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <p class="small muted" style="padding:0 14px;margin:0 0 6px">{{ auth()->user()->name }}</p>
            <button class="btn btn-ghost" style="width:100%">Keluar</button>
        </form>
    </aside>

    <main class="main">
        <section class="block" id="ringkasan">
            <h1 style="font-size:2rem">Ringkasan hari ini</h1>
            <p class="muted small">Hanya metadata anonim. Isi pesan tidak pernah tampil di sini. Data contoh berasal dari seeder ilustrasi.</p>

            <div class="grid grid-4" style="margin:20px 0">
                <div class="card stat"><div class="l">Pesan dianalisis</div><div class="v">{{ $f($stats['count'], 0) }}</div>
                    <div class="l">@if (is_null($stats['change'])) belum ada data kemarin @else {{ $stats['change'] >= 0 ? '+' : '' }}{{ $stats['change'] }}% dari kemarin di jam yang sama @endif</div></div>
                <div class="card stat"><div class="l">Tingkat TINGGI</div><div class="v">{{ $stats['highPct'] }}%</div><div class="l">{{ $stats['high'] }} pesan</div></div>
                <div class="card stat"><div class="l">Waktu balas rata-rata</div><div class="v">{{ $f($stats['avgSec'], 1) }} dtk</div><div class="l">target &lt; 5 dtk</div></div>
                <div class="card stat"><div class="l">Permintaan HAPUS</div><div class="v">{{ $stats['deleteToday'] }}</div><div class="l">semua selesai otomatis</div></div>
            </div>

            <div class="grid grid-2">
                <div class="card">
                    <h3>Pesan per tingkat risiko, 7 hari</h3>
                    <div class="chart">
                        @foreach ($days as $d)
                            @php
                                $tot = $d['RENDAH'] + $d['SEDANG'] + $d['TINGGI'];
                            @endphp
                            <div class="col">
                                <div class="stack" style="height:{{ $tot / $maxDay * 100 }}%" title="{{ $d['label'] }} {{ $d['date'] }}: {{ $tot }} pesan (rendah {{ $d['RENDAH'] }}, sedang {{ $d['SEDANG'] }}, tinggi {{ $d['TINGGI'] }})">
                                    @foreach (['RENDAH' => 'var(--low)', 'SEDANG' => 'var(--mid)', 'TINGGI' => 'var(--high)'] as $lv => $color)
                                        <span style="height:{{ $tot ? $d[$lv] / $tot * 100 : 0 }}%;background:{{ $color }}"></span>
                                    @endforeach
                                </div>
                                <small>{{ $d['label'] }}</small>
                            </div>
                        @endforeach
                    </div>
                    <div class="legend"><span><i style="background:var(--low)"></i>Rendah</span><span><i style="background:var(--mid)"></i>Sedang</span><span><i style="background:var(--high)"></i>Tinggi</span><span>Arahkan kursor ke batang untuk angka.</span></div>
                </div>
                <div class="card">
                    <h3>Indikator paling sering muncul</h3>
                    <p class="small muted" style="margin:0 0 6px">Persentase dari {{ $f($riskyTotal, 0) }} pesan SEDANG dan TINGGI, 7 hari.</p>
                    @foreach ($indicators as $key => $n)
                        @php
                            $pct = round($n / $riskyTotal * 100);
                        @endphp
                        <div class="ind"><span>{{ $rules[$key]['label'] }}@if ($rules[$key]['critical'])<span class="crit">KRITIS</span>@endif</span>
                            <div class="bar"><span style="width:{{ $pct }}%"></span></div><span style="text-align:right">{{ $pct }}%</span></div>
                    @endforeach
                </div>
            </div>
        </section>

        <div class="grid grid-2" style="margin-top:18px">
            <section class="card block" id="aturan">
                <h3>Ambang &amp; bobot</h3>
                @if (session('status'))<div class="alert ok">{{ session('status') }}</div>@endif
                @if ($errors->any())<div class="alert err">{{ $errors->first() }}</div>@endif
                <form method="POST" action="{{ route('admin.config') }}" id="config-form">
                    @csrf
                    @foreach ([
                        'threshold_sedang' => ['Batas SEDANG', 0.05, 0.95],
                        'threshold_tinggi' => ['Batas TINGGI', 0.10, 1.00],
                        'model_weight' => ['Bobot model (P)', 0, 1],
                    ] as $name => [$label, $min, $max])
                        <div class="slider">
                            <label class="top" for="{{ $name }}"><span>{{ $label }}</span><output data-for="{{ $name }}">{{ $f(old($name, $settings[$name])) }}</output></label>
                            <input type="range" id="{{ $name }}" name="{{ $name }}" min="{{ $min }}" max="{{ $max }}" step="0.01" value="{{ old($name, $settings[$name]) }}">
                        </div>
                    @endforeach
                    <p class="small muted" style="margin:0">Bobot aturan (A) = <strong id="weight-a">{{ $f(1 - $settings['model_weight']) }}</strong>. Rumus: S = P × bobot model + A × bobot aturan.</p>
                    <p class="small" id="slider-warning" style="color:var(--high);display:none;margin:6px 0 0">Batas TINGGI harus lebih besar dari batas SEDANG.</p>
                    <label class="switch"><input type="checkbox" name="use_model" value="1" @checked($settings['use_model']) @disabled(! $modelAvailable)>
                        Pakai model ML dalam penilaian @unless ($modelAvailable)<span class="muted small">(model belum dilatih, jalankan ml/train.py)</span>@endunless</label>
                    <button class="btn btn-primary" id="save-config">Simpan konfigurasi</button>
                </form>
                <p class="small muted" style="margin:10px 0 4px">Perubahan dicatat dengan nama pengelola model dan waktunya.</p>
                @if ($changes->count())
                    <div class="table-wrap"><table class="small">
                        @foreach ($changes as $c)
                            <tr><td>{{ $c->created_at->format('d/m H.i') }}</td><td>{{ $c->user_name }}</td><td>{{ str_replace('_', ' ', $c->setting) }}</td><td>{{ $c->old_value }} → {{ $c->new_value }}</td></tr>
                        @endforeach
                    </table></div>
                @endif
            </section>

            <section class="card block" id="kinerja">
                <h3>Versi model</h3>
                <div class="table-wrap"><table>
                    <thead><tr><th>Versi</th><th>Presisi</th><th>Recall</th><th>F1</th><th>Status</th></tr></thead>
                    <tbody>
                        <tr><td>v0.1 (aturan indikator)</td><td>–</td><td>–</td><td>–</td><td><span class="badge {{ $settings['use_model'] ? 'neutral' : 'low' }}">{{ $settings['use_model'] ? 'Cadangan' : 'Aktif' }}</span></td></tr>
                        @if ($metrics)
                            @php
                                $lr = $metrics['hasil']['Regresi Logistik'];
                            @endphp
                            <tr><td>{{ $metrics['version'] }} (SMS Spam Collection, Inggris)</td><td>{{ $f($lr['presisi']) }}</td><td>{{ $f($lr['recall']) }}</td><td>{{ $f($lr['f1']) }}</td>
                                <td><span class="badge {{ $settings['use_model'] ? 'low' : 'mid' }}">{{ $settings['use_model'] ? 'Aktif' : 'Terlatih, nonaktif' }}</span></td></tr>
                        @endif
                        <tr><td>v1.0 (Spam Dataset Indonesia)</td><td>–</td><td>–</td><td>belum ada</td><td><span class="badge neutral">Menunggu pelatihan</span></td></tr>
                    </tbody>
                </table></div>
                @if ($metrics)
                    <p class="small muted" style="margin-top:12px">Perbandingan algoritma pada {{ $f($metrics['data_uji'], 0) }} data uji (setelah buang duplikat, {{ $f($metrics['baris_setelah_dedup'], 0) }} dari {{ $f($metrics['baris_awal'], 0) }} baris):</p>
                    <div class="table-wrap"><table class="small">
                        <thead><tr><th>Algoritma</th><th>Presisi</th><th>Recall</th><th>F1</th></tr></thead>
                        @foreach ($metrics['hasil'] as $name => $m)
                            <tr><td>{{ $name }}</td><td>{{ $f($m['presisi']) }}</td><td>{{ $f($m['recall']) }}</td><td>{{ $f($m['f1']) }}</td></tr>
                        @endforeach
                    </table></div>
                @endif
                <p class="small muted" style="margin-top:10px">Target awal presisi, recall, dan F1 kelas berisiko minimal 0,90. Model v0.2 dilatih pada SMS berbahasa Inggris sehingga belum cocok untuk pesan Indonesia; karena itu nonaktif secara bawaan.</p>
            </section>
        </div>

        <section class="card block" id="log" style="margin-top:18px">
            <h3>Log metadata terbaru</h3>
            <div class="table-wrap"><table>
                <thead><tr><th>Waktu</th><th>ID tersamar</th><th>Tingkat</th><th>Indikator</th><th>Versi model</th><th>Sumber</th></tr></thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr><td>{{ $log->created_at->format('H.i.s') }}</td><td><code>{{ $log->shortId() }}</code></td><td><span class="badge {{ $log->level }}">{{ $log->level }}</span></td>
                            <td class="small muted">{{ collect($log->indicators)->map(fn ($k) => $rules[$k]['label'] ?? $k)->join(', ') ?: '–' }}</td><td>{{ $log->model_version }}</td><td class="small muted">{{ $log->channel }}</td></tr>
                    @empty
                        <tr><td colspan="6" class="muted">Belum ada data. Coba kirim pesan di simulator chat.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
        </section>

        <section class="card block" id="risiko" style="margin-top:18px">
            <h3>Daftar risiko &amp; mitigasi</h3>
            <div class="table-wrap"><table>
                <thead><tr><th>Risiko</th><th>Mitigasi</th><th>Penanggung jawab</th></tr></thead>
                <tbody>
                    <tr><td>Salah positif</td><td>Tampilkan alasan, tinjau contoh kesalahan tiap minggu</td><td>Pengelola model</td></tr>
                    <tr><td>Salah negatif</td><td>Ambang bisa diubah, aturan kritis menaikkan skor minimal 0,50</td><td>Pengelola model</td></tr>
                    <tr><td>Kebocoran data</td><td>Tanpa simpan isi pesan, nomor diganti HMAC berkunci rahasia</td><td>Pengelola keamanan</td></tr>
                    <tr><td>Bias bahasa gaul dan daerah</td><td>N-gram karakter, evaluasi per gaya bahasa</td><td>Pengelola model</td></tr>
                    <tr><td>Pelaku menguji pesannya</td><td>Pembatasan laju per ID tersamar</td><td>Pengelola keamanan</td></tr>
                    <tr><td>Pola penipuan bergeser</td><td>Pantau metadata, perbarui model berkala</td><td>Pemilik produk</td></tr>
                </tbody>
            </table></div>
        </section>

        <section class="card block" id="terhapus" style="margin:18px 0 40px">
            <h3>Pengguna terhapus</h3>
            <p class="small muted">Jumlah permintaan HAPUS per hari. Hanya waktunya yang dicatat, tanpa ID pengguna.</p>
            <div class="table-wrap"><table>
                <thead><tr>@foreach ($deletions as $d)<th>{{ $d['label'] }}</th>@endforeach</tr></thead>
                <tbody><tr>@foreach ($deletions as $d)<td>{{ $d['n'] }}</td>@endforeach</tr></tbody>
            </table></div>
        </section>
    </main>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/dashboard.js') }}"></script>
@endpush
