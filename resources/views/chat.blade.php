@extends('layouts.app')
@section('title', 'Chat simulator')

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
        <span class="muted small">WhatsApp simulator (local)</span>
    </div>
</nav>

<div class="sim-wrap">
    <div class="phone">
        <div class="phone-head"><div class="avatar">S</div><div><strong>SEWA</strong><span>business account</span></div></div>
        <div class="chat-body" id="chat" aria-live="polite"><span class="day">Today</span></div>
        <form class="composer" id="composer" autocomplete="off">
            <input type="text" id="msg" placeholder="Type a message" maxlength="4000" aria-label="Type a message">
            <button class="btn btn-primary" type="submit">Send</button>
        </form>
    </div>

    <div>
        <h2>Try the SEWA flow</h2>
        <p class="muted">This page imitates a WhatsApp chat with the SEWA business number. Messages are processed by the Laravel server using the same flow as the WhatsApp webhook: consent, masking, assessment, then a reply. Message content is never stored; only anonymous metadata appears in the dashboard.</p>
        <div class="tools">
            <button class="btn btn-ghost" data-send="Hi">Say hi to SEWA ("Hi")</button>
            <button class="btn btn-ghost" data-fwd="Congratulations! Your number has won £5,000 in our prize draw. Click bit.ly/xxxx and reply with your OTP today or the prize expires.">Forward a prize + OTP example</button>
            <button class="btn btn-ghost" data-fwd="Hi Mum, it's me. This is my new number. Can you transfer £200 today? I'll pay you back.">Forward a relative example</button>
            <button class="btn btn-ghost" data-fwd="Part-time job offer: work from home and earn up to $300 daily pay, just like and subscribe to videos. Contact 081234567890.">Forward a job offer example</button>
            <button class="btn btn-ghost" data-image>Send a screenshot</button>
            <button class="btn btn-ghost" data-file="parcel_receipt.apk">Send the file parcel_receipt.apk</button>
            <button class="btn btn-ghost" data-send="HELP">Send HELP</button>
            <button class="btn btn-ghost" data-send="DELETE">Send DELETE</button>
            <button class="btn btn-ghost" id="reset">Start as a new number</button>
        </div>
        <p class="small muted" style="margin-top:16px">Rate limit: at most {{ config('sewa.rate_limit.max') }} messages per {{ intdiv(config('sewa.rate_limit.seconds'), 60) }} minutes per user. Send many messages in a row to see the rate-limit reply.</p>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/chat.js') }}"></script>
@endpush
