@extends('layouts.app')
@section('title', 'Admin sign in')

@section('body')
<main class="container" style="max-width:420px;padding-top:12vh">
    <a href="{{ route('landing') }}" class="logo">SEWA</a>
    <div class="card" style="margin-top:16px">
        <h2>Admin sign in</h2>
        <p class="muted small">The dashboard is for the SEWA management team only.</p>
        @if ($errors->any())<div class="alert err">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('login.attempt') }}">
            @csrf
            <label class="small muted" for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>
            <label class="small muted" for="password" style="display:block;margin-top:12px">Password</label>
            <input type="password" id="password" name="password" required>
            <label class="small muted" style="display:flex;gap:8px;margin:12px 0"><input type="checkbox" name="remember"> Remember me</label>
            <button class="btn btn-primary" style="width:100%">Sign in</button>
        </form>
        <p class="small muted" style="margin:14px 0 0">Local demo account: admin@sewa.test / sewa12345</p>
    </div>
</main>
@endsection
