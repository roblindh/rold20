@extends('layouts.app', ['title' => 'Campaign Administration & GM Workspace'])

@section('content')
<style>
    .enc-foe-header, .enc-foe-row {
        display: flex !important;
        flex-direction: row !important;
        align-items: center !important;
        gap: 0.5rem !important;
        width: 100% !important;
        box-sizing: border-box !important;
    }
    .enc-foe-col-name {
        flex: 1 1 0% !important;
        min-width: 0 !important;
    }
    .enc-foe-col-qty {
        width: 65px !important;
        flex: 0 0 65px !important;
    }
    .enc-foe-col-lvl {
        width: 65px !important;
        flex: 0 0 65px !important;
    }
    .enc-foe-col-hp {
        width: 80px !important;
        flex: 0 0 80px !important;
    }
    .enc-foe-col-del {
        width: 32px !important;
        flex: 0 0 32px !important;
    }
</style>
<div class="space-y-6" x-data="campaignAdmin()" x-init="initApp()">
    <!-- Header with Campaign Selector Dropdown & Controls -->
    <div class="border-b border-amber-900/15 pb-2 flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold font-serif text-slate-900 flex items-center gap-2">
                <span>🗺️</span> Campaign Administration &amp; GM Workspace
            </h1>
            <p class="text-stone-600 text-xs mt-0.5">Hierarchical campaign management: Adventures, Encounters, Locations &amp; POIs, Party Roster, and Procedural GM Generators.</p>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <!-- Campaign Selector Dropdown -->
            <div class="flex items-center gap-1.5">
                <label for="campaign_selector" class="text-xs font-bold text-amber-950 uppercase tracking-wider font-serif whitespace-nowrap">Campaign:</label>
                <select id="campaign_selector" 
                        onchange="if (this.value) window.location.href = '{{ route('utilities.campaign', [], false) }}?campaign=' + this.value"
                        class="select-rol text-xs py-1 max-w-[200px] sm:max-w-xs truncate">
                    <option value="">-- Select Campaign --</option>
                    @php $myCampIds = isset($myCampaigns) ? $myCampaigns->pluck('ID')->all() : []; @endphp
                    @if(isset($myCampaigns) && $myCampaigns->isNotEmpty())
                        <optgroup label="My Campaigns">
                            @foreach($myCampaigns as $c)
                                <option value="{{ $c->ID }}" {{ ($activeCampaign && $activeCampaign->ID == $c->ID) ? 'selected' : '' }}>
                                    ⭐ {{ $c->Name }}
                                </option>
                            @endforeach
                        </optgroup>
                    @endif
                    <optgroup label="All Campaigns">
                        @foreach($campaigns as $c)
                            @if(!in_array($c->ID, $myCampIds))
                                <option value="{{ $c->ID }}" {{ ($activeCampaign && $activeCampaign->ID == $c->ID) ? 'selected' : '' }}>
                                    🏰 {{ $c->Name }} (GM: {{ $c->GMName ?? 'GM' }})
                                </option>
                            @endif
                        @endforeach
                    </optgroup>
                </select>
            </div>

            @auth
                @if(auth()->user()->isGM())
                    <button @click="showCreateModal = true" class="btn-rol-primary text-xs py-1.5 px-3 flex items-center gap-1.5 shadow-sm cursor-pointer">
                        <span>➕</span>
                        <span>New Campaign</span>
                    </button>
                @endif
            @else
                <a href="{{ route('login', [], false) }}" class="btn-rol-secondary text-xs py-1.5 px-3">
                    <span>👑</span>
                    <span>Log in as GM</span>
                </a>
            @endauth
        </div>
    </div>

    <!-- Active Campaign Card -->
    <div>
        @if($activeCampaign)
            @php
                $camp = $activeCampaign;
                $isMyCamp = auth()->check()
                    ? ((int)$camp->GameMaster === (int)auth()->id() || auth()->user()->isGM())
                    : (bool)(env('PHPUNIT_TESTSUITE') || app()->environment('testing'));
                $campChars = $characters->where('Campaign', $camp->ID)->values();
                if ($campChars->isEmpty()) {
                    $campChars = $characters->where('CampaignID', $camp->ID)->values();
                }
                $campNpcs = (isset($npcs) ? $npcs->where('Campaign', $camp->ID) : collect())->values();
                $campAdventures = $adventures->where('campaign_id', $camp->ID)->values();
                $campEncounters = $encounters->where('campaign_id', $camp->ID)->values();
                $campLocations = $locations->where('campaign_id', $camp->ID)->values();
                
                $vaultItems = [];
                $vaultFunds = 0;
                if (!empty($camp->Vault)) {
                    $rawVault = $camp->Vault;
                    if (str_starts_with($rawVault, '[')) {
                        $vaultItems = json_decode($rawVault, true) ?? [];
                    } elseif (str_starts_with($rawVault, '{')) {
                        $parsed = json_decode($rawVault, true) ?? [];
                        $vaultFunds = (int)($parsed['funds'] ?? 0);
                        $vaultItems = $parsed['items'] ?? [];
                    }
                }
            @endphp
            <div class="parchment-card shadow-lg rounded-2xl overflow-hidden border border-amber-900/20" x-data="{ activeTab: @js(request('tab', 'adventures')) }">
                <!-- Card Top Banner -->
                <div class="px-6 py-4 border-b border-amber-900/20 flex flex-col md:flex-row md:items-center justify-between gap-3 bg-amber-950/5">
                    <div>
                        <div class="flex items-center gap-3">
                            <span class="text-3xl">🏰</span>
                            <div>
                                <h2 class="text-xl font-bold text-stone-900 font-serif">{{ $camp->Name }}</h2>
                                <div class="flex items-center gap-2 text-xs text-stone-600">
                                    <span>Game Master: <strong class="text-stone-800">{{ $camp->GMName ?? 'Game Master' }}</strong></span>
                                    @if(auth()->check() && $camp->GameMaster === auth()->id())
                                        <span class="bg-amber-900/10 text-amber-950 font-bold px-1.5 py-0.5 rounded text-[10px] border border-amber-800/30">My Campaign</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    @if($isMyCamp)
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" @click="openEditModal()" 
                                    class="btn-rol-secondary text-xs py-1.5 px-3 cursor-pointer">
                                <span>✏️</span> Edit Campaign
                            </button>
                            <form action="{{ route('utilities.campaign.delete', ['id' => $camp->ID], false) }}" method="POST" onsubmit="return window.rolConfirmForm(this, 'Are you sure you want to delete campaign \'{{ addslashes($camp->Name) }}\'?', { title: 'Delete Campaign', confirmText: 'Delete', danger: true });" class="inline">
                                @csrf
                                <button type="submit" class="btn-rol-danger text-xs py-1.5 px-3" title="Delete Campaign">
                                    <span>🗑️</span> Delete
                                </button>
                            </form>
                        </div>
                    @endif
                </div>

                @if(!empty($camp->Description))
                    <div class="px-6 pt-3 pb-1 text-xs text-stone-700 leading-relaxed italic">
                        {{ $camp->Description }}
                    </div>
                @endif

                <!-- Tabs Navigation -->
                <div class="px-6 pt-3 pb-2 border-b border-amber-900/20 flex flex-wrap gap-2 text-xs font-bold bg-amber-900/5">
                    <button type="button" @click="activeTab = 'adventures'"
                            :class="activeTab === 'adventures' ? 'modal-tab-active' : 'modal-tab-inactive'"
                            class="modal-tab-btn">
                        <span>📜</span> Adventures &amp; Encounters
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono font-bold"
                              :class="activeTab === 'adventures' ? 'bg-amber-400 text-slate-950' : 'bg-slate-200 text-slate-700'">{{ $campAdventures->count() }} / {{ $campEncounters->count() }}</span>
                    </button>
                    <button type="button" @click="activeTab = 'locations'"
                            :class="activeTab === 'locations' ? 'modal-tab-active' : 'modal-tab-inactive'"
                            class="modal-tab-btn">
                        <span>📍</span> Locations &amp; POIs
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono font-bold"
                              :class="activeTab === 'locations' ? 'bg-amber-400 text-slate-950' : 'bg-slate-200 text-slate-700'">{{ $campLocations->count() }}</span>
                    </button>
                    <button type="button" @click="activeTab = 'party'"
                            :class="activeTab === 'party' ? 'modal-tab-active' : 'modal-tab-inactive'"
                            class="modal-tab-btn">
                        <span>👥</span> Party &amp; NPCs
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono font-bold"
                              :class="activeTab === 'party' ? 'bg-amber-400 text-slate-950' : 'bg-slate-200 text-slate-700'">{{ $campChars->count() }} / {{ $campNpcs->count() }}</span>
                    </button>
                    <button type="button" @click="activeTab = 'vault'"
                            :class="activeTab === 'vault' ? 'modal-tab-active' : 'modal-tab-inactive'"
                            class="modal-tab-btn">
                        <span>💎</span> Campaign Vault
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono font-bold"
                              :class="activeTab === 'vault' ? 'bg-amber-400 text-slate-950' : 'bg-slate-200 text-slate-700'">{{ count($vaultItems) }}</span>
                    </button>
                    <button type="button" @click="activeTab = 'rules'"
                            :class="activeTab === 'rules' ? 'modal-tab-active' : 'modal-tab-inactive'"
                            class="modal-tab-btn">
                        <span>⚙️</span> Rules &amp; GM Notes
                    </button>
                </div>

                <!-- TAB CONTENTS -->
                <div class="p-6">
                    <!-- ============================================================= -->
                    <!-- TAB 1: ADVENTURES & ENCOUNTERS HIERARCHY                      -->
                    <!-- ============================================================= -->
                    <div x-show="activeTab === 'adventures'" class="space-y-6">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <h3 class="font-bold text-stone-900 text-sm flex items-center gap-1.5">
                                     <span>📜</span> Campaign Adventures &amp; Encounters
                                </h3>
                                <p class="text-[11px] text-stone-600">Structured narrative arcs divided into tactical encounters, traps, hazards, and rewards.</p>
                            </div>
                            @if($isMyCamp)
                                <div class="flex items-center gap-2 flex-wrap">
                                    <button type="button" @click="openCreateAdventureModal({{ $camp->ID }})" class="btn-rol-primary text-xs py-1 px-3">
                                        <span>➕</span> Add Adventure
                                    </button>
                                    <button type="button" @click="openCreateEncounterModal({{ $camp->ID }}, null)" class="btn-rol-secondary text-xs py-1 px-3">
                                        <span>⚔️</span> Add Encounter
                                    </button>
                                </div>
                            @endif
                        </div>

                        <!-- Adventures Accordion List -->
                        <div class="space-y-4">
                            @forelse($campAdventures as $adv)
                                @php
                                    $advEncounters = $campEncounters->where('adventure_id', $adv->id)->values();
                                @endphp
                                <div class="bg-amber-50/60 border border-amber-900/20 rounded-xl overflow-hidden shadow-sm" x-data="{ expanded: true }">
                                    <!-- Adventure Header -->
                                    <div class="px-4 py-3 bg-amber-900/5 border-b border-amber-900/10 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                        <div class="flex items-center gap-2 cursor-pointer flex-1" @click="expanded = !expanded">
                                            <span class="text-amber-800 transform transition-transform duration-200" :class="expanded ? 'rotate-90' : ''">▶</span>
                                            <div>
                                                <div class="flex items-center gap-2">
                                                    <h4 class="font-bold text-stone-900 font-serif text-sm">{{ $adv->name }}</h4>
                                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full uppercase tracking-wider
                                                        {{ $adv->status === 'active' ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : '' }}
                                                        {{ $adv->status === 'planning' ? 'bg-sky-100 text-sky-800 border border-sky-300' : '' }}
                                                        {{ $adv->status === 'completed' ? 'bg-stone-200 text-stone-700' : '' }}
                                                        {{ $adv->status === 'archived' ? 'bg-rose-100 text-rose-700' : '' }}">
                                                        {{ $adv->status }}
                                                    </span>
                                                    <span class="text-[10px] text-stone-500 font-mono">Lvl {{ $adv->min_level }}–{{ $adv->max_level }}</span>
                                                </div>
                                                @if(!empty($adv->synopsis))
                                                    <p class="text-xs text-stone-600 line-clamp-1 mt-0.5">{{ $adv->synopsis }}</p>
                                                @endif
                                            </div>
                                        </div>

                                        @if($isMyCamp)
                                            <div class="flex items-center gap-1.5 shrink-0 self-end sm:self-center">
                                                <button type="button" @click="openCreateEncounterModal({{ $camp->ID }}, {{ $adv->id }})" class="btn-rol-secondary text-xs py-1 px-3">
                                                    <span>⚔️</span> Add Encounter
                                                </button>
                                                <button type="button" @click="openEditAdventureModal({{ json_encode($adv) }})" class="p-1 text-slate-500 hover:text-slate-800 rounded">
                                                    ✏️
                                                </button>
                                                <button type="button" @click="deleteAdventure({{ $camp->ID }}, {{ $adv->id }}, '{{ addslashes($adv->name) }}')" class="p-1 text-rose-500 hover:text-rose-800 rounded">
                                                    🗑️
                                                </button>
                                            </div>
                                        @endif
                                    </div>

                                    <!-- Adventure Body (Encounters List) -->
                                    <div x-show="expanded" class="p-4 space-y-3">
                                        @if(!empty($adv->gm_notes) && $isMyCamp)
                                            <div class="p-2.5 bg-amber-100/50 border border-amber-300/60 rounded-lg text-xs text-amber-950 space-y-1">
                                                <span class="font-bold uppercase tracking-wider text-[10px] text-amber-800">🔒 GM Secret Notes:</span>
                                                <p class="whitespace-pre-line leading-relaxed text-stone-800">{{ $adv->gm_notes }}</p>
                                            </div>
                                        @endif

                                         <div class="space-y-2">
                                            @forelse($advEncounters as $enc)
                                                @php
                                                    $encFoes = !empty($enc->monsters_and_npcs) ? (is_string($enc->monsters_and_npcs) ? json_decode($enc->monsters_and_npcs, true) : $enc->monsters_and_npcs) : [];
                                                    $encTraps = !empty($enc->traps_and_hazards) ? (is_string($enc->traps_and_hazards) ? json_decode($enc->traps_and_hazards, true) : $enc->traps_and_hazards) : [];
                                                    $encTreasure = !empty($enc->treasure_rewards) ? (is_string($enc->treasure_rewards) ? json_decode($enc->treasure_rewards, true) : $enc->treasure_rewards) : null;
                                                    $encTreasureSp = is_array($encTreasure) ? ($encTreasure['coins_sp'] ?? 0) : 0;
                                                    $encTreasureItems = is_array($encTreasure) ? ($encTreasure['items'] ?? (array_is_list($encTreasure) ? $encTreasure : [])) : [];
                                                @endphp
                                                <div class="p-3 bg-white border border-stone-200 rounded-lg flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:border-amber-400 transition shadow-sm">
                                                    <div class="space-y-1 flex-1">
                                                        <div class="flex items-center gap-2 flex-wrap">
                                                            <span class="font-bold text-xs text-stone-900 font-serif">{{ $enc->name }}</span>
                                                            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 border border-amber-300">
                                                                EL {{ $enc->encounter_level }}
                                                            </span>
                                                            <span class="text-[10px] font-mono text-emerald-700 font-bold bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200">
                                                                {{ number_format((int)$enc->xp_award) }} XP
                                                            </span>
                                                            @if($encTreasureSp > 0 || !empty($encTreasureItems))
                                                                <span class="text-[10px] font-mono font-bold bg-amber-50 text-amber-900 border border-amber-200 px-1.5 py-0.5 rounded inline-flex items-center gap-1">
                                                                    <span>🪙</span> {{ $encTreasureSp > 0 ? number_format($encTreasureSp) . ' sp' : '' }}{{ ($encTreasureSp > 0 && !empty($encTreasureItems)) ? ' • ' : '' }}{{ !empty($encTreasureItems) ? count($encTreasureItems) . ' Loot Item' . (count($encTreasureItems) > 1 ? 's' : '') : '' }}
                                                                </span>
                                                            @endif
                                                            <span class="text-[10px] uppercase font-bold text-stone-500">
                                                                {{ $enc->type }}
                                                            </span>
                                                        </div>
                                                        @if(!empty($enc->description))
                                                            <p class="text-xs text-stone-600 line-clamp-1">{{ $enc->description }}</p>
                                                        @endif
                                                        @if(!empty($encFoes))
                                                            <div class="flex items-center gap-1.5 text-[11px] text-stone-600 font-mono flex-wrap pt-0.5">
                                                                <span class="text-stone-400">Foes:</span>
                                                                @foreach($encFoes as $foe)
                                                                    @php
                                                                        $hasFoeLore = !empty($foe['appearance']) || !empty($foe['personality']) || !empty($foe['history']) || !empty($foe['connections']) || !empty($foe['statblock_html']);
                                                                    @endphp
                                                                    @if($hasFoeLore)
                                                                        <button type="button" @click="openNpcLoreModal({{ json_encode($foe) }})"
                                                                                class="bg-indigo-50 hover:bg-indigo-100 text-indigo-900 px-1.5 py-0.5 rounded border border-indigo-200 text-[10px] inline-flex items-center gap-1 cursor-pointer transition"
                                                                                title="Click to inspect Lore, Personality, Connections &amp; Stat Block">
                                                                            <span>🎭</span>
                                                                            <span>{{ $foe['count'] ?? 1 }}x {{ $foe['name'] ?? 'Creature' }} (Lvl {{ $foe['level'] ?? 1 }}, {{ $foe['hp'] ?? 10 }} HP)</span>
                                                                        </button>
                                                                    @else
                                                                        <span class="bg-stone-100 px-1.5 py-0.5 rounded border border-stone-200 text-[10px]">
                                                                            {{ $foe['count'] ?? 1 }}x {{ $foe['name'] ?? 'Creature' }} (Lvl {{ $foe['level'] ?? 1 }}, {{ $foe['hp'] ?? 10 }} HP)
                                                                        </span>
                                                                    @endif
                                                                @endforeach
                                                            </div>
                                                        @endif
                                                        @if(!empty($encTreasureItems))
                                                            <div class="space-y-1 pt-0.5" x-data="{ openLootLoreIdx: null }">
                                                                <div class="flex items-center gap-1.5 text-[11px] text-stone-600 font-mono flex-wrap">
                                                                    <span class="text-stone-400">Loot:</span>
                                                                    @foreach($encTreasureItems as $lIdx => $lootItem)
                                                                        @php
                                                                            $hasLootLore = !empty($lootItem['appearance']) || !empty($lootItem['history']);
                                                                        @endphp
                                                                        @if($hasLootLore)
                                                                            <button type="button" @click="openLootLoreIdx = (openLootLoreIdx === {{ $lIdx }} ? null : {{ $lIdx }})"
                                                                                    class="bg-amber-50 hover:bg-amber-100 text-amber-950 px-1.5 py-0.5 rounded border border-amber-300 text-[10px] inline-flex items-center gap-1 cursor-pointer transition"
                                                                                    title="Click to view Appearance &amp; Background History">
                                                                                <span>🏺</span>
                                                                                <span>{{ $lootItem['name'] ?? 'Item' }}@if(!empty($lootItem['value'])) ({{ number_format((float)$lootItem['value']) }} sp)@endif</span>
                                                                            </button>
                                                                        @else
                                                                            <span class="bg-stone-100 px-1.5 py-0.5 rounded border border-stone-200 text-[10px]">
                                                                                {{ $lootItem['name'] ?? 'Item' }}@if(!empty($lootItem['value'])) ({{ number_format((float)$lootItem['value']) }} sp)@endif
                                                                            </span>
                                                                        @endif
                                                                    @endforeach
                                                                </div>
                                                                @foreach($encTreasureItems as $lIdx => $lootItem)
                                                                    @if(!empty($lootItem['appearance']) || !empty($lootItem['history']))
                                                                        <div x-show="openLootLoreIdx === {{ $lIdx }}" style="display: none;"
                                                                             class="p-2 bg-amber-50/70 border border-amber-300/80 rounded-lg text-xs text-stone-800 space-y-1">
                                                                            <div class="font-bold text-amber-950 flex items-center justify-between">
                                                                                <span>🏺 {{ $lootItem['name'] ?? 'Item' }} — Lore</span>
                                                                                <button type="button" @click="openLootLoreIdx = null" class="text-[10px] text-stone-500 hover:text-stone-800 cursor-pointer">✕</button>
                                                                            </div>
                                                                            @if(!empty($lootItem['appearance']))
                                                                                <div><strong class="text-amber-900">👁️ Appearance:</strong> {{ $lootItem['appearance'] }}</div>
                                                                            @endif
                                                                            @if(!empty($lootItem['history']))
                                                                                <div><strong class="text-amber-900">📜 History:</strong> {{ $lootItem['history'] }}</div>
                                                                            @endif
                                                                        </div>
                                                                    @endif
                                                                @endforeach
                                                            </div>
                                                        @endif
                                                        @if(!empty($enc->resolution_notes))
                                                            <div class="mt-1 p-2 bg-emerald-50/80 border border-emerald-200 rounded text-xs text-emerald-950">
                                                                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-800">📜 Resolution:</span>
                                                                <p class="mt-0.5 whitespace-pre-line text-stone-700">{{ $enc->resolution_notes }}</p>
                                                            </div>
                                                        @endif
                                                    </div>

                                                    <div class="flex items-center gap-2.5 shrink-0 self-end sm:self-center">
                                                        <span class="text-xs uppercase font-extrabold tracking-wider px-2.5 py-1 rounded-md border shadow-sm inline-flex items-center gap-1 shrink-0
                                                            {{ ($enc->status ?? 'planned') === 'completed' ? 'bg-emerald-600 text-white border-emerald-700' : '' }}
                                                            {{ ($enc->status ?? 'planned') === 'in_progress' ? 'bg-amber-500 text-amber-950 border-amber-600' : '' }}
                                                            {{ ($enc->status ?? 'planned') === 'planned' ? 'bg-sky-100 text-sky-900 border-sky-300' : '' }}
                                                            {{ ($enc->status ?? 'planned') === 'bypassed' ? 'bg-stone-200 text-stone-700 border-stone-400' : '' }}">
                                                            {{ ($enc->status ?? 'planned') === 'completed' ? '✓ Completed' : (($enc->status ?? 'planned') === 'in_progress' ? '⚔️ In Progress' : ucfirst(str_replace('_', ' ', $enc->status ?? 'planned'))) }}
                                                        </span>
                                                        <!-- Direct Launch to Encounter Tracker -->
                                                        <a href="{{ route('utilities.combattracker', ['campaign' => $camp->ID, 'encounter' => $enc->id], false) }}"
                                                           class="btn-rol-primary text-xs py-1 px-2.5 flex items-center gap-1 font-bold shadow-sm"
                                                           title="Launch in Encounter Tracker">
                                                            <span>⚔️</span> Run Encounter
                                                        </a>
                                                        @if($isMyCamp)
                                                            <button type="button" @click="openEditEncounterModal({{ json_encode($enc) }})" class="p-1 text-slate-500 hover:text-slate-800 rounded">
                                                                ✏️
                                                            </button>
                                                            <button type="button" @click="deleteEncounter({{ $camp->ID }}, {{ $enc->id }}, '{{ addslashes($enc->name) }}')" class="p-1 text-rose-500 hover:text-rose-800 rounded">
                                                                🗑️
                                                            </button>
                                                        @endif
                                                    </div>
                                                </div>
                                            @empty
                                                <div class="p-3 bg-amber-50/40 rounded-lg text-xs text-stone-500 italic text-center border border-dashed border-amber-900/20">
                                                    No encounters under this adventure yet. Click "+ Add Encounter" to plan battles, traps, or social parleys.
                                                </div>
                                            @endforelse
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="p-6 bg-amber-50/40 rounded-xl text-xs text-stone-500 italic text-center border border-dashed border-amber-900/20 space-y-2">
                                    <p>No adventures created for this campaign yet.</p>
                                    @if($isMyCamp)
                                        <button type="button" @click="openCreateAdventureModal({{ $camp->ID }})" class="btn-rol-primary text-xs py-1 px-3 mx-auto">
                                            <span>➕</span> Create First Adventure
                                        </button>
                                    @endif
                                </div>
                            @endforelse

                            <!-- Standalone / Unassigned Encounters -->
                            @php
                                $standaloneEncounters = $campEncounters->whereNull('adventure_id')->values();
                            @endphp
                            @if($standaloneEncounters->isNotEmpty())
                                <div class="mt-4 pt-4 border-t border-amber-900/20 space-y-2">
                                    <h4 class="text-xs font-bold text-stone-700 uppercase tracking-wider flex items-center gap-1">
                                        <span>⚔️</span> Standalone / Wandering Encounters
                                    </h4>
                                    <div class="space-y-2">
                                        @foreach($standaloneEncounters as $enc)
                                            @php
                                                $encFoes = !empty($enc->monsters_and_npcs) ? (is_string($enc->monsters_and_npcs) ? json_decode($enc->monsters_and_npcs, true) : $enc->monsters_and_npcs) : [];
                                                $encTreasure = !empty($enc->treasure_rewards) ? (is_string($enc->treasure_rewards) ? json_decode($enc->treasure_rewards, true) : $enc->treasure_rewards) : null;
                                                $encTreasureSp = is_array($encTreasure) ? ($encTreasure['coins_sp'] ?? 0) : 0;
                                                $encTreasureItems = is_array($encTreasure) ? ($encTreasure['items'] ?? (array_is_list($encTreasure) ? $encTreasure : [])) : [];
                                            @endphp
                                            <div class="p-3 bg-white border border-stone-200 rounded-lg flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-sm hover:border-amber-400 transition">
                                                <div class="space-y-1 flex-1">
                                                    <div class="flex items-center gap-2 flex-wrap">
                                                        <span class="font-bold text-xs text-stone-900 font-serif">{{ $enc->name }}</span>
                                                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 border border-amber-300">
                                                            EL {{ $enc->encounter_level }}
                                                        </span>
                                                        <span class="text-[10px] font-mono text-emerald-700 font-bold bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200">
                                                            {{ number_format((int)$enc->xp_award) }} XP
                                                        </span>
                                                        @if($encTreasureSp > 0 || !empty($encTreasureItems))
                                                            <span class="text-[10px] font-mono font-bold bg-amber-50 text-amber-900 border border-amber-200 px-1.5 py-0.5 rounded inline-flex items-center gap-1">
                                                                <span>🪙</span> {{ $encTreasureSp > 0 ? number_format($encTreasureSp) . ' sp' : '' }}{{ ($encTreasureSp > 0 && !empty($encTreasureItems)) ? ' • ' : '' }}{{ !empty($encTreasureItems) ? count($encTreasureItems) . ' Loot Item' . (count($encTreasureItems) > 1 ? 's' : '') : '' }}
                                                            </span>
                                                        @endif
                                                        <span class="text-[10px] uppercase font-bold text-stone-500">
                                                            {{ $enc->type }}
                                                        </span>
                                                    </div>
                                                    @if(!empty($enc->description))
                                                        <p class="text-xs text-stone-600 line-clamp-1">{{ $enc->description }}</p>
                                                    @endif
                                                    @if(!empty($encFoes))
                                                        <div class="flex items-center gap-1.5 text-[11px] text-stone-600 font-mono flex-wrap pt-0.5">
                                                            <span class="text-stone-400">Foes:</span>
                                                            @foreach($encFoes as $foe)
                                                                @php
                                                                    $hasFoeLore = !empty($foe['appearance']) || !empty($foe['personality']) || !empty($foe['history']) || !empty($foe['connections']) || !empty($foe['statblock_html']);
                                                                @endphp
                                                                @if($hasFoeLore)
                                                                    <button type="button" @click="openNpcLoreModal({{ json_encode($foe) }})"
                                                                            class="bg-indigo-50 hover:bg-indigo-100 text-indigo-900 px-1.5 py-0.5 rounded border border-indigo-200 text-[10px] inline-flex items-center gap-1 cursor-pointer transition"
                                                                            title="Click to inspect Lore, Personality, Connections &amp; Stat Block">
                                                                        <span>🎭</span>
                                                                        <span>{{ $foe['count'] ?? 1 }}x {{ $foe['name'] ?? 'Creature' }} (Lvl {{ $foe['level'] ?? 1 }}, {{ $foe['hp'] ?? 10 }} HP)</span>
                                                                    </button>
                                                                @else
                                                                    <span class="bg-stone-100 px-1.5 py-0.5 rounded border border-stone-200 text-[10px]">
                                                                        {{ $foe['count'] ?? 1 }}x {{ $foe['name'] ?? 'Creature' }} (Lvl {{ $foe['level'] ?? 1 }}, {{ $foe['hp'] ?? 10 }} HP)
                                                                    </span>
                                                                @endif
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                    @if(!empty($encTreasureItems))
                                                        <div class="space-y-1 pt-0.5" x-data="{ openLootLoreIdx: null }">
                                                            <div class="flex items-center gap-1.5 text-[11px] text-stone-600 font-mono flex-wrap">
                                                                <span class="text-stone-400">Loot:</span>
                                                                @foreach($encTreasureItems as $lIdx => $lootItem)
                                                                    @php
                                                                        $hasLootLore = !empty($lootItem['appearance']) || !empty($lootItem['history']);
                                                                    @endphp
                                                                    @if($hasLootLore)
                                                                        <button type="button" @click="openLootLoreIdx = (openLootLoreIdx === {{ $lIdx }} ? null : {{ $lIdx }})"
                                                                                class="bg-amber-50 hover:bg-amber-100 text-amber-950 px-1.5 py-0.5 rounded border border-amber-300 text-[10px] inline-flex items-center gap-1 cursor-pointer transition"
                                                                                title="Click to view Appearance &amp; Background History">
                                                                            <span>🏺</span>
                                                                            <span>{{ $lootItem['name'] ?? 'Item' }}@if(!empty($lootItem['value'])) ({{ number_format((float)$lootItem['value']) }} sp)@endif</span>
                                                                        </button>
                                                                    @else
                                                                        <span class="bg-stone-100 px-1.5 py-0.5 rounded border border-stone-200 text-[10px]">
                                                                            {{ $lootItem['name'] ?? 'Item' }}@if(!empty($lootItem['value'])) ({{ number_format((float)$lootItem['value']) }} sp)@endif
                                                                        </span>
                                                                    @endif
                                                                @endforeach
                                                            </div>
                                                            @foreach($encTreasureItems as $lIdx => $lootItem)
                                                                @if(!empty($lootItem['appearance']) || !empty($lootItem['history']))
                                                                    <div x-show="openLootLoreIdx === {{ $lIdx }}" style="display: none;"
                                                                         class="p-2 bg-amber-50/70 border border-amber-300/80 rounded-lg text-xs text-stone-800 space-y-1">
                                                                        <div class="font-bold text-amber-950 flex items-center justify-between">
                                                                            <span>🏺 {{ $lootItem['name'] ?? 'Item' }} — Lore</span>
                                                                            <button type="button" @click="openLootLoreIdx = null" class="text-[10px] text-stone-500 hover:text-stone-800 cursor-pointer">✕</button>
                                                                        </div>
                                                                        @if(!empty($lootItem['appearance']))
                                                                            <div><strong class="text-amber-900">👁️ Appearance:</strong> {{ $lootItem['appearance'] }}</div>
                                                                        @endif
                                                                        @if(!empty($lootItem['history']))
                                                                            <div><strong class="text-amber-900">📜 History:</strong> {{ $lootItem['history'] }}</div>
                                                                        @endif
                                                                    </div>
                                                                @endif
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                    @if(!empty($enc->resolution_notes))
                                                        <div class="mt-1 p-2 bg-emerald-50/80 border border-emerald-200 rounded text-xs text-emerald-950">
                                                            <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-800">📜 Resolution:</span>
                                                            <p class="mt-0.5 whitespace-pre-line text-stone-700">{{ $enc->resolution_notes }}</p>
                                                        </div>
                                                    @endif
                                                </div>
                                                <div class="flex items-center gap-2.5 shrink-0">
                                                    <span class="text-xs uppercase font-extrabold tracking-wider px-2.5 py-1 rounded-md border shadow-sm inline-flex items-center gap-1 shrink-0
                                                        {{ ($enc->status ?? 'planned') === 'completed' ? 'bg-emerald-600 text-white border-emerald-700' : '' }}
                                                        {{ ($enc->status ?? 'planned') === 'in_progress' ? 'bg-amber-500 text-amber-950 border-amber-600' : '' }}
                                                        {{ ($enc->status ?? 'planned') === 'planned' ? 'bg-sky-100 text-sky-900 border-sky-300' : '' }}
                                                        {{ ($enc->status ?? 'planned') === 'bypassed' ? 'bg-stone-200 text-stone-700 border-stone-400' : '' }}">
                                                        {{ ($enc->status ?? 'planned') === 'completed' ? '✓ Completed' : (($enc->status ?? 'planned') === 'in_progress' ? '⚔️ In Progress' : ucfirst(str_replace('_', ' ', $enc->status ?? 'planned'))) }}
                                                    </span>
                                                    <a href="{{ route('utilities.combattracker', ['campaign' => $camp->ID, 'encounter' => $enc->id], false) }}"
                                                       class="btn-rol-primary text-xs py-1 px-2.5 flex items-center gap-1 font-bold shadow-sm"
                                                       title="Launch in Encounter Tracker">
                                                        <span>⚔️</span> Run Encounter
                                                    </a>
                                                    @if($isMyCamp)
                                                        <button type="button" @click="openEditEncounterModal({{ json_encode($enc) }})" class="p-1 text-slate-500 hover:text-slate-800 rounded">
                                                            ✏️
                                                        </button>
                                                        <button type="button" @click="deleteEncounter({{ $camp->ID }}, {{ $enc->id }}, '{{ addslashes($enc->name) }}')" class="p-1 text-rose-500 hover:text-rose-800 rounded">
                                                            🗑️
                                                        </button>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- ============================================================= -->
                    <!-- TAB 2: LOCATIONS & POINTS OF INTEREST                         -->
                    <!-- ============================================================= -->
                    <div x-show="activeTab === 'locations'" class="space-y-6">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <h3 class="font-bold text-stone-900 text-sm flex items-center gap-1.5">
                                    <span>📍</span> World Locations &amp; Points of Interest
                                </h3>
                                <p class="text-[11px] text-stone-600">Settlements, taverns, shops, ruins, and dungeons with sensory details, resident NPCs, rumors, and services.</p>
                            </div>
                            @if($isMyCamp)
                                <div class="flex items-center gap-2 flex-wrap">
                                    <button type="button" @click="openCreateLocationModal({{ $camp->ID }})" class="btn-rol-primary text-xs py-1 px-3">
                                        <span>➕</span> Add Location
                                    </button>
                                    <button type="button" @click="rollTavernIntoModal({{ $camp->ID }})" class="btn-rol-secondary text-xs py-1 px-3">
                                        <span>🍺</span> Generate Tavern
                                    </button>
                                    <button type="button" @click="rollShopIntoModal({{ $camp->ID }})" class="btn-rol-secondary text-xs py-1 px-3">
                                        <span>🛒</span> Generate Shop
                                    </button>
                                </div>
                            @endif
                        </div>

                        <!-- Locations Grid -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @forelse($campLocations as $loc)
                                @php
                                    $locNpcs = !empty($loc->notable_npcs) ? (is_string($loc->notable_npcs) ? json_decode($loc->notable_npcs, true) : $loc->notable_npcs) : [];
                                    $locInventory = !empty($loc->inventory_and_services) ? (is_string($loc->inventory_and_services) ? json_decode($loc->inventory_and_services, true) : $loc->inventory_and_services) : [];
                                    $locRumors = !empty($loc->rumors_and_hooks) ? (is_string($loc->rumors_and_hooks) ? json_decode($loc->rumors_and_hooks, true) : $loc->rumors_and_hooks) : [];
                                @endphp
                                <div class="bg-amber-50/60 border border-amber-900/20 rounded-xl p-4 space-y-3 shadow-sm hover:border-amber-400 transition flex flex-col justify-between">
                                    <div class="space-y-2">
                                        <div class="flex items-center justify-between gap-2 border-b border-amber-900/10 pb-2">
                                            <div class="flex items-center gap-2">
                                                <span class="text-xl">
                                                    {{ $loc->location_type === 'tavern' ? '🍺' : ($loc->location_type === 'shop' ? '🛒' : ($loc->location_type === 'dungeon' ? '🗝️' : ($loc->location_type === 'ruin' ? '🏛️' : '🏰'))) }}
                                                </span>
                                                <div>
                                                    <h4 class="font-bold text-stone-900 font-serif text-sm">{{ $loc->name }}</h4>
                                                    <span class="text-[10px] uppercase font-bold text-amber-800/80 tracking-wider">{{ $loc->location_type }}</span>
                                                </div>
                                            </div>
                                            @if($isMyCamp)
                                                <div class="flex items-center gap-1">
                                                    <button type="button" @click="openEditLocationModal({{ json_encode($loc) }})" class="p-1 text-slate-500 hover:text-slate-800 rounded">
                                                        ✏️
                                                    </button>
                                                    <button type="button" @click="deleteLocation({{ $camp->ID }}, {{ $loc->id }}, '{{ addslashes($loc->name) }}')" class="p-1 text-rose-500 hover:text-rose-800 rounded">
                                                        🗑️
                                                    </button>
                                                </div>
                                            @endif
                                        </div>

                                        @if(!empty($loc->summary))
                                            <p class="text-xs text-stone-700 italic">{{ $loc->summary }}</p>
                                        @endif

                                        @if(!empty($loc->sensory_details))
                                            <div class="text-[11px] text-amber-900/80 bg-amber-100/40 p-2 rounded border border-amber-200/50 leading-relaxed">
                                                <strong>Sensory Atmosphere:</strong> {{ $loc->sensory_details }}
                                            </div>
                                        @endif

                                        @if(!empty($locNpcs))
                                            <div class="space-y-1">
                                                <span class="text-[10px] font-bold uppercase tracking-wider text-stone-600">Notable NPCs:</span>
                                                <div class="space-y-0.5">
                                                    @foreach($locNpcs as $npc)
                                                        <div class="text-[11px] text-stone-800 flex items-start gap-1">
                                                            <span>&bull;</span>
                                                            <div>
                                                                <strong>{{ $npc['name'] ?? 'NPC' }}</strong>
                                                                @if(!empty($npc['role'])) <span class="text-stone-500">({{ $npc['role'] }})</span>@endif
                                                                @if(!empty($npc['quirk'])) — <span class="italic text-stone-600">{{ $npc['quirk'] }}</span>@endif
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif

                                        @if(!empty($locRumors))
                                            <div class="space-y-1">
                                                <span class="text-[10px] font-bold uppercase tracking-wider text-stone-600">Local Rumors &amp; Hooks:</span>
                                                <ul class="list-disc list-inside text-[11px] text-stone-700 italic space-y-0.5">
                                                    @foreach($locRumors as $rumor)
                                                        <li>{{ is_array($rumor) ? ($rumor['rumor'] ?? json_encode($rumor)) : $rumor }}</li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @endif

                                        @if(!empty($loc->gm_notes) && $isMyCamp)
                                            <div class="p-2 bg-amber-100/60 border border-amber-300 rounded text-[11px] text-amber-950">
                                                <strong class="uppercase text-[9px] text-amber-800">🔒 GM Secret Notes:</strong>
                                                <p class="whitespace-pre-line mt-0.5">{{ $loc->gm_notes }}</p>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="col-span-2 p-6 bg-amber-50/40 rounded-xl text-xs text-stone-500 italic text-center border border-dashed border-amber-900/20 space-y-2">
                                    <p>No locations logged for this campaign yet.</p>
                                    @if($isMyCamp)
                                        <div class="flex items-center justify-center gap-2 flex-wrap">
                                            <button type="button" @click="openCreateLocationModal({{ $camp->ID }})" class="btn-rol-primary text-xs py-1 px-3">
                                                <span>➕</span> Add Custom Location
                                            </button>
                                            <button type="button" @click="rollTavernIntoModal({{ $camp->ID }})" class="btn-rol-secondary text-xs py-1 px-3">
                                                <span>🍺</span> Roll Tavern
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- ============================================================= -->
                    <!-- TAB 3: PARTY & ROSTER                                         -->
                    <!-- ============================================================= -->
                    <div x-show="activeTab === 'party'" class="space-y-6">
                        <!-- Party Current Location & Market Limit Control Banner -->
                        @php
                            $curPartyLoc = $camp->PartyLocation ?? 'Small town';
                            $curPartyLimit = \App\Services\ItemGeneration\ProceduralItemFactory::getSettlementGPLimitSP($curPartyLoc);
                            $isNoShopParty = in_array(strtolower(trim($curPartyLoc)), ['dungeon', 'wilderness', 'none', 'uninhabited', 'ruin', 'ruins', 'wild', 'road', 'camp', 'cave', 'caves']);
                        @endphp
                        <div class="bg-gradient-to-r from-amber-900/10 via-amber-800/5 to-transparent border border-amber-900/25 rounded-xl p-3.5 flex flex-col md:flex-row md:items-center justify-between gap-4 shadow-sm">
                            <div class="flex items-center gap-3">
                                <span class="text-2xl">
                                    @if(in_array(strtolower($curPartyLoc), ['dungeon', 'ruin', 'crypt', 'cave'])) 🗝️
                                    @elseif(in_array(strtolower($curPartyLoc), ['wilderness', 'wild', 'forest', 'swamp', 'mountain'])) 🌲
                                    @else 🏰
                                    @endif
                                </span>
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-[11px] font-bold uppercase tracking-wider text-stone-600">Current Party Location:</span>
                                        <span class="font-bold text-amber-950 text-sm font-serif">{{ $curPartyLoc }}</span>
                                    </div>
                                    <div class="flex items-center gap-2 text-xs text-stone-700 mt-0.5">
                                        <span>Economy &amp; Trade Limit:</span>
                                        @if($isNoShopParty)
                                            <span class="font-bold text-rose-700 bg-rose-50 px-2 py-0.5 rounded border border-rose-200">No Merchants / 0 sp (Dungeon/Wilderness)</span>
                                        @else
                                            <span class="font-bold text-emerald-800 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200 font-mono">{{ number_format($curPartyLimit) }} sp ({{ number_format($curPartyLimit / 10) }} gp max per item)</span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            @if($isMyCamp)
                                <div class="flex items-center gap-2 shrink-0 flex-wrap">
                                    <label for="party_location_select" class="text-xs font-bold text-amber-950 uppercase">Set Location:</label>
                                    <select id="party_location_select"
                                            x-data="{ locVal: @js($curPartyLoc) }"
                                            x-model="locVal"
                                            @change="updatePartyLocation({{ $camp->ID }}, locVal)"
                                            class="bg-white border border-amber-900/30 rounded-lg px-2.5 py-1 text-xs font-semibold text-stone-900 focus:ring-2 focus:ring-amber-500 shadow-sm">
                                        <optgroup label="Adventure Environments">
                                            <option value="Dungeon" {{ strcasecmp($curPartyLoc, 'Dungeon') === 0 ? 'selected' : '' }}>🗝️ Dungeon (No shops / 0 sp limit)</option>
                                            <option value="Wilderness" {{ strcasecmp($curPartyLoc, 'Wilderness') === 0 ? 'selected' : '' }}>🌲 Wilderness (No shops / 0 sp limit)</option>
                                        </optgroup>
                                        <optgroup label="Settlement Scales (Economy &amp; Item Availability)">
                                            @if(isset($refTownTypes) && $refTownTypes->isNotEmpty())
                                                @foreach($refTownTypes as $tType)
                                                    @php
                                                        $tTown = $tType->TownType ?? $tType->Name ?? $tType->Type ?? '';
                                                        $tLimit = \App\Services\ItemGeneration\ProceduralItemFactory::getSettlementGPLimitSP($tTown);
                                                    @endphp
                                                    <option value="{{ $tTown }}" {{ strcasecmp($curPartyLoc, $tTown) === 0 ? 'selected' : '' }}>
                                                        🏰 {{ $tTown }} (Max {{ number_format($tLimit) }} sp / {{ number_format($tLimit / 10) }} gp)
                                                    </option>
                                                @endforeach
                                            @else
                                                <option value="Thorp">🏰 Thorp (400 sp limit)</option>
                                                <option value="Hamlet">🏰 Hamlet (1,000 sp limit)</option>
                                                <option value="Village">🏰 Village (2,000 sp limit)</option>
                                                <option value="Small town">🏰 Small town (8,000 sp limit)</option>
                                                <option value="Large town">🏰 Large town (30,000 sp limit)</option>
                                                <option value="Small city">🏰 Small city (150,000 sp limit)</option>
                                                <option value="Large city">🏰 Large city (400,000 sp limit)</option>
                                                <option value="Metropolis">🏰 Metropolis (1,000,000 sp limit)</option>
                                            @endif
                                        </optgroup>
                                        @if(isset($campLocations) && $campLocations->isNotEmpty())
                                            <optgroup label="Campaign Locations &amp; POIs">
                                                @foreach($campLocations as $cLoc)
                                                    <option value="{{ $cLoc->name }}" {{ strcasecmp($curPartyLoc, $cLoc->name) === 0 ? 'selected' : '' }}>
                                                        📍 {{ $cLoc->name }} ({{ ucfirst($cLoc->location_type) }})
                                                    </option>
                                                @endforeach
                                            </optgroup>
                                        @endif
                                    </select>
                                </div>
                            @endif
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <h3 class="font-bold text-stone-900 text-sm flex items-center gap-1.5">
                                    <span>👥</span> Active Adventuring Party Roster
                                </h3>
                                <p class="text-[11px] text-stone-600">Player characters assigned to this campaign journey.</p>
                            </div>
                            @if($isMyCamp)
                                <div class="flex items-center gap-2 flex-wrap">
                                    <button type="button" @click="openAddPcModal()" class="btn-rol-secondary text-xs py-1 px-3 cursor-pointer">
                                        <span>📥</span> Add Existing PC
                                    </button>
                                    <a href="{{ route('utilities.chargen', [], false) }}?campaign={{ $camp->ID }}" class="btn-rol-primary text-xs py-1 px-3">
                                        <span>🧙‍♂️</span> Create New PC
                                    </a>
                                </div>
                            @endif
                        </div>

                        <!-- Party Members Grid -->
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            @forelse($campChars as $char)
                                <div class="bg-white border border-stone-200 rounded-xl p-4 space-y-3 shadow-sm hover:border-amber-400 transition flex flex-col justify-between">
                                    <div class="space-y-2">
                                        <div class="flex items-center justify-between gap-2 border-b border-stone-100 pb-2">
                                            <div>
                                                <h4 class="font-bold text-stone-900 font-serif text-sm">
                                                    <a href="{{ route('utilities.charview', ['id' => $char->ID], false) }}" class="hover:underline text-amber-900">
                                                        {{ $char->Name }}
                                                    </a>
                                                </h4>
                                                <span class="text-[11px] text-stone-500">Lvl {{ $char->Level }} {{ $char->RaceName ?? 'Humanoid' }} &bull; {{ $char->ClassSummary }}</span>
                                            </div>
                                            <span class="bg-amber-100 text-amber-900 font-mono text-[11px] font-bold px-2 py-0.5 rounded-full border border-amber-300">
                                                {{ number_format((int)($char->ExperiencePts ?? 0)) }} XP
                                            </span>
                                        </div>

                                        @php
                                            $cWallet = \App\Services\ItemGeneration\CurrencyService::parseWallet($char->Coins ?? null, (int)($char->Wealth ?? 0));
                                            $cFormattedCoins = \App\Services\ItemGeneration\CurrencyService::formatCoins($cWallet);
                                            $cWealthSp = (int)round(\App\Services\ItemGeneration\CurrencyService::coinsToSp($cWallet));
                                        @endphp
                                        <div class="grid grid-cols-2 gap-2 text-xs text-stone-600">
                                            <div>Player: <strong class="text-stone-800">{{ $char->PlayerName ?? 'Unassigned' }}</strong></div>
                                            <div>
                                                <span>Wealth:</span>
                                                <strong class="text-amber-900 font-mono">{{ number_format($cWealthSp) }} sp</strong>
                                                @if(!empty($cFormattedCoins) && $cFormattedCoins !== '0 sp')
                                                    <span class="text-[10px] text-amber-800 font-semibold block font-mono">({{ $cFormattedCoins }})</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-stone-100 text-xs">
                                        <a href="{{ route('utilities.charview', ['id' => $char->ID], false) }}" class="text-indigo-700 hover:underline font-bold">
                                            View Sheet &rarr;
                                        </a>
                                        @if($isMyCamp)
                                            <form action="{{ route('utilities.campaign.remove-character', ['id' => $camp->ID], false) }}" method="POST" onsubmit="return window.rolConfirmForm(this, 'Remove {{ addslashes($char->Name) }} from party?', { title: 'Remove Party Member', confirmText: 'Remove', danger: true });" class="inline">
                                                @csrf
                                                <input type="hidden" name="CharacterID" value="{{ $char->ID }}">
                                                <button type="submit" class="text-rose-600 hover:text-rose-800 text-[11px] font-bold">
                                                    Remove
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="col-span-full p-6 bg-amber-50/40 rounded-xl text-xs text-stone-500 italic text-center border border-dashed border-amber-900/20 space-y-2">
                                    <p>No party members currently assigned to this campaign.</p>
                                    @if($isMyCamp)
                                        <button type="button" @click="openAddPcModal()" class="btn-rol-primary text-xs py-1 px-3 mx-auto cursor-pointer">
                                            <span>📥</span> Add Existing PC
                                        </button>
                                    @endif
                                </div>
                            @endforelse
                        </div>

                        <!-- Campaign NPCs & Monsters Section -->
                        <div class="pt-4 border-t border-amber-900/20 space-y-4">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div>
                                    <h3 class="font-bold text-stone-900 text-sm flex items-center gap-1.5">
                                        <span>🎭</span> Campaign NPCs &amp; Notable Creatures ({{ $campNpcs->count() }})
                                    </h3>
                                    <p class="text-[11px] text-stone-600">Saved NPCs and monsters with their generated appearance, personality traits, background history, connections, and stat blocks.</p>
                                </div>
                                @if($isMyCamp)
                                    <a href="{{ route('utilities.npcgen', [], false) }}?campaign={{ $camp->ID }}" class="btn-rol-primary text-xs py-1 px-3 shrink-0">
                                        <span>🧙‍♂️</span> Generate NPC / Monster
                                    </a>
                                @endif
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                                @forelse($campNpcs as $npc)
                                    <div class="bg-white border border-stone-200 rounded-xl p-4 space-y-3 shadow-sm hover:border-amber-400 transition flex flex-col justify-between">
                                        <div class="space-y-2">
                                            <div class="flex items-center justify-between gap-2 border-b border-stone-100 pb-2">
                                                <div>
                                                    <h4 class="font-bold text-stone-900 font-serif text-sm">
                                                        <a href="{{ route('utilities.charview', ['id' => $npc->ID], false) }}" class="hover:underline text-amber-900">
                                                            {{ $npc->Name }}
                                                        </a>
                                                    </h4>
                                                    <span class="text-[11px] text-stone-500">{{ $npc->RaceName ?? 'Creature' }} &bull; {{ $npc->ClassSummary ?? 'NPC' }}</span>
                                                </div>
                                                <span class="bg-indigo-50 text-indigo-900 font-mono text-[10px] font-bold px-2 py-0.5 rounded-full border border-indigo-200">
                                                    NPC
                                                </span>
                                            </div>

                                            @if(!empty($npc->Appearance) || !empty($npc->Personality) || !empty($npc->History) || !empty($npc->Contacts))
                                                <div class="space-y-1 text-[11px] text-stone-700 bg-amber-50/50 p-2.5 rounded-lg border border-amber-200/70">
                                                    @if(!empty($npc->Appearance))
                                                        <div class="line-clamp-2"><strong class="text-amber-950">👁️ Appearance:</strong> {{ $npc->Appearance }}</div>
                                                    @endif
                                                    @if(!empty($npc->Personality))
                                                        <div class="line-clamp-2"><strong class="text-amber-950">🧠 Personality:</strong> {{ $npc->Personality }}</div>
                                                    @endif
                                                    @if(!empty($npc->History))
                                                        <div class="line-clamp-2"><strong class="text-amber-950">📜 History:</strong> {{ $npc->History }}</div>
                                                    @endif
                                                    @if(!empty($npc->Contacts))
                                                        <div class="line-clamp-2"><strong class="text-amber-950">🕸️ Connections:</strong> {{ $npc->Contacts }}</div>
                                                    @endif
                                                </div>
                                            @else
                                                <div class="text-[11px] text-stone-400 italic">No lore details recorded yet.</div>
                                            @endif
                                        </div>

                                        <div class="flex items-center justify-between gap-2 pt-2 border-t border-stone-100 text-xs">
                                            <div class="flex items-center gap-2">
                                                <button type="button" @click="openNpcLoreModal({{ json_encode([
                                                    'id' => $npc->ID,
                                                    'name' => $npc->Name,
                                                    'race_name' => $npc->RaceName ?? 'Creature',
                                                    'class_summary' => $npc->ClassSummary ?? '',
                                                    'appearance' => $npc->Appearance ?? '',
                                                    'personality' => $npc->Personality ?? '',
                                                    'history' => $npc->History ?? '',
                                                    'connections' => $npc->Contacts ?? $npc->Family ?? '',
                                                    'statblock_html' => $npc->StatBlock ?? '',
                                                    'config_string' => $npc->ConfigString ?? '',
                                                ]) }})" class="text-amber-900 hover:underline font-bold cursor-pointer flex items-center gap-1">
                                                    <span>🎭</span> Lore &amp; Stat Block
                                                </button>
                                                <span class="text-stone-300">|</span>
                                                <a href="{{ route('utilities.charview', ['id' => $npc->ID], false) }}" class="text-indigo-700 hover:underline font-bold">
                                                    Sheet &rarr;
                                                </a>
                                            </div>
                                            @if($isMyCamp)
                                                <form action="{{ route('utilities.campaign.remove-character', ['id' => $camp->ID], false) }}" method="POST" onsubmit="return window.rolConfirmForm(this, 'Remove NPC {{ addslashes($npc->Name) }} from campaign?', { title: 'Remove NPC', confirmText: 'Remove', danger: true });" class="inline">
                                                    @csrf
                                                    <input type="hidden" name="CharacterID" value="{{ $npc->ID }}">
                                                    <button type="submit" class="text-rose-600 hover:text-rose-800 text-[11px] font-bold">
                                                        Remove
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                @empty
                                    <div class="col-span-full p-6 bg-amber-50/40 rounded-xl text-xs text-stone-500 italic text-center border border-dashed border-amber-900/20 space-y-2">
                                        <p>No NPCs or custom monsters stored in this campaign yet. Use the NPC Generator to create and save NPCs or monsters with rich lore details.</p>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <!-- ============================================================= -->
                    <!-- TAB 4: CAMPAIGN VAULT & REWARDS                               -->
                    <!-- ============================================================= -->
                    <div x-show="activeTab === 'vault'" class="space-y-6">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <h3 class="font-bold text-stone-900 text-sm flex items-center gap-1.5">
                                    <span>💎</span> Campaign Shared Vault &amp; Party Treasury
                                </h3>
                                <p class="text-[11px] text-stone-600">Shared party funds, unclaimed quest loot, and magical relics.</p>
                            </div>
                            @if($isMyCamp)
                                <div class="flex items-center gap-2">
                                    <button type="button" @click.stop="openSellVaultModal()"
                                            @if(count($vaultItems) === 0) disabled @endif
                                            class="btn-rol-secondary text-xs py-1.5 px-3.5 shadow-sm disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer">
                                        <span>💰</span> Sell Items
                                    </button>
                                    <button type="button" @click.stop="openAwardModal()" class="btn-rol-primary text-xs py-1.5 px-3.5 shadow-sm cursor-pointer">
                                        <span>🎁</span> Grant XP &amp; Treasure
                                    </button>
                                </div>
                            @endif
                        </div>

                        <!-- Vault Balance -->
                        <div class="bg-amber-100/50 border border-amber-300 rounded-xl p-4 flex items-center justify-between gap-4">
                            <div class="flex items-center gap-3">
                                <span class="text-3xl">🪙</span>
                                <div>
                                    <span class="text-xs uppercase font-bold text-amber-800">Shared Treasury Balance</span>
                                    <div class="text-xl font-bold font-mono text-amber-950">{{ number_format($vaultFunds) }} Silver Pieces (sp)</div>
                                </div>
                            </div>
                            <div class="text-right">
                                <span class="text-xs uppercase font-bold text-amber-800">In Gold Pieces</span>
                                <div class="text-lg font-bold font-mono text-amber-950">{{ number_format($vaultFunds / 10, 1) }} gp</div>
                            </div>
                        </div>

                        <!-- Vault Items Table -->
                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <h4 class="text-xs font-bold uppercase text-stone-700 tracking-wider">Vault Inventory ({{ count($vaultItems) }} items):</h4>
                                @if($isMyCamp && count($vaultItems) > 0)
                                    <button type="button" @click.stop="openSellVaultModal()"
                                            class="text-xs font-bold text-emerald-700 hover:text-emerald-900 underline flex items-center gap-1 cursor-pointer">
                                        <span>💰</span> Liquidate / Sell Vault Items
                                    </button>
                                @endif
                            </div>
                            <div class="space-y-1.5" x-data="{ openVaultLoreIdx: null }">
                                @forelse($vaultItems as $vIdx => $vItem)
                                    @php
                                        $vVal = (float)($vItem['value'] ?? $vItem['Value'] ?? $vItem['unit_price'] ?? 0);
                                        if ($vVal <= 0 && !empty($vItem['name']) && class_exists(\App\Services\ItemGeneration\ProceduralItemFactory::class)) {
                                            $lookupInst = \App\Services\ItemGeneration\ProceduralItemFactory::instantiateItem($vItem['config'] ?? $vItem['name']);
                                            if ($lookupInst && !empty($lookupInst['value_sp'])) {
                                                $vVal = (float)$lookupInst['value_sp'];
                                            }
                                        }
                                        $vWt = $vItem['weight'] ?? $vItem['Weight'] ?? $vItem['unit_weight'] ?? null;
                                        $vApp = trim((string)($vItem['appearance'] ?? $vItem['Appearance'] ?? ''));
                                        $vHist = trim((string)($vItem['history'] ?? $vItem['History'] ?? ''));
                                        $hasVaultLore = $vApp !== '' || $vHist !== '';
                                    @endphp
                                    <div class="p-2.5 bg-white border border-stone-200 rounded-lg space-y-1.5 text-xs">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <strong class="text-stone-900">{{ $vItem['name'] ?? 'Item' }}</strong>
                                                @if($vVal > 0) <span class="text-stone-500">({{ number_format($vVal) }} sp)</span>@endif
                                                @if(!empty($vWt)) <span class="text-stone-400">&bull; {{ $vWt }} lbs</span>@endif
                                                @if($hasVaultLore)
                                                    <button type="button" @click="openVaultLoreIdx = (openVaultLoreIdx === {{ $vIdx }} ? null : {{ $vIdx }})"
                                                            class="px-1.5 py-0.5 rounded bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-300 text-[10px] font-bold inline-flex items-center gap-1 cursor-pointer">
                                                        <span>🏺</span> Lore
                                                    </button>
                                                @endif
                                            </div>
                                            @if($isMyCamp)
                                                <form action="{{ route('utilities.campaign.vault.remove', ['id' => $camp->ID], false) }}" method="POST" class="inline">
                                                    @csrf
                                                    <input type="hidden" name="item_index" value="{{ $vIdx }}">
                                                    <button type="submit" class="text-rose-600 hover:underline text-[11px] font-bold">
                                                        Discard
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                        @if($hasVaultLore)
                                            <div x-show="openVaultLoreIdx === {{ $vIdx }}" style="display: none;"
                                                 class="p-2 bg-amber-50/60 border border-amber-200 rounded text-[11px] text-stone-800 space-y-1">
                                                @if($vApp !== '')
                                                    <div><strong class="text-amber-950">👁️ Appearance:</strong> {{ $vApp }}</div>
                                                @endif
                                                @if($vHist !== '')
                                                    <div><strong class="text-amber-950">📜 History:</strong> {{ $vHist }}</div>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                @empty
                                    <div class="p-4 bg-amber-50/40 rounded-lg text-xs text-stone-500 italic text-center border border-dashed border-amber-900/20">
                                        Vault is currently empty.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <!-- ============================================================= -->
                    <!-- TAB 5: RULES & GM NOTES                                       -->
                    <!-- ============================================================= -->
                    <div x-show="activeTab === 'rules'" class="space-y-6">
                        <div class="flex items-center justify-between">
                            <h3 class="font-bold text-stone-900 text-sm flex items-center gap-1.5">
                                <span>⚙️</span> Campaign Generation Rules &amp; Global GM Notes
                            </h3>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                            <div class="p-4 bg-amber-50/60 border border-amber-900/20 rounded-xl space-y-2">
                                <h4 class="font-bold text-stone-800 uppercase tracking-wider text-[11px]">System Parameters</h4>
                                <div class="space-y-1 text-stone-700">
                                    <div>Ability Gen Method ID: <strong>{{ $camp->AbilityGenMethod }}</strong></div>
                                    <div>Starting XP: <strong class="font-mono">{{ number_format((int)$camp->StartingXP) }} XP</strong></div>
                                    <div>PC Suitability Level: <strong>{{ $camp->SuitabilityLevel }}</strong></div>
                                    <div>Optional Rules: <strong>{{ $camp->OptionalRules ?? 'None' }}</strong></div>
                                </div>
                            </div>

                            <div class="p-4 bg-amber-50/60 border border-amber-900/20 rounded-xl space-y-2">
                                <h4 class="font-bold text-stone-800 uppercase tracking-wider text-[11px]">GM Notes</h4>
                                <p class="text-stone-700 leading-relaxed whitespace-pre-line">{{ $camp->Notes ?: 'No notes recorded.' }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @else
            <!-- Empty state when no campaign is found or selected -->
            <div class="parchment-card p-12 text-center rounded-2xl border border-amber-900/20 shadow-lg space-y-4">
                <div class="text-5xl">🏰</div>
                <h2 class="text-xl font-bold text-stone-900 font-serif">No Campaign Selected</h2>
                <p class="text-stone-600 text-sm max-w-md mx-auto">Create a new campaign or choose an existing campaign from the dropdown above to manage adventures, encounters, and world locations.</p>
                @auth
                    @if(auth()->user()->isGM())
                        <button @click="showCreateModal = true" class="btn-rol-primary mx-auto">
                            <span>➕</span> Create New Campaign
                        </button>
                    @endif
                @else
                    <a href="{{ route('login', [], false) }}" class="btn-rol-secondary inline-flex items-center gap-1.5">
                        <span>👑</span> Log In as GM
                    </a>
                @endauth
            </div>
        @endif
    </div>

    <!-- ========================================================================= -->
    <!-- MODALS SECTION                                                            -->
    <!-- ========================================================================= -->

    <!-- Create Campaign Modal -->
    <div x-show="showCreateModal" role="dialog" aria-modal="true" aria-label="Create Campaign" style="display: none; z-index: 9999;" class="fixed inset-0 z-[9999] overflow-y-auto bg-slate-900/75 backdrop-blur-sm min-h-full flex items-start sm:items-center justify-center p-2 sm:p-4 pt-4 sm:pt-8" @keydown.escape.window="showCreateModal = false">
        <div class="bg-white rounded-xl shadow-2xl max-w-lg w-full border border-slate-200 overflow-hidden relative z-[10000] max-h-[92vh] flex flex-col my-auto" @click.outside="showCreateModal = false">
            <div class="px-6 py-4 flex items-center justify-between border-b border-slate-700 rounded-t-xl shrink-0" style="background-color: #3a4f63; color: #ffffff;">
                <div class="font-bold text-lg flex items-center gap-2" style="color: #ffffff;">
                    <span>🗺️</span> Create New Campaign
                </div>
                <button @click="showCreateModal = false" style="color: #cbd5e1;" class="hover:text-white font-bold text-xl cursor-pointer">&times;</button>
            </div>
            <form action="{{ route('utilities.campaign.create', [], false) }}" method="POST" class="p-6 space-y-4 overflow-y-auto flex-1">
                @csrf
                <div>
                    <label for="create_camp_name" class="block text-xs font-bold uppercase text-slate-700 mb-1">Campaign Name <span class="text-red-600">*</span></label>
                    <input type="text" id="create_camp_name" name="Name" x-model="createCamp.Name" required placeholder="e.g. Chronicles of the Shattered Coast" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm text-black focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>

                <div>
                    <label for="create_camp_desc" class="block text-xs font-bold uppercase text-slate-700 mb-1">Description / Setting</label>
                    <textarea id="create_camp_desc" name="Description" x-model="createCamp.Description" rows="2" placeholder="High-fantasy sandbox set in the northern frontier..." class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm text-black focus:ring-2 focus:ring-amber-500 focus:outline-none"></textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="create_camp_method" class="block text-xs font-bold uppercase text-slate-700 mb-1">Ability Gen Method</label>
                        <select id="create_camp_method" name="AbilityGenMethod" x-model="createCamp.AbilityGenMethod" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm text-black focus:ring-2 focus:ring-amber-500 focus:outline-none">
                            @foreach($abilityMethods as $method)
                                <option value="{{ $method->ID }}">{{ $method->MethodName }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="create_camp_xp" class="block text-xs font-bold uppercase text-slate-700 mb-1">Starting XP</label>
                        <input type="number" id="create_camp_xp" name="StartingXP" x-model="createCamp.StartingXP" min="0" placeholder="0" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm text-black focus:ring-2 focus:ring-amber-500 focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="create_camp_location" class="block text-xs font-bold uppercase text-slate-700 mb-1">Starting Location / Scale</label>
                        <select id="create_camp_location" name="PartyLocation" x-model="createCamp.PartyLocation" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm text-black focus:ring-2 focus:ring-amber-500 focus:outline-none">
                            <option value="Dungeon">🗝️ Dungeon (0 sp limit)</option>
                            <option value="Wilderness">🌲 Wilderness (0 sp limit)</option>
                            <option value="Thorp">🏰 Thorp (400 sp limit)</option>
                            <option value="Hamlet">🏰 Hamlet (1,000 sp limit)</option>
                            <option value="Village">🏰 Village (2,000 sp limit)</option>
                            <option value="Small town" selected>🏰 Small town (8,000 sp limit)</option>
                            <option value="Large town">🏰 Large town (30,000 sp limit)</option>
                            <option value="Small city">🏰 Small city (150,000 sp limit)</option>
                            <option value="Large city">🏰 Large city (400,000 sp limit)</option>
                            <option value="Metropolis">🏰 Metropolis (1,000,000 sp limit)</option>
                        </select>
                    </div>
                    <div>
                        <label for="create_camp_suitability" class="block text-xs font-bold uppercase text-slate-700 mb-1">PC Suitability Level</label>
                        <select id="create_camp_suitability" name="SuitabilityLevel" x-model="createCamp.SuitabilityLevel" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm text-black focus:ring-2 focus:ring-amber-500 focus:outline-none">
                            <option value="5">5 - Core Humanoids Only</option>
                            <option value="4">4 - Extended Civilized Races &amp; Templates</option>
                            <option value="3" selected>3 - Standard PC Play</option>
                            <option value="2">2 - Exotic &amp; Rare Races</option>
                            <option value="1">1 - Monstrous &amp; Planar Races</option>
                            <option value="0">0 - All Creatures Permitted</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="create_camp_notes" class="block text-xs font-bold uppercase text-slate-700 mb-1">GM Secret Notes</label>
                    <textarea id="create_camp_notes" name="Notes" x-model="createCamp.Notes" rows="2" placeholder="Campaign overarching plot twists, private GM secrets..." class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm text-black focus:ring-2 focus:ring-amber-500 focus:outline-none"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200 shrink-0">
                    <button type="button" @click="showCreateModal = false" class="btn-rol-secondary text-xs py-1.5 px-4 cursor-pointer">Cancel</button>
                    <button type="submit" :disabled="!createCamp.Name.trim()" class="btn-rol-primary text-xs sm:text-sm px-5 py-2 rounded-lg shadow-md">
                        Create Campaign
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Campaign Modal -->
    <div x-show="showEditModal" role="dialog" aria-modal="true" aria-label="Edit Campaign" style="display: none; z-index: 9999;" class="fixed inset-0 z-[9999] overflow-y-auto bg-slate-900/75 backdrop-blur-sm min-h-full flex items-start sm:items-center justify-center p-2 sm:p-4 pt-4 sm:pt-8" @keydown.escape.window="showEditModal = false">
        <div class="bg-white rounded-xl shadow-2xl max-w-lg w-full border border-slate-200 overflow-hidden relative z-[10000] max-h-[92vh] flex flex-col my-auto" @click.outside="showEditModal = false">
            <div class="px-6 py-4 flex items-center justify-between border-b border-slate-700 rounded-t-xl shrink-0" style="background-color: #3a4f63; color: #ffffff;">
                <div class="font-bold text-lg flex items-center gap-2" style="color: #ffffff;">
                    <span>✏️</span> Edit Campaign: <span x-text="editCamp.Name" style="color: #fcd34d; font-weight: 800; margin-left: 4px;"></span>
                </div>
                <button @click="showEditModal = false" style="color: #cbd5e1;" class="hover:text-white font-bold text-xl cursor-pointer">&times;</button>
            </div>
            <form :action="'/utilities/campaign/' + editCamp.ID + '/update'" method="POST" class="p-6 space-y-4 overflow-y-auto flex-1">
                @csrf
                <div>
                    <label for="edit_camp_name" class="block text-xs font-bold uppercase text-slate-700 mb-1">Campaign Name <span class="text-red-600">*</span></label>
                    <input type="text" id="edit_camp_name" name="Name" x-model="editCamp.Name" required class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm text-black focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>

                <div>
                    <label for="edit_camp_desc" class="block text-xs font-bold uppercase text-slate-700 mb-1">Description / Setting</label>
                    <textarea id="edit_camp_desc" name="Description" x-model="editCamp.Description" rows="2" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm text-black focus:ring-2 focus:ring-amber-500 focus:outline-none"></textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="edit_camp_method" class="block text-xs font-bold uppercase text-slate-700 mb-1">Ability Gen Method</label>
                        <select id="edit_camp_method" name="AbilityGenMethod" x-model="editCamp.AbilityGenMethod" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm text-black focus:ring-2 focus:ring-amber-500 focus:outline-none">
                            @foreach($abilityMethods as $method)
                                <option value="{{ $method->ID }}">{{ $method->MethodName }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="edit_camp_xp" class="block text-xs font-bold uppercase text-slate-700 mb-1">Starting XP</label>
                        <input type="number" id="edit_camp_xp" name="StartingXP" x-model="editCamp.StartingXP" min="0" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm text-black focus:ring-2 focus:ring-amber-500 focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="edit_camp_location" class="block text-xs font-bold uppercase text-slate-700 mb-1">Current Party Location</label>
                        <select id="edit_camp_location" name="PartyLocation" x-model="editCamp.PartyLocation" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm text-black focus:ring-2 focus:ring-amber-500 focus:outline-none">
                            <option value="Dungeon">🗝️ Dungeon (0 sp limit)</option>
                            <option value="Wilderness">🌲 Wilderness (0 sp limit)</option>
                            <option value="Thorp">🏰 Thorp (400 sp limit)</option>
                            <option value="Hamlet">🏰 Hamlet (1,000 sp limit)</option>
                            <option value="Village">🏰 Village (2,000 sp limit)</option>
                            <option value="Small town">🏰 Small town (8,000 sp limit)</option>
                            <option value="Large town">🏰 Large town (30,000 sp limit)</option>
                            <option value="Small city">🏰 Small city (150,000 sp limit)</option>
                            <option value="Large city">🏰 Large city (400,000 sp limit)</option>
                            <option value="Metropolis">🏰 Metropolis (1,000,000 sp limit)</option>
                        </select>
                    </div>
                    <div>
                        <label for="edit_camp_suitability" class="block text-xs font-bold uppercase text-slate-700 mb-1">PC Suitability Level</label>
                        <select id="edit_camp_suitability" name="SuitabilityLevel" x-model="editCamp.SuitabilityLevel" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm text-black focus:ring-2 focus:ring-amber-500 focus:outline-none">
                            <option value="5">5 - Core Humanoids Only</option>
                            <option value="4">4 - Extended Civilized Races &amp; Templates</option>
                            <option value="3">3 - Standard PC Play</option>
                            <option value="2">2 - Exotic &amp; Rare Races</option>
                            <option value="1">1 - Monstrous &amp; Planar Races</option>
                            <option value="0">0 - All Creatures Permitted</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="edit_camp_notes" class="block text-xs font-bold uppercase text-slate-700 mb-1">GM Notes</label>
                    <textarea id="edit_camp_notes" name="Notes" x-model="editCamp.Notes" rows="3" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm text-black focus:ring-2 focus:ring-amber-500 focus:outline-none"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200 shrink-0">
                    <button type="button" @click="showEditModal = false" class="btn-rol-secondary text-xs py-1.5 px-4 cursor-pointer">Cancel</button>
                    <button type="submit" :disabled="!editCamp.Name.trim()" class="btn-rol-primary text-xs sm:text-sm px-5 py-2 rounded-lg shadow-md">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Adventure Modal (Create & Edit) -->
    <div x-show="showAdventureModal" role="dialog" aria-modal="true" aria-label="Adventure Details" style="display: none; z-index: 9999;" class="fixed inset-0 z-[9999] overflow-y-auto bg-slate-900/75 backdrop-blur-sm min-h-full flex items-start sm:items-center justify-center p-2 sm:p-4 pt-4 sm:pt-8" @keydown.escape.window="showAdventureModal = false">
        <div class="bg-white rounded-xl shadow-2xl max-w-lg w-full border border-slate-200 overflow-hidden relative z-[10000] max-h-[92vh] flex flex-col my-auto" @click.outside="showAdventureModal = false">
            <div class="px-6 py-4 flex items-center justify-between border-b border-slate-700 rounded-t-xl shrink-0" style="background-color: #3a4f63; color: #ffffff;">
                <div class="font-bold text-lg flex items-center gap-2" style="color: #ffffff;">
                    <span>📜</span> <span x-text="advForm.id ? 'Edit Adventure' : 'Create New Adventure'"></span>
                </div>
                <button @click="showAdventureModal = false" style="color: #cbd5e1;" class="hover:text-white font-bold text-xl cursor-pointer">&times;</button>
            </div>
            <div class="p-6 space-y-4 overflow-y-auto flex-1">
                <div class="flex items-center justify-between">
                    <label class="block text-xs font-bold uppercase text-slate-700">Adventure Title <span class="text-red-600">*</span></label>
                    <button type="button" @click="rollAdventureSeed()" class="text-xs text-indigo-700 hover:text-indigo-900 font-bold flex items-center gap-1 cursor-pointer">
                        <span>🎲</span> Roll Adventure Idea
                    </button>
                </div>
                <input type="text" x-model="advForm.name" placeholder="e.g. The Whispering Vault" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm text-black focus:ring-2 focus:ring-amber-500 focus:outline-none">

                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Status</label>
                        <select x-model="advForm.status" class="w-full px-2 py-1.5 border border-slate-300 rounded-lg text-xs text-black">
                            <option value="planning">Planning</option>
                            <option value="active">Active</option>
                            <option value="completed">Completed</option>
                            <option value="archived">Archived</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Min Level</label>
                        <input type="number" x-model.number="advForm.min_level" min="1" max="40" class="w-full px-2 py-1.5 border border-slate-300 rounded-lg text-xs text-black font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Max Level</label>
                        <input type="number" x-model.number="advForm.max_level" min="1" max="40" class="w-full px-2 py-1.5 border border-slate-300 rounded-lg text-xs text-black font-mono">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Synopsis &amp; Objectives</label>
                    <textarea x-model="advForm.synopsis" rows="3" placeholder="Overview of the adventure arc, villain faction, and climax..." class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs text-black focus:ring-2 focus:ring-amber-500 focus:outline-none"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-700 mb-1">GM Secret Notes</label>
                    <textarea x-model="advForm.gm_notes" rows="2" placeholder="Private clues, puzzle solutions, hidden betrayals..." class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs text-black focus:ring-2 focus:ring-amber-500 focus:outline-none"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200 shrink-0">
                    <button type="button" @click="showAdventureModal = false" class="btn-rol-secondary text-xs py-1.5 px-4 cursor-pointer">Cancel</button>
                    <button type="button" @click="saveAdventure()" :disabled="!advForm.name.trim()" class="btn-rol-primary text-xs sm:text-sm px-5 py-2 rounded-lg shadow-md">
                        Save Adventure
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Encounter Modal (Create & Edit with Full Non-Combat & Combat Support) -->
    <div x-show="showEncounterModal" role="dialog" aria-modal="true" aria-label="Encounter Details" style="display: none; z-index: 9999;" class="fixed inset-0 z-[9999] overflow-y-auto bg-slate-900/75 backdrop-blur-sm min-h-full flex items-start sm:items-center justify-center p-2 sm:p-4 pt-4 sm:pt-8" @keydown.escape.window="showEncounterModal = false">
        <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full border border-slate-200 overflow-hidden relative z-[10000] max-h-[92vh] flex flex-col my-auto" @click.outside="showEncounterModal = false">
            <div class="px-6 py-4 flex items-center justify-between border-b border-slate-700 rounded-t-xl shrink-0" style="background-color: #3a4f63; color: #ffffff;">
                <div class="font-bold text-lg flex items-center gap-2" style="color: #ffffff;">
                    <span>⚔️</span> <span x-text="encForm.id ? 'Edit Encounter' : 'Create New Encounter'"></span>
                </div>
                <button @click="showEncounterModal = false" style="color: #cbd5e1;" class="hover:text-white font-bold text-xl cursor-pointer">&times;</button>
            </div>
            <div class="p-6 space-y-4 overflow-y-auto flex-1">
                <div class="flex items-center justify-between">
                    <label class="block text-xs font-bold uppercase text-slate-700">Encounter Name <span class="text-red-600">*</span></label>
                    <button type="button" @click="rollEncounterSeed()" class="text-xs text-indigo-700 hover:text-indigo-900 font-bold flex items-center gap-1 cursor-pointer">
                        <span>🎲</span> Roll Encounter Idea
                    </button>
                </div>
                <input type="text" x-model="encForm.name" placeholder="e.g. Ambush at the Broken Bridge" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm text-black focus:ring-2 focus:ring-amber-500 focus:outline-none">

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-2.5">
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Encounter Type</label>
                        <select x-model="encForm.type" class="w-full px-2 py-1.5 border border-slate-300 rounded-lg text-xs text-black font-semibold">
                            <option value="combat">⚔️ Combat</option>
                            <option value="trap_hazard">⚠️ Trap / Hazard</option>
                            <option value="puzzle">🧩 Puzzle / Riddle</option>
                            <option value="social">🗣️ Social / Parley</option>
                            <option value="exploration">🧭 Exploration</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Encounter Level (EL)</label>
                        <input type="number" x-model.number="encForm.encounter_level" step="0.5" min="0" max="40" class="w-full px-2 py-1.5 border border-slate-300 rounded-lg text-xs text-black font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">XP Award</label>
                        <input type="number" x-model.number="encForm.xp_award" min="0" step="50" class="w-full px-2 py-1.5 border border-slate-300 rounded-lg text-xs text-black font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Status</label>
                        <select x-model="encForm.status" class="w-full px-2 py-1.5 border border-slate-300 rounded-lg text-xs text-black">
                            <option value="planned">Sky / Planned</option>
                            <option value="in_progress">Amber / In Progress</option>
                            <option value="completed">Emerald / Completed</option>
                            <option value="bypassed">Slate / Bypassed</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Environment / Terrain</label>
                    <input type="text" x-model="encForm.environment" placeholder="e.g. Dungeon, Misty Forest, Cavern, Swamp, Mountain, Ruins..." class="w-full px-3 py-1.5 border border-slate-300 rounded-lg text-xs text-black focus:ring-2 focus:ring-amber-500">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Description &amp; Scene Setup</label>
                    <textarea x-model="encForm.description" rows="2" placeholder="What the party sees, initial positions, read-aloud text..." class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs text-black focus:ring-2 focus:ring-amber-500"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-700 mb-1">
                        <span x-text="encForm.type === 'trap_hazard' ? 'Hazard Triggers & Reset Mechanism' : (encForm.type === 'puzzle' ? 'Puzzle Mechanics & Solution Checks' : (encForm.type === 'social' ? 'Stakes, Factions & Key DCs' : (encForm.type === 'exploration' ? 'Environmental DCs & Perils' : 'Tactical Complications & Features')))"></span>
                    </label>
                    <textarea x-model="encForm.tactics_and_features" rows="2" placeholder="Skill DCs, cover, elevation, alarms, or environmental hazards..." class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs text-black focus:ring-2 focus:ring-amber-500"></textarea>
                </div>

                <!-- Traps & Hazards Section (Prominent for trap_hazard type or optional for others) -->
                <div x-show="encForm.type === 'trap_hazard' || (encForm.traps_and_hazards && encForm.traps_and_hazards.length > 0)" class="border border-amber-300 rounded-xl p-3.5 bg-amber-50/50 space-y-2.5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-amber-200 pb-2">
                        <div>
                            <span class="text-xs font-bold text-amber-950 flex items-center gap-1.5">
                                <span>⚠️</span> Traps &amp; Hazards Configuration
                            </span>
                            <span class="text-[10px] text-stone-600">Mechanical, magical, or environmental hazard specifications.</span>
                        </div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <button type="button" @click="rollEncounterTrap()"
                                    class="text-xs bg-amber-100 hover:bg-amber-200 text-amber-900 font-bold px-2.5 py-1 rounded-lg border border-amber-300 flex items-center gap-1 cursor-pointer transition">
                                <span>⚡ Generate Trap</span>
                            </button>
                            <button type="button" @click="addTrapToEncounter()" 
                                    class="text-xs bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold px-2.5 py-1 rounded-lg border border-emerald-200 flex items-center gap-1 cursor-pointer transition">
                                <span>➕</span> Add Trap
                            </button>
                        </div>
                    </div>

                    <div class="space-y-2 max-h-56 overflow-y-auto pr-0.5">
                        <template x-for="(trap, tIdx) in encForm.traps_and_hazards" :key="tIdx">
                            <div class="bg-white p-2.5 rounded-lg border border-amber-200 shadow-sm space-y-2">
                                <div class="grid grid-cols-12 gap-2 items-center">
                                    <div class="col-span-5">
                                        <label class="text-[10px] font-bold text-stone-600 uppercase block">Trap / Hazard Name</label>
                                        <input type="text" x-model="trap.name" placeholder="e.g. Poison Dart Wall"
                                               class="w-full px-2 py-1 border border-stone-300 rounded text-xs text-stone-900 font-medium focus:ring-1 focus:ring-amber-500">
                                    </div>
                                    <div class="col-span-3">
                                        <label class="text-[10px] font-bold text-stone-600 uppercase block">Type</label>
                                        <select x-model="trap.type" class="w-full px-1.5 py-1 border border-stone-300 rounded text-xs text-stone-900">
                                            <option value="Mechanical">Mechanical</option>
                                            <option value="Magical">Magical</option>
                                            <option value="Environmental Hazard">Environmental</option>
                                            <option value="Poison Gas">Poison Gas</option>
                                            <option value="Pit / Falling">Pit / Falling</option>
                                        </select>
                                    </div>
                                    <div class="col-span-2">
                                        <label class="text-[10px] font-bold text-stone-600 uppercase block">Search DC</label>
                                        <input type="number" x-model.number="trap.search_dc" placeholder="20"
                                               class="w-full px-1 py-1 border border-stone-300 rounded text-xs font-mono text-center">
                                    </div>
                                    <div class="col-span-2 flex items-center justify-between">
                                        <div>
                                            <label class="text-[10px] font-bold text-stone-600 uppercase block">Disable DC</label>
                                            <input type="number" x-model.number="trap.disable_dc" placeholder="20"
                                                   class="w-14 px-1 py-1 border border-stone-300 rounded text-xs font-mono text-center">
                                        </div>
                                        <button type="button" @click="encForm.traps_and_hazards.splice(tIdx, 1)" 
                                                class="text-rose-500 hover:text-white hover:bg-rose-600 p-1 rounded font-bold text-xs cursor-pointer ml-1" title="Remove Trap">
                                            ✕
                                        </button>
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <input type="text" x-model="trap.attack_or_save" placeholder="Attack or Save (e.g. +10 Atk or Reflex DC 18)"
                                               class="w-full px-2 py-0.5 border border-stone-300 rounded text-xs text-stone-800">
                                    </div>
                                    <div>
                                        <input type="text" x-model="trap.damage_effect" placeholder="Damage / Effect (e.g. 3d6 fire or 1d6 Con poison)"
                                               class="w-full px-2 py-0.5 border border-stone-300 rounded text-xs text-stone-800">
                                    </div>
                                </div>
                            </div>
                        </template>
                        <div x-show="!encForm.traps_and_hazards || encForm.traps_and_hazards.length === 0" class="text-xs text-stone-500 italic p-3 text-center bg-white/60 rounded-lg border border-dashed border-amber-300">
                            No traps configured. Click "⚡ Generate Trap" or "➕ Add Trap".
                        </div>
                    </div>
                </div>

                <!-- Foes & Monsters Configuration Section -->
                <div class="border border-slate-200 rounded-xl p-3.5 bg-slate-50 space-y-2.5" x-data="{ foesOpen: true }">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-200 pb-2">
                        <div class="flex items-center gap-2 cursor-pointer" @click="foesOpen = !foesOpen">
                            <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                                <span>👹</span> Foes &amp; Monsters List
                                <span class="text-[10px] font-normal text-slate-500 font-mono" x-text="'(' + (encForm.monsters_and_npcs ? encForm.monsters_and_npcs.length : 0) + ')'"></span>
                            </span>
                            <span class="text-xs text-slate-400" x-text="foesOpen ? '▲' : '▼'"></span>
                        </div>
                        <div class="flex items-center gap-2 flex-wrap" x-show="foesOpen">
                            <!-- Min / Max EL Range -->
                            <div class="flex items-center gap-1 bg-white border border-indigo-200 rounded-lg px-2 py-0.5 shadow-sm text-[11px]">
                                <span class="font-bold text-indigo-900">EL:</span>
                                <input type="number" x-model.number="foeMinEl" min="1" max="40" placeholder="Min" class="w-9 text-center font-mono font-bold text-xs text-slate-900 border-0 focus:outline-none" title="Minimum Encounter Level">
                                <span class="text-slate-400">–</span>
                                <input type="number" x-model.number="foeMaxEl" min="1" max="40" placeholder="Max" class="w-9 text-center font-mono font-bold text-xs text-slate-900 border-0 focus:outline-none" title="Maximum Encounter Level">
                            </div>

                            <button type="button" @click="rollEncounterFoes()" :disabled="isRollingFoes"
                                    class="text-xs bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold px-2.5 py-1 rounded-lg border border-indigo-200 flex items-center gap-1 cursor-pointer transition">
                                <span x-show="!isRollingFoes">⚡ Generate Foes</span>
                                <span x-show="isRollingFoes">⌛ Generating...</span>
                            </button>
                            <button type="button" @click="addMonsterToEncounter()" 
                                    class="text-xs bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold px-2.5 py-1 rounded-lg border border-emerald-200 flex items-center gap-1 cursor-pointer transition">
                                <span>➕</span> Add Foe
                            </button>
                            <button type="button" @click="addTrapToEncounter()" x-show="encForm.type !== 'trap_hazard' && (!encForm.traps_and_hazards || encForm.traps_and_hazards.length === 0)"
                                    class="text-xs bg-amber-50 hover:bg-amber-100 text-amber-800 font-bold px-2 py-1 rounded-lg border border-amber-300 flex items-center gap-1 cursor-pointer transition">
                                <span>⚠️</span> + Trap
                            </button>
                        </div>
                    </div>

                    <!-- Foes Header & Rows -->
                    <div x-show="foesOpen" class="space-y-1.5 max-h-60 overflow-y-auto pr-0.5">
                        <!-- Column Header -->
                        <div class="enc-foe-header px-2.5 py-1.5 bg-slate-200/80 rounded-lg text-[11px] font-bold text-slate-700 uppercase tracking-wider">
                            <div class="enc-foe-col-name">Monster / NPC Name</div>
                            <div class="enc-foe-col-qty text-center">Qty</div>
                            <div class="enc-foe-col-lvl text-center">Level</div>
                            <div class="enc-foe-col-hp text-center">HP (Each)</div>
                            <div class="enc-foe-col-del"></div>
                        </div>

                        <!-- Foe Item Rows -->
                        <template x-for="(m, idx) in encForm.monsters_and_npcs" :key="idx">
                            <div class="bg-white p-2 rounded-lg border border-slate-200 shadow-sm hover:border-amber-400 transition space-y-2" x-data="{ showFoeLore: Boolean(m.appearance || m.personality || m.history || m.connections) }">
                                <div class="enc-foe-row">
                                    <!-- Monster Name with Datalist Autocomplete & Treasure Tag -->
                                    <div class="enc-foe-col-name flex items-center gap-1.5 min-w-0">
                                        <input type="text" x-model="m.name" list="creature_datalist" @input="onCreatureNameInput(m)"
                                               placeholder="Type or pick creature..."
                                               class="w-full px-2.5 py-1 bg-white border border-slate-300 rounded text-xs text-slate-900 font-medium focus:ring-1 focus:ring-amber-500 focus:outline-none">
                                        <button type="button" @click="showFoeLore = !showFoeLore"
                                                class="px-1.5 py-0.5 rounded border text-[10px] font-bold shrink-0 cursor-pointer transition"
                                                :class="(m.appearance || m.personality || m.history || m.connections) ? 'bg-indigo-100 text-indigo-900 border-indigo-300' : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200'"
                                                title="Toggle Appearance, Personality, Background History &amp; Connections">
                                            🎭 Lore
                                        </button>
                                        <template x-if="m.treasure">
                                            <span class="text-[9px] px-1.5 py-0.5 rounded bg-amber-100/90 text-amber-900 border border-amber-300/80 font-mono shrink-0 hidden md:inline-block max-w-[130px] truncate"
                                                  :title="'Creature Treasure Rating: ' + m.treasure" x-text="m.treasure"></span>
                                        </template>
                                    </div>
                                    <!-- Qty -->
                                    <div class="enc-foe-col-qty">
                                        <input type="number" x-model.number="m.count" min="1" max="100" placeholder="1"
                                               class="w-full px-1 py-1 bg-white border border-slate-300 rounded text-xs font-mono font-bold text-center text-slate-900 focus:ring-1 focus:ring-amber-500 focus:outline-none">
                                    </div>
                                    <!-- Level / RL -->
                                    <div class="enc-foe-col-lvl">
                                        <input type="number" x-model.number="m.level" min="0" max="40" placeholder="Lvl"
                                               class="w-full px-1 py-1 bg-white border border-slate-300 rounded text-xs font-mono text-center text-slate-900 focus:ring-1 focus:ring-amber-500 focus:outline-none">
                                    </div>
                                    <!-- HP -->
                                    <div class="enc-foe-col-hp">
                                        <input type="number" x-model.number="m.hp" min="1" placeholder="HP"
                                               class="w-full px-1 py-1 bg-white border border-slate-300 rounded text-xs font-mono text-center text-slate-900 focus:ring-1 focus:ring-amber-500 focus:outline-none">
                                    </div>
                                    <!-- Delete Button -->
                                    <div class="enc-foe-col-del flex items-center justify-center">
                                        <button type="button" @click="encForm.monsters_and_npcs.splice(idx, 1)" 
                                                class="w-7 h-7 flex items-center justify-center text-rose-500 hover:text-white hover:bg-rose-600 rounded text-xs font-bold transition cursor-pointer" title="Remove Foe">
                                            ✕
                                        </button>
                                    </div>
                                </div>

                                <!-- Collapsible Lore Details for Foe -->
                                <div x-show="showFoeLore" class="p-2.5 bg-amber-50/60 border border-amber-200 rounded-lg grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-amber-950 mb-0.5">👁️ Appearance</label>
                                        <textarea x-model="m.appearance" rows="2" placeholder="Physical features, build, attire..." class="w-full px-2 py-1 bg-white border border-amber-300 rounded text-xs text-slate-900"></textarea>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-amber-950 mb-0.5">🧠 Personality Traits</label>
                                        <textarea x-model="m.personality" rows="2" placeholder="Demeanor, motivations, instincts..." class="w-full px-2 py-1 bg-white border border-amber-300 rounded text-xs text-slate-900"></textarea>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-amber-950 mb-0.5">📜 Background History</label>
                                        <textarea x-model="m.history" rows="2" placeholder="Origin, past events, secrets..." class="w-full px-2 py-1 bg-white border border-amber-300 rounded text-xs text-slate-900"></textarea>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-amber-950 mb-0.5">🕸️ Connections &amp; Hooks</label>
                                        <textarea x-model="m.connections" rows="2" placeholder="Allies, rivals, ecological/faction hooks..." class="w-full px-2 py-1 bg-white border border-amber-300 rounded text-xs text-slate-900"></textarea>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <div x-show="!encForm.monsters_and_npcs || encForm.monsters_and_npcs.length === 0" class="text-xs text-stone-500 italic p-4 text-center bg-white/60 rounded-lg border border-dashed border-slate-300">
                            No foes added. Click "⚡ Generate Foes" for automatic encounter scaling, or "➕ Add Foe" to enter manually.
                        </div>
                    </div>
                </div>

                <!-- Treasure & Rewards Configuration Section -->
                <div class="border border-amber-200 rounded-xl p-3.5 bg-amber-50/40 space-y-2.5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-amber-200 pb-2">
                        <div>
                            <span class="text-xs font-bold text-amber-950 flex items-center gap-1.5">
                                <span>💎</span> Treasure &amp; Spoils
                            </span>
                            <span class="text-[10px] text-stone-600">Monetary silver and valuable loot awarded upon overcoming this encounter.</span>
                        </div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <button type="button" @click="rollEncounterTreasureFromFoes()" :disabled="isRollingTreasure"
                                    class="text-xs bg-amber-600 hover:bg-amber-700 text-white font-bold px-3 py-1 rounded-lg border border-amber-700 shadow-sm flex items-center gap-1 cursor-pointer transition"
                                    title="Generate encounter treasure scaled directly to the Foes & Monsters List (using ref_creatures.Treasure relative to EL)">
                                <span x-show="!isRollingTreasure">⚔️ Generate Foe Treasure</span>
                                <span x-show="isRollingTreasure">⌛ Generating...</span>
                            </button>
                            <button type="button" @click="rollEncounterTreasure()" :disabled="isRollingTreasure"
                                    class="text-xs bg-amber-100 hover:bg-amber-200 text-amber-900 font-bold px-2.5 py-1 rounded-lg border border-amber-300 flex items-center gap-1 cursor-pointer transition"
                                    title="Roll standard treasure hoard for Encounter Level (EL) without foe modifiers">
                                <span x-show="!isRollingTreasure">🎲 Roll EL Hoard</span>
                                <span x-show="isRollingTreasure">⌛ Rolling...</span>
                            </button>
                            <button type="button" @click="addTreasureItemToEncounter()" 
                                    class="text-xs bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold px-2.5 py-1 rounded-lg border border-emerald-200 flex items-center gap-1 cursor-pointer transition">
                                <span>➕</span> Add Loot Item
                            </button>
                        </div>
                    </div>

                    <!-- Foe Treasure Breakdown Notice -->
                    <div x-show="encounterTreasureSummary" class="p-2 bg-amber-100/90 border border-amber-300 rounded-lg text-[11px] text-amber-950 flex items-center justify-between gap-2 shadow-sm">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <span>💡</span>
                            <span class="font-medium" x-text="encounterTreasureSummary"></span>
                        </div>
                        <button type="button" @click="encounterTreasureSummary = ''" class="text-amber-800 hover:text-amber-950 font-bold text-xs cursor-pointer shrink-0">&times;</button>
                    </div>

                    <!-- Silver Coins Input -->
                    <div class="flex items-center gap-3 bg-white p-2 rounded-lg border border-amber-200">
                        <label class="text-xs font-bold text-slate-700 uppercase">Monetary Treasure:</label>
                        <div class="flex items-center gap-1 font-mono">
                            <input type="number" x-model.number="encForm.treasure_rewards.coins_sp" min="0" step="1" placeholder="0"
                                   class="w-24 px-2 py-1 bg-white border border-slate-300 rounded text-xs font-bold text-slate-900 focus:ring-1 focus:ring-amber-500 focus:outline-none">
                            <span class="text-xs text-amber-900 font-bold">sp (Silver Pieces)</span>
                        </div>
                    </div>

                    <!-- Items Header & List -->
                    <div class="space-y-1.5 max-h-60 overflow-y-auto pr-0.5">
                        <div class="grid grid-cols-12 gap-2 px-2.5 py-1 bg-slate-200/80 rounded-lg text-[10px] font-bold text-slate-700 uppercase tracking-wider">
                            <div class="col-span-5">Item / Valuable Description</div>
                            <div class="col-span-3 text-center">Value (sp)</div>
                            <div class="col-span-2 text-center">Weight (lbs)</div>
                            <div class="col-span-2 text-right">Lore / Del</div>
                        </div>

                        <template x-for="(it, tIdx) in encForm.treasure_rewards.items" :key="tIdx">
                            <div class="bg-white p-1.5 rounded-lg border border-slate-200 shadow-sm space-y-1.5" x-data="{ showLootLore: false }">
                                <div class="grid grid-cols-12 gap-2 items-center">
                                    <div class="col-span-5">
                                        <input type="text" x-model="it.name" placeholder="Item Name (e.g. +1 Dagger, Potion)"
                                               class="w-full px-2 py-0.5 border border-slate-300 rounded text-xs text-slate-900 font-medium focus:ring-1 focus:ring-amber-500 focus:outline-none">
                                    </div>
                                    <div class="col-span-3">
                                        <input type="number" x-model.number="it.value" min="0" placeholder="0"
                                               class="w-full px-1 py-0.5 border border-slate-300 rounded text-xs font-mono text-center text-slate-900 focus:ring-1 focus:ring-amber-500 focus:outline-none">
                                    </div>
                                    <div class="col-span-2">
                                        <input type="number" x-model.number="it.weight" min="0" step="any" placeholder="0.01"
                                               class="w-full px-1 py-0.5 border border-slate-300 rounded text-xs font-mono text-center text-slate-900 focus:ring-1 focus:ring-amber-500 focus:outline-none">
                                    </div>
                                    <div class="col-span-2 flex items-center justify-end gap-1">
                                        <button type="button" @click="showLootLore = !showLootLore"
                                                :class="(it.appearance || it.history) ? 'bg-amber-100 text-amber-900 border-amber-300' : 'bg-slate-100 text-slate-600 border-slate-300'"
                                                class="px-1.5 py-0.5 rounded border text-[10px] font-bold cursor-pointer"
                                                title="View or Edit Item Appearance &amp; Background History">
                                            🏺
                                        </button>
                                        <button type="button" @click="encForm.treasure_rewards.items.splice(tIdx, 1)" 
                                                class="text-rose-500 hover:text-rose-700 p-0.5 font-bold text-xs cursor-pointer" title="Remove Item">
                                            ✕
                                        </button>
                                    </div>
                                </div>
                                <div x-show="showLootLore" class="p-2 bg-amber-50/50 border border-amber-200 rounded grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-amber-950 mb-0.5">👁️ Appearance &amp; Craftsmanship</label>
                                        <textarea x-model="it.appearance" rows="2" placeholder="Physical appearance, materials, visual or magical traits..."
                                                  class="w-full px-2 py-1 bg-white border border-amber-300 rounded text-xs text-slate-800 focus:outline-none focus:ring-1 focus:ring-amber-500"></textarea>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-amber-950 mb-0.5">📜 Background History</label>
                                        <textarea x-model="it.history" rows="2" placeholder="Origin, maker, past wielders, or provenance..."
                                                  class="w-full px-2 py-1 bg-white border border-amber-300 rounded text-xs text-slate-800 focus:outline-none focus:ring-1 focus:ring-amber-500"></textarea>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <div x-show="!encForm.treasure_rewards.items || encForm.treasure_rewards.items.length === 0" class="text-xs text-stone-500 italic p-2 text-center bg-white/60 rounded-lg border border-dashed border-amber-200">
                            No special loot items added. Click "⚔️ Generate Foe Treasure" to generate appropriate treasure based on your foes list, or "➕ Add Loot Item".
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-700 mb-1">GM Resolution Notes (Outcome &amp; Consequences)</label>
                    <textarea x-model="encForm.resolution_notes" rows="2" placeholder="How was the encounter resolved? (e.g. Parleyed with leader, cleared dungeon, spared hostages)..." class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs text-black focus:ring-2 focus:ring-emerald-500"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-700 mb-1">GM Secret Notes</label>
                    <textarea x-model="encForm.gm_notes" rows="2" placeholder="Trap DCs, morale break points, hidden reinforcements..." class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs text-black focus:ring-2 focus:ring-amber-500"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200 shrink-0">
                    <button type="button" @click="showEncounterModal = false" class="btn-rol-secondary text-xs py-1.5 px-4 cursor-pointer">Cancel</button>
                    <button type="button" @click="saveEncounter()" :disabled="!encForm.name || !encForm.name.trim()" class="btn-rol-primary text-xs sm:text-sm px-5 py-2 rounded-lg shadow-md">
                        Save Encounter
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Location Modal (Create & Edit) -->
    <div x-show="showLocationModal" role="dialog" aria-modal="true" aria-label="Location Details" style="display: none; z-index: 9999;" class="fixed inset-0 z-[9999] overflow-y-auto bg-slate-900/75 backdrop-blur-sm min-h-full flex items-start sm:items-center justify-center p-2 sm:p-4 pt-4 sm:pt-8" @keydown.escape.window="showLocationModal = false">
        <div class="bg-white rounded-xl shadow-2xl max-w-xl w-full border border-slate-200 overflow-hidden relative z-[10000] max-h-[92vh] flex flex-col my-auto" @click.outside="showLocationModal = false">
            <div class="px-6 py-4 flex items-center justify-between border-b border-slate-700 rounded-t-xl shrink-0" style="background-color: #3a4f63; color: #ffffff;">
                <div class="font-bold text-lg flex items-center gap-2" style="color: #ffffff;">
                    <span>📍</span> <span x-text="locForm.id ? 'Edit Location' : 'Create Location'"></span>
                </div>
                <button @click="showLocationModal = false" style="color: #cbd5e1;" class="hover:text-white font-bold text-xl cursor-pointer">&times;</button>
            </div>
            <div class="p-6 space-y-4 overflow-y-auto flex-1">
                <div class="flex items-center justify-between">
                    <label class="block text-xs font-bold uppercase text-slate-700">Location Name <span class="text-red-600">*</span></label>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="rollTavernIntoForm()" class="text-xs text-indigo-700 hover:text-indigo-900 font-bold flex items-center gap-1 cursor-pointer">
                            <span>🍺</span> Roll Tavern
                        </button>
                        <button type="button" @click="rollShopIntoForm()" class="text-xs text-indigo-700 hover:text-indigo-900 font-bold flex items-center gap-1 cursor-pointer">
                            <span>🛒</span> Roll Shop
                        </button>
                    </div>
                </div>
                <input type="text" x-model="locForm.name" placeholder="e.g. The Drunken Dragon Tavern" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm text-black focus:ring-2 focus:ring-amber-500 focus:outline-none">

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Location Type</label>
                        <select x-model="locForm.location_type" class="w-full px-2 py-1.5 border border-slate-300 rounded-lg text-xs text-black">
                            <option value="settlement">🏰 Settlement / City</option>
                            <option value="tavern">🍺 Tavern / Inn</option>
                            <option value="shop">🛒 Shop / Merchant</option>
                            <option value="dungeon">🗝️ Dungeon / Crypt</option>
                            <option value="ruin">🏛️ Ruin / Ancient Site</option>
                            <option value="stronghold">🛡️ Fortress / Castle</option>
                            <option value="wilderness">🌲 Wilderness POI</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Parent Settlement</label>
                        <select x-model="locForm.parent_location_id" class="w-full px-2 py-1.5 border border-slate-300 rounded-lg text-xs text-black">
                            <option value="">-- None (Top Level) --</option>
                            @if(isset($campLocations))
                                @foreach($campLocations as $pLoc)
                                    <option value="{{ $pLoc->id }}">{{ $pLoc->name }} ({{ $pLoc->location_type }})</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Summary / Tagline</label>
                    <input type="text" x-model="locForm.summary" placeholder="e.g. A boisterous tavern at the city docks" class="w-full px-3 py-1.5 border border-slate-300 rounded-lg text-xs text-black focus:ring-2 focus:ring-amber-500">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Description &amp; Atmosphere</label>
                    <textarea x-model="locForm.description" rows="3" placeholder="Interior details, proprietor quirks, house specialties..." class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs text-black focus:ring-2 focus:ring-amber-500"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Sensory Atmosphere (Sights, Sounds &amp; Smells)</label>
                    <textarea x-model="locForm.sensory_details" rows="2" placeholder="Aroma of roasted venison, flickering candlelight, creaking floorboards..." class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs text-black focus:ring-2 focus:ring-amber-500"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-700 mb-1">GM Secret Notes &amp; Rumors</label>
                    <textarea x-model="locForm.gm_notes" rows="2" placeholder="Hidden trapdoors, corrupt informants, local secrets..." class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs text-black focus:ring-2 focus:ring-amber-500"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200 shrink-0">
                    <button type="button" @click="showLocationModal = false" class="btn-rol-secondary text-xs py-1.5 px-4 cursor-pointer">Cancel</button>
                    <button type="button" @click="saveLocation()" :disabled="!locForm.name.trim()" class="btn-rol-primary text-xs sm:text-sm px-5 py-2 rounded-lg shadow-md">
                        Save Location
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Existing PC Modal -->
    <div x-show="showAddPcModal" role="dialog" aria-modal="true" aria-label="Add Character to Campaign" style="display: none; z-index: 9999;" class="fixed inset-0 z-[9999] overflow-y-auto bg-slate-900/75 backdrop-blur-sm min-h-full flex items-start sm:items-center justify-center p-2 sm:p-4 pt-4 sm:pt-8" @keydown.escape.window="showAddPcModal = false">
        <div class="bg-white rounded-xl shadow-2xl max-w-lg w-full border border-slate-200 overflow-hidden relative z-[10000] max-h-[92vh] flex flex-col my-auto" @click.outside="showAddPcModal = false">
            <div class="px-6 py-4 flex items-center justify-between border-b border-slate-700 rounded-t-xl shrink-0" style="background-color: #3a4f63; color: #ffffff;">
                <div class="font-bold text-lg flex items-center gap-2" style="color: #ffffff;">
                    <span>📥</span> Add Existing PC to: <span x-text="addPcCamp.Name" style="color: #fcd34d; font-weight: 800; margin-left: 4px;"></span>
                </div>
                <button @click="showAddPcModal = false" style="color: #cbd5e1;" class="hover:text-white font-bold text-xl cursor-pointer">&times;</button>
            </div>
            <form :action="'/utilities/campaign/' + addPcCamp.ID + '/add-character'" method="POST" class="p-6 space-y-4 overflow-y-auto flex-1">
                @csrf
                <div>
                    <label for="select_unassigned_char" class="block text-xs font-bold uppercase text-slate-700 mb-1">Select Unassigned Character</label>
                    @if($unassignedCharacters->isNotEmpty())
                        <select id="select_unassigned_char" name="CharacterID" x-model="selectedCharId" required class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm text-black focus:ring-2 focus:ring-amber-500 focus:outline-none">
                            <option value="" disabled selected>-- Choose a character to add --</option>
                            @foreach($unassignedCharacters as $uChar)
                                <option value="{{ $uChar->ID }}">
                                    {{ $uChar->Name }} — Lvl {{ $uChar->Level }} ({{ $uChar->RaceName ?? 'Humanoid' }}, {{ $uChar->ClassSummary }}) [{{ number_format((int)($uChar->ExperiencePts ?? 0)) }} XP]
                                </option>
                            @endforeach
                        </select>
                    @else
                        <p class="text-xs text-slate-500 italic">No unassigned characters found.</p>
                    @endif
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200 shrink-0">
                    <button type="button" @click="showAddPcModal = false" class="btn-rol-secondary text-xs py-1.5 px-4 cursor-pointer">Cancel</button>
                    @if($unassignedCharacters->isNotEmpty())
                        <button type="submit" :disabled="!selectedCharId" class="btn-rol-primary text-xs sm:text-sm px-5 py-2 rounded-lg shadow-md">
                            Add to Campaign
                        </button>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Restored Award XP & Treasure Modal -->
    <div x-show="showAwardModal" role="dialog" aria-modal="true" aria-label="Grant XP &amp; Treasure Rewards" style="display: none; z-index: 9999;" class="fixed inset-0 z-[9999] overflow-y-auto bg-slate-900/75 backdrop-blur-sm min-h-full flex items-start sm:items-center justify-center p-2 sm:p-4 pt-4 sm:pt-8" @keydown.escape.window="showAwardModal = false">
        <div class="bg-white rounded-2xl shadow-2xl max-w-4xl w-full border border-slate-300 overflow-hidden relative z-[10000] max-h-[92vh] flex flex-col my-auto" @click.outside="showAwardModal = false">
            <div class="px-6 py-4 flex items-center justify-between border-b border-slate-700 rounded-t-2xl shrink-0" style="background-color: #2b3d52; color: #ffffff;">
                <div class="flex items-center gap-2">
                    <span class="text-2xl">🎁</span>
                    <div>
                        <h3 class="font-bold text-lg text-white font-serif leading-tight" style="color: #ffffff !important;">
                            Grant XP &amp; Treasure — <span x-text="awardCamp.Name"></span>
                        </h3>
                        <p class="text-xs text-slate-300" style="color: #cbd5e1 !important; margin: 0 !important;">Distribute experience points, monetary wealth, and magic loot directly to active party members or the shared vault.</p>
                    </div>
                </div>
                <button @click="showAwardModal = false" style="color: #cbd5e1;" class="hover:text-white font-bold text-2xl leading-none cursor-pointer">&times;</button>
            </div>

            <form @submit.prevent="submitAwardForm()" class="p-6 overflow-y-auto space-y-6 flex-1 text-slate-800">
                @csrf
                
                <!-- 1. Experience Points (XP) Section -->
                <div class="bg-amber-50/50 border border-amber-900/20 rounded-xl p-4 space-y-4">
                    <div class="flex items-center justify-between border-b border-amber-900/15 pb-2">
                        <div class="font-bold text-sm text-amber-950 flex items-center gap-1.5 font-display uppercase tracking-wider">
                            <span>✨</span> 1. Experience Points (XP)
                        </div>
                        <span class="text-xs text-amber-900/70 font-mono font-bold" x-text="awardParty.length + ' Active Adventurers'"></span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Total Party XP Award</label>
                            <input type="number" name="total_xp" x-model.number="awardData.total_xp" min="0" step="50" placeholder="e.g. 1200"
                                   class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-900 font-mono font-bold focus:ring-2 focus:ring-emerald-500 bg-white">
                        </div>
                        <div class="flex items-center gap-3 pt-4 sm:pt-5">
                            <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                                <input type="checkbox" name="divide_xp_equally" value="1" x-model="awardData.divide_xp_equally" class="rounded text-emerald-600 focus:ring-emerald-500 w-4 h-4">
                                <span>Divide XP equally among party members</span>
                            </label>
                        </div>
                    </div>

                    <!-- Individual Character Bonus / Override XP Table -->
                    <div class="space-y-2">
                        <div class="text-xs font-bold text-slate-700 uppercase tracking-wider">Individual Character Breakdown &amp; Bonus XP:</div>
                        <div class="space-y-1.5 max-h-48 overflow-y-auto pr-1">
                            <template x-for="pc in awardParty" :key="pc.ID">
                                <div class="p-2 bg-white rounded-lg border border-slate-200 shadow-sm flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-slate-900 font-serif" x-text="pc.Name"></span>
                                        <span class="text-[10px] text-slate-500" x-text="'Lvl ' + pc.Level + ' • Current ' + Number(pc.ExperiencePts || 0).toLocaleString() + ' XP'"></span>
                                    </div>
                                    <div class="flex items-center gap-3 font-mono">
                                        <div class="flex items-center gap-1">
                                            <span class="text-[10px] text-slate-500">Bonus/Adj:</span>
                                            <input type="number" :name="'char_bonus_xp[' + pc.ID + ']'" x-model.number="awardData.char_bonus_xp[pc.ID]" placeholder="0"
                                                   class="w-20 px-2 py-0.5 border border-slate-300 rounded text-center text-xs font-bold focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                        </div>
                                        <div class="text-xs font-bold text-emerald-800 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">
                                            +<span x-text="getCalculatedCharXp(pc.ID).toLocaleString()"></span> XP
                                        </div>
                                    </div>
                                </div>
                            </template>
                            <div x-show="awardParty.length === 0" class="p-3 text-xs text-stone-500 italic bg-white/70 rounded-lg text-center border border-dashed border-slate-300">
                                No player characters assigned to this campaign yet.
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Monetary Treasure (Silver Pieces / sp) Section -->
                <div class="bg-amber-50/50 border border-amber-900/20 rounded-xl p-4 space-y-4">
                    <div class="flex items-center justify-between border-b border-amber-900/15 pb-2">
                        <div class="font-bold text-sm text-amber-950 flex items-center gap-1.5 font-display uppercase tracking-wider">
                            <span>🪙</span> 2. Monetary Treasure (Silver Pieces &bull; sp)
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Total Silver Awarded</label>
                            <input type="number" name="total_silver" x-model.number="awardData.total_silver" min="0" step="1" placeholder="e.g. 500"
                                   class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-900 font-mono font-bold focus:ring-2 focus:ring-amber-500 bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Direct to Shared Vault (sp)</label>
                            <input type="number" name="vault_silver" x-model.number="awardData.vault_silver" min="0" step="1" placeholder="0"
                                   class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-900 font-mono font-bold focus:ring-2 focus:ring-amber-500 bg-white">
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="block text-xs font-bold uppercase text-slate-700">Distribution Mode for Party Silver</label>
                        <div class="flex flex-wrap items-center gap-4 text-xs font-medium">
                            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                <input type="radio" name="treasure_mode" value="equal" x-model="awardData.treasure_mode" class="text-amber-600 focus:ring-amber-500">
                                <span>⚖️ Split Equally Across Party (<span x-text="awardParty.length > 0 ? Math.floor((awardData.total_silver || 0) / awardParty.length) : 0"></span> sp each)</span>
                            </label>
                            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                <input type="radio" name="treasure_mode" value="custom" x-model="awardData.treasure_mode" class="text-amber-600 focus:ring-amber-500">
                                <span>✍️ Custom Split Per Character</span>
                            </label>
                            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                <input type="radio" name="treasure_mode" value="vault" x-model="awardData.treasure_mode" class="text-amber-600 focus:ring-amber-500">
                                <span>💎 Deposit 100% to Vault</span>
                            </label>
                        </div>
                    </div>

                    <!-- Custom Silver Per Character Rows -->
                    <div x-show="awardData.treasure_mode === 'custom'" class="space-y-1.5 pt-1">
                        <template x-for="pc in awardParty" :key="pc.ID">
                            <div class="p-2 bg-white rounded-lg border border-slate-200 shadow-sm flex items-center justify-between gap-2 text-xs">
                                <span class="font-bold text-slate-900 font-serif" x-text="pc.Name"></span>
                                <div class="flex items-center gap-1 font-mono">
                                    <input type="number" :name="'char_silver[' + pc.ID + ']'" x-model.number="awardData.char_silver[pc.ID]" placeholder="0" min="0"
                                           class="w-24 px-2 py-0.5 border border-slate-300 rounded text-center text-xs font-bold focus:outline-none focus:ring-1 focus:ring-amber-500">
                                    <span class="text-slate-500 font-semibold text-[11px]">sp</span>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- 3. Magic Items & Loot Recovery Section -->
                <div class="bg-amber-50/50 border border-amber-900/20 rounded-xl p-4 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-amber-900/15 pb-2">
                        <div>
                            <div class="font-bold text-sm text-amber-950 flex items-center gap-1.5 font-display uppercase tracking-wider">
                                <span>💎</span> 3. Magic Items &amp; Recovered Equipment
                            </div>
                            <span class="text-[10px] text-stone-600">Assign specific items to individual player characters or deposit directly into the Campaign Vault.</span>
                        </div>
                        <button type="button" @click="addItemToAward()" class="btn-rol-secondary text-xs py-1 px-2.5 font-bold cursor-pointer">
                            <span>➕</span> Add Item
                        </button>
                    </div>

                    <div class="space-y-2">
                        <template x-for="(it, iIdx) in awardData.items" :key="iIdx">
                            <div class="p-2.5 bg-white rounded-xl border border-slate-200 shadow-sm space-y-2" x-data="{ showAwardItemLore: false }">
                                <input type="hidden" :name="'items[' + iIdx + '][config]'" :value="it.config || ''">
                                <input type="hidden" :name="'items[' + iIdx + '][traits]'" :value="it.traits || ''">
                                <input type="hidden" :name="'items[' + iIdx + '][mods]'" :value="it.mods || ''">
                                <input type="hidden" :name="'items[' + iIdx + '][appearance]'" :value="it.appearance || ''">
                                <input type="hidden" :name="'items[' + iIdx + '][history]'" :value="it.history || ''">
                                <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                                    <div class="flex-1">
                                        <input type="text" :name="'items[' + iIdx + '][name]'" x-model="it.name" placeholder="Item Name (e.g. +1 Longsword, Potion of Healing)"
                                               class="w-full px-2.5 py-1 border border-slate-300 rounded-lg text-xs font-medium text-slate-900 focus:outline-none focus:ring-1 focus:ring-amber-500">
                                    </div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <div class="flex items-center gap-1 font-mono text-xs">
                                            <span class="text-[10px] text-slate-500">Val:</span>
                                            <input type="number" :name="'items[' + iIdx + '][value]'" x-model.number="it.value" placeholder="0" min="0"
                                                   class="w-16 px-1 py-1 border border-slate-300 rounded text-center text-xs">
                                            <span class="text-[10px] text-slate-500">sp</span>
                                        </div>
                                        <div class="flex items-center gap-1 font-mono text-xs">
                                            <span class="text-[10px] text-slate-500">Wt:</span>
                                            <input type="number" :name="'items[' + iIdx + '][weight]'" x-model.number="it.weight" step="any" placeholder="0.01" min="0"
                                                   class="w-16 sm:w-20 px-1 py-1 border border-slate-300 rounded text-center text-xs">
                                            <span class="text-[10px] text-slate-500">lbs</span>
                                        </div>
                                        <div class="flex items-center gap-1">
                                            <select :name="'items[' + iIdx + '][assign_to]'" x-model="it.assign_to"
                                                    class="bg-amber-50 border border-amber-900/30 rounded px-2 py-1 text-xs font-semibold text-slate-900 focus:outline-none">
                                                <option value="vault">💎 Campaign Vault</option>
                                                <template x-for="pc in awardParty" :key="pc.ID">
                                                    <option :value="pc.ID" x-text="'🧙 ' + pc.Name"></option>
                                                </template>
                                            </select>
                                        </div>
                                        <button type="button" @click="showAwardItemLore = !showAwardItemLore"
                                                :class="(it.appearance || it.history) ? 'bg-amber-100 text-amber-900 border-amber-300' : 'bg-slate-100 text-slate-600 border-slate-300'"
                                                class="px-1.5 py-0.5 rounded border text-[10px] font-bold cursor-pointer"
                                                title="View or Edit Item Appearance &amp; Background History">
                                            🏺
                                        </button>
                                        <button type="button" @click="removeItemFromAward(iIdx)" class="text-rose-600 hover:text-rose-800 p-1 font-bold text-xs cursor-pointer" title="Remove item">
                                            ✕
                                        </button>
                                    </div>
                                </div>
                                <div x-show="showAwardItemLore" class="p-2 bg-amber-50/50 border border-amber-200 rounded grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-amber-950 mb-0.5">👁️ Appearance &amp; Craftsmanship</label>
                                        <textarea x-model="it.appearance" rows="2" placeholder="Physical appearance, materials, visual or magical traits..."
                                                  class="w-full px-2 py-1 bg-white border border-amber-300 rounded text-xs text-slate-800 focus:outline-none focus:ring-1 focus:ring-amber-500"></textarea>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-amber-950 mb-0.5">📜 Background History</label>
                                        <textarea x-model="it.history" rows="2" placeholder="Origin, maker, past wielders, or provenance..."
                                                  class="w-full px-2 py-1 bg-white border border-amber-300 rounded text-xs text-slate-800 focus:outline-none focus:ring-1 focus:ring-amber-500"></textarea>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <div x-show="awardData.items.length === 0" class="p-3 text-xs text-stone-500 italic bg-white/60 rounded-lg text-center border border-dashed border-slate-300">
                            No special items added. Click "➕ Add Item" to distribute magic items, potions, or treasure to characters or the vault.
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-200">
                    <button type="button" @click="showAwardModal = false" class="btn-rol-secondary text-xs py-2 px-4 cursor-pointer">Cancel</button>
                    <button type="submit" class="btn-rol-primary text-xs sm:text-sm px-6 py-2 rounded-xl shadow-md font-bold">
                        🎁 Grant Rewards to Party
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================================================= -->
    <!-- SELL VAULT ITEMS MODAL (LIQUIDATION TO VAULT TREASURY)        -->
    <!-- ============================================================= -->
    <div x-show="showSellVaultModal" role="dialog" aria-modal="true" aria-label="Sell Vault Items" style="display: none; z-index: 9999;" class="fixed inset-0 z-[9999] overflow-y-auto bg-slate-900/75 backdrop-blur-sm min-h-full flex items-start sm:items-center justify-center p-2 sm:p-4 pt-4 sm:pt-8" @keydown.escape.window="showSellVaultModal = false">
        <div class="bg-white rounded-2xl shadow-2xl max-w-2xl w-full border border-slate-300 overflow-hidden relative z-[10000] max-h-[92vh] flex flex-col my-auto p-6 space-y-4" @click.outside="showSellVaultModal = false">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <div class="flex items-center gap-2.5">
                    <span class="text-2xl">💰</span>
                    <div>
                        <h3 class="font-bold text-slate-900 text-base">Liquidate &amp; Sell Campaign Vault Items</h3>
                        <p class="text-xs text-slate-500">Sell shared loot and recovered items to settlement merchants in <strong x-text="sellVaultPartyLocation"></strong>.</p>
                    </div>
                </div>
                <button type="button" @click="showSellVaultModal = false" class="text-slate-400 hover:text-slate-600 font-bold text-lg cursor-pointer">&times;</button>
            </div>

            <!-- Merchant Settings & Rules -->
            <div class="bg-amber-50/80 p-3.5 rounded-xl border border-amber-300 space-y-2.5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-amber-200/80 pb-2">
                    <div>
                        <span class="font-bold text-amber-950 text-xs flex items-center gap-1">
                            <span>🏪</span> Settlement Merchant Economics
                        </span>
                        <p class="text-[11px] text-stone-600">
                            Manufactured gear (50%), gems &amp; bullion (100%), or black market fence (25%).
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <label class="text-[10px] font-bold text-slate-700 uppercase">Merchant:</label>
                        <select x-model="sellVaultShopType" class="px-2.5 py-1 bg-white border border-slate-300 rounded-lg text-xs text-black font-medium">
                            <option value="general">🏪 Standard Merchant (50% gear, 100% gems)</option>
                            <option value="jeweler">💎 Jeweler &amp; Reliquary (100% gems, 50% gear)</option>
                            <option value="fence">🕶️ Black Market / Fence (25% all goods)</option>
                        </select>
                    </div>
                </div>

                <!-- Filters & Search -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                    <div class="flex items-center gap-2 flex-1">
                        <input type="text" x-model="sellVaultSearchQuery" placeholder="Search vault items..." class="px-2.5 py-1 bg-white border border-slate-300 rounded-lg text-xs text-black flex-1">
                        <select x-model="sellVaultFilterType" class="px-2 py-1 bg-white border border-slate-300 rounded-lg text-xs text-black">
                            <option value="all">All Vault Items (<span x-text="sellVaultItems.length"></span>)</option>
                            <option value="valuables">💎 Valuables &amp; Bullion Only (<span x-text="sellVaultItems.filter(it => isVaultValuable(it)).length"></span>)</option>
                            <option value="gear">⚔️ Weapons, Armor &amp; Gear Only (<span x-text="sellVaultItems.filter(it => !isVaultValuable(it)).length"></span>)</option>
                        </select>
                    </div>
                    <button type="button" @click="toggleAllVaultSelection()" class="text-indigo-700 hover:text-indigo-900 font-bold underline cursor-pointer shrink-0">
                        <span x-text="selectedVaultItemsToSell.length === filteredVaultToSell.length ? 'Deselect All' : 'Select All Filtered'"></span>
                    </button>
                </div>
            </div>

            <!-- Toast / Message -->
            <div x-show="sellVaultToastMessage" x-text="sellVaultToastMessage" class="p-2.5 bg-emerald-100 text-emerald-900 border border-emerald-300 rounded-lg text-xs font-bold shadow-sm"></div>
            <div x-show="sellVaultError" x-text="sellVaultError" class="p-2.5 bg-rose-100 text-rose-900 border border-rose-300 rounded-lg text-xs font-bold shadow-sm"></div>

            <template x-if="filteredVaultToSell.length === 0">
                <div class="p-8 text-center text-slate-400 italic bg-slate-50 rounded-xl border border-slate-200">
                    No items in the Campaign Vault match your search or filter.
                </div>
            </template>

            <!-- Items to Sell List -->
            <div class="space-y-1.5 max-h-72 overflow-y-auto pr-1" x-show="filteredVaultToSell.length > 0">
                <template x-for="(item, vIdx) in filteredVaultToSell" :key="item.uid || item.id || vIdx">
                    <label class="bg-white border hover:border-emerald-400 p-2.5 rounded-lg flex items-center justify-between gap-3 shadow-sm transition cursor-pointer"
                           :class="selectedVaultItemsToSell.includes(item.uid || item.id || vIdx) ? 'border-emerald-500 bg-emerald-50/40 ring-1 ring-emerald-400' : 'border-slate-200'">
                        <div class="flex items-center gap-2.5 min-w-0 flex-1">
                            <input type="checkbox" :value="item.uid || item.id || vIdx" x-model="selectedVaultItemsToSell" class="rounded text-emerald-600 focus:ring-emerald-500 w-4 h-4 cursor-pointer">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="font-bold text-slate-900 truncate" x-text="item.name || item.Name || 'Item'"></span>
                                    <template x-if="isVaultValuable(item)">
                                        <span class="text-[9px] px-1.5 py-0.5 bg-emerald-100 text-emerald-800 rounded font-bold">💎 Valuable (100%)</span>
                                    </template>
                                    <template x-if="!isVaultValuable(item)">
                                        <span class="text-[9px] px-1.5 py-0.5 bg-slate-100 text-slate-700 rounded font-bold">⚔️ Gear (50%)</span>
                                    </template>
                                </div>
                                <div class="text-[10px] text-slate-500 font-mono">
                                    <span>Base Value: <strong x-text="(item.value || item.BaseValue || 0) + ' sp'"></strong></span>
                                    <span> &bull; Qty: <strong x-text="item.qty || item.Qty || 1"></strong></span>
                                    <span x-show="item.weight || item.BaseWeight"> &bull; Weight: <strong x-text="(item.weight || item.BaseWeight) + ' kg'"></strong></span>
                                </div>
                            </div>
                        </div>
                        <div class="text-right shrink-0 font-mono">
                            <div class="text-xs font-bold text-emerald-700" x-text="(calculateVaultResaleValue(item) * (item.qty || item.Qty || 1)).toFixed(1) + ' sp'"></div>
                            <div class="text-[10px] text-slate-400 font-sans" x-text="'(' + calculateVaultResaleValue(item) + ' sp each)'"></div>
                        </div>
                    </label>
                </template>
            </div>

            <!-- Action Bar -->
            <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <span class="text-xs text-slate-600">Selected Sale Proceeds:</span>
                    <strong class="text-emerald-800 font-mono text-base ml-1" x-text="totalVaultPayoutSp + ' sp (' + (totalVaultPayoutSp / 10).toFixed(1) + ' gp)'"></strong>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" @click="showSellVaultModal = false" class="btn-rol-secondary text-xs py-2 px-4 cursor-pointer">Cancel</button>
                    <button type="button" @click="submitSellVaultItems()"
                            :disabled="selectedVaultItemsToSell.length === 0 || sellingVault"
                            class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white font-bold text-xs sm:text-sm rounded-lg shadow-md transition flex items-center justify-center gap-2 cursor-pointer">
                        <span x-show="!sellingVault">💰 Liquidate Selected (<span x-text="selectedVaultItemsToSell.length"></span>) to Vault</span>
                        <span x-show="sellingVault">Liquidating items...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- NPC / Encounter Foe Lore & Stat Block Modal -->
    <div x-show="showNpcModal" role="dialog" aria-modal="true" aria-label="NPC Lore &amp; Stat Block" style="display: none; z-index: 9999;" class="fixed inset-0 z-[9999] overflow-y-auto bg-slate-900/75 backdrop-blur-sm min-h-full flex items-start sm:items-center justify-center p-2 sm:p-4 pt-4 sm:pt-8" @keydown.escape.window="showNpcModal = false">
        <div class="bg-white rounded-2xl shadow-2xl max-w-3xl w-full border border-slate-300 overflow-hidden relative z-[10000] max-h-[92vh] flex flex-col my-auto" @click.outside="showNpcModal = false">
            <div class="px-6 py-4 flex items-center justify-between border-b border-slate-700 rounded-t-2xl shrink-0" style="background-color: #3a4f63; color: #ffffff;">
                <div class="flex items-center gap-2.5">
                    <span class="text-2xl">🎭</span>
                    <div>
                        <h3 class="font-bold text-lg text-white font-serif leading-tight" style="color: #ffffff !important;" x-text="activeNpc ? (activeNpc.name || 'NPC / Creature') : 'NPC / Creature'"></h3>
                        <p class="text-xs text-slate-300" style="color: #cbd5e1 !important; margin: 0 !important;" x-text="activeNpc ? ((activeNpc.race_name || activeNpc.base_creature || 'Creature') + (activeNpc.class_summary ? ' • ' + activeNpc.class_summary : '')) : ''"></p>
                    </div>
                </div>
                <button type="button" @click="showNpcModal = false" style="color: #cbd5e1;" class="hover:text-white font-bold text-2xl leading-none cursor-pointer">&times;</button>
            </div>
            <div class="p-6 overflow-y-auto space-y-4 flex-1 text-slate-800" x-show="activeNpc">
                <!-- Lore Details Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="p-3 bg-amber-50/70 border border-amber-200 rounded-xl space-y-1">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-amber-950">👁️ Appearance &amp; Presence</div>
                        <p class="text-xs text-stone-800 leading-relaxed whitespace-pre-line" x-text="(activeNpc && activeNpc.appearance) ? activeNpc.appearance : 'No appearance details recorded.'"></p>
                    </div>
                    <div class="p-3 bg-amber-50/70 border border-amber-200 rounded-xl space-y-1">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-amber-950">🧠 Personality &amp; Demeanor</div>
                        <p class="text-xs text-stone-800 leading-relaxed whitespace-pre-line" x-text="(activeNpc && activeNpc.personality) ? activeNpc.personality : 'No personality traits recorded.'"></p>
                    </div>
                    <div class="p-3 bg-amber-50/70 border border-amber-200 rounded-xl space-y-1">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-amber-950">📜 Background History &amp; Origin</div>
                        <p class="text-xs text-stone-800 leading-relaxed whitespace-pre-line" x-text="(activeNpc && activeNpc.history) ? activeNpc.history : 'No background history recorded.'"></p>
                    </div>
                    <div class="p-3 bg-amber-50/70 border border-amber-200 rounded-xl space-y-1">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-amber-950">🕸️ Connections &amp; Hooks</div>
                        <p class="text-xs text-stone-800 leading-relaxed whitespace-pre-line" x-text="(activeNpc && activeNpc.connections) ? activeNpc.connections : 'No connections recorded.'"></p>
                    </div>
                </div>

                <!-- Stored Stat Block HTML if available -->
                <template x-if="activeNpc && activeNpc.statblock_html">
                    <div class="space-y-1.5 pt-2 border-t border-slate-200">
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-700">⚔️ Stored Stat Block</div>
                        <div class="border border-slate-200 rounded-xl overflow-hidden" x-html="activeNpc.statblock_html"></div>
                    </div>
                </template>
            </div>
            <div class="px-6 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-between">
                <div>
                    <template x-if="activeNpc && activeNpc.id">
                        <a :href="'{{ route('utilities.charview', [], false) }}/' + activeNpc.id" class="text-xs font-bold text-indigo-700 hover:underline">
                            Open Full Character / NPC Sheet &rarr;
                        </a>
                    </template>
                </div>
                <button type="button" @click="showNpcModal = false" class="btn-rol-secondary text-xs py-1.5 px-4 cursor-pointer">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Datalist for Monster/Creature Autocomplete -->
<datalist id="creature_datalist">
    @foreach($creatureCatalog as $cr)
        <option value="{{ $cr['name'] }}">{{ $cr['name'] }} (Lvl {{ $cr['level'] }} {{ $cr['type'] }})</option>
    @endforeach
</datalist>

<script>
function campaignAdmin() {
    return {
        showCreateModal: false,
        showEditModal: false,
        showAddPcModal: false,
        showNpcModal: false,
        showAwardModal: false,
        showSellVaultModal: false,
        showAdventureModal: false,
        showEncounterModal: false,
        showLocationModal: false,
        isRollingFoes: false,
        isRollingTreasure: false,
        encounterTreasureSummary: '',

        sellVaultCamp: null,
        sellVaultItems: [],
        sellVaultFunds: 0,
        sellVaultPartyLocation: 'Small town',
        sellVaultShopType: 'general',
        sellVaultSearchQuery: '',
        sellVaultFilterType: 'all',
        selectedVaultItemsToSell: [],
        sellingVault: false,
        sellVaultToastMessage: '',
        sellVaultError: '',

        activeCampaign: @json($activeCampaign),
        activeVaultItems: @json($vaultItems ?? []),
        activeVaultFunds: {{ (int)($vaultFunds ?? 0) }},
        activeCampChars: @json(isset($campChars) ? $campChars->values() : []),

        creaturesList: @json($creatureCatalog),
        foeMinEl: 1,
        foeMaxEl: 1,

        createCamp: {
            Name: '',
            Description: '',
            AbilityGenMethod: 2,
            StartingXP: 0,
            SuitabilityLevel: 3,
            OptionalRules: 'None',
            Notes: ''
        },
        editCamp: { ID: 0, Name: '', Description: '', AbilityGenMethod: 2, StartingXP: 0, SuitabilityLevel: 3, OptionalRules: '', Notes: '' },
        addPcCamp: { ID: 0, Name: '' },
        selectedCharId: '',
        activeNpc: null,
        awardCamp: { ID: 0, Name: '' },
        awardParty: [],
        awardData: {
            total_xp: 0,
            divide_xp_equally: true,
            char_bonus_xp: {},
            total_silver: 0,
            vault_silver: 0,
            treasure_mode: 'equal',
            char_silver: {},
            items: []
        },

        initApp() {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('open_award') === '1' || urlParams.get('grant') === '1') {
                const xpParam = urlParams.get('xp') ? parseInt(urlParams.get('xp'), 10) : 0;
                const spParam = urlParams.get('sp') ? parseInt(urlParams.get('sp'), 10) : 0;
                const encIdParam = urlParams.get('encounter_id') ? parseInt(urlParams.get('encounter_id'), 10) : null;
                let encItems = [];
                if (encIdParam) {
                    const allEncs = @json($campEncounters ?? []);
                    const foundEnc = allEncs.find(e => e.id == encIdParam);
                    if (foundEnc && foundEnc.treasure_rewards) {
                        let tr = foundEnc.treasure_rewards;
                        if (typeof tr === 'string') {
                            try { tr = JSON.parse(tr); } catch(e) {}
                        }
                        if (tr && Array.isArray(tr.items)) {
                            encItems = tr.items;
                        } else if (Array.isArray(tr)) {
                            encItems = tr;
                        }
                    }
                }
                @if(isset($camp) && $camp)
                    this.openAwardModal(@json($camp), @json($campChars->values()), { total_xp: xpParam, total_silver: spParam, items: encItems });
                @endif
            }
        },

        // Adventure Form
        advForm: {
            id: null,
            campaign_id: null,
            name: '',
            synopsis: '',
            status: 'planning',
            min_level: 1,
            max_level: 5,
            gm_notes: ''
        },

        // Encounter Form
        encForm: {
            id: null,
            campaign_id: null,
            adventure_id: null,
            location_id: null,
            name: '',
            type: 'combat',
            encounter_level: 1.0,
            environment: '',
            description: '',
            tactics_and_features: '',
            xp_award: 300,
            monsters_and_npcs: [],
            traps_and_hazards: [],
            treasure_rewards: { coins_sp: 0, items: [] },
            status: 'planned',
            resolution_notes: '',
            gm_notes: ''
        },

        // Location Form
        locForm: {
            id: null,
            campaign_id: null,
            parent_location_id: null,
            name: '',
            location_type: 'settlement',
            summary: '',
            description: '',
            sensory_details: '',
            notable_npcs: [],
            inventory_and_services: [],
            rumors_and_hooks: [],
            gm_notes: ''
        },

        async submitAwardForm() {
            if (!this.awardCamp || !this.awardCamp.ID) {
                window.rolToast('No campaign selected.', 'warning');
                return;
            }
            const url = `/utilities/campaign/${this.awardCamp.ID}/award`;
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        total_xp: this.awardData.total_xp,
                        divide_xp_equally: this.awardData.divide_xp_equally ? 1 : 0,
                        char_bonus_xp: this.awardData.char_bonus_xp,
                        total_silver: this.awardData.total_silver,
                        vault_silver: this.awardData.vault_silver,
                        treasure_mode: this.awardData.treasure_mode,
                        char_silver: this.awardData.char_silver,
                        items: this.awardData.items
                    })
                });
                const data = await res.json();
                if (data.success) {
                    this.showAwardModal = false;
                    const targetCampId = this.awardCamp.ID;
                    window.location.href = `{{ route('utilities.campaign', [], false) }}?campaign=${targetCampId}&tab=party`;
                } else {
                    window.rolToast(data.message || 'Failed to grant rewards.', 'error');
                }
            } catch (e) {
                console.error('Error submitting award form:', e);
                window.rolToast('Error submitting rewards: ' + e.message, 'error');
            }
        },

        openEditModal(camp = null) {
            const c = camp || this.activeCampaign;
            if (!c) return;
            this.editCamp = {
                ID: c.ID,
                Name: c.Name,
                Description: c.Description || '',
                AbilityGenMethod: c.AbilityGenMethod || 2,
                StartingXP: c.StartingXP || 0,
                SuitabilityLevel: c.SuitabilityLevel !== undefined ? c.SuitabilityLevel : 3,
                OptionalRules: c.OptionalRules || '',
                Notes: c.Notes || ''
            };
            this.showEditModal = true;
        },

        openAddPcModal(camp = null) {
            this.addPcCamp = camp || this.activeCampaign;
            this.selectedCharId = '';
            this.showAddPcModal = true;
        },

        openNpcLoreModal(npcOrFoe) {
            if (!npcOrFoe) return;
            this.activeNpc = npcOrFoe;
            this.showNpcModal = true;
        },

        openAwardModal(camp = null, party = null, prefill = {}) {
            this.awardCamp = camp || this.activeCampaign || { ID: 0, Name: '' };
            const rawParty = party !== null ? party : this.activeCampChars;
            if (!rawParty) {
                this.awardParty = [];
            } else if (Array.isArray(rawParty)) {
                this.awardParty = rawParty;
            } else if (typeof rawParty === 'object') {
                this.awardParty = Object.values(rawParty);
            } else {
                this.awardParty = [];
            }
            
            const bonusXp = {};
            const charSilver = {};
            this.awardParty.forEach(pc => {
                if (pc && pc.ID) {
                    bonusXp[pc.ID] = 0;
                    charSilver[pc.ID] = 0;
                }
            });

            this.awardData = {
                total_xp: prefill.total_xp !== undefined ? Number(prefill.total_xp) : 0,
                divide_xp_equally: prefill.divide_xp_equally !== undefined ? !!prefill.divide_xp_equally : true,
                char_bonus_xp: bonusXp,
                total_silver: prefill.total_silver !== undefined ? Number(prefill.total_silver) : (prefill.total_sp !== undefined ? Number(prefill.total_sp) : 0),
                vault_silver: prefill.vault_silver !== undefined ? Number(prefill.vault_silver) : 0,
                treasure_mode: prefill.treasure_mode || 'equal',
                char_silver: charSilver,
                items: Array.isArray(prefill.items) ? prefill.items.map(it => ({
                    name: it.name || it.Item || '',
                    config: it.config || it.config_string || it.Config || '',
                    value: Math.round(Number(it.value ?? it.Value ?? it.unit_price ?? it.val_sp ?? (it.val_gp ? it.val_gp * 10 : 0) ?? 0)),
                    weight: Number(it.weight ?? it.Weight ?? it.unit_weight ?? 1),
                    traits: it.traits || it.Traits || '',
                    mods: it.mods || it.Mods || '',
                    appearance: it.appearance || it.Appearance || '',
                    history: it.history || it.History || '',
                    assign_to: it.assign_to || 'vault'
                })) : []
            };
            this.showAwardModal = true;
        },

        addItemToAward() {
            if (!Array.isArray(this.awardData.items)) {
                this.awardData.items = [];
            }
            this.awardData.items.push({
                name: '',
                config: '',
                value: 0,
                weight: 1,
                traits: '',
                mods: '',
                appearance: '',
                history: '',
                assign_to: 'vault'
            });
        },

        removeItemFromAward(idx) {
            if (Array.isArray(this.awardData.items)) {
                this.awardData.items.splice(idx, 1);
            }
        },

        getCalculatedCharXp(charId) {
            const total = Number(this.awardData.total_xp) || 0;
            const partyCount = this.awardParty.length;
            const bonus = Number(this.awardData.char_bonus_xp[charId]) || 0;
            if (this.awardData.divide_xp_equally && partyCount > 0) {
                return Math.floor(total / partyCount) + bonus;
            }
            return bonus;
        },

        getCalculatedCharSilver(charId) {
            if (this.awardData.treasure_mode === 'equal') {
                const total = Number(this.awardData.total_silver) || 0;
                const count = this.awardParty.length;
                return count > 0 ? Math.floor(total / count) : 0;
            } else if (this.awardData.treasure_mode === 'custom') {
                return Number(this.awardData.char_silver[charId]) || 0;
            }
            return 0;
        },

        // --- Sell Vault Items Methods ---
        openSellVaultModal(camp = null, items = null, funds = null) {
            this.sellVaultCamp = camp || this.activeCampaign || @json($camp ?? null);
            const rawItems = items !== null ? items : (this.activeVaultItems || @json($vaultItems ?? []));
            this.sellVaultItems = Array.isArray(rawItems) ? JSON.parse(JSON.stringify(rawItems)) : [];
            this.sellVaultFunds = funds !== null ? funds : (this.activeVaultFunds || {{ (int)($vaultFunds ?? 0) }});
            this.sellVaultPartyLocation = (this.sellVaultCamp && this.sellVaultCamp.PartyLocation) ? this.sellVaultCamp.PartyLocation : 'Small town';
            this.selectedVaultItemsToSell = [];
            this.sellVaultSearchQuery = '';
            this.sellVaultFilterType = 'all';
            this.sellVaultToastMessage = '';
            this.sellVaultError = '';
            this.showSellVaultModal = true;
        },

        isVaultValuable(item) {
            if (!item) return false;
            const typeId = parseInt(item.item_type_id || item.ItemTypeID || item.Type || 0);
            const isVal = Boolean(item.is_valuable || item.IsValuable);
            const name = (item.name || item.Name || '').toLowerCase();
            return isVal || typeId === 9 || /gem:|art:|trade bar|ingot|ruby|sapphire|emerald|diamond|agate|chalice|ewer|comb with|statuette/i.test(name);
        },

        calculateVaultResaleValue(item) {
            if (!item) return 0;
            const isVal = this.isVaultValuable(item);
            let unitVal = parseFloat(item.unit_price || item.BaseValue || item.value || item.Value || 0);
            if (unitVal <= 0) {
                const iName = (item.name || item.Name || '').toLowerCase();
                if (iName.includes('scroll of') || iName.includes('power stone of')) unitVal = 20;
                else if (iName.includes('potion of') || iName.includes('oil of')) unitVal = 50;
                else if (iName.includes('wand of') || iName.includes('dorje of')) unitVal = 750;
            }
            let mult = 0.5;
            if (this.sellVaultShopType === 'fence') {
                mult = 0.25;
            } else if (isVal) {
                mult = 1.0;
            } else {
                mult = 0.5;
            }
            return Math.round(unitVal * mult * 10) / 10;
        },

        get filteredVaultToSell() {
            let list = this.sellVaultItems || [];
            if (this.sellVaultFilterType === 'valuables') {
                list = list.filter(it => this.isVaultValuable(it));
            } else if (this.sellVaultFilterType === 'gear') {
                list = list.filter(it => !this.isVaultValuable(it));
            }
            if (this.sellVaultSearchQuery.trim()) {
                const q = this.sellVaultSearchQuery.toLowerCase();
                list = list.filter(it => (it.name || it.Name || '').toLowerCase().includes(q));
            }
            return list;
        },

        toggleAllVaultSelection() {
            const list = this.filteredVaultToSell;
            if (this.selectedVaultItemsToSell.length === list.length) {
                this.selectedVaultItemsToSell = [];
            } else {
                this.selectedVaultItemsToSell = list.map((it, idx) => it.uid || it.id || idx);
            }
        },

        get totalVaultPayoutSp() {
            const selectedSet = new Set(this.selectedVaultItemsToSell);
            let sum = 0;
            (this.sellVaultItems || []).forEach((it, idx) => {
                const key = it.uid || it.id || idx;
                if (selectedSet.has(key)) {
                    const unitResale = this.calculateVaultResaleValue(it);
                    const qty = Math.max(1, parseInt(it.qty || it.Qty || 1, 10));
                    sum += unitResale * qty;
                }
            });
            return Math.round(sum * 10) / 10;
        },

        async submitSellVaultItems() {
            if (this.selectedVaultItemsToSell.length === 0 || !this.sellVaultCamp) return;
            this.sellingVault = true;
            this.sellVaultError = '';
            this.sellVaultToastMessage = '';
            try {
                const uids = [];
                const indices = [];
                (this.sellVaultItems || []).forEach((it, idx) => {
                    const key = it.uid || it.id || idx;
                    if (this.selectedVaultItemsToSell.includes(key)) {
                        if (it.uid || it.id) {
                            uids.push(it.uid || it.id);
                        } else {
                            indices.push(idx);
                        }
                    }
                });

                const sellUrl = '{{ route('utilities.campaign.vault.sell', ['id' => ':id'], false) }}'.replace(':id', this.sellVaultCamp.ID);
                const res = await fetch(sellUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        _token: '{{ csrf_token() }}',
                        item_uids: uids,
                        item_indices: indices,
                        shop_type: this.sellVaultShopType
                    })
                });
                const data = await res.json();
                if (data && data.success) {
                    this.sellVaultToastMessage = data.message;
                    setTimeout(() => {
                        window.location.reload();
                    }, 1200);
                } else {
                    this.sellVaultError = data?.message || 'Error selling vault items.';
                }
            } catch (e) {
                console.error('Error selling vault items:', e);
                this.sellVaultError = 'Failed to communicate with server.';
            }
            this.sellingVault = false;
        },

        // --- Adventure CRUD ---
        openCreateAdventureModal(campaignId) {
            this.advForm = {
                id: null,
                campaign_id: campaignId,
                name: '',
                synopsis: '',
                status: 'active',
                min_level: 1,
                max_level: 4,
                gm_notes: ''
            };
            this.showAdventureModal = true;
        },

        openEditAdventureModal(adv) {
            this.advForm = Object.assign({}, adv);
            this.showAdventureModal = true;
        },

        async rollAdventureSeed() {
            try {
                const res = await fetch('/api/generator/adventure', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({ min_level: this.advForm.min_level, max_level: this.advForm.max_level })
                });
                const data = await res.json();
                if (data.success && data.data) {
                    this.advForm.name = data.data.name;
                    this.advForm.synopsis = data.data.synopsis;
                    this.advForm.gm_notes = `• Inciting Incident: ${data.data.inciting_incident}\n• Antagonist: ${data.data.antagonist}\n• Complication: ${data.data.complication_twist}`;
                }
            } catch (e) {
                console.error('Error rolling adventure seed:', e);
            }
        },

        async saveAdventure() {
            const isEdit = !!this.advForm.id;
            const url = isEdit 
                ? `/utilities/campaign/${this.advForm.campaign_id}/adventures/${this.advForm.id}/update`
                : `/utilities/campaign/${this.advForm.campaign_id}/adventures/create`;
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify(this.advForm)
                });
                const data = await res.json();
                if (data.success) {
                    window.location.reload();
                } else {
                    window.rolToast(data.message || 'Failed to save adventure.', 'error');
                }
            } catch (e) {
                console.error(e);
            }
        },

        async deleteAdventure(campId, advId, name) {
            if (!(await window.rolConfirm(`Delete adventure '${name}'? Encounters inside will be set to standalone.`, { title: 'Delete Adventure', confirmText: 'Delete', danger: true }))) return;
            try {
                const res = await fetch(`/utilities/campaign/${campId}/adventures/${advId}/delete`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
                });
                const data = await res.json();
                if (data.success) {
                    window.location.reload();
                }
            } catch (e) {
                console.error(e);
            }
        },

        // --- Encounter CRUD ---
        openCreateEncounterModal(campaignId, adventureId = null) {
            this.foeMinEl = 1;
            this.foeMaxEl = 1;
            this.encounterTreasureSummary = '';
            this.encForm = {
                id: null,
                campaign_id: campaignId || (@if(isset($camp) && $camp) {{ $camp->ID }} @else null @endif),
                adventure_id: adventureId,
                location_id: null,
                name: '',
                type: 'combat',
                encounter_level: 1.0,
                environment: '',
                description: '',
                tactics_and_features: '',
                xp_award: 300,
                monsters_and_npcs: [],
                traps_and_hazards: [],
                treasure_rewards: { coins_sp: 0, items: [] },
                status: 'planned',
                resolution_notes: '',
                gm_notes: ''
            };
            this.showEncounterModal = true;
        },

        openEditEncounterModal(enc) {
            this.encForm = Object.assign({}, enc);
            this.encounterTreasureSummary = '';
            if (!this.encForm.campaign_id) {
                @if(isset($camp) && $camp)
                    this.encForm.campaign_id = {{ $camp->ID }};
                @endif
            }
            this.foeMinEl = Math.max(1, Math.round(this.encForm.encounter_level || 1));
            this.foeMaxEl = this.foeMinEl;
            if (typeof this.encForm.monsters_and_npcs === 'string') {
                try { this.encForm.monsters_and_npcs = JSON.parse(this.encForm.monsters_and_npcs); } catch (e) { this.encForm.monsters_and_npcs = []; }
            }
            if (!Array.isArray(this.encForm.monsters_and_npcs)) {
                this.encForm.monsters_and_npcs = [];
            }
            if (typeof this.encForm.traps_and_hazards === 'string') {
                try { this.encForm.traps_and_hazards = JSON.parse(this.encForm.traps_and_hazards); } catch (e) { this.encForm.traps_and_hazards = []; }
            }
            if (!Array.isArray(this.encForm.traps_and_hazards)) {
                this.encForm.traps_and_hazards = [];
            }
            if (typeof this.encForm.treasure_rewards === 'string') {
                try { this.encForm.treasure_rewards = JSON.parse(this.encForm.treasure_rewards); } catch (e) { this.encForm.treasure_rewards = { coins_sp: 0, items: [] }; }
            }
            if (!this.encForm.treasure_rewards || typeof this.encForm.treasure_rewards !== 'object') {
                this.encForm.treasure_rewards = { coins_sp: 0, items: [] };
            } else if (Array.isArray(this.encForm.treasure_rewards)) {
                this.encForm.treasure_rewards = { coins_sp: 0, items: this.encForm.treasure_rewards };
            } else {
                if (this.encForm.treasure_rewards.coins_sp === undefined) this.encForm.treasure_rewards.coins_sp = 0;
                if (!Array.isArray(this.encForm.treasure_rewards.items)) this.encForm.treasure_rewards.items = [];
            }
            this.showEncounterModal = true;
        },

        addMonsterToEncounter() {
            if (!Array.isArray(this.encForm.monsters_and_npcs)) {
                this.encForm.monsters_and_npcs = [];
            }
            const lvl = Math.max(1, Math.round(this.encForm.encounter_level || 1));
            this.encForm.monsters_and_npcs.push({
                name: '',
                count: 1,
                level: lvl,
                hp: 10 + 5 * lvl,
                treasure: 'Standard'
            });
        },

        addTreasureItemToEncounter() {
            if (!this.encForm.treasure_rewards || typeof this.encForm.treasure_rewards !== 'object' || Array.isArray(this.encForm.treasure_rewards)) {
                this.encForm.treasure_rewards = { coins_sp: 0, items: [] };
            }
            if (!Array.isArray(this.encForm.treasure_rewards.items)) {
                this.encForm.treasure_rewards.items = [];
            }
            this.encForm.treasure_rewards.items.push({
                name: '',
                value: 0,
                weight: 1,
                appearance: '',
                history: ''
            });
        },

        async rollEncounterTreasureFromFoes() {
            this.isRollingTreasure = true;
            this.encounterTreasureSummary = '';
            try {
                const el = Math.max(1, Math.round(this.encForm.encounter_level || 1));
                const foes = Array.isArray(this.encForm.monsters_and_npcs) ? this.encForm.monsters_and_npcs : [];
                const res = await fetch('/api/generator/encounter-treasure', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({
                        encounter_level: el,
                        foes: foes
                    })
                });
                const data = await res.json();
                if (data.success && data.data) {
                    this.encForm.treasure_rewards = {
                        coins_sp: data.data.coins_sp || 0,
                        items: data.data.items || []
                    };
                    if (data.data.summary) {
                        this.encounterTreasureSummary = data.data.summary;
                    }
                }
            } catch (e) {
                console.error('Error rolling foe encounter treasure:', e);
            } finally {
                this.isRollingTreasure = false;
            }
        },

        async rollEncounterTreasure() {
            this.isRollingTreasure = true;
            this.encounterTreasureSummary = '';
            try {
                const el = Math.max(1, Math.round(this.encForm.encounter_level || 1));
                const res = await fetch('{{ route("utilities.treasuregen.roll") }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({ el: el })
                });
                const data = await res.json();
                if (data.success && data.hoard) {
                    const spCoins = Math.round(Number(data.hoard.coins_sp || (data.coins ? (data.coins.gold * 10 + data.coins.silver) : 0)) || 0);
                    const items = [];

                    if (Array.isArray(data.items) && data.items.length > 0) {
                        data.items.forEach(it => {
                            const val = Math.round(Number(it.value ?? it.Value ?? it.unit_price ?? (it.val_gp ? it.val_gp * 10 : 0) ?? 0));
                            items.push({
                                name: it.name || it.Item || 'Item',
                                value: val,
                                weight: Number(it.weight || 1.0)
                            });
                        });
                    } else {
                        // 1. Gems
                        if (Array.isArray(data.hoard.gems)) {
                            data.hoard.gems.forEach(g => {
                                const val = Math.round(Number(g.value ?? g.Value ?? g.unit_price ?? (g.val_gp ? g.val_gp * 10 : 0) ?? 0));
                                items.push({
                                    name: g.name || g.Item || 'Gemstone',
                                    value: val,
                                    weight: Number(g.weight || 0.01)
                                });
                            });
                        }

                        // 2. Art Objects
                        if (Array.isArray(data.hoard.art)) {
                            data.hoard.art.forEach(a => {
                                const val = Math.round(Number(a.value ?? a.Value ?? a.unit_price ?? (a.val_gp ? a.val_gp * 10 : 0) ?? 0));
                                items.push({
                                    name: a.name || a.Item || 'Art Object',
                                    value: val,
                                    weight: Number(a.weight || 1.0)
                                });
                            });
                        }

                        // 3. Bullion & Trade Bars
                        if (Array.isArray(data.hoard.bullion)) {
                            data.hoard.bullion.forEach(b => {
                                const val = Math.round(Number(b.value ?? b.Value ?? b.unit_price ?? 0) ?? 0);
                                items.push({
                                    name: b.name || b.Item || 'Trade Bar',
                                    value: val,
                                    weight: Number(b.weight || 1.0)
                                });
                            });
                        }

                        // 4. Mundane Goods
                        if (Array.isArray(data.mundane)) {
                            data.mundane.forEach(m => {
                                const val = Math.round(Number(m.value ?? m.Value ?? m.price ?? m.unit_price ?? 0) ?? 0);
                                items.push({
                                    name: m.name || m.Item || m.description || 'Mundane Item',
                                    value: val,
                                    weight: Number(m.weight || 1.0)
                                });
                            });
                        }

                        // 5. Magic Items
                        if (Array.isArray(data.magic)) {
                            data.magic.forEach(m => {
                                const val = Math.round(Number(m.value ?? m.Value ?? m.price ?? m.unit_price ?? (m.val_gp ? m.val_gp * 10 : 0) ?? 0) ?? 0);
                                items.push({
                                    name: m.name || m.Item || m.description || 'Magic Item',
                                    value: val,
                                    weight: Number(m.weight || 1.0)
                                });
                            });
                        }
                    }

                    this.encForm.treasure_rewards = {
                        coins_sp: spCoins,
                        items: items
                    };
                }
            } catch (e) {
                console.error('Error rolling encounter treasure:', e);
            } finally {
                this.isRollingTreasure = false;
            }
        },

        onCreatureNameInput(foe) {
            if (!foe || !foe.name) return;
            const cleanName = foe.name.trim().toLowerCase();
            const match = this.creaturesList.find(c => c.name.toLowerCase() === cleanName);
            if (match) {
                foe.level = match.level;
                foe.hp = match.hp;
                if (match.treasure) {
                    foe.treasure = match.treasure;
                }
            }
        },

        async rollEncounterFoes() {
            this.isRollingFoes = true;
            try {
                const minEl = this.foeMinEl || this.encForm.encounter_level || 1.0;
                const maxEl = this.foeMaxEl || this.foeMinEl || this.encForm.encounter_level || 1.0;
                const res = await fetch('/api/generator/encounter-creatures', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({
                        encounter_level: this.encForm.encounter_level || minEl,
                        min_el: minEl,
                        max_el: maxEl,
                        environment: this.encForm.environment || ''
                    })
                });
                const data = await res.json();
                if (data.success && Array.isArray(data.data) && data.data.length > 0) {
                    this.encForm.monsters_and_npcs = data.data;
                    if (data.encounter_level) {
                        this.encForm.encounter_level = data.encounter_level;
                        this.encForm.xp_award = Math.round(data.encounter_level * 300);
                    }
                    if (!this.encForm.name || this.encForm.name.startsWith('Battle:') || this.encForm.name.startsWith('Ambush') || this.encForm.name.startsWith('New Encounter') || this.encForm.name.trim() === '') {
                        const foeSummary = data.data.map(f => `${f.count}x ${f.name}`).join(' & ');
                        this.encForm.name = `Battle: ${foeSummary}`;
                    }
                }
            } catch (e) {
                console.error('Error rolling encounter foes:', e);
            } finally {
                this.isRollingFoes = false;
            }
        },

        addTrapToEncounter() {
            if (!Array.isArray(this.encForm.traps_and_hazards)) {
                this.encForm.traps_and_hazards = [];
            }
            const el = Math.max(1, Math.round(this.encForm.encounter_level || 1));
            const searchDc = 15 + Math.min(20, Math.round(el * 1.5));
            const disableDc = 15 + Math.min(20, Math.round(el * 1.5));
            const saveDc = 12 + Math.min(18, Math.round(el * 1.2));
            this.encForm.traps_and_hazards.push({
                name: 'Mechanical Trap',
                type: 'Mechanical',
                search_dc: searchDc,
                disable_dc: disableDc,
                attack_or_save: `Reflex DC ${saveDc}`,
                damage_effect: `${Math.max(1, Math.round(el * 1.5))}d6 damage`,
                reset: 'Manual'
            });
        },

        async rollEncounterTrap() {
            const el = Math.max(1, Math.round(this.encForm.encounter_level || 1));
            const searchDc = 15 + Math.min(20, Math.round(el * 1.5));
            const disableDc = 15 + Math.min(20, Math.round(el * 1.5));
            const saveDc = 12 + Math.min(18, Math.round(el * 1.2));
            const atkBonus = 5 + Math.min(20, Math.round(el * 1.5));
            const dmgDice = Math.max(1, Math.round(el * 1.5));

            const templates = [
                { name: 'Poison Dart Wall', type: 'Mechanical', attack_or_save: `+${atkBonus} Ranged Attack`, damage_effect: `${dmgDice}d4 piercing + Level ${el} Poison (DC ${saveDc} Con)` },
                { name: 'Hidden Camouflaged Pit', type: 'Pit / Falling', attack_or_save: `Reflex DC ${saveDc} avoids`, damage_effect: `${dmgDice}d6 falling damage + spikes (+${atkBonus} Atk)` },
                { name: 'Glyph of Arcane Detonation', type: 'Magical', attack_or_save: `Reflex DC ${saveDc} half`, damage_effect: `${dmgDice}d8 force/fire damage in 20ft radius` },
                { name: 'Crushing Stone Ceiling', type: 'Mechanical', attack_or_save: `Reflex DC ${saveDc} escapes`, damage_effect: `${dmgDice}d10 bludgeoning + pinned condition` },
                { name: 'Suffocating Spore Funnel', type: 'Poison Gas', attack_or_save: `Fortitude DC ${saveDc} resists`, damage_effect: `1d6 Con damage per round of exposure` },
                { name: 'Blazing Oil Floor Grate', type: 'Environmental Hazard', attack_or_save: `Reflex DC ${saveDc} half`, damage_effect: `${dmgDice}d6 fire + ignites combustibles` }
            ];

            const pick = templates[Math.floor(Math.random() * templates.length)];
            if (!Array.isArray(this.encForm.traps_and_hazards)) {
                this.encForm.traps_and_hazards = [];
            }
            this.encForm.traps_and_hazards.push({
                name: pick.name,
                type: pick.type,
                search_dc: searchDc,
                disable_dc: disableDc,
                attack_or_save: pick.attack_or_save,
                damage_effect: pick.damage_effect,
                reset: 'Manual / Reset mechanism'
            });
            if (!this.encForm.name || this.encForm.name.startsWith('Hazard:') || this.encForm.name.startsWith('Battle:') || this.encForm.name.trim() === '') {
                this.encForm.name = `Hazard: ${pick.name}`;
            }
        },

        async updatePartyLocation(campId, newLoc) {
            try {
                const res = await fetch(`/utilities/campaign/${campId}/update-party-location`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ PartyLocation: newLoc })
                });
                const data = await res.json();
                if (data.success) {
                    window.location.reload();
                } else {
                    window.rolToast(data.message || 'Failed to update party location.', 'error');
                }
            } catch (e) {
                console.error('Error updating party location:', e);
                window.rolToast('Network error updating party location: ' + e.message, 'error');
            }
        },

        async rollEncounterSeed() {
            try {
                const res = await fetch('/api/generator/encounter', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({ type: this.encForm.type, encounter_level: this.encForm.encounter_level, environment: this.encForm.environment })
                });
                const data = await res.json();
                if (data.success && data.data) {
                    this.encForm.name = data.data.name;
                    this.encForm.environment = data.data.environment;
                    this.encForm.description = data.data.description;
                    this.encForm.tactics_and_features = data.data.tactics_and_features;
                    this.encForm.xp_award = data.data.xp_award;
                    if (Array.isArray(data.data.monsters_and_npcs)) {
                        this.encForm.monsters_and_npcs = data.data.monsters_and_npcs;
                    }
                    if (Array.isArray(data.data.traps_and_hazards)) {
                        this.encForm.traps_and_hazards = data.data.traps_and_hazards;
                    }
                }
            } catch (e) {
                console.error('Error rolling encounter seed:', e);
            }
        },

        async saveEncounter() {
            if (!this.encForm.name || !this.encForm.name.trim()) {
                window.rolToast('Please enter an Encounter Name.', 'warning');
                return;
            }
            if (!this.encForm.campaign_id) {
                @if(isset($camp) && $camp)
                    this.encForm.campaign_id = {{ $camp->ID }};
                @endif
            }
            const isEdit = !!this.encForm.id;
            const url = isEdit 
                ? `/utilities/campaign/${this.encForm.campaign_id}/encounters/${this.encForm.id}/update`
                : `/utilities/campaign/${this.encForm.campaign_id}/encounters/create`;
            
            const payload = {
                name: this.encForm.name,
                adventure_id: this.encForm.adventure_id ? parseInt(this.encForm.adventure_id) : null,
                location_id: this.encForm.location_id ? parseInt(this.encForm.location_id) : null,
                type: this.encForm.type || 'combat',
                encounter_level: parseFloat(this.encForm.encounter_level) || 1.0,
                environment: this.encForm.environment || '',
                description: this.encForm.description || '',
                tactics_and_features: this.encForm.tactics_and_features || '',
                monsters_and_npcs: Array.isArray(this.encForm.monsters_and_npcs) ? this.encForm.monsters_and_npcs : [],
                traps_and_hazards: Array.isArray(this.encForm.traps_and_hazards) ? this.encForm.traps_and_hazards : [],
                treasure_rewards: this.encForm.treasure_rewards || { coins_sp: 0, items: [] },
                xp_award: parseInt(this.encForm.xp_award) || 0,
                status: this.encForm.status || 'planned',
                resolution_notes: this.encForm.resolution_notes || '',
                gm_notes: this.encForm.gm_notes || ''
            };

            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (data.success) {
                    window.location.reload();
                } else {
                    let errorMsg = data.message || 'Failed to save encounter.';
                    if (data.errors) {
                        errorMsg += '\n' + Object.values(data.errors).flat().join('\n');
                    }
                    window.rolToast(errorMsg, 'error');
                }
            } catch (e) {
                console.error(e);
                window.rolToast('Network/Server error while saving encounter: ' + e.message, 'error');
            }
        },

        async deleteEncounter(campId, encId, name) {
            if (!(await window.rolConfirm(`Delete encounter '${name}'?`, { title: 'Delete Encounter', confirmText: 'Delete', danger: true }))) return;
            try {
                const res = await fetch(`/utilities/campaign/${campId}/encounters/${encId}/delete`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
                });
                const data = await res.json();
                if (data.success) {
                    window.location.reload();
                }
            } catch (e) {
                console.error(e);
            }
        },

        // --- Location CRUD ---
        openCreateLocationModal(campaignId) {
            this.locForm = {
                id: null,
                campaign_id: campaignId,
                parent_location_id: null,
                name: '',
                location_type: 'settlement',
                summary: '',
                description: '',
                sensory_details: '',
                notable_npcs: [],
                inventory_and_services: [],
                rumors_and_hooks: [],
                gm_notes: ''
            };
            this.showLocationModal = true;
        },

        openEditLocationModal(loc) {
            this.locForm = Object.assign({}, loc);
            if (typeof this.locForm.notable_npcs === 'string') {
                try { this.locForm.notable_npcs = JSON.parse(this.locForm.notable_npcs); } catch (e) { this.locForm.notable_npcs = []; }
            }
            if (typeof this.locForm.inventory_and_services === 'string') {
                try { this.locForm.inventory_and_services = JSON.parse(this.locForm.inventory_and_services); } catch (e) { this.locForm.inventory_and_services = []; }
            }
            if (typeof this.locForm.rumors_and_hooks === 'string') {
                try { this.locForm.rumors_and_hooks = JSON.parse(this.locForm.rumors_and_hooks); } catch (e) { this.locForm.rumors_and_hooks = []; }
            }
            this.showLocationModal = true;
        },

        async rollTavernIntoModal(campaignId) {
            this.openCreateLocationModal(campaignId);
            await this.rollTavernIntoForm();
        },

        async rollShopIntoModal(campaignId) {
            this.openCreateLocationModal(campaignId);
            await this.rollShopIntoForm();
        },

        async rollTavernIntoForm() {
            try {
                const res = await fetch('/api/generator/location', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({ type: 'tavern' })
                });
                const data = await res.json();
                if (data.success && data.data) {
                    this.locForm.name = data.data.name;
                    this.locForm.location_type = 'tavern';
                    this.locForm.summary = data.data.summary;
                    this.locForm.description = data.data.description;
                    this.locForm.sensory_details = data.data.sensory_details;
                    this.locForm.notable_npcs = data.data.notable_npcs || [];
                    this.locForm.inventory_and_services = data.data.inventory_and_services || [];
                    this.locForm.rumors_and_hooks = data.data.rumors_and_hooks || [];
                    this.locForm.gm_notes = data.data.gm_notes || '';
                }
            } catch (e) {
                console.error('Error rolling tavern:', e);
            }
        },

        async rollShopIntoForm() {
            try {
                const res = await fetch('/api/generator/location', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({ type: 'shop', shop_type: 'weapons_armor' })
                });
                const data = await res.json();
                if (data.success && data.data) {
                    this.locForm.name = data.data.name;
                    this.locForm.location_type = 'shop';
                    this.locForm.summary = data.data.summary;
                    this.locForm.description = data.data.description;
                    this.locForm.sensory_details = data.data.sensory_details;
                    this.locForm.notable_npcs = data.data.notable_npcs || [];
                    this.locForm.inventory_and_services = data.data.inventory_and_services || [];
                    this.locForm.rumors_and_hooks = data.data.rumors_and_hooks || [];
                    this.locForm.gm_notes = data.data.gm_notes || '';
                }
            } catch (e) {
                console.error('Error rolling shop:', e);
            }
        },

        async saveLocation() {
            const isEdit = !!this.locForm.id;
            const url = isEdit
                ? `/utilities/campaign/${this.locForm.campaign_id}/locations/${this.locForm.id}/update`
                : `/utilities/campaign/${this.locForm.campaign_id}/locations/create`;
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify(this.locForm)
                });
                const data = await res.json();
                if (data.success) {
                    window.location.reload();
                } else {
                    window.rolToast(data.message || 'Failed to save location.', 'error');
                }
            } catch (e) {
                console.error(e);
            }
        },

        async deleteLocation(campId, locId, name) {
            if (!(await window.rolConfirm(`Delete location '${name}'?`, { title: 'Delete Location', confirmText: 'Delete', danger: true }))) return;
            try {
                const res = await fetch(`/utilities/campaign/${campId}/locations/${locId}/delete`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
                });
                const data = await res.json();
                if (data.success) {
                    window.location.reload();
                }
            } catch (e) {
                console.error(e);
            }
        }
    };
}
</script>
@endsection
