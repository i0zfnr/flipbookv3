@extends('layouts.app', ['title' => 'Register Creator - FlipAI'])

@section('content')
<div class="min-h-[calc(100vh-12rem)] flex items-center justify-center px-4 py-12">
    <div class="w-full max-w-sm space-y-6 bg-white border border-gray-200 p-8 rounded-2xl shadow-xs">
        <div class="space-y-1">
            <h2 class="text-xl font-bold text-gray-900">Create Publisher Account</h2>
            <p class="text-xs text-gray-500">Publish digital books with interactive activities.</p>
        </div>

        @if ($errors->any())
            <div class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-1">
                @foreach ($errors->all() as $error)
                    <div>• {{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form action="{{ route('register.submit') }}" method="POST" class="space-y-3.5">
            @csrf

            <div class="space-y-1">
                <label for="name" class="block text-xs font-semibold text-gray-700">Full Name / Organization</label>
                <input type="text" name="name" id="name" value="{{ old('name') }}" required autofocus class="w-full px-3 py-2 rounded-lg bg-white border border-gray-300 text-gray-900 text-xs focus:outline-none focus:border-blue-600">
            </div>

            <div class="space-y-1">
                <label for="email" class="block text-xs font-semibold text-gray-700">Email Address</label>
                <input type="email" name="email" id="email" value="{{ old('email') }}" required class="w-full px-3 py-2 rounded-lg bg-white border border-gray-300 text-gray-900 text-xs focus:outline-none focus:border-blue-600">
            </div>

            <div class="space-y-1">
                <label for="password" class="block text-xs font-semibold text-gray-700">Password</label>
                <input type="password" name="password" id="password" required class="w-full px-3 py-2 rounded-lg bg-white border border-gray-300 text-gray-900 text-xs focus:outline-none focus:border-blue-600">
            </div>

            <div class="space-y-1">
                <label for="password_confirmation" class="block text-xs font-semibold text-gray-700">Confirm Password</label>
                <input type="password" name="password_confirmation" id="password_confirmation" required class="w-full px-3 py-2 rounded-lg bg-white border border-gray-300 text-gray-900 text-xs focus:outline-none focus:border-blue-600">
            </div>

            <button type="submit" class="w-full py-2.5 rounded-lg bg-blue-700 hover:bg-blue-800 text-white font-medium text-xs shadow-xs transition-colors mt-2">
                Register Account
            </button>
        </form>

        <div class="text-center text-xs text-gray-500 pt-1 border-t border-gray-100">
            Already have an account? 
            <a href="{{ route('login') }}" class="text-blue-700 hover:underline font-medium">Sign in</a>
        </div>
    </div>
</div>
@endsection
