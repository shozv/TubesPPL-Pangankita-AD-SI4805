@extends('layouts.app')

@section('title', 'Masuk — PanganKita')

@section('content')
    <div class="card">
        <h2 style="margin-top:0">Masuk ke PanganKita</h2>
        <p class="muted">Gunakan akun yang sudah terdaftar untuk mengakses dashboard sesuai peran.</p>

        @if ($errors->any())
            <div class="error">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="/login">
            @csrf
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>

            <label for="password">Kata sandi</label>
            <input id="password" type="password" name="password" required>

            <label style="font-weight:400; margin-top:14px">
                <input type="checkbox" name="remember" value="1"> Ingat saya
            </label>

            <button type="submit">Masuk</button>
        </form>
    </div>
@endsection
