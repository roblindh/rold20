@extends('layouts.app', ['title' => 'Spells & Powers - List'])

@section('content')
<div class="space-y-6">
    <!-- View Switcher -->
    <div class="flex items-center gap-2 border-b border-amber-900/20 pb-3">
        <a href="{{ route('reference.spells', [], false) }}" class="btn-rol-secondary text-xs py-1.5 px-3">
            <span>🔍 Search View</span>
        </a>
        <span class="btn-rol-primary text-xs py-1.5 px-3 cursor-default">
            <span>📋 Complete List &amp; Information Boxes</span>
        </span>
        <a href="{{ route('reference.spells.by-skill', [], false) }}" class="btn-rol-secondary text-xs py-1.5 px-3">
            <span>✨ By Skill Index</span>
        </a>
    </div>

    <!-- Page Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-amber-900/20 pb-4">
        <div>
            <h1 class="text-2xl font-bold flex items-center gap-2">
                <span>✨</span> Spells &amp; Powers - List
            </h1>
            <p class="text-stone-700 text-sm mt-1">Complete catalogue of arcane spells, divine blessings, and psionic disciplines with full stat blocks and rule descriptions.</p>
        </div>
    </div>

    <!-- Ruleset Explanatory Guide -->
    <div class="parchment-card p-5 text-xs space-y-3">
        <div class="flex items-center justify-between gap-2 flex-wrap">
            <div class="font-bold text-sm text-stone-900 flex items-center gap-1.5 font-serif">
                <span>✨</span> Spellcasting Mechanics &amp; Power Learning
            </div>
            <a href="{{ route('reference.spells.by-skill', [], false) }}" class="text-amber-900 hover:text-amber-700 font-semibold underline flex items-center gap-1">
                View Spells Organized by Skill &rarr;
            </a>
        </div>
        <p class="leading-relaxed text-stone-700">
            Spellcasting in RoL d20 is skill-based and point-driven (Power Points / PP):
        </p>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-1">
            <div class="parchment-inset p-3 rounded-lg shadow-sm">
                <span class="font-bold text-amber-950 block mb-1">Spell Learning</span>
                <span class="text-stone-700 leading-relaxed"><strong>Arcane:</strong> 1 new spell/rank (max 2/rank). <strong>Divine:</strong> 2 new spells/rank (unlimited library). <strong>Psionic:</strong> 1 power per 2 skill ranks (max 1/rank).</span>
            </div>
            <div class="parchment-inset p-3 rounded-lg shadow-sm">
                <span class="font-bold text-amber-950 block mb-1">Power Points (PP)</span>
                <span class="text-stone-700 leading-relaxed">Spells cost PP to manifest. Casters can augment spells with additional PP to increase damage, area, duration, or eliminate verbal/somatic components.</span>
            </div>
            <div class="parchment-inset p-3 rounded-lg shadow-sm">
                <span class="font-bold text-amber-950 block mb-1">Casting Checks</span>
                <span class="text-stone-700 leading-relaxed">Casting requires a skill check ((d20! or "take 10") + Skill + Ability Mod). Outstanding failures cause fizzles, while wild magic zones risk magical surges.</span>
            </div>
        </div>
    </div>

    <!-- Complete Spells Rules & Information Boxes -->
    <div class="rule-content prose max-w-none">
        <?php include resource_path('views/rules/content/hb11_spells_content.php'); ?>
    </div>
</div>
@endsection
