<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="icon" type="image/svg+xml" href="{{ asset('images/fintrack-mark.svg') }}"><title>Lupa kata sandi · Fintrack</title>@vite(['resources/css/app.css','resources/js/app.js'])</head>
<body class="auth-body"><main class="auth-wrap">
    @include('partials.brand', ['href' => route('login'), 'class' => 'auth-brand'])
    <section class="auth-card"><div class="auth-icon">✳</div><p class="eyebrow">PEMULIHAN AKUN</p><h1>Lupa kata sandi?</h1><p class="lead">Masukkan email akun Anda. Kami akan mengirim tautan untuk membuat kata sandi baru.</p>
        @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="alert alert-error">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('password.email') }}">@csrf
            <label class="field"><span>Email</span><input type="email" name="email" value="{{ old('email') }}" autocomplete="email" placeholder="nama@email.com" required autofocus></label>
            <button class="button button-primary button-wide">Kirim tautan reset <span>→</span></button>
        </form>
        <p class="auth-switch"><a href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
    </section><p class="auth-foot">Catat. Pahami. Bertumbuh. <span>✳</span></p>
</main></body></html>
