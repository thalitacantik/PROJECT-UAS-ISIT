@extends('layouts.app')
@section('title', 'Masuk pengelola')

@section('body')
<main class="container" style="max-width:420px;padding-top:12vh">
    <a href="{{ route('landing') }}" class="logo">SEWA</a>
    <div class="card" style="margin-top:16px">
        <h2>Masuk pengelola</h2>
        <p class="muted small">Dashboard hanya untuk tim pengelola SEWA.</p>
        @if ($errors->any())<div class="alert err">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('login.attempt') }}">
            @csrf
            <label class="small muted" for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>
            <label class="small muted" for="password" style="display:block;margin-top:12px">Kata sandi</label>
            <input type="password" id="password" name="password" required>
            <label class="small muted" style="display:flex;gap:8px;margin:12px 0"><input type="checkbox" name="remember"> Ingat saya</label>
            <button class="btn btn-primary" style="width:100%">Masuk</button>
        </form>
        <p class="small muted" style="margin:14px 0 0">Akun contoh lokal: admin@sewa.test / sewa12345</p>
    </div>
</main>
@endsection
