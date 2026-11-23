@extends('layouts.app', ['title' => 'Other Lists - List'])

@section('content')
<div class="space-y-6">
    <!-- View Switcher -->
    <div class="flex items-center gap-2 border-b border-amber-900/20 pb-3">
        <a href="{{ route('reference.other', [], false) }}" class="btn-rol-secondary text-xs py-1.5 px-3">
            <span>🔍 Search View</span>
        </a>
        <span class="btn-rol-primary text-xs py-1.5 px-3 cursor-default">
            <span>📋 Complete List &amp; Information Boxes</span>
        </span>
    </div>

    <!-- Page Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-amber-900/20 pb-4">
        <div>
            <h1 class="text-2xl font-bold flex items-center gap-2">
                <span>📜</span> Other Lists - Complete Catalogue
            </h1>
            <p class="text-stone-700 text-sm mt-1">Complete catalogue of staged conditions (poisons, drugs &amp; addiction, physical diseases, mental illnesses, dying, possession), world organizations, and divine pantheons and deities.</p>
        </div>
        <!-- Quick Jump Links -->
        <div class="flex items-center gap-1.5 flex-wrap text-xs">
            <a href="#Poisons" class="px-2.5 py-1 rounded bg-amber-50 hover:bg-amber-800 hover:text-amber-50 text-amber-950 transition font-semibold border border-amber-900/25">🧪 Poisons</a>
            <a href="#Drugs" class="px-2.5 py-1 rounded bg-amber-50 hover:bg-amber-800 hover:text-amber-50 text-amber-950 transition font-semibold border border-amber-900/25">💊 Drugs</a>
            <a href="#Diseases" class="px-2.5 py-1 rounded bg-amber-50 hover:bg-amber-800 hover:text-amber-50 text-amber-950 transition font-semibold border border-amber-900/25">🦠 Diseases</a>
            <a href="#MentalIllnesses" class="px-2.5 py-1 rounded bg-amber-50 hover:bg-amber-800 hover:text-amber-50 text-amber-950 transition font-semibold border border-amber-900/25">🧠 Mental Illnesses</a>
            <a href="#SpecialConditions" class="px-2.5 py-1 rounded bg-amber-50 hover:bg-amber-800 hover:text-amber-50 text-amber-950 transition font-semibold border border-amber-900/25">⚡ Special</a>
            <a href="#Organizations" class="px-2.5 py-1 rounded bg-amber-50 hover:bg-amber-800 hover:text-amber-50 text-amber-950 transition font-semibold border border-amber-900/25">🏛️ Organizations</a>
            <a href="#Deities" class="px-2.5 py-1 rounded bg-amber-50 hover:bg-amber-800 hover:text-amber-50 text-amber-950 transition font-semibold border border-amber-900/25">☀️ Deities</a>
        </div>
    </div>

    <!-- Ruleset Explanatory Guide -->
    <div class="parchment-card p-5 text-xs space-y-3">
        <div class="font-bold text-sm text-stone-900 flex items-center gap-1.5 font-serif">
            <span>🧪</span> Reference Categories &amp; Compendium Rules
        </div>
        <p class="leading-relaxed text-stone-700">
            Specialized condition progressions, institutional factions, and divine patrons:
        </p>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 pt-1">
            <div class="parchment-inset p-3 rounded-lg shadow-sm">
                <span class="font-bold text-amber-950 block mb-1">🧪 Poisons &amp; Toxins</span>
                <span class="text-stone-700 leading-relaxed">Contact, ingestion, inhalation, and injury toxins with staged Fortitude checks.</span>
            </div>
            <div class="parchment-inset p-3 rounded-lg shadow-sm">
                <span class="font-bold text-amber-950 block mb-1">💊 Drugs &amp; Addiction</span>
                <span class="text-stone-700 leading-relaxed">Combat stimulants and mind-altering substances with progressive dependency stages.</span>
            </div>
            <div class="parchment-inset p-3 rounded-lg shadow-sm">
                <span class="font-bold text-amber-950 block mb-1">🦠 Physical Diseases</span>
                <span class="text-stone-700 leading-relaxed">Incubating biological infections with progressive physical deterioration.</span>
            </div>
            <div class="parchment-inset p-3 rounded-lg shadow-sm">
                <span class="font-bold text-amber-950 block mb-1">🧠 Mental Illnesses</span>
                <span class="text-stone-700 leading-relaxed">Psychic shock, forbidden lore, and escalating madness tested vs. Will defense.</span>
            </div>
            <div class="parchment-inset p-3 rounded-lg shadow-sm">
                <span class="font-bold text-amber-950 block mb-1">🏛️ Organizations</span>
                <span class="text-stone-700 leading-relaxed">Guilds, knightly orders, temples, syndicates, and faction influence ranks.</span>
            </div>
            <div class="parchment-inset p-3 rounded-lg shadow-sm">
                <span class="font-bold text-amber-950 block mb-1">☀️ Deities &amp; Pantheons</span>
                <span class="text-stone-700 leading-relaxed">Patron gods, divine domains, favored weapons, alignment spheres, and holy symbols.</span>
            </div>
        </div>
    </div>

    <!-- Complete Rules & Information Boxes -->
    <div class="rule-content prose max-w-none">
        <?php include resource_path('views/rules/content/hb17_other_content.php'); ?>
    </div>
</div>
@endsection
