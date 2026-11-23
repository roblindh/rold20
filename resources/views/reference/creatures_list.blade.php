@extends('layouts.app', ['title' => 'Bestiary & Races - List'])

@section('content')
<div class="space-y-6">
    <!-- View Switcher -->
    <div class="flex items-center gap-2 border-b border-amber-900/20 pb-3">
        <a href="{{ route('reference.creatures', [], false) }}" class="btn-rol-secondary text-xs py-1.5 px-3">
            <span>🔍 Search View</span>
        </a>
        <span class="btn-rol-primary text-xs py-1.5 px-3 cursor-default">
            <span>📋 Complete List &amp; Stat Blocks</span>
        </span>
    </div>

    <!-- Page Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-amber-900/20 pb-4">
        <div>
            <h1 class="text-2xl font-bold flex items-center gap-2">
                <span>🐲</span> Bestiary &amp; Races - List
            </h1>
            <p class="text-stone-700 text-sm mt-1">Complete catalogue of monsters, beasts, aberrations, and character races with exhaustive stat cards and descriptions.</p>
        </div>
    </div>

    <!-- Ruleset Explanatory Guide -->
    <div class="parchment-card p-5 text-xs space-y-3">
        <div class="font-bold text-sm text-stone-900 flex items-center gap-1.5 font-serif">
            <span>🐲</span> Bestiary &amp; Monster Stat Block Guide
        </div>
        <p class="leading-relaxed text-stone-700">
            Creature entries define physical characteristics, combat capabilities, and racial statistics:
        </p>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-3 pt-1">
            <div class="parchment-inset p-3 rounded-lg shadow-sm">
                <span class="font-bold text-amber-950 block mb-1">Racial Level (RL)</span>
                <span class="text-stone-700 leading-relaxed">Base level of an adult member of the species. Playable character races typically have RL 0, while monsters have innate hit dice.</span>
            </div>
            <div class="parchment-inset p-3 rounded-lg shadow-sm">
                <span class="font-bold text-amber-950 block mb-1">Hit Points (HP &amp; SP)</span>
                <span class="text-stone-700 leading-relaxed">Health Points determine physical survivability, while Stamina Points (SP) represent fatigue reserves and fatigue recovery.</span>
            </div>
            <div class="parchment-inset p-3 rounded-lg shadow-sm">
                <span class="font-bold text-amber-950 block mb-1">Defense Class (DeC)</span>
                <span class="text-stone-700 leading-relaxed">Includes Active Defense (DeCa) and Passive Defense (DeCp), along with critical hit resistance and Fort/Ref/Will.</span>
            </div>
            <div class="parchment-inset p-3 rounded-lg shadow-sm">
                <span class="font-bold text-amber-950 block mb-1">Stat Blocks</span>
                <span class="text-stone-700 leading-relaxed">Click <strong>Stat Block</strong> to generate full calculated sheets for common variant roles (e.g. Guard, Soldier, Archer, Shaman).</span>
            </div>
        </div>
    </div>

    <!-- Complete Creatures Rules & Information Boxes -->
    <div class="rule-content prose max-w-none">
        <?php include resource_path('views/rules/content/hb13_creatures_content.php'); ?>
    </div>
</div>

<script>
function showStatBlocks(creatureid) {
    var target = document.getElementById('crsb' + creatureid);
    if (!target) return;
    
    // Toggle check if already loaded
    if (target.getAttribute('data-loaded') === 'true') {
        var content = document.getElementById('crsb_content_' + creatureid);
        var btnText = document.getElementById('crsb_btn_text_' + creatureid);
        if (content) {
            if (content.style.display === 'none') {
                content.style.display = 'block';
                if (btnText) btnText.textContent = 'Hide Stat Block';
            } else {
                content.style.display = 'none';
                if (btnText) btnText.textContent = 'Show Stat Block';
            }
            return;
        }
    }
    
    target.innerHTML = '<span class="text-xs text-indigo-600 animate-pulse font-mono flex items-center gap-1.5 py-1"><span>⏳</span> Generating stat blocks...</span>';
    
    fetch('/reference/creatures/' + creatureid + '/statblock')
        .then(function(r) { return r.text(); })
        .then(function(html) {
            target.setAttribute('data-loaded', 'true');
            target.innerHTML = '<div class="space-y-2 my-1">' +
                '<div class="flex items-center gap-2">' +
                    '<button type="button" onclick="showStatBlocks(' + creatureid + ')" class="btn-action-view text-xs cursor-pointer px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold rounded border border-slate-300 transition inline-flex items-center gap-1">' +
                        '<span>📜</span> <span id="crsb_btn_text_' + creatureid + '">Hide Stat Block</span>' +
                    '</button>' +
                '</div>' +
                '<div id="crsb_content_' + creatureid + '">' + html + '</div>' +
            '</div>';
        })
        .catch(function(err) {
            target.innerHTML = '<span class="text-xs text-red-600 font-mono">Failed to load stat block.</span>';
        });
}
</script>
@endsection
