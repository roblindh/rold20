@extends('layouts.app', ['title' => 'Equipment & Items - Search'])

@section('content')
<div class="space-y-6" x-data="{
    search: @js(request('search', '')),
    type: @js(request('type', '')),
    loading: false,
    async applyFilters() {
        this.loading = true;
        const params = new URLSearchParams(window.location.search);
        if (this.search) { params.set('search', this.search); } else { params.delete('search'); }
        if (this.type) { params.set('type', this.type); } else { params.delete('type'); }
        params.delete('page');
        try {
            const res = await fetch('{{ route('reference.equipment', [], false) }}?' + params.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();
            document.getElementById('equipment-table-container').innerHTML = data.html;
            window.history.pushState({}, '', '{{ route('reference.equipment', [], false) }}' + (params.toString() ? '?' + params.toString() : ''));
        } catch (e) {
            console.error('Filter error', e);
        }
        this.loading = false;
    }
}">
    <!-- View Switcher -->
    <div class="flex items-center gap-2 border-b border-amber-900/20 pb-3">
        <span class="btn-rol-primary text-xs py-1.5 px-3 cursor-default">
            <span>🔍 Search View</span>
        </span>
        <a href="{{ route('reference.equipment.list', [], false) }}" class="btn-rol-secondary text-xs py-1.5 px-3">
            <span>📋 Complete List &amp; Information Boxes</span>
        </a>
    </div>

    <!-- Page Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-amber-900/20 pb-4">
        <div>
            <h1 class="text-2xl font-bold flex items-center gap-2">
                <span>🛡️</span> Equipment &amp; Items - Search
            </h1>
            <p class="text-stone-700 text-sm mt-1">Weapons, armor, shields, adventuring gear, vehicles, and wondrous items.</p>
        </div>
        <div class="flex items-center gap-2 text-xs">
            <span class="bg-amber-900/10 text-amber-950 px-3 py-1 rounded-full font-bold border border-amber-800/30">{{ $items->total() }} Total Items</span>
        </div>
    </div>

    <!-- Ruleset Explanatory Guide -->
    <div class="parchment-card p-5 text-xs space-y-3">
        <div class="font-bold text-sm text-stone-900 flex items-center gap-1.5 font-serif">
            <span>🛡️</span> Equipment Economy &amp; Item Rules
        </div>
        <p class="leading-relaxed text-stone-700">
            RoL d20 standardizes currency, weapon traits, and gear encumbrance:
        </p>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-3 pt-1">
            <div class="parchment-inset p-3 rounded-lg shadow-sm">
                <span class="font-bold text-amber-950 block mb-1">Silver Standard</span>
                <span class="text-stone-700 leading-relaxed">Base prices are listed in silver pieces (sp). Standard conversion: 10 cp = 1 sp, 10 sp = 1 gp, 10 gp = 1 pp.</span>
            </div>
            <div class="parchment-inset p-3 rounded-lg shadow-sm">
                <span class="font-bold text-amber-950 block mb-1">Weight &amp; Encumbrance</span>
                <span class="text-stone-700 leading-relaxed">Weights are measured in metric kilograms (kg). Encumbrance thresholds are determined by your character's Strength score.</span>
            </div>
            <div class="parchment-inset p-3 rounded-lg shadow-sm">
                <span class="font-bold text-amber-950 block mb-1">Weapon Sizes</span>
                <span class="text-stone-700 leading-relaxed">Weapons must match creature size category. Wielding inappropriately sized weapons imparts attack or AP penalties.</span>
            </div>
            <div class="parchment-inset p-3 rounded-lg shadow-sm">
                <span class="font-bold text-amber-950 block mb-1">Masterwork &amp; Magic</span>
                <span class="text-stone-700 leading-relaxed">Masterwork gear confers bonuses to attack, checks, or armor check penalties, and can be enchanted with supernatural properties.</span>
            </div>
        </div>
    </div>

    <!-- Filter & Live Search Toolbar -->
    <div class="parchment-inset p-3 sm:p-4 rounded-xl flex flex-col sm:flex-row gap-3 sm:gap-4 items-stretch sm:items-center justify-between">
        <div class="w-full sm:w-72 md:w-80">
            <div class="relative">
                <input type="search" aria-label="Search equipment and items" enterkeyhint="search" x-model="search" @input.debounce.300ms="applyFilters()" placeholder="Live search item name, traits..."
                       class="w-full pl-9 pr-3 py-2 bg-amber-50/70 border border-amber-900/30 rounded-lg text-sm text-stone-900 placeholder-stone-400 focus:outline-none focus:border-amber-600 focus:ring-1 focus:ring-amber-600">
                <span class="absolute left-3 top-2.5 text-stone-500 text-sm" aria-hidden="true">🔍</span>
            </div>
        </div>

        <div class="flex items-center gap-2 sm:gap-3 w-full sm:w-auto">
            <select aria-label="Filter by equipment category" x-model="type" @change="applyFilters()" class="w-full sm:w-auto bg-amber-50/70 border border-amber-900/30 rounded-lg px-3 py-2 text-sm text-stone-900 focus:outline-none focus:border-amber-600">
                <option value="">All Item Categories</option>
                @foreach($types as $t)
                    <option value="{{ $t->ID }}">{{ $t->Name }}</option>
                @endforeach
            </select>

            <button type="button" @click="search = ''; type = ''; applyFilters();" class="btn-rol-secondary text-xs py-1.5 px-3 shrink-0">Reset</button>
        </div>
    </div>

    <!-- Table Container -->
    <div class="relative">
        <div x-show="loading" x-cloak class="absolute inset-0 bg-stone-900/20 backdrop-blur-sm flex items-center justify-center z-20 rounded-lg">
            <span class="bg-slate-900 text-amber-300 font-semibold text-xs px-3 py-1.5 rounded shadow-lg border border-amber-500/50 animate-pulse">Loading equipment...</span>
        </div>
        <div id="equipment-table-container">
            @include('reference.partials.equipment_table')
        </div>
    </div>
</div>
@endsection
