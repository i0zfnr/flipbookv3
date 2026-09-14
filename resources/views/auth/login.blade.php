@extends('layouts.app', ['title' => 'Sign In - FlipAI Creator Portal'])

@section('content')
<div class="min-h-[calc(100vh-12rem)] flex items-center justify-center px-4 py-12">
    <div class="w-full max-w-sm space-y-6 bg-white border border-gray-200 p-8 rounded-2xl shadow-xs">
        <div class="space-y-1">
            <h2 class="text-xl font-bold text-gray-900">Sign in to FlipAI</h2>
            <p class="text-xs text-gray-500">Enter your credentials to access the creator studio.</p>
        </div>

        @if ($errors->any())
            <div class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-1">
                @foreach ($errors->all() as $error)
                    <div>• {{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form action="{{ route('login.submit') }}" method="POST" class="space-y-4">
            @csrf

            <div class="space-y-1">
                <label for="email" class="block text-xs font-semibold text-gray-700">Email Address</label>
                <input type="email" name="email" id="email" value="{{ old('email', 'publisher@flipbook.com') }}" required autofocus class="w-full px-3 py-2 rounded-lg bg-white border border-gray-300 text-gray-900 text-xs focus:outline-none focus:border-blue-600">
            </div>

            <div class="space-y-1">
                <div class="flex items-center justify-between">
                    <label for="password" class="block text-xs font-semibold text-gray-700">Password</label>
                    <span class="text-[10px] text-gray-400">Default: password123</span>
                </div>
                <input type="password" name="password" id="password" required class="w-full px-3 py-2 rounded-lg bg-white border border-gray-300 text-gray-900 text-xs focus:outline-none focus:border-blue-600">
            </div>

            <div class="flex items-center justify-between text-xs">
                <label class="flex items-center gap-1.5 text-gray-600 cursor-pointer">
                    <input type="checkbox" name="remember" class="rounded border-gray-300 text-blue-700 focus:ring-0">
                    <span>Remember me</span>
                </label>
            </div>

            <button type="submit" class="w-full py-2.5 rounded-lg bg-blue-700 hover:bg-blue-800 text-white font-medium text-xs shadow-xs transition-colors">
                Sign In
            </button>
        </form>

        <div class="text-center text-xs text-gray-500 pt-1 border-t border-gray-100">
            New publisher? 
            <a href="{{ route('register') }}" class="text-blue-700 hover:underline font-medium">Create an account</a>
        </div>
    </div>
</div>
@endsection
