@extends('layouts.app', ['title' => 'Actions - List'])

@section('content')
<div class="space-y-6">
    <!-- View Switcher -->
    <div class="flex items-center gap-2 border-b border-amber-900/20 pb-3">
        <a href="{{ route('reference.actions', [], false) }}" class="btn-rol-secondary text-xs py-1.5 px-3">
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
                <span>⚡</span> Actions - List
            </h1>
            <p class="text-stone-700 text-sm mt-1">Combat actions, standard reactions, skill activities, and special maneuvers with full rule descriptions.</p>
        </div>
    </div>

    <!-- Ruleset Explanatory Guide -->
    <div class="parchment-card p-5 text-xs space-y-3">
        <div class="font-bold text-sm text-stone-900 flex items-center gap-1.5 font-serif">
            <span>⚡</span> Action System &amp; Check Format
        </div>
        <p class="leading-relaxed text-stone-700">
            Actions define activities characters can perform in and out of combat encounters:
        </p>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-3 pt-1">
            <div class="parchment-inset p-3 rounded-lg shadow-sm">
                <span class="font-bold text-amber-950 block mb-1">Check</span>
                <span class="text-stone-700 leading-relaxed">The d20 check required to execute the action, combining relevant ability modifiers, skill ranks, and situational factors.</span>
            </div>
            <div class="parchment-inset p-3 rounded-lg shadow-sm">
                <span class="font-bold text-amber-950 block mb-1">Action Time &amp; AP</span>
                <span class="text-stone-700 leading-relaxed">The Action Point (AP) cost required. Standard turns provide AP to allocate between movement, attacks, and defense reactions.</span>
            </div>
            <div class="parchment-inset p-3 rounded-lg shadow-sm">
                <span class="font-bold text-amber-950 block mb-1">Implements &amp; Range</span>
                <span class="text-stone-700 leading-relaxed">Equipment, tools, or somatic faculties required, along with tactical range and target areas.</span>
            </div>
            <div class="parchment-inset p-3 rounded-lg shadow-sm">
                <span class="font-bold text-amber-950 block mb-1">AP Boosts</span>
                <span class="text-stone-700 leading-relaxed">Extra Action Points spent during execution to enhance check bonuses, damage, duration, or tactical effects.</span>
            </div>
        </div>
    </div>

    <!-- Complete Actions Rules & Information Boxes -->
    <div class="rule-content prose max-w-none">
        <?php include resource_path('views/rules/content/hb10_actions_content.php'); ?>
    </div>
</div>
@endsection
