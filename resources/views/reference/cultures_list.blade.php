@extends('layouts.app', ['title' => 'Cultures - List'])

@section('content')
<div class="space-y-6">
    <!-- View Switcher -->
    <div class="flex items-center gap-2 border-b border-amber-900/20 pb-3">
        <a href="{{ route('reference.cultures', [], false) }}" class="btn-rol-secondary text-xs py-1.5 px-3">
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
                <span>🏛️</span> Cultures - List
            </h1>
            <p class="text-stone-700 text-sm mt-1">Complete catalogue of homelands, cultural skill proficiencies, native languages, and social structures.</p>
        </div>
    </div>

    <!-- Ruleset Explanatory Guide -->
    <div class="parchment-card p-5 text-xs space-y-3">
        <div class="font-bold text-sm text-stone-900 flex items-center gap-1.5 font-serif">
            <span>🏛️</span> Cultural Heritage &amp; Background Rules
        </div>
        <p class="leading-relaxed text-stone-700">
            A character's culture defines their homeland traditions, language proficiencies, and starting skill advantages:
        </p>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-1">
            <div class="parchment-inset p-3 rounded-lg shadow-sm">
                <span class="font-bold text-amber-950 block mb-1">Bonus Skill Points</span>
                <span class="text-stone-700 leading-relaxed">Characters receive cultural skill points at 1st level to allocate into their culture's favored disciplines (e.g. Navigation, Crafting, Riding).</span>
            </div>
            <div class="parchment-inset p-3 rounded-lg shadow-sm">
                <span class="font-bold text-amber-950 block mb-1">Languages</span>
                <span class="text-stone-700 leading-relaxed">Every culture grants automated fluency in its native tongue(s) and standard regional trade dialects.</span>
            </div>
            <div class="parchment-inset p-3 rounded-lg shadow-sm">
                <span class="font-bold text-amber-950 block mb-1">Cultural Traits</span>
                <span class="text-stone-700 leading-relaxed">Environmental adaptation, weapon familiarity, or social customs granted automatically to members raised within that civilization.</span>
            </div>
        </div>
    </div>

    <!-- Complete Cultures Rules & Information Boxes -->
    <div class="rule-content prose max-w-none">
        <?php include resource_path('views/rules/content/hb14_cultures_content.php'); ?>
    </div>
</div>
@endsection
