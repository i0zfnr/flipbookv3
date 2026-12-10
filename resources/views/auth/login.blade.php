@extends('layouts.app', ['title' => 'Sign In - FlipAI Creator Portal'])

@section('content')
<div class="min-h-[calc(100vh-12rem)] flex items-center justify-center px-4 py-12">
    <div class="w-full max-w-sm space-y-6">
        <div class="space-y-1.5">
            <h1 class="font-display text-2xl font-bold text-ink">Sign in to FlipAI</h1>
            <p class="text-sm text-muted">Access the creator studio to publish and manage publications.</p>
        </div>

        @if ($errors->any())
            <div class="p-3 rounded-md border border-danger/30 bg-danger/10 text-xs text-ink space-y-1">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form action="{{ route('login.submit') }}" method="POST" class="card p-6 space-y-4">
            @csrf

            <div>
                <label for="email" class="field">Email address</label>
                <input type="email" name="email" id="email" value="{{ old('email', 'publisher@flipbook.com') }}" required autofocus class="input">
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="password" class="field mb-0">Password</label>
                    <span class="text-[10px] text-faint">Default: password123</span>
                </div>
                <input type="password" name="password" id="password" required class="input">
            </div>

            <div class="flex items-center justify-between text-xs">
                <label class="flex items-center gap-2 text-muted cursor-pointer">
                    <input type="checkbox" name="remember" class="rounded border-line-strong text-accent focus:ring-accent/30">
                    <span>Remember me</span>
                </label>
            </div>

            <button type="submit" class="btn btn-primary btn-md w-full">Sign in</button>
        </form>

        <p class="text-center text-xs text-muted">
            New publisher?
            <a href="{{ route('register') }}" class="link">Create an account</a>
        </p>
    </div>
</div>
@endsection
