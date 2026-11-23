@extends('layouts.app', ['title' => 'Encounter & Initiative Tracker', 'containerClass' => 'max-w-[1400px] w-full', 'hideFooter' => true])

@section('content')
<div class="space-y-4" x-data="combatTrackerApp()" x-init="initApp()">
    <!-- Header & Breadcrumb -->
    <div class="flex flex-col md:flex-row md:items-center justify-between border-b border-amber-900/15 pb-2 gap-2">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold font-serif text-slate-900 flex items-center gap-2">
                <span>⚔️</span> Encounter &amp; Initiative Tracker
            </h1>
            <p class="text-stone-600 text-xs mt-0.5">Real-time encounter management, initiative order, traps &amp; hazards, environment, tactical complications, AP, dual defenses, health dials &amp; actions.</p>
        </div>

        <!-- Quick Campaign & Encounter Selector -->
        <div class="flex flex-wrap items-center gap-2 sm:gap-3">
            <!-- Campaign Select -->
            <div class="flex items-center gap-1.5">
                <label class="text-xs font-bold text-amber-950 uppercase tracking-wider font-serif">Campaign:</label>
                <select x-model="selectedCampaignId" @change="onCampaignChange()"
                        class="select-rol text-xs py-1">
                    <option value="">-- Standalone / All --</option>
                    @foreach($campaigns as $camp)
                        <option value="{{ $camp->ID }}" {{ $selectedCampaignId == $camp->ID ? 'selected' : '' }}>
                            🏰 {{ $camp->Name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Encounter Select (Shown when campaign has encounters) -->
            <div class="flex items-center gap-1.5" x-show="selectedCampaignId">
                <label class="text-xs font-bold text-amber-950 uppercase tracking-wider font-serif">Encounter:</label>
                <select x-model="selectedEncounterId" @change="onEncounterChange()"
                        class="select-rol text-xs py-1 max-w-xs">
                    <option value="">-- Choose Encounter / Free Encounter --</option>
                    <template x-for="enc in availableEncounters" :key="enc.id">
                        <option :value="enc.id" x-text="(enc.adventure_name ? '[' + enc.adventure_name + '] ' : '') + enc.name + ' (EL ' + (enc.encounter_level || 1) + ')'"></option>
                    </template>
                </select>
            </div>
        </div>
    </div>

    <!-- Add Combatant Action Bar -->
    <div class="parchment-card p-2 sm:p-2.5 flex flex-wrap items-center justify-between gap-2 shadow-sm border border-amber-900/20 bg-amber-50/95 rounded-xl relative z-50">
        <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
            <!-- Import Party Button -->
            <button type="button" @click="loadCampaignParty()" 
                    class="btn-rol-primary text-xs py-1.5 px-3 flex items-center gap-1.5 shadow-sm cursor-pointer"
                    :title="selectedCampaignId ? 'Import party characters from active campaign' : 'Import player characters'">
                <span>👥</span> <strong>Import Party</strong>
            </button>

            <!-- Quick Add PC Dropdown -->
            <div class="relative z-50" x-data="{ open: false }">
                <button type="button" @click="open = !open" 
                        class="btn-rol-secondary text-xs py-1.5 px-2.5">
                    <span>🧙‍♂️</span> Add PC <span class="text-[9px]">▼</span>
                </button>
                <div x-show="open" @click.outside="open = false" x-cloak
                     class="absolute left-0 mt-1 w-64 parchment-card shadow-lg py-1 z-[60] max-h-60 overflow-y-auto border border-amber-900/30">
                    <template x-for="pc in availablePCs" :key="pc.id">
                        <button type="button" @click="addCombatant(pc); open = false"
                                class="w-full text-left px-3 py-1.5 hover:bg-amber-100 text-xs font-medium text-stone-900 flex items-center justify-between border-b border-amber-900/10 last:border-0 cursor-pointer">
                            <div>
                                <div class="font-bold text-slate-900" x-text="pc.name"></div>
                                <div class="text-[10px] text-slate-500" x-text="(pc.race_name || '') + ' • Lvl ' + pc.level"></div>
                            </div>
                            <span class="text-[10px] text-indigo-700 font-mono font-bold" x-text="'Init +' + pc.init_mod"></span>
                        </button>
                    </template>
                    <div x-show="availablePCs.length === 0" class="px-3 py-2 text-xs text-stone-500 italic">No PCs available</div>
                </div>
            </div>

            <!-- Quick Add NPC Dropdown -->
            <div class="relative z-50" x-data="{ open: false }">
                <button type="button" @click="open = !open" 
                        class="btn-rol-secondary text-xs py-1.5 px-2.5">
                    <span>👤</span> Add NPC <span class="text-[9px]">▼</span>
                </button>
                <div x-show="open" @click.outside="open = false" x-cloak
                     class="absolute left-0 mt-1 w-64 parchment-card shadow-lg py-1 z-[60] max-h-60 overflow-y-auto border border-amber-900/30">
                    <template x-for="npc in availableNPCs" :key="npc.id">
                        <button type="button" @click="addCombatant(npc); open = false"
                                class="w-full text-left px-3 py-1.5 hover:bg-amber-100 text-xs font-medium text-stone-900 flex items-center justify-between border-b border-amber-900/10 last:border-0 cursor-pointer">
                            <div>
                                <div class="font-bold text-slate-900" x-text="npc.name"></div>
                                <div class="text-[10px] text-slate-500" x-text="'Lvl ' + npc.level"></div>
                            </div>
                            <span class="text-[10px] text-amber-700 font-mono font-bold" x-text="'Init +' + npc.init_mod"></span>
                        </button>
                    </template>
                    <div x-show="availableNPCs.length === 0" class="px-3 py-2 text-xs text-stone-500 italic">No saved NPCs</div>
                </div>
            </div>

            <!-- Add Monster Modal Trigger -->
            <button type="button" @click="showMonsterModal = true" 
                    class="btn-rol-secondary text-xs py-1.5 px-2.5">
                <span>👹</span> Bestiary...
            </button>

            <!-- Add Custom Combatant Modal Trigger -->
            <button type="button" @click="showCustomModal = true" 
                    class="btn-rol-secondary text-xs py-1.5 px-2.5">
                <span>➕</span> Custom...
            </button>
        </div>

        <span class="px-2.5 py-1 bg-amber-100/80 text-amber-950 border border-amber-900/25 rounded-md text-xs font-mono font-bold">
            <span x-text="combatants.length"></span> Combatants
        </span>
    </div>

    <!-- Sticky Encounter Control Toolbar (Always visible & accessible on scroll) -->
    <div class="combat-turn-toolbar p-2.5 sm:p-3 flex flex-col lg:flex-row items-center justify-between gap-2.5">
        <!-- Round & Active Turn Status -->
        <div class="flex flex-wrap items-center gap-3 sm:gap-5">
            <!-- Round Counter -->
            <div class="flex items-center gap-2 bg-slate-950/90 px-3 py-1.5 rounded-xl border border-amber-500/50 shadow-inner">
                <span class="text-xs uppercase tracking-wider text-amber-300 font-bold">Round</span>
                <span class="text-2xl font-black text-amber-400 font-mono" x-text="round">1</span>
                <div class="flex flex-col gap-0.5 ml-1">
                    <button type="button" @click="round = Math.max(1, round + 1); logEvent('Advanced to Round ' + round)" class="text-slate-400 hover:text-white text-xs px-1 hover:bg-slate-700 rounded cursor-pointer leading-none">▲</button>
                    <button type="button" @click="round = Math.max(1, round - 1); logEvent('Reverted to Round ' + round)" class="text-slate-400 hover:text-white text-xs px-1 hover:bg-slate-700 rounded cursor-pointer leading-none">▼</button>
                </div>
            </div>

            <!-- Active Turn Display -->
            <div class="space-y-0.5">
                <div class="text-[10px] uppercase tracking-wider font-bold text-amber-300" style="color: #fcd34d !important;">Active Turn</div>
                <div class="flex items-center gap-2">
                    <template x-if="activeCombatant">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse shadow-sm"></span>
                            <template x-if="getCombatantUrl(activeCombatant)">
                                <a :href="getCombatantUrl(activeCombatant)" target="_blank" rel="noopener noreferrer"
                                   class="font-bold text-sm sm:text-base text-amber-200 hover:text-amber-100 hover:underline font-serif inline-flex items-center gap-1"
                                   title="Open character sheet / bestiary in new tab">
                                    <span x-text="activeCombatant.name"></span>
                                    <span class="text-[10px] text-amber-300/70 font-sans no-underline">↗</span>
                                </a>
                            </template>
                            <template x-if="!getCombatantUrl(activeCombatant)">
                                <span class="font-bold text-sm sm:text-base text-amber-200 font-serif" x-text="activeCombatant.name"></span>
                            </template>
                            <span class="text-[10px] px-2 py-0.5 rounded-full font-bold"
                                  :class="{
                                      'bg-sky-900 text-sky-200 border border-sky-400/60': activeCombatant.type === 'pc',
                                      'bg-amber-900 text-amber-200 border border-amber-400/60': activeCombatant.type === 'npc',
                                      'bg-rose-900 text-rose-200 border border-rose-400/60': activeCombatant.type === 'monster'
                                  }"
                                  x-text="activeCombatant.type.toUpperCase()"></span>
                        </div>
                    </template>
                    <template x-if="!activeCombatant">
                        <span class="text-xs text-slate-400 italic">No combatants in initiative</span>
                    </template>
                </div>
            </div>
        </div>

        <!-- Turn Stepper & Global Controls -->
        <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
            <button type="button" @click="prevTurn()" :disabled="combatants.length === 0"
                    class="btn-rol-secondary text-xs py-1.5 px-3 font-semibold disabled:opacity-40 shadow-sm" title="Previous Combatant">
                <span>◀</span> Prev Turn
            </button>
            <button type="button" @click="nextTurn()" :disabled="combatants.length === 0"
                    class="btn-rol-primary text-xs py-1.5 px-3.5 font-bold disabled:opacity-40 shadow-sm" title="Next Combatant (Advances Round on cycle)">
                <span>▶</span> Next Turn
            </button>
            <button type="button" @click="rollAllInitiative()" :disabled="combatants.length === 0"
                    class="btn-rol-secondary text-xs py-1.5 px-2.5 disabled:opacity-40" title="Roll 1d20 + Mod for all combatants">
                <span>🎲</span> Roll All Init
            </button>
            <button type="button" @click="openEndEncounterModal()" :disabled="combatants.length === 0"
                    class="btn-rol-success text-xs py-1.5 px-3 font-bold cursor-pointer disabled:opacity-40 shadow-sm" title="Conclude encounter, award XP and loot">
                <span>🏆</span> End Encounter
            </button>
            <button type="button" @click="resetCombat()"
                    class="btn-rol-danger text-xs py-1.5 px-2.5 font-semibold" title="Reset all HP/SP/AP and rounds">
                <span>🔄</span> Reset
            </button>
        </div>
    </div>

    <!-- Main Flex Workspace: Combatants Ladder (Left) + Fixed Sticky GM Toolkit (Right) -->
    <div class="combat-tracker-workspace">
        <!-- Initiative Ladder & Combatant Cards -->
        <div class="combat-tracker-main space-y-3.5">
            <!-- Encounter Intel & Scene Briefing Drawer (Collapsible) -->
            <div x-show="currentEncounter" x-cloak
                 class="parchment-card border border-amber-900/30 rounded-xl shadow-sm overflow-hidden transition-all duration-200">
                <!-- Header Banner / Toggle Strip -->
                <div class="px-3.5 py-2 bg-gradient-to-r from-amber-100/90 via-amber-50 to-stone-100 border-b border-amber-900/15 flex flex-wrap items-center justify-between gap-2 cursor-pointer select-none"
                     @click="intelExpanded = !intelExpanded">
                    <div class="flex items-center gap-2 flex-wrap min-w-0">
                        <!-- Type Badge with distinct colors & icons -->
                        <span class="text-[10px] uppercase font-black px-2 py-0.5 rounded shadow-sm border flex items-center gap-1 shrink-0"
                              :class="{
                                  'bg-rose-100 text-rose-900 border-rose-300': currentEncounter?.type === 'combat',
                                  'bg-amber-100 text-amber-950 border-amber-400': currentEncounter?.type === 'trap_hazard',
                                  'bg-sky-100 text-sky-950 border-sky-300': currentEncounter?.type === 'social',
                                  'bg-purple-100 text-purple-950 border-purple-300': currentEncounter?.type === 'puzzle',
                                  'bg-emerald-100 text-emerald-950 border-emerald-300': currentEncounter?.type === 'exploration'
                              }">
                            <span x-text="currentEncounter?.type === 'combat' ? '⚔️ Combat' : (currentEncounter?.type === 'trap_hazard' ? '⚠️ Trap / Hazard' : (currentEncounter?.type === 'social' ? '🗣️ Social Parley' : (currentEncounter?.type === 'puzzle' ? '🧩 Puzzle' : (currentEncounter?.type === 'exploration' ? '🗺️ Exploration' : 'Encounter'))))"></span>
                        </span>

                        <!-- Title & Level -->
                        <div class="font-serif font-bold text-slate-900 text-xs sm:text-sm truncate">
                            <span x-show="currentEncounter?.adventure_name" class="text-amber-900/70 font-normal text-[11px]" x-text="'[' + currentEncounter?.adventure_name + '] '"></span>
                            <span x-text="currentEncounter?.name"></span>
                            <span class="text-amber-800 font-mono text-[11px] font-bold ml-1" x-text="'(EL ' + (currentEncounter?.encounter_level || 1) + ')'"></span>
                        </div>

                        <!-- Quick Glance Context Chips (visible even when collapsed) -->
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <!-- Environment Chip -->
                            <template x-if="currentEncounter?.environment">
                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-stone-200/70 text-stone-800 text-[10px] font-medium border border-stone-300 max-w-[200px] truncate"
                                      :title="'Environment: ' + currentEncounter.environment">
                                    <span>🌲</span> <span class="truncate" x-text="currentEncounter.environment"></span>
                                </span>
                            </template>

                            <!-- Traps Count Chip -->
                            <template x-if="currentEncounter?.traps_and_hazards && currentEncounter.traps_and_hazards.length > 0">
                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-rose-100 text-rose-900 text-[10px] font-bold border border-rose-300 shadow-sm">
                                    <span>⚠️</span> <span x-text="currentEncounter.traps_and_hazards.length + ' Trap' + (currentEncounter.traps_and_hazards.length > 1 ? 's' : '')"></span>
                                </span>
                            </template>

                            <!-- Tactical Complications Indicator -->
                            <template x-if="currentEncounter?.tactics_and_features">
                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-amber-200/60 text-amber-950 text-[10px] font-bold border border-amber-300"
                                      title="Has tactical complications & features">
                                    <span>🛡️</span> Tactics
                                </span>
                            </template>
                        </div>
                    </div>

                    <!-- Toggle Button -->
                    <button type="button" @click.stop="intelExpanded = !intelExpanded"
                            class="btn-rol-secondary text-[10px] py-1 px-2.5 flex items-center gap-1 font-bold shrink-0">
                        <span x-text="intelExpanded ? '▲ Collapse Intel' : '▼ Expand Intel & Traps'"></span>
                    </button>
                </div>

                <!-- Expanded Intel Body with Tab Navigation -->
                <div x-show="intelExpanded" class="p-3 bg-amber-50/40 space-y-2.5 border-t border-amber-900/10">
                    <!-- Sub-Tabs Bar -->
                    <div class="flex items-center gap-1 border-b border-amber-900/15 pb-1.5 overflow-x-auto text-xs">
                        <!-- Scene & Narrative Tab Button -->
                        <button type="button" @click="activeIntelTab = 'scene'"
                                class="px-2.5 py-1 rounded-md font-serif font-bold text-xs flex items-center gap-1.5 transition whitespace-nowrap cursor-pointer"
                                :class="activeIntelTab === 'scene' ? 'bg-amber-200 text-amber-950 border border-amber-400/80 shadow-sm' : 'text-stone-600 hover:text-amber-900 hover:bg-amber-100/60'">
                            <span>📜</span> Scene Setup
                            <span x-show="currentEncounter?.description" class="w-1.5 h-1.5 rounded-full bg-amber-600"></span>
                        </button>

                        <!-- Environment Tab Button -->
                        <button type="button" @click="activeIntelTab = 'environment'"
                                class="px-2.5 py-1 rounded-md font-serif font-bold text-xs flex items-center gap-1.5 transition whitespace-nowrap cursor-pointer"
                                :class="activeIntelTab === 'environment' ? 'bg-amber-200 text-amber-950 border border-amber-400/80 shadow-sm' : 'text-stone-600 hover:text-amber-900 hover:bg-amber-100/60'">
                            <span>🌲</span> Environment / Terrain
                            <span x-show="currentEncounter?.environment" class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                        </button>

                        <!-- Tactical Features Tab Button -->
                        <button type="button" @click="activeIntelTab = 'tactics'"
                                class="px-2.5 py-1 rounded-md font-serif font-bold text-xs flex items-center gap-1.5 transition whitespace-nowrap cursor-pointer"
                                :class="activeIntelTab === 'tactics' ? 'bg-amber-200 text-amber-950 border border-amber-400/80 shadow-sm' : 'text-stone-600 hover:text-amber-900 hover:bg-amber-100/60'">
                            <span>🛡️</span> Tactics &amp; Features
                            <span x-show="currentEncounter?.tactics_and_features" class="w-1.5 h-1.5 rounded-full bg-indigo-600"></span>
                        </button>

                        <!-- Traps & Hazards Tab Button -->
                        <button type="button" @click="activeIntelTab = 'traps'"
                                class="px-2.5 py-1 rounded-md font-serif font-bold text-xs flex items-center gap-1.5 transition whitespace-nowrap cursor-pointer"
                                :class="activeIntelTab === 'traps' ? 'bg-amber-200 text-amber-950 border border-amber-400/80 shadow-sm' : 'text-stone-600 hover:text-amber-900 hover:bg-amber-100/60'">
                            <span>⚠️</span> Traps &amp; Hazards
                            <span x-show="currentEncounter?.traps_and_hazards && currentEncounter.traps_and_hazards.length > 0"
                                  class="px-1.5 py-0.5 rounded-full text-[9px] font-black"
                                  :class="activeIntelTab === 'traps' ? 'bg-rose-700 text-white' : 'bg-rose-200 text-rose-900'"
                                  x-text="currentEncounter?.traps_and_hazards?.length || 0"></span>
                        </button>

                        <!-- GM Notes Tab Button -->
                        <button type="button" @click="activeIntelTab = 'gm'"
                                class="px-2.5 py-1 rounded-md font-serif font-bold text-xs flex items-center gap-1.5 transition whitespace-nowrap cursor-pointer"
                                :class="activeIntelTab === 'gm' ? 'bg-amber-200 text-amber-950 border border-amber-400/80 shadow-sm' : 'text-stone-600 hover:text-amber-900 hover:bg-amber-100/60'">
                            <span>🔒</span> GM Secrets
                            <span x-show="currentEncounter?.gm_notes" class="w-1.5 h-1.5 rounded-full bg-purple-600"></span>
                        </button>
                    </div>

                    <!-- Scrollable Tab Content Area (Max Height 280px to protect combatants ladder space) -->
                    <div class="max-h-72 overflow-y-auto pr-1">
                        <!-- Tab 1: Scene Setup & Narrative Read-Aloud -->
                        <div x-show="activeIntelTab === 'scene'" class="space-y-2">
                            <template x-if="currentEncounter?.description">
                                <div class="bg-amber-100/60 border-l-4 border-amber-600 p-3 rounded-r-lg shadow-sm">
                                    <div class="text-[10px] uppercase font-bold text-amber-900/80 tracking-wider font-sans mb-1 flex items-center gap-1">
                                        <span>📜</span> Read-Aloud / Scene Description
                                    </div>
                                    <div class="font-serif italic text-slate-800 text-xs sm:text-sm leading-relaxed whitespace-pre-line"
                                         x-text="currentEncounter.description"></div>
                                </div>
                            </template>
                            <template x-if="!currentEncounter?.description">
                                <div class="text-xs text-stone-500 italic py-4 text-center bg-white/50 rounded-lg border border-dashed border-stone-200">
                                    No scene setup or read-aloud description specified for this encounter.
                                </div>
                            </template>
                        </div>

                        <!-- Tab 2: Environment / Terrain -->
                        <div x-show="activeIntelTab === 'environment'" class="space-y-2">
                            <template x-if="currentEncounter?.environment">
                                <div class="bg-white/80 border border-stone-300 p-3 rounded-lg shadow-sm space-y-1.5">
                                    <div class="text-[10px] uppercase font-bold text-stone-700 tracking-wider font-sans flex items-center gap-1">
                                        <span>🌲</span> Environment, Terrain &amp; Atmosphere
                                    </div>
                                    <div class="text-xs text-slate-900 leading-relaxed whitespace-pre-line font-medium"
                                         x-text="currentEncounter.environment"></div>
                                </div>
                            </template>
                            <template x-if="!currentEncounter?.environment">
                                <div class="text-xs text-stone-500 italic py-4 text-center bg-white/50 rounded-lg border border-dashed border-stone-200">
                                    Standard environment / no special terrain hazards or lighting conditions specified.
                                </div>
                            </template>
                        </div>

                        <!-- Tab 3: Tactical Complications & Features -->
                        <div x-show="activeIntelTab === 'tactics'" class="space-y-2">
                            <template x-if="currentEncounter?.tactics_and_features">
                                <div class="bg-white/80 border border-stone-300 p-3 rounded-lg shadow-sm space-y-1.5">
                                    <div class="text-[10px] uppercase font-bold text-indigo-900 tracking-wider font-sans flex items-center gap-1">
                                        <span>🛡️</span> Tactical Complications, Hazards &amp; Battle Features
                                    </div>
                                    <div class="text-xs text-slate-900 leading-relaxed whitespace-pre-line"
                                         x-text="currentEncounter.tactics_and_features"></div>
                                </div>
                            </template>
                            <template x-if="!currentEncounter?.tactics_and_features">
                                <div class="text-xs text-stone-500 italic py-4 text-center bg-white/50 rounded-lg border border-dashed border-stone-200">
                                    Standard encounter space / no tactical complications or terrain features specified.
                                </div>
                            </template>
                        </div>

                        <!-- Tab 4: Traps & Hazards (Interactive Cards) -->
                        <div x-show="activeIntelTab === 'traps'" class="space-y-2">
                            <template x-if="currentEncounter?.traps_and_hazards && currentEncounter.traps_and_hazards.length > 0">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                                    <template x-for="(trap, tIdx) in currentEncounter.traps_and_hazards" :key="tIdx">
                                        <div class="p-2.5 rounded-xl border shadow-sm transition duration-150 space-y-2"
                                             :class="trap.is_disabled ? 'bg-stone-100 border-stone-300 opacity-75' : (trap.is_triggered ? 'bg-rose-50/70 border-rose-300 ring-1 ring-rose-400' : 'bg-white border-amber-900/25')">
                                            <!-- Trap Header -->
                                            <div class="flex items-center justify-between gap-1.5 border-b border-stone-200 pb-1">
                                                <div class="flex items-center gap-1.5 min-w-0">
                                                    <span class="text-sm">⚠️</span>
                                                    <strong class="text-xs text-slate-900 truncate" x-text="trap.name || ('Trap #' + (tIdx + 1))"></strong>
                                                    <span class="text-[9px] px-1.5 py-0.5 rounded font-bold uppercase bg-stone-100 text-stone-700 border border-stone-300"
                                                          x-text="trap.type || 'Mechanical'"></span>
                                                </div>
                                                <span class="text-[9px] font-black px-1.5 py-0.5 rounded shrink-0"
                                                      :class="trap.is_disabled ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : (trap.is_triggered ? 'bg-rose-600 text-white' : 'bg-amber-100 text-amber-900 border border-amber-300')"
                                                      x-text="trap.is_disabled ? '✓ Disabled' : (trap.is_triggered ? '💥 Triggered' : '⚡ Armed')"></span>
                                            </div>

                                            <!-- Trap DCs & Stats Pills -->
                                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-1.5 text-[11px]">
                                                <div class="bg-stone-50 border border-stone-200 rounded p-1">
                                                    <span class="text-[9px] uppercase font-bold text-slate-500 block">Search / Percep</span>
                                                    <span class="font-bold text-slate-900" x-text="trap.search_dc ? 'DC ' + trap.search_dc : (trap.perception_dc ? 'DC ' + trap.perception_dc : '—')"></span>
                                                </div>
                                                <div class="bg-stone-50 border border-stone-200 rounded p-1">
                                                    <span class="text-[9px] uppercase font-bold text-slate-500 block">Disable Device</span>
                                                    <span class="font-bold text-slate-900" x-text="trap.disable_dc ? 'DC ' + trap.disable_dc : '—'"></span>
                                                </div>
                                                <div class="bg-indigo-50/70 border border-indigo-200 rounded p-1 col-span-2 sm:col-span-1">
                                                    <span class="text-[9px] uppercase font-bold text-indigo-700 block">Attack / Save</span>
                                                    <span class="font-bold text-indigo-950 truncate block" x-text="trap.attack_or_save || '—'"></span>
                                                </div>
                                            </div>

                                            <!-- Damage / Effect -->
                                            <div class="p-1.5 bg-rose-50/50 border border-rose-200 rounded text-xs flex items-center justify-between gap-2">
                                                <span class="text-[10px] uppercase font-bold text-rose-800 shrink-0">Effect:</span>
                                                <span class="font-mono font-bold text-rose-950 truncate text-[11px]" x-text="trap.damage_effect || 'None'"></span>
                                            </div>

                                            <!-- Reset & Trigger Info if available -->
                                            <div class="text-[10px] text-slate-500 flex items-center justify-between">
                                                <span x-show="trap.trigger" x-text="'Trigger: ' + trap.trigger"></span>
                                                <span x-show="trap.reset" x-text="'Reset: ' + trap.reset"></span>
                                            </div>

                                            <!-- Action Buttons -->
                                            <div class="flex items-center gap-1.5 pt-1 border-t border-stone-200">
                                                <button type="button" @click="triggerTrap(trap, tIdx)" :disabled="trap.is_disabled"
                                                        class="btn-rol-danger text-xs py-1 px-2.5 font-bold cursor-pointer disabled:opacity-40 flex items-center gap-1 shadow-sm">
                                                    <span>⚡</span> Trigger Trap
                                                </button>
                                                <button type="button" @click="rollTrapDamage(trap)" :disabled="!trap.damage_effect"
                                                        class="btn-rol-secondary text-xs py-1 px-2 font-semibold cursor-pointer disabled:opacity-40"
                                                        title="Roll trap damage only">
                                                    <span>🎲</span> Dmg
                                                </button>
                                                <button type="button" @click="toggleTrapDisarm(trap)"
                                                        class="btn-rol-secondary text-xs py-1 px-2 cursor-pointer ml-auto"
                                                        x-text="trap.is_disabled ? '⚙️ Re-arm' : '🛡️ Disarm'">
                                                </button>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </template>
                            <template x-if="!currentEncounter?.traps_and_hazards || currentEncounter.traps_and_hazards.length === 0">
                                <div class="text-xs text-stone-500 italic py-4 text-center bg-white/50 rounded-lg border border-dashed border-stone-200">
                                    No traps or environmental hazards recorded for this encounter.
                                </div>
                            </template>
                        </div>

                        <!-- Tab 5: GM Secrets & Hidden Details -->
                        <div x-show="activeIntelTab === 'gm'" class="space-y-2">
                            <template x-if="currentEncounter?.gm_notes">
                                <div class="bg-purple-50/70 border-l-4 border-purple-600 p-3 rounded-r-lg shadow-sm space-y-1">
                                    <div class="text-[10px] uppercase font-bold text-purple-900 tracking-wider font-sans flex items-center gap-1">
                                        <span>🔒</span> GM Confidential Notes (Secrets, Morale &amp; Clues)
                                    </div>
                                    <div class="text-xs text-purple-950 leading-relaxed whitespace-pre-line"
                                         x-text="currentEncounter.gm_notes"></div>
                                </div>
                            </template>
                            <template x-if="!currentEncounter?.gm_notes">
                                <div class="text-xs text-stone-500 italic py-4 text-center bg-white/50 rounded-lg border border-dashed border-stone-200">
                                    No confidential GM notes specified for this encounter.
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Empty State -->
            <div x-show="combatants.length === 0" class="bg-white border-2 border-dashed border-slate-200 rounded-2xl p-10 text-center space-y-3">
                <span class="text-4xl">⚔️</span>
                <h3 class="text-base font-bold text-slate-700">No Combatants in Encounter</h3>
                <p class="text-xs text-slate-500 max-w-md mx-auto">Choose a Campaign Encounter from the header, or click <strong>Import Party</strong>, Add PC, Add NPC, or Bestiary to populate combatants.</p>
            </div>

            <!-- Combatants List (Natural Smooth Scrolling) -->
            <div class="space-y-3 pr-1 sm:pr-2">
                <template x-for="(c, idx) in sortedCombatants" :key="c.id">
                    <div :id="'combatant-card-' + c.id"
                         x-data="{
                             condOpen: false,
                             condSearch: '',
                             showMob: false,
                             showDef: false,
                             showAttacks: true,
                             showSpecAtt: false,
                             showSpecAbil: false,
                             showSkills: false,
                             showSpells: false,
                             showPossessions: false,
                             showLore: false,
                             showNotes: false,
                             toggleAll(expand) {
                                 this.showMob = expand;
                                 this.showDef = expand;
                                 this.showAttacks = true;
                                 this.showSpecAtt = expand;
                                 this.showSpecAbil = expand;
                                 this.showSkills = expand;
                                 this.showSpells = expand;
                                 this.showPossessions = expand;
                                 this.showLore = expand;
                                 this.showNotes = expand;
                             },
                             isAllExpanded() {
                                 return this.showDef && this.showSpecAtt && this.showSpecAbil && this.showSkills && this.showSpells && this.showPossessions;
                             }
                         }"
                         class="bg-white border rounded-xl shadow-sm transition duration-150 relative overflow-hidden"
                         :class="{
                             'ring-2 ring-red-600 border-red-500 bg-red-50/50 shadow-lg': (c.hp_curr <= -10 || (c.conditions && (c.conditions.includes('Dead') || c.conditions.includes('DEAD')))),
                             'ring-2 ring-rose-500 border-rose-400 bg-rose-50/30 shadow-md animate-pulse': (c.hp_curr <= 0 && c.hp_curr > -10 && !(c.conditions && (c.conditions.includes('Dead') || c.conditions.includes('DEAD')))),
                             'ring-2 ring-amber-400 border-amber-300 bg-amber-50/15 shadow-md': (activeIndex === idx && c.hp_curr > 0),
                             'border-slate-300': (activeIndex !== idx && c.hp_curr > 0),
                             'z-30': condOpen
                         }">
                        
                        <!-- Severe Status Banner -->
                        <template x-if="c.hp_curr <= -10 || (c.conditions && (c.conditions.includes('Dead') || c.conditions.includes('DEAD')))">
                            <div class="bg-red-700 text-white font-black text-xs px-3 py-1 text-center tracking-widest uppercase flex items-center justify-center gap-2 shadow-inner">
                                <span>💀</span> COMBATANT IS DEAD <span>💀</span>
                            </div>
                        </template>
                        <template x-if="c.hp_curr <= 0 && c.hp_curr > -10 && !(c.conditions && (c.conditions.includes('Dead') || c.conditions.includes('DEAD')))">
                            <div class="bg-rose-600 text-white font-black text-xs px-3 py-1 text-center tracking-widest uppercase flex items-center justify-center gap-2 shadow-inner animate-pulse">
                                <span>⚠️</span> COMBATANT IS DYING (UNCONSCIOUS &amp; BLEEDING) <span>⚠️</span>
                            </div>
                        </template>

                        <!-- 1. Top Encounter Control Header Bar -->
                        <div class="bg-slate-950 text-white px-3.5 py-1.5 flex flex-wrap items-center justify-between gap-2 border-b border-slate-900">
                            <div class="flex items-center gap-2 flex-wrap">
                                <!-- Reorder Buttons -->
                                <div class="flex flex-col gap-0.5">
                                    <button type="button" @click="moveCombatant(idx, -1)" class="text-slate-400 hover:text-white text-[10px] leading-none cursor-pointer p-0.5" title="Move earlier in initiative order">▲</button>
                                    <button type="button" @click="moveCombatant(idx, 1)" class="text-slate-400 hover:text-white text-[10px] leading-none cursor-pointer p-0.5" title="Move later in initiative order">▼</button>
                                </div>

                                <!-- Active Turn Status Indicator -->
                                <template x-if="activeIndex === idx">
                                    <span class="font-black text-[10px] uppercase px-2 py-0.5 rounded tracking-wider shadow-sm animate-pulse flex items-center gap-1 font-sans"
                                          style="background: linear-gradient(135deg, #f59e0b, #d97706) !important; color: #ffffff !important; text-shadow: 0 1px 1px rgba(0,0,0,0.5);">
                                        <span>⚡</span> Active Turn
                                    </span>
                                </template>
                                <template x-if="activeIndex !== idx">
                                    <button type="button" @click="setActiveCombatant(idx)" 
                                            class="bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white text-[10px] font-bold px-2 py-0.5 rounded border border-slate-700 transition cursor-pointer font-sans"
                                            title="Click to make this combatant active">
                                        Turn #<span x-text="idx + 1"></span>
                                    </button>
                                </template>

                                <!-- Reactions Tracker per Round -->
                                <label class="inline-flex items-center gap-1.5 text-[11px] font-mono text-slate-300 bg-slate-900 border border-slate-800 px-2 py-0.5 rounded cursor-pointer select-none"
                                       title="Check off reaction used this round (auto-resets each round)">
                                    <input type="checkbox" x-model="c.reaction_used" class="rounded text-amber-500 focus:ring-0 cursor-pointer h-3.5 w-3.5" />
                                    <span :class="c.reaction_used ? 'line-through text-slate-500' : 'text-amber-400 font-bold'">React:</span>
                                    <span x-text="(c.reactions || 1) + '/rnd'" :class="c.reaction_used ? 'line-through text-slate-500' : 'text-slate-200'"></span>
                                </label>
                            </div>

                            <!-- Right Controls: Initiative, Expand/Collapse, Duplicate, Remove -->
                            <div class="flex items-center gap-1.5 flex-wrap text-xs font-sans">
                                <!-- Rolled Initiative Box with input and reroll -->
                                <div class="inline-flex items-center gap-1 bg-slate-900 border border-slate-800 rounded px-2 py-0.5 text-[11px] font-mono">
                                    <span class="text-slate-400 font-bold uppercase text-[10px]">Init:</span>
                                    <input type="number" x-model.number="c.init_total" 
                                           class="w-10 text-center font-mono font-bold text-xs bg-slate-950 border border-slate-800 rounded text-amber-400 focus:outline-none focus:border-amber-500 py-0.5"
                                           placeholder="0" />
                                    <button type="button" @click="rollInitiative(c)" title="Reroll Initiative (1d20 + Mod)"
                                            class="text-xs text-amber-400 hover:text-amber-200 font-bold px-1 rounded hover:bg-slate-800 transition cursor-pointer">
                                        🎲
                                    </button>
                                    <span class="text-slate-500 text-[10px]" x-text="'(' + (((c.init_mod || 0) >= 0 ? '+' : '') + (c.init_mod || 0)) + ')'"></span>
                                </div>

                                <!-- Section Expand / Collapse All Toggle -->
                                <button type="button" 
                                        @click="isAllExpanded() ? toggleAll(false) : toggleAll(true)"
                                        class="px-2 py-0.5 bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white rounded border border-slate-700 transition text-[10px] cursor-pointer"
                                        :title="isAllExpanded() ? 'Collapse all secondary sections' : 'Expand all sections'">
                                    <span x-text="isAllExpanded() ? 'Collapse All [−]' : 'Expand All [+]'"></span>
                                </button>

                                <!-- Duplicate & Remove Buttons -->
                                <button type="button" @click="duplicateCombatant(c)" title="Duplicate Combatant"
                                        class="p-1 text-slate-400 hover:text-slate-200 rounded hover:bg-slate-800 transition cursor-pointer text-xs">
                                    📑
                                </button>
                                <button type="button" @click="removeCombatant(c.id)" title="Remove from Encounter"
                                        class="p-1 text-slate-400 hover:text-rose-400 rounded hover:bg-rose-950/60 transition cursor-pointer text-xs">
                                    ✕
                                </button>
                            </div>
                        </div>

                        <!-- 2. Prominent Distinct Stat Block Header -->
                        <div class="px-3.5 py-2.5 bg-gradient-to-r from-stone-100 via-amber-50/40 to-stone-50 border-b border-amber-900/20">
                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <div class="flex items-center gap-2 flex-wrap min-w-0">
                                    <!-- Type Badge (PC / NPC / Monster) -->
                                    <span class="text-[10px] font-black px-2 py-0.5 rounded uppercase tracking-wider shadow-sm font-sans"
                                          :class="{
                                              'bg-indigo-100 text-indigo-900 border border-indigo-300': c.type === 'pc',
                                              'bg-amber-100 text-amber-950 border border-amber-300': c.type === 'npc',
                                              'bg-rose-100 text-rose-950 border border-rose-300': c.type !== 'pc' && c.type !== 'npc'
                                          }"
                                          x-text="(c.type || 'monster').toUpperCase()"></span>

                                    <!-- Combatant Name (Larger & Distinct Font) -->
                                    <template x-if="getCombatantUrl(c)">
                                        <a :href="getCombatantUrl(c)" target="_blank" rel="noopener noreferrer"
                                           class="font-serif font-bold text-slate-950 hover:text-indigo-800 hover:underline text-base sm:text-lg leading-tight inline-flex items-center gap-1"
                                           title="Open character sheet / bestiary in new tab">
                                            <span x-text="c.name"></span>
                                            <span class="text-xs text-slate-400 font-sans no-underline">↗</span>
                                        </a>
                                    </template>
                                    <template x-if="!getCombatantUrl(c)">
                                        <span class="font-serif font-bold text-slate-950 text-base sm:text-lg leading-tight" x-text="c.name"></span>
                                    </template>
                                </div>

                                <!-- Level / CL & XP Badge -->
                                <div class="flex items-center gap-1.5 font-mono text-xs shrink-0">
                                    <span class="bg-slate-900 text-white font-bold px-2 py-0.5 rounded shadow-sm text-[11px]"
                                          x-text="c.type === 'pc' ? 'Lvl ' + c.level : 'CL ' + (c.statblock?.cl ?? c.level)"></span>
                                    <template x-if="c.statblock?.xp || c.xp">
                                        <span class="text-slate-600 font-semibold text-[11px]" x-text="'(' + (c.statblock?.xp || c.xp) + ' XP)'"></span>
                                    </template>
                                </div>
                            </div>

                            <!-- Identity Sub-Line (Gender, Race, Classes, Alignment, Size, Type/Subtype) -->
                            <div class="mt-1 text-xs text-slate-700 font-mono flex flex-wrap items-center gap-x-2 gap-y-0.5 leading-relaxed">
                                <template x-if="c.statblock?.race_str || c.race_name">
                                    <span class="font-semibold text-slate-900" x-text="(c.statblock?.gender_str ? c.statblock.gender_str + ' ' : '') + (c.statblock?.race_str || c.race_name)"></span>
                                </template>
                                <template x-if="c.statblock?.class_str">
                                    <span class="text-indigo-950 font-bold" x-text="'• ' + c.statblock.class_str"></span>
                                </template>
                                <span class="text-slate-600" x-text="'• ' + (c.statblock?.alignment || 'TN') + ' ' + (c.statblock?.size_abbr || 'M') + ' ' + (c.statblock?.type_subtype || (c.type === 'pc' ? 'Humanoid' : 'Creature'))"></span>
                            </div>
                        </div>

                        <!-- Row 2: Vitals & Senses -->
                        <div class="px-3.5 py-1 bg-white border-b border-slate-300 text-xs font-mono leading-relaxed flex flex-wrap items-center gap-x-3 gap-y-1">
                            <div>
                                <strong class="text-slate-950 font-sans font-semibold">Init</strong> 
                                <span x-text="c.statblock?.init_str || (((c.init_mod || 0) >= 0 ? '+' : '') + (c.init_mod || 0))"></span>;
                            </div>
                            <div>
                                <strong class="text-slate-950 font-sans font-semibold">AP</strong> 
                                <span x-text="c.ap_max"></span>;
                            </div>
                            <div>
                                <strong class="text-slate-950 font-sans font-semibold">React</strong> 
                                <span x-text="c.reactions || 1"></span>;
                            </div>
                            <div>
                                <strong class="text-slate-950 font-sans font-semibold">Spd</strong> 
                                <span x-text="c.statblock?.spd_str || c.speed || '30''"></span>;
                            </div>
                            <div>
                                <strong class="text-slate-950 font-sans font-semibold">Perc</strong> 
                                <button type="button" @click="rollPerception(c)" 
                                        class="hover:bg-indigo-50 text-indigo-900 font-bold px-1 py-0.5 rounded hover:underline inline-flex items-center gap-0.5 cursor-pointer"
                                        title="Roll Perception check (1d20! + bonus)">
                                    <span x-text="c.statblock?.perc ?? 10"></span>
                                    <span class="text-[10px] text-indigo-600">🎲</span>
                                </button>;
                            </div>
                            <template x-if="c.statblock?.senses_str">
                                <div>
                                    <strong class="text-slate-950 font-sans font-semibold">Senses</strong> 
                                    <span x-text="c.statblock.senses_str"></span>;
                                </div>
                            </template>
                            <template x-if="c.statblock?.lang_str">
                                <div>
                                    <strong class="text-slate-950 font-sans font-semibold">Lang</strong> 
                                    <span x-text="c.statblock.lang_str"></span>
                                </div>
                            </template>
                        </div>

                        <!-- Row 3: Ability Scores (with Clickable Checks) -->
                        <div class="px-3.5 py-1 bg-slate-50/70 border-b border-slate-300 text-xs font-mono leading-relaxed flex flex-wrap items-center gap-x-2 gap-y-0.5">
                            <template x-for="ab in ['Str', 'Con', 'Dex', 'Int', 'Wis', 'Cha']" :key="ab">
                                <button type="button" 
                                        @click="rollAbilityCheck(c, ab, c.statblock?.abilities?.[ab]?.mod ?? 0)"
                                        class="hover:bg-amber-100 hover:text-amber-950 px-1 py-0.5 rounded transition cursor-pointer text-left inline-flex items-center gap-0.5"
                                        :title="'Roll ' + ab + ' Check (1d20! + Mod)'">
                                    <strong class="text-slate-950 font-sans font-semibold" x-text="ab"></strong>
                                    <span x-text="c.statblock?.abilities?.[ab]?.score ?? 10"></span>
                                    <span class="text-slate-500 font-bold" x-text="'(' + (c.statblock?.abilities?.[ab]?.mod_str ?? '+0') + ')'"></span>
                                    <span class="text-[9px] text-amber-600">🎲</span>
                                </button>
                            </template>
                        </div>

                        <!-- Row 4: Spec Mob (collapsible) -->
                        <template x-if="c.statblock?.mob_str && c.statblock.mob_str !== 'None'">
                            <div class="px-3.5 py-1 bg-white border-b border-slate-300 text-xs font-mono leading-relaxed flex items-start justify-between gap-2">
                                <div class="flex-1 min-w-0">
                                    <strong class="text-slate-950 font-sans font-semibold">Spec Mob:</strong>
                                    <span x-show="showMob" x-text="c.statblock.mob_str"></span>
                                    <span x-show="!showMob" x-cloak class="text-slate-400 italic font-sans text-[11px]">(movement traits hidden)</span>
                                </div>
                                <button type="button" @click="showMob = !showMob"
                                        class="shrink-0 text-[10px] px-1.5 py-0.5 rounded text-slate-500 hover:text-slate-900 hover:bg-slate-200 transition font-mono cursor-pointer"
                                        :title="showMob ? 'Collapse section' : 'Expand section'">
                                    <span x-text="showMob ? '[−]' : '[+]'"></span>
                                </button>
                            </div>
                        </template>

                        <!-- Row 5: Defenses & Saves (with Clickable Saving Throws) -->
                        <div class="px-3.5 py-1 bg-slate-50/70 border-b border-slate-300 text-xs font-mono leading-relaxed flex flex-wrap items-center gap-x-2 gap-y-1">
                            <div>
                                <strong class="text-slate-950 font-sans font-semibold">DeCa/p</strong> 
                                <span class="font-bold text-slate-900" x-text="c.deca"></span>/<span class="font-bold text-slate-900" x-text="c.decp"></span>
                                <span class="text-slate-500" x-text="'(Crit ' + (c.statblock?.crit_score || '+20') + ')'"></span>;
                            </div>
                            <div>
                                <strong class="text-slate-950 font-sans font-semibold">DR</strong> 
                                <span x-text="c.dr || 0"></span>;
                            </div>
                            <template x-if="(c.mr || 0) > 0">
                                <div>
                                    <strong class="text-slate-950 font-sans font-semibold">MR</strong> 
                                    <span x-text="c.mr"></span>;
                                </div>
                            </template>
                            <div class="flex items-center gap-1.5">
                                <strong class="text-slate-950 font-sans font-semibold">Fort/Ref/Will</strong>
                                <button type="button" @click="rollSave(c, 'Fort', c.fort)" 
                                        class="hover:bg-emerald-100 hover:text-emerald-950 px-1 py-0.5 rounded font-bold text-emerald-900 transition cursor-pointer"
                                        title="Roll Fortitude Save (1d20! + bonus)">
                                    Fort <span x-text="c.fort"></span> 🎲
                                </button>
                                <span class="text-slate-300">/</span>
                                <button type="button" @click="rollSave(c, 'Ref', c.ref)" 
                                        class="hover:bg-blue-100 hover:text-blue-950 px-1 py-0.5 rounded font-bold text-blue-900 transition cursor-pointer"
                                        title="Roll Reflex Save (1d20! + bonus)">
                                    Ref <span x-text="c.ref"></span> 🎲
                                </button>
                                <span class="text-slate-300">/</span>
                                <button type="button" @click="rollSave(c, 'Will', c.will)" 
                                        class="hover:bg-indigo-100 hover:text-indigo-950 px-1 py-0.5 rounded font-bold text-indigo-900 transition cursor-pointer"
                                        title="Roll Will Save (1d20! + bonus)">
                                    Will <span x-text="c.will"></span> 🎲
                                </button>
                            </div>
                        </div>

                        <!-- Row 6: Interactive Resource Box (AP, HP, SP, PP) & Conditions -->
                        <div class="px-3.5 py-2.5 bg-white border-b border-slate-300 space-y-2">
                            <!-- Grid for AP, HP, SP, PP (Fits on a single row) -->
                            <div class="combat-resources-grid grid grid-cols-4 gap-1.5 sm:gap-2">
                                <!-- Action Points (AP) -->
                                <div class="bg-amber-50/50 border border-amber-900/20 rounded-lg p-1.5 flex flex-col justify-between">
                                    <div class="flex items-center justify-between text-[11px] leading-tight mb-1">
                                        <span class="font-bold text-amber-950 flex items-center gap-0.5">⚡ AP</span>
                                        <button type="button" @click="resetAp(c)" class="text-[9px] text-amber-800 hover:underline cursor-pointer font-bold opacity-80 hover:opacity-100" title="Reset AP to max">↺ Reset</button>
                                    </div>
                                    <div class="flex items-center justify-between gap-1">
                                        <div class="flex items-center gap-0.5 font-mono">
                                            <input type="number" x-model.number="c.ap_curr" min="0" :max="c.ap_max"
                                                   class="w-8 sm:w-9 text-center font-mono font-bold text-xs bg-white border border-amber-900/30 rounded py-0.5 px-0.5 text-slate-900 focus:outline-none" />
                                            <span class="text-[9px] text-slate-400 font-bold">/</span>
                                            <span class="text-[11px] text-slate-600 font-bold px-0.5" x-text="c.ap_max"></span>
                                        </div>
                                        <div class="flex items-center gap-0.5 shrink-0">
                                            <button type="button" @click="c.ap_curr = Math.max(0, c.ap_curr - 1)" class="px-1 py-0.5 bg-white hover:bg-amber-100 text-slate-700 text-[9px] font-bold rounded border border-amber-900/20 cursor-pointer">-1</button>
                                            <button type="button" @click="c.ap_curr = Math.min(c.ap_max, c.ap_curr + 1)" class="px-1 py-0.5 bg-white hover:bg-amber-100 text-slate-700 text-[9px] font-bold rounded border border-amber-900/20 cursor-pointer">+1</button>
                                        </div>
                                    </div>
                                    <div class="w-full bg-slate-200 h-1 sm:h-1.5 rounded-full overflow-hidden mt-1">
                                        <div class="bg-amber-500 h-full rounded-full transition-all duration-300"
                                             :style="'width: ' + Math.min(100, Math.max(0, (c.ap_curr / (c.ap_max || 1)) * 100)) + '%'"></div>
                                    </div>
                                </div>

                                <!-- Hit Points (HP) -->
                                <div class="bg-rose-50/50 border border-rose-900/20 rounded-lg p-1.5 flex flex-col justify-between">
                                    <div class="flex items-center justify-between text-[11px] leading-tight mb-1">
                                        <span class="font-bold text-rose-950 flex items-center gap-0.5">❤️ HP</span>
                                        <div class="flex items-center gap-1">
                                            <span class="text-[8px] sm:text-[9px] font-bold leading-none uppercase"
                                                  :class="{
                                                      'text-emerald-700': c.hp_curr > c.hp_max * 0.5,
                                                      'text-amber-700': c.hp_curr <= c.hp_max * 0.5 && c.hp_curr > 0,
                                                      'text-rose-700 font-black': c.hp_curr <= 0
                                                  }"
                                                  x-text="c.hp_curr <= 0 ? (c.hp_curr <= -10 ? 'DEAD' : 'DYING') : (c.hp_curr <= c.hp_max * 0.5 ? 'BLOODIED' : 'OK')"></span>
                                            <button type="button" @click="resetHp(c)" class="text-[9px] text-rose-800 hover:underline cursor-pointer font-bold opacity-80 hover:opacity-100" title="Reset HP to max">↺ Reset</button>
                                        </div>
                                    </div>
                                    <div class="flex items-center justify-between gap-1">
                                        <div class="flex items-center gap-0.5 font-mono">
                                            <input type="number" x-model.number="c.hp_curr"
                                                   class="w-8 sm:w-9 text-center font-mono font-bold text-xs bg-white border border-rose-900/30 rounded py-0.5 px-0.5 text-slate-900 focus:outline-none" />
                                            <span class="text-[9px] text-slate-400 font-bold">/</span>
                                            <input type="number" x-model.number="c.hp_max"
                                                   class="w-8 sm:w-9 text-center font-mono text-[11px] bg-slate-100 border border-slate-300 rounded py-0.5 px-0.5 text-slate-600 focus:outline-none" />
                                        </div>
                                        <div class="flex items-center gap-0.5 shrink-0">
                                            <button type="button" @click="applyHpDelta(c, -5)" title="-5 HP" class="px-0.5 sm:px-1 py-0.5 bg-rose-100 hover:bg-rose-200 text-rose-900 text-[9px] font-bold rounded border border-rose-300 cursor-pointer">-5</button>
                                            <button type="button" @click="applyHpDelta(c, -1)" title="-1 HP" class="px-0.5 sm:px-1 py-0.5 bg-rose-100 hover:bg-rose-200 text-rose-900 text-[9px] font-bold rounded border border-rose-300 cursor-pointer">-1</button>
                                            <button type="button" @click="applyHpDelta(c, 1)" title="+1 HP" class="px-0.5 sm:px-1 py-0.5 bg-emerald-100 hover:bg-emerald-200 text-emerald-900 text-[9px] font-bold rounded border border-emerald-300 cursor-pointer">+1</button>
                                            <button type="button" @click="applyHpDelta(c, 5)" title="+5 HP" class="px-0.5 sm:px-1 py-0.5 bg-emerald-100 hover:bg-emerald-200 text-emerald-900 text-[9px] font-bold rounded border border-emerald-300 cursor-pointer">+5</button>
                                        </div>
                                    </div>
                                    <div class="w-full bg-slate-200 h-1 sm:h-1.5 rounded-full overflow-hidden mt-1">
                                        <div class="h-full rounded-full transition-all duration-300"
                                             :style="'width: ' + Math.min(100, Math.max(0, (c.hp_curr / (c.hp_max || 1)) * 100)) + '%'"
                                             :class="{
                                                 'bg-emerald-500': c.hp_curr > c.hp_max * 0.5,
                                                 'bg-amber-500': c.hp_curr <= c.hp_max * 0.5 && c.hp_curr > 0,
                                                 'bg-rose-600': c.hp_curr <= 0
                                             }"></div>
                                    </div>
                                </div>

                                <!-- Stamina Points (SP) -->
                                <div class="bg-blue-50/50 border border-blue-900/20 rounded-lg p-1.5 flex flex-col justify-between">
                                    <div class="flex items-center justify-between text-[11px] leading-tight mb-1">
                                        <span class="font-bold text-blue-950 flex items-center gap-0.5">🛡️ SP</span>
                                        <button type="button" @click="resetSp(c)" class="text-[9px] text-blue-800 hover:underline cursor-pointer font-bold opacity-80 hover:opacity-100" title="Reset SP to max">↺ Reset</button>
                                    </div>
                                    <div class="flex items-center justify-between gap-1">
                                        <div class="flex items-center gap-0.5 font-mono">
                                            <input type="number" x-model.number="c.sp_curr" min="0"
                                                   class="w-8 sm:w-9 text-center font-mono font-bold text-xs bg-white border border-blue-900/30 rounded py-0.5 px-0.5 text-slate-900 focus:outline-none" />
                                            <span class="text-[9px] text-slate-400 font-bold">/</span>
                                            <input type="number" x-model.number="c.sp_max"
                                                   class="w-8 sm:w-9 text-center font-mono text-[11px] bg-slate-100 border border-slate-300 rounded py-0.5 px-0.5 text-slate-600 focus:outline-none" />
                                        </div>
                                        <div class="flex items-center gap-0.5 shrink-0">
                                            <button type="button" @click="c.sp_curr = Math.max(0, c.sp_curr - 5)" title="-5 SP" class="px-0.5 sm:px-1 py-0.5 bg-blue-100 hover:bg-blue-200 text-blue-900 text-[9px] font-bold rounded border border-blue-300 cursor-pointer">-5</button>
                                            <button type="button" @click="c.sp_curr = Math.max(0, c.sp_curr - 1)" title="-1 SP" class="px-0.5 sm:px-1 py-0.5 bg-blue-100 hover:bg-blue-200 text-blue-900 text-[9px] font-bold rounded border border-blue-300 cursor-pointer">-1</button>
                                            <button type="button" @click="c.sp_curr = Math.min(c.sp_max, c.sp_curr + 1)" title="+1 SP" class="px-0.5 sm:px-1 py-0.5 bg-blue-100 hover:bg-blue-200 text-blue-900 text-[9px] font-bold rounded border border-blue-300 cursor-pointer">+1</button>
                                            <button type="button" @click="c.sp_curr = Math.min(c.sp_max, c.sp_curr + 5)" title="+5 SP" class="px-0.5 sm:px-1 py-0.5 bg-blue-100 hover:bg-blue-200 text-blue-900 text-[9px] font-bold rounded border border-blue-300 cursor-pointer">+5</button>
                                        </div>
                                    </div>
                                    <div class="w-full bg-slate-200 h-1 sm:h-1.5 rounded-full overflow-hidden mt-1">
                                        <div class="bg-blue-500 h-full rounded-full transition-all duration-300"
                                             :style="'width: ' + Math.min(100, Math.max(0, (c.sp_curr / (c.sp_max || 1)) * 100)) + '%'"></div>
                                    </div>
                                </div>

                                <!-- Power Points (PP) -->
                                <div class="bg-purple-50/50 border border-purple-900/20 rounded-lg p-1.5 flex flex-col justify-between">
                                    <div class="flex items-center justify-between text-[11px] leading-tight mb-1">
                                        <span class="font-bold text-purple-950 flex items-center gap-0.5">🔮 PP</span>
                                        <button type="button" @click="resetPp(c)" class="text-[9px] text-purple-800 hover:underline cursor-pointer font-bold opacity-80 hover:opacity-100" title="Reset PP to max">↺ Reset</button>
                                    </div>
                                    <div class="flex items-center justify-between gap-1">
                                        <div class="flex items-center gap-0.5 font-mono">
                                            <input type="number" x-model.number="c.pp_curr" min="0"
                                                   class="w-8 sm:w-9 text-center font-mono font-bold text-xs bg-white border border-purple-900/30 rounded py-0.5 px-0.5 text-slate-900 focus:outline-none" />
                                            <span class="text-[9px] text-slate-400 font-bold">/</span>
                                            <input type="number" x-model.number="c.pp_max"
                                                   class="w-8 sm:w-9 text-center font-mono text-[11px] bg-slate-100 border border-slate-300 rounded py-0.5 px-0.5 text-slate-600 focus:outline-none" />
                                        </div>
                                        <div class="flex items-center gap-0.5 shrink-0">
                                            <button type="button" @click="c.pp_curr = Math.max(0, c.pp_curr - 5)" title="-5 PP" class="px-0.5 sm:px-1 py-0.5 bg-purple-100 hover:bg-purple-200 text-purple-900 text-[9px] font-bold rounded border border-purple-300 cursor-pointer">-5</button>
                                            <button type="button" @click="c.pp_curr = Math.max(0, c.pp_curr - 1)" title="-1 PP" class="px-0.5 sm:px-1 py-0.5 bg-purple-100 hover:bg-purple-200 text-purple-900 text-[9px] font-bold rounded border border-purple-300 cursor-pointer">-1</button>
                                            <button type="button" @click="c.pp_curr = Math.min(c.pp_max, c.pp_curr + 1)" title="+1 PP" class="px-0.5 sm:px-1 py-0.5 bg-purple-100 hover:bg-purple-200 text-purple-900 text-[9px] font-bold rounded border border-purple-300 cursor-pointer">+1</button>
                                            <button type="button" @click="c.pp_curr = Math.min(c.pp_max, c.pp_curr + 5)" title="+5 PP" class="px-0.5 sm:px-1 py-0.5 bg-purple-100 hover:bg-purple-200 text-purple-900 text-[9px] font-bold rounded border border-purple-300 cursor-pointer">+5</button>
                                        </div>
                                    </div>
                                    <div class="w-full bg-slate-200 h-1 sm:h-1.5 rounded-full overflow-hidden mt-1">
                                        <div class="bg-purple-500 h-full rounded-full transition-all duration-300"
                                             :style="'width: ' + Math.min(100, Math.max(0, (c.pp_curr / (c.pp_max || 1)) * 100)) + '%'"></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Conditions Row with Quick Badges and + Add Condition -->
                            <div class="flex flex-wrap items-center gap-1.5 pt-1.5 border-t border-slate-200/80">
                                <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider mr-0.5 font-sans">Conditions:</span>
                                
                                <template x-for="(cond, cIdx) in c.conditions" :key="cIdx">
                                    <span class="inline-flex items-center gap-1 text-xs font-bold px-2 py-0.5 rounded border shadow-sm font-mono"
                                          :class="{
                                              'bg-red-700 text-white border-red-800 font-extrabold': cond === 'Dead' || cond === 'DEAD',
                                              'bg-rose-600 text-white border-rose-700 font-extrabold animate-pulse': cond === 'Dying' || cond === 'DYING',
                                              'bg-purple-700 text-white border-purple-800 font-extrabold': cond === 'Unconscious' || cond === 'Helpless',
                                              'bg-orange-600 text-white border-orange-700 font-extrabold': cond === 'Disabled' || cond === 'Stunned' || cond === 'Paralyzed',
                                              'bg-amber-100 text-amber-900 border-amber-300': !['Dead', 'DEAD', 'Dying', 'DYING', 'Unconscious', 'Helpless', 'Disabled', 'Stunned', 'Paralyzed'].includes(cond)
                                          }">
                                        <span x-text="cond"></span>
                                        <button type="button" @click="removeCondition(c, cIdx)" class="opacity-80 hover:opacity-100 ml-0.5 cursor-pointer font-bold">×</button>
                                    </span>
                                </template>

                                <div class="relative">
                                    <button type="button" @click="condOpen = !condOpen; condSearch = ''"
                                            class="text-[11px] px-2 py-0.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded font-semibold border border-slate-300 flex items-center gap-1 cursor-pointer transition font-sans">
                                        <span>+ Add Condition</span>
                                    </button>
                                    <div x-show="condOpen" @click.outside="condOpen = false" x-cloak
                                         class="absolute left-0 top-full mt-1 w-64 bg-white rounded-xl shadow-2xl border border-slate-300 py-1.5 z-50 ring-1 ring-black/10">
                                        <!-- Search filter -->
                                        <div class="px-2 py-1 border-b border-slate-200" @click.stop>
                                            <input type="text" x-model="condSearch" placeholder="Filter conditions..."
                                                   class="w-full px-2 py-1 text-xs border border-slate-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-amber-500 bg-slate-50 text-slate-900" />
                                        </div>
                                        <div class="max-h-56 overflow-y-auto pr-0.5 divide-y divide-slate-100">
                                            <template x-for="condObj in filteredConditions(condSearch)" :key="condObj.name">
                                                <button type="button" @click="addCondition(c, condObj.name); condOpen = false"
                                                        class="w-full text-left px-3 py-1.5 hover:bg-amber-50 text-xs text-slate-800 flex items-center justify-between cursor-pointer transition">
                                                    <div class="min-w-0 flex-1 pr-1">
                                                        <div class="font-bold text-slate-900 leading-tight" x-text="condObj.name"></div>
                                                        <div class="text-[10px] text-slate-500 truncate" x-text="condObj.desc"></div>
                                                    </div>
                                                    <span x-show="c.conditions && c.conditions.includes(condObj.name)" class="text-emerald-600 font-black text-sm shrink-0">✓</span>
                                                </button>
                                            </template>
                                            <div x-show="filteredConditions(condSearch).length === 0" class="px-3 py-2 text-center text-[11px] text-slate-400 italic">
                                                No matching conditions
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Row 7: Spec Def (collapsible) -->
                        <template x-if="c.statblock?.spec_def_str">
                            <div class="px-3.5 py-1 bg-slate-50/70 border-b border-slate-300 text-xs font-mono leading-relaxed flex items-start justify-between gap-2">
                                <div class="flex-1 min-w-0">
                                    <strong class="text-slate-950 font-sans font-semibold">Spec Def:</strong>
                                    <span x-show="showDef" x-text="c.statblock.spec_def_str"></span>
                                    <span x-show="!showDef" x-cloak class="text-slate-400 italic font-sans text-[11px]">(defenses hidden)</span>
                                </div>
                                <button type="button" @click="showDef = !showDef"
                                        class="shrink-0 text-[10px] px-1.5 py-0.5 rounded text-slate-500 hover:text-slate-900 hover:bg-slate-200 transition font-mono cursor-pointer"
                                        :title="showDef ? 'Collapse section' : 'Expand section'">
                                    <span x-text="showDef ? '[−]' : '[+]'"></span>
                                </button>
                            </div>
                        </template>

                        <!-- Row 8: Attacks with Roll Button on Every Attack Row -->
                        <div class="px-3.5 py-2 bg-white border-b border-slate-300 text-xs font-mono leading-relaxed space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <div class="font-bold text-slate-950 font-sans flex items-center gap-1.5">
                                    <span>⚔️</span> Attacks
                                    <span class="text-[10px] text-slate-500 font-mono font-normal" x-text="'(' + ((c.attacks && c.attacks.length) || (c.statblock?.attack_lines && c.statblock.attack_lines.length) || 0) + ')'"></span>
                                </div>
                                <button type="button" @click="showAttacks = !showAttacks"
                                        class="shrink-0 text-[10px] px-1.5 py-0.5 rounded text-slate-500 hover:text-slate-900 hover:bg-slate-200 transition font-mono cursor-pointer"
                                        :title="showAttacks ? 'Collapse attacks' : 'Expand attacks'">
                                    <span x-text="showAttacks ? '[−]' : '[+]'"></span>
                                </button>
                            </div>

                            <!-- Attack Rows List -->
                            <div x-show="showAttacks" class="space-y-1 mt-1">
                                <!-- Render from c.attacks array -->
                                <template x-for="att in c.attacks" :key="att.id">
                                    <div class="flex items-center justify-between gap-2 p-1.5 rounded-lg border transition"
                                         :class="(c.main_attack && c.main_attack.id === att.id) ? 'bg-amber-50/70 border-amber-300 shadow-sm' : 'bg-slate-50/40 border-slate-200 hover:bg-slate-50'">
                                        <div class="flex items-center gap-2 flex-wrap min-w-0">
                                            <!-- Radio to set active attack -->
                                            <label class="flex items-center gap-1 cursor-pointer" :title="'Set as Active Attack: ' + att.name">
                                                <input type="radio" 
                                                       :name="'active_attack_' + c.id" 
                                                       :checked="c.main_attack && c.main_attack.id === att.id"
                                                       @change="setActiveAttack(c, att.id)"
                                                       class="text-amber-600 focus:ring-0 cursor-pointer h-3.5 w-3.5"
                                                       title="Active Attack" />
                                                <span class="sr-only">Active Attack</span>
                                                <span x-show="c.main_attack && c.main_attack.id === att.id" 
                                                      class="text-[9px] bg-amber-200/90 text-amber-950 font-bold px-1 rounded uppercase tracking-wider">Active</span>
                                            </label>

                                            <!-- Attack Name -->
                                            <strong class="font-serif font-bold text-slate-950 text-xs sm:text-[13px]" x-text="att.name"></strong>

                                            <!-- Attack Type Badge -->
                                            <span class="text-[9px] px-1.5 py-0.5 rounded font-bold font-mono uppercase"
                                                  :class="{
                                                      'bg-indigo-100 text-indigo-800 border border-indigo-200': att.type === 'melee',
                                                      'bg-emerald-100 text-emerald-800 border border-emerald-200': att.type === 'ranged',
                                                      'bg-rose-100 text-rose-800 border border-rose-200': att.type === 'natural',
                                                      'bg-amber-100 text-amber-800 border border-amber-200': att.type === 'unarmed',
                                                      'bg-slate-100 text-slate-800 border border-slate-200': att.type === 'shield'
                                                  }"
                                                  x-text="(att.type || 'MELEE').toUpperCase()"></span>

                                            <!-- Attack Details: Bonus, Damage, AP, Crit, Range -->
                                            <div class="flex items-center gap-1.5 text-xs font-mono flex-wrap">
                                                <span class="font-bold text-slate-800" x-text="(((att.bonus || 0) >= 0 ? '+' : '') + (att.bonus || 0)) + ' to hit'"></span>
                                                <span class="text-slate-400">&bull;</span>
                                                <span class="font-bold text-rose-900" x-text="att.damage"></span>
                                                <span class="text-slate-400">&bull;</span>
                                                <span class="text-amber-800 font-semibold" x-text="(att.ap || 5) + ' AP'"></span>
                                                <template x-if="att.crit && att.crit !== '20/x2'">
                                                    <span class="text-[10px] text-slate-500" x-text="'Crit ' + att.crit"></span>
                                                </template>
                                                <template x-if="att.range">
                                                    <span class="text-[10px] text-slate-500" x-text="'Range ' + att.range"></span>
                                                </template>
                                            </div>
                                        </div>

                                        <!-- Dedicated Roll Attack Button for THIS Attack -->
                                        <button type="button" 
                                                @click="rollAttack(c, att)"
                                                class="btn-rol-primary text-xs py-1 px-2.5 font-bold flex items-center gap-1 shrink-0 shadow-sm cursor-pointer"
                                                title="Roll Attack and calculate damage">
                                            <span>🎲</span> Roll Attack
                                        </button>
                                    </div>
                                </template>

                                <!-- Fallback if c.attacks is empty but statblock attack_lines exists -->
                                <template x-if="(!c.attacks || c.attacks.length === 0) && c.statblock?.attack_lines && c.statblock.attack_lines.length > 0">
                                    <div class="space-y-1">
                                        <template x-for="(line, lIdx) in c.statblock.attack_lines" :key="lIdx">
                                            <div class="flex items-center justify-between gap-2 p-1.5 rounded-lg border bg-slate-50/40 border-slate-200">
                                                <span class="text-xs font-mono text-slate-800" x-text="line"></span>
                                                <button type="button" 
                                                        @click="rollAttack(c, { id: 'line_' + lIdx, name: 'Attack', bonus: 0, damage: '1d6', ap: 5, crit: '20/x2' })"
                                                        class="btn-rol-primary text-xs py-1 px-2.5 font-bold flex items-center gap-1 shrink-0 shadow-sm cursor-pointer"
                                                        title="Roll Attack">
                                                    <span>🎲</span> Roll Attack
                                                </button>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- Row 9: Spec Att (collapsible) -->
                        <template x-if="c.statblock?.spec_att_str && c.statblock.spec_att_str !== 'None'">
                            <div class="px-3.5 py-1 bg-slate-50/70 border-b border-slate-300 text-xs font-mono leading-relaxed flex items-start justify-between gap-2">
                                <div class="flex-1 min-w-0">
                                    <strong class="text-slate-950 font-sans font-semibold">Spec Att:</strong>
                                    <span x-show="showSpecAtt" x-text="c.statblock.spec_att_str"></span>
                                    <span x-show="!showSpecAtt" x-cloak class="text-slate-400 italic font-sans text-[11px]">(special attacks hidden)</span>
                                </div>
                                <button type="button" @click="showSpecAtt = !showSpecAtt"
                                        class="shrink-0 text-[10px] px-1.5 py-0.5 rounded text-slate-500 hover:text-slate-900 hover:bg-slate-200 transition font-mono cursor-pointer"
                                        :title="showSpecAtt ? 'Collapse section' : 'Expand section'">
                                    <span x-text="showSpecAtt ? '[−]' : '[+]'"></span>
                                </button>
                            </div>
                        </template>

                        <!-- Row 10: Spec Abil (collapsible) -->
                        <template x-if="c.statblock?.spec_abil_str && c.statblock.spec_abil_str !== 'None'">
                            <div class="px-3.5 py-1 bg-white border-b border-slate-300 text-xs font-mono leading-relaxed flex items-start justify-between gap-2">
                                <div class="flex-1 min-w-0">
                                    <strong class="text-slate-950 font-sans font-semibold">Spec Abil:</strong>
                                    <span x-show="showSpecAbil" x-text="c.statblock.spec_abil_str"></span>
                                    <span x-show="!showSpecAbil" x-cloak class="text-slate-400 italic font-sans text-[11px]">(special abilities hidden)</span>
                                </div>
                                <button type="button" @click="showSpecAbil = !showSpecAbil"
                                        class="shrink-0 text-[10px] px-1.5 py-0.5 rounded text-slate-500 hover:text-slate-900 hover:bg-slate-200 transition font-mono cursor-pointer"
                                        :title="showSpecAbil ? 'Collapse section' : 'Expand section'">
                                    <span x-text="showSpecAbil ? '[−]' : '[+]'"></span>
                                </button>
                            </div>
                        </template>

                        <!-- Row 11: Skills (collapsible with Clickable Skill Check Rolls) -->
                        <template x-if="c.statblock?.skills && c.statblock.skills.length > 0">
                            <div class="px-3.5 py-1 bg-slate-50/70 border-b border-slate-300 text-xs font-mono leading-relaxed flex items-start justify-between gap-2">
                                <div class="flex-1 min-w-0">
                                    <strong class="text-slate-950 font-sans font-semibold">Skills:</strong>
                                    <div x-show="showSkills" class="inline-flex flex-wrap items-center gap-1.5 ml-1">
                                        <template x-for="sk in c.statblock.skills" :key="sk.id">
                                            <button type="button" 
                                                    @click="rollSkillCheck(c, sk.name, sk.level)"
                                                    class="hover:bg-slate-200 hover:text-slate-950 px-1.5 py-0.5 rounded transition cursor-pointer inline-flex items-center gap-0.5 text-slate-800 border border-slate-200 bg-white shadow-sm"
                                                    :title="'Roll ' + sk.name + ' Check (1d20! + ' + sk.level + ')'">
                                                <span x-text="sk.str"></span>
                                                <span class="text-[9px] text-indigo-600">🎲</span>
                                            </button>
                                        </template>
                                    </div>
                                    <span x-show="!showSkills" x-cloak class="text-slate-400 italic font-sans text-[11px]" x-text="'(' + c.statblock.skills.length + ' skills hidden)'"></span>
                                </div>
                                <button type="button" @click="showSkills = !showSkills"
                                        class="shrink-0 text-[10px] px-1.5 py-0.5 rounded text-slate-500 hover:text-slate-900 hover:bg-slate-200 transition font-mono cursor-pointer"
                                        :title="showSkills ? 'Collapse section' : 'Expand section'">
                                    <span x-text="showSkills ? '[−]' : '[+]'"></span>
                                </button>
                            </div>
                        </template>

                        <!-- Row 12: Spells (collapsible) -->
                        <template x-if="c.statblock?.spells && c.statblock.spells.length > 0">
                            <div class="px-3.5 py-1 bg-white border-b border-slate-300 text-xs font-mono leading-relaxed flex items-start justify-between gap-2">
                                <div class="flex-1 min-w-0">
                                    <strong class="text-slate-950 font-sans font-semibold">Spells:</strong>
                                    <div x-show="showSpells" class="inline-flex flex-wrap items-center gap-1 ml-1">
                                        <template x-for="(sp, spIdx) in c.statblock.spells" :key="spIdx">
                                            <span>
                                                <a :href="'/reference/spells/' + encodeURIComponent(sp)" target="_blank" 
                                                   class="text-indigo-900 hover:text-indigo-600 hover:underline font-medium" 
                                                   x-text="sp"></a><span x-show="spIdx < c.statblock.spells.length - 1">,</span>
                                            </span>
                                        </template>
                                    </div>
                                    <span x-show="!showSpells" x-cloak class="text-slate-400 italic font-sans text-[11px]" x-text="'(' + c.statblock.spells.length + ' spells hidden)'"></span>
                                </div>
                                <button type="button" @click="showSpells = !showSpells"
                                        class="shrink-0 text-[10px] px-1.5 py-0.5 rounded text-slate-500 hover:text-slate-900 hover:bg-slate-200 transition font-mono cursor-pointer"
                                        :title="showSpells ? 'Collapse section' : 'Expand section'">
                                    <span x-text="showSpells ? '[−]' : '[+]'"></span>
                                </button>
                            </div>
                        </template>

                        <!-- Row 13: Possessions, EC, EP (collapsible) -->
                        <template x-if="c.statblock?.possessions_str || (c.statblock?.ec || 0) > 0">
                            <div class="px-3.5 py-1 bg-slate-50/70 border-b border-slate-300 text-xs font-mono leading-relaxed flex items-start justify-between gap-2">
                                <div class="flex-1 min-w-0">
                                    <strong class="text-slate-950 font-sans font-semibold">Possessions:</strong>
                                    <span x-show="showPossessions">
                                        <span x-text="c.statblock?.possessions_str || 'None'"></span>;
                                        <strong class="text-slate-950 font-sans font-semibold">EC</strong> <span x-text="c.statblock?.ec || 0"></span>,
                                        <strong class="text-slate-950 font-sans font-semibold">EP</strong> <span x-text="c.statblock?.ep || 0"></span>
                                    </span>
                                    <span x-show="!showPossessions" x-cloak class="text-slate-400 italic font-sans text-[11px]">(items hidden)</span>
                                </div>
                                <button type="button" @click="showPossessions = !showPossessions"
                                        class="shrink-0 text-[10px] px-1.5 py-0.5 rounded text-slate-500 hover:text-slate-900 hover:bg-slate-200 transition font-mono cursor-pointer"
                                        :title="showPossessions ? 'Collapse section' : 'Expand section'">
                                    <span x-text="showPossessions ? '[−]' : '[+]'"></span>
                                </button>
                            </div>
                        </template>

                        <!-- Row 14: Lore, Personality & Connections (collapsible GM reference) -->
                        <div class="px-3.5 py-1.5 bg-amber-50/40 border-b border-slate-300 text-xs font-sans">
                            <div class="flex items-center justify-between cursor-pointer select-none" @click="showLore = !showLore">
                                <strong class="text-amber-950 font-sans font-semibold flex items-center gap-1.5">
                                    <span>🎭</span> Lore, Personality &amp; Connections
                                    <span x-show="(c.appearance && c.appearance.trim()) || (c.personality && c.personality.trim()) || (c.history && c.history.trim()) || (c.connections && c.connections.trim())"
                                          class="text-[10px] bg-amber-200/80 text-amber-950 px-1.5 py-0.5 rounded font-bold">Saved Details</span>
                                </strong>
                                <button type="button" class="text-[10px] text-slate-500 font-mono" x-text="showLore ? '[−]' : '[+]'"></button>
                            </div>
                            <div x-show="showLore" x-cloak class="mt-2 grid grid-cols-1 sm:grid-cols-2 gap-2 pb-1">
                                <div class="bg-white/90 border border-amber-900/20 rounded p-2">
                                    <label class="block text-[10px] font-bold uppercase tracking-wider text-amber-900 mb-1">👁️ Appearance</label>
                                    <textarea x-model="c.appearance" rows="2" placeholder="Physical appearance, bearing, distinguishing marks..."
                                              class="w-full text-xs font-sans p-1.5 border border-slate-200 rounded focus:outline-none focus:border-amber-500 bg-slate-50/60 text-slate-800 leading-relaxed"></textarea>
                                </div>
                                <div class="bg-white/90 border border-amber-900/20 rounded p-2">
                                    <label class="block text-[10px] font-bold uppercase tracking-wider text-amber-900 mb-1">💬 Personality &amp; Behavior</label>
                                    <textarea x-model="c.personality" rows="2" placeholder="Disposition, quirks, instincts, combat behavior..."
                                              class="w-full text-xs font-sans p-1.5 border border-slate-200 rounded focus:outline-none focus:border-amber-500 bg-slate-50/60 text-slate-800 leading-relaxed"></textarea>
                                </div>
                                <div class="bg-white/90 border border-amber-900/20 rounded p-2">
                                    <label class="block text-[10px] font-bold uppercase tracking-wider text-amber-900 mb-1">📜 Background History &amp; Origin</label>
                                    <textarea x-model="c.history" rows="2" placeholder="Origin, past events, lair history..."
                                              class="w-full text-xs font-sans p-1.5 border border-slate-200 rounded focus:outline-none focus:border-amber-500 bg-slate-50/60 text-slate-800 leading-relaxed"></textarea>
                                </div>
                                <div class="bg-white/90 border border-amber-900/20 rounded p-2">
                                    <label class="block text-[10px] font-bold uppercase tracking-wider text-amber-900 mb-1">🕸️ Connections &amp; Hooks</label>
                                    <textarea x-model="c.connections" rows="2" placeholder="Allies, rivals, ecology hooks, plot ties..."
                                              class="w-full text-xs font-sans p-1.5 border border-slate-200 rounded focus:outline-none focus:border-amber-500 bg-slate-50/60 text-slate-800 leading-relaxed"></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Row 15: Tactical Notes & Descriptors (collapsible/editable) -->
                        <div class="px-3.5 py-1.5 bg-white text-xs font-mono">
                            <div class="flex items-center justify-between cursor-pointer select-none" @click="showNotes = !showNotes">
                                <strong class="text-slate-950 font-sans font-semibold flex items-center gap-1.5">
                                    <span>📝</span> Tactical Notes / Descriptors 
                                    <span x-show="c.notes && c.notes.trim()" class="text-amber-600 font-bold">•</span>
                                </strong>
                                <button type="button" class="text-[10px] text-slate-500 font-mono" x-text="showNotes ? '[−]' : '[+]'"></button>
                            </div>
                            <div x-show="showNotes" class="mt-1.5 space-y-1">
                                <textarea x-model="c.notes" rows="2" 
                                          placeholder="Buffs, spell durations, concentration, positioning, GM notes..."
                                          class="w-full text-xs font-mono p-1.5 border border-slate-300 rounded focus:outline-none focus:border-amber-500 bg-slate-50 text-slate-800"></textarea>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- Fixed Sticky GM Toolkit Sidebar (300px on desktop) -->
        <div class="combat-tracker-sidebar space-y-3">
            <!-- Quick Encounter Traps & Hazards in Sidebar (Shown when encounter has traps) -->
            <div x-show="currentEncounter && currentEncounter.traps_and_hazards && currentEncounter.traps_and_hazards.length > 0" x-cloak
                 class="parchment-card p-2.5 space-y-2 shadow-sm border border-amber-900/25"
                 x-data="{ trapsSidebarOpen: true }">
                <div class="flex items-center justify-between border-b border-amber-900/15 pb-1 cursor-pointer"
                     @click="trapsSidebarOpen = !trapsSidebarOpen">
                    <div class="font-bold text-xs text-slate-900 flex items-center gap-1.5 font-display uppercase tracking-wider">
                        <span>⚠️</span> Active Traps
                        <span class="text-[10px] text-amber-950 bg-amber-200/90 border border-amber-400 px-1.5 py-0.5 rounded-full font-mono font-bold"
                              x-text="currentEncounter?.traps_and_hazards?.length || 0"></span>
                    </div>
                    <button type="button" class="text-[10px] text-amber-900/60 font-bold"
                            x-text="trapsSidebarOpen ? '▲ Hide' : '▼ Show'"></button>
                </div>

                <div x-show="trapsSidebarOpen" class="space-y-2 max-h-56 overflow-y-auto pr-1">
                    <template x-for="(trap, tIdx) in currentEncounter?.traps_and_hazards || []" :key="tIdx">
                        <div class="p-2 rounded-lg border text-xs space-y-1 transition"
                             :class="trap.is_disabled ? 'bg-stone-100 border-stone-300 opacity-70' : (trap.is_triggered ? 'bg-rose-50 border-rose-300' : 'bg-white border-amber-900/20')">
                            <div class="flex items-center justify-between gap-1">
                                <strong class="text-slate-900 truncate text-[11px]" x-text="trap.name || ('Trap #' + (tIdx + 1))"></strong>
                                <span class="text-[8px] font-black px-1.5 py-0.5 rounded uppercase shrink-0"
                                      :class="trap.is_disabled ? 'bg-emerald-100 text-emerald-800' : (trap.is_triggered ? 'bg-rose-600 text-white' : 'bg-amber-100 text-amber-900')"
                                      x-text="trap.is_disabled ? 'Disabled' : (trap.is_triggered ? 'Triggered' : 'Armed')"></span>
                            </div>
                            <div class="text-[10px] text-slate-600 flex flex-wrap gap-x-2 gap-y-0.5">
                                <span x-show="trap.search_dc" x-text="'Percep DC ' + trap.search_dc"></span>
                                <span x-show="trap.disable_dc" x-text="'Disarm DC ' + trap.disable_dc"></span>
                                <span x-show="trap.attack_or_save" class="font-bold text-indigo-900" x-text="trap.attack_or_save"></span>
                            </div>
                            <div x-show="trap.damage_effect" class="text-[10px] text-rose-800 font-mono font-bold truncate" x-text="trap.damage_effect"></div>
                            <div class="flex items-center gap-1 pt-1">
                                <button type="button" @click="triggerTrap(trap, tIdx)" :disabled="trap.is_disabled"
                                        class="btn-rol-danger text-[10px] py-0.5 px-2 font-bold cursor-pointer disabled:opacity-40 flex items-center gap-1">
                                    <span>⚡</span> Trigger
                                </button>
                                <button type="button" @click="rollTrapDamage(trap)" :disabled="!trap.damage_effect"
                                        class="btn-rol-secondary text-[10px] py-0.5 px-1.5 cursor-pointer disabled:opacity-40">
                                    🎲 Dmg
                                </button>
                                <button type="button" @click="toggleTrapDisarm(trap)"
                                        class="btn-rol-secondary text-[10px] py-0.5 px-1.5 cursor-pointer ml-auto"
                                        x-text="trap.is_disabled ? 'Re-arm' : 'Disarm'">
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Compact GM Dice Roller -->
            <div class="parchment-card p-2.5 space-y-2 shadow-sm border border-amber-900/25">
                <div class="flex items-center justify-between border-b border-amber-900/15 pb-1">
                    <div class="font-bold text-xs text-slate-900 flex items-center gap-1.5 font-display uppercase tracking-wider">
                        <span>🎲</span> GM Dice Roller
                    </div>
                    <span class="text-[9px] text-amber-900/60 font-mono">Quick Roll</span>
                </div>

                <!-- Dice Preset Buttons in 1 compact 3x3 grid -->
                <div class="combat-dice-grid">
                    <button type="button" @click="rollDiceFormula('1d4')" class="combat-dice-btn" title="Roll 1d4">d4</button>
                    <button type="button" @click="rollDiceFormula('1d6')" class="combat-dice-btn" title="Roll 1d6">d6</button>
                    <button type="button" @click="rollDiceFormula('1d8')" class="combat-dice-btn" title="Roll 1d8">d8</button>
                    <button type="button" @click="rollDiceFormula('1d10')" class="combat-dice-btn" title="Roll 1d10">d10</button>
                    <button type="button" @click="rollDiceFormula('1d12')" class="combat-dice-btn" title="Roll 1d12">d12</button>
                    <button type="button" @click="rollDiceFormula('1d20')" class="combat-dice-btn combat-dice-btn-highlight" title="Roll Standard 1d20">d20</button>
                    <button type="button" @click="rollDiceFormula('1d20!')" class="combat-dice-btn combat-dice-btn-highlight" style="background-color: #fef08a !important; color: #78350f !important; font-weight: 900 !important;" title="Open-Ended Exploding d20!">d20!</button>
                    <button type="button" @click="rollDiceFormula('3d6')" class="combat-dice-btn" title="Roll 3d6">3d6</button>
                    <button type="button" @click="rollDiceFormula('1d100')" class="combat-dice-btn" title="Roll 1d100 (Percentile)">d100</button>
                </div>

                <!-- Custom Expression Input -->
                <div class="flex items-center gap-1">
                    <input type="text" x-model="customDiceExpr" @keydown.enter.prevent="rollDiceFormula(customDiceExpr)"
                           placeholder="2d6+4, 1d20+8..."
                           class="w-full px-2 py-1 bg-white border border-amber-900/25 rounded text-xs font-mono text-slate-800 focus:outline-none focus:ring-1 focus:ring-amber-500" />
                    <button type="button" @click="rollDiceFormula(customDiceExpr)"
                            class="btn-rol-primary px-2.5 py-1 text-xs font-bold transition cursor-pointer shrink-0">
                        Roll
                    </button>
                </div>

                <!-- Latest Dice Result Banner -->
                <div x-show="latestRollResult" class="px-2 py-1 bg-amber-100/70 border border-amber-900/20 rounded flex items-center justify-between text-xs font-mono">
                    <span class="text-amber-900 truncate font-semibold" x-text="latestRollResult.expr"></span>
                    <span class="text-xs font-black text-slate-900 ml-1 shrink-0" x-text="latestRollResult.result"></span>
                </div>
            </div>

            <!-- Compact Combat Event History Log -->
            <div class="parchment-card p-2.5 space-y-2 shadow-sm border border-amber-900/25">
                <div class="flex items-center justify-between border-b border-amber-900/15 pb-1">
                    <div class="font-bold text-xs text-slate-900 flex items-center gap-1.5 font-display uppercase tracking-wider">
                        <span>📜</span> Combat Log
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-[9px] text-slate-500 font-mono" x-text="eventLog.length + ' logs'"></span>
                        <button type="button" @click="eventLog = []" class="text-[9px] text-amber-900/60 hover:text-amber-900 font-semibold cursor-pointer">Clear</button>
                    </div>
                </div>

                <div class="combat-log-container space-y-1">
                    <template x-for="(ev, idx) in eventLog" :key="idx">
                        <div class="combat-log-item">
                            <span class="text-slate-400 text-[9px] font-mono mr-1" x-text="ev.time"></span>
                            <span class="leading-tight" x-html="ev.msg"></span>
                        </div>
                    </template>
                    <div x-show="eventLog.length === 0" class="text-xs text-slate-400 italic py-6 text-center">No actions logged yet.</div>
                </div>
            </div>

            <!-- Conditions Reference Quick Cheatsheet (Collapsible) -->
            <div class="parchment-card p-2.5 space-y-2 shadow-sm border border-amber-900/25" x-data="{ condSearch: '', isExpanded: false }">
                <div class="flex items-center justify-between border-b border-amber-900/10 pb-1 cursor-pointer" @click="isExpanded = !isExpanded">
                    <div class="font-bold text-xs text-slate-900 flex items-center gap-1 font-display uppercase tracking-wider">
                        <span>📋</span> Rules Conditions
                    </div>
                    <button type="button" class="text-[10px] text-amber-900/60 font-bold cursor-pointer" x-text="isExpanded ? '▲ Hide' : '▼ Show'"></button>
                </div>

                <div x-show="isExpanded" x-cloak class="space-y-1.5 pt-1">
                    <input type="text" x-model="condSearch" placeholder="Filter conditions..."
                           class="w-full px-2 py-0.5 bg-white border border-amber-900/25 rounded text-xs text-slate-800 focus:outline-none focus:ring-1 focus:ring-amber-500" />

                    <div class="space-y-1 max-h-52 overflow-y-auto pr-1 text-xs">
                        <template x-for="c in filteredConditions(condSearch)" :key="c.name">
                            <div class="p-1.5 bg-amber-50/50 border border-amber-900/15 rounded space-y-0.5">
                                <div class="font-bold text-slate-900 text-xs" x-text="c.name"></div>
                                <div class="text-[10px] text-slate-600 leading-tight" x-text="c.desc"></div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Monster Reference Search Modal -->
    <div x-show="showMonsterModal"
         role="dialog"
         aria-modal="true"
         aria-label="Search Bestiary Monsters"
         style="display: none; z-index: 9999;" 
         class="fixed inset-0 z-[9999] overflow-y-auto bg-slate-950/80 backdrop-blur-sm min-h-full flex items-start sm:items-center justify-center p-2 sm:p-4 pt-4 sm:pt-8" 
         @keydown.escape.window="showMonsterModal = false">
        <div @click.outside="showMonsterModal = false" 
             class="bg-white rounded-xl shadow-2xl max-w-5xl w-full border border-slate-300 flex flex-col overflow-hidden relative z-[10000] my-auto"
             style="height: 85vh; max-height: 85vh; min-height: 480px; display: flex; flex-direction: column;">
            
            <!-- Modal Header -->
            <div class="px-5 py-3 flex items-center justify-between border-b border-slate-700 rounded-t-xl" 
                 style="background-color: #2b3d52; color: #ffffff; flex-shrink: 0;">
                <div class="flex items-center gap-2.5">
                    <span class="text-xl">👹</span>
                    <div>
                        <h3 class="font-bold text-base sm:text-lg text-white font-serif leading-tight" style="color: #ffffff !important;">
                            Add Monster Reference from Bestiary
                        </h3>
                        <p class="text-[11px] text-slate-300" style="color: #cbd5e1 !important; margin: 0 !important;">
                            Browse {{ count($creatures) }} official creatures, filter by type, size, and level, and batch-add foes with accurate calculated statistics.
                        </p>
                    </div>
                </div>
                <button type="button" @click="showMonsterModal = false" style="color: #cbd5e1;" class="hover:text-white font-bold text-2xl leading-none cursor-pointer">&times;</button>
            </div>

            <!-- Filters & Search Toolbar -->
            <div class="p-3 bg-slate-50 border-b border-slate-200 space-y-2.5" style="flex-shrink: 0;">
                <!-- Inputs Row: Responsive Flex Wrap -->
                <div class="flex flex-wrap items-center gap-2">
                    <!-- Text Search Input -->
                    <div class="relative flex-1" style="min-width: 220px;">
                        <input type="text" x-model="monsterSearch" @input="monsterDisplayLimit = 50" placeholder="Search name, subtype, traits..."
                               class="input-rol w-full pl-8 pr-7 py-1.5 text-xs sm:text-sm font-medium" />
                        <span class="absolute left-2.5 top-2 text-xs text-slate-400">🔍</span>
                        <button type="button" x-show="monsterSearch" @click="monsterSearch = ''; monsterDisplayLimit = 50" class="absolute right-2 top-1.5 text-slate-400 hover:text-slate-700 text-sm font-bold cursor-pointer">&times;</button>
                    </div>

                    <!-- Creature Type Dropdown -->
                    <div style="min-width: 160px; flex: 0 1 190px;">
                        <select x-model="monsterTypeFilter" @change="monsterDisplayLimit = 50" class="select-rol w-full px-2.5 py-1.5 text-xs font-medium">
                            <option value="">All Creature Types ({{ count($creatureTypes ?? []) }})</option>
                            @if(isset($creatureTypes))
                                @foreach($creatureTypes as $ct)
                                    <option value="{{ $ct->ID }}">{{ $ct->Name }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>

                    <!-- Size Dropdown -->
                    <div style="min-width: 120px; flex: 0 1 140px;">
                        <select x-model="monsterSizeFilter" @change="monsterDisplayLimit = 50" class="select-rol w-full px-2.5 py-1.5 text-xs font-medium">
                            <option value="">All Sizes</option>
                            @if(isset($sizes))
                                @foreach($sizes as $sz)
                                    <option value="{{ $sz->ID }}">{{ $sz->Description }} ({{ $sz->Abbreviation }})</option>
                                @endforeach
                            @endif
                        </select>
                    </div>

                    <!-- Sort Order Dropdown -->
                    <div style="min-width: 140px; flex: 0 1 170px;">
                        <select x-model="monsterSort" class="select-rol w-full px-2.5 py-1.5 text-xs font-medium">
                            <option value="name_asc">Name (A &rarr; Z)</option>
                            <option value="name_desc">Name (Z &rarr; A)</option>
                            <option value="level_asc">Level (Low &rarr; High)</option>
                            <option value="level_desc">Level (High &rarr; Low)</option>
                            <option value="hp_desc">HP (High &rarr; Low)</option>
                            <option value="type_asc">Type &rarr; Name</option>
                        </select>
                    </div>
                </div>

                <!-- Level Range Pills & Summary Bar -->
                <div class="flex flex-wrap items-center justify-between gap-2 pt-1 border-t border-slate-200 text-xs">
                    <!-- Quick Level Pills -->
                    <div class="flex flex-wrap items-center gap-1">
                        <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mr-1">Level:</span>
                        <button type="button" @click="monsterLevelFilter = ''; monsterDisplayLimit = 50"
                                :class="monsterLevelFilter === '' ? 'btn-action-pill-active' : ''"
                                class="btn-action-pill text-[11px] py-0.5 px-2">
                            All
                        </button>
                        <button type="button" @click="monsterLevelFilter = '1-3'; monsterDisplayLimit = 50"
                                :class="monsterLevelFilter === '1-3' ? 'btn-action-pill-active' : ''"
                                class="btn-action-pill text-[11px] py-0.5 px-2">
                            1–3
                        </button>
                        <button type="button" @click="monsterLevelFilter = '4-7'; monsterDisplayLimit = 50"
                                :class="monsterLevelFilter === '4-7' ? 'btn-action-pill-active' : ''"
                                class="btn-action-pill text-[11px] py-0.5 px-2">
                            4–7
                        </button>
                        <button type="button" @click="monsterLevelFilter = '8-12'; monsterDisplayLimit = 50"
                                :class="monsterLevelFilter === '8-12' ? 'btn-action-pill-active' : ''"
                                class="btn-action-pill text-[11px] py-0.5 px-2">
                            8–12
                        </button>
                        <button type="button" @click="monsterLevelFilter = '13-16'; monsterDisplayLimit = 50"
                                :class="monsterLevelFilter === '13-16' ? 'btn-action-pill-active' : ''"
                                class="btn-action-pill text-[11px] py-0.5 px-2">
                            13–16
                        </button>
                        <button type="button" @click="monsterLevelFilter = '17+'; monsterDisplayLimit = 50"
                                :class="monsterLevelFilter === '17+' ? 'btn-action-pill-active' : ''"
                                class="btn-action-pill text-[11px] py-0.5 px-2">
                            17+
                        </button>

                        <template x-if="monsterSearch || monsterTypeFilter || monsterSizeFilter || monsterLevelFilter || monsterSort !== 'name_asc'">
                            <button type="button" @click="resetMonsterFilters()" class="text-rose-700 hover:text-rose-900 font-bold underline ml-2 text-[11px] cursor-pointer">
                                ✕ Reset
                            </button>
                        </template>
                    </div>

                    <!-- Counter & Notification -->
                    <div class="flex items-center gap-2">
                        <template x-if="monsterNotification">
                            <span class="text-emerald-700 font-bold bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200 text-[11px]" x-text="monsterNotification"></span>
                        </template>
                        <span class="text-[11px] text-slate-500 font-mono" x-text="'Showing ' + Math.min(monsterDisplayLimit, getFilteredMonsters().length) + ' of ' + getFilteredMonsters().length + ' matches'"></span>
                    </div>
                </div>
            </div>

            <!-- Monster List (Scrollable flex-1) -->
            <div class="p-3 sm:p-4 space-y-2 bg-slate-100/70" style="flex: 1 1 0%; min-height: 0; overflow-y: auto;">
                <template x-for="m in visibleMonsters" :key="m.id">
                    <div class="p-2.5 sm:p-3 bg-white hover:bg-amber-50/40 border border-slate-200 hover:border-amber-400/60 rounded-xl flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 shadow-sm transition">
                        <!-- Left: Creature Details -->
                        <div class="space-y-1 flex-1 min-w-0">
                            <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap">
                                <span class="font-bold text-sm text-slate-900 font-serif" x-text="m.name"></span>
                                <span class="bg-rose-100 text-rose-900 text-[10px] font-bold px-1.5 py-0.5 rounded border border-rose-200 font-mono" x-text="'Lvl ' + m.level"></span>
                                <span class="bg-slate-100 text-slate-700 text-[10px] font-medium px-1.5 py-0.5 rounded border border-slate-200" x-text="(m.size_abbr ? m.size_abbr + ' ' : '') + (m.type_name || 'Creature')"></span>
                                <template x-if="m.subtype_name && m.subtype_name !== m.type_name">
                                    <span class="bg-amber-50 text-amber-800 text-[10px] font-medium px-1.5 py-0.5 rounded border border-amber-200" x-text="m.subtype_name"></span>
                                </template>
                                <template x-if="m.descriptors">
                                    <span class="text-[10px] text-slate-500 font-mono italic" x-text="'(' + m.descriptors + ')'"></span>
                                </template>
                            </div>
                            
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] font-mono text-slate-600">
                                <span>HP <strong class="text-slate-900" x-text="m.hp_max"></strong></span>
                                <span>&bull;</span>
                                <span>SP <strong class="text-slate-900" x-text="m.sp_max"></strong></span>
                                <span>&bull;</span>
                                <span>DeCa <strong class="text-indigo-900" x-text="m.deca"></strong> (<span class="text-slate-500" x-text="'DeCp ' + m.decp"></span>)</span>
                                <template x-if="m.dr > 0">
                                    <span>&bull; DR <strong class="text-amber-900" x-text="m.dr"></strong></span>
                                </template>
                                <span>&bull; Fort <span class="font-semibold text-slate-800" x-text="m.fort"></span></span>
                                <span>&bull; Ref <span class="font-semibold text-slate-800" x-text="m.ref"></span></span>
                                <span>&bull; Will <span class="font-semibold text-slate-800" x-text="m.will"></span></span>
                                <span>&bull; Speed <span class="text-slate-700" x-text="m.speed"></span></span>
                            </div>

                            <!-- Monster Main Attack Preview -->
                            <template x-if="m.main_attack">
                                <div class="text-[11px] text-amber-900/90 font-mono flex items-center gap-1.5 pt-0.5">
                                    <span class="font-bold">⚔️ Attack:</span>
                                    <span class="text-slate-800 font-semibold" x-text="m.main_attack.summary || (m.main_attack.name + ' +' + m.main_attack.bonus + ' (' + m.main_attack.damage + ', ' + m.main_attack.ap + ' AP)')"></span>
                                </div>
                            </template>
                        </div>

                        <!-- Add Count & Button -->
                        <div class="flex items-center gap-2 self-end sm:self-center shrink-0" style="flex-shrink: 0;">
                            <div class="flex items-center border border-slate-300 rounded-lg bg-slate-50 overflow-hidden">
                                <button type="button" @click="m._count = Math.max(1, (m._count || 1) - 1)" class="px-2 py-1 bg-slate-200 hover:bg-slate-300 text-xs font-bold text-slate-800 cursor-pointer leading-none">-</button>
                                <input type="number" min="1" max="20" x-model.number="m._count" :placeholder="1" class="w-10 py-1 text-center font-mono font-bold text-xs bg-white text-slate-900 border-x border-slate-300 focus:outline-none" />
                                <button type="button" @click="m._count = Math.min(20, (m._count || 1) + 1)" class="px-2 py-1 bg-slate-200 hover:bg-slate-300 text-xs font-bold text-slate-800 cursor-pointer leading-none">+</button>
                            </div>
                            <button type="button" @click="addMonsters(m, m._count || 1)"
                                    class="btn-rol-primary text-xs py-1 px-3 font-bold cursor-pointer shrink-0">
                                + Add <span x-text="(m._count > 1 ? '(' + m._count + ')' : '')"></span>
                            </button>
                        </div>
                    </div>
                </template>

                <!-- Load More / Show All Controls -->
                <template x-if="getFilteredMonsters().length > monsterDisplayLimit">
                    <div class="p-3 bg-white border border-slate-200 rounded-xl text-center space-y-2 shadow-sm">
                        <p class="text-xs text-slate-600">
                            Showing <strong x-text="monsterDisplayLimit"></strong> of <strong x-text="getFilteredMonsters().length"></strong> matching creatures.
                        </p>
                        <div class="flex items-center justify-center gap-2">
                            <button type="button" @click="monsterDisplayLimit += 50" class="btn-rol-primary text-xs py-1.5 px-4 font-bold cursor-pointer">
                                + Load 50 More
                            </button>
                            <button type="button" @click="monsterDisplayLimit = 1000" class="btn-rol-secondary text-xs py-1.5 px-4 font-bold cursor-pointer">
                                Show All (<span x-text="getFilteredMonsters().length"></span>)
                            </button>
                        </div>
                    </div>
                </template>

                <template x-if="getFilteredMonsters().length === 0">
                    <div class="p-8 bg-white border border-dashed border-slate-300 rounded-xl text-center text-slate-500 text-xs space-y-1">
                        <p class="font-bold text-slate-700">No matching creatures found.</p>
                        <p>Try adjusting your search terms or clearing active filters.</p>
                        <button type="button" @click="resetMonsterFilters()" class="btn-rol-secondary text-xs py-1 px-3 mt-2 font-semibold">Reset Filters</button>
                    </div>
                </template>
            </div>

            <!-- Modal Footer -->
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-between" style="flex-shrink: 0;">
                <div class="text-xs text-slate-600 font-mono">
                    <span class="font-bold text-slate-900" x-text="combatants.length"></span> Combatants in encounter
                </div>
                <button type="button" @click="showMonsterModal = false" class="btn-rol-secondary text-xs py-1.5 px-5 font-bold cursor-pointer">
                    Done
                </button>
            </div>
        </div>
    </div>

    <!-- Custom Combatant Modal -->
    <div x-show="showCustomModal" role="dialog" aria-modal="true" aria-label="Add Custom Combatant" style="display: none; z-index: 9999;" class="fixed inset-0 z-[9999] overflow-y-auto bg-slate-950/80 backdrop-blur-sm min-h-full flex items-start sm:items-center justify-center p-2 sm:p-4 pt-4 sm:pt-8" @keydown.escape.window="showCustomModal = false">
        <div @click.outside="showCustomModal = false" class="bg-white rounded-xl shadow-2xl max-w-md w-full p-5 space-y-4 border border-slate-300 relative z-[10000] max-h-[92vh] flex flex-col my-auto">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="font-bold text-base text-slate-900 flex items-center gap-2">
                    <span>➕</span> Add Custom Combatant
                </h3>
                <button type="button" @click="showCustomModal = false" class="text-slate-400 hover:text-slate-600 text-lg cursor-pointer">&times;</button>
            </div>

            <div class="space-y-3 text-xs">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Name</label>
                    <input type="text" x-model="customForm.name" placeholder="Combatant Name"
                           class="w-full px-3 py-1.5 bg-slate-50 border border-slate-300 rounded-lg text-sm text-slate-900" />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Type</label>
                        <select x-model="customForm.type" class="w-full px-3 py-1.5 bg-slate-50 border border-slate-300 rounded-lg text-xs text-slate-900">
                            <option value="pc">Player (PC)</option>
                            <option value="npc">NPC</option>
                            <option value="monster">Monster / Foe</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Level</label>
                        <input type="number" x-model.number="customForm.level" min="1" max="30"
                               class="w-full px-3 py-1.5 bg-slate-50 border border-slate-300 rounded-lg text-xs text-slate-900 font-mono" />
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Max HP</label>
                        <input type="number" x-model.number="customForm.hp_max" min="1"
                               class="w-full px-2 py-1.5 bg-slate-50 border border-slate-300 rounded-lg text-xs text-slate-900 font-mono" />
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Max SP</label>
                        <input type="number" x-model.number="customForm.sp_max" min="0"
                               class="w-full px-2 py-1.5 bg-slate-50 border border-slate-300 rounded-lg text-xs text-slate-900 font-mono" />
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Max PP</label>
                        <input type="number" x-model.number="customForm.pp_max" min="0"
                               class="w-full px-2 py-1.5 bg-slate-50 border border-slate-300 rounded-lg text-xs text-slate-900 font-mono" />
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Init Mod</label>
                        <input type="number" x-model.number="customForm.init_mod"
                               class="w-full px-2 py-1.5 bg-slate-50 border border-slate-300 rounded-lg text-xs text-slate-900 font-mono" />
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">DeCa</label>
                        <input type="number" x-model.number="customForm.deca"
                               class="w-full px-2 py-1.5 bg-slate-50 border border-slate-300 rounded-lg text-xs text-slate-900 font-mono" />
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">DeCp</label>
                        <input type="number" x-model.number="customForm.decp"
                               class="w-full px-2 py-1.5 bg-slate-50 border border-slate-300 rounded-lg text-xs text-slate-900 font-mono" />
                    </div>
                </div>

                <!-- Custom Attack Inputs -->
                <div class="border-t border-slate-200 pt-2 space-y-2">
                    <label class="block font-bold text-slate-700">Primary Attack</label>
                    <div class="grid grid-cols-3 gap-2">
                        <div class="col-span-1">
                            <input type="text" x-model="customForm.attack_name" placeholder="Attack Name"
                                   class="w-full px-2 py-1 bg-slate-50 border border-slate-300 rounded text-xs text-slate-900" />
                        </div>
                        <div>
                            <input type="number" x-model.number="customForm.attack_bonus" placeholder="Bonus (+X)"
                                   class="w-full px-2 py-1 bg-slate-50 border border-slate-300 rounded text-xs text-slate-900 font-mono" />
                        </div>
                        <div>
                            <input type="text" x-model="customForm.attack_damage" placeholder="e.g. 1d8+3 S HP"
                                   class="w-full px-2 py-1 bg-slate-50 border border-slate-300 rounded text-xs text-slate-900 font-mono" />
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" @click="showCustomModal = false" class="btn-rol-secondary text-xs py-1.5 px-3">Cancel</button>
                <button type="button" @click="addCustomCombatant(); showCustomModal = false" class="btn-rol-primary text-xs py-1.5 px-4 font-bold shadow-sm">Add Combatant</button>
            </div>
        </div>
    </div>

    <!-- End Encounter Summary & Resolution Modal -->
    <div x-show="showEndEncounterModal"
         role="dialog"
         aria-modal="true"
         aria-label="End Encounter Summary"
         style="display: none; z-index: 9999;" 
         class="fixed inset-0 z-[9999] overflow-y-auto bg-slate-950/80 backdrop-blur-sm min-h-full flex items-start sm:items-center justify-center p-2 sm:p-4 pt-4 sm:pt-8" 
         @keydown.escape.window="showEndEncounterModal = false">
        <div @click.outside="showEndEncounterModal = false" 
             class="bg-white rounded-xl shadow-2xl max-w-2xl w-full border border-slate-300 flex flex-col overflow-hidden relative z-[10000] max-h-[92vh] my-auto">
            
            <!-- Modal Header -->
            <div class="px-5 py-3.5 flex items-center justify-between border-b border-emerald-800 rounded-t-xl" 
                 style="background: linear-gradient(135deg, #1e3a2f, #064e3b); color: #ffffff; flex-shrink: 0;">
                <div class="flex items-center gap-2.5">
                    <span class="text-2xl">🏆</span>
                    <div>
                        <h3 class="font-bold text-base sm:text-lg text-white font-serif leading-tight" style="color: #ffffff !important;">
                            Encounter Summary &amp; Resolution
                        </h3>
                        <p class="text-[11px] text-emerald-200" style="color: #a7f3d0 !important; margin: 0 !important;">
                            Review combat outcomes, tally experience points, recover spoils of victory, and record GM notes.
                        </p>
                    </div>
                </div>
                <button type="button" @click="showEndEncounterModal = false" style="color: #cbd5e1;" class="hover:text-white font-bold text-2xl leading-none cursor-pointer">&times;</button>
            </div>

            <!-- Modal Body -->
            <div class="p-5 space-y-4 overflow-y-auto flex-1 text-slate-800 text-xs">
                <!-- Encounter Banner / Outcome Summary -->
                <div class="bg-emerald-50/70 border border-emerald-200 rounded-xl p-3 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <span class="text-[10px] font-bold text-emerald-800 uppercase tracking-wider">Active Encounter</span>
                        <div class="font-bold text-slate-900 text-sm font-serif" x-text="currentEncounterName"></div>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="bg-white px-2.5 py-1 rounded-lg border border-emerald-300 shadow-sm text-center font-mono">
                            <div class="text-[9px] text-slate-500 uppercase font-sans font-bold">Foes Defeated</div>
                            <div class="text-xs font-black text-emerald-700" x-text="defeatedFoesCount + ' / ' + totalFoesCount"></div>
                        </div>
                        <div class="bg-white px-2.5 py-1 rounded-lg border border-emerald-300 shadow-sm text-center font-mono">
                            <div class="text-[9px] text-slate-500 uppercase font-sans font-bold">Rounds Fought</div>
                            <div class="text-xs font-black text-amber-700" x-text="round"></div>
                        </div>
                        <div class="bg-white px-2.5 py-1 rounded-lg border shadow-sm text-center font-mono"
                             :class="endSummary.items && endSummary.items.length > 0 ? 'border-amber-400 bg-amber-50/60' : 'border-slate-200'">
                            <div class="text-[9px] text-slate-500 uppercase font-sans font-bold">Additional Loot</div>
                            <div class="text-xs font-black"
                                 :class="endSummary.items && endSummary.items.length > 0 ? 'text-amber-800' : 'text-slate-500'"
                                 x-text="endSummary.items && endSummary.items.length > 0 ? (endSummary.items.length + (endSummary.items.length === 1 ? ' Item' : ' Items')) : 'None'"></div>
                        </div>
                    </div>
                </div>

                <!-- Combatants Status Grid (PCs & Foes) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <!-- Party Status -->
                    <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 space-y-2">
                        <div class="font-bold text-slate-800 text-xs uppercase tracking-wider flex items-center justify-between border-b border-slate-200 pb-1">
                            <span class="flex items-center gap-1"><span>🧙‍♂️</span> Adventuring Party</span>
                            <span class="text-[10px] text-slate-500 font-mono" x-text="partyCombatants.length + ' PCs'"></span>
                        </div>
                        <div class="space-y-1.5 max-h-40 overflow-y-auto pr-1">
                            <template x-for="pc in partyCombatants" :key="pc.id">
                                <div class="p-1.5 bg-white rounded-lg border border-slate-200 shadow-sm flex items-center justify-between gap-1 text-[11px]">
                                    <div class="truncate">
                                        <strong class="text-slate-900" x-text="pc.name"></strong>
                                        <span class="text-[9px] text-slate-400 font-mono" x-text="' (Lvl ' + pc.level + ')'"></span>
                                    </div>
                                    <div class="flex items-center gap-1.5 shrink-0 font-mono">
                                        <span class="text-slate-600 font-bold" x-text="pc.hp_curr + '/' + pc.hp_max + ' HP'"></span>
                                        <span class="text-[9px] font-black px-1.5 py-0.5 rounded"
                                              :class="{
                                                  'bg-emerald-100 text-emerald-800': pc.hp_curr > pc.hp_max * 0.5,
                                                  'bg-amber-100 text-amber-800': pc.hp_curr <= pc.hp_max * 0.5 && pc.hp_curr > 0,
                                                  'bg-rose-100 text-rose-800': pc.hp_curr <= 0
                                              }"
                                              x-text="pc.hp_curr <= 0 ? (pc.hp_curr <= -10 ? 'DEAD' : 'DYING') : (pc.hp_curr <= pc.hp_max * 0.5 ? 'BLOODIED' : 'OK')"></span>
                                    </div>
                                </div>
                            </template>
                            <div x-show="partyCombatants.length === 0" class="text-slate-400 italic text-[11px] text-center py-2">No PCs in combat</div>
                        </div>
                    </div>

                    <!-- Foes Status -->
                    <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 space-y-2">
                        <div class="font-bold text-slate-800 text-xs uppercase tracking-wider flex items-center justify-between border-b border-slate-200 pb-1">
                            <span class="flex items-center gap-1"><span>👹</span> Foes &amp; Adversaries</span>
                            <span class="text-[10px] text-slate-500 font-mono" x-text="foeCombatants.length + ' Foes'"></span>
                        </div>
                        <div class="space-y-1.5 max-h-40 overflow-y-auto pr-1">
                            <template x-for="foe in foeCombatants" :key="foe.id">
                                <div class="p-1.5 bg-white rounded-lg border border-slate-200 shadow-sm flex items-center justify-between gap-1 text-[11px]">
                                    <div class="truncate">
                                        <strong class="text-slate-900" x-text="foe.name"></strong>
                                        <span class="text-[9px] text-slate-400 font-mono" x-text="' (Lvl ' + foe.level + ')'"></span>
                                    </div>
                                    <div class="flex items-center gap-1.5 shrink-0 font-mono">
                                        <span class="text-[9px] font-black px-1.5 py-0.5 rounded"
                                              :class="{
                                                  'bg-slate-200 text-slate-700': foe.hp_curr <= 0,
                                                  'bg-rose-100 text-rose-800': foe.hp_curr > 0
                                              }"
                                              x-text="foe.hp_curr <= 0 ? 'DEFEATED' : 'ALIVE (' + foe.hp_curr + ' HP)'"></span>
                                    </div>
                                </div>
                            </template>
                            <div x-show="foeCombatants.length === 0" class="text-slate-400 italic text-[11px] text-center py-2">No foes in combat</div>
                        </div>
                    </div>
                </div>

                <!-- XP & Spoils Calculations -->
                <div class="bg-amber-50/60 border border-amber-900/20 rounded-xl p-3.5 space-y-3">
                    <div class="font-bold text-xs text-amber-950 uppercase tracking-wider flex items-center justify-between border-b border-amber-900/15 pb-1">
                        <span class="flex items-center gap-1.5"><span>✨</span> Calculated Encounter Rewards</span>
                        <span class="text-[10px] font-mono font-bold px-2 py-0.5 rounded-full"
                              :class="endSummary.items && endSummary.items.length > 0 ? 'bg-amber-200 text-amber-900' : 'bg-slate-200 text-slate-700'"
                              x-text="endSummary.items && endSummary.items.length > 0 ? ('💎 ' + endSummary.items.length + ' Extra Loot Item' + (endSummary.items.length > 1 ? 's' : '')) : '📦 XP & Coins Only'">
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">
                                Encounter Experience Points (XP)
                            </label>
                            <div class="flex items-center gap-2">
                                <input type="number" x-model.number="endSummary.xp_award" min="0" step="1"
                                       class="w-full px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-sm font-mono font-bold text-slate-900 focus:ring-2 focus:ring-emerald-500">
                                <span class="text-xs font-mono font-bold text-emerald-800 bg-emerald-50 px-2 py-1 rounded border border-emerald-200 shrink-0">
                                    <span x-text="partyCombatants.length > 0 ? Math.floor((endSummary.xp_award || 0) / partyCombatants.length) : 0"></span> XP/PC
                                </span>
                            </div>
                            <p class="text-[10px] text-slate-500 mt-0.5">Calculated based on defeated foes and encounter level (300 XP × EL).</p>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold uppercase text-slate-700 mb-1">
                                Recovered Treasure (sp)
                            </label>
                            <div class="flex items-center gap-2">
                                <input type="number" x-model.number="endSummary.silver_award" min="0" step="1"
                                       class="w-full px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-sm font-mono font-bold text-slate-900 focus:ring-2 focus:ring-amber-500">
                                <span class="text-xs font-mono font-bold text-amber-900 bg-amber-100 px-2 py-1 rounded border border-amber-300 shrink-0">
                                    <span x-text="partyCombatants.length > 0 ? Math.floor((endSummary.silver_award || 0) / partyCombatants.length) : 0"></span> sp/PC
                                </span>
                            </div>
                            <p class="text-[10px] text-slate-500 mt-0.5">Coins and valuables recovered from enemies or dungeon cache.</p>
                        </div>
                    </div>

                    <!-- Additional Loot Indication & Item List -->
                    <div class="pt-2 border-t border-amber-900/15 space-y-2">
                        <div class="flex items-center justify-between text-[11px] font-bold uppercase text-slate-700">
                            <span class="flex items-center gap-1.5">
                                <span>🎁</span> Additional Loot &amp; Equipment
                            </span>
                            <span class="font-mono text-[10px] font-bold"
                                  :class="endSummary.items && endSummary.items.length > 0 ? 'text-amber-800' : 'text-slate-500'"
                                  x-text="endSummary.items && endSummary.items.length > 0 ? (endSummary.items.length + (endSummary.items.length === 1 ? ' item recorded' : ' items recorded')) : 'No extra items'">
                            </span>
                        </div>

                        <!-- If Loot Exists -->
                        <div x-show="endSummary.items && endSummary.items.length > 0" class="space-y-1.5">
                            <div class="bg-amber-100/80 border border-amber-300 rounded-lg px-2.5 py-1.5 flex items-center justify-between gap-2 text-xs">
                                <span class="text-amber-950 font-medium flex items-center gap-1.5">
                                    <span class="text-amber-600 font-bold">✓</span>
                                    <span>This encounter includes <strong class="font-bold text-amber-900" x-text="endSummary.items ? endSummary.items.length : 0"></strong> additional item(s) beyond coins:</span>
                                </span>
                                <span class="text-[10px] text-amber-800 font-mono italic shrink-0">Ready to transfer &amp; grant</span>
                            </div>
                            <div class="max-h-32 overflow-y-auto space-y-1 pr-1 border border-amber-200/90 rounded-lg p-1.5 bg-white/80">
                                <template x-for="(item, itemIdx) in endSummary.items" :key="itemIdx">
                                    <div class="flex items-center justify-between gap-2 px-2.5 py-1 bg-white rounded border border-slate-200 text-xs shadow-sm">
                                        <div class="font-bold text-slate-900 truncate flex items-center gap-1.5">
                                            <span class="text-amber-600 text-[10px]">◆</span>
                                            <span x-text="item.name"></span>
                                        </div>
                                        <div class="flex items-center gap-2 font-mono text-[11px] text-slate-600 shrink-0">
                                            <span x-show="item.value !== undefined && item.value !== null && item.value !== ''" class="text-amber-700 font-bold" x-text="item.value + ' sp'"></span>
                                            <span x-show="item.weight !== undefined && item.weight !== null && item.weight !== ''" class="text-slate-500" x-text="item.weight + ' lbs'"></span>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- If No Additional Loot Exists -->
                        <div x-show="!endSummary.items || endSummary.items.length === 0" class="bg-white/90 border border-dashed border-slate-300 rounded-lg p-2.5 flex items-center gap-2.5 text-slate-500 text-xs">
                            <span class="text-base">📦</span>
                            <div>
                                <span class="font-bold text-slate-700">No additional loot items</span>
                                <span class="text-slate-500 text-[11px] block">This encounter rewards only Experience Points (XP) and money (Silver). There are no specific items, gems, or equipment recorded.</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- GM Resolution Notes -->
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-bold uppercase text-slate-700">
                        GM Resolution Notes (Outcome, Consequences &amp; Captured Foes)
                    </label>
                    <textarea x-model="endSummary.resolution_notes" rows="2" 
                              placeholder="Describe how the combat was resolved (e.g. Leader surrendered, guards fled north, prisoners rescued, captured dungeon key)..."
                              class="w-full px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:ring-2 focus:ring-emerald-500"></textarea>
                </div>
            </div>

            <!-- Modal Footer Actions -->
            <div class="px-5 py-3 bg-slate-100 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2" style="flex-shrink: 0;">
                <button type="button" @click="showEndEncounterModal = false" class="btn-rol-secondary text-xs py-1.5 px-3.5 cursor-pointer">
                    Cancel &amp; Continue Encounter
                </button>
                <div class="flex items-center gap-2 flex-wrap">
                    <button type="button" @click="completeEncounterAndReturn()" :disabled="isEndingEncounter"
                            class="btn-rol-secondary text-xs py-1.5 px-3.5 font-bold cursor-pointer flex items-center gap-1">
                        <span>✓</span> Complete &amp; Return to Campaign
                    </button>
                    <button type="button" @click="completeEncounterAndGrant()" :disabled="isEndingEncounter"
                            class="btn-rol-primary text-xs py-1.5 px-4 font-bold shadow-md cursor-pointer flex items-center gap-1"
                            style="background: linear-gradient(135deg, #10b981, #059669); border-color: #047857;">
                        <span>🎁</span>
                        <span x-text="endSummary.items && endSummary.items.length > 0 ? ('Complete & Grant XP & Loot (' + endSummary.items.length + ')') : 'Complete & Grant XP / Coins'">Complete &amp; Grant XP / Loot</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function combatTrackerApp() {
    return {
        selectedCampaignId: '{{ $selectedCampaignId ?? "" }}',
        selectedEncounterId: '{{ $selectedEncounterId ?? "" }}',
        round: 1,
        activeIndex: 0,
        combatants: [],
        allPCs: @json($characters),
        allNPCs: @json($npcs),
        allCreatures: @json($creatures),
        allEncounters: @json($encounters ?? []),
        conditionsList: @json($conditionsList),
        
        intelExpanded: true,
        activeIntelTab: 'scene',
        
        showMonsterModal: false,
        showCustomModal: false,
        showEndEncounterModal: false,
        isEndingEncounter: false,
        endSummary: {
            xp_award: 300,
            silver_award: 100,
            resolution_notes: '',
            items: []
        },
        monsterSearch: '',
        monsterTypeFilter: '',
        monsterSizeFilter: '',
        monsterLevelFilter: '',
        monsterSort: 'name_asc',
        monsterDisplayLimit: 50,
        monsterNotification: '',
        customDiceExpr: '1d20+5',
        latestRollResult: null,
        eventLog: [],

        customForm: {
            name: '',
            type: 'monster',
            level: 1,
            hp_max: 20,
            sp_max: 25,
            pp_max: 0,
            init_mod: 0,
            deca: 11,
            decp: 11,
            attack_name: 'Melee Strike',
            attack_bonus: 3,
            attack_damage: '1d6+2 P HP'
        },

        initApp() {
            if (this.selectedCampaignId) {
                this.loadCampaignParty();
            }
            if (this.selectedEncounterId) {
                this.loadEncounterEntities();
                const enc = this.currentEncounter;
                if (enc) {
                    if (enc.type === 'trap_hazard' || (!enc.description && enc.traps_and_hazards && enc.traps_and_hazards.length > 0)) {
                        this.activeIntelTab = 'traps';
                    } else if (enc.type === 'exploration' && !enc.description && enc.environment) {
                        this.activeIntelTab = 'environment';
                    }
                }
            }
            this.logEvent('Encounter Tracker initialized');
        },

        get currentEncounter() {
            if (!this.selectedEncounterId) return null;
            return this.allEncounters.find(e => e.id == this.selectedEncounterId) || null;
        },

        get availableEncounters() {
            if (!this.selectedCampaignId) return this.allEncounters;
            const campId = parseInt(this.selectedCampaignId);
            return this.allEncounters.filter(e => e.campaign_id === campId);
        },

        onCampaignChange() {
            this.selectedEncounterId = '';
            if (this.selectedCampaignId) {
                this.loadCampaignParty();
            }
        },

        onEncounterChange() {
            if (!this.selectedEncounterId) return;
            const enc = this.allEncounters.find(e => e.id == this.selectedEncounterId);
            if (enc) {
                // Clear existing monsters/custom foes while preserving PCs
                this.combatants = this.combatants.filter(c => c.type === 'pc');
                this.loadCampaignParty();
                this.loadEncounterEntitiesFromObject(enc);

                if (enc.type === 'trap_hazard' || (!enc.description && enc.traps_and_hazards && enc.traps_and_hazards.length > 0)) {
                    this.activeIntelTab = 'traps';
                } else if (enc.type === 'exploration' && !enc.description && enc.environment) {
                    this.activeIntelTab = 'environment';
                } else {
                    this.activeIntelTab = 'scene';
                }
                this.intelExpanded = true;
            }
        },

        loadEncounterEntities() {
            if (!this.selectedEncounterId) return;
            const enc = this.allEncounters.find(e => e.id == this.selectedEncounterId);
            if (enc) {
                this.loadEncounterEntitiesFromObject(enc);
            }
        },

        findMatchingCreature(entry) {
            if (!entry) return null;
            const id = entry.id || entry.creature_id || entry.creatureId;
            if (id) {
                const foundById = this.allCreatures.find(c => c.id == id);
                if (foundById) return foundById;
            }

            const rawName = (entry.name || '').trim();
            if (!rawName) return null;

            let clean = rawName
                .replace(/^\d+\s*x\s*/i, '')
                .replace(/\s*\([^)]*\)/g, '')
                .replace(/\s*#\d+/g, '')
                .trim();
            const cleanLower = clean.toLowerCase();

            // 1. Exact match (case-insensitive)
            let found = this.allCreatures.find(c => c.name.toLowerCase() === cleanLower);
            if (found) return found;

            // 2. Singularize clean name
            let singular = cleanLower;
            if (singular.endsWith('ies')) {
                singular = singular.slice(0, -3) + 'y';
            } else if (singular.endsWith('ves')) {
                singular = singular.slice(0, -3) + 'f';
            } else if (singular.endsWith('es') && (singular.endsWith('shes') || singular.endsWith('ches') || singular.endsWith('sses') || singular.endsWith('xes') || singular.endsWith('zes'))) {
                singular = singular.slice(0, -2);
            } else if (singular.endsWith('s') && !singular.endsWith('ss') && !singular.endsWith('us') && !singular.endsWith('is')) {
                singular = singular.slice(0, -1);
            }

            if (singular !== cleanLower) {
                found = this.allCreatures.find(c => c.name.toLowerCase() === singular);
                if (found) return found;
            }

            // 3. Comma inversion: e.g. "Infected Skeleton" -> "Skeleton, Infected"
            const words = cleanLower.split(/\s+/);
            if (words.length === 2) {
                const inv = words[1] + ', ' + words[0];
                found = this.allCreatures.find(c => c.name.toLowerCase() === inv);
                if (found) return found;

                const wordsSing = singular.split(/\s+/);
                if (wordsSing.length === 2) {
                    const invSing = wordsSing[1] + ', ' + wordsSing[0];
                    found = this.allCreatures.find(c => c.name.toLowerCase() === invSing);
                    if (found) return found;
                }
            } else if (words.length === 3) {
                const inv1 = words[2] + ', ' + words[0] + ' ' + words[1];
                found = this.allCreatures.find(c => c.name.toLowerCase() === inv1);
                if (found) return found;
            }

            // 4. Inverted from database comma name (handling hyphens): e.g. "Orc, Half-" matching "Half-Orc"
            for (const c of this.allCreatures) {
                const dbName = c.name.toLowerCase().replace(/[\s-]+$/, '');
                if (dbName.includes(',')) {
                    const parts = dbName.split(',');
                    if (parts.length === 2) {
                        const normal1 = (parts[1].trim() + '-' + parts[0].trim()).toLowerCase();
                        const normal2 = (parts[1].trim() + ' ' + parts[0].trim()).toLowerCase();
                        const normal3 = (parts[1].trim() + parts[0].trim()).toLowerCase();
                        if ([normal1, normal2, normal3].includes(cleanLower) || [normal1, normal2, normal3].includes(singular)) {
                            return c;
                        }
                    }
                }
            }

            // 5. Strip common monster role words (e.g. "Orc Guard" -> "Orc", "Goblin Archer" -> "Goblin")
            const rolePattern = /\b(guard|warrior|soldier|archer|leader|minion|brute|champion|mage|shaman|priest|scout|captain|bandit|thug|veteran|chief|sergeant|berserker|acolyte|cultist)\b/gi;
            const strippedRole = cleanLower.replace(rolePattern, '').trim();
            if (strippedRole && strippedRole !== cleanLower) {
                found = this.allCreatures.find(c => c.name.toLowerCase() === strippedRole);
                if (found) return found;
                let singRole = strippedRole;
                if (singRole.endsWith('s') && !singRole.endsWith('ss')) singRole = singRole.slice(0, -1);
                found = this.allCreatures.find(c => c.name.toLowerCase() === singRole);
                if (found) return found;
            }

            // 6. Word-boundary or prefix comma match
            found = this.allCreatures.find(c => {
                const cn = c.name.toLowerCase();
                return cn.startsWith(cleanLower + ',') || cn.startsWith(singular + ',');
            });
            if (found) return found;

            // 7. Loose substring match
            found = this.allCreatures.find(c => {
                const cn = c.name.toLowerCase();
                return cn.includes(cleanLower) || cn.includes(singular);
            });
            if (found) return found;

            return null;
        },

        loadEncounterEntitiesFromObject(enc) {
            this.logEvent(`Loaded Encounter: "<strong>${enc.name}</strong>" (EL ${enc.encounter_level || 1})`);
            if (enc.environment) {
                this.logEvent(`Environment: ${enc.environment}`);
            }
            if (enc.monsters_and_npcs && Array.isArray(enc.monsters_and_npcs)) {
                enc.monsters_and_npcs.forEach(entry => {
                    let count = parseInt(entry.count) || 1;
                    if (count <= 1 && entry.name) {
                        const mCount = entry.name.match(/^(\d+)\s*x\s*/i);
                        if (mCount) {
                            count = parseInt(mCount[1]) || count;
                        }
                    }
                    const cr = this.findMatchingCreature(entry);
                    for (let i = 0; i < count; i++) {
                        if (cr) {
                            const clone = JSON.parse(JSON.stringify(cr));
                            let displayName = cr.name;
                            if (entry.name) {
                                const cleanEntryName = entry.name.replace(/^\d+\s*x\s*/i, '').trim();
                                if (cleanEntryName && !cleanEntryName.match(/s$/i)) {
                                    displayName = cleanEntryName;
                                }
                            }
                            if (count > 1) {
                                clone.name = `${displayName} #${i + 1}`;
                            } else {
                                clone.name = displayName;
                            }
                            clone.creature_name = cr.name;
                            clone.db_id = cr.id || cr.ID || null;
                            if (entry.type === 'npc' || entry.type === 'monster') clone.type = entry.type;
                            if (entry.level) clone.level = parseInt(entry.level) || clone.level;
                            if (entry.hp) { clone.hp_max = parseInt(entry.hp) || clone.hp_max; clone.hp_curr = clone.hp_max; }
                            if (entry.sp !== undefined) { clone.sp_max = parseInt(entry.sp) || clone.sp_max; clone.sp_curr = clone.sp_max; }
                            if (entry.pp !== undefined) { clone.pp_max = parseInt(entry.pp) || clone.pp_max; clone.pp_curr = clone.pp_max; }
                            if (entry.ap) clone.ap_max = parseInt(entry.ap) || clone.ap_max;
                            if (entry.init_mod !== undefined) clone.init_mod = parseInt(entry.init_mod) || 0;
                            if (entry.deca) clone.deca = parseInt(entry.deca) || clone.deca;
                            if (entry.decp) clone.decp = parseInt(entry.decp) || clone.decp;
                            if (entry.fort) clone.fort = parseInt(entry.fort) || clone.fort;
                            if (entry.ref) clone.ref = parseInt(entry.ref) || clone.ref;
                            if (entry.will) clone.will = parseInt(entry.will) || clone.will;
                            if (entry.dr !== undefined) clone.dr = parseInt(entry.dr) || 0;
                            if (entry.mr !== undefined) clone.mr = parseInt(entry.mr) || 0;
                            if (entry.speed) clone.speed = entry.speed;
                            if (entry.attacks && Array.isArray(entry.attacks) && entry.attacks.length > 0) {
                                clone.attacks = JSON.parse(JSON.stringify(entry.attacks));
                                clone.main_attack = entry.main_attack ? JSON.parse(JSON.stringify(entry.main_attack)) : clone.attacks[0];
                            }
                            if (entry.statblock) {
                                clone.statblock = JSON.parse(JSON.stringify(entry.statblock));
                            }
                            clone.appearance = entry.appearance || clone.appearance || '';
                            clone.personality = entry.personality || clone.personality || '';
                            clone.history = entry.history || clone.history || '';
                            clone.connections = entry.connections || clone.connections || '';
                            if (entry.notes) clone.notes = entry.notes;
                            clone.ap_max = clone.ap_max || (10 + (parseInt(clone.level) || 1));
                            clone.ap_curr = clone.ap_curr !== undefined && clone.ap_curr !== null ? clone.ap_curr : clone.ap_max;
                            clone.reactions = clone.reactions !== undefined ? clone.reactions : Math.max(1, Math.floor(clone.ap_max / 10));
                            clone.reaction_used = false;
                            if (clone.statblock) {
                                clone.statblock.name = clone.name;
                            } else {
                                clone.statblock = this.buildDefaultStatblock(clone.name, clone.type || 'monster', clone.level, clone.hp_max, clone.sp_max, clone.pp_max, clone.init_mod, clone.deca, clone.decp);
                            }
                            this.addCombatant(clone);
                        } else if (entry.name) {
                            const lvl = parseInt(entry.level) || 1;
                            const hpMax = parseInt(entry.hp) || 20;
                            const spMax = entry.sp !== undefined ? (parseInt(entry.sp) || 0) : 20;
                            const ppMax = entry.pp !== undefined ? (parseInt(entry.pp) || 0) : 0;
                            const apMax = parseInt(entry.ap) || (10 + lvl);
                            const initMod = entry.init_mod !== undefined ? (parseInt(entry.init_mod) || 0) : 0;
                            const deca = parseInt(entry.deca) || 11;
                            const decp = parseInt(entry.decp) || 11;
                            const customAttack = {
                                id: 'strike',
                                name: 'Strike',
                                bonus: 2,
                                damage: '1d6+1 P HP',
                                ap: 5,
                                crit: '20/x2',
                                type: 'melee',
                                summary: 'Strike +2 (1d6+1 P HP, 5 AP)'
                            };
                            const attacksList = (entry.attacks && Array.isArray(entry.attacks) && entry.attacks.length > 0)
                                ? JSON.parse(JSON.stringify(entry.attacks))
                                : [customAttack];
                            const mainAtt = entry.main_attack ? JSON.parse(JSON.stringify(entry.main_attack)) : attacksList[0];
                            const customName = (count > 1 ? `${entry.name} #${i + 1}` : entry.name);
                            const defSb = entry.statblock
                                ? JSON.parse(JSON.stringify(entry.statblock))
                                : this.buildDefaultStatblock(customName, entry.type || 'monster', lvl, hpMax, spMax, ppMax, initMod, deca, decp, mainAtt.summary);
                            if (defSb) defSb.name = customName;
                            this.addCombatant({
                                id: 'custom_' + Date.now() + '_' + i,
                                name: customName,
                                creature_name: entry.name,
                                type: entry.type || 'monster',
                                level: lvl,
                                hp_max: hpMax,
                                sp_max: spMax,
                                pp_max: ppMax,
                                ap_max: apMax,
                                ap_curr: apMax,
                                reactions: Math.max(1, Math.floor(apMax / 10)),
                                reaction_used: false,
                                init_mod: initMod,
                                deca: deca,
                                decp: decp,
                                fort: parseInt(entry.fort) || (10 + lvl),
                                ref: parseInt(entry.ref) || (10 + lvl),
                                will: parseInt(entry.will) || (10 + lvl),
                                dr: parseInt(entry.dr) || 0,
                                mr: parseInt(entry.mr) || 0,
                                speed: entry.speed || "30'",
                                attacks: attacksList,
                                main_attack: mainAtt,
                                statblock: defSb,
                                appearance: entry.appearance || '',
                                personality: entry.personality || '',
                                history: entry.history || '',
                                connections: entry.connections || '',
                                notes: entry.notes || ''
                            });
                        }
                    }
                });
            }
        },

        get activeCombatant() {
            return this.sortedCombatants[this.activeIndex] || null;
        },

        get sortedCombatants() {
            return [...this.combatants].sort((a, b) => {
                const initA = a.init_total !== null && a.init_total !== undefined ? a.init_total : -999;
                const initB = b.init_total !== null && b.init_total !== undefined ? b.init_total : -999;
                if (initB !== initA) return initB - initA;
                return (b.init_mod || 0) - (a.init_mod || 0);
            });
        },

        get partyCombatants() {
            return this.combatants.filter(c => c.type === 'pc');
        },

        get foeCombatants() {
            return this.combatants.filter(c => c.type !== 'pc');
        },

        get defeatedFoesCount() {
            return this.foeCombatants.filter(c => c.hp_curr <= 0).length;
        },

        get totalFoesCount() {
            return this.foeCombatants.length;
        },

        get currentEncounterName() {
            if (this.selectedEncounterId) {
                const enc = this.allEncounters.find(e => e.id == this.selectedEncounterId);
                if (enc) {
                    return (enc.adventure_name ? `[${enc.adventure_name}] ` : '') + enc.name + ` (EL ${enc.encounter_level || 1})`;
                }
            }
            return 'Free Combat Encounter';
        },

        get availablePCs() {
            if (this.selectedCampaignId) {
                const campId = parseInt(this.selectedCampaignId);
                const campPCs = this.allPCs.filter(c => c.campaign_id === campId);
                if (campPCs.length > 0) return campPCs;
            }
            return this.allPCs;
        },

        get availableNPCs() {
            if (this.selectedCampaignId) {
                const campId = parseInt(this.selectedCampaignId);
                const campNPCs = this.allNPCs.filter(c => c.campaign_id === campId);
                if (campNPCs.length > 0) return campNPCs;
            }
            return this.allNPCs;
        },

        getFilteredMonsters() {
            let list = this.allCreatures || [];

            // 1. Text Search (name, subtype, main type, descriptors, speed, level)
            if (this.monsterSearch && this.monsterSearch.trim()) {
                const q = this.monsterSearch.toLowerCase().trim();
                list = list.filter(c => 
                    (c.name && c.name.toLowerCase().includes(q)) || 
                    (c.subtype_name && c.subtype_name.toLowerCase().includes(q)) ||
                    (c.type_name && c.type_name.toLowerCase().includes(q)) ||
                    (c.descriptors && c.descriptors.toLowerCase().includes(q)) ||
                    (c.size_name && c.size_name.toLowerCase().includes(q)) ||
                    (c.speed && c.speed.toLowerCase().includes(q)) ||
                    ('lvl ' + c.level).includes(q)
                );
            }

            // 2. Creature Main Type Filter
            if (this.monsterTypeFilter) {
                const tId = parseInt(this.monsterTypeFilter);
                list = list.filter(c => c.type_id === tId);
            }

            // 3. Size Filter
            if (this.monsterSizeFilter !== '' && this.monsterSizeFilter !== null && this.monsterSizeFilter !== undefined) {
                const sId = parseInt(this.monsterSizeFilter);
                list = list.filter(c => c.size_id === sId);
            }

            // 4. Level Range Filter
            if (this.monsterLevelFilter) {
                if (this.monsterLevelFilter === '1-3') {
                    list = list.filter(c => c.level >= 1 && c.level <= 3);
                } else if (this.monsterLevelFilter === '4-7') {
                    list = list.filter(c => c.level >= 4 && c.level <= 7);
                } else if (this.monsterLevelFilter === '8-12') {
                    list = list.filter(c => c.level >= 8 && c.level <= 12);
                } else if (this.monsterLevelFilter === '13-16') {
                    list = list.filter(c => c.level >= 13 && c.level <= 16);
                } else if (this.monsterLevelFilter === '17+') {
                    list = list.filter(c => c.level >= 17);
                }
            }

            // 5. Sorting
            list = [...list].sort((a, b) => {
                if (this.monsterSort === 'name_asc') {
                    return (a.name || '').localeCompare(b.name || '');
                } else if (this.monsterSort === 'name_desc') {
                    return (b.name || '').localeCompare(a.name || '');
                } else if (this.monsterSort === 'level_asc') {
                    return a.level - b.level || (a.name || '').localeCompare(b.name || '');
                } else if (this.monsterSort === 'level_desc') {
                    return b.level - a.level || (a.name || '').localeCompare(b.name || '');
                } else if (this.monsterSort === 'hp_desc') {
                    return b.hp_max - a.hp_max || (a.name || '').localeCompare(b.name || '');
                } else if (this.monsterSort === 'type_asc') {
                    return (a.type_name || '').localeCompare(b.type_name || '') || (a.name || '').localeCompare(b.name || '');
                }
                return 0;
            });

            return list;
        },

        get visibleMonsters() {
            const all = this.getFilteredMonsters();
            return all.slice(0, this.monsterDisplayLimit);
        },

        resetMonsterFilters() {
            this.monsterSearch = '';
            this.monsterTypeFilter = '';
            this.monsterSizeFilter = '';
            this.monsterLevelFilter = '';
            this.monsterSort = 'name_asc';
            this.monsterDisplayLimit = 50;
        },

        filteredMonsters(q) {
            return this.getFilteredMonsters();
        },

        filteredConditions(q) {
            if (!q || !q.trim()) return this.conditionsList;
            const query = q.toLowerCase();
            return this.conditionsList.filter(c => c.name.toLowerCase().includes(query) || c.desc.toLowerCase().includes(query));
        },

        loadCampaignParty() {
            let targetPCs = [];
            if (this.selectedCampaignId) {
                const campId = parseInt(this.selectedCampaignId);
                targetPCs = this.allPCs.filter(c => c.campaign_id === campId);
            }
            if (targetPCs.length === 0) {
                targetPCs = this.allPCs;
            }
            
            let addedCount = 0;
            targetPCs.forEach(pc => {
                if (!this.combatants.some(c => c.db_id === pc.db_id && c.type === 'pc')) {
                    this.addCombatant(pc);
                    addedCount++;
                }
            });

            if (addedCount > 0) {
                this.logEvent(`👥 Imported ${addedCount} party members into encounter.`);
            }
        },

        addCombatant(source) {
            const copy = JSON.parse(JSON.stringify(source));
            if (!copy.type || (copy.type !== 'pc' && copy.type !== 'npc')) {
                copy.type = 'monster';
            }
            copy.id = 'comb_' + Date.now() + '_' + Math.floor(Math.random() * 1000);
            copy.hp_curr = copy.hp_curr ?? copy.hp_max;
            copy.sp_curr = copy.sp_curr ?? copy.sp_max;
            copy.pp_curr = copy.pp_curr ?? copy.pp_max;
            copy.ap_max = copy.ap_max || (10 + (parseInt(copy.level) || 1));
            copy.ap_curr = copy.ap_curr !== undefined && copy.ap_curr !== null ? copy.ap_curr : copy.ap_max;
            copy.reactions = copy.reactions !== undefined ? copy.reactions : Math.max(1, Math.floor((copy.ap_max || 10) / 10));
            copy.reaction_used = false;
            copy.creature_name = copy.creature_name || source.creature_name || (copy.type === 'monster' ? source.name : null);
            copy.db_id = copy.db_id || source.db_id || null;
            copy.conditions = copy.conditions ?? [];
            copy.appearance = copy.appearance || '';
            copy.personality = copy.personality || '';
            copy.history = copy.history || '';
            copy.connections = copy.connections || '';
            copy.notes = copy.notes || '';

            if (!copy.statblock) {
                copy.statblock = this.buildDefaultStatblock(copy.name, copy.type, copy.level, copy.hp_max, copy.sp_max, copy.pp_max, copy.init_mod, copy.deca, copy.decp);
            }

            // Match active attack from Character Viewer's localStorage if available
            if (copy.db_id && copy.attacks && copy.attacks.length > 0) {
                try {
                    const savedMatrix = localStorage.getItem('char_' + copy.db_id + '_combat_matrix');
                    if (savedMatrix) {
                        const parsed = JSON.parse(savedMatrix);
                        if (parsed.activeAttackId) {
                            const found = copy.attacks.find(a => a.id === parsed.activeAttackId || a.id === ('weapon_' + parsed.activeAttackId));
                            if (found) {
                                copy.main_attack = found;
                            }
                        }
                    }
                } catch(e) {}
            }

            if (copy.init_total === null || copy.init_total === undefined) {
                const roll = Math.floor(Math.random() * 20) + 1;
                copy.init_roll = roll;
                copy.init_total = roll + (copy.init_mod || 0);
            }
            this.combatants.push(copy);
            this.logEvent(`Added <strong>${copy.name}</strong> to encounter (Init ${copy.init_total})`);
        },

        setActiveAttack(combatant, attackId) {
            if (!combatant.attacks) return;
            const found = combatant.attacks.find(a => a.id === attackId);
            if (found) {
                combatant.main_attack = found;
                this.logEvent(`<strong>${combatant.name}</strong> switched active attack to <strong>${found.name}</strong>`);
            }
        },

        addMonster(m) {
            this.addMonsters(m, 1);
        },

        addMonsters(m, qty) {
            qty = Math.max(1, Math.min(20, parseInt(qty) || 1));
            for (let i = 0; i < qty; i++) {
                const count = this.combatants.filter(c => c.name.startsWith(m.name)).length;
                let name = m.name;
                if (count > 0 || qty > 1) {
                    name = `${m.name} ${count + 1}`;
                }
                const roll = Math.floor(Math.random() * 20) + 1;
                const sb = m.statblock ? JSON.parse(JSON.stringify(m.statblock)) : this.buildDefaultStatblock(name, 'monster', m.level, m.hp_max, m.sp_max, m.pp_max, m.init_mod, m.deca, m.decp);
                if (sb) {
                    sb.name = name;
                }
                const comb = {
                    id: 'comb_' + Date.now() + '_' + Math.floor(Math.random() * 10000) + '_' + i,
                    name: name,
                    creature_name: m.name,
                    db_id: m.id || null,
                    type: 'monster',
                    level: m.level,
                    race_name: (m.size_abbr ? m.size_abbr + ' ' : '') + (m.subtype_name || m.type_name || 'Monster'),
                    hp_max: m.hp_max,
                    hp_curr: m.hp_max,
                    sp_max: m.sp_max,
                    sp_curr: m.sp_max,
                    pp_max: m.pp_max,
                    pp_curr: m.pp_max,
                    ap_max: m.ap_max || (10 + m.level),
                    ap_curr: m.ap_max || (10 + m.level),
                    reactions: m.reactions !== undefined ? m.reactions : Math.max(1, Math.floor((m.ap_max || (10 + m.level)) / 10)),
                    reaction_used: false,
                    init_mod: m.init_mod || 0,
                    init_roll: roll,
                    init_total: roll + (m.init_mod || 0),
                    deca: m.deca,
                    decp: m.decp,
                    dr: m.dr || 0,
                    mr: m.mr || 0,
                    fort: m.fort,
                    ref: m.ref,
                    will: m.will,
                    speed: m.speed,
                    conditions: [],
                    appearance: m.appearance || '',
                    personality: m.personality || '',
                    history: m.history || '',
                    connections: m.connections || '',
                    notes: m.descriptors ? `Descriptors: ${m.descriptors}` : '',
                    attacks: m.attacks || [],
                    main_attack: m.main_attack || (m.attacks && m.attacks[0]) || null,
                    statblock: sb,
                };
                this.combatants.push(comb);
                this.logEvent(`Added monster <strong>${name}</strong> (Init ${comb.init_total})`);
            }
            this.monsterNotification = `Added ${qty} × ${m.name} to encounter!`;
            setTimeout(() => { this.monsterNotification = ''; }, 3000);
        },

        addCustomCombatant() {
            if (!this.customForm.name.trim()) return;
            const roll = Math.floor(Math.random() * 20) + 1;
            const customAttack = {
                id: 'custom_strike_' + Date.now(),
                name: this.customForm.attack_name || 'Strike',
                bonus: parseInt(this.customForm.attack_bonus) || 0,
                damage: this.customForm.attack_damage || '1d6 HP',
                ap: 5,
                crit: '20/x2',
                type: 'melee',
                summary: (this.customForm.attack_name || 'Strike') + ' +' + (this.customForm.attack_bonus || 0) + ' (' + (this.customForm.attack_damage || '1d6 HP') + ', 5 AP)'
            };
            const customName = this.customForm.name.trim();
            const sb = this.buildDefaultStatblock(customName, this.customForm.type, this.customForm.level, this.customForm.hp_max, this.customForm.sp_max, this.customForm.pp_max, this.customForm.init_mod, this.customForm.deca, this.customForm.decp, customAttack.summary);
            const comb = {
                id: 'comb_' + Date.now() + '_' + Math.floor(Math.random() * 1000),
                name: customName,
                type: this.customForm.type,
                level: this.customForm.level,
                hp_max: this.customForm.hp_max,
                hp_curr: this.customForm.hp_max,
                sp_max: this.customForm.sp_max,
                sp_curr: this.customForm.sp_max,
                pp_max: this.customForm.pp_max,
                pp_curr: this.customForm.pp_max,
                ap_max: 10 + this.customForm.level,
                ap_curr: 10 + this.customForm.level,
                reactions: Math.max(1, Math.floor((10 + this.customForm.level) / 10)),
                reaction_used: false,
                init_mod: this.customForm.init_mod,
                init_roll: roll,
                init_total: roll + this.customForm.init_mod,
                deca: this.customForm.deca,
                decp: this.customForm.decp,
                dr: 0,
                mr: 0,
                fort: 10 + this.customForm.level,
                ref: 10 + this.customForm.level,
                will: 10 + this.customForm.level,
                speed: "30'",
                conditions: [],
                appearance: '',
                personality: '',
                history: '',
                connections: '',
                notes: '',
                attacks: [customAttack],
                main_attack: customAttack,
                statblock: sb,
            };
            this.combatants.push(comb);
            this.logEvent(`Added custom combatant <strong>${comb.name}</strong>`);
        },

        duplicateCombatant(c) {
            const dup = JSON.parse(JSON.stringify(c));
            dup.id = 'comb_' + Date.now() + '_' + Math.floor(Math.random() * 1000);
            dup.name = dup.name + ' (Copy)';
            if (dup.statblock) {
                dup.statblock.name = dup.name;
            }
            this.combatants.push(dup);
            this.logEvent(`Duplicated <strong>${c.name}</strong>`);
        },

        removeCombatant(id) {
            const idx = this.combatants.findIndex(c => c.id === id);
            if (idx !== -1) {
                const name = this.combatants[idx].name;
                this.combatants.splice(idx, 1);
                if (this.activeIndex >= this.combatants.length) {
                    this.activeIndex = Math.max(0, this.combatants.length - 1);
                }
                this.logEvent(`Removed <strong>${name}</strong> from encounter`);
            }
        },

        moveCombatant(idx, delta) {
            const list = this.sortedCombatants;
            const target = idx + delta;
            if (target < 0 || target >= list.length) return;
            
            // Swap initiative values
            let currInit = list[idx].init_total;
            let targetInit = list[target].init_total;
            if (currInit === targetInit) {
                if (delta < 0) {
                    currInit = targetInit + 1;
                } else {
                    currInit = targetInit - 1;
                }
                list[idx].init_total = currInit;
            } else {
                list[idx].init_total = targetInit;
                list[target].init_total = currInit;
            }
        },

        rollInitiative(c) {
            const roll = Math.floor(Math.random() * 20) + 1;
            c.init_roll = roll;
            c.init_total = roll + (c.init_mod || 0);
            this.logEvent(`<strong>${c.name}</strong> rolled initiative: ${roll} + ${c.init_mod} = <strong>${c.init_total}</strong>`);
        },

        rollAllInitiative() {
            this.combatants.forEach(c => {
                const roll = Math.floor(Math.random() * 20) + 1;
                c.init_roll = roll;
                c.init_total = roll + (c.init_mod || 0);
            });
            this.activeIndex = 0;
            this.logEvent('Rolled initiative for all combatants');
            this.scrollToActiveCombatant();
        },

        scrollToActiveCombatant() {
            this.$nextTick(() => {
                const active = this.activeCombatant;
                if (active) {
                    const el = document.getElementById('combatant-card-' + active.id);
                    if (el) {
                        el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                }
            });
        },

        nextTurn() {
            if (this.combatants.length === 0) return;
            this.activeIndex++;
            if (this.activeIndex >= this.sortedCombatants.length) {
                this.activeIndex = 0;
                this.round++;
                this.combatants.forEach(c => { c.reaction_used = false; });
                this.logEvent(`--- <strong>Started Round ${this.round}</strong> ---`);
            }
            const active = this.activeCombatant;
            if (active) {
                active.ap_curr = active.ap_max; // auto reset AP on turn start
                active.reaction_used = false; // auto reset reaction on turn start
                this.logEvent(`<strong>${active.name}</strong>'s turn (Round ${this.round})`);
            }
            this.scrollToActiveCombatant();
        },

        prevTurn() {
            if (this.combatants.length === 0) return;
            this.activeIndex--;
            if (this.activeIndex < 0) {
                this.round = Math.max(1, this.round - 1);
                this.activeIndex = this.sortedCombatants.length - 1;
            }
            const active = this.activeCombatant;
            if (active) {
                this.logEvent(`<strong>${active.name}</strong>'s turn (Round ${this.round})`);
            }
            this.scrollToActiveCombatant();
        },

        resetCombat() {
            this.round = 1;
            this.activeIndex = 0;
            this.combatants.forEach(c => {
                c.hp_curr = c.hp_max;
                c.sp_curr = c.sp_max;
                c.pp_curr = c.pp_max;
                c.ap_curr = c.ap_max;
                c.conditions = [];
            });
            this.logEvent('Combat reset to Round 1');
        },

        openEndEncounterModal() {
            let xp = 300;
            let silver = 100;
            let resolutionNotes = '';
            let rawItems = [];

            if (this.selectedEncounterId) {
                const enc = this.allEncounters.find(e => e.id == this.selectedEncounterId);
                if (enc) {
                    if (enc.xp_award && enc.xp_award > 0) {
                        xp = enc.xp_award;
                    } else if (enc.encounter_level) {
                        xp = Math.round(enc.encounter_level * 300);
                    }
                    if (enc.treasure_rewards) {
                        let tr = enc.treasure_rewards;
                        if (typeof tr === 'string') {
                            try { tr = JSON.parse(tr); } catch(e) {}
                        }
                        if (typeof tr === 'object' && tr && !Array.isArray(tr)) {
                            if (tr.coins_sp !== undefined && tr.coins_sp !== null && tr.coins_sp !== '') {
                                silver = parseInt(tr.coins_sp, 10) || 0;
                            }
                            if (Array.isArray(tr.items)) {
                                rawItems = tr.items;
                            }
                        } else if (Array.isArray(tr)) {
                            rawItems = tr;
                        }
                    }
                    if (enc.resolution_notes) {
                        resolutionNotes = enc.resolution_notes;
                    }
                }
            } else {
                // Calculate from combatants in tracker
                const foeSumLvl = this.foeCombatants.reduce((sum, f) => sum + (f.level || 1), 0);
                if (foeSumLvl > 0) {
                    xp = Math.round(foeSumLvl * 300);
                }
            }

            if (!this.selectedEncounterId) {
                silver = Math.max(50, Math.round(xp / 3));
            }

            const cleanedItems = (rawItems || []).filter(it => {
                if (!it) return false;
                if (typeof it === 'string') return it.trim().length > 0;
                const name = (it.name || it.Item || '').toString().trim();
                const val = it.value !== undefined ? it.value : (it.unit_price || 0);
                return name.length > 0 || val > 0;
            }).map(it => {
                if (typeof it === 'string') {
                    return { name: it, value: 0, weight: 1 };
                }
                return {
                    name: (it.name || it.Item || 'Unnamed Item').toString(),
                    value: it.value !== undefined ? it.value : (it.unit_price || 0),
                    weight: it.weight !== undefined ? it.weight : (it.unit_weight !== undefined ? it.unit_weight : 1)
                };
            });

            this.endSummary = {
                xp_award: xp,
                silver_award: silver,
                resolution_notes: resolutionNotes,
                items: cleanedItems
            };

            this.showEndEncounterModal = true;
        },

        async completeEncounterAndReturn() {
            this.isEndingEncounter = true;
            try {
                if (this.selectedCampaignId && this.selectedEncounterId) {
                    await fetch(`/utilities/campaign/${this.selectedCampaignId}/encounters/${this.selectedEncounterId}/update`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({
                            status: 'completed',
                            resolution_notes: this.endSummary.resolution_notes
                        })
                    });
                }
                const dest = this.selectedCampaignId 
                    ? `{{ route('utilities.campaign', [], false) }}?campaign=${this.selectedCampaignId}&tab=adventures`
                    : `{{ route('utilities.campaign', [], false) }}`;
                window.location.href = dest;
            } catch (e) {
                console.error(e);
                window.rolToast('Error completing encounter: ' + e.message, 'error');
                this.isEndingEncounter = false;
            }
        },

        async completeEncounterAndGrant() {
            this.isEndingEncounter = true;
            try {
                if (this.selectedCampaignId && this.selectedEncounterId) {
                    await fetch(`/utilities/campaign/${this.selectedCampaignId}/encounters/${this.selectedEncounterId}/update`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({
                            status: 'completed',
                            resolution_notes: this.endSummary.resolution_notes
                        })
                    });
                }
                const campParam = this.selectedCampaignId ? `&campaign=${this.selectedCampaignId}` : '';
                const encParam = this.selectedEncounterId ? `&encounter_id=${this.selectedEncounterId}` : '';
                const dest = `{{ route('utilities.campaign', [], false) }}?tab=vault&grant=1&xp=${this.endSummary.xp_award}&sp=${this.endSummary.silver_award}${campParam}${encParam}`;
                window.location.href = dest;
            } catch (e) {
                console.error(e);
                window.rolToast('Error completing encounter: ' + e.message, 'error');
                this.isEndingEncounter = false;
            }
        },

        buildDefaultStatblock(name, type, level, hp_max, sp_max, pp_max, init_mod, deca, decp, attackSummary) {
            level = parseInt(level) || 1;
            init_mod = parseInt(init_mod) || 0;
            return {
                header_line: `${name} - Lvl ${level} ${type.toUpperCase()}`,
                name: name,
                gender_str: '',
                race_str: type.toUpperCase(),
                class_str: 'Lvl ' + level,
                alignment: 'TN',
                size_abbr: 'M',
                size_name: 'Medium',
                type_subtype: type,
                cl: level,
                xp: 0,
                init_str: (init_mod >= 0 ? '+' : '') + init_mod,
                init_mod: init_mod,
                ap: 10 + level,
                reactions: Math.max(1, Math.floor((10 + level) / 10)),
                spd_str: "30'",
                perc: 10,
                senses_str: '',
                lang_str: 'Common',
                abilities: {
                    Str: { score: 10, mod: 0, mod_str: '+0' },
                    Con: { score: 10, mod: 0, mod_str: '+0' },
                    Dex: { score: 10, mod: 0, mod_str: '+0' },
                    Int: { score: 10, mod: 0, mod_str: '+0' },
                    Wis: { score: 10, mod: 0, mod_str: '+0' },
                    Cha: { score: 10, mod: 0, mod_str: '+0' },
                },
                mob_str: '',
                crit_score: '+20',
                deca: parseInt(deca) || 11,
                decp: parseInt(decp) || 11,
                dr: 0,
                mr: 0,
                fort: 10 + level,
                ref: 10 + level,
                will: 10 + level,
                hp: parseInt(hp_max) || 20,
                sp: parseInt(sp_max) || 0,
                pp: parseInt(pp_max) || 0,
                spec_def_str: '',
                spec_att_str: '',
                spec_abil_str: '',
                skills: [],
                skills_str: '',
                spells: [],
                spells_str: '',
                possessions_str: '',
                possessions_count: 0,
                ec: 0,
                ep: 0,
                attack_lines: attackSummary ? [attackSummary] : [],
            };
        },

        setActiveCombatant(idx) {
            if (idx >= 0 && idx < this.sortedCombatants.length) {
                this.activeIndex = idx;
                const active = this.activeCombatant;
                if (active) {
                    this.logEvent(`Set <strong>${active.name}</strong> as active combatant`);
                }
            }
        },

        resetHp(c) {
            c.hp_curr = c.hp_max;
            if (Array.isArray(c.conditions)) {
                c.conditions = c.conditions.filter(cond => cond !== 'Dead' && cond !== 'Dying');
            }
            this.logEvent(`<strong>${c.name}</strong> HP reset to full (${c.hp_max}/${c.hp_max})`);
        },

        resetSp(c) {
            c.sp_curr = c.sp_max;
            this.logEvent(`<strong>${c.name}</strong> SP reset to full (${c.sp_max}/${c.sp_max})`);
        },

        resetPp(c) {
            c.pp_curr = c.pp_max;
            this.logEvent(`<strong>${c.name}</strong> PP reset to full (${c.pp_max}/${c.pp_max})`);
        },

        resetAp(c) {
            c.ap_curr = c.ap_max;
            c.reaction_used = false;
            this.logEvent(`<strong>${c.name}</strong> AP reset to full (${c.ap_max}/${c.ap_max})`);
        },

        rollOpenEndedD20(bonus = 0, threatMin = 20) {
            bonus = parseInt(bonus) || 0;
            threatMin = parseInt(threatMin) || 20;

            let r = Math.floor(Math.random() * 20) + 1;
            let d20Total = r;
            let rollType = 'normal';
            let rollBreakdown = String(r);

            if (r >= threatMin) {
                rollType = 'explode_up';
                let rolls = [r];
                let sum = r;
                let limit = 20;
                while (r >= threatMin && --limit > 0) {
                    r = Math.floor(Math.random() * 20) + 1;
                    rolls.push(r);
                    sum += r;
                }
                d20Total = sum;
                rollBreakdown = '[' + rolls.slice(0, -1).join('!+') + '!+' + rolls[rolls.length - 1] + '=' + sum + ']';
            } else if (r === 1) {
                rollType = 'explode_down';
                let onesCount = 1;
                let limit = 20;
                while (--limit > 0) {
                    r = Math.floor(Math.random() * 20) + 1;
                    if (r === 1) {
                        onesCount++;
                    } else {
                        break;
                    }
                }
                d20Total = r - (onesCount * 20);
                rollBreakdown = '[' + '1!'.repeat(onesCount) + '->' + r + '-' + (onesCount * 20) + '=' + d20Total + ']';
            }

            const total = d20Total + bonus;
            let hitTag = '';
            if (rollType === 'explode_up') {
                hitTag = ` <span class="text-amber-600 font-black">[💥 CRIT! ${rollBreakdown}]</span>`;
            } else if (rollType === 'explode_down') {
                hitTag = ` <span class="text-rose-600 font-black">[💀 FUMBLE! ${rollBreakdown}]</span>`;
            } else {
                hitTag = ` <span class="font-mono text-slate-500 text-[10px]">(d20: ${d20Total})</span>`;
            }

            return { total, breakdown: rollBreakdown, hitTag, rollType, d20Total };
        },

        rollAbilityCheck(c, abilityName, mod) {
            const bonus = parseInt(mod) || 0;
            const { total, breakdown, hitTag } = this.rollOpenEndedD20(bonus);
            this.logEvent(`🎲 <strong>${c.name}</strong> rolls <strong>${abilityName} Check</strong>: ${breakdown} + ${bonus} = <strong>${total}</strong>${hitTag}`);
            this.latestRollResult = {
                expr: `${c.name} - ${abilityName} Check`,
                result: `${total} (${breakdown})`
            };
        },

        rollSave(c, saveName, bonusVal) {
            const bonus = parseInt(bonusVal) || 0;
            const { total, breakdown, hitTag } = this.rollOpenEndedD20(bonus);
            this.logEvent(`🛡️ <strong>${c.name}</strong> rolls <strong>${saveName} Save</strong>: ${breakdown} + ${bonus} = <strong>${total}</strong>${hitTag}`);
            this.latestRollResult = {
                expr: `${c.name} - ${saveName} Save`,
                result: `${total} (${breakdown})`
            };
        },

        rollPerception(c) {
            const bonus = parseInt(c.statblock?.perc ?? c.wis_mod ?? 0) || 0;
            const { total, breakdown, hitTag } = this.rollOpenEndedD20(bonus);
            this.logEvent(`👁️ <strong>${c.name}</strong> rolls <strong>Perception Check</strong>: ${breakdown} + ${bonus} = <strong>${total}</strong>${hitTag}`);
            this.latestRollResult = {
                expr: `${c.name} - Perception`,
                result: `${total} (${breakdown})`
            };
        },

        rollSkillCheck(c, skillName, level) {
            const bonus = parseInt(level) || 0;
            const { total, breakdown, hitTag } = this.rollOpenEndedD20(bonus);
            this.logEvent(`📜 <strong>${c.name}</strong> rolls <strong>${skillName} Check</strong>: ${breakdown} + ${bonus} = <strong>${total}</strong>${hitTag}`);
            this.latestRollResult = {
                expr: `${c.name} - ${skillName}`,
                result: `${total} (${breakdown})`
            };
        },

        applyHpDelta(c, delta) {
            c.hp_curr += delta;
            this.logEvent(`<strong>${c.name}</strong> ${delta < 0 ? 'lost ' + Math.abs(delta) : 'healed ' + delta} HP (Now: ${c.hp_curr}/${c.hp_max})`);
            if (!Array.isArray(c.conditions)) {
                c.conditions = [];
            }
            if (c.hp_curr <= -10) {
                if (!c.conditions.includes('Dead')) {
                    c.conditions.push('Dead');
                }
                c.conditions = c.conditions.filter(cond => cond !== 'Dying');
            } else if (c.hp_curr <= 0) {
                if (!c.conditions.includes('Dying')) {
                    c.conditions.push('Dying');
                }
                c.conditions = c.conditions.filter(cond => cond !== 'Dead');
            } else {
                c.conditions = c.conditions.filter(cond => cond !== 'Dead' && cond !== 'Dying');
            }
        },

        rollAttack(combatant, attack) {
            if (!attack) return;

            // 1. Determine threat range from attack.crit (e.g. '18-20/x2', '19-20', '20/x2')
            let threatMin = 20;
            if (attack.crit) {
                const critMatch = String(attack.crit).match(/(\d+)\s*-\s*20/i);
                if (critMatch) {
                    threatMin = parseInt(critMatch[1], 10);
                }
            }

            // 2. Open-ended d20! roll with threat range
            let r = Math.floor(Math.random() * 20) + 1;
            let d20Total = r;
            let rollType = 'normal';
            let rollBreakdown = String(r);

            if (r >= threatMin) {
                // Upward explosion!
                rollType = 'explode_up';
                let rolls = [r];
                let sum = r;
                let limit = 20;
                while (r >= threatMin && --limit > 0) {
                    r = Math.floor(Math.random() * 20) + 1;
                    rolls.push(r);
                    sum += r;
                }
                d20Total = sum;
                rollBreakdown = '[' + rolls.slice(0, -1).join('!+') + '!+' + rolls[rolls.length - 1] + '=' + sum + ']';
            } else if (r === 1) {
                // Downward fumble / implode!
                rollType = 'explode_down';
                let rolls = [1];
                let onesCount = 1;
                let limit = 20;
                while (--limit > 0) {
                    r = Math.floor(Math.random() * 20) + 1;
                    rolls.push(r);
                    if (r === 1) {
                        onesCount++;
                    } else {
                        break;
                    }
                }
                d20Total = r - (onesCount * 20);
                rollBreakdown = '[' + '1!'.repeat(onesCount) + '->' + r + '-' + (onesCount * 20) + '=' + d20Total + ']';
            }

            const bonus = parseInt(attack.bonus) || 0;
            const attackTotal = d20Total + bonus;

            let hitTag = '';
            if (rollType === 'explode_up') {
                hitTag = ` <span class="text-amber-600 font-black">[💥 EXPLODING CRIT! ${rollBreakdown}]</span>`;
            } else if (rollType === 'explode_down') {
                hitTag = ` <span class="text-rose-600 font-black">[💀 IMPLODING FUMBLE! ${rollBreakdown}]</span>`;
            } else {
                hitTag = ` <span class="font-mono text-slate-500 text-[10px]">(d20: ${d20Total})</span>`;
            }

            // 3. Roll damage expression (supports "d6+4 P HP", "1d8+3", "2d6-1", "d4", "5", etc.)
            let dmgFormula = (attack.damage || '1d6').trim();
            const exprMatch = dmgFormula.match(/^\s*([+-]?\s*\d*(?:d\d+|\d+)(?:\s*[+-]\s*\d*(?:d\d+|\d+))*)/i);
            const formulaToRoll = exprMatch ? exprMatch[1] : dmgFormula;

            let totalDmg = 0;
            let matched = false;
            const termRegex = /([+-]?)\s*(?:(\d*)d(\d+)|(\d+))/gi;
            let term;
            while ((term = termRegex.exec(formulaToRoll)) !== null) {
                matched = true;
                const sign = term[1] === '-' ? -1 : 1;
                if (term[3] !== undefined) {
                    // Dice roll term (e.g. d6, 2d8)
                    const count = term[2] ? parseInt(term[2], 10) : 1;
                    const sides = parseInt(term[3], 10);
                    let sum = 0;
                    for (let i = 0; i < count; i++) {
                        sum += Math.floor(Math.random() * sides) + 1;
                    }
                    totalDmg += sign * sum;
                } else if (term[4] !== undefined) {
                    // Constant modifier (e.g. +4, -1)
                    totalDmg += sign * parseInt(term[4], 10);
                }
            }
            if (!matched) {
                totalDmg = Math.floor(Math.random() * 6) + 1;
            }
            totalDmg = Math.max(1, totalDmg);

            // 4. Deduct AP
            const apCost = parseInt(attack.ap) || 0;
            if (apCost > 0 && combatant.ap_curr >= apCost) {
                combatant.ap_curr -= apCost;
            }

            const hitMsg = `⚔️ <strong>${combatant.name}</strong> attacks with <strong>${attack.name}</strong>: ${rollBreakdown} + ${bonus} = <strong>${attackTotal} to hit</strong>${hitTag} &bull; Damage: <strong>${totalDmg}</strong> (${attack.damage}, ${apCost} AP)`;
            this.logEvent(hitMsg);

            this.latestRollResult = {
                expr: `${combatant.name} - ${attack.name}`,
                result: `Hit: ${attackTotal} (${rollBreakdown}) | Dmg: ${totalDmg}`
            };
        },

        addCondition(c, condName) {
            if (!c.conditions.includes(condName)) {
                c.conditions.push(condName);
                this.logEvent(`<strong>${c.name}</strong> gained condition: <strong>${condName}</strong>`);
            }
        },

        removeCondition(c, cIdx) {
            const condName = c.conditions[cIdx];
            c.conditions.splice(cIdx, 1);
            this.logEvent(`<strong>${c.name}</strong> recovered from: <strong>${condName}</strong>`);
        },

        rollDiceFormula(formula) {
            if (!formula || !formula.trim()) return;
            fetch('{{ route("api.calculator.evaluate", [], false) }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ expression: formula })
            })
            .then(res => res.json())
            .then(data => {
                this.latestRollResult = { expr: formula, result: data.result };
                this.logEvent(`Dice Roll [${formula}]: <strong>${data.result}</strong>`);
            })
            .catch(() => {
                // Client side fallback for exploding dice or standard dice
                if (formula.toLowerCase() === '1d20!' || formula.toLowerCase() === 'd20!') {
                    let r = Math.floor(Math.random() * 20) + 1;
                    let sum = r;
                    let rolls = [r];
                    if (r === 20) {
                        while (r === 20 && rolls.length < 10) {
                            r = Math.floor(Math.random() * 20) + 1;
                            rolls.push(r);
                            sum += r;
                        }
                    }
                    const resStr = `${sum} (${rolls.join('!+')})`;
                    this.latestRollResult = { expr: formula, result: resStr };
                    this.logEvent(`Dice Roll [${formula}]: <strong>${resStr}</strong>`);
                    return;
                }
                const match = formula.match(/^(\d+)?d(\d+)(?:([+-])(\d+))?$/i);
                if (match) {
                    const count = parseInt(match[1] || 1);
                    const sides = parseInt(match[2]);
                    const op = match[3];
                    const mod = parseInt(match[4] || 0);
                    let sum = 0;
                    for (let i = 0; i < count; i++) sum += Math.floor(Math.random() * sides) + 1;
                    if (op === '+') sum += mod;
                    if (op === '-') sum -= mod;
                    this.latestRollResult = { expr: formula, result: sum };
                    this.logEvent(`Dice Roll [${formula}]: <strong>${sum}</strong>`);
                }
            });
        },

        getCombatantUrl(c) {
            if (!c) return null;
            if (c.type === 'pc' || c.type === 'npc') {
                if (c.db_id) {
                    return `/utilities/charview/${c.db_id}`;
                }
                return null;
            }
            // Monster
            const rawName = c.creature_name || c.base_name || c.name || '';
            const cleanName = rawName.replace(/\s+#?\d+$/, '').trim();
            if (cleanName) {
                return `/reference/creatures/${encodeURIComponent(cleanName)}`;
            }
            return null;
        },

        evaluateDiceFormula(formula) {
            if (!formula) return Math.floor(Math.random() * 6) + 1;
            const exprMatch = String(formula).match(/^\s*([+-]?\s*\d*(?:d\d+|\d+)(?:\s*[+-]\s*\d*(?:d\d+|\d+))*)/i);
            const formulaToRoll = exprMatch ? exprMatch[1] : formula;
            let total = 0;
            let matched = false;
            const termRegex = /([+-]?)\s*(?:(\d*)d(\d+)|(\d+))/gi;
            let term;
            while ((term = termRegex.exec(formulaToRoll)) !== null) {
                matched = true;
                const sign = term[1] === '-' ? -1 : 1;
                if (term[3] !== undefined) {
                    const count = term[2] ? parseInt(term[2], 10) : 1;
                    const sides = parseInt(term[3], 10);
                    let sum = 0;
                    for (let i = 0; i < count; i++) {
                        sum += Math.floor(Math.random() * sides) + 1;
                    }
                    total += sign * sum;
                } else if (term[4] !== undefined) {
                    total += sign * parseInt(term[4], 10);
                }
            }
            return matched ? Math.max(1, total) : (Math.floor(Math.random() * 6) + 1);
        },

        triggerTrap(trap, trapIdx) {
            if (!trap) return;
            const name = trap.name || ('Trap #' + ((trapIdx || 0) + 1));
            trap.is_triggered = true;

            const atkOrSave = trap.attack_or_save || '';
            const attackMatch = atkOrSave.match(/(?:attack\s*)?([+-]\d+)/i);
            const saveMatch = atkOrSave.match(/(reflex|fortitude|fort|will)\s*(?:save)?\s*(?:dc)?\s*(\d+)/i);

            let eventDetail = '';
            if (attackMatch) {
                const bonus = parseInt(attackMatch[1], 10);
                const r = Math.floor(Math.random() * 20) + 1;
                const total = r + bonus;
                eventDetail = `Attack: [d20: ${r}] + ${bonus} = <strong>${total} vs DeCa</strong>`;
                this.latestRollResult = {
                    expr: `${name} Attack`,
                    result: `${total} (d20: ${r} + ${bonus})`
                };
            } else if (saveMatch) {
                const saveType = saveMatch[1].toUpperCase();
                const dc = saveMatch[2];
                eventDetail = `Requires <strong>${saveType} Save DC ${dc}</strong>`;
                this.latestRollResult = {
                    expr: `${name} Save`,
                    result: `${saveType} DC ${dc}`
                };
            } else if (atkOrSave) {
                eventDetail = `Check / Save: <strong>${atkOrSave}</strong>`;
                this.latestRollResult = {
                    expr: `${name}`,
                    result: `${atkOrSave}`
                };
            }

            let dmgText = '';
            if (trap.damage_effect) {
                const dmg = this.evaluateDiceFormula(trap.damage_effect);
                dmgText = ` &bull; Damage: <strong>${dmg}</strong> (${trap.damage_effect})`;
                if (this.latestRollResult && attackMatch) {
                    this.latestRollResult.result += ` | Dmg: ${dmg}`;
                } else if (!attackMatch && !saveMatch) {
                    this.latestRollResult = {
                        expr: `${name} Damage`,
                        result: `${dmg} (${trap.damage_effect})`
                    };
                }
            }

            this.logEvent(`⚠️ <strong>TRAP TRIGGERED: ${name}</strong>! ${eventDetail}${dmgText}`);
        },

        rollTrapDamage(trap) {
            if (!trap || !trap.damage_effect) return;
            const name = trap.name || 'Trap';
            const dmg = this.evaluateDiceFormula(trap.damage_effect);
            this.latestRollResult = {
                expr: `${name} Damage`,
                result: `${dmg} (${trap.damage_effect})`
            };
            this.logEvent(`💥 <strong>${name}</strong> rolled damage: <strong>${dmg}</strong> (${trap.damage_effect})`);
        },

        toggleTrapDisarm(trap) {
            trap.is_disabled = !trap.is_disabled;
            if (trap.is_disabled) {
                trap.is_triggered = false;
                this.logEvent(`🛡️ <strong>${trap.name || 'Trap'}</strong> was disabled/disarmed (DC ${trap.disable_dc || trap.search_dc || 15})`);
            } else {
                this.logEvent(`⚙️ <strong>${trap.name || 'Trap'}</strong> was re-armed/activated`);
            }
        },

        sanitizeLogHtml(raw) {
            const str = String(raw ?? '');
            const parser = new DOMParser();
            const doc = parser.parseFromString('<div>' + str + '</div>', 'text/html');
            const allowedTags = new Set(['STRONG', 'B', 'EM', 'I', 'BR', 'SPAN', 'CODE']);
            const walk = (node) => {
                let out = '';
                node.childNodes.forEach(child => {
                    if (child.nodeType === Node.TEXT_NODE) {
                        out += child.textContent
                            .replace(/&/g, '&amp;')
                            .replace(/</g, '&lt;')
                            .replace(/>/g, '&gt;')
                            .replace(/"/g, '&quot;');
                    } else if (child.nodeType === Node.ELEMENT_NODE) {
                        const tag = child.tagName.toUpperCase();
                        if (tag === 'BR') {
                            out += '<br/>';
                        } else if (allowedTags.has(tag)) {
                            const cls = child.getAttribute('class');
                            const safeCls = cls ? ' class="' + cls.replace(/[^a-zA-Z0-9_\-\s:\/\[\]]/g, '') + '"' : '';
                            const lower = tag.toLowerCase();
                            out += `<${lower}${safeCls}>${walk(child)}</${lower}>`;
                        } else {
                            out += walk(child);
                        }
                    }
                });
                return out;
            };
            return walk(doc.body.firstChild || doc.body);
        },

        logEvent(msg) {
            const time = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
            this.eventLog.unshift({ time, msg: this.sanitizeLogHtml(msg) });
            if (this.eventLog.length > 50) this.eventLog.pop();
        }
    };
}
</script>
@endsection
