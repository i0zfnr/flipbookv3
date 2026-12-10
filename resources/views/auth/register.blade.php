@extends('layouts.app', ['title' => 'Register Creator - FlipAI'])

@section('content')
<div class="min-h-[calc(100vh-12rem)] flex items-center justify-center px-4 py-12">
    <div class="w-full max-w-sm space-y-6">
        <div class="space-y-1.5">
            <h1 class="font-display text-2xl font-bold text-ink">Create a publisher account</h1>
            <p class="text-sm text-muted">Publish digital books with interactive learning activities.</p>
        </div>

        @if ($errors->any())
            <div class="p-3 rounded-md border border-danger/30 bg-danger/10 text-xs text-ink space-y-1">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form action="{{ route('register.submit') }}" method="POST" class="card p-6 space-y-4">
            @csrf

            <div>
                <label for="name" class="field">Full name / organization</label>
                <input type="text" name="name" id="name" value="{{ old('name') }}" required autofocus class="input">
            </div>

            <div>
                <label for="email" class="field">Email address</label>
                <input type="email" name="email" id="email" value="{{ old('email') }}" required class="input">
            </div>

            <div>
                <label for="password" class="field">Password</label>
                <input type="password" name="password" id="password" required class="input">
            </div>

            <div>
                <label for="password_confirmation" class="field">Confirm password</label>
                <input type="password" name="password_confirmation" id="password_confirmation" required class="input">
            </div>

            <button type="submit" class="btn btn-primary btn-md w-full">Register account</button>
        </form>

        <p class="text-center text-xs text-muted">
            Already have an account?
            <a href="{{ route('login') }}" class="link">Sign in</a>
        </p>
    </div>
</div>
@endsection
