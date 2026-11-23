@extends('layouts.app', ['title' => 'Skills - List'])

@section('content')
<div class="space-y-6">
    <!-- View Switcher -->
    <div class="flex items-center gap-2 border-b border-amber-900/20 pb-3">
        <a href="{{ route('reference.skills', [], false) }}" class="btn-rol-secondary text-xs py-1.5 px-3">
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
                <span>⚔️</span> Skills - List
            </h1>
            <p class="text-stone-700 text-sm mt-1">Complete catalogue of character skills, prerequisites, and specializations with full rule descriptions.</p>
        </div>
    </div>

    <!-- Ruleset Explanatory Guide -->
    <div class="parchment-card p-5 text-xs space-y-3">
        <div class="font-bold text-sm text-stone-900 flex items-center gap-1.5 font-serif">
            <span>📖</span> Skill Mechanics &amp; Access Rules
        </div>
        <p class="leading-relaxed text-stone-700">
            Skills define a character's training, martial proficiency, magical studies, and knowledge.
        </p>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-1">
            <div class="parchment-inset p-3 rounded-lg shadow-sm">
                <span class="font-bold text-amber-950 block mb-1">Primary &amp; Secondary</span>
                <span class="text-stone-700 leading-relaxed"><strong>Primary (<span class="text-amber-800 font-bold">X</span>)</strong> skills can be assigned 0, 0.5, or 1 skill point per level. <strong>Secondary (<span class="text-stone-700 font-bold">/</span>)</strong> skills represent cross-training for the class and can be assigned 0 or 0.5 skill point per level.</span>
            </div>
            <div class="parchment-inset p-3 rounded-lg shadow-sm">
                <span class="font-bold text-amber-950 block mb-1">Specializations (<span class="text-amber-600 font-bold">*</span>)</span>
                <span class="text-stone-700 leading-relaxed">Skills marked with an asterisk allow specialized sub-disciplines (e.g. Crafting, Knowledge fields) granting dedicated mastery.</span>
            </div>
            <div class="parchment-inset p-3 rounded-lg shadow-sm">
                <span class="font-bold text-amber-950 block mb-1">Prerequisites</span>
                <span class="text-stone-700 leading-relaxed">Higher-tier supernatural, affinity, and prestige skills require minimum ability scores or foundational ranks in precursor skills.</span>
            </div>
        </div>
    </div>

    <!-- Complete Skills Rules & Information Boxes -->
    <div class="rule-content prose max-w-none">
        <?php include resource_path('views/rules/content/hb09_skills_content.php'); ?>
    </div>
</div>
@endsection
