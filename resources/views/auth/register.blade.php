@extends('layouts.app', ['title' => 'Register Player or Game Master Account'])

@section('content')
<div class="max-w-md mx-auto my-8">
    <div class="parchment-card rounded-xl border-2 border-amber-900/30 shadow-lg overflow-hidden">
        <!-- Header banner -->
        <div class="px-6 py-4 border-b-2 border-amber-900/30" style="background: url('/styles/goldparchment.jpg') repeat #f0f0d9;">
            <div class="flex items-center gap-3">
                <img src="/styles/golddragon_sml.png" alt="Dragon" class="h-8 w-auto object-contain" />
                <div>
                    <h1 class="text-xl font-bold text-stone-950 tracking-tight !border-0 !m-0 !p-0">Create Account</h1>
                    <p class="text-xs text-stone-700 font-semibold">Join as a Player or Game Master</p>
                </div>
            </div>
        </div>

        <div class="p-6 space-y-5">
            <form action="{{ route('register', [], false) }}" method="POST" class="space-y-4">
                @csrf

                <!-- Account Type / Role Selection -->
                <fieldset>
                    <legend class="block text-xs font-bold uppercase text-stone-700 mb-1.5">Account Role</legend>
                    <div class="grid grid-cols-2 gap-3" x-data="{ role: {{ (int)old('Type', 1) }} }">
                        <label class="border-2 rounded-lg p-3 flex flex-col items-center justify-center cursor-pointer transition hover:bg-amber-50"
                               :class="role === 1 ? 'border-amber-700 bg-amber-100/70 text-amber-950 font-bold' : 'border-amber-900/25 text-stone-700'">
                            <input type="radio" name="Type" value="1" {{ old('Type', 1) == 1 ? 'checked' : '' }} class="sr-only" @change="role = 1">
                            <span class="text-2xl mb-1" aria-hidden="true">🧙‍♂️</span>
                            <span class="text-sm font-bold">Player</span>
                            <span class="text-[11px] text-stone-600 text-center mt-0.5">Create &amp; manage PCs</span>
                        </label>
                        <label class="border-2 rounded-lg p-3 flex flex-col items-center justify-center cursor-pointer transition hover:bg-amber-50"
                               :class="role === 2 ? 'border-amber-700 bg-amber-100/70 text-amber-950 font-bold' : 'border-amber-900/25 text-stone-700'">
                            <input type="radio" name="Type" value="2" {{ old('Type') == 2 ? 'checked' : '' }} class="sr-only" @change="role = 2">
                            <span class="text-2xl mb-1" aria-hidden="true">👑</span>
                            <span class="text-sm font-bold">Game Master</span>
                            <span class="text-[11px] text-stone-600 text-center mt-0.5">Run campaigns &amp; NPCs</span>
                        </label>
                    </div>
                </fieldset>

                <!-- Username -->
                <div>
                    <label for="Name" class="block text-xs font-bold uppercase text-stone-700 mb-1">Username / Name</label>
                    <input type="text" id="Name" name="Name" value="{{ old('Name') }}" required autofocus
                           autocomplete="username" spellcheck="false" autocorrect="off" autocapitalize="none" enterkeyhint="next"
                           class="w-full px-3 py-2 bg-amber-50/70 border border-amber-900/30 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-600 focus:border-amber-600 text-sm text-stone-950"
                           placeholder="Choose a player or GM name">
                </div>

                <!-- Password -->
                <div x-data="{ showPwd: false }">
                    <label for="Password" class="block text-xs font-bold uppercase text-stone-700 mb-1">Password</label>
                    <div class="relative">
                        <input :type="showPwd ? 'text' : 'password'" id="Password" name="Password" required minlength="4"
                               autocomplete="new-password" enterkeyhint="next"
                               class="w-full px-3 py-2 pr-16 bg-amber-50/70 border border-amber-900/30 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-600 focus:border-amber-600 text-sm text-stone-950"
                               placeholder="At least 4 characters">
                        <button type="button" @click="showPwd = !showPwd"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-xs font-semibold text-amber-900 hover:text-amber-700 px-1.5 py-0.5 rounded"
                                :aria-label="showPwd ? 'Hide password' : 'Show password'"
                                x-text="showPwd ? 'Hide' : 'Show'"></button>
                    </div>
                </div>

                <!-- Password Confirmation -->
                <div>
                    <label for="Password_confirmation" class="block text-xs font-bold uppercase text-stone-700 mb-1">Confirm Password</label>
                    <input type="password" id="Password_confirmation" name="Password_confirmation" required minlength="4"
                           autocomplete="new-password" enterkeyhint="done"
                           class="w-full px-3 py-2 bg-amber-50/70 border border-amber-900/30 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-600 focus:border-amber-600 text-sm text-stone-950"
                           placeholder="Confirm your password">
                </div>

                <!-- Submit Button -->
                <button type="submit" class="btn-rol-primary w-full py-2.5 px-4 rounded-lg shadow text-sm flex items-center justify-center gap-2">
                    <span aria-hidden="true">✨</span>
                    <span>Create Account</span>
                </button>
            </form>

            <div class="pt-4 border-t border-amber-900/20 text-center text-xs text-stone-700">
                Already have an account? 
                <a href="{{ route('login', [], false) }}" class="font-bold text-amber-900 hover:text-amber-700 underline">Log in here</a>
            </div>
        </div>
    </div>
</div>
@endsection
