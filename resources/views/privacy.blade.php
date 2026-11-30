@extends('layouts.app')
@section('title', 'Privacy & data rights')

@section('body')
<nav class="nav">
    <div class="container">
        <a href="{{ route('landing') }}" class="logo" title="Back to home">SEWA</a>
        <span class="muted small">Privacy &amp; data rights</span>
    </div>
</nav>

<main>
<section class="section">
    <div class="container">
        <h1>What happens to your message</h1>
        <p class="section-sub" style="max-width:720px">This page explains what data we use, for how long, and how you can delete it.</p>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Type of data</th><th>Stored?</th><th>How it is handled</th></tr></thead>
                <tbody>
                    <tr><td>Forwarded message content</td><td><span class="badge low">No</span></td><td>Processed in memory, masked before it reaches the model, and discarded once the reply is sent.</td></tr>
                    <tr><td>Your phone number</td><td><span class="badge mid">Masked ID only</span></td><td>Used to reply and to limit how many messages can be sent. Deleted when you send DELETE.</td></tr>
                    <tr><td>Personal data inside the message</td><td><span class="badge low">No</span></td><td>Phone numbers, emails, and account numbers are replaced with tokens before analysis.</td></tr>
                    <tr><td>Analysis result</td><td><span class="badge mid">Yes, anonymous</span></td><td>Stored as anonymous metadata (time, risk level, model version) to monitor performance.</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</section>

<section class="section alt">
    <div class="container">
        <h2>Our five design promises</h2>
        <p class="section-sub">Based on Indonesia's Personal Data Protection Law (UU PDP) Article 16(2) and Ministry of Communication Circular No. 9 of 2023.</p>
        <div class="grid grid-3">
            <div class="card"><h3>Consent first</h3><p>No message is processed before you agree.</p></div>
            <div class="card"><h3>Only what's needed</h3><p>We only use what is needed to assess the message.</p></div>
            <div class="card"><h3>Content is never stored</h3><p>It only exists in memory during analysis.</p></div>
            <div class="card"><h3>Delete with DELETE</h3><p>Send one word and we erase your data.</p></div>
            <div class="card"><h3>Number protected</h3><p>Your number is replaced with a masked ID before anything is stored.</p></div>
            <div class="card highlight"><h3>Questions?</h3><p>Send HELP in the SEWA chat, or contact the data officer at <a href="mailto:privacy@sewa.test">privacy@sewa.test</a>.</p></div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <h2>The people whose messages you forward</h2>
        <p class="section-sub" style="max-width:760px">The original sender did not give consent. That is why we mask their data and never store the content. Only forward messages you actually received.</p>
        <a href="{{ $waUrl }}" class="btn btn-primary">I understand, continue to WhatsApp</a>
    </div>
</section>
</main>

<footer class="footer">
    <div class="container">SEWA · Product owner · Data officer · Model manager · Security manager · <a href="{{ route('landing') }}">Home</a></div>
</footer>
@endsection
