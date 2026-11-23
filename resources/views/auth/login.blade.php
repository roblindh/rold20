@extends('layouts.app', ['title' => 'Player & GM Login'])

@section('content')
<div class="max-w-md mx-auto my-8">
    <div class="parchment-card rounded-xl border-2 border-amber-900/30 shadow-lg overflow-hidden">
        <!-- Header banner -->
        <div class="px-6 py-4 border-b-2 border-amber-900/30" style="background: url('/styles/goldparchment.jpg') repeat #f0f0d9;">
            <div class="flex items-center gap-3">
                <img src="/styles/golddragon_sml.png" alt="Dragon" class="h-8 w-auto object-contain" />
                <div>
                    <h1 class="text-xl font-bold text-stone-950 tracking-tight !border-0 !m-0 !p-0">Account Login</h1>
                    <p class="text-xs text-stone-700 font-semibold">Access your characters and campaigns</p>
                </div>
            </div>
        </div>

        <div class="p-6 space-y-5">
            <!-- Optional account notice -->
            <div class="bg-amber-50/90 border border-amber-300 text-amber-950 px-3.5 py-2.5 rounded-lg text-xs flex items-start gap-2">
                <span class="text-base" aria-hidden="true">💡</span>
                <div>
                    <span class="font-bold">Account is optional:</span> You can freely browse rules and create characters as a guest. Logging in allows you to save and manage your characters across sessions.
                </div>
            </div>

            <form action="{{ route('login', [], false) }}" method="POST" class="space-y-4">
                @csrf

                <!-- Username -->
                <div>
                    <label for="Name" class="block text-xs font-bold uppercase text-stone-700 mb-1">Player / GM Name</label>
                    <input type="text" id="Name" name="Name" value="{{ old('Name') }}" required autofocus
                           autocomplete="username" spellcheck="false" autocorrect="off" autocapitalize="none" enterkeyhint="next"
                           class="w-full px-3 py-2 bg-amber-50/70 border border-amber-900/30 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-600 focus:border-amber-600 text-sm text-stone-950"
                           placeholder="Enter your username">
                </div>

                <!-- Password -->
                <div x-data="{ showPwd: false }">
                    <label for="Password" class="block text-xs font-bold uppercase text-stone-700 mb-1">Password</label>
                    <div class="relative">
                        <input :type="showPwd ? 'text' : 'password'" id="Password" name="Password" required
                               autocomplete="current-password" enterkeyhint="done"
                               class="w-full px-3 py-2 pr-16 bg-amber-50/70 border border-amber-900/30 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-600 focus:border-amber-600 text-sm text-stone-950"
                               placeholder="Enter your password">
                        <button type="button" @click="showPwd = !showPwd"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-xs font-semibold text-amber-900 hover:text-amber-700 px-1.5 py-0.5 rounded"
                                :aria-label="showPwd ? 'Hide password' : 'Show password'"
                                x-text="showPwd ? 'Hide' : 'Show'"></button>
                    </div>
                </div>

                <!-- Remember me -->
                <div class="flex items-center justify-between text-xs">
                    <label for="remember" class="flex items-center gap-2 cursor-pointer select-none">
                        <input type="checkbox" id="remember" name="remember" class="rounded border-amber-900/40 text-amber-700 focus:ring-amber-600">
                        <span class="text-stone-700 font-medium">Remember me</span>
                    </label>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="btn-rol-primary w-full py-2.5 px-4 rounded-lg shadow text-sm flex items-center justify-center gap-2">
                    <span aria-hidden="true">🗝️</span>
                    <span>Sign In</span>
                </button>
            </form>

            <div class="pt-4 border-t border-amber-900/20 text-center text-xs text-stone-700">
                Don't have an account yet? 
                <a href="{{ route('register', [], false) }}" class="font-bold text-amber-900 hover:text-amber-700 underline">Register here</a>
            </div>
        </div>
    </div>
</div>
@endsection
