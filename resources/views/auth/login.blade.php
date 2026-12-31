@extends('layouts.customer')
@section('title', 'Masuk · CaféPos')
@section('content')
<div class="min-h-screen grid lg:grid-cols-[1.1fr_1fr]">
    <div class="tegel text-white relative overflow-hidden flex flex-col justify-between p-6 lg:p-12">
        <x-logo class="text-2xl" />
        <div class="hidden lg:block">
            <div class="flex items-end gap-2 -ml-4 mb-8 rise">
                @foreach(['Cappuccino', 'Caramel Latte', 'Matcha', 'Beef Burger'] as $i => $n)
                    <div style="--i: {{ $i * 3 }}"><x-menu-art :name="$n" class="w-32 xl:w-40" /></div>
                @endforeach
            </div>
            <h1 class="text-4xl xl:text-5xl font-bold max-w-lg leading-[1.08]">Dari meja ke dapur, tanpa kertas.</h1>
            <p class="text-white/75 mt-4 max-w-md text-lg">Pelanggan memesan lewat QR. Kasir mengonfirmasi. Owner melihat omzet hari itu juga.</p>
        </div>
        <p class="hidden lg:block text-sm text-white/60">© {{ date('Y') }} CaféPos</p>
    </div>
    <div class="flex items-center justify-center px-5 py-10">
        <div class="w-full max-w-sm" x-data="{ show: false }">
            <h2 class="text-3xl font-bold">Masuk</h2>
            <p class="text-muted mt-1 mb-7">Untuk owner, admin, dan kasir.</p>
            @if($errors->any())
                <div class="mb-5 p-3.5 rounded-xl bg-bad-soft text-bad text-sm font-medium flex gap-2.5" role="alert"><x-icon name="circle-alert" />{{ $errors->first() }}</div>
            @endif
            <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-4">
                @csrf
                <div>
                    <label class="label" for="email">Email</label>
                    <div class="relative"><x-icon name="mail" class="absolute left-3.5 top-3 text-muted pointer-events-none" />
                    <input id="email" type="email" name="email" value="{{ old('email') }}" class="input !pl-11" required autofocus autocomplete="username" data-testid="login-email"></div>
                </div>
                <div>
                    <label class="label" for="password">Password</label>
                    <div class="relative"><x-icon name="lock" class="absolute left-3.5 top-3 text-muted pointer-events-none" />
                    <input id="password" type="password" :type="show ? 'text' : 'password'" name="password" class="input !pl-11 !pr-12" required autocomplete="current-password" data-testid="login-password">
                    <button type="button" @click="show = !show" class="absolute right-0 top-0 grid place-items-center w-11 h-11 text-muted hover:text-ink" :aria-label="show ? 'Sembunyikan password' : 'Lihat password'">
                        <span x-show="!show"><x-icon name="eye" /></span><span x-show="show" x-cloak><x-icon name="eye-off" /></span>
                    </button></div>
                </div>
                <label class="flex items-center gap-2.5 text-sm min-h-[44px]"><input type="checkbox" name="remember" class="check"> Ingat saya</label>
                <button type="submit" class="btn-primary w-full" data-testid="login-submit">Masuk<x-icon name="arrow-right" /></button>
            </form>
            @if(app()->isLocal())
            <div class="mt-8 pt-6 border-t border-line">
                <p class="text-sm text-muted mb-3">Akun demo, ketuk untuk mengisi (hanya tampil di mode lokal)</p>
                <div class="grid grid-cols-3 gap-2">
                    @foreach([['owner', 'crown', 'Owner'], ['admin', 'shield-check', 'Admin'], ['kasir', 'receipt-text', 'Kasir']] as [$acc, $icon, $label])
                    <button type="button" class="btn-secondary btn-sm" onclick="email.value='{{ $acc }}@cafepos.com'; password.value='password'"><x-icon :name="$icon" />{{ $label }}</button>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
