@extends('layouts.auth')

@section('title', 'Login')

@section('content')
<div class="max-w-md w-full space-y-8 bg-white p-10 rounded-xl shadow-lg">
    <div>
        <h2 class="text-center text-3xl font-extrabold text-gray-900">Growstro</h2>
        <p class="mt-2 text-center text-sm text-gray-600">Restaurant Management System</p>
    </div>
    <form class="mt-8 space-y-6" method="POST" action="{{ route('login') }}">
        @csrf
        <div class="rounded-md shadow-sm space-y-4">
            <div>
                <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                <input id="email" name="email" type="email" required class="appearance-none rounded-md relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm" placeholder="Email address">
                @error('email')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                <input id="password" name="password" type="password" required class="appearance-none rounded-md relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm" placeholder="Password">
                @error('password')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="flex items-center justify-between">
            <div class="flex items-center">
                <input id="remember" name="remember" type="checkbox" class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded">
                <label for="remember" class="ml-2 block text-sm text-gray-900">Remember me</label>
            </div>
        </div>

        <div>
            <button type="submit" class="group relative w-full flex justify-center py-2 px-4 border border-transparent text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                Sign in
            </button>
        </div>
    </form>

    <div class="mt-6 p-4 bg-gray-50 rounded-lg">
        <p class="text-sm font-medium text-gray-700 mb-2">Demo Credentials:</p>
        <p class="text-xs text-gray-600">Owner: owner@demo.test / password</p>
        <p class="text-xs text-gray-600">Waiter: waiter1@demo.test / password</p>
        <p class="text-xs text-gray-600">Kitchen: kitchen@demo.test / password</p>
    </div>
</div>
@endsection
