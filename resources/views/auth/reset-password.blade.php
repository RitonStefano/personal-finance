<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="icon" type="image/svg+xml" href="{{ asset('images/fintrack-mark.svg') }}"><title>Buat kata sandi baru · Fintrack</title>@vite(['resources/css/app.css','resources/js/app.js'])</head>
<body class="auth-body"><main class="auth-wrap">
    @include('partials.brand', ['href' => route('login'), 'class' => 'auth-brand'])
    <section class="auth-card"><div class="auth-icon">✳</div><p class="eyebrow">PEMULIHAN AKUN</p><h1>Buat kata sandi baru.</h1><p class="lead">Gunakan kata sandi minimal 8 karakter.</p>
        @if($errors->any())<div class="alert alert-error">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('password.update') }}">@csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label class="field"><span>Email</span><input type="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" required></label>
            <label class="field"><span>Kata sandi baru</span><input type="password" name="password" autocomplete="new-password" minlength="8" required></label>
            <label class="field"><span>Ulangi kata sandi baru</span><input type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required></label>
            <button class="button button-primary button-wide">Simpan kata sandi baru <span>→</span></button>
        </form>
    </section><p class="auth-foot">Catat. Pahami. Bertumbuh. <span>✳</span></p>
</main></body></html>
