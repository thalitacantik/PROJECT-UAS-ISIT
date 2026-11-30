@extends('layouts.app')
@section('title', 'Admin dashboard')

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
    .ind{display:grid;grid-template-columns:150px 1fr 46px;align-items:center;gap:12px;margin:8px 0;font-size:.92rem}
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
    $f = fn ($v, $d = 2) => number_format((float) $v, $d);
@endphp
<div class="admin">
    <aside class="side">
        <a href="{{ route('landing') }}" class="logo" style="padding:0 14px 18px">SEWA</a>
        <nav id="side-nav">
            <a href="#summary" class="active">Summary</a>
            <a href="#model">Model performance</a>
            <a href="#rules">Rules &amp; thresholds</a>
            <a href="#log">Metadata log</a>
            <a href="#risks">Risks &amp; mitigation</a>
            <a href="#deleted">Deleted users</a>
        </nav>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <p class="small muted" style="padding:0 14px;margin:0 0 6px">{{ auth()->user()->name }}</p>
            <button class="btn btn-ghost" style="width:100%">Sign out</button>
        </form>
    </aside>

    <main class="main">
        <section class="block" id="summary">
            <h1 style="font-size:2rem">Today's summary</h1>
            <p class="muted small">Anonymous metadata only. Message content never appears here. Sample data comes from an illustrative seeder.</p>

            <div class="grid grid-4" style="margin:20px 0">
                <div class="card stat"><div class="l">Messages analysed</div><div class="v">{{ $f($stats['count'], 0) }}</div>
                    <div class="l">@if (is_null($stats['change'])) no data from yesterday @else {{ $stats['change'] >= 0 ? '+' : '' }}{{ $stats['change'] }}% vs. yesterday at this time @endif</div></div>
                <div class="card stat"><div class="l">HIGH level</div><div class="v">{{ $stats['highPct'] }}%</div><div class="l">{{ $stats['high'] }} messages</div></div>
                <div class="card stat"><div class="l">Average reply time</div><div class="v">{{ $f($stats['avgSec'], 1) }} s</div><div class="l">target &lt; 5 s</div></div>
                <div class="card stat"><div class="l">DELETE requests</div><div class="v">{{ $stats['deleteToday'] }}</div><div class="l">all completed automatically</div></div>
            </div>

            <div class="grid grid-2">
                <div class="card">
                    <h3>Messages per risk level, 7 days</h3>
                    <div class="chart">
                        @foreach ($days as $d)
                            @php
                                $tot = $d['LOW'] + $d['MEDIUM'] + $d['HIGH'];
                            @endphp
                            <div class="col">
                                <div class="stack" style="height:{{ $tot / $maxDay * 100 }}%" title="{{ $d['label'] }} {{ $d['date'] }}: {{ $tot }} messages (low {{ $d['LOW'] }}, medium {{ $d['MEDIUM'] }}, high {{ $d['HIGH'] }})">
                                    @foreach (['LOW' => 'var(--low)', 'MEDIUM' => 'var(--mid)', 'HIGH' => 'var(--high)'] as $lv => $color)
                                        <span style="height:{{ $tot ? $d[$lv] / $tot * 100 : 0 }}%;background:{{ $color }}"></span>
                                    @endforeach
                                </div>
                                <small>{{ $d['label'] }}</small>
                            </div>
                        @endforeach
                    </div>
                    <div class="legend"><span><i style="background:var(--low)"></i>Low</span><span><i style="background:var(--mid)"></i>Medium</span><span><i style="background:var(--high)"></i>High</span><span>Hover over a bar to see the numbers.</span></div>
                </div>
                <div class="card">
                    <h3>Most frequent indicators</h3>
                    <p class="small muted" style="margin:0 0 6px">Share of {{ $f($riskyTotal, 0) }} MEDIUM and HIGH messages, 7 days.</p>
                    @foreach ($indicators as $key => $n)
                        @php
                            $pct = round($n / $riskyTotal * 100);
                        @endphp
                        <div class="ind"><span>{{ $rules[$key]['label'] }}@if ($rules[$key]['critical'])<span class="crit">CRITICAL</span>@endif</span>
                            <div class="bar"><span style="width:{{ $pct }}%"></span></div><span style="text-align:right">{{ $pct }}%</span></div>
                    @endforeach
                </div>
            </div>
        </section>

        <div class="grid grid-2" style="margin-top:18px">
            <section class="card block" id="rules">
                <h3>Thresholds &amp; weights</h3>
                @if (session('status'))<div class="alert ok">{{ session('status') }}</div>@endif
                @if ($errors->any())<div class="alert err">{{ $errors->first() }}</div>@endif
                <form method="POST" action="{{ route('admin.config') }}" id="config-form">
                    @csrf
                    @foreach ([
                        'threshold_medium' => ['MEDIUM threshold', 0.05, 0.95],
                        'threshold_high' => ['HIGH threshold', 0.10, 1.00],
                        'model_weight' => ['Model weight (P)', 0, 1],
                    ] as $name => [$label, $min, $max])
                        <div class="slider">
                            <label class="top" for="{{ $name }}"><span>{{ $label }}</span><output data-for="{{ $name }}">{{ $f(old($name, $settings[$name])) }}</output></label>
                            <input type="range" id="{{ $name }}" name="{{ $name }}" min="{{ $min }}" max="{{ $max }}" step="0.01" value="{{ old($name, $settings[$name]) }}">
                        </div>
                    @endforeach
                    <p class="small muted" style="margin:0">Rule weight (A) = <strong id="weight-a">{{ $f(1 - $settings['model_weight']) }}</strong>. Formula: S = P × model weight + A × rule weight{{ config('sewa.rule_floor') ? ', never below A' : '' }}.</p>
                    <p class="small" id="slider-warning" style="color:var(--high);display:none;margin:6px 0 0">The HIGH threshold must be greater than the MEDIUM threshold.</p>
                    <label class="switch"><input type="checkbox" name="use_model" value="1" @checked($settings['use_model']) @disabled(! $modelAvailable)>
                        Use the ML model in assessments @unless ($modelAvailable)<span class="muted small">(model not trained yet, run ml/train.py)</span>@endunless</label>
                    <button class="btn btn-primary" id="save-config">Save configuration</button>
                </form>
                <p class="small muted" style="margin:10px 0 4px">Changes are logged with the model manager's name and the time.</p>
                @if ($changes->count())
                    <div class="table-wrap"><table class="small">
                        @foreach ($changes as $c)
                            <tr><td>{{ $c->created_at->format('d M H:i') }}</td><td>{{ $c->user_name }}</td><td>{{ str_replace('_', ' ', $c->setting) }}</td><td>{{ $c->old_value }} → {{ $c->new_value }}</td></tr>
                        @endforeach
                    </table></div>
                @endif
            </section>

            <section class="card block" id="model">
                <h3>Model versions</h3>
                <div class="table-wrap"><table>
                    <thead><tr><th>Version</th><th>Precision</th><th>Recall</th><th>F1</th><th>Status</th></tr></thead>
                    <tbody>
                        <tr><td>v0.1 (indicator rules)</td><td>–</td><td>–</td><td>–</td><td><span class="badge {{ $settings['use_model'] ? 'neutral' : 'low' }}">{{ $settings['use_model'] ? 'Fallback' : 'Active' }}</span></td></tr>
                        @if ($metrics)
                            @php
                                $lr = $metrics['hasil']['Regresi Logistik'];
                            @endphp
                            <tr><td>{{ $metrics['version'] }} (SMS Spam Collection)</td><td>{{ $f($lr['presisi']) }}</td><td>{{ $f($lr['recall']) }}</td><td>{{ $f($lr['f1']) }}</td>
                                <td><span class="badge {{ $settings['use_model'] ? 'low' : 'mid' }}">{{ $settings['use_model'] ? 'Active' : 'Trained, off' }}</span></td></tr>
                        @endif
                    </tbody>
                </table></div>
                @if ($metrics)
                    <p class="small muted" style="margin-top:12px">Algorithm comparison on {{ $f($metrics['data_uji'], 0) }} test messages (after removing duplicates, {{ $f($metrics['baris_setelah_dedup'], 0) }} of {{ $f($metrics['baris_awal'], 0) }} rows):</p>
                    <div class="table-wrap"><table class="small">
                        <thead><tr><th>Algorithm</th><th>Precision</th><th>Recall</th><th>F1</th></tr></thead>
                        @foreach ($metrics['hasil'] as $name => $m)
                            <tr><td>{{ ['Regresi Logistik' => 'Logistic Regression'][$name] ?? $name }}</td><td>{{ $f($m['presisi']) }}</td><td>{{ $f($m['recall']) }}</td><td>{{ $f($m['f1']) }}</td></tr>
                        @endforeach
                    </table></div>
                @endif
                <p class="small muted" style="margin-top:10px">The initial target is precision, recall, and F1 of at least 0.90 for the risky class, and model {{ $metrics['version'] ?? 'v0.2' }} exceeds it. @if (config('sewa.rule_floor'))The final score never falls below the rule score, so the Table 2 patterns are always detected.@endif</p>
            </section>
        </div>

        <section class="card block" id="log" style="margin-top:18px">
            <h3>Latest metadata log</h3>
            <div class="table-wrap"><table>
                <thead><tr><th>Time</th><th>Masked ID</th><th>Level</th><th>Indicators</th><th>Model version</th><th>Source</th></tr></thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr><td>{{ $log->created_at->format('H:i:s') }}</td><td><code>{{ $log->shortId() }}</code></td><td><span class="badge {{ $log->level }}">{{ $log->level }}</span></td>
                            <td class="small muted">{{ collect($log->indicators)->map(fn ($k) => $rules[$k]['label'] ?? $k)->join(', ') ?: '–' }}</td><td>{{ $log->model_version }}</td><td class="small muted">{{ $log->channel }}</td></tr>
                    @empty
                        <tr><td colspan="6" class="muted">No data yet. Try sending a message in the chat simulator.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
        </section>

        <section class="card block" id="risks" style="margin-top:18px">
            <h3>Risks &amp; mitigation</h3>
            <div class="table-wrap"><table>
                <thead><tr><th>Risk</th><th>Mitigation</th><th>Owner</th></tr></thead>
                <tbody>
                    <tr><td>False positives</td><td>Show reasons, review error samples every week</td><td>Model manager</td></tr>
                    <tr><td>False negatives</td><td>Adjustable thresholds, critical rules raise the score to at least 0.50</td><td>Model manager</td></tr>
                    <tr><td>Data leakage</td><td>Message content never stored, numbers replaced with a secret-keyed HMAC</td><td>Security manager</td></tr>
                    <tr><td>Bias against slang and regional language</td><td>Character n-grams, evaluation per language style</td><td>Model manager</td></tr>
                    <tr><td>Scammers testing their messages</td><td>Rate limiting per masked ID</td><td>Security manager</td></tr>
                    <tr><td>Shifting scam patterns</td><td>Monitor metadata, retrain the model regularly</td><td>Product owner</td></tr>
                </tbody>
            </table></div>
        </section>

        <section class="card block" id="deleted" style="margin:18px 0 40px">
            <h3>Deleted users</h3>
            <p class="small muted">DELETE requests per day. Only the time is recorded, never the user ID.</p>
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
