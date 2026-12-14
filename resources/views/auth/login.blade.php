@extends('layouts.app')
@section('title', 'Masuk')

@section('content')
    <div class="page max-w-lg sm:pt-16">
        <h1>Masuk ke TemuIN</h1>
        @include('auth.destination')
        <x-google-button label="Masuk dengan Google" />
        <h2 class="mt-7 text-lg">Masuk dengan email</h2>
        <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">
            @csrf
            <x-input name="email" label="Email" type="email" autocomplete="username" required />
            <x-input name="password" label="Kata sandi" type="password" autocomplete="current-password" required />
            <label class="flex min-h-11 items-center gap-3 text-sm">
                <input class="size-5" type="checkbox" name="remember" value="1" @checked(old('remember'))> Ingat saya di perangkat ini
            </label>
            <button class="btn btn-primary w-full">Masuk</button>
        </form>
    </div>
@endsection
