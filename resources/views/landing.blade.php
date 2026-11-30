@extends('layouts.app')
@section('title', 'Home')

@section('body')
<nav class="nav">
    <div class="container">
        <a href="{{ route('landing') }}" class="logo">SEWA</a>
        <div class="nav-links">
            <a href="#how-it-works">How it works</a>
            <a href="#try">Try it now</a>
            <a href="#levels">Risk levels</a>
            <a href="{{ route('privacy') }}">Privacy</a>
            <a href="#faq">FAQ</a>
        </div>
        <a href="{{ $waUrl }}" class="btn btn-primary">Open in WhatsApp</a>
    </div>
</nav>

<main>
<div class="container hero">
    <div>
        <h1>Not sure about this message? Forward it to SEWA.</h1>
        <p class="lead">Get a second opinion in seconds: the risk level, the reasons behind it, and the safe next step. All inside WhatsApp, no new app needed.</p>
        <div class="btn-row">
            <a href="{{ $waUrl }}" class="btn btn-primary">Forward a message now</a>
            <a href="#try" class="btn btn-ghost">Try the simulation first</a>
        </div>
        <p class="muted">Results are automated estimates and may be wrong. The final decision is always yours.</p>
    </div>
    <div class="phone" aria-label="Example conversation with SEWA">
        <div class="phone-head"><div class="avatar">S</div><div><strong>SEWA</strong><span>business account</span></div></div>
        <div class="chat-body">
            <div class="bubble out"><span class="fwd">↪ Forwarded</span>Hi Mum, it's me. This is my new number. Can you transfer £200 today? I'll pay you back.<span class="time">09:40 ✓✓</span></div>
            <div class="bubble in"><strong>Risk level: MEDIUM</strong>
Claims to be a relative with a new number and asks for money.

Do not reply or transfer anything. Call your relative on their old number.<span class="time">09:41</span></div>
        </div>
    </div>
</div>

<section class="section deep" id="how-it-works">
    <div class="container">
        <h2>How it works</h2>
        <p class="section-sub">Three steps, no sign-up.</p>
        <div class="grid grid-3">
            <div class="card"><div class="step-num">1</div><h3>Forward the message</h3><p>Long-press the suspicious message, tap Forward, and send it to the SEWA number.</p></div>
            <div class="card"><div class="step-num">2</div><h3>SEWA assesses it</h3><p>A model and a set of rules look for patterns such as OTP requests, links, urgency, and prizes.</p></div>
            <div class="card"><div class="step-num">3</div><h3>Get a reply</h3><p>You receive the risk level, the reasons, and advice in plain language.</p></div>
        </div>
    </div>
</section>

<section class="section alt" id="try">
    <div class="container">
        <h2>Try it now</h2>
        <p class="section-sub">Paste an example message. This simulation runs in your browser and sends nothing to the server.</p>
        <div class="grid grid-2">
            <div>
                <label for="sim-input" class="small muted">Message text</label>
                <textarea id="sim-input" placeholder="Paste the suspicious message here" maxlength="4000"></textarea>
                <div class="btn-row">
                    <button class="btn btn-primary" id="sim-check" type="button">Check message</button>
                    <button class="btn btn-ghost" type="button" data-example="Congratulations! Your number has won £5,000 in our prize draw. Click bit.ly/xxxx and reply with your OTP today or the prize expires.">Prize example</button>
                    <button class="btn btn-ghost" type="button" data-example="Hi Mum, it's me. This is my new number. Can you transfer £200 today? I'll pay you back.">Relative example</button>
                    <button class="btn btn-ghost" type="button" data-example="Are we still meeting at the library at 4 this afternoon? Don't forget your laptop.">Normal example</button>
                </div>
                <p class="small muted">The browser simulation uses only the indicator rules from the report. Assessments through the SEWA chat use the machine learning model and the rules together.</p>
            </div>
            <div class="card result" id="sim-result" aria-live="polite">
                <p>The assessment will appear here. Paste a message or pick one of the examples.</p>
            </div>
        </div>
    </div>
</section>

<section class="section deep" id="levels">
    <div class="container">
        <h2>Three risk levels</h2>
        <p class="section-sub">SEWA never labels a message "scam" or "safe", because it can be wrong and has no right to accuse anyone.</p>
        @php
            $fmt = fn ($v) => number_format($v, 2);
        @endphp
        <div class="grid grid-3">
            <div class="card"><span class="badge low">LOW · score &lt; {{ $fmt($thresholds['medium']) }}</span><h3 style="margin-top:12px">Stay alert</h3><p>Check the sender before opening links or sending money.</p></div>
            <div class="card"><span class="badge mid">MEDIUM · {{ $fmt($thresholds['medium']) }} to &lt; {{ $fmt($thresholds['high']) }}</span><h3 style="margin-top:12px">Don't reply yet</h3><p>Don't reply or open links. Contact the organisation through its official channels.</p></div>
            <div class="card"><span class="badge high">HIGH · score ≥ {{ $fmt($thresholds['high']) }}</span><h3 style="margin-top:12px">Stop now</h3><p>Don't click links or send codes or money. Block and report the sender.</p></div>
        </div>
    </div>
</section>

<section class="section alt" id="privacy">
    <div class="container">
        <h2>We don't store your messages</h2>
        <p class="section-sub">Forwarded messages can contain other people's data, so privacy is built in from the start.</p>
        <div class="grid grid-3">
            <div class="card"><h3>Memory only</h3><p>Message content is discarded once the reply is sent.</p></div>
            <div class="card"><h3>Personal data masked</h3><p>Phone numbers, emails, and account numbers are replaced with tokens before analysis.</p></div>
            <div class="card"><h3>Delete any time</h3><p>Send DELETE in the chat to erase your data.</p></div>
        </div>
        <p style="margin-top:20px"><a href="{{ route('privacy') }}">Read the full privacy policy →</a></p>
    </div>
</section>

<section class="section deep" id="faq">
    <div class="container" style="max-width:820px">
        <h2>FAQ</h2>
        <details>
            <summary>Is SEWA always right?</summary>
            <p>No. SEWA gives an automated estimate based on patterns scammers commonly use. It can be wrong, so the final decision is always yours. If in doubt, contact the organisation through its official channels.</p>
        </details>
        <details>
            <summary>Why do I have to agree first?</summary>
            <p>The messages you forward may contain other people's personal data. In line with Indonesia's Personal Data Protection Law, we first explain how messages are processed and only analyse them after you agree. You are free to say no.</p>
        </details>
        <details>
            <summary>Can I send a screenshot or a file?</summary>
            <p>For now SEWA only reads text. Copy the message text from the screenshot and send it. .apk files are never opened, but you get an immediate warning because they are often used to steal data.</p>
        </details>
        <details>
            <summary>How do I delete my data?</summary>
            <p>Send the word DELETE in the SEWA chat. Your masked ID is erased and your consent is reset.</p>
        </details>
    </div>
</section>
</main>

<footer class="footer">
    <div class="container">SEWA · Midterm project, Information Systems and Technology Innovation · Group 11 · Universitas Airlangga · <a href="{{ route('privacy') }}">Privacy</a></div>
</footer>
@endsection

@push('scripts')
<script>
    window.SEWA_CONFIG = {!! json_encode($simConfig, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!};
</script>
<script src="{{ asset('js/sewa-rules.js') }}"></script>
<script src="{{ asset('js/simulasi.js') }}"></script>
@endpush
