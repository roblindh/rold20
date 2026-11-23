@extends('layouts.app', ['title' => 'Character Sheet Viewer', 'hideFooter' => true])

@section('content')
<div class="space-y-6" x-data="characterViewerApp()">
    <!-- Page Header & Character Switcher -->
    <div class="no-print flex flex-col md:flex-row md:items-center justify-between border-b border-amber-900/15 pb-2 gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold font-serif text-slate-900 flex items-center gap-2">
                <span>📜</span> Character Sheet Viewer
            </h1>
            <p class="text-stone-600 text-xs mt-0.5">Official classic character statistics, combat parameters, dual-ability defenses, skills, equipment, and lore.</p>
        </div>

        <!-- Character Selector Dropdown -->
        <div class="flex items-center gap-2 shrink-0">
            @auth
                @if(isset($myCharacters) && $myCharacters->isNotEmpty())
                    <span class="text-xs bg-amber-900/10 text-amber-950 font-bold px-2.5 py-0.5 rounded-full border border-amber-800/30">
                        🧙‍♂️ {{ $myCharacters->count() }} Mine
                    </span>
                @endif
            @endauth
            <select onchange="if (this.value) window.location.href = '{{ route('utilities.charview', [], false) }}/' + this.value" 
                    class="select-rol text-xs py-1 max-w-[220px] sm:max-w-xs truncate">
                <option value="">Select a Character...</option>
                @if(isset($myCharacters) && $myCharacters->isNotEmpty())
                    <optgroup label="My Characters">
                        @foreach($myCharacters as $c)
                            <option value="{{ $c->ID }}" {{ ($character && $character->ID == $c->ID) ? 'selected' : '' }}>
                                ⭐ {{ $c->Name }} ({{ number_format((int)($c->ExperiencePts ?? 0)) }} XP)
                            </option>
                        @endforeach
                    </optgroup>
                @endif
                <optgroup label="All Characters">
                    @foreach($allCharacters as $c)
                        <option value="{{ $c->ID }}" {{ ($character && $character->ID == $c->ID) ? 'selected' : '' }}>
                            {{ $c->Name }} ({{ number_format((int)($c->ExperiencePts ?? 0)) }} XP)
                        </option>
                    @endforeach
                </optgroup>
            </select>
        </div>
    </div>

    @if($character)
        @php
            $cfg = $activeConfig ?? (int)request('config', 0);
            $activeConfig = $cfg;
            $calc = $calculatedState ?? \App\Services\Entity\EntityEngine::calculate($character, $cfg);

            // --- 1. Base & Adjusted Ability Scores ---
            $baseStr = $calc['base_abilities']['Str'];
            $baseCon = $calc['base_abilities']['Con'];
            $baseDex = $calc['base_abilities']['Dex'];
            $baseInt = $calc['base_abilities']['Int'];
            $baseWis = $calc['base_abilities']['Wis'];
            $baseCha = $calc['base_abilities']['Cha'];

            $str = $calc['final_abilities']['Str'];
            $con = $calc['final_abilities']['Con'];
            $dex = $calc['final_abilities']['Dex'];
            $int = $calc['final_abilities']['Int'];
            $wis = $calc['final_abilities']['Wis'];
            $cha = $calc['final_abilities']['Cha'];

            $strMod = $calc['ability_modifiers']['Str'];
            $conMod = $calc['ability_modifiers']['Con'];
            $dexMod = $calc['ability_modifiers']['Dex'];
            $intMod = $calc['ability_modifiers']['Int'];
            $wisMod = $calc['ability_modifiers']['Wis'];
            $chaMod = $calc['ability_modifiers']['Cha'];

            // --- 2. Levels Breakdown ---
            $xp = (int)($character->ExperiencePts ?? 0);
            $totalLevel = $calc['heritage']['total_level'];
            $racialLevel = $calc['heritage']['racial_level'];
            $challengeLevel = $calc['heritage']['challenge_level'];

            $classSummary = [];
            $classIdsList = $calc['heritage']['class_ids'];
            if (!empty($classIdsList)) {
                $counts = array_count_values($classIdsList);
                foreach ($counts as $cId => $count) {
                    $cName = $classesMap[$cId]->Name ?? "Class #$cId";
                    $classSummary[] = "$cName $count";
                }
            }
            $classesDisplayStr = !empty($classSummary) ? implode(', ', $classSummary) : ($racialLevel > 0 ? 'Racial Paragon' : 'None');
            $actualClassCount = count($classIdsList);
            $nextTargetLevel = $challengeLevel + 1;
            $nextLevelReqXp = \App\Services\Entity\EntityEngine::getXPRequiredForLevel($nextTargetLevel);
            $canLevelUp = \App\Services\Entity\EntityEngine::canLevelUp($xp, $challengeLevel);

            // --- 3. Speed, Size & Senses ---
            $initMod = $calc['defenses']['init_mod'];
            $actionPoints = $calc['actions']['ap'];
            $reactions = $calc['actions']['reactions'];
            $movementPoints = $calc['speeds']['ground'];
            $groundSpeed = $calc['speeds']['ground'];

            $speedDisplay = $calc['speeds']['display'] ?? ($groundSpeed . "' Ground");

            $sizeStr = $calc['heritage']['size_name'] . ' (' . ($sizesMap[$calc['heritage']['size_id']]->Abbreviation ?? 'M') . ')';
            $spacingStr = $calc['heritage']['space'];
            $reachStr = $calc['heritage']['reach'];

            $bodyTypeObj = $bodyTypesMap[$calc['heritage']['body_type_id'] ?? 1] ?? null;
            $bodyTypeStr = $bodyTypeObj ? $bodyTypeObj->Description : 'Biped';

            // --- 4. Dual-Ability Defenses ---
            $dr = $calc['defenses']['dr'];
            $mr = $calc['defenses']['mr'];
            $decPassive = $calc['defenses']['dec_passive'];
            $decActive = $calc['defenses']['dec_active'];
            $critRes = $calc['defenses']['crit_res'];
            $critScore = $calc['defenses']['crit_score'] ?? ($critRes + 20);

            $fort = $calc['defenses']['fort'];
            $ref = $calc['defenses']['ref'];
            $will = $calc['defenses']['will'];

            // --- 5. Health Pools ---
            $hp = $calc['health']['hp']['total'];
            $hpCurrent = $calc['health']['hp']['current'];
            $sp = $calc['health']['sp']['total'];
            $spCurrent = $calc['health']['sp']['current'];
            $pp = $calc['health']['pp']['total'];
            $ppCurrent = $calc['health']['pp']['current'];
            $activeConditions = $calc['health']['conditions'];

            // Resistances string
            $activeResistances = [];
            if (!empty($calc['defenses']['piercing_resistance'])) {
                $activeResistances[] = "Piercing Res (½)";
            }
            foreach ($calc['defenses']['resistances'] as $resType => $resVal) {
                if ($resVal >= 999) {
                    $activeResistances[] = "{$resType} Imm";
                } elseif ($resVal > 0) {
                    $activeResistances[] = "{$resType} Res {$resVal}";
                }
            }
            $resistancesDisplayStr = !empty($activeResistances) ? implode(', ', $activeResistances) : 'None';

            // --- 6. Parse Skills ---
            $skillsList = [];
            if (!empty($character->Skills)) {
                $rawSkills = $character->Skills;
                if (str_starts_with($rawSkills, '{')) {
                    $jsonSkills = json_decode($rawSkills, true) ?? [];
                    if (isset($jsonSkills['BackgroundRates']) && is_array($jsonSkills['BackgroundRates'])) {
                        $bgLvl = $racialLevel + 1;
                        foreach ($jsonSkills['BackgroundRates'] as $sId => $r) {
                            $skillsList[(int)$sId] = ($skillsList[(int)$sId] ?? 0) + ((float)$r * $bgLvl);
                        }
                    }
                    if (isset($jsonSkills['LevelSkills']) && is_array($jsonSkills['LevelSkills'])) {
                        foreach ($jsonSkills['LevelSkills'] as $lvlAlloc) {
                            if (is_array($lvlAlloc)) {
                                foreach ($lvlAlloc as $sId => $r) {
                                    $skillsList[(int)$sId] = ($skillsList[(int)$sId] ?? 0) + (float)$r;
                                }
                            }
                        }
                    }
                } else {
                    $pairs = explode(';', $rawSkills);
                    foreach ($pairs as $pair) {
                        if (str_contains($pair, '=')) {
                            [$sId, $rank] = explode('=', $pair, 2);
                            $skillsList[(int)$sId] = (float)$rank;
                        }
                    }
                }
            }
            $skillsList = $calc['skills'] ?? $skillsList;

            // --- Build Earlier Levels for Skill Points Copying in Level Up ---
            $earlierLevelsList = [];
            $jsonSkillsObj = (!empty($character->Skills) && str_starts_with($character->Skills, '{'))
                ? (json_decode($character->Skills, true) ?? [])
                : [];

            $skillAccessByClassId = [];
            if (isset($skillAccess)) {
                foreach ($skillAccess as $sa) {
                    $skillAccessByClassId[$sa->ClassID][$sa->SkillID] = (int)$sa->Prim;
                }
            }

            // 1. Background Class
            if (!empty($jsonSkillsObj['BackgroundRates']) && is_array($jsonSkillsObj['BackgroundRates'])) {
                $earlierLevelsList[] = [
                    'level' => 'bg',
                    'label' => 'Background Class (' . ($bgClass->Name ?? 'Background') . ')',
                    'allocations' => $jsonSkillsObj['BackgroundRates']
                ];
            } elseif ($bgClass && !empty($skillsList)) {
                $bgSkillAccess = $skillAccessByClassId[$bgClass->ID] ?? [];
                $bgAllocs = [];
                foreach ($skillsList as $sId => $r) {
                    if (isset($bgSkillAccess[$sId]) && (float)$r > 0) {
                        $isPrim = ($bgSkillAccess[$sId] === 1);
                        $bgAllocs[$sId] = min((float)$r, $isPrim ? 1.0 : 0.5);
                    }
                }
                if (!empty($bgAllocs)) {
                    $earlierLevelsList[] = [
                        'level' => 'bg',
                        'label' => 'Background Class (' . ($bgClass->Name ?? 'Background') . ')',
                        'allocations' => $bgAllocs
                    ];
                }
            }

            // 2. Class Levels
            if (!empty($classIdsList)) {
                foreach ($classIdsList as $idx => $cId) {
                    $lvlNum = $idx + 1;
                    $cName = isset($classesMap[$cId]) ? $classesMap[$cId]->Name : "Level $lvlNum";
                    $lvlAllocs = $jsonSkillsObj['LevelSkills'][$lvlNum] ?? null;

                    if (empty($lvlAllocs) && !empty($skillsList)) {
                        $classAccess = $skillAccessByClassId[$cId] ?? [];
                        $lvlAllocs = [];
                        foreach ($skillsList as $sId => $r) {
                            if (isset($classAccess[$sId]) && (float)$r > 0) {
                                $isPrim = ($classAccess[$sId] === 1);
                                $lvlAllocs[$sId] = min((float)$r, $isPrim ? 1.0 : 0.5);
                            }
                        }
                    }

                    if (!empty($lvlAllocs)) {
                        $earlierLevelsList[] = [
                            'level' => (int)$lvlNum,
                            'label' => "Level {$lvlNum} ({$cName})",
                            'allocations' => $lvlAllocs
                        ];
                    }
                }
            }

            // 3. Fallback / Current Trained Skills
            if (!empty($skillsList)) {
                $filteredSkills = array_filter($skillsList, fn($v) => (float)$v > 0);
                if (!empty($filteredSkills)) {
                    $earlierLevelsList[] = [
                        'level' => 'current',
                        'label' => 'Current Trained Skills',
                        'allocations' => $filteredSkills
                    ];
                }
            }

            // --- 7. Parse Specializations ---
            $specializationsList = [];
            if (!empty($character->Specializations)) {
                $rawSpecs = $character->Specializations;
                if (str_starts_with($rawSpecs, '{')) {
                    $jsonSpecs = json_decode($rawSpecs, true) ?? [];
                    foreach ($jsonSpecs as $specId => $rank) {
                        $specializationsList[(int)$specId] = (int)$rank;
                    }
                } elseif (str_starts_with($rawSpecs, '[')) {
                    $jsonSpecs = json_decode($rawSpecs, true) ?? [];
                    foreach ($jsonSpecs as $specId) {
                        $specializationsList[(int)$specId] = 1;
                    }
                } else {
                    $parts = explode(';', $rawSpecs);
                    foreach ($parts as $p) {
                        if (is_numeric($p)) {
                            $specializationsList[(int)$p] = 1;
                        }
                    }
                }
            }

            // --- 8. Parse Spells ---
            $spellsList = [];
            if (!empty($character->Spells)) {
                $rawSpells = $character->Spells;
                if (str_starts_with($rawSpells, '{')) {
                    $spellsList = json_decode($rawSpells, true) ?? [];
                }
            }

            // --- 9. Parse Equipment & Wealth ---
            $rawEquipmentList = \App\Services\Entity\EquipmentManager::decodeEquipment($character->Equipment ?? []);

            $seenUids = [];
            $equipmentList = [];
            foreach ($rawEquipmentList as $idx => $it) {
                if (!is_array($it)) continue;
                $it = \App\Services\Entity\EquipmentManager::enrichItemWithRefData($it);
                $rawUid = (string)($it['uid'] ?? $it['id'] ?? '');
                if (!empty($rawUid) && !is_numeric($rawUid) && !isset($seenUids[$rawUid])) {
                    $uid = $rawUid;
                } else {
                    $baseItemId = $it['item_id'] ?? $it['ID'] ?? '0';
                    $uid = 'item_' . $idx . '_' . $baseItemId . '_' . substr(md5((string)$idx . '_' . microtime()), 0, 6);
                }
                $seenUids[$uid] = true;
                $name = (string)($it['Name'] ?? $it['name'] ?? 'Item');
                $qty = max(1, (int)($it['Qty'] ?? $it['qty'] ?? 1));
                $unitPrice = (float)($it['unit_price'] ?? $it['value'] ?? $it['BaseValue'] ?? 0.0);
                $unitWeight = (float)($it['unit_weight'] ?? $it['weight'] ?? $it['BaseWeight'] ?? 0.0);
                if ($unitWeight > 0 && isset($it['weight']) && !isset($it['BaseWeight']) && $qty > 1) {
                    $unitWeight = round($unitWeight / $qty, 2);
                }
                $isStackable = \App\Services\Entity\EquipmentManager::isStackable($it);

                // Unbundle legacy packaged items (e.g. "Arrow, sheaf (20)" -> "Arrow, sheaf" with 20 qty)
                $bundle = \App\Services\Entity\EquipmentManager::parseBundleInfo($name);
                if ($bundle && $isStackable) {
                    $name = $bundle['base_name'];
                    $bCount = $bundle['bundle_size'];
                    $qty = $qty * $bCount;
                    $unitPrice = round($unitPrice / $bCount, 4);
                    $unitWeight = round($unitWeight / $bCount, 4);
                }

                $isContainer = !empty($it['IsContainer']) || !empty($it['is_container']) || \App\Services\Entity\EquipmentManager::isContainer($it);
                $defaultLoc = \App\Services\Entity\EquipmentManager::getDefaultLocation($it);
                $locs = $it['Locations'] ?? $it['locations'] ?? [];
                if (!is_array($locs)) $locs = [];
                $rawSingleLoc = $it['Location'] ?? $it['location'] ?? null;
                if ($rawSingleLoc !== null) {
                    if (is_numeric($rawSingleLoc)) {
                        $singleLoc = (int)$rawSingleLoc;
                    } elseif (is_string($rawSingleLoc)) {
                        $strLoc = strtolower(trim($rawSingleLoc));
                        if (in_array($strLoc, ['equipped', 'worn', 'wielded', '2'])) {
                            $singleLoc = 2;
                        } elseif (in_array($strLoc, ['stowed', 'stored', '0'])) {
                            $singleLoc = 0;
                        } else {
                            $singleLoc = 1;
                        }
                    } else {
                        $singleLoc = (int)$rawSingleLoc;
                    }
                } elseif (!empty($it['is_equipped']) || !empty($it['equipped']) || !empty($it['worn'])) {
                    $singleLoc = 2;
                } else {
                    $singleLoc = $defaultLoc;
                }

                $locations = [];
                for ($c = 0; $c < 5; $c++) {
                    $locations[$c] = isset($locs[$c]) ? (int)$locs[$c] : (isset($locs[(string)$c]) ? (int)$locs[(string)$c] : $singleLoc);
                }
                $containerId = $it['ContainerID'] ?? $it['container_id'] ?? null;
                if ($containerId === '' || $containerId === 'none') $containerId = null;

                $rawSlot = $it['Slot'] ?? $it['slot'] ?? null;
                if ($rawSlot === 'carried' || $rawSlot === 'none' || $rawSlot === 'stowed' || $rawSlot === '') {
                    $rawSlot = null;
                }

                $equipmentList[] = [
                    'uid' => $uid,
                    'id' => $uid,
                    'item_id' => !empty($it['item_id']) ? (int)$it['item_id'] : (!empty($it['ID']) ? (int)$it['ID'] : null),
                    'ID' => !empty($it['ID']) ? (int)$it['ID'] : (!empty($it['item_id']) ? (int)$it['item_id'] : null),
                    'name' => $name,
                    'Name' => $name,
                    'qty' => $qty,
                    'Qty' => $qty,
                    'unit_price' => $unitPrice,
                    'BaseValue' => $unitPrice,
                    'unit_weight' => $unitWeight,
                    'BaseWeight' => $unitWeight,
                    'weight' => $unitWeight * $qty,
                    'location' => $locations[$cfg] ?? $defaultLoc,
                    'Location' => $locations[$cfg] ?? $defaultLoc,
                    'locations' => $locations,
                    'Locations' => $locations,
                    'container_id' => $containerId,
                    'ContainerID' => $containerId,
                    'is_container' => $isContainer,
                    'IsContainer' => $isContainer,
                    'is_stackable' => $isStackable,
                    'item_type_id' => $it['ItemTypeID'] ?? $it['item_type_id'] ?? $it['Type'] ?? null,
                    'subtype' => $it['Subtype'] ?? $it['subtype'] ?? null,
                    'traits' => $it['Traits'] ?? $it['traits'] ?? '',
                    'Traits' => $it['Traits'] ?? $it['traits'] ?? '',
                    'description' => $it['Description'] ?? $it['description'] ?? '',
                    'Description' => $it['Description'] ?? $it['description'] ?? '',
                    'SubtypeName' => $it['SubtypeName'] ?? $it['subtype_name'] ?? '',
                    'subtype_name' => $it['SubtypeName'] ?? $it['subtype_name'] ?? '',
                    'BaseMaterial' => $it['BaseMaterial'] ?? $it['material'] ?? '',
                    'material' => $it['BaseMaterial'] ?? $it['material'] ?? '',
                    'dr' => $it['DR'] ?? $it['dr'] ?? '0',
                    'mods' => $it['Mods'] ?? $it['mods'] ?? '',
                    'Mods' => $it['Mods'] ?? $it['mods'] ?? '',
                    'config' => $it['Config'] ?? $it['config'] ?? $it['config_string'] ?? '',
                    'appearance' => trim((string)($it['appearance'] ?? $it['Appearance'] ?? '')),
                    'Appearance' => trim((string)($it['appearance'] ?? $it['Appearance'] ?? '')),
                    'history' => trim((string)($it['history'] ?? $it['History'] ?? '')),
                    'History' => trim((string)($it['history'] ?? $it['History'] ?? '')),
                    'slot' => $it['Slot'] ?? $it['slot'] ?? null,
                    'slots' => $it['Slots'] ?? $it['slots'] ?? null,
                    'ec_mod' => $it['ECMod'] ?? $it['ec_mod'] ?? null,
                    'ECMod' => $it['ECMod'] ?? $it['ec_mod'] ?? null,
                ];
            }
            $rawCoins = $character->Coins ?? null;
            $wallet = \App\Services\ItemGeneration\CurrencyService::parseWallet($rawCoins, (int)($character->Wealth ?? 0));
            $wealth = (int)round(\App\Services\ItemGeneration\CurrencyService::coinsToSp($wallet));
            $coinWeight = $calc['equipment']['coin_weight'] ?? \App\Services\ItemGeneration\CurrencyService::calculateCoinWeight($wallet);
            $rawCoinWeight = $calc['equipment']['raw_coin_weight'] ?? \App\Services\ItemGeneration\CurrencyService::calculateCoinWeight($wallet);
            $formattedCoins = \App\Services\ItemGeneration\CurrencyService::formatCoins($wallet);

            // --- 10. Physical & Social Attributes ---
            $isFemale = $character->Gender == 2 || $character->Gender === 'Female';
            $physAge = (int)$calc['heritage']['physical_age'];
            $mentAge = (int)$calc['heritage']['mental_age'];
            $physAgeCat = match($calc['heritage']['physical_age_cat']) {
                1 => 'Child', 2 => 'Juvenile', 3 => 'Adult', 4 => 'Mature', 5 => 'Old', default => 'Venerable'
            };
            $mentAgeCat = match($calc['heritage']['mental_age_cat']) {
                1 => 'Child', 2 => 'Juvenile', 3 => 'Adult', 4 => 'Mature', 5 => 'Old', default => 'Venerable'
            };

            $avgHeight = ($isFemale && $race && $race->AvgLengthF) ? (float)$race->AvgLengthF : (($race && $race->AvgLengthM) ? (float)$race->AvgLengthM : 175);
            $avgWeight = ($isFemale && $race && $race->AvgMassF) ? (float)$race->AvgMassF : (($race && $race->AvgMassM) ? (float)$race->AvgMassM : 70);
            $calcHeight = !empty($character->HeightFactor) ? round($avgHeight * (float)$character->HeightFactor) : round($avgHeight);
            $calcWeight = !empty($character->WeightFactor) ? round($avgWeight * (float)$character->WeightFactor) : round($avgWeight);

            $religionObj = !empty($character->Religion) ? ($pantheonsMap[$character->Religion] ?? null) : null;
            $deityObj = !empty($character->Deity) ? ($deitiesMap[$character->Deity] ?? null) : null;

            $raceNameInformal = $race ? ($race->NameInformal ?: $race->Name) : 'Humanoid';
            $creatureSubtypeObj = ($race && !empty($race->CreatureType)) ? ($creatureSubtypes[$race->CreatureType] ?? null) : null;
            $creatureSubtypeStr = $creatureSubtypeObj ? $creatureSubtypeObj->Name : 'Humanoid';

            $templatesSummaryStr = 'None';
            if (isset($templates) && $templates->isNotEmpty()) {
                $templatesSummaryStr = $templates->map(fn($t) => $t->NameInformal ?: $t->Name)->join(', ');
            }

            $authUser = \Illuminate\Support\Facades\Auth::user();
            $canManageCharacter = $canManageCharacter ?? false;
            if (!$canManageCharacter && $authUser) {
                if ($authUser->isGM() || (isset($campaign) && $campaign && (int)$campaign->GameMaster === (int)$authUser->ID) || (isset($character) && $character && !empty($character->Player) && (int)$character->Player === (int)$authUser->ID)) {
                    $canManageCharacter = true;
                }
            } elseif (!$canManageCharacter && !$authUser) {
                if (isset($character) && empty($character->Player)) {
                    $canManageCharacter = true;
                }
            }
            $hasCompanionSkills = $hasCompanionSkills ?? ($companionSummary['has_any_companion_skill'] ?? (!empty($skillsList[162]) || !empty($skillsList[167]) || !empty($skillsList[171]) || !empty($skillsList[189])));
        @endphp

        <!-- Character Sheet Action Bar Plaque -->
        <div class="no-print charview-action-bar flex flex-wrap items-center justify-between gap-3.5 p-3 rounded-xl shadow-lg">
            <div class="flex items-center gap-3.5 flex-wrap">
                <span class="text-2xl filter drop-shadow">🧙‍♂️</span>
                <div class="flex flex-col sm:flex-row sm:items-baseline gap-1 sm:gap-2.5">
                    <span class="charview-character-name">{{ $character->Name }}</span>
                    <span class="charview-character-meta">TL {{ $totalLevel }}@if($challengeLevel !== $totalLevel) (CL {{ $challengeLevel }})@endif {{ $race->Name ?? 'Hero' }} &bull; {{ number_format($xp) }} XP</span>
                </div>

                <!-- Equipment Preset Switcher -->
                <div class="charview-preset-group">
                    <span class="charview-preset-label">
                        <span>⚙️</span> PRESET:
                    </span>
                    @foreach(\App\Services\Entity\EquipmentManager::CONFIG_NAMES as $cfgId => $cfgName)
                        <a href="{{ request()->fullUrlWithQuery(['config' => $cfgId]) }}" 
                           class="charview-preset-btn {{ $activeConfig === $cfgId ? 'active' : '' }}"
                           title="Switch to {{ $cfgName }} loadout (Preset {{ $cfgId }})">
                            @if($activeConfig === $cfgId)
                                <span class="charview-preset-dot">●</span>
                            @endif
                            <span>{{ $cfgName }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            <!-- Action Buttons Group -->
            <div class="flex items-center gap-2 flex-wrap">
                @if($canManageCharacter)
                    @if($canLevelUp)
                        <button type="button" @click="showLevelUpModal = true" class="btn-rol-success animate-pulse" title="Ready to advance to Level {{ $nextTargetLevel }}! (Has {{ number_format($xp) }} XP, requires {{ number_format($nextLevelReqXp) }} XP)">
                            <span>⬆️ Level Up!</span>
                        </button>
                    @else
                        <button type="button" disabled class="btn-rol-secondary opacity-50 cursor-not-allowed" title="Need {{ number_format(max(0, $nextLevelReqXp - $xp)) }} more XP to reach Level {{ $nextTargetLevel }} (requires {{ number_format($nextLevelReqXp) }} XP)">
                            <span>⬆️ Level Up</span>
                        </button>
                    @endif

                    <button type="button" @click="showModifyModal = true" class="btn-rol-secondary">
                        <span>✏️ Modify</span>
                    </button>

                    <button type="button" @click="showTradeModal = true" class="btn-rol-secondary">
                        <span>🤝 Party Trade</span>
                    </button>

                    <button type="button" @click="showBuyItemsModal = true" class="btn-rol-secondary">
                        <span>🛍️ Buy/Sell Items</span>
                    </button>

                    <button type="button" @click="showEquipmentModal = true" class="btn-rol-secondary">
                        <span>🎒 Manage Equipment</span>
                    </button>

                    <button type="button" @click="showLearnSpellsModal = true" class="btn-rol-secondary">
                        <span>✨ Learn Spells</span>
                    </button>

                    <button type="button" @click="showCastSpellModal = true; openCastSpellModal()" class="btn-rol-secondary" title="Open Rules of Magic Cast Spell Assistant">
                        <span>🪄 Cast Spell</span>
                    </button>

                    <button type="button" @click="showPortraitModal = true" class="btn-rol-secondary" title="Generate or edit AI character portrait">
                        <span>🎨 Generate AI Portrait</span>
                    </button>

                    @if($hasCompanionSkills)
                        <button type="button" @click="showCompanionsModal = true; openCompanionsModal()" class="btn-rol-secondary" title="Manage Special Companions & Bonded Servants (Animal Companion, Mount, Familiar, Psicrystal)">
                            <span>🐾 Special Companions</span>
                        </button>
                    @else
                        <button type="button" disabled class="btn-rol-secondary opacity-50 cursor-not-allowed" title="Requires at least 1 rank in Animal Companion, Divine Mount, Familiar, or Psicrystal">
                            <span>🐾 Special Companions</span>
                        </button>
                    @endif
                @else
                    <button type="button" disabled class="btn-rol-secondary opacity-50 cursor-not-allowed" title="Only a GM or this character's player can level up this character">
                        <span>⬆️ Level Up</span>
                    </button>

                    <button type="button" disabled class="btn-rol-secondary opacity-50 cursor-not-allowed" title="Only a GM or this character's player can modify this character">
                        <span>✏️ Modify</span>
                    </button>

                    <button type="button" disabled class="btn-rol-secondary opacity-50 cursor-not-allowed" title="Only a GM or this character's player can trade assets">
                        <span>🤝 Party Trade</span>
                    </button>

                    <button type="button" disabled class="btn-rol-secondary opacity-50 cursor-not-allowed" title="Only a GM or this character's player can buy items">
                        <span>🛍️ Buy/Sell Items</span>
                    </button>

                    <button type="button" disabled class="btn-rol-secondary opacity-50 cursor-not-allowed" title="Only a GM or this character's player can manage equipment">
                        <span>🎒 Manage Equipment</span>
                    </button>

                    <button type="button" disabled class="btn-rol-secondary opacity-50 cursor-not-allowed" title="Only a GM or this character's player can learn spells">
                        <span>✨ Learn Spells</span>
                    </button>

                    <button type="button" disabled class="btn-rol-secondary opacity-50 cursor-not-allowed" title="Only a GM or this character's player can cast spells">
                        <span>🪄 Cast Spell</span>
                    </button>

                    <button type="button" disabled class="btn-rol-secondary opacity-50 cursor-not-allowed" title="Only a GM or this character's player can generate AI portraits">
                        <span>🎨 Generate AI Portrait</span>
                    </button>

                    <button type="button" disabled class="btn-rol-secondary opacity-50 cursor-not-allowed" title="Only a GM or this character's player can manage special companions">
                        <span>🐾 Special Companions</span>
                    </button>
                @endif

                <button type="button" 
                        @click="
                            const md = $refs.charMarkdown ? $refs.charMarkdown.value : '';
                            window.rolCopyText(md).then(() => { copiedMd = true; setTimeout(() => copiedMd = false, 2000); });
                        "
                        class="btn-action-view" title="Copy Markdown">
                    <span x-show="!copiedMd">📝 MD</span>
                    <span x-show="copiedMd" class="text-emerald-700 font-bold">✓</span>
                </button>
                <button type="button" 
                        @click="
                            const txt = $refs.charPlaintext ? $refs.charPlaintext.value : '';
                            window.rolCopyText(txt).then(() => { copiedTxt = true; setTimeout(() => copiedTxt = false, 2000); });
                        "
                        class="btn-action-view" title="Copy Plaintext">
                    <span x-show="!copiedTxt">📋 Text</span>
                    <span x-show="copiedTxt" class="text-emerald-700 font-bold">✓</span>
                </button>
                <button type="button" 
                        onclick="window.print()"
                        class="btn-rol-secondary" title="Print Sheet">
                    <span>🖨️</span>
                </button>
            </div>

            <!-- Hidden Export Text Buffers -->
            <textarea x-ref="charMarkdown" class="hidden" style="display: none !important;" readonly># {{ $character->Name }}
**Heritage:** {{ $isFemale ? 'Female' : 'Male' }} {{ $race->Name ?? 'Humanoid' }}@if($templatesSummaryStr !== 'None') ({{ $templatesSummaryStr }})@endif | **Culture:** {{ $culture->Name ?? 'Unknown' }} ({{ $bgClass->Name ?? 'Commoner' }}) | **Class(es):** {{ $classesDisplayStr }}
**Level:** TL {{ $totalLevel }} (RL {{ $racialLevel }}, CL {{ $challengeLevel }}) | **XP:** {{ number_format($xp) }} | **Fate Pts:** {{ $character->FatePts ?? 3 }}

## Ability Scores
| Ability | Score | Mod | Base |
|---|---|---|---|
| STR | {{ $str ?? '–' }} | {{ $strMod !== null ? ($strMod >= 0 ? '+' : '') . $strMod : '–' }} | {{ $baseStr ?? '–' }} |
| CON | {{ $con ?? '–' }} | {{ $conMod !== null ? ($conMod >= 0 ? '+' : '') . $conMod : '–' }} | {{ $baseCon ?? '–' }} |
| DEX | {{ $dex ?? '–' }} | {{ $dexMod !== null ? ($dexMod >= 0 ? '+' : '') . $dexMod : '–' }} | {{ $baseDex ?? '–' }} |
| INT | {{ $int ?? '–' }} | {{ $intMod !== null ? ($intMod >= 0 ? '+' : '') . $intMod : '–' }} | {{ $baseInt ?? '–' }} |
| WIS | {{ $wis ?? '–' }} | {{ $wisMod !== null ? ($wisMod >= 0 ? '+' : '') . $wisMod : '–' }} | {{ $baseWis ?? '–' }} |
| CHA | {{ $cha ?? '–' }} | {{ $chaMod !== null ? ($chaMod >= 0 ? '+' : '') . $chaMod : '–' }} | {{ $baseCha ?? '–' }} |

## Combat & Defenses
- **Initiative:** {{ ($initMod >= 0 ? '+' : '') . $initMod }} | **AP:** {{ $actionPoints }} | **MP:** {{ $movementPoints }} | **Reactions:** {{ $reactions }}
- **Speed:** {{ $speedDisplay }} | **Size:** {{ $sizeStr }} ({{ $spacingStr }} / {{ $reachStr }} sq) | **Body:** {{ $bodyTypeStr }}
- **Defenses:** DeCa {{ $decActive }} | DeCp {{ $decPassive }} | Crit +{{ $critScore }} | DR {{ $dr }} | MR {{ $mr }}
- **Saves:** Fort +{{ $fort }} | Ref +{{ $ref }} | Will +{{ $will }}
- **Health:** HP {{ $hp }} / {{ $hpCurrent }} | SP {{ $sp !== null ? $sp . ' / ' . $spCurrent : '–' }} | PP {{ $pp !== null ? $pp . ' / ' . $ppCurrent : '–' }}

## Skills
@forelse($skillsList as $sId => $rank)
@if($rank > 0 && isset($skillsMap[$sId]))
- **{{ $skillsMap[$sId]->Name }}:** +{{ $rank }}
@endif
@empty
- None
@endforelse

## Specializations & Languages
@forelse($specializationsList as $specId => $rank)
@if($rank > 0 && isset($specializationsMap[$specId]))
- **{{ $specializationsMap[$specId]->Name }}:** {{ $rank }}
@endif
@empty
- None
@endforelse

## Equipment & Wealth (Wealth: {{ $wealth }} sp)
@forelse($equipmentList as $it)
- {{ $it['Name'] ?? 'Item' }} (Qty: {{ $it['Qty'] ?? 1 }}, {{ ((int)($it['BaseValue'] ?? 0) * (int)($it['Qty'] ?? 1)) }} sp)
@empty
- None
@endforelse

## Spells
@forelse($spellsList as $spellId => $optIds)
@if(isset($spellsMap[$spellId]))
- **{{ $spellsMap[$spellId]->Name }}** (Cost: {{ $spellsMap[$spellId]->Cost }})
@endif
@empty
- None
@endforelse
</textarea>

            <textarea x-ref="charPlaintext" class="hidden" style="display: none !important;" readonly>{{ $character->Name }}
Heritage: {{ $isFemale ? 'Female' : 'Male' }} {{ $race->Name ?? 'Humanoid' }}@if($templatesSummaryStr !== 'None') ({{ $templatesSummaryStr }})@endif | Culture: {{ $culture->Name ?? 'Unknown' }} | Classes: {{ $classesDisplayStr }}
Level: TL {{ $totalLevel }} (RL {{ $racialLevel }}, CL {{ $challengeLevel }}) | XP: {{ number_format($xp) }} | Fate Pts: {{ $character->FatePts ?? 3 }}

STR: {{ $str ?? '–' }} ({{ $strMod !== null ? ($strMod >= 0 ? '+' : '') . $strMod : '–' }}) | CON: {{ $con ?? '–' }} ({{ $conMod !== null ? ($conMod >= 0 ? '+' : '') . $conMod : '–' }}) | DEX: {{ $dex ?? '–' }} ({{ $dexMod !== null ? ($dexMod >= 0 ? '+' : '') . $dexMod : '–' }})
INT: {{ $int ?? '–' }} ({{ $intMod !== null ? ($intMod >= 0 ? '+' : '') . $intMod : '–' }}) | WIS: {{ $wis ?? '–' }} ({{ $wisMod !== null ? ($wisMod >= 0 ? '+' : '') . $wisMod : '–' }}) | CHA: {{ $cha ?? '–' }} ({{ $chaMod !== null ? ($chaMod >= 0 ? '+' : '') . $chaMod : '–' }})

Init: {{ ($initMod >= 0 ? '+' : '') . $initMod }} | AP: {{ $actionPoints }} | MP: {{ $movementPoints }} | Reactions: {{ $reactions }}
Speed: {{ $speedDisplay }} | Size: {{ $sizeStr }} | Body: {{ $bodyTypeStr }}
DeCa: {{ $decActive }} | DeCp: {{ $decPassive }} | Crit: +{{ $critScore }} | DR: {{ $dr }} | MR: {{ $mr }}
Fort: +{{ $fort }} | Ref: +{{ $ref }} | Will: +{{ $will }}
HP: {{ $hp }} / {{ $hpCurrent }} | SP: {{ $sp !== null ? $sp . ' / ' . $spCurrent : '–' }} | PP: {{ $pp !== null ? $pp . ' / ' . $ppCurrent : '–' }}
</textarea>
        </div>

        <!-- Authentic Classic D&D Character Sheet (Shared Partial) -->
        @include('utilities.partials.charview.sheet_content', ['isWizard' => false])

        <!-- Modals Partial Inclusions -->
        @include('utilities.partials.charview.modal_levelup')
        @include('utilities.partials.charview.modal_modify')
        @include('utilities.partials.charview.modal_partytrade')
        @include('utilities.partials.charview.modal_buyitems')
        @include('utilities.partials.charview.modal_equipment')
        @include('utilities.partials.charview.modal_learnspells')
        @include('utilities.partials.charview.modal_portrait_generator')
        @include('utilities.partials.charview.modal_combat_matrix')
        @include('utilities.partials.charview.modal_cast_spell')
        @include('utilities.partials.charview.modal_special_companions')
        @include('utilities.partials.charview.modal_configure_actions')
    @else
        <div class="bg-white border border-slate-200 rounded-2xl p-12 text-center space-y-3">
            <span class="text-5xl">🧙‍♂️</span>
            <h2 class="text-xl font-bold text-slate-800">No Character Selected</h2>
            <p class="text-slate-600 text-sm max-w-md mx-auto">Please select a character from the dropdown above, or generate a new hero using the Character Generator.</p>
            <div class="pt-2">
                <a href="{{ route('utilities.chargen', [], false) }}" class="inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold px-4 py-2 rounded-lg text-sm transition shadow-sm">
                    <span>✨</span> Launch Character Generator Wizard
                </a>
            </div>
        </div>
    @endif
</div>

<script>
function characterViewerApp() {
    const rawClasses = @json($classes ?? []);
    const rawSkillAccess = @json($skillAccess ?? []);
    const rawSkills = @json($skills ?? []);
    const rawImprovements = @json($improvements ?? []);
    const rawEquipment = @json($equipment ?? []);
    const rawItemTypes = @json($itemTypes ?? []);
    const rawRefMaterials = @json($refMaterials ?? []);
    const rawItemModsMundane = @json($refItemModsMundane ?? []);
    const rawSpells = @json($spells ?? []);
    const rawSpellOptions = @json($spellOptions ?? []);
    const knownSpellIds = @json(isset($spellsList) ? array_keys($spellsList) : []);
    const characterSkills = @json($skillsList ?? []);
    const initialClassId = {{ (isset($classIdsList) && !empty($classIdsList)) ? end($classIdsList) : (($classes ?? collect([]))->first()->ID ?? 1) }};
    const initialLeftoverIp = {{ (isset($character) && $character) ? (int)($character->ImprovementPts ?? 0) : 0 }};
    const currentWealth = {{ isset($wealth) ? (int)$wealth : ((isset($character) && $character) ? (int)($character->Wealth ?? 0) : 0) }};
    const earlierLevelsList = @json($earlierLevelsList ?? []);

    // Build lookup maps
    const classesMap = {};
    (rawClasses || []).forEach(c => { classesMap[c.ID] = c; });

    const skillAccessByClass = {};
    (rawSkillAccess || []).forEach(sa => {
        if (!skillAccessByClass[sa.ClassID]) skillAccessByClass[sa.ClassID] = {};
        const isPrim = parseInt(sa.Prim) === 1;
        skillAccessByClass[sa.ClassID][sa.SkillID] = isPrim ? 'Primary' : 'Secondary';
    });

    const skillsMap = {};
    const skillsByAbbr = {};
    (rawSkills || []).forEach(s => {
        skillsMap[s.ID] = s;
        if (s.Abbreviation) {
            skillsByAbbr[s.Abbreviation] = s;
            skillsByAbbr[s.Abbreviation.toLowerCase()] = s;
        }
    });

    const charRaceName = @json($race->Name ?? $character->ref_creatures_Name ?? $calc['heritage']['race_name'] ?? '');
    const charTemplateNames = @json($templates->pluck('Name')->all() ?? []);
    const charCreatureType = @json($race->CreatureType ?? $calc['heritage']['creature_type'] ?? '');
    const charCreatureSubtypes = @json(!empty($race->CreatureSubtype) && isset($creatureSubtypes[$race->CreatureSubtype]) ? [$creatureSubtypes[$race->CreatureSubtype]->Name] : []);

    function parseSpellBaseCost(costStr) {
        if (!costStr) return 0;
        const normalized = costStr.replace(/\\r\\n|\\r|\\n|\r\n|\r/g, '\n');
        const lines = normalized.split('\n');
        const costs = [];
        for (let line of lines) {
            line = line.trim();
            if (!line || line.startsWith('+') || line.startsWith('-')) continue;
            const m = line.match(/^(\d+)\s*PP/i);
            if (m) costs.push(parseInt(m[1]));
        }
        if (costs.length > 0) return Math.min(...costs);
        const fallback = normalized.match(/(\d+)\s*PP/i);
        return fallback ? parseInt(fallback[1]) : 1;
    }

    function parseSpellPrereqRules(sp) {
        if (!sp || !sp.Skills) return [];
        const normalized = (sp.Skills || '').replace(/\\r\\n|\\r|\\n|\r\n|\r/g, '\n');
        const rawLines = normalized.split('\n');
        const rules = [];

        for (let rawLine of rawLines) {
            let line = rawLine.trim();
            if (!line) continue;

            let ruleCost = sp.baseCost !== undefined ? sp.baseCost : parseSpellBaseCost(sp.Cost);
            const costMatch = line.match(/\(\+(\d+)\s*PP(?:\s+cost)?\)/i);
            if (costMatch) {
                ruleCost += parseInt(costMatch[1]);
            }

            let category = 'other';
            const lowerRaw = line.toLowerCase();
            if (lowerRaw.startsWith('arcane') || lowerRaw.includes('wizardry') || lowerRaw.includes('pyromancy') || lowerRaw.includes('aeromancy') || lowerRaw.includes('hydromancy') || lowerRaw.includes('geomancy') || lowerRaw.includes('ouranomancy') || lowerRaw.includes('kinetomancy') || lowerRaw.includes('necromancy') || lowerRaw.includes('illumination') || lowerRaw.includes('abjuration') || lowerRaw.includes('conjuration') || lowerRaw.includes('divination') || lowerRaw.includes('enchantment') || lowerRaw.includes('evocation') || lowerRaw.includes('illusion') || lowerRaw.includes('transmutation') || lowerRaw.includes('arcane archery')) {
                category = 'arcane';
            } else if (lowerRaw.startsWith('divine') || lowerRaw.startsWith('cleric') || lowerRaw.startsWith('druid') || lowerRaw.includes('holy') || lowerRaw.includes('blessing') || lowerRaw.includes('protection') || lowerRaw.includes('life') || lowerRaw.includes('nature') || lowerRaw.includes('elements') || lowerRaw.includes('animals') || lowerRaw.includes('plants') || lowerRaw.includes('death') || lowerRaw.includes('retribution') || lowerRaw.includes('summoning')) {
                category = 'divine';
            } else if (lowerRaw.startsWith('psi') || lowerRaw.includes('clairsentience') || lowerRaw.includes('psychokinesis') || lowerRaw.includes('psychometabolism') || lowerRaw.includes('psychoportation') || lowerRaw.includes('telepathy') || lowerRaw.includes('metacreativity')) {
                category = 'psi';
            }

            let expandedLines = [line];
            if (line.includes('(Life or Death)')) {
                expandedLines = [
                    line.replace('(Life or Death)', 'Life'),
                    line.replace('(Life or Death)', 'Death')
                ];
            }

            for (let expLine of expandedLines) {
                let clean = expLine.replace(/\([^)]*\)/g, '').trim();
                if (!clean) continue;

                let prefix = '';
                const prefixMatch = clean.match(/^([A-Za-z\s]+)\s*-\s*/);
                if (prefixMatch) {
                    prefix = prefixMatch[1].trim() + ' - ';
                    clean = clean.substring(prefixMatch[0].length).trim();
                }

                const orParts = clean.split(/\s+or\s+/i);
                for (let orPart of orParts) {
                    orPart = orPart.trim();
                    if (!orPart) continue;

                    const andParts = orPart.split(/\s+and\s+|,\s*(?:and\s+)?/i);
                    const requiredSkills = [];

                    for (let part of andParts) {
                        part = part.trim();
                        if (!part) continue;
                        const fullSkillName = part.includes(' - ') ? part : (prefix ? prefix + part : part);
                        requiredSkills.push({
                            fullNameLower: fullSkillName.toLowerCase().trim(),
                            partLower: part.toLowerCase().trim(),
                            suffixMatch: ' - ' + part.toLowerCase().trim()
                        });
                    }

                    if (requiredSkills.length > 0) {
                        rules.push({
                            category,
                            minRank: Math.max(1, ruleCost),
                            requiredSkills
                        });
                    }
                }
            }
        }

        return rules;
    }

    function evaluatePrerequisiteExpression(prereqStr, context, skillsByAbbrMap = {}, skillsByIdMap = {}) {
        if (!prereqStr || !prereqStr.trim()) {
            return { passed: true, unmet: [], formatted: '', raw: prereqStr };
        }

        const unmetList = [];
        let evaluatedExpr = prereqStr;

        // 1. Skl(Abbr) >= Val (or <=, >, <, ==)
        evaluatedExpr = evaluatedExpr.replace(/Skl\(([A-Za-z0-9_]+)\)\s*(>=|<=|>|<|==)\s*([0-9.]+)/gi, (match, abbr, op, valStr) => {
            const val = parseFloat(valStr);
            const sk = skillsByAbbrMap[abbr] || skillsByAbbrMap[abbr.toLowerCase()] || null;
            const skId = sk ? sk.ID : null;
            const skName = sk ? sk.Name : abbr;

            let currRank = 0;
            const sMap = context.skills || {};
            if (sMap[abbr] !== undefined) {
                currRank = parseFloat(sMap[abbr]);
            } else if (sMap[abbr.toLowerCase()] !== undefined) {
                currRank = parseFloat(sMap[abbr.toLowerCase()]);
            } else if (skId && sMap[skId] !== undefined) {
                currRank = parseFloat(sMap[skId]);
            } else if (skId && sMap[String(skId)] !== undefined) {
                currRank = parseFloat(sMap[String(skId)]);
            }

            let passed = false;
            if (op === '>=') passed = currRank >= (val - 0.0001);
            else if (op === '<=') passed = currRank <= (val + 0.0001);
            else if (op === '>') passed = currRank > (val + 0.0001);
            else if (op === '<') passed = currRank < (val - 0.0001);
            else if (op === '==') passed = Math.abs(currRank - val) < 0.001;

            if (!passed) {
                unmetList.push(`${skName} ${op} ${val} (Current: ${currRank})`);
            }

            return passed ? 'true' : 'false';
        });

        // 2. Race == Name
        evaluatedExpr = evaluatedExpr.replace(/Race\s*==\s*([A-Za-z0-9_]+)/gi, (match, targetRace) => {
            const charRace = (context.race || '').toLowerCase();
            let templates = context.templates || [];
            if (typeof templates === 'string') templates = templates.split(';');
            const lowerTemplates = templates.map(t => String(t).toLowerCase());

            const passed = charRace === targetRace.toLowerCase() || lowerTemplates.includes(targetRace.toLowerCase());
            if (!passed) {
                unmetList.push(`Race must be ${targetRace}`);
            }
            return passed ? 'true' : 'false';
        });

        // 3. CrSubt == Name
        evaluatedExpr = evaluatedExpr.replace(/CrSubt\s*==\s*([A-Za-z0-9_]+)/gi, (match, targetSubt) => {
            let charSubts = context.creatureSubtypes || [];
            if (typeof charSubts === 'string') charSubts = charSubts.split(';');
            const lowerSubts = charSubts.map(s => String(s).toLowerCase());

            const passed = lowerSubts.includes(targetSubt.toLowerCase());
            if (!passed) {
                unmetList.push(`Creature Subtype must be ${targetSubt}`);
            }
            return passed ? 'true' : 'false';
        });

        // 4. CrType == Name
        evaluatedExpr = evaluatedExpr.replace(/CrType\s*==\s*([A-Za-z0-9_]+)/gi, (match, targetType) => {
            const charType = (context.creatureType || '').toLowerCase();
            const passed = charType === targetType.toLowerCase();
            if (!passed) {
                unmetList.push(`Creature Type must be ${targetType}`);
            }
            return passed ? 'true' : 'false';
        });

        // 5. Evaluate boolean logic safely
        let boolExpr = evaluatedExpr.replace(/\bAND\b/gi, '&&').replace(/\bOR\b/gi, '||');
        let overallPassed = false;
        if (/^[01truefalse\s\(\)&\|!]+$/i.test(boolExpr)) {
            try {
                overallPassed = Boolean(Function('"use strict";return (' + boolExpr + ')')());
            } catch (e) {
                overallPassed = false;
            }
        }

        // Format human-friendly prereq string
        let formatted = prereqStr.replace(/Skl\(([A-Za-z0-9_]+)\)\s*(>=|<=|>|<|==)\s*([0-9.]+)/gi, (m, abbr, op, val) => {
            const sk = skillsByAbbrMap[abbr] || skillsByAbbrMap[abbr.toLowerCase()] || null;
            const skName = sk ? sk.Name : abbr;
            return `${skName} ${op} ${val}`;
        });
        formatted = formatted.replace(/\bAND\b/gi, ' and ').replace(/\bOR\b/gi, ' or ')
            .replace(/Race==/gi, 'Race: ')
            .replace(/CrSubt==/gi, 'Subtype: ')
            .replace(/CrType==/gi, 'Type: ');

        return {
            passed: overallPassed,
            unmet: overallPassed ? [] : unmetList,
            formatted: formatted,
            raw: prereqStr
        };
    }

    // Mark known spells
    const spellsWithKnown = (rawSpells || []).map(sp => ({
        ...sp,
        isKnown: knownSpellIds.includes(parseInt(sp.ID)) || knownSpellIds.includes(String(sp.ID))
    }));

    return {
        // Modal visibility
        showLevelUpModal: false,
        showModifyModal: false,
        showTradeModal: false,
        showBuyItemsModal: false,
        showEquipmentModal: false,
        showLearnSpellsModal: false,
        showPortraitModal: false,
        showCombatMatrixModal: false,
        showCastSpellModal: false,
        showCompanionsModal: false,
        showConfigureActionsModal: false,

        // Export copy state
        copiedMd: false,
        copiedTxt: false,

        // Configurable Common Actions State
        allAccessibleActions: @json($commonActions ?? []),
        configuredVisibleActionIds: null,

        isActionVisible(actionId) {
            if (this.configuredVisibleActionIds === null) return true;
            return this.configuredVisibleActionIds.includes(parseInt(actionId)) || this.configuredVisibleActionIds.includes(String(actionId));
        },

        toggleActionVisibility(actionId) {
            const id = parseInt(actionId);
            if (this.configuredVisibleActionIds === null) {
                this.configuredVisibleActionIds = (this.allAccessibleActions || []).map(a => parseInt(a.ID));
            }
            const idx = this.configuredVisibleActionIds.indexOf(id);
            if (idx !== -1) {
                this.configuredVisibleActionIds.splice(idx, 1);
            } else {
                this.configuredVisibleActionIds.push(id);
            }
            this.saveConfiguredActions();
        },

        selectAllActions() {
            this.configuredVisibleActionIds = (this.allAccessibleActions || []).map(a => parseInt(a.ID));
            this.saveConfiguredActions();
        },

        deselectAllActions() {
            this.configuredVisibleActionIds = [];
            this.saveConfiguredActions();
        },

        resetActionsToDefault() {
            this.configuredVisibleActionIds = null;
            try {
                localStorage.removeItem('char_' + {{ (int)($character->ID ?? 0) }} + '_visible_actions');
            } catch(e) {}
        },

        get visibleActionsCount() {
            if (this.configuredVisibleActionIds === null) {
                return (this.allAccessibleActions || []).length;
            }
            const accessibleIds = new Set((this.allAccessibleActions || []).map(a => parseInt(a.ID)));
            return this.configuredVisibleActionIds.filter(id => accessibleIds.has(parseInt(id))).length;
        },

        saveConfiguredActions() {
            try {
                if (this.configuredVisibleActionIds === null) {
                    localStorage.removeItem('char_' + {{ (int)($character->ID ?? 0) }} + '_visible_actions');
                } else {
                    localStorage.setItem('char_' + {{ (int)($character->ID ?? 0) }} + '_visible_actions', JSON.stringify(this.configuredVisibleActionIds));
                }
            } catch(e) {}
        },

        loadConfiguredActions() {
            try {
                const saved = localStorage.getItem('char_' + {{ (int)($character->ID ?? 0) }} + '_visible_actions');
                if (saved !== null) {
                    const parsed = JSON.parse(saved);
                    if (Array.isArray(parsed)) {
                        this.configuredVisibleActionIds = parsed.map(x => parseInt(x));
                    }
                }
            } catch(e) {}
        },

        // Special Companions State
        companionSummary: @json($companionSummary ?? []),
        eligibleCompanionCreatures: @json($eligibleCompanionCreatures ?? []),
        selectedCompanionTab: 'animal_companion',
        callingForm: {
            base_creature_id: '',
            name: '',
            personality_fragment: 'Observant',
            equipment: ''
        },
        callingPreview: null,
        isCallingCompanion: false,
        isDismissingCompanion: false,
        companionToastMessage: '',
        companionErrorMessage: '',

        // Organizations & Influence State
        allOrganizations: @json($organizations ?? []),
        modifyOrganizations: @json($characterOrganizations ?? []),
        modifyInfluencePts: {{ (int)($character->InfluencePts ?? 0) }},

        addModifyOrganization() {
            const firstOrg = (this.allOrganizations && this.allOrganizations.length > 0) ? this.allOrganizations[0] : null;
            this.modifyOrganizations.push({
                id: firstOrg ? firstOrg.ID : 1,
                name: firstOrg ? firstOrg.Name : '',
                influence_pts: 0,
                is_member: true
            });
        },

        removeModifyOrganization(index) {
            this.modifyOrganizations.splice(index, 1);
        },

        onModifyOrgSelect(index) {
            const org = this.modifyOrganizations[index];
            if (!org) return;
            const found = (this.allOrganizations || []).find(o => String(o.ID) === String(org.id));
            if (found) {
                org.name = found.Name;
            }
        },

        get modifyAllocatedInfluence() {
            return (this.modifyOrganizations || []).reduce((sum, o) => sum + (parseInt(o.influence_pts) || 0), 0);
        },

        formatOrganizationsSummary(orgs) {
            if (!orgs) return 'None';
            let list = [];
            if (typeof orgs === 'string') {
                try { list = JSON.parse(orgs); } catch(e) { return orgs; }
            } else if (Array.isArray(orgs)) {
                list = orgs;
            }
            if (!list || list.length === 0) return 'None';
            return list.map(o => {
                const parts = [];
                if (o.is_member) parts.push('Member');
                if (o.influence_pts > 0) parts.push(o.influence_pts + ' Infl Pts');
                return o.name + (parts.length > 0 ? ' (' + parts.join(', ') + ')' : '');
            }).join('; ');
        },

        get activeTabMeta() {
            return this.companionSummary?.companion_types?.[this.selectedCompanionTab] || {};
        },

        get eligibleCreaturesForCurrentTab() {
            return this.eligibleCompanionCreatures?.[this.selectedCompanionTab] || [];
        },

        twoHandedMode: {},
        selectedAmmo: {},

        getActiveAmmo(wId) {
            const weaps = this.combatMatrixState.weapons || {};
            const w = weaps[wId];
            if (!w || !w.compatible_ammo || !w.compatible_ammo.length) return null;
            const selId = this.selectedAmmo[wId] || w.default_ammo_id;
            return w.compatible_ammo.find(a => String(a.id) === String(selId)) || w.compatible_ammo[0] || null;
        },

        getActiveAmmoDamage(wId) {
            const ammo = this.getActiveAmmo(wId);
            if (!ammo) return '';
            return `${ammo.damage} (${ammo.avg_damage})`;
        },

        getActiveAmmoRange(wId) {
            const ammo = this.getActiveAmmo(wId);
            return ammo ? ammo.range : '';
        },

        getActiveAmmoCrit(wId) {
            const ammo = this.getActiveAmmo(wId);
            if (!ammo) return '';
            if (ammo.crit_display) return ammo.crit_display;
            const cr = parseInt(ammo.crit_range) || 20;
            return (cr < 20 ? cr + '-20' : '20') + ' (x' + (ammo.crit_multiplier || 2) + ')';
        },

        getActiveAmmoAttack(wId) {
            const ammo = this.getActiveAmmo(wId);
            if (!ammo) return '';
            return (ammo.attack_bonus >= 0 ? '+' : '') + ammo.attack_bonus;
        },

        // Combat Matrix State
        combatMatrixState: {
            showEquippedWeapons: true,
            showCarriedWeapons: false,
            showWeapons: true,
            showAkimbo: true,
            showPrimaryNatural: true,
            showSecondaryNatural: true,
            showNatural: true,
            showBrawling: true,
            showGrapple: true,
            showSpells: true,
            availableElements: @json($calc['attacks']['available_elements'] ?? []),
            wieldedParries: @json($calc['defenses']['wielded_parries'] ?? []),
            weapons: @json($calc['attacks']['weapons'] ?? []),
            primaryNatural: @json($calc['attacks']['primary_natural'] ?? []),
            secondaryNatural: @json($calc['attacks']['secondary_natural'] ?? []),
            brawlingActions: @json($calc['attacks']['brawling_actions'] ?? []),
            bestParryBonus: {{ (int)($calc['defenses']['parry_bonus'] ?? 0) }},
            armorParryBonus: {{ (int)($calc['defenses']['armor_parry_bonus'] ?? 0) }},
            decPassive: {{ (int)($calc['defenses']['dec_passive'] ?? 10) }},
            decActive: {{ (int)($calc['defenses']['dec_active'] ?? 10) }},
            dexMod: {{ (int)($dexMod ?? 0) }},
            dodgeMod: {{ (int)($calc['modifiers_engine']->getTotal('Dodge') ?? 0) }},
            multiAttackPenRed: {{ (int)($calc['modifiers_engine']->getTotal('MultiAttackPenRed') ?? 0) }},
            customCombos: [],
            activeAttackId: '{{ !empty($calc['attacks']['weapons']) ? ("weapon_" . array_key_first($calc['attacks']['weapons'])) : (!empty($calc['attacks']['primary_natural']) ? "natural_prim_0" : "initiate_grapple") }}'
        },

        get currentParryBonus() {
            const actId = this.combatMatrixState.activeAttackId;
            const weaps = this.combatMatrixState.weapons || {};
            const parries = this.combatMatrixState.wieldedParries || [];
            const armorParry = parseInt(this.combatMatrixState.armorParryBonus || 0);

            let isTwoHanded = false;
            let activeItemParry = 0;

            if (actId && actId.startsWith('weapon_')) {
                const wId = actId.replace('weapon_', '');
                const w = weaps[wId];
                if (w) {
                    const isToggled2H = !!this.twoHandedMode[wId];
                    const isBow = !!w.is_ranged;
                    isTwoHanded = isToggled2H || isBow;
                    
                    if (w.parry_bonus !== undefined) {
                        activeItemParry = parseInt(w.parry_bonus || 0);
                    } else {
                        const foundPar = parries.find(p => String(p.id) === String(wId));
                        if (foundPar) {
                            activeItemParry = parseInt(foundPar.parry_bonus || 0);
                        }
                    }
                }
            } else if (actId && actId.startsWith('natural_prim_')) {
                const idx = parseInt(actId.replace('natural_prim_', ''));
                const natList = this.combatMatrixState.primaryNatural || [];
                const nat = natList[idx];
                if (nat && nat.parry_bonus !== undefined) {
                    activeItemParry = parseInt(nat.parry_bonus || 0);
                } else {
                    const foundPar = parries.find(p => p.category && (p.category.includes('Nat') || p.category.includes('Brl') || p.category.includes('Gen')));
                    if (foundPar) {
                        activeItemParry = parseInt(foundPar.parry_bonus || 0);
                    }
                }
            } else if (actId && actId.startsWith('natural_sec_')) {
                const idx = parseInt(actId.replace('natural_sec_', ''));
                const natList = this.combatMatrixState.secondaryNatural || [];
                const nat = natList[idx];
                if (nat && nat.parry_bonus !== undefined) {
                    activeItemParry = parseInt(nat.parry_bonus || 0);
                } else {
                    const foundPar = parries.find(p => p.category && (p.category.includes('Nat') || p.category.includes('Brl') || p.category.includes('Gen')));
                    if (foundPar) {
                        activeItemParry = parseInt(foundPar.parry_bonus || 0);
                    }
                }
            } else if (actId && (actId.startsWith('unarmed_') || actId === 'initiate_grapple' || actId === 'grapple_attack' || actId === 'bull_rush' || actId === 'overrun' || actId === 'grapple')) {
                const bActions = this.combatMatrixState.brawlingActions || {};
                const bAct = bActions[actId];
                if (bAct && bAct.parry_bonus !== undefined) {
                    activeItemParry = parseInt(bAct.parry_bonus || 0);
                } else {
                    const foundPar = parries.find(p => p.category && (p.category.includes('Brl') || p.category.includes('Gen') || p.category.includes('Nat')));
                    if (foundPar) {
                        activeItemParry = parseInt(foundPar.parry_bonus || 0);
                    }
                }
            } else if (actId && actId.startsWith('natural_')) {
                const foundPar = parries.find(p => p.category && (p.category.includes('Nat') || p.category.includes('Brl') || p.category.includes('Gen')));
                if (foundPar) {
                    activeItemParry = parseInt(foundPar.parry_bonus || 0);
                }
            } else if (actId && actId.startsWith('spell_')) {
                activeItemParry = 0;
            } else if (actId && actId.startsWith('custom_combo_')) {
                const combo = (this.combatMatrixState.customCombos || []).find(c => c.id === actId);
                if (combo && combo.attacks) {
                    let maxComboPar = 0;
                    for (const a of combo.attacks) {
                        if (a.parry_bonus !== undefined && parseInt(a.parry_bonus || 0) > maxComboPar) {
                            maxComboPar = parseInt(a.parry_bonus || 0);
                        } else {
                            const matched = parries.find(p => p.name && a.name && (p.name.toLowerCase().includes(a.name.toLowerCase()) || a.name.toLowerCase().includes(p.name.toLowerCase())));
                            if (matched && parseInt(matched.parry_bonus || 0) > maxComboPar) {
                                maxComboPar = parseInt(matched.parry_bonus || 0);
                            }
                        }
                    }
                    activeItemParry = maxComboPar;
                }
            }

            let shieldParry = 0;
            if (!isTwoHanded) {
                const shieldItem = parries.find(p => p.category && (p.category.includes('Shd') || (p.name && p.name.toLowerCase().includes('shield'))));
                if (shieldItem) {
                    shieldParry = parseInt(shieldItem.parry_bonus || 0);
                }
            }

            const primaryParry = Math.max(activeItemParry, shieldParry);
            return primaryParry + armorParry;
        },

        get currentDeCa() {
            const base = parseInt(this.combatMatrixState.decPassive || 10);
            const dex = Math.max(0, parseInt(this.combatMatrixState.dexMod || 0));
            const dodge = parseInt(this.combatMatrixState.dodgeMod || 0);
            const parry = this.currentParryBonus;
            return base + dex + dodge + parry;
        },

        saveCombatMatrixConfig() {
            try {
                localStorage.setItem('char_' + {{ (int)($character->ID ?? 0) }} + '_combat_matrix', JSON.stringify({
                    showEquippedWeapons: this.combatMatrixState.showEquippedWeapons,
                    showCarriedWeapons: this.combatMatrixState.showCarriedWeapons,
                    showWeapons: this.combatMatrixState.showWeapons,
                    showAkimbo: this.combatMatrixState.showAkimbo,
                    showPrimaryNatural: this.combatMatrixState.showPrimaryNatural,
                    showSecondaryNatural: this.combatMatrixState.showSecondaryNatural,
                    showNatural: this.combatMatrixState.showNatural,
                    showBrawling: this.combatMatrixState.showBrawling,
                    showGrapple: this.combatMatrixState.showGrapple,
                    showSpells: this.combatMatrixState.showSpells,
                    customCombos: this.combatMatrixState.customCombos,
                    activeAttackId: this.combatMatrixState.activeAttackId,
                    selectedAmmo: this.selectedAmmo
                }));
            } catch(e) {}
        },

        loadCombatMatrixConfig() {
            try {
                const saved = localStorage.getItem('char_' + {{ (int)($character->ID ?? 0) }} + '_combat_matrix');
                if (saved) {
                    const parsed = JSON.parse(saved);
                    if (parsed.showEquippedWeapons !== undefined) this.combatMatrixState.showEquippedWeapons = parsed.showEquippedWeapons;
                    if (parsed.showCarriedWeapons !== undefined) this.combatMatrixState.showCarriedWeapons = parsed.showCarriedWeapons;
                    if (parsed.showWeapons !== undefined) this.combatMatrixState.showWeapons = parsed.showWeapons;
                    if (parsed.showAkimbo !== undefined) this.combatMatrixState.showAkimbo = parsed.showAkimbo;
                    if (parsed.showPrimaryNatural !== undefined) this.combatMatrixState.showPrimaryNatural = parsed.showPrimaryNatural;
                    if (parsed.showSecondaryNatural !== undefined) this.combatMatrixState.showSecondaryNatural = parsed.showSecondaryNatural;
                    if (parsed.showNatural !== undefined) this.combatMatrixState.showNatural = parsed.showNatural;
                    if (parsed.showBrawling !== undefined) this.combatMatrixState.showBrawling = parsed.showBrawling;
                    if (parsed.showGrapple !== undefined) this.combatMatrixState.showGrapple = parsed.showGrapple;
                    if (parsed.showSpells !== undefined) this.combatMatrixState.showSpells = parsed.showSpells;
                    if (Array.isArray(parsed.customCombos)) this.combatMatrixState.customCombos = parsed.customCombos;
                    if (parsed.activeAttackId) this.combatMatrixState.activeAttackId = parsed.activeAttackId;
                    if (parsed.selectedAmmo && typeof parsed.selectedAmmo === 'object') {
                        this.selectedAmmo = Object.assign({}, this.selectedAmmo, parsed.selectedAmmo);
                    }
                }
            } catch(e) {}
        },

        init() {
            const weaps = this.combatMatrixState.weapons || {};
            for (const [wId, w] of Object.entries(weaps)) {
                if (w && w.default_ammo_id && !this.selectedAmmo[wId]) {
                    this.selectedAmmo[wId] = String(w.default_ammo_id);
                }
            }
            this.loadCombatMatrixConfig();
            this.loadSpellFavorites();
            this.loadConfiguredActions();
        },

        // Equipment Management State
        equipmentViewMode: 'list',
        modalActivePreset: {{ (int)$activeConfig }},
        characterBodyType: {{ (int)($characterBodyType ?? 1) }},
        characterNaturalAttacks: @json($characterNaturalAttacks ?? '2 Arm { } 2 Leg { } Head { }'),
        characterRaceName: @json($characterRaceName ?? 'Human'),
        refBodyTypes: @json($refBodyTypes ?? []),
        refNaturalAttacks: @json($refNaturalAttacks ?? []),
        showAddCustomItem: false,
        selectedEquipmentPreviewItem: null,
        customItem: {
            name: '',
            qty: 1,
            unit_price: 0,
            unit_weight: 0,
            is_container: false
        },
        modalEquipmentSortCol: '',
        modalEquipmentSortAsc: true,
        equipmentItems: @json($equipmentList ?? []),

        getItemECMod(item) {
            if (!item) return null;
            if (item.ec_mod !== undefined && item.ec_mod !== null && item.ec_mod !== '') {
                const val = parseInt(item.ec_mod);
                if (!isNaN(val)) return val;
            }
            if (item.ECMod !== undefined && item.ECMod !== null && item.ECMod !== '') {
                const val = parseInt(item.ECMod);
                if (!isNaN(val)) return val;
            }
            const rawTraits = item.Traits || item.traits_raw || item.traits || item.custom_traits || '';
            if (rawTraits && typeof rawTraits === 'string') {
                const ecMatch = rawTraits.match(/EC\s*([+-]?\d+)/i);
                if (ecMatch) {
                    const parsed = parseInt(ecMatch[1]);
                    if (!isNaN(parsed)) return parsed;
                }
            }
            return null;
        },

        getItemCategoryName(item) {
            if (!item) return 'Misc. Gear';
            if (item.category_name) return item.category_name;
            if (item.CategoryName) return item.CategoryName;
            if (this.isValuableItem && this.isValuableItem(item)) return 'Valuables';
            const typeId = parseInt(item.item_type_id || item.ItemTypeID || 0);
            if (typeId && this.itemTypes) {
                const found = this.itemTypes.find(t => parseInt(t.ID) === typeId);
                if (found) return found.Name;
            }
            const ref = (this.equipmentCatalog || []).find(r => parseInt(r.ID) === parseInt(item.item_id || item.ID));
            if (ref) {
                const refTypeId = parseInt(ref.ItemTypeID || ref.Type || 0);
                const found = (this.itemTypes || []).find(t => parseInt(t.ID) === refTypeId);
                if (found) return found.Name;
            }
            return 'Misc. Gear';
        },

        sortModalEquipment(col) {
            if (this.modalEquipmentSortCol === col) {
                this.modalEquipmentSortAsc = !this.modalEquipmentSortAsc;
            } else {
                this.modalEquipmentSortCol = col;
                this.modalEquipmentSortAsc = true;
            }
            const asc = this.modalEquipmentSortAsc;
            const preset = this.modalActivePreset;
            this.equipmentItems.sort((a, b) => {
                let valA, valB;
                if (col === 'name') {
                    valA = (a.name || a.Name || '').toLowerCase();
                    valB = (b.name || b.Name || '').toLowerCase();
                } else if (col === 'category') {
                    valA = (this.getItemCategoryName(a) || '').toLowerCase();
                    valB = (this.getItemCategoryName(b) || '').toLowerCase();
                } else if (col === 'value') {
                    valA = (parseFloat(a.unit_price || a.BaseValue || 0) || 0) * (parseInt(a.qty || a.Qty || 1) || 1);
                    valB = (parseFloat(b.unit_price || b.BaseValue || 0) || 0) * (parseInt(b.qty || b.Qty || 1) || 1);
                } else if (col === 'weight') {
                    valA = (parseFloat(a.unit_weight || a.BaseWeight || 0) || 0) * (parseInt(a.qty || a.Qty || 1) || 1);
                    valB = (parseFloat(b.unit_weight || b.BaseWeight || 0) || 0) * (parseInt(b.qty || b.Qty || 1) || 1);
                } else if (col === 'placement') {
                    valA = parseInt(a.locations ? a.locations[preset] : (a.location ?? 1)) || 0;
                    valB = parseInt(b.locations ? b.locations[preset] : (b.location ?? 1)) || 0;
                }
                if (valA < valB) return asc ? -1 : 1;
                if (valA > valB) return asc ? 1 : -1;
                return 0;
            });
        },

        getItemECMod(item) {
            if (!item) return null;
            if (item.ec_mod !== undefined && item.ec_mod !== null && item.ec_mod !== '') {
                const val = parseInt(item.ec_mod);
                if (!isNaN(val)) return val;
            }
            if (item.ECMod !== undefined && item.ECMod !== null && item.ECMod !== '') {
                const val = parseInt(item.ECMod);
                if (!isNaN(val)) return val;
            }
            const rawTraits = item.Traits || item.traits_raw || item.traits || item.custom_traits || '';
            if (rawTraits && typeof rawTraits === 'string') {
                const ecModMatch = rawTraits.match(/\bECMod=([+-]?\d+)/i);
                if (ecModMatch) return parseInt(ecModMatch[1]);
                const ecRedMatch = rawTraits.match(/\bQual=ECRed;\s*Value=([+-]?\d+)/i) || rawTraits.match(/\bECRed=([+-]?\d+)/i);
                if (ecRedMatch) return -Math.abs(parseInt(ecRedMatch[1]));
                const ecMatch = rawTraits.match(/\bEC=([+-]?\d+)/i);
                if (ecMatch) return parseInt(ecMatch[1]);
            }
            return null;
        },

        getItemTraitsBadges(item) {
            if (!item) return [];
            const results = [];
            const rawTraits = item.Traits || item.traits_raw || item.traits || item.custom_traits || '';
            if (rawTraits && typeof rawTraits === 'string') {
                const matches = rawTraits.matchAll(/(\w+)\s*\{([^}]+)\}/gi);
                for (const m of matches) {
                    const type = m[1];
                    const body = m[2];
                    const params = {};
                    body.split(';').forEach(p => {
                        const eq = p.indexOf('=');
                        if (eq !== -1) {
                            params[p.substring(0, eq).trim()] = p.substring(eq + 1).trim();
                        }
                    });

                    if (type === 'Armor') {
                        if (params.DR) results.push({ label: 'Armor DR', value: '+' + params.DR, badge: 'DR ' + params.DR, color: 'emerald' });
                        if (params.Qual) results.push({ label: 'Armor Type', value: params.Qual, badge: params.Qual + ' Armor', color: 'slate' });
                        if (params.DonTime) results.push({ label: 'Don Time', value: params.DonTime + ' AP', badge: 'Don: ' + params.DonTime + ' AP', color: 'slate' });
                    } else if (type === 'Shield') {
                        if (params.DR) results.push({ label: 'Shield DR', value: '+' + params.DR, badge: 'DR ' + params.DR, color: 'emerald' });
                        if (params.DeC) results.push({ label: 'DeC Bonus', value: '+' + params.DeC, badge: 'DeC +' + params.DeC, color: 'indigo' });
                    } else if (type === 'WpnStats' || type === 'Weapon') {
                        if (params.Dmg) results.push({ label: 'Damage', value: params.Dmg, badge: 'Dmg ' + params.Dmg, color: 'amber' });
                        if (params.Crit) results.push({ label: 'Critical', value: params.Crit, badge: 'Crit ' + params.Crit, color: 'rose' });
                        if (params.Type) results.push({ label: 'Dmg Type', value: params.Type, badge: params.Type, color: 'slate' });
                        if (params.Rng) results.push({ label: 'Range', value: params.Rng + ' sq', badge: 'Rng ' + params.Rng, color: 'blue' });
                    } else if (type === 'Container') {
                        if (params.CapWeight) results.push({ label: 'Capacity', value: params.CapWeight + ' kg', badge: 'Holds ' + params.CapWeight + ' kg', color: 'teal' });
                    } else if (type === 'SpdSpcl') {
                        if (params.Qual === 'ECRed') results.push({ label: 'EC Reduction', value: '-' + params.Value, badge: 'EC -' + params.Value, color: 'purple' });
                    } else if (type === 'AttMod') {
                        results.push({ label: params.Qual || 'Attack', value: params.Value || '+1', badge: (params.Qual || 'Att') + ' ' + (params.Value || '+1'), color: 'indigo' });
                    }
                }
            }
            if (item.dr && parseFloat(item.dr) > 0 && !results.some(r => r.label.includes('DR'))) {
                results.push({ label: 'DR', value: '+' + item.dr, badge: 'DR ' + item.dr, color: 'emerald' });
            }
            return results;
        },

        // Coin Purse & Wallet State
        wallet: {!! json_encode($wallet ?? ['cp' => 0, 'sp' => 0, 'gp' => 0, 'pp' => 0, 'locations' => [1,1,1,1,1], 'container_id' => null]) !!},

        calcPurseSp() {
            const cp = parseInt(this.wallet.cp) || 0;
            const sp = parseInt(this.wallet.sp) || 0;
            const gp = parseInt(this.wallet.gp) || 0;
            const pp = parseInt(this.wallet.pp) || 0;
            return Math.round(((cp * 0.1) + (sp * 1.0) + (gp * 10.0) + (pp * 100.0)) * 100) / 100;
        },

        calcPurseWeight(presetIdx) {
            const totalCoins = (parseInt(this.wallet.cp) || 0) + (parseInt(this.wallet.sp) || 0) + (parseInt(this.wallet.gp) || 0) + (parseInt(this.wallet.pp) || 0);
            const rawWeight = Math.round(totalCoins * 0.01 * 100) / 100;
            if (rawWeight <= 0) return 0.0;
            if (presetIdx === undefined || presetIdx === null) {
                return rawWeight;
            }

            const items = this.equipmentItems || [];
            const containerMap = {};
            items.forEach(it => {
                const key = it.uid || it.id;
                if (key) containerMap[key] = it;
            });

            const isStowed = (it) => {
                let current = it;
                let visited = {};
                while (current) {
                    const locs = current.locations || [1,1,1,1,1];
                    const loc = parseInt(locs[presetIdx] ?? current.location ?? 1);
                    if (loc === 0) return true;
                    const cId = current.container_id;
                    if (!cId || !containerMap[cId] || visited[cId]) {
                        break;
                    }
                    visited[cId] = true;
                    current = containerMap[cId];
                }
                return false;
            };

            const cId = this.wallet.container_id;
            if (cId && containerMap[cId]) {
                if (isStowed(containerMap[cId])) {
                    return 0.0;
                }
                return rawWeight;
            }

            const locs = this.wallet.locations || [1, 1, 1, 1, 1];
            const loc = parseInt(locs[presetIdx] ?? this.wallet.location ?? 1);
            if (loc === 0) {
                return 0.0;
            } else if (loc === 2) {
                return Math.round(rawWeight * 0.5 * 100) / 100;
            } else {
                return rawWeight;
            }
        },

        setPurseLocation(presetIndex, newLoc) {
            newLoc = parseInt(newLoc);
            if (!this.wallet.locations) {
                this.wallet.locations = [1, 1, 1, 1, 1];
            }
            this.wallet.locations[presetIndex] = newLoc;
            this.wallet.location = this.wallet.locations[0];
        },

        optimizePurseCoins() {
            const totalSp = this.calcPurseSp();
            const cu = Math.round(totalSp * 10);
            const pp = Math.floor(cu / 1000);
            const rem1 = cu % 1000;
            const gp = Math.floor(rem1 / 100);
            const rem2 = rem1 % 100;
            const sp = Math.floor(rem2 / 10);
            const cp = rem2 % 10;
            this.wallet.cp = cp;
            this.wallet.sp = sp;
            this.wallet.gp = gp;
            this.wallet.pp = pp;
        },

        isItemContainer(item) {
            if (item.is_container || item.IsContainer) return true;
            const subtype = parseInt(item.subtype || item.Subtype) || 0;
            const name = (item.name || item.Name || '').toLowerCase();
            if (subtype === 24) return true;
            return /backpack|pouch|sack|chest|barrel|quiver|scabbard|saddlebag|haversack|bag of/i.test(name);
        },

        getAllowedLocations(item) {
            const type = parseInt(item.item_type_id || item.ItemTypeID || item.Type || 0);
            const subtype = parseInt(item.subtype || item.Subtype || 0);
            const name = (item.name || item.Name || '').toLowerCase();
            const traits = (item.traits || item.Traits || item.custom_traits || '').toLowerCase();
            const config = (item.config || item.config_string || item.Config || '').toLowerCase();

            // 1. Buildings (Type 7 / Subtypes 57, 58)
            if (type === 7 || subtype === 57 || subtype === 58 || /house|manor|tower|castle|estate|temple|inn|tavern|shop|farm|warehouse/i.test(name)) {
                return [{ value: 0, label: '📦 Stowed (At Property)' }];
            }

            // 2. Mounts & Vehicles (Type 6, Subtypes 25, 26, 27, 71)
            if (type === 6 || [25, 26, 27, 71].includes(subtype) || /horse|mule|donkey|pony|camel|wagon|cart|carriage|ship|boat|galley|canoe|aircraft|airship/i.test(name)) {
                if (subtype !== 28 && !/saddlebag|bridle|harness|bit and bridle|saddle/i.test(name)) {
                    return [{ value: 0, label: '📦 Stowed (At Stables/Dock)' }];
                }
            }

            // 3. Services (Type 8)
            if (type === 8 || [29, 30, 32, 33, 34].includes(subtype)) {
                return [{ value: 0, label: '📦 Stowed (Purchased Service)' }];
            }

            // 4. Siege Weapons (Subtype 10)
            if (subtype === 10 || /catapult|ballista|trebuchet|ram|siege/i.test(name)) {
                return [{ value: 1, label: '🎒 Carried (Towed)' }, { value: 0, label: '📦 Stowed' }];
            }

            // 5. Bulk Containers
            if (/barrel|chest|crate|iron safe/i.test(name)) {
                return [{ value: 1, label: '🎒 Carried (Hauled)' }, { value: 0, label: '📦 Stowed' }];
            }

            // 6. Wearable Containers
            if (this.isItemContainer(item)) {
                return [{ value: 2, label: '🛡️ Equipped (Worn)' }, { value: 1, label: '🎒 Carried' }, { value: 0, label: '📦 Stowed' }];
            }

            // 7. Armor, Weapons, Clothes, Foci, Jewelry, Magic Wearables
            const isEquippableType = [2, 3, 4, 9, 10].includes(type);
            const isEquippableSubtype = [6, 7, 9, 11, 12, 13, 14, 15, 16, 17, 18, 19, 40, 41, 42, 43, 44, 45, 46, 47, 48, 49, 50].includes(subtype);
            const hasEquippableTraits = traits.includes('weapon {') || traits.includes('weapon{') ||
                                        traits.includes('armor {') || traits.includes('armor{') ||
                                        traits.includes('shield {') || traits.includes('shield{') ||
                                        traits.includes('def {') || traits.includes('def{');
            const hasEquippableName = /\b(sword|blade|dagger|axe|bow|crossbow|mace|hammer|spear|halberd|glaive|flail|morningstar|scimitar|rapier|greatsword|shortsword|longsword|bastard sword|quarterstaff|javelin|dart|sling|whip|trident|lance|scythe|club|staff|katana|wakizashi|tanto|naginata|falchion|kukri|estoc|dirk|pike|polearm|warhammer|pick|morning star|greatclub|shortbow|longbow|shield|buckler|pavise|targe|armor|mail|plate|cuirass|greaves|hauberk|brigandine|gambeson|padded|leather|scale|splint|chainmail|full plate|breastplate|chain shirt|half plate|hide armor|studded leather|tunic|tabard|robe|cloak|cape|boots|shoes|sandals|slippers|gloves|gauntlets|bracers|belt|girdle|sash|helm|helmet|coif|cap|hat|crown|circlet|tiara|hood|mask|ring|amulet|necklace|pendant|brooch|medallion|periapt|talisman|scarf|vest|pants|breeches|trousers|skirt|kilt|shirt|doublet|jerkin|surcoat|scabbard|sheath|holster|goggles|spectacles|monocle)\b/i.test(name + ' ' + config);

            if (isEquippableType || isEquippableSubtype || hasEquippableTraits || hasEquippableName) {
                return [{ value: 2, label: '🛡️ Equipped (Worn/Wielded)' }, { value: 1, label: '🎒 Carried' }, { value: 0, label: '📦 Stowed' }];
            }

            // 8. General Goods
            return [{ value: 1, label: '🎒 Carried' }, { value: 0, label: '📦 Stowed' }];
        },

        getAvailableContainers(item) {
            const itemUid = item.uid || item.id;
            return this.equipmentItems.filter(c => {
                const cUid = c.uid || c.id;
                return this.isItemContainer(c) && cUid !== itemUid && c.container_id !== itemUid;
            });
        },

        getContainerName(containerId) {
            if (!containerId) return '';
            const c = this.equipmentItems.find(it => (it.uid || it.id) === containerId);
            return c ? (c.name || c.Name) : '';
        },

        setItemLocation(item, presetIndex, newLoc) {
            newLoc = parseInt(newLoc);
            if (!item.locations) {
                item.locations = [1, 1, 1, 1, 1];
            }
            item.locations[presetIndex] = newLoc;
            item.location = item.locations[0];
            if (newLoc === 2 && !item.slot) {
                item.slot = this.autoDetectItemSlot(item);
                if (!item.slots) item.slots = {};
                item.slots[presetIndex] = item.slot;
            }
        },

        getAvailableSlotsForCharacter() {
            const bodyTypeId = parseInt(this.characterBodyType) || 1;
            const bodyRow = (this.refBodyTypes || []).find(b => parseInt(b.ID) === bodyTypeId);
            const bodyTraits = (bodyRow?.Traits || '').toLowerCase();
            const natAttacksStr = (this.characterNaturalAttacks || '').toLowerCase();

            const isGenericOrBiped = (bodyTypeId === 0 || bodyTypeId === 1 || bodyTypeId === 2 || bodyTypeId === 8 || bodyTypeId === 9);
            const hasHead = natAttacksStr.includes('head') || isGenericOrBiped;
            const hasArm = natAttacksStr.includes('arm') || isGenericOrBiped;
            const hasLeg = natAttacksStr.includes('leg') || isGenericOrBiped;

            const leftSlots = [];
            const rightSlots = [];

            // --- LEFT OF OUTLINE ---
            // 1. Head/Helmet (From Head natural attack)
            if (hasHead) {
                leftSlots.push({ key: 'head', name: 'Head/Helmet', icon: '🪖', side: 'left', category: 'head' });
            }
            // 2. Eyes/Lenses (From Head natural attack)
            if (hasHead) {
                leftSlots.push({ key: 'eyes', name: 'Eyes/Lenses', icon: '🥽', side: 'left', category: 'head' });
            }
            // 3. Neck/Necklace (From WearNecklace on BodyType)
            if (bodyTraits.includes('wearnecklace') || [0, 1, 2, 3, 4, 5, 6, 8, 9, 11].includes(bodyTypeId)) {
                leftSlots.push({ key: 'necklace', name: 'Neck/Necklace', icon: '📿', side: 'left', category: 'neck' });
            }
            // 4. Shoulders/Cloak (From WearCloak on BodyType)
            if (bodyTraits.includes('wearcloak') || [0, 1, 8].includes(bodyTypeId)) {
                leftSlots.push({ key: 'cloak', name: 'Shoulders/Cloak', icon: '🧥', side: 'left', category: 'shoulders' });
            }
            // 5. Arms/Bracers (From Arm natural attack)
            if (hasArm) {
                leftSlots.push({ key: 'bracers', name: 'Arms/Bracers', icon: '🛡️', side: 'left', category: 'arms' });
            }
            // 6. Hands/Gloves (From Arm natural attack)
            if (hasArm) {
                leftSlots.push({ key: 'gloves', name: 'Hands/Gloves', icon: '🧤', side: 'left', category: 'hands' });
            }
            // 7. Odd-numbered ring(s)
            if (hasArm) {
                leftSlots.push({ key: 'ring_1', name: 'Ring 1 (Left)', icon: '💍', side: 'left', category: 'rings' });
            }

            // --- RIGHT OF OUTLINE ---
            // 1. Body/Clothing (From WearClothing on BodyType)
            if (bodyTraits.includes('wearclothing') || [0, 1, 2, 8, 9].includes(bodyTypeId)) {
                rightSlots.push({ key: 'clothing', name: 'Body/Clothing', icon: '👔', side: 'right', category: 'clothing' });
            }
            // 2. Torso/Armor (From WearArmor on BodyType)
            if (bodyTraits.includes('weararmor') || [0, 1, 2, 3, 4, 5, 6, 8, 9].includes(bodyTypeId)) {
                rightSlots.push({ key: 'armor', name: 'Torso/Armor', icon: '🛡️', side: 'right', category: 'armor' });
            }
            // 3. Main Hand (From Arm natural attack)
            if (hasArm) {
                rightSlots.push({ key: 'main_hand', name: 'Main Hand', icon: '⚔️', side: 'right', category: 'held' });
            }
            // 4. Off Hand (From Arm natural attack)
            if (hasArm) {
                rightSlots.push({ key: 'off_hand', name: 'Off Hand', icon: '🛡️', side: 'right', category: 'held' });
            }
            // 5. Even-numbered ring(s)
            if (hasArm) {
                rightSlots.push({ key: 'ring_2', name: 'Ring 2 (Right)', icon: '💍', side: 'right', category: 'rings' });
            }
            // 6. Waist/Belt (From WearBelt on BodyType)
            if (bodyTraits.includes('wearbelt') || [0, 1, 2, 8, 9].includes(bodyTypeId)) {
                rightSlots.push({ key: 'belt', name: 'Waist/Belt', icon: '🥋', side: 'right', category: 'waist' });
            }
            // 7. Feet/Boots (From Leg natural attack)
            if (hasLeg) {
                rightSlots.push({ key: 'boots', name: 'Feet/Boots', icon: '👢', side: 'right', category: 'feet' });
            }
            // Saddle / Mount Gear (From WearSaddle on BodyType)
            if (bodyTraits.includes('wearsaddle') || [3, 4, 5, 6, 8, 9, 10].includes(bodyTypeId)) {
                rightSlots.push({ key: 'saddle', name: 'Back/Saddle', icon: '🐎', side: 'right', category: 'mount' });
            }

            return [...leftSlots, ...rightSlots];
        },

        getAvailableSlotsLeft() {
            return this.getAvailableSlotsForCharacter().filter(s => s.side === 'left');
        },

        getAvailableSlotsRight() {
            return this.getAvailableSlotsForCharacter().filter(s => s.side === 'right');
        },

        getBodyTypeInfo() {
            const bId = parseInt(this.characterBodyType) || 1;
            const bRow = (this.refBodyTypes || []).find(b => parseInt(b.ID) === bId);
            return {
                id: bId,
                name: bRow?.Description || 'Biped',
                traits: bRow?.Traits || '',
                race: this.characterRaceName || 'Human'
            };
        },

        autoDetectItemSlot(item) {
            if (!item) return null;
            const type = parseInt(item.item_type_id || item.ItemTypeID || item.Type || 0);
            const subtype = parseInt(item.subtype || item.Subtype || 0);
            const name = (item.name || item.Name || '').toLowerCase();
            const traits = (item.traits || item.Traits || item.custom_traits || '').toLowerCase();

            // 1. Head / Helmet
            if ([15, 42, 64].includes(subtype) || traits.includes('wearhelmet') || /\b(helm|helmet|coif|hat|cap|circlet|crown|tiara|hood|mask|headband)\b/i.test(name)) return 'head';

            // 2. Eyes / Lenses
            if ([47, 66].includes(subtype) || traits.includes('wearlens') || /\b(goggles|lenses|lens|spectacles|monocle|glasses|eyepatch|visor)\b/i.test(name)) return 'eyes';

            // 3. Neck / Necklace
            if ([37, 51, 60].includes(subtype) || traits.includes('wearnecklace') || /\b(necklace|amulet|pendant|collar|torc|choker|periapt|medallion|brooch|talisman|holy symbol)\b/i.test(name)) return 'necklace';

            // 4. Shoulders / Cloak
            if ([19, 46].includes(subtype) || traits.includes('wearcloak') || /\b(cloak|cape|mantle|shawl|poncho)\b/i.test(name)) return 'cloak';

            // 5. Body / Clothing (Checked BEFORE armor to avoid Subtype 14 matching armor traits)
            if ([14].includes(subtype) || traits.includes('wearclothing') || /\b(robe|tunic|vest|doublet|tabard|shirt|dress|garb|outfit|clothes|cassock|breeches|trousers|pants|skirt|kilt|jerkin|surcoat|clothing)\b/i.test(name)) return 'clothing';

            // 6. Arms / Bracers
            if ([36, 52].includes(subtype) || traits.includes('wearbracer') || /\b(bracers|bracer|vambraces|armbands|cuffs)\b/i.test(name)) return 'bracers';

            // 7. Hands / Gloves
            if ([16, 43].includes(subtype) || traits.includes('wearglove') || /\b(gloves|gauntlets|mittens|handwraps)\b/i.test(name)) return 'gloves';

            // 8. Rings
            if ([35, 50].includes(subtype) || traits.includes('wearring') || /\b(ring|band|signet)\b/i.test(name)) return 'ring_1';

            // 9. Feet / Boots (Checked BEFORE weapons as footwear replaces leg attacks and has weapon traits)
            if ([17, 44].includes(subtype) || traits.includes('wearshoe') || /\b(boots|shoes|sandals|slippers|greaves|moccasins|sabaton|sabators|footwraps)\b/i.test(name)) return 'boots';

            // 10. Waist / Belt
            if ([18, 45].includes(subtype) || traits.includes('wearbelt') || /\b(belt|girdle|sash|baldric)\b/i.test(name)) return 'belt';

            // 11. Shields -> Off Hand
            if (subtype === 9 || traits.includes('shield {') || traits.includes('shield{') || /\b(shield|buckler|pavise|targe)\b/i.test(name)) return 'off_hand';

            // 12. Torso / Armor (Excluding clothing subtype 14)
            if (([11, 12, 13, 41].includes(subtype) || traits.includes('weararmor') || (traits.includes('armor {') && !traits.includes('qual=lt; dr=0')) || /\b(armor|mail|plate|cuirass|hauberk|brigandine|gambeson|breastplate|chain shirt|half plate|full plate|barding)\b/i.test(name)) && subtype !== 14) return 'armor';

            // 13. Weapons -> Main Hand
            if (([6, 7, 40, 48, 49, 59, 61, 62, 63, 65].includes(subtype) || type === 2 || (traits.includes('weapon {') && !traits.includes('nat;')) || traits.includes('usetool') || /\b(sword|blade|dagger|axe|bow|crossbow|mace|hammer|spear|staff|wand|rod|dorje|longsword|shortsword|greatsword|scimitar|rapier|halberd|glaive|flail|morningstar)\b/i.test(name)) && ![17, 44, 14, 15, 42].includes(subtype)) return 'main_hand';

            // 14. Saddle / Mount Gear
            if (subtype === 28 || traits.includes('wearsaddle') || /\b(saddle|harness|barding|pack saddle|riding saddle)\b/i.test(name)) return 'saddle';

            return null;
        },

        normalizeSlotKey(rawSlot) {
            if (!rawSlot || typeof rawSlot !== 'string') return null;
            const s = rawSlot.toLowerCase().trim();
            if (s === 'carried' || s === 'none' || s === 'stowed' || s === 'inventory' || s === '') return null;
            if (s === 'head' || s === 'helmet' || s === 'head_under') return 'head';
            if (s === 'eyes' || s === 'face' || s === 'lenses' || s === 'goggles') return 'eyes';
            if (s === 'neck' || s === 'necklace' || s === 'amulet') return 'necklace';
            if (s === 'shoulders' || s === 'cloak' || s === 'cape' || s === 'mantle') return 'cloak';
            if (s === 'arms' || s === 'bracers' || s === 'bracer' || s === 'vambraces') return 'bracers';
            if (s === 'hands' || s === 'gloves' || s === 'glove' || s === 'gauntlets') return 'gloves';
            if (s === 'ring_1' || s === 'ring_left' || s === 'ring1' || s === 'left_ring') return 'ring_1';
            if (s === 'ring_2' || s === 'ring_right' || s === 'ring2' || s === 'right_ring') return 'ring_2';
            if (s === 'ring_3' || s === 'ring3') return 'ring_3';
            if (s === 'ring_4' || s === 'ring4') return 'ring_4';
            if (s === 'clothing' || s === 'body' || s === 'torso_over' || s === 'torso_under' || s === 'undergarment' || s === 'overgarment' || s === 'robe' || s === 'clothes') return 'clothing';
            if (s === 'armor' || s === 'torso' || s === 'chest' || s === 'body_armor' || s === 'barding') return 'armor';
            if (s === 'main_hand' || s === 'mainhand' || s === 'weapon' || s === 'primary_hand' || s === 'right_hand') return 'main_hand';
            if (s === 'off_hand' || s === 'offhand' || s === 'shield' || s === 'secondary_hand' || s === 'left_hand') return 'off_hand';
            if (s === 'waist' || s === 'belt' || s === 'girdle') return 'belt';
            if (s === 'feet' || s === 'boots' || s === 'shoes' || s === 'footwear' || s === 'legs' || s === 'legs_under' || s === 'legs_over') return 'boots';
            if (s === 'saddle' || s === 'mount' || s === 'back') return 'saddle';

            const validSlots = ['head', 'eyes', 'necklace', 'cloak', 'bracers', 'gloves', 'ring_1', 'ring_2', 'ring_3', 'ring_4', 'clothing', 'armor', 'main_hand', 'off_hand', 'belt', 'boots', 'saddle'];
            if (validSlots.includes(s)) return s;
            return null;
        },

        getItemSlotInPreset(item, presetIdx) {
            if (!item) return null;
            const p = presetIdx !== undefined ? presetIdx : this.modalActivePreset;
            const locs = item.locations || [1, 1, 1, 1, 1];
            if (parseInt(locs[p] ?? item.location ?? 1) !== 2) {
                return null;
            }
            if (item.slots && item.slots[p]) {
                const norm = this.normalizeSlotKey(item.slots[p]);
                if (norm) return norm;
            }
            if (item.slot) {
                const norm = this.normalizeSlotKey(item.slot);
                if (norm) return norm;
            }
            return this.autoDetectItemSlot(item);
        },

        getEquippedItemForSlot(slotKey, presetIdx) {
            const p = presetIdx !== undefined ? presetIdx : this.modalActivePreset;
            return (this.equipmentItems || []).find(it => {
                const locs = it.locations || [1, 1, 1, 1, 1];
                if (parseInt(locs[p] ?? it.location ?? 1) !== 2) return false;
                return this.getItemSlotInPreset(it, p) === slotKey;
            }) || null;
        },

        isSlotEquipped(slotKey) {
            return Boolean(this.getEquippedItemForSlot(slotKey, this.modalActivePreset));
        },

        getEligibleItemsForSlot(slotKey) {
            return (this.equipmentItems || []).filter(item => {
                // If this item is currently assigned or auto-detected for this slot in the active preset, always include it
                const currentSlot = this.getItemSlotInPreset(item, this.modalActivePreset);
                if (currentSlot === slotKey) {
                    return true;
                }

                const type = parseInt(item.item_type_id || item.ItemTypeID || item.Type || 0);
                const subtype = parseInt(item.subtype || item.Subtype || 0);
                const name = (item.name || item.Name || '').toLowerCase();
                const traits = (item.traits || item.Traits || item.custom_traits || '').toLowerCase();

                if (slotKey === 'head') {
                    return [15, 42, 64].includes(subtype) || traits.includes('wearhelmet') || /\b(helm|helmet|coif|hat|cap|circlet|crown|tiara|hood|mask|headband|morion|bascinet|sallet|armet|kettle hat)\b/i.test(name);
                }
                if (slotKey === 'eyes') {
                    return [47, 66].includes(subtype) || traits.includes('wearlens') || /\b(goggles|lenses|lens|spectacles|monocle|glasses|eyepatch|visor)\b/i.test(name);
                }
                if (slotKey === 'necklace') {
                    return [37, 51, 60].includes(subtype) || traits.includes('wearnecklace') || /\b(necklace|amulet|pendant|collar|torc|choker|periapt|medallion|brooch|talisman|holy symbol)\b/i.test(name);
                }
                if (slotKey === 'cloak') {
                    return [19, 46].includes(subtype) || traits.includes('wearcloak') || /\b(cloak|cape|mantle|shawl|poncho|shroud)\b/i.test(name);
                }
                if (slotKey === 'clothing') {
                    return [14].includes(subtype) || traits.includes('wearclothing') || (/\b(robe|tunic|vest|doublet|tabard|shirt|dress|garb|outfit|clothes|cassock|breeches|trousers|pants|skirt|kilt|jerkin|surcoat|clothing)\b/i.test(name) && ![11, 12, 13, 41].includes(subtype));
                }
                if (slotKey === 'armor') {
                    return ([11, 12, 13, 41].includes(subtype) || traits.includes('weararmor') || (traits.includes('armor {') && !traits.includes('qual=lt; dr=0') && subtype !== 14) || /\b(armor|mail|plate|cuirass|hauberk|brigandine|gambeson|breastplate|chain shirt|half plate|full plate|barding)\b/i.test(name)) && subtype !== 14;
                }
                if (slotKey === 'bracers') {
                    return [36, 52].includes(subtype) || traits.includes('wearbracer') || /\b(bracers|bracer|vambraces|armbands|cuffs|wristguards)\b/i.test(name);
                }
                if (slotKey === 'gloves') {
                    return [16, 43].includes(subtype) || traits.includes('wearglove') || /\b(gloves|gauntlets|mittens|handwraps|claws)\b/i.test(name);
                }
                if (slotKey === 'ring_1' || slotKey === 'ring_2' || slotKey === 'ring_3' || slotKey === 'ring_4') {
                    return [35, 50].includes(subtype) || traits.includes('wearring') || /\b(ring|band|signet)\b/i.test(name);
                }
                if (slotKey === 'main_hand') {
                    return ([6, 7, 9, 10, 40, 48, 49, 59, 61, 62, 63, 65].includes(subtype) || type === 2 || (traits.includes('weapon {') && !traits.includes('nat;') && ![17, 44, 15, 42, 16, 43].includes(subtype)) || traits.includes('shield {') || traits.includes('usetool') || /\b(sword|blade|dagger|axe|bow|crossbow|mace|hammer|spear|halberd|glaive|flail|morningstar|scimitar|rapier|greatsword|shortsword|longsword|quarterstaff|javelin|dart|sling|whip|trident|lance|scythe|club|staff|shield|buckler|rod|wand|dorje|torch|lantern|tool)\b/i.test(name)) && ![17, 44, 14, 15, 42].includes(subtype);
                }
                if (slotKey === 'off_hand') {
                    return ([6, 7, 8, 9, 10, 40, 48, 49, 59, 61, 62, 63, 65].includes(subtype) || type === 2 || (traits.includes('weapon {') && !traits.includes('nat;') && ![17, 44, 15, 42, 16, 43].includes(subtype)) || traits.includes('shield {') || traits.includes('usetool') || /\b(shield|buckler|targe|pavise|sword|blade|dagger|axe|mace|hammer|spear|quarterstaff|quiver|torch|lantern|implement|rod|wand)\b/i.test(name)) && ![17, 44, 14, 15, 42].includes(subtype);
                }
                if (slotKey === 'belt') {
                    return [18, 45].includes(subtype) || traits.includes('wearbelt') || /\b(belt|girdle|sash|baldric|cincture|cord)\b/i.test(name);
                }
                if (slotKey === 'boots') {
                    return [17, 44].includes(subtype) || traits.includes('wearshoe') || /\b(boots|shoes|sandals|slippers|moccasins|greaves|sabaton|sabators|footwraps)\b/i.test(name);
                }
                if (slotKey === 'saddle') {
                    return subtype === 28 || traits.includes('wearsaddle') || /\b(saddle|harness|barding|pack saddle|riding saddle|military saddle|exotic saddle|bridle|bit and bridle)\b/i.test(name);
                }

                return false;
            });
        },

        assignItemToSlot(slotKey, itemUid) {
            const p = this.modalActivePreset;
            if (!itemUid) {
                (this.equipmentItems || []).forEach(it => {
                    const locs = it.locations || [1, 1, 1, 1, 1];
                    if (parseInt(locs[p] ?? it.location ?? 1) === 2 && this.getItemSlotInPreset(it, p) === slotKey) {
                        if (!it.locations) it.locations = [1, 1, 1, 1, 1];
                        it.locations[p] = 1;
                        if (it.slots && it.slots[p]) delete it.slots[p];
                        if (it.slot === slotKey) it.slot = null;
                    }
                });
                return;
            }

            const targetItem = (this.equipmentItems || []).find(it => (it.uid || it.id) === itemUid);
            if (!targetItem) return;

            (this.equipmentItems || []).forEach(it => {
                if ((it.uid || it.id) !== itemUid) {
                    const locs = it.locations || [1, 1, 1, 1, 1];
                    if (parseInt(locs[p] ?? it.location ?? 1) === 2 && this.getItemSlotInPreset(it, p) === slotKey) {
                        if (!it.locations) it.locations = [1, 1, 1, 1, 1];
                        it.locations[p] = 1;
                        if (it.slots && it.slots[p]) delete it.slots[p];
                        if (it.slot === slotKey) it.slot = null;
                    }
                }
            });

            if (!targetItem.locations) targetItem.locations = [1, 1, 1, 1, 1];
            targetItem.locations[p] = 2;
            targetItem.slot = slotKey;
            if (!targetItem.slots) targetItem.slots = {};
            targetItem.slots[p] = slotKey;
        },

        removeItem(index) {
            this.equipmentItems.splice(index, 1);
        },

        decrementItemQty(idx) {
            const item = this.equipmentItems[idx];
            if (!item) return;
            if (item.qty > 1) {
                item.qty--;
            } else {
                this.removeItem(idx);
            }
        },

        isItemStackable(item) {
            if (!item) return false;
            if (item.is_stackable !== undefined && item.is_stackable !== null) {
                return Boolean(item.is_stackable);
            }
            if (item.is_container || Boolean(item.IsContainer)) {
                return false;
            }

            const name = (item.name || item.Name || '').toLowerCase();
            const typeId = parseInt(item.item_type_id || item.ItemTypeID || item.Type || 0);
            const subtypeId = parseInt(item.subtype || item.Subtype || 0);
            const traits = (item.traits || item.Traits || '').toLowerCase();

            // Ammunition is always stackable
            if (subtypeId === 8 || traits.includes('ammo') || /\b(arrow|bolt|bullet|blowgun needle|sling stone|sling bullet)\b/i.test(name)) {
                return true;
            }

            // Weapons, armor, mounts/vehicles, buildings, services, foci, tools are non-stackable
            if (typeId === 2 || [6, 7, 9, 10, 40].includes(subtypeId)) return false;
            if (typeId === 3 || (subtypeId >= 11 && subtypeId <= 19) || (subtypeId >= 41 && subtypeId <= 46)) return false;
            if (typeId === 4 || (subtypeId >= 59 && subtypeId <= 65)) return false;
            if (typeId === 6 || [25, 26, 27, 71].includes(subtypeId)) return false;
            if (typeId === 7 || [57, 58].includes(subtypeId)) return false;
            if (typeId === 8) return false;
            if ([20, 21].includes(subtypeId)) return false;

            // Trade goods, valuables (gems/bullion/coins), consumables
            if (typeId === 1 || [1, 2, 3, 4].includes(subtypeId)) return true;
            if (typeId === 9 || (subtypeId >= 51 && subtypeId <= 56) || Boolean(item.is_valuable)) return true;
            if ([22, 29, 39, 72].includes(subtypeId)) return true;

            // Common expendable consumables & supplies
            if (/\b(ration|rations|torch|candle|chalk|iron spike|piton|bandage|potion|elixir|oil|phial|vial|flask|grain|herb|spice|cloth|flour|meal|salt|food|feed|water|wine|ale|beer|cider|mead|cheese|bread|meat|fish|herring|apple|berry|fruit)\b/i.test(name)) {
                return true;
            }

            return false;
        },

        splitNonStackableItem(idx) {
            const item = this.equipmentItems[idx];
            if (!item || item.qty <= 1) return;
            const totalQty = parseInt(item.qty);
            item.qty = 1;
            item.is_stackable = false;
            for (let i = 1; i < totalQty; i++) {
                const clone = JSON.parse(JSON.stringify(item));
                clone.uid = 'item_split_' + Date.now() + '_' + i + '_' + Math.random().toString(36).substr(2, 4);
                clone.id = clone.uid;
                clone.qty = 1;
                clone.is_stackable = false;
                this.equipmentItems.splice(idx + i, 0, clone);
            }
        },

        async splitStackableItem(idx) {
            const item = this.equipmentItems[idx];
            if (!item || item.qty <= 1) return;
            const promptVal = await window.rolPrompt('How many units would you like to split into a new stack?', '1', { title: 'Split Stack', confirmText: 'Split' });
            if (promptVal === null) return;
            const splitQty = parseInt(promptVal);
            if (isNaN(splitQty) || splitQty <= 0 || splitQty >= item.qty) {
                window.rolToast('Please enter a valid amount between 1 and ' + (item.qty - 1) + '.', 'warning');
                return;
            }
            item.qty -= splitQty;
            const clone = JSON.parse(JSON.stringify(item));
            clone.uid = 'item_stack_' + Date.now() + '_' + Math.random().toString(36).substr(2, 4);
            clone.id = clone.uid;
            clone.qty = splitQty;
            clone.is_stackable = true;
            this.equipmentItems.splice(idx + 1, 0, clone);
        },

        addCustomItemToInventory() {
            if (!this.customItem.name.trim()) return;
            const isCont = Boolean(this.customItem.is_container);
            const tempItem = { name: this.customItem.name.trim(), is_container: isCont };
            const allowed = this.getAllowedLocations(tempItem);
            const defaultLoc = isCont ? 2 : (allowed.some(l => l.value === 2) ? 2 : 1);
            const qty = parseInt(this.customItem.qty) || 1;
            const isStackable = this.isItemStackable(tempItem);

            if (!isStackable && qty > 1) {
                for (let i = 0; i < qty; i++) {
                    const uid = 'item_custom_' + Date.now() + '_' + i;
                    this.equipmentItems.push({
                        uid: uid,
                        id: uid,
                        item_id: null,
                        name: this.customItem.name.trim(),
                        qty: 1,
                        unit_price: parseFloat(this.customItem.unit_price) || 0,
                        unit_weight: parseFloat(this.customItem.unit_weight) || 0,
                        is_container: isCont,
                        is_stackable: false,
                        container_id: null,
                        locations: [defaultLoc, defaultLoc, defaultLoc, defaultLoc, defaultLoc],
                        location: defaultLoc,
                        item_type_id: null,
                        subtype: null
                    });
                }
            } else {
                const uid = 'item_custom_' + Date.now();
                this.equipmentItems.push({
                    uid: uid,
                    id: uid,
                    item_id: null,
                    name: this.customItem.name.trim(),
                    qty: qty,
                    unit_price: parseFloat(this.customItem.unit_price) || 0,
                    unit_weight: parseFloat(this.customItem.unit_weight) || 0,
                    is_container: isCont,
                    is_stackable: isStackable,
                    container_id: null,
                    locations: [defaultLoc, defaultLoc, defaultLoc, defaultLoc, defaultLoc],
                    location: defaultLoc,
                    item_type_id: null,
                    subtype: null
                });
            }
            this.customItem = {
                name: '',
                qty: 1,
                unit_price: 0,
                unit_weight: 0,
                is_container: false
            };
            this.showAddCustomItem = false;
        },

        calcPresetWeight(presetIdx) {
            let total = this.calcPurseWeight(presetIdx);
            const items = this.equipmentItems || [];
            const containerMap = {};
            items.forEach(it => {
                const key = it.uid || it.id;
                if (key) containerMap[key] = it;
            });

            const isStowed = (it) => {
                let current = it;
                let visited = {};
                while (current) {
                    const locs = current.locations || [1,1,1,1,1];
                    const loc = parseInt(locs[presetIdx] ?? current.location ?? 1);
                    if (loc === 0) return true;
                    const cId = current.container_id;
                    if (!cId || !containerMap[cId] || visited[cId]) {
                        break;
                    }
                    visited[cId] = true;
                    current = containerMap[cId];
                }
                return false;
            };

            items.forEach(it => {
                if (isStowed(it)) {
                    return;
                }
                const qty = parseInt(it.qty) || 1;
                const unitW = parseFloat(it.unit_weight || it.BaseWeight) || 0.0;
                const locs = it.locations || [1,1,1,1,1];
                const loc = parseInt(locs[presetIdx] ?? it.location ?? 1);

                if (it.container_id && containerMap[it.container_id]) {
                    total += qty * unitW;
                } else if (loc === 2) {
                    total += (qty * unitW) * 0.5;
                } else {
                    total += (qty * unitW);
                }
            });
            return total;
        },

        // Level Up state
        lvlStep: 1,
        lvlCopyFromLevel: '',
        earlierLevelsList: earlierLevelsList || [],
        lvlSpellSearch: '',
        bonusSkillPtsPerLevel: {{ (int)($calc['skill_points']['bonus_per_level'] ?? 0) }},
        lvlData: {
            selectedClassId: initialClassId,
            remainingIp: 5 + initialLeftoverIp,
            remainingSp: (classesMap[initialClassId] ? parseInt(classesMap[initialClassId].SkillPtsPerLevel || classesMap[initialClassId].SkillPts || 2) : 2) + {{ (int)($calc['skill_points']['bonus_per_level'] ?? 0) }},
            improvements: {},
            skills: {},
            selectedSpells: {},
            selectedSpellOptions: {}
        },

        onLvlClassChanged(clsId, spPerLvl) {
            this.lvlData.selectedClassId = clsId;
            this.lvlData.skills = {};
            const baseSp = spPerLvl !== undefined ? spPerLvl : (classesMap[clsId] ? parseInt(classesMap[clsId].SkillPtsPerLevel || 2) : 2);
            this.lvlData.remainingSp = baseSp + this.bonusSkillPtsPerLevel;
        },

        copyLvlSkillAllocations(sourceKey) {
            if (!sourceKey) return;
            const source = this.earlierLevelsList.find(e => String(e.level) === String(sourceKey));
            if (!source || !source.allocations) return;

            const clsId = this.lvlData.selectedClassId;
            const maxSp = (classesMap[clsId] ? parseInt(classesMap[clsId].SkillPtsPerLevel || 2) : 2) + this.bonusSkillPtsPerLevel;
            this.lvlData.skills = {};
            this.lvlData.remainingSp = maxSp;

            const accessForClass = skillAccessByClass[clsId] || {};
            for (const [sId, r] of Object.entries(source.allocations)) {
                const numRank = parseFloat(r) || 0;
                if (numRank <= 0) continue;
                const accessCode = accessForClass[sId];
                if (Object.keys(accessForClass).length > 0 && accessCode === undefined) continue;
                const isPrimary = (accessCode == 1 || accessCode === '1' || accessCode === 'Primary');
                const maxRankForSkill = isPrimary ? 1.0 : 0.5;
                const targetRank = Math.min(numRank, maxRankForSkill);

                let applied = 0;
                while (applied + 0.5 <= targetRank + 0.001) {
                    if (this.canIncLvlSkill(sId, 0.5, isPrimary ? 'Primary' : 'Secondary')) {
                        this.adjustSkill(sId, 0.5, isPrimary ? 'Primary' : 'Secondary');
                        applied += 0.5;
                    } else {
                        break;
                    }
                }
            }
        },

        isSpellKnown(spellId) {
            return knownSpellIds.includes(parseInt(spellId)) || knownSpellIds.includes(String(spellId)) || Boolean(this.knownSpellsData && this.knownSpellsData[spellId]);
        },

        getSpellOptionsForSpell(spellId) {
            return (this.spellOptions || rawSpellOptions || []).filter(opt => opt.SpellID == spellId);
        },

        isSpellFullyLearned(spellId) {
            if (!this.isSpellKnown(spellId)) return false;
            const opts = this.getSpellOptionsForSpell(spellId);
            if (opts.length === 0) return true;
            return opts.every(opt => this.isOptionKnown(spellId, opt.ID));
        },

        getEffectiveTrainedSkillsMap() {
            const trainedMap = {};
            for (const [sId, rawRank] of Object.entries(characterSkills || {})) {
                const added = (this.lvlData && this.lvlData.skills && this.lvlData.skills[sId]) ? parseFloat(this.lvlData.skills[sId]) : 0;
                const total = (parseFloat(rawRank) || 0) + added;
                if (total > 0 && skillsMap[sId]) {
                    const sk = skillsMap[sId];
                    trainedMap[sk.Name.toLowerCase()] = total;
                    if (sk.Abbreviation) {
                        trainedMap[sk.Abbreviation.toLowerCase()] = total;
                    }
                }
            }
            if (this.lvlData && this.lvlData.skills) {
                for (const [sId, addedRank] of Object.entries(this.lvlData.skills)) {
                    const added = parseFloat(addedRank) || 0;
                    if (added > 0 && (!characterSkills || characterSkills[sId] === undefined) && skillsMap[sId]) {
                        const sk = skillsMap[sId];
                        trainedMap[sk.Name.toLowerCase()] = added;
                        if (sk.Abbreviation) {
                            trainedMap[sk.Abbreviation.toLowerCase()] = added;
                        }
                    }
                }
            }
            return trainedMap;
        },

        isSpellEligibleForLvl(sp, trainedMap) {
            if (!sp) return false;
            const rules = parseSpellPrereqRules(sp);
            if (!rules || rules.length === 0) return true;

            for (let i = 0; i < rules.length; i++) {
                const rule = rules[i];
                let ruleSatisfied = true;
                for (let j = 0; j < rule.requiredSkills.length; j++) {
                    const req = rule.requiredSkills[j];
                    let rank = 0;
                    for (const sName in trainedMap) {
                        if (sName === req.fullNameLower || sName === req.partLower || sName.endsWith(req.suffixMatch)) {
                            rank = trainedMap[sName];
                            break;
                        }
                    }
                    if (rank < rule.minRank || rank <= 0) {
                        ruleSatisfied = false;
                        break;
                    }
                }
                if (ruleSatisfied) return true;
            }
            return false;
        },

        get filteredLvlSpells() {
            const trainedMap = this.getEffectiveTrainedSkillsMap();
            let list = (rawSpells || []).filter(sp => {
                if (this.isSpellFullyLearned(sp.ID)) return false;
                return this.isSpellEligibleForLvl(sp, trainedMap);
            });
            if (this.lvlSpellSearch.trim()) {
                const q = this.lvlSpellSearch.toLowerCase();
                list = list.filter(sp => 
                    (sp.Name && sp.Name.toLowerCase().includes(q)) || 
                    (sp.School && sp.School.toLowerCase().includes(q)) ||
                    (sp.Summary && sp.Summary.toLowerCase().includes(q)) ||
                    (sp.Description && sp.Description.toLowerCase().includes(q))
                );
            }
            return list;
        },

        isLvlSpellActive(spellId) {
            return Boolean(this.lvlData.selectedSpells[spellId]);
        },

        toggleLvlSpellBase(spellId, isChecked) {
            this.lvlData.selectedSpells[spellId] = isChecked;
            if (!isChecked && this.lvlData.selectedSpellOptions[spellId]) {
                delete this.lvlData.selectedSpellOptions[spellId];
            }
        },

        isLvlOptionSelected(spellId, optId) {
            const list = this.lvlData.selectedSpellOptions[spellId] || [];
            return list.includes(optId) || list.includes(String(optId)) || list.includes(parseInt(optId));
        },

        toggleLvlOption(spellId, optId, isChecked) {
            if (!this.lvlData.selectedSpellOptions[spellId]) {
                this.lvlData.selectedSpellOptions[spellId] = [];
            }
            const numericId = parseInt(optId);
            if (isChecked) {
                if (!this.lvlData.selectedSpellOptions[spellId].includes(numericId)) {
                    this.lvlData.selectedSpellOptions[spellId].push(numericId);
                }
                this.lvlData.selectedSpells[spellId] = true;
            } else {
                this.lvlData.selectedSpellOptions[spellId] = this.lvlData.selectedSpellOptions[spellId].filter(id => id !== numericId && id !== String(optId));
            }
        },

        getCharPrereqContext() {
            const sMap = {};
            for (const sId in characterSkills) {
                const r = parseFloat(characterSkills[sId]) || 0;
                sMap[sId] = r;
                const sk = skillsMap[sId];
                if (sk && sk.Abbreviation) {
                    sMap[sk.Abbreviation] = r;
                    sMap[sk.Abbreviation.toLowerCase()] = r;
                }
            }
            return {
                skills: sMap,
                race: charRaceName || '',
                templates: charTemplateNames || [],
                creatureType: charCreatureType || '',
                creatureSubtypes: charCreatureSubtypes || []
            };
        },

        evaluateSkillPrereq(skill) {
            if (!skill || !skill.Prereqs || !skill.Prereqs.trim()) {
                return { passed: true, unmet: [], formatted: '', raw: null };
            }
            return evaluatePrerequisiteExpression(skill.Prereqs, this.getCharPrereqContext(), skillsByAbbr, skillsMap);
        },

        getLvlPrestigeSpent() {
            let spent = 0;
            for (const sId in this.lvlData.skills) {
                const sk = skillsMap[sId];
                if (sk && Number(sk.Type) === 10) {
                    spent += parseFloat(this.lvlData.skills[sId]) || 0;
                }
            }
            return spent;
        },

        canIncLvlSkill(skillId, delta, accessType) {
            const sk = skillsMap[skillId];
            if (!sk) return false;

            // 1. Prereqs check
            const evalRes = this.evaluateSkillPrereq(sk);
            if (!evalRes.passed) return false;

            // 2. Remaining SP check
            if (this.lvlData.remainingSp < delta) return false;

            // 3. Max rank per level check (0.5 for Secondary, 1.0 for Primary)
            const cur = this.lvlData.skills[skillId] || 0;
            const maxRank = (accessType === 'Primary') ? 1.0 : 0.5;
            if (cur + delta > maxRank) return false;

            // 4. Prestige cap check (max 1.0 SP per level across all prestige skills)
            if (Number(sk.Type) === 10) {
                const prestigeSpent = this.getLvlPrestigeSpent();
                if (prestigeSpent + delta > 1.0) return false;
            }

            return true;
        },

        lvlSkillSearch: '',

        get availableClassSkills() {
            const clsId = this.lvlData.selectedClassId;
            const accessForClass = skillAccessByClass[clsId] || {};
            
            let list = (rawSkills || []).filter(s => {
                if (Object.keys(accessForClass).length > 0) {
                    return accessForClass[s.ID] !== undefined;
                }
                return true;
            });

            if (this.lvlSkillSearch && this.lvlSkillSearch.trim()) {
                const q = this.lvlSkillSearch.toLowerCase();
                list = list.filter(s => (s.Name && s.Name.toLowerCase().includes(q)) || (s.Abbreviation && s.Abbreviation.toLowerCase().includes(q)));
            }

            return list.map(s => {
                const accessType = accessForClass[s.ID] || 'Secondary';
                const currRank = characterSkills[s.ID] || characterSkills[String(s.ID)] || 0;
                const evalRes = this.evaluateSkillPrereq(s);

                return {
                    ID: s.ID,
                    Name: s.Name,
                    Abbreviation: s.Abbreviation,
                    Type: s.Type,
                    IsPrestige: Number(s.Type) === 10,
                    Prereqs: s.Prereqs,
                    PrereqPassed: evalRes.passed,
                    UnmetPrereqs: evalRes.unmet,
                    FormattedPrereq: evalRes.formatted,
                    AccessType: accessType,
                    CurrentRank: currRank
                };
            });
        },

        adjustImprovement(impId, delta, cost) {
            cost = cost || 1;
            const current = this.lvlData.improvements[impId] || 0;
            const next = current + delta;
            if (next < 0) return;
            if (delta > 0 && this.lvlData.remainingIp < cost) return;

            this.lvlData.improvements[impId] = next;
            this.lvlData.remainingIp -= (delta * cost);
        },

        adjustSkill(skillId, delta, accessType) {
            const current = this.lvlData.skills[skillId] || 0;
            const next = current + delta;
            if (next < 0) return;
            if (delta > 0 && !this.canIncLvlSkill(skillId, delta, accessType)) return;

            this.lvlData.skills[skillId] = Math.round(next * 10) / 10;
            this.lvlData.remainingSp = Math.round((this.lvlData.remainingSp - delta) * 10) / 10;
        },

        // Buy Items & Market Shop State
        marketTab: 'catalog',
        buySearchQuery: '',
        buySelectedType: '',
        selectedMarketPreviewItem: null,
        shopCatalog: rawEquipment || [],
        cartItems: [],

        // Party Location & GP Limits
        partyLocation: @json($partyLocation ?? 'Small town'),
        partyLocationGpLimitSp: {{ (float)($partyLocationGpLimitSp ?? 800) }},
        isNoShopLocation: {{ ($isNoShopLocation ?? false) ? 'true' : 'false' }},

        // Settlement Shops State
        settlementSize: @json($partyLocation ?? 'Small town'),
        settlementShopType: 'general',
        townShopItems: [],
        townShopGPLimitSp: {{ (float)($partyLocationGpLimitSp ?? 800) }},
        loadingTownShop: false,

        // Magic & Commission Forge State
        commissionType: 'weapon',
        commissionLevel: {{ max(1, min(20, (int)($totalLevel ?? 1))) }},
        commissionItem: null,
        generatingCommission: false,

        // Custom Commission Builder State (Free Selection by Player)
        itemTypes: rawItemTypes || [],
        refMaterials: rawRefMaterials || [],
        refItemModsMundane: rawItemModsMundane || [],
        commissionCategory: '',
        commissionBaseItem: '',
        commissionMaterial: '',
        commissionMods: [],
        commissionCustomPreview: null,
        commissionPreviewLoading: false,
        commissionError: '',

        getMaterialOptionLabel(mat) {
            const item = this.selectedCommissionBaseItemObj;
            const matVal = parseFloat(mat.BaseValue || 0);
            if (!item || !item.BaseWeight) {
                return mat.Name + ' (' + Number(matVal).toLocaleString() + ' sp/kg)';
            }
            const baseMatId = parseInt(item.BaseMaterial || 0);
            const baseMat = (this.refMaterials || []).find(m => m.ID == baseMatId);
            const baseMatVal = baseMat ? parseFloat(baseMat.BaseValue || 0) : 0;
            const baseMatDensity = (baseMat && parseFloat(baseMat.Density) > 0) ? parseFloat(baseMat.Density) : 1.0;
            
            const currMatDensity = (mat && parseFloat(mat.Density) > 0) ? parseFloat(mat.Density) : baseMatDensity;
            
            const baseWeight = parseFloat(item.BaseWeight || 0);
            const matmul = currMatDensity / baseMatDensity;
            const newWeight = Math.round(baseWeight * matmul * 10) / 10;
            
            const diff = Math.round((newWeight * matVal) - (baseWeight * baseMatVal));
            if (diff === 0) {
                return mat.Name + ' (+0 sp)';
            } else if (diff > 0) {
                return mat.Name + ' (+' + diff.toLocaleString() + ' sp)';
            } else {
                return mat.Name + ' (' + diff.toLocaleString() + ' sp)';
            }
        },

        get commissionFilteredBaseItems() {
            if (!this.commissionCategory) {
                return this.shopCatalog || [];
            }
            return (this.shopCatalog || []).filter(it => it.ItemTypeID == this.commissionCategory || it.Type == this.commissionCategory);
        },

        get selectedCommissionBaseItemObj() {
            if (!this.commissionBaseItem) return null;
            return (this.shopCatalog || []).find(it => it.Name === this.commissionBaseItem) || null;
        },

        isCommissionModAllowed(mod) {
            const item = this.selectedCommissionBaseItemObj;
            if (!item) return false;
            const itemTypeId = parseInt(item.ItemTypeID || item.Type || 0);
            const itemSubtypeId = parseInt(item.Subtype || 0);

            const modType = parseInt(mod.Type || 0);
            const modSubtype = parseInt(mod.Subtype || 0);

            // If modType is specified (not 0), must match item's ItemTypeID
            if (modType !== 0 && modType !== itemTypeId) {
                return false;
            }

            // If modSubtype is specified (not 0), must match item's Subtype
            if (modSubtype !== 0 && modSubtype !== itemSubtypeId) {
                return false;
            }

            return true;
        },

        toggleCommissionMod(mod) {
            if (!this.isCommissionModAllowed(mod)) return;

            const modDesc = mod.Description;
            const idx = this.commissionMods.indexOf(modDesc);

            if (idx !== -1) {
                this.commissionMods.splice(idx, 1);
            } else {
                if (mod.MutualExclusion) {
                    const groupMods = (this.refItemModsMundane || [])
                        .filter(m => m.MutualExclusion === mod.MutualExclusion)
                        .map(m => m.Description);
                    this.commissionMods = this.commissionMods.filter(m => !groupMods.includes(m));
                }
                this.commissionMods.push(modDesc);
            }

            this.updateCustomCommissionPreview();
        },

        onCommissionCategoryChange() {
            if (this.commissionBaseItem) {
                const stillValid = this.commissionFilteredBaseItems.some(it => it.Name === this.commissionBaseItem);
                if (!stillValid) {
                    this.commissionBaseItem = '';
                    this.commissionMods = [];
                    this.commissionCustomPreview = null;
                }
            }
            this.updateCustomCommissionPreview();
        },

        onCommissionBaseItemChange() {
            this.commissionMods = (this.commissionMods || []).filter(modDesc => {
                const modObj = (this.refItemModsMundane || []).find(m => m.Description === modDesc);
                return modObj ? this.isCommissionModAllowed(modObj) : false;
            });
            this.updateCustomCommissionPreview();
        },

        async updateCustomCommissionPreview() {
            if (!this.commissionBaseItem) {
                this.commissionCustomPreview = null;
                this.commissionError = '';
                return;
            }
            this.commissionPreviewLoading = true;
            this.commissionError = '';
            try {
                const res = await fetch('{{ route('utilities.charview.preview-commission-item', [], false) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        _token: '{{ csrf_token() }}',
                        base_item: this.commissionBaseItem,
                        material: this.commissionMaterial || null,
                        mundane_mods: this.commissionMods || [],
                        location: this.partyLocation,
                        character_wealth: {{ (int)($wealth ?? 0) }}
                    })
                });
                const data = await res.json();
                if (data && data.success && data.item) {
                    this.commissionCustomPreview = data;
                } else {
                    this.commissionCustomPreview = null;
                    this.commissionError = data?.message || 'Could not craft item with selected properties.';
                }
            } catch (e) {
                console.error('Error previewing commission:', e);
                this.commissionError = 'Error previewing custom commission.';
            }
            this.commissionPreviewLoading = false;
        },

        get filteredShopItems() {
            let list = this.shopCatalog;
            if (this.buySelectedType) {
                list = list.filter(it => it.ItemTypeID == this.buySelectedType || it.Type == this.buySelectedType);
            }
            if (this.buySearchQuery.trim()) {
                const q = this.buySearchQuery.toLowerCase();
                list = list.filter(it => 
                    (it.Name && it.Name.toLowerCase().includes(q)) ||
                    (it.SubtypeName && it.SubtypeName.toLowerCase().includes(q))
                );
            }
            return list;
        },

        async fetchTownShop() {
            this.loadingTownShop = true;
            try {
                const res = await fetch('{{ route('utilities.itemgen.shop', [], false) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        _token: '{{ csrf_token() }}',
                        settlement: this.settlementSize,
                        shop_type: this.settlementShopType,
                        count: 24
                    })
                });
                if (res.ok) {
                    const data = await res.json();
                    if (data && data.success) {
                        this.townShopItems = data.items || [];
                        this.townShopGPLimitSp = Number(data.gplimit_sp) || 8000;
                    }
                }
            } catch (e) {
                console.error('Error fetching town shop:', e);
            }
            this.loadingTownShop = false;
        },

        async generateCommissionItem() {
            this.generatingCommission = true;
            try {
                const res = await fetch('{{ route('utilities.itemgen.procedural', [], false) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        _token: '{{ csrf_token() }}',
                        type: this.commissionType,
                        level: Number(this.commissionLevel) || 1,
                        is_npc: false
                    })
                });
                if (res.ok) {
                    const data = await res.json();
                    if (data && data.success && data.item) {
                        this.commissionItem = data.item;
                    }
                }
            } catch (e) {
                console.error('Error generating commission item:', e);
            }
            this.generatingCommission = false;
        },

        addItemToCart(item, isCustom = false) {
            if (isCustom) {
                const configStr = item.config_string || item.config || item.name;
                const unitPrice = parseFloat(item.value_sp || item.value || item.unit_price || 0);
                const weight = parseFloat(item.weight_kg || item.weight || 0);
                const existing = this.cartItems.find(c => c.custom && (c.config_string === configStr || c.name === item.name));
                if (existing) {
                    existing.qty++;
                } else {
                    this.cartItems.push({
                        id: item.item_id || item.ID || null,
                        item_id: item.item_id || item.ID || null,
                        custom: true,
                        name: item.name || item.Name,
                        config_string: configStr,
                        unit_price: unitPrice,
                        weight: weight,
                        dr: item.dr || '0',
                        traits: item.traits_raw || item.custom_traits || item.traits || '',
                        mods: item.mods || '',

                        item_type_id: item.item_type_id || item.ItemTypeID || item.Type || null,
                        subtype: item.subtype || item.Subtype || null,
                        category: item.category || item.Category || null,
                        qty: 1
                    });
                }
            } else {
                const existing = this.cartItems.find(c => !c.custom && c.id === item.ID);
                if (existing) {
                    existing.qty++;
                } else {
                    this.cartItems.push({
                        id: item.ID,
                        item_id: item.ID,
                        custom: false,
                        name: item.Name,
                        config_string: item.Name,
                        unit_price: parseFloat(item.BaseValue || 0),
                        weight: parseFloat(item.Weight || 0),
                        dr: item.DR ? String(item.DR) : '0',
                        traits: '',
                        mods: '',
                        item_type_id: item.ItemTypeID || item.Type || null,
                        subtype: item.Subtype || null,
                        category: item.Category || null,
                        qty: 1
                    });
                }
            }
        },

        removeCartItem(index) {
            this.cartItems.splice(index, 1);
        },

        get cartTotalCost() {
            return this.cartItems.reduce((acc, it) => acc + (it.unit_price * it.qty), 0);
        },

        get remainingWealth() {
            return currentWealth - this.cartTotalCost;
        },

        // ==========================================
        // SELL INVENTORY & VALUABLES STATE
        // ==========================================
        sellFilterType: 'all',
        sellSearchQuery: '',
        selectedItemsToSell: [],
        valuableShopType: 'general',
        valuablePayoutMultiplier: 0.5,
        sellingInventory: false,
        sellToastMessage: '',

        isValuableItem(item) {
            const typeId = parseInt(item.item_type_id || item.ItemTypeID || 0);
            const isVal = Boolean(item.is_valuable || item.IsValuable);
            const name = (item.name || item.Name || '').toLowerCase();
            return isVal || typeId === 9 || /gem:|art:|trade bar|ingot|ruby|sapphire|emerald|diamond|agate|chalice|ewer|comb with|statuette/i.test(name);
        },

        calculateItemResaleValue(item) {
            const isVal = this.isValuableItem(item);
            const unitVal = parseFloat(item.unit_price || item.BaseValue || item.value || 0);
            let mult = 0.5; // Default 50% for manufactured goods
            if (this.valuableShopType === 'fence') {
                mult = 0.25; // Black market / fence gives 25% for all goods
            } else if (isVal) {
                mult = 1.0; // Valuables / gems / trade goods give 100% full value
            } else {
                mult = 0.5; // Standard merchant offers 50% for gear
            }
            return Math.round(unitVal * mult * 10) / 10;
        },

        get filteredInventoryToSell() {
            let list = this.equipmentItems || [];
            if (this.sellFilterType === 'valuables') {
                list = list.filter(it => this.isValuableItem(it));
            } else if (this.sellFilterType === 'gear') {
                list = list.filter(it => !this.isValuableItem(it));
            }
            if (this.sellSearchQuery.trim()) {
                const q = this.sellSearchQuery.toLowerCase();
                list = list.filter(it => (it.name || it.Name || '').toLowerCase().includes(q));
            }
            return list;
        },

        toggleAllInventorySelection() {
            const list = this.filteredInventoryToSell;
            if (this.selectedItemsToSell.length === list.length) {
                this.selectedItemsToSell = [];
            } else {
                this.selectedItemsToSell = list.map(it => it.uid || it.id);
            }
        },

        get totalInventoryPayoutSp() {
            const selectedSet = new Set(this.selectedItemsToSell);
            let sum = 0;
            (this.equipmentItems || []).forEach(it => {
                const uid = it.uid || it.id;
                if (selectedSet.has(uid)) {
                    const qty = parseInt(it.qty || it.Qty) || 1;
                    const resaleUnit = this.calculateItemResaleValue(it);
                    sum += resaleUnit * qty;
                }
            });
            return Math.round(sum * 10) / 10;
        },

        async sellSelectedInventoryAction() {
            if (this.selectedItemsToSell.length === 0 || this.isNoShopLocation) return;
            this.sellingInventory = true;
            try {
                const res = await fetch('{{ route('utilities.charview.sell-items', ['id' => $character->ID], false) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        _token: '{{ csrf_token() }}',
                        item_uids: this.selectedItemsToSell,
                        payout_multiplier: this.valuableShopType === 'fence' ? 0.25 : 0.5,
                        shop_name: this.valuableShopType + ' shop'
                    })
                });
                const data = await res.json();
                if (data && data.success) {
                    const soldSet = new Set(this.selectedItemsToSell);
                    this.equipmentItems = this.equipmentItems.filter(it => !soldSet.has(it.uid || it.id));
                    if (data.wallet) {
                        this.wallet = data.wallet;
                    }
                    this.selectedItemsToSell = [];
                    this.sellToastMessage = data.message;
                    setTimeout(() => { this.sellToastMessage = ''; }, 4000);
                } else {
                    window.rolToast(data.message || 'Failed to sell items.', 'error');
                }
            } catch (e) {
                console.error('Error selling inventory:', e);
                window.rolToast('Error processing sale.', 'error');
            }
            this.sellingInventory = false;
        },

        // Backward compatibility getters for old valuables tabs if referenced
        get valuableItemsInInventory() {
            return (this.equipmentItems || []).filter(it => this.isValuableItem(it));
        },

        // ==========================================
        // SPELL LEARNING CAPACITY SUMMARY
        // ==========================================
        get spellSummary() {
            let arcaneRanks = 0;
            let divineRanks = 0;
            let psionicRanks = 0;
            
            (rawSkills || []).forEach(s => {
                const added = (this.lvlData && this.lvlData.skills && this.lvlData.skills[s.ID]) ? parseFloat(this.lvlData.skills[s.ID]) : 0;
                const rank = (parseFloat(characterSkills[s.ID] || 0)) + added;
                if (s.Type == 4) arcaneRanks += rank;
                else if (s.Type == 5) divineRanks += rank;
                else if (s.Type == 6) psionicRanks += rank;
            });

            const knownSpells = (spellsWithKnown || []).filter(s => s.isKnown || (this.lvlData && this.lvlData.selectedSpells && this.lvlData.selectedSpells[s.ID]));
            let arcaneKnown = 0;
            let divineKnown = 0;
            let psionicKnown = 0;

            knownSpells.forEach(sp => {
                const skillsText = sp.Skills || sp.School || sp.Type || '';
                const isArc = /arcane/i.test(skillsText);
                const isDiv = /divine|wild shape/i.test(skillsText);
                const isPsi = /psi/i.test(skillsText);

                const canArc = isArc && (arcaneRanks > 0);
                const canDiv = isDiv && (divineRanks > 0);
                const canPsi = isPsi && (psionicRanks > 0);

                if (canDiv && !canArc && !canPsi) {
                    divineKnown++;
                } else if (canArc && !canDiv && !canPsi) {
                    arcaneKnown++;
                } else if (canPsi && !canArc && !canDiv) {
                    psionicKnown++;
                } else if (canDiv) {
                    divineKnown++;
                } else if (canArc) {
                    arcaneKnown++;
                } else if (canPsi) {
                    psionicKnown++;
                } else {
                    // Inherent spell tradition fallback if character has 0 ranks
                    if (isDiv && !isArc && !isPsi) divineKnown++;
                    else if (isArc && !isDiv && !isPsi) arcaneKnown++;
                    else if (isPsi && !isArc && !isDiv) psionicKnown++;
                    else if (isDiv) divineKnown++;
                    else if (isPsi) psionicKnown++;
                    else arcaneKnown++;
                }
            });

            return {
                arcane: {
                    ranks: Math.round(arcaneRanks * 10) / 10,
                    free: Math.floor(arcaneRanks),
                    max: Math.floor(arcaneRanks * 2),
                    current: arcaneKnown
                },
                divine: {
                    ranks: Math.round(divineRanks * 10) / 10,
                    free: Math.floor(divineRanks * 2),
                    max: 'Unlimited',
                    current: divineKnown
                },
                psionic: {
                    ranks: Math.round(psionicRanks * 10) / 10,
                    free: Math.floor(psionicRanks),
                    max: Math.floor(psionicRanks),
                    current: psionicKnown
                }
            };
        },

        // Learn Spells State
        spellSearchQuery: '',
        spellFilterType: '',
        spellsCatalog: spellsWithKnown,
        spellOptions: rawSpellOptions || [],
        spellsToLearn: {},
        spellOptionsToLearn: {},

        isOptionKnown(spellId, optId) {
            const knownOpts = (this.knownSpellsData && this.knownSpellsData[spellId]) ? this.knownSpellsData[spellId] : [];
            return knownOpts.includes(parseInt(optId)) || knownOpts.includes(String(optId));
        },

        onSpellOptionToggle(spellId, optId, checked) {
            if (!this.spellOptionsToLearn[spellId]) {
                this.spellOptionsToLearn[spellId] = {};
            }
            this.spellOptionsToLearn[spellId][optId] = checked;
            if (checked) {
                this.spellsToLearn[spellId] = true;
            }
        },

        get hasPendingSpellsToLearn() {
            const hasSpells = Object.keys(this.spellsToLearn).some(k => Boolean(this.spellsToLearn[k]));
            if (hasSpells) return true;
            for (const sId in this.spellOptionsToLearn) {
                for (const oId in this.spellOptionsToLearn[sId]) {
                    if (this.spellOptionsToLearn[sId][oId]) return true;
                }
            }
            return false;
        },

        get filteredSpellCatalog() {
            let list = this.spellsCatalog;
            if (this.spellFilterType) {
                const ft = this.spellFilterType.toLowerCase();
                list = list.filter(sp => {
                    const sk = (sp.Skills || sp.School || sp.Type || '').toLowerCase();
                    if (ft === 'arcane') return sk.includes('arcane');
                    if (ft === 'divine') return sk.includes('divine') || sk.includes('wild shape');
                    if (ft === 'psionic') return sk.includes('psi');
                    return sk.includes(ft);
                });
            }
            if (this.spellSearchQuery.trim()) {
                const q = this.spellSearchQuery.toLowerCase();
                list = list.filter(sp => 
                    (sp.Name && sp.Name.toLowerCase().includes(q)) ||
                    (sp.Skills && sp.Skills.toLowerCase().includes(q)) ||
                    (sp.School && sp.School.toLowerCase().includes(q)) ||
                    (sp.Descriptors && sp.Descriptors.toLowerCase().includes(q)) ||
                    (sp.Summary && sp.Summary.toLowerCase().includes(q)) ||
                    (sp.Description && sp.Description.toLowerCase().includes(q))
                );
            }
            return list;
        },

        getSpellOptionsFor(spellId) {
            return (this.spellOptions || []).filter(opt => opt.SpellID == spellId);
        },

        // =========================================================================
        // CAST SPELL ASSISTANT (Rules of Magic hb05 compliant)
        // =========================================================================
        castAffinityDiscounts: @json($calc['affinity_discounts'] ?? []),
        castAbilityMods: @json($calc['ability_modifiers'] ?? []),
        castEffectiveSkills: @json($calc['skills'] ?? []),
        castMamBonus: {{ (int)($calc['actions']['mam'] ?? 0) }},
        castCurrentPP: {{ (int)($calc['health']['pp']['current'] ?? $calc['health']['pp']['total'] ?? $calc['defenses']['pp_current'] ?? $calc['defenses']['pp'] ?? 0) }},
        castMaxPP: {{ (int)($calc['health']['pp']['total'] ?? $calc['defenses']['pp'] ?? 0) }},
        castCurrentAP: {{ (int)($calc['actions']['ap'] ?? 10) }},
        characterName: "{{ addslashes($character->Name ?? 'Hero') }}",
        knownSpellsData: @json($spellsList ?? []),

        castSpellState: {
            selectedSpellId: null,
            showAllSpells: false,
            selectedVariations: {},
            selectedRangeIndex: 0,
            selectedDurationIndex: 0,
            selectedTargetIndex: 0,
            selectedImplementsIndex: 0,
            selectedActionTimeIndex: 0,
            voluntaryPP: 0,
            variableBasePP: 0,
            apMode: 'none', // 'none' | 'boost' | 'dampen'
            apAmount: 1,
            isTake10: true,
            d20Roll: 10,
            hasTwoFreeHands: true,
            circumstanceCheckMod: 0,
            targetMR: 0,
            localAntimagic: 0,
            localWildMagic: 0,
            opposingPL: 0,
            circumstanceDCMod: 0,
            copiedLog: false,
        },

        get allSpellsCatalog() {
            return spellsWithKnown;
        },

        get knownSpellsCatalog() {
            const list = (spellsWithKnown || []).filter(s => s.isKnown);
            return list.length > 0 ? list : spellsWithKnown;
        },

        formatSpellDescription(desc) {
            if (!desc) return '';
            return String(desc)
                .replace(/\\r\\n|\\n|\\r/g, '\n')
                .replace(/\r\n|\r/g, '\n');
        },

        get castSpellDisplayList() {
            const formatCost = (cost) => {
                if (!cost) return '0 PP';
                return String(cost)
                    .replace(/\\r\\n|\\n|\\r|\r\n|\n|\r/g, ', ')
                    .replace(/\s*,\s*/g, ', ')
                    .replace(/^,\s*|,\s*$/g, '')
                    .trim();
            };

            if (!this.castSpellState.showAllSpells) {
                return (this.knownSpellsCatalog || []).map(sp => ({
                    id: String(sp.ID),
                    label: sp.Name + '  —  ' + formatCost(sp.Cost)
                }));
            }
            return (this.allSpellsCatalog || []).map(sp => ({
                id: String(sp.ID),
                label: (sp.isKnown ? '⭐ ' : '') + sp.Name + '  —  ' + formatCost(sp.Cost)
            }));
        },

        get activeCastSpell() {
            const id = this.castSpellState.selectedSpellId;
            if (!id) return null;
            return (rawSpells || []).find(s => String(s.ID) === String(id)) || null;
        },

        get activeCastSpellOptions() {
            const id = this.castSpellState.selectedSpellId;
            if (!id) return [];
            const allOpts = (rawSpellOptions || []).filter(o => String(o.SpellID) === String(id));
            if (!this.castSpellState.showAllSpells) {
                const knownOpts = (this.knownSpellsData && this.knownSpellsData[id]) ? this.knownSpellsData[id] : [];
                const knownSet = new Set((knownOpts || []).map(Number));
                return allOpts.filter(o => knownSet.has(Number(o.ID)));
            }
            return allOpts;
        },

        isVariationLearned(optId) {
            const id = this.castSpellState.selectedSpellId;
            if (!id) return false;
            const knownOpts = (this.knownSpellsData && this.knownSpellsData[id]) ? this.knownSpellsData[id] : [];
            return (knownOpts || []).map(Number).includes(Number(optId));
        },

        openCastSpellModal(spellId = null) {
            try {
                this.loadSpellFavorites();
                if (spellId !== null && spellId !== undefined) {
                    this.castSpellState.selectedSpellId = String(spellId);
                    this.onCastSpellChanged();
                } else if (!this.castSpellState.selectedSpellId) {
                    const known = this.knownSpellsCatalog || [];
                    this.castSpellState.selectedSpellId = (known && known.length > 0) ? String(known[0].ID) : ((rawSpells && rawSpells.length > 0) ? String(rawSpells[0].ID) : null);
                    this.onCastSpellChanged();
                }
            } catch(e) {
                console.error("Error opening cast spell modal:", e);
            }
            this.showCastSpellModal = true;
        },

        onCastSpellChanged() {
            this.castSpellState.selectedRangeIndex = 0;
            this.castSpellState.selectedDurationIndex = 0;
            this.castSpellState.selectedTargetIndex = 0;
            this.castSpellState.selectedImplementsIndex = 0;
            this.castSpellState.selectedActionTimeIndex = 0;
            this.castSpellState.voluntaryPP = 0;
            this.castSpellState.variableBasePP = this.castSpellMinBPC;
            
            // Ensure no spell variations are selected by default
            this.castSpellState.selectedVariations = {};

            // Set Take 10 based on affinity
            const info = this.castSkillInfo;
            this.castSpellState.isTake10 = info.hasAffinity || true;
        },

        parseParamLines(text) {
            if (!text || typeof text !== 'string') return [{ id: 0, text: 'Standard (+0)', ppMod: 0, apMod: 0 }];
            const lines = text.split(/\r?\n|\\r\\n|\\n|\\r/).map(l => l.trim()).filter(l => l.length > 0);
            if (lines.length === 0) return [{ id: 0, text: 'Standard (+0)', ppMod: 0, apMod: 0 }];

            const result = [];
            lines.forEach((line) => {
                // Check if line contains semicolon and multiple comma-separated (+X) options
                // e.g. "Line; 6 sq (+2), 12 sq (+4), 18 sq (+6); Range 0 only"
                // or "Spherical burst; 2 sq rad (+2), 4 sq rad (+4), 6 sq rad (+6), 8 sq rad (+8)"
                const plusCount = (line.match(/\(\s*[+-]?\d+/g) || []).length;
                if (plusCount > 1 && line.includes(';')) {
                    const parts = line.split(';');
                    const prefix = parts[0].trim();
                    const subChoicesStr = (parts[1] || '').trim();
                    const suffix = parts.length > 2 ? '; ' + parts.slice(2).join('; ').trim() : '';

                    if (!prefix.includes('(+') && subChoicesStr.includes('(+')) {
                        const subChoices = subChoicesStr.split(',');
                        subChoices.forEach(sc => {
                            sc = sc.trim();
                            if (!sc) return;
                            const fullText = `${prefix}: ${sc}${suffix}`;
                            let ppMod = 0;
                            const ppMatch = sc.match(/\(\s*([+-]?\d+)\s*(?:PP|cost)?\s*(?:;|\))/i);
                            if (ppMatch) ppMod = parseInt(ppMatch[1], 10) || 0;
                            let apMod = 0;
                            const apMatch = sc.match(/([+-]?\d+)\s*AP/i);
                            if (apMatch) apMod = parseInt(apMatch[1], 10) || 0;
                            result.push({ id: result.length, text: fullText, ppMod, apMod });
                        });
                        return;
                    }
                }

                if (plusCount > 1 && line.includes(',')) {
                    const subChoices = line.split(',');
                    subChoices.forEach(sc => {
                        sc = sc.trim();
                        if (!sc) return;
                        let ppMod = 0;
                        const ppMatch = sc.match(/\(\s*([+-]?\d+)\s*(?:PP|cost)?\s*(?:;|\))/i);
                        if (ppMatch) ppMod = parseInt(ppMatch[1], 10) || 0;
                        let apMod = 0;
                        const apMatch = sc.match(/([+-]?\d+)\s*AP/i);
                        if (apMatch) apMod = parseInt(apMatch[1], 10) || 0;
                        result.push({ id: result.length, text: sc, ppMod, apMod });
                    });
                    return;
                }

                let ppMod = 0;
                const ppMatch = line.match(/\(\s*([+-]?\d+)\s*(?:PP|cost)?\s*(?:;|\))/i);
                if (ppMatch) {
                    ppMod = parseInt(ppMatch[1], 10) || 0;
                }
                let apMod = 0;
                const apMatch = line.match(/([+-]?\d+)\s*AP/i);
                if (apMatch) {
                    apMod = parseInt(apMatch[1], 10) || 0;
                }
                result.push({
                    id: result.length,
                    text: line,
                    ppMod: ppMod,
                    apMod: apMod
                });
            });

            return result.length > 0 ? result : [{ id: 0, text: 'Standard (+0)', ppMod: 0, apMod: 0 }];
        },

        parseImplementsLines(text) {
            if (!text || typeof text !== 'string') return [{ id: 0, text: 'Standard (+0)', ppMod: 0, apMod: 0 }];
            const lines = text.split(/\r?\n|\\r\\n|\\n|\\r/).map(l => l.trim()).filter(l => l.length > 0);
            if (lines.length === 0) return [{ id: 0, text: 'Standard (+0)', ppMod: 0, apMod: 0 }];

            let hasV = false;
            let hasS = false;
            const extraImplements = [];

            lines.forEach(line => {
                if (/\bV\s*\(\+0\)/i.test(line) || /\bSilent\s*\(\+2\)/i.test(line)) {
                    hasV = true;
                }
                if (/\bS\s*\(\+0\)/i.test(line) || /\bStill\s*\(\+2\)/i.test(line)) {
                    hasS = true;
                }
                if (/^[FMD]\s*\(/i.test(line) || (!line.startsWith('V') && !line.startsWith('S') && !line.startsWith('Silent') && !line.startsWith('Still'))) {
                    extraImplements.push(line);
                }
            });

            const extraStr = extraImplements.length > 0 ? ' + ' . extraImplements.join(', ') : '';

            if (hasV && hasS) {
                return [
                    { id: 0, text: `Standard (V, S${extraStr}) (+0 PP)`, ppMod: 0, apMod: 0 },
                    { id: 1, text: `Silent (S${extraStr} only; no Verbal) (+2 PP)`, ppMod: 2, apMod: 0 },
                    { id: 2, text: `Still (V${extraStr} only; no Somatic) (+2 PP)`, ppMod: 2, apMod: 0 },
                    { id: 3, text: `Silent & Still (No V or S${extraStr}) (+4 PP)`, ppMod: 4, apMod: 0 }
                ];
            } else if (hasV) {
                return [
                    { id: 0, text: `Standard (V${extraStr}) (+0 PP)`, ppMod: 0, apMod: 0 },
                    { id: 1, text: `Silent (No Verbal${extraStr}) (+2 PP)`, ppMod: 2, apMod: 0 }
                ];
            } else if (hasS) {
                return [
                    { id: 0, text: `Standard (S${extraStr}) (+0 PP)`, ppMod: 0, apMod: 0 },
                    { id: 1, text: `Still (No Somatic${extraStr}) (+2 PP)`, ppMod: 2, apMod: 0 }
                ];
            } else {
                return this.parseParamLines(text);
            }
        },

        get castRangeOptions() {
            return this.parseParamLines(this.activeCastSpell ? this.activeCastSpell.Range : '');
        },

        get castDurationOptions() {
            return this.parseParamLines(this.activeCastSpell ? this.activeCastSpell.Duration : '');
        },

        get castTargetOptions() {
            return this.parseParamLines(this.activeCastSpell ? this.activeCastSpell.Target : '');
        },

        get castImplementsOptions() {
            return this.parseImplementsLines(this.activeCastSpell ? this.activeCastSpell.Implements : '');
        },

        get castActionTimeOptions() {
            return this.parseParamLines(this.activeCastSpell ? this.activeCastSpell.ActionTime : '');
        },

        get isCastSpellVariableBase() {
            const spell = this.activeCastSpell;
            if (!spell || !spell.Cost) return false;
            return /\+?\d+\s*PP\s*(?:per|\/|for|additional)|variable|var\b/i.test(spell.Cost);
        },

        get castSpellMinBPC() {
            const spell = this.activeCastSpell;
            if (!spell || !spell.Cost) return 0;
            const match = String(spell.Cost).match(/(\d+)\s*PP/i);
            return match ? parseInt(match[1], 10) : 0;
        },

        get castSpellBPC() {
            const spell = this.activeCastSpell;
            if (!spell) return 0;
            if (this.isCastSpellVariableBase) {
                const minCost = this.castSpellMinBPC;
                return Math.max(minCost, parseInt(this.castSpellState.variableBasePP || minCost));
            }
            return this.castSpellMinBPC;
        },

        get castSkillInfo() {
            const spell = this.activeCastSpell;
            if (!spell || !spell.Skills) {
                return {
                    lines: [],
                    bestRank: {{ (int)($calc['heritage']['total_level'] ?? 1) }},
                    rawRank: 0,
                    bestSkillName: 'General / Inherent',
                    skillPPMod: 0,
                    hasAffinity: false,
                    affinityDiscount: 0,
                    affinityAbilMod: 0,
                    affinityAbilKey: ''
                };
            }

            const lines = spell.Skills.split(/\r?\n|\\r\\n|\\n|\\r/).map(l => l.trim()).filter(l => l.length > 0);
            const effSkills = this.castEffectiveSkills || {};
            const affDiscs = this.castAffinityDiscounts || {};
            const abilMods = this.castAbilityMods || {};
            const allSkills = rawSkills || [];

            let bestRank = 0;
            let bestSkillName = '';
            let bestPPMod = 0;
            let bestDiscount = 0;
            let firstSkillName = '';
            let firstPPMod = 0;

            lines.forEach((line, lineIdx) => {
                const ppMatch = line.match(/\(\s*([+-]?\d+)\s*PP\s*cost\s*\)/i);
                const linePPMod = ppMatch ? parseInt(ppMatch[1], 10) : 0;
                const cleanLine = line.replace(/\s*\([^)]*PP\s*cost[^)]*\)/gi, '').trim();

                if (lineIdx === 0) {
                    firstSkillName = cleanLine;
                    firstPPMod = linePPMod;
                }

                for (const [k, v] of Object.entries(affDiscs)) {
                    if (k && (cleanLine.toLowerCase().includes(k.toLowerCase()) || k.toLowerCase().includes(cleanLine.toLowerCase()))) {
                        if (parseInt(v) > bestDiscount) bestDiscount = parseInt(v);
                    }
                }

                const parts = cleanLine.split(/\s+and\s+|\s+or\s+|,\s*/i).map(p => p.trim()).filter(Boolean);
                let minPartRank = 999;

                parts.forEach(part => {
                    let foundRank = 0;
                    for (const s of allSkills) {
                        const sName = s.Name || '';
                        const partLower = part.toLowerCase();
                        if (sName.toLowerCase() === partLower ||
                            sName.toLowerCase().endsWith(' - ' + partLower) ||
                            sName.toLowerCase() === ('arcane - ' + partLower) ||
                            sName.toLowerCase() === ('divine - ' + partLower) ||
                            sName.toLowerCase() === ('psi - ' + partLower)) {
                            const r = parseFloat(effSkills[s.ID] || effSkills[String(s.ID)] || characterSkills[s.ID] || characterSkills[String(s.ID)] || 0);
                            if (r > foundRank) foundRank = r;
                        }
                    }
                    if (foundRank < minPartRank) minPartRank = foundRank;
                });

                const lineRank = minPartRank === 999 ? 0 : minPartRank;
                if (lineRank > bestRank || (bestRank === 0 && bestSkillName === '')) {
                    bestRank = lineRank;
                    bestSkillName = cleanLine;
                    bestPPMod = linePPMod;
                }
            });

            if (!bestSkillName) {
                bestSkillName = firstSkillName || 'General / Inherent';
                bestPPMod = firstPPMod;
            }

            const isArcane = spell.Skills.toLowerCase().includes('arcane');
            const isDivine = spell.Skills.toLowerCase().includes('divine');
            const isPsi = spell.Skills.toLowerCase().includes('psi');

            let hasAffinity = (bestDiscount > 0);
            let affinityAbilKey = 'Int';
            let affinityAbilMod = 0;

            if (isDivine) {
                affinityAbilKey = 'Wis';
                affinityAbilMod = parseInt(abilMods.Wis || 0);
            } else if (isPsi) {
                affinityAbilKey = 'Int';
                affinityAbilMod = Math.max(parseInt(abilMods.Int || 0), parseInt(abilMods.Wis || 0), parseInt(abilMods.Cha || 0));
            } else if (isArcane) {
                const intM = parseInt(abilMods.Int || 0);
                const chaM = parseInt(abilMods.Cha || 0);
                if (chaM > intM && (affDiscs['Sorcerer'] || affDiscs['Bard'])) {
                    affinityAbilKey = 'Cha';
                    affinityAbilMod = chaM;
                } else {
                    affinityAbilKey = 'Int';
                    affinityAbilMod = intM;
                }
            } else {
                affinityAbilKey = 'Int';
                affinityAbilMod = Math.max(parseInt(abilMods.Int || 0), parseInt(abilMods.Wis || 0), parseInt(abilMods.Cha || 0));
            }

            const displayRank = bestRank > 0 ? bestRank : {{ (int)($calc['heritage']['total_level'] ?? 1) }};

            return {
                lines: lines,
                bestRank: displayRank,
                rawRank: bestRank,
                bestSkillName: bestSkillName,
                skillPPMod: bestPPMod,
                hasAffinity: hasAffinity,
                affinityDiscount: bestDiscount,
                affinityAbilMod: hasAffinity ? affinityAbilMod : 0,
                affinityAbilKey: affinityAbilKey
            };
        },

        get castVariationsPP() {
            let total = 0;
            const vars = this.castSpellState.selectedVariations || {};
            (this.activeCastSpellOptions || []).forEach(opt => {
                if (vars[opt.ID]) {
                    const match = String(opt.Cost || '').match(/([+-]?\d+)\s*PP/i);
                    if (match) {
                        total += Math.max(0, parseInt(match[1], 10));
                    }
                }
            });
            return total;
        },

        get castParametersPP() {
            let total = 0;
            const rOpt = this.castRangeOptions[this.castSpellState.selectedRangeIndex];
            if (rOpt) total += (rOpt.ppMod || 0);
            const dOpt = this.castDurationOptions[this.castSpellState.selectedDurationIndex];
            if (dOpt) total += (dOpt.ppMod || 0);
            const tOpt = this.castTargetOptions[this.castSpellState.selectedTargetIndex];
            if (tOpt) total += (tOpt.ppMod || 0);
            const iOpt = this.castImplementsOptions[this.castSpellState.selectedImplementsIndex];
            if (iOpt) total += (iOpt.ppMod || 0);
            total += parseInt(this.castSpellState.voluntaryPP || 0);
            return total;
        },

        get castTPC() {
            return this.castSpellBPC + (this.castSkillInfo.skillPPMod || 0) + this.castVariationsPP + this.castParametersPP;
        },

        get castAPB() {
            if (this.castSpellState.apMode === 'boost') {
                return Math.max(1, parseInt(this.castSpellState.apAmount || 1));
            } else if (this.castSpellState.apMode === 'dampen') {
                return -Math.max(1, parseInt(this.castSpellState.apAmount || 1));
            }
            return 0;
        },

        get castPL() {
            return Math.max(0, this.castTPC + this.castAPB);
        },

        get castLingeringAura() {
            const pl = this.castPL;
            if (pl <= 0) return 'None';
            if (pl <= 5) return '1d6 rounds (1–6 rounds)';
            if (pl <= 10) return '1d6 minutes (1–6 min)';
            if (pl <= 20) return '1d6 × 10 minutes (10–60 min)';
            return '1d6 days (1–6 days)';
        },

        get castAPC() {
            // If Wild Magic Outstanding Success (1..9 margin), cost is 0 PP
            if (parseInt(this.castSpellState.localWildMagic || 0) > 0 && this.castMargin >= 1 && this.castMargin <= 9) {
                return 0;
            }
            const disc = this.castSkillInfo.affinityDiscount || 0;
            if (this.castTPC === 0) return 0;
            return Math.max(1, this.castTPC - disc);
        },

        get castBaseAP() {
            const actOpt = this.castActionTimeOptions[this.castSpellState.selectedActionTimeIndex];
            if (actOpt && actOpt.text) {
                if (actOpt.text.toLowerCase().includes('reaction')) return 0;
                if (actOpt.text.includes('1 h')) return 36000;
                if (actOpt.text.includes('1 min')) return 600;
                if (actOpt.text.includes('1 r')) return 60;
                const match = actOpt.text.match(/(\d+)\s*AP/i);
                if (match) return parseInt(match[1], 10);
            }
            return 7 + this.castTPC;
        },

        get castTotalAP() {
            return this.castBaseAP + Math.abs(this.castAPB);
        },

        get castCheckResult() {
            const roll = this.castSpellState.isTake10 ? 10 : parseInt(this.castSpellState.d20Roll || 0);
            const rank = parseInt(this.castSkillInfo.bestRank || 0);
            const affMod = parseInt(this.castSkillInfo.affinityAbilMod || 0);
            const twoHand = this.castSpellState.hasTwoFreeHands ? 2 : 0;
            const apb = this.castAPB;
            const mam = parseInt(this.castMamBonus || 0);
            const circ = parseInt(this.castSpellState.circumstanceCheckMod || 0);
            return roll + rank + affMod + twoHand + apb + mam + circ;
        },

        get castEffectiveDC() {
            const baseDC = 10 + this.castTPC;
            const mr = parseInt(this.castSpellState.targetMR || 0);
            const am = parseInt(this.castSpellState.localAntimagic || 0);
            const wm = parseInt(this.castSpellState.localWildMagic || 0);
            const opp = parseInt(this.castSpellState.opposingPL || 0);
            const circ = parseInt(this.castSpellState.circumstanceDCMod || 0);
            return baseDC + mr + am + wm + opp + circ;
        },

        get castMargin() {
            return this.castCheckResult - this.castEffectiveDC;
        },

        get castOutcome() {
            const isWM = parseInt(this.castSpellState.localWildMagic || 0) > 0;
            const margin = this.castMargin;

            if (!isWM) {
                if (margin >= 0) {
                    return {
                        type: 'success',
                        badge: '✨ Success',
                        color: 'emerald',
                        desc: 'Spell or power works as intended with full normal effect.'
                    };
                } else if (margin >= -9) {
                    return {
                        type: 'failure',
                        badge: '⚠️ Failure (Reduced Effect)',
                        color: 'amber',
                        desc: 'Spell has negligible effect (one tenth damage, -20 attack roll, reduced area, etc.).'
                    };
                } else if (margin >= -19) {
                    return {
                        type: 'outstanding_failure',
                        badge: '💥 Outstanding Failure',
                        color: 'orange',
                        desc: 'Spell or power fizzles in a shower of sparks with no effect.'
                    };
                } else {
                    return {
                        type: 'exceptional_failure',
                        badge: '☠️ Exceptional Failure',
                        color: 'red',
                        desc: 'Spell or power fizzles with no noticeable effect whatsoever.'
                    };
                }
            } else {
                if (margin >= 20) {
                    return {
                        type: 'critical_success',
                        badge: '🌟 Critical Success (Wild Surge)',
                        color: 'purple',
                        desc: 'Spell or power has increased effect (double damage, double area, double duration, etc.).'
                    };
                } else if (margin >= 10) {
                    return {
                        type: 'exceptional_success',
                        badge: '⚡ Exceptional Success (Wild Surge)',
                        color: 'indigo',
                        desc: 'Spell or power has increased power (+8 PL and +4 bonus on any attack rolls).'
                    };
                } else if (margin >= 1) {
                    return {
                        type: 'outstanding_success',
                        badge: '💎 Outstanding Success (Free Cast)',
                        color: 'teal',
                        desc: 'Spell or power works as intended and costs 0 PP!'
                    };
                } else if (margin === 0) {
                    return {
                        type: 'success',
                        badge: '✨ Success',
                        color: 'emerald',
                        desc: 'Spell or power works as intended.'
                    };
                } else if (margin >= -9) {
                    return {
                        type: 'failure',
                        badge: '⚠️ Failure (Reduced Effect)',
                        color: 'amber',
                        desc: 'Spell has negligible effect (one tenth damage, -20 attack roll, reduced area, etc.).'
                    };
                } else if (margin >= -19) {
                    return {
                        type: 'outstanding_failure',
                        badge: '🌀 Outstanding Failure (Wild Chaos)',
                        color: 'orange',
                        desc: 'Innocuous item(s) appear in the target area, or caster suffers a bizarre harmless side effect.'
                    };
                } else if (margin >= -29) {
                    return {
                        type: 'exceptional_failure',
                        badge: '⚡ Exceptional Failure (Energy Surge)',
                        color: 'red',
                        desc: 'Effect fails and magical energy backlash deals 2 HP per PL damage to the caster.'
                    };
                } else {
                    return {
                        type: 'critical_failure',
                        badge: '💀 Critical Failure (Wild Backfire)',
                        color: 'rose',
                        desc: 'Spell targets the caster or an ally instead, or produces a contrary/opposite effect.'
                    };
                }
            }
        },

        rollSpellD20() {
            let roll = Math.floor(Math.random() * 20) + 1;
            let total = roll;
            if (roll === 20) {
                let exp = Math.floor(Math.random() * 20) + 1;
                total += exp;
                while (exp === 20) {
                    exp = Math.floor(Math.random() * 20) + 1;
                    total += exp;
                }
            } else if (roll === 1) {
                let exp = Math.floor(Math.random() * 20) + 1;
                total = 1 - exp;
            }
            this.castSpellState.d20Roll = total;
        },

        parseAttackCheckDisplay(checkStr) {
            if (!checkStr) return '–';
            return String(checkStr).replace(/\\r\\n|\\n|\\r|\r\n|\n|\r/g, '<br/>');
        },

        copyCastLogToClipboard() {
            const s = this.activeCastSpell;
            if (!s) return;
            const text = `🪄 [Spellcasting] ${this.characterName} casts ${s.Name}
• Power Level: PL ${this.castPL} (Lingering Aura: ${this.castLingeringAura})
• Power Cost: ${this.castAPC} PP (TPC ${this.castTPC} PP - Affinity Discount ${this.castSkillInfo.affinityDiscount} PP)
• Action Time: ${this.castTotalAP} AP
• Supernatural Activation Check: ${this.castCheckResult} (Roll ${this.castSpellState.isTake10 ? 10 : this.castSpellState.d20Roll} + Skill ${this.castSkillInfo.bestRank} + Abil ${this.castSkillInfo.affinityAbilMod} + 2H ${this.castSpellState.hasTwoFreeHands ? 2 : 0} + APB ${this.castAPB} + MAM ${this.castMamBonus} + Circ ${this.castSpellState.circumstanceCheckMod})
• Target DC: ${this.castEffectiveDC} (Base 10 + TPC ${this.castTPC} + MR ${this.castSpellState.targetMR} + AM ${this.castSpellState.localAntimagic} + WM ${this.castSpellState.localWildMagic} + Opposing PL ${this.castSpellState.opposingPL})
• Result: ${this.castOutcome.badge} (Margin ${this.castMargin >= 0 ? '+' : ''}${this.castMargin})
• Effect: ${this.castOutcome.desc}`;
            window.rolCopyText(text).then(() => {
                this.castSpellState.copiedLog = true;
                setTimeout(() => this.castSpellState.copiedLog = false, 2500);
            });
        },

        // Spell Favorites / Presets Management
        spellFavorites: [],
        newFavoriteName: '',
        selectedFavoriteId: '',
        savedFavoriteToast: false,

        saveSpellFavorites() {
            try {
                localStorage.setItem('char_' + {{ (int)($character->ID ?? 0) }} + '_spell_favorites', JSON.stringify(this.spellFavorites));
            } catch(e) {}
        },

        loadSpellFavorites() {
            try {
                const saved = localStorage.getItem('char_' + {{ (int)($character->ID ?? 0) }} + '_spell_favorites');
                if (saved) {
                    const parsed = JSON.parse(saved);
                    if (Array.isArray(parsed)) {
                        this.spellFavorites = parsed;
                    }
                }
            } catch(e) {}
        },

        saveCurrentAsFavorite() {
            const spell = this.activeCastSpell;
            if (!spell) return;
            const defaultName = spell.Name + ' (' + this.castTPC + ' PP, PL ' + this.castPL + ')';
            const name = (this.newFavoriteName && this.newFavoriteName.trim()) ? this.newFavoriteName.trim() : defaultName;
            
            const newFav = {
                id: 'fav_' + Date.now(),
                name: name,
                spellId: String(this.castSpellState.selectedSpellId),
                spellName: spell.Name,
                tpc: this.castTPC,
                apc: this.castAPC,
                pl: this.castPL,
                ap: this.castTotalAP,
                selectedVariations: Object.assign({}, this.castSpellState.selectedVariations),
                selectedRangeIndex: parseInt(this.castSpellState.selectedRangeIndex || 0),
                selectedDurationIndex: parseInt(this.castSpellState.selectedDurationIndex || 0),
                selectedTargetIndex: parseInt(this.castSpellState.selectedTargetIndex || 0),
                selectedImplementsIndex: parseInt(this.castSpellState.selectedImplementsIndex || 0),
                selectedActionTimeIndex: parseInt(this.castSpellState.selectedActionTimeIndex || 0),
                voluntaryPP: parseInt(this.castSpellState.voluntaryPP || 0),
                apMode: this.castSpellState.apMode || 'none',
                apAmount: parseInt(this.castSpellState.apAmount || 1),
                isTake10: this.castSpellState.isTake10 !== undefined ? !!this.castSpellState.isTake10 : true,
                hasTwoFreeHands: this.castSpellState.hasTwoFreeHands !== undefined ? !!this.castSpellState.hasTwoFreeHands : true,
                circumstanceCheckMod: parseInt(this.castSpellState.circumstanceCheckMod || 0),
                targetMR: parseInt(this.castSpellState.targetMR || 0),
                localAntimagic: parseInt(this.castSpellState.localAntimagic || 0),
                localWildMagic: parseInt(this.castSpellState.localWildMagic || 0),
                opposingPL: parseInt(this.castSpellState.opposingPL || 0),
                circumstanceDCMod: parseInt(this.castSpellState.circumstanceDCMod || 0),
            };

            this.spellFavorites.push(newFav);
            this.selectedFavoriteId = newFav.id;
            this.saveSpellFavorites();
            this.newFavoriteName = '';
            this.savedFavoriteToast = true;
            setTimeout(() => this.savedFavoriteToast = false, 2500);
        },

        loadSelectedFavorite(favId) {
            if (!favId) return;
            const fav = (this.spellFavorites || []).find(f => String(f.id) === String(favId));
            if (!fav) return;

            this.castSpellState.selectedSpellId = String(fav.spellId);
            this.castSpellState.selectedVariations = Object.assign({}, fav.selectedVariations || {});
            this.castSpellState.selectedRangeIndex = parseInt(fav.selectedRangeIndex || 0);
            this.castSpellState.selectedDurationIndex = parseInt(fav.selectedDurationIndex || 0);
            this.castSpellState.selectedTargetIndex = parseInt(fav.selectedTargetIndex || 0);
            this.castSpellState.selectedImplementsIndex = parseInt(fav.selectedImplementsIndex || 0);
            this.castSpellState.selectedActionTimeIndex = parseInt(fav.selectedActionTimeIndex || 0);
            this.castSpellState.voluntaryPP = parseInt(fav.voluntaryPP || 0);
            this.castSpellState.apMode = fav.apMode || 'none';
            this.castSpellState.apAmount = parseInt(fav.apAmount || 1);
            this.castSpellState.isTake10 = fav.isTake10 !== undefined ? !!fav.isTake10 : true;
            this.castSpellState.hasTwoFreeHands = fav.hasTwoFreeHands !== undefined ? !!fav.hasTwoFreeHands : true;
            this.castSpellState.circumstanceCheckMod = parseInt(fav.circumstanceCheckMod || 0);
            this.castSpellState.targetMR = parseInt(fav.targetMR || 0);
            this.castSpellState.localAntimagic = parseInt(fav.localAntimagic || 0);
            this.castSpellState.localWildMagic = parseInt(fav.localWildMagic || 0);
            this.castSpellState.opposingPL = parseInt(fav.opposingPL || 0);
            this.castSpellState.circumstanceDCMod = parseInt(fav.circumstanceDCMod || 0);
        },

        deleteFavorite(favId) {
            if (!favId) return;
            this.spellFavorites = (this.spellFavorites || []).filter(f => String(f.id) !== String(favId));
            if (this.selectedFavoriteId === favId) {
                this.selectedFavoriteId = '';
            }
            this.saveSpellFavorites();
        },

        openCompanionsModal() {
            try {
                this.companionErrorMessage = '';
                // Auto-select first enabled tab if current is disabled
                const types = this.companionSummary?.companion_types || {};
                if (!types[this.selectedCompanionTab]?.enabled) {
                    for (const [key, data] of Object.entries(types)) {
                        if (data.enabled) {
                            this.selectedCompanionTab = key;
                            break;
                        }
                    }
                }
                this.onCompanionTabChanged();
            } catch(e) {
                console.error("Error opening companions modal:", e);
            }
            this.showCompanionsModal = true;
        },

        onCompanionTabChanged() {
            this.companionErrorMessage = '';
            const eligible = this.eligibleCreaturesForCurrentTab;
            this.callingForm.base_creature_id = eligible.length > 0 ? String(eligible[0].ID) : '';
            this.callingForm.name = '';
            this.callingForm.personality_fragment = 'Observant';
            this.updateCompanionPreview();
        },

        async updateCompanionPreview() {
            const crId = this.callingForm.base_creature_id;
            if (!crId) {
                this.callingPreview = null;
                return;
            }

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
                const res = await fetch('{{ route('utilities.charview.companions.preview', ['id' => $character->ID ?? 0], false) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        base_creature_id: parseInt(crId),
                        companion_type: this.selectedCompanionTab,
                        name: this.callingForm.name,
                        personality_fragment: this.callingForm.personality_fragment,
                        equipment: this.callingForm.equipment
                    })
                });

                const data = await res.json().catch(() => null);
                if (res.ok && data && data.success) {
                    this.callingPreview = data.preview;
                }
            } catch(e) {
                console.error('Failed to preview companion:', e);
            }
        },

        async callCompanion() {
            if (!this.callingForm.base_creature_id) {
                this.companionErrorMessage = 'Please select a base creature.';
                return;
            }

            this.isCallingCompanion = true;
            this.companionErrorMessage = '';

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
                const res = await fetch('{{ route('utilities.charview.companions.call', ['id' => $character->ID ?? 0], false) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        base_creature_id: parseInt(this.callingForm.base_creature_id),
                        companion_type: this.selectedCompanionTab,
                        name: this.callingForm.name,
                        personality_fragment: this.callingForm.personality_fragment,
                        equipment: this.callingForm.equipment
                    })
                });

                const data = await res.json().catch(() => null);
                if (res.ok && data && data.success) {
                    this.companionToastMessage = data.message || 'Companion called successfully!';
                    setTimeout(() => this.companionToastMessage = '', 3500);
                    // Update companion summary
                    if (this.companionSummary && this.companionSummary.companion_types && this.companionSummary.companion_types[this.selectedCompanionTab]) {
                        const tabData = this.companionSummary.companion_types[this.selectedCompanionTab];
                        tabData.active_companions = tabData.active_companions || [];
                        tabData.active_companions.push(data.companion);
                        tabData.used_cl = (tabData.used_cl || 0) + (data.companion.final_cl || 0);
                        tabData.remaining_cl = Math.max(0, tabData.max_cl - tabData.used_cl);
                        tabData.can_call_more = tabData.single_companion ? false : (tabData.remaining_cl >= 0);
                    }
                    this.callingForm.name = '';
                    this.updateCompanionPreview();
                } else {
                    this.companionErrorMessage = data?.message || `Failed to call companion (status ${res.status}).`;
                }
            } catch(e) {
                this.companionErrorMessage = 'Network error calling companion: ' + (e.message || e);
            } finally {
                this.isCallingCompanion = false;
            }
        },

        async dismissCompanion(companionId, companionName = 'Companion') {
            if (!(await window.rolConfirm(`Are you sure you want to dismiss ${companionName}?`, { title: 'Dismiss Companion', confirmText: 'Dismiss', danger: true }))) {
                return;
            }

            this.isDismissingCompanion = true;
            this.companionErrorMessage = '';

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
                const res = await fetch('{{ route('utilities.charview.companions.dismiss', ['id' => $character->ID ?? 0], false) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        companion_id: companionId
                    })
                });

                const data = await res.json().catch(() => null);
                if (res.ok && data && data.success) {
                    this.companionToastMessage = data.message || `Dismissed ${companionName}.`;
                    setTimeout(() => this.companionToastMessage = '', 3500);
                    // Update companion summary
                    if (this.companionSummary && this.companionSummary.companion_types && this.companionSummary.companion_types[this.selectedCompanionTab]) {
                        const tabData = this.companionSummary.companion_types[this.selectedCompanionTab];
                        const removed = (tabData.active_companions || []).find(c => c.id === companionId);
                        tabData.active_companions = (tabData.active_companions || []).filter(c => c.id !== companionId);
                        if (removed) {
                            tabData.used_cl = Math.max(0, (tabData.used_cl || 0) - (removed.final_cl || 0));
                            tabData.remaining_cl = Math.max(0, tabData.max_cl - tabData.used_cl);
                            tabData.can_call_more = tabData.single_companion ? true : (tabData.remaining_cl >= 0);
                        }
                    }
                    this.updateCompanionPreview();
                } else {
                    this.companionErrorMessage = data?.message || `Failed to dismiss companion (status ${res.status}).`;
                }
            } catch(e) {
                this.companionErrorMessage = 'Network error dismissing companion: ' + (e.message || e);
            } finally {
                this.isDismissingCompanion = false;
            }
        }
    };
}
</script>
@endsection
