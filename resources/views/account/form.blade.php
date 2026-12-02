@extends('layouts.site')
@section('title', ($register ? 'Create account' : 'Login').' | TomatoCare')
@section('content')
<section class="mx-auto max-w-md rounded-3xl border border-stone-200 bg-white p-7 shadow-sm sm:p-9">
    <p class="text-xs font-bold uppercase tracking-widest text-emerald-700">Your tomato leaf portal</p>
    <h1 class="mt-4 text-3xl font-semibold text-emerald-950">{{ $register ? 'Get started in seconds' : 'Welcome back' }}</h1>
    <p class="mt-3 text-sm leading-6 text-slate-500">{{ $register ? 'Enter your email and choose a password to start analyzing leaves.' : 'Sign in to continue to leaf analysis.' }}</p>
    <form method="POST" action="{{ route($register ? 'register' : 'login') }}" class="mt-7 space-y-5" data-account-form>
        @csrf
        <div>
            <label for="email" class="mb-2 block text-sm font-semibold">Email address</label>
            <input id="email" name="email" type="email" required maxlength="254" autocomplete="email" inputmode="email" autocapitalize="none" spellcheck="false" value="{{ old('email') }}" class="w-full rounded-xl border border-stone-300 p-3 focus:ring-2 focus:ring-emerald-600">
        </div>
        <div>
            <label for="password" class="mb-2 block text-sm font-semibold">{{ $register ? 'Choose a password' : 'Password' }}</label>
            <div class="relative">
                <input id="password" name="password" type="password" required maxlength="128" @if($register) minlength="8" aria-describedby="password-help" @endif autocomplete="{{ $register ? 'new-password' : 'current-password' }}" class="w-full rounded-xl border border-stone-300 p-3 pr-20 focus:ring-2 focus:ring-emerald-600">
                <button type="button" data-password-toggle aria-controls="password" aria-label="Show password" aria-pressed="false" class="absolute inset-y-0 right-0 hidden px-4 text-sm font-semibold text-emerald-800 focus-visible:outline-2 focus-visible:outline-emerald-700">Show</button>
            </div>
            @if($register)<p id="password-help" class="mt-2 text-xs text-slate-500">At least 8 characters. You only need to type it once.</p>@endif
        </div>
        @if($register)
        <details @if(old('name')) open @endif class="text-sm">
            <summary class="cursor-pointer font-semibold text-emerald-800">Add your name (optional)</summary>
            <label for="name" class="mb-2 mt-3 block">Your name</label>
            <input id="name" name="name" maxlength="100" autocomplete="name" value="{{ old('name') }}" class="w-full rounded-xl border border-stone-300 p-3 focus:ring-2 focus:ring-emerald-600">
        </details>
        @endif
        <button type="submit" data-account-submit class="w-full rounded-xl bg-emerald-900 py-3 font-semibold text-white hover:bg-emerald-800 disabled:cursor-wait disabled:opacity-70">{{ $register ? 'Create account & start' : 'Login' }}</button>
        @if($register)<p class="text-center text-xs leading-5 text-slate-500">You will be signed in automatically and taken to leaf analysis.</p>@endif
        <p data-account-status role="status" class="text-center text-sm text-emerald-800"></p>
    </form>
    <p class="mt-6 text-center text-sm text-slate-600">{{ $register ? 'Already have an account?' : 'New here?' }} <a href="{{ route($register ? 'login' : 'register') }}" class="font-semibold text-emerald-800 underline">{{ $register ? 'Login' : 'Create account' }}</a></p>
</section>
@endsection
