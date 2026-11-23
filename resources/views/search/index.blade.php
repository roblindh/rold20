@extends('layouts.app', ['title' => 'Search Rules & Compendium'])

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="border-b border-amber-900/20 pb-4">
        <h1 class="text-2xl font-bold flex items-center gap-2">
            <span>🔍</span> Global Rules & Compendium Search
        </h1>
        <p class="text-stone-700 text-sm mt-1">Search seamlessly across all rules chapters, spells, skills, equipment, and monster statblocks.</p>
    </div>

    <!-- Search Form -->
    <form method="GET" action="{{ route('search', [], false) }}" class="parchment-inset p-4 sm:p-6 rounded-xl space-y-4">
        <div class="flex flex-col sm:flex-row gap-3 sm:gap-4">
            <div class="flex-1 relative">
                <input type="search" name="q" value="{{ $q }}" aria-label="Search rules and compendium" enterkeyhint="search"
                       placeholder="Search any term (e.g. Grapple, Fireball, Aberration, Encumbrance)..."
                       class="w-full pl-10 pr-4 py-2 sm:py-2.5 bg-amber-50/70 border border-amber-900/30 rounded-lg text-sm text-stone-900 placeholder-stone-400 focus:outline-none focus:border-amber-600 focus:ring-1 focus:ring-amber-600">
                <span class="absolute left-3.5 top-2.5 sm:top-3 text-stone-500" aria-hidden="true">🔍</span>
            </div>
            <div class="w-full sm:w-48 md:w-56">
                <select name="category" aria-label="Filter by category" class="w-full px-3 py-2 sm:py-2.5 bg-amber-50/70 border border-amber-900/30 rounded-lg text-sm text-stone-900 focus:outline-none focus:border-amber-600">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}" {{ $category === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn-rol-primary px-5 py-2 sm:py-2.5 rounded-lg text-sm shadow transition shrink-0">
                Search
            </button>
        </div>
    </form>

    <!-- Search Results List -->
    @if(!empty($q) || !empty($category))
        <div class="space-y-4">
            <div class="flex items-center justify-between text-xs text-stone-600 pb-2 border-b border-amber-900/20">
                <span>Found <strong class="text-stone-900">{{ $results->total() }}</strong> results</span>
            </div>

            <div class="divide-y divide-amber-900/15">
                @forelse($results as $item)
                    <div class="py-4 space-y-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-xs px-2 py-0.5 rounded bg-amber-900/10 text-amber-950 font-semibold border border-amber-900/20">
                                {{ $item->category }}
                            </span>
                            <a href="{{ $item->url }}" class="text-lg font-bold text-amber-900 hover:text-amber-700 hover:underline font-serif">
                                {{ $item->title }}
                            </a>
                        </div>
                        <p class="text-xs text-stone-700 leading-relaxed max-w-3xl">
                            {{ \App\Helpers\RolLink::cleanSnippet($item->snippet, 220) }}
                        </p>
                        <div class="text-[11px] text-stone-500 font-mono pt-1">
                            {{ $item->url }}
                        </div>
                    </div>
                @empty
                    <div class="p-12 text-center parchment-inset rounded-xl text-stone-600 text-sm">
                        @if($q !== '')
                            No results found for "{{ $q }}". Try a different keyword or check spelling.
                        @else
                            No results found for the selected category filter.
                        @endif
                    </div>
                @endforelse
            </div>

            <div class="mt-6">
                {{ $results->links() }}
            </div>
        </div>
    @endif
</div>
@endsection
