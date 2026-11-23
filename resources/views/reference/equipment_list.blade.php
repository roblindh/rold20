@extends('layouts.app', ['title' => 'Equipment & Items - List'])

@section('content')
<div class="space-y-6">
    <!-- View Switcher -->
    <div class="flex items-center gap-2 border-b border-amber-900/20 pb-3">
        <a href="{{ route('reference.equipment', [], false) }}" class="btn-rol-secondary text-xs py-1.5 px-3">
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
                <span>🛡️</span> Equipment &amp; Items - List
            </h1>
            <p class="text-stone-700 text-sm mt-1">Complete catalogue of weapons, armor, shields, adventuring gear, vehicles, and wondrous items with full tables.</p>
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

    <!-- Complete Equipment Rules & Information Boxes -->
    <div class="rule-content prose max-w-none">
        <?php include resource_path('views/rules/content/hb12_equipment_content.php'); ?>
    </div>
</div>
@endsection
