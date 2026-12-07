@extends('layouts.app')

@section('title', 'Masuk · WADUL GUS E')

@section('content')
    <div class="container-page grid items-start gap-8 py-12 lg:grid-cols-[460px_1fr]">
        <div class="card p-6 sm:p-8" data-reveal>
            <img src="{{ asset('images/lambang-jember.png') }}" alt="" class="size-12 object-contain">
            <h1 class="title-serif mt-4 text-4xl">Masuk</h1>
            <p class="mt-2 text-ink-700">Untuk warga dan petugas. Petugas otomatis diarahkan ke panelnya.</p>

            @if ($errors->any())
                <p class="alert-error mt-6" role="alert">{{ $errors->first() }}</p>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-5">
                @csrf
                <div>
                    <label for="email" class="field-label">Email</label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" autocomplete="email" required autofocus
                           @class(['field-input', 'field-input-invalid' => $errors->has('email')])>
                </div>
                <div>
                    <label for="password" class="field-label">Kata sandi</label>
                    <x-password-input name="password" autocomplete="current-password" required :invalid="$errors->has('password')" />
                    @error('password')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="remember" value="1" class="size-5 rounded border-border-strong accent-primary-600">
                    Tetap masuk di perangkat ini
                </label>
                <button type="submit" class="btn btn-maroon w-full py-3">Masuk</button>
            </form>

            <p class="mt-6 text-sm text-ink-700">Belum punya akun? <a href="{{ route('register') }}" class="link">Daftar sebagai warga</a></p>
        </div>

        @if ($demoAccounts->isNotEmpty())
            <aside class="glass h-fit rounded-lg p-5 text-sm" data-reveal style="--reveal-delay: .08s">
                <h2 class="flex items-center gap-2 font-bold"><x-icon name="users" class="size-4 text-primary-600" />Akun demo</h2>
                <p class="mt-1 text-ink-700">Hanya tampil di mode <code class="font-mono">local</code>. Semua kata sandi: <code class="font-mono font-semibold">password</code></p>
                <label for="demo-account" class="field-label mt-4">Pilih akun untuk mengisi form</label>
                <select id="demo-account" class="field-input mt-1" data-demo-password="password">
                    <option value="">Pilih akun…</option>
                    @foreach ($demoAccounts as $roleLabel => $accounts)
                        <optgroup label="{{ $roleLabel }} ({{ $accounts->count() }})">
                            @foreach ($accounts as $account)
                                <option value="{{ $account->email }}">{{ $account->district?->name ?? $account->name }} · {{ $account->email }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <p class="mt-2 text-xs text-ink-700">Admin kecamatan: <code class="font-mono">nama-kecamatan@wadulin.test</code>. Petugas lapangan: <code class="font-mono">lapangan.nama-kecamatan@wadulin.test</code>.</p>
            </aside>
        @endif
    </div>
@endsection

@if ($demoAccounts->isNotEmpty())
    @push('scripts')
        <script>
            document.getElementById('demo-account').addEventListener('change', (event) => {
                if (!event.target.value) {
                    return;
                }
                const email = document.getElementById('email');
                email.value = event.target.value;
                document.getElementById('password').value = event.target.dataset.demoPassword;
                email.form.querySelector('button[type="submit"]').focus();
            });
        </script>
    @endpush
@endif
