@extends('layouts.app', ['title' => $creature->Name . ' - Creature Stat Block'])

@php
    $isTemplate = !empty($creature->IsTemplate);
    $resolvedImg = $isTemplate
        ? \cTemplate::GetResolvedImageUrl($creature->ExternalImageURL ?? null, (int)$creature->ID, (string)($creature->Name ?? ''))
        : \cCreature::GetResolvedImageUrl($creature->ExternalImageURL ?? null, (int)$creature->ID, (string)($creature->Name ?? ''));
    if ($resolvedImg && !Str::startsWith($resolvedImg, ['http://', 'https://'])) {
        $diskImgPath = public_path(ltrim($resolvedImg, '/'));
        if (file_exists($diskImgPath)) {
            $resolvedImg .= '?v=' . filemtime($diskImgPath);
        }
    }
@endphp

@section('content')
<div class="space-y-6">
    <div class="border-b border-amber-900/20 pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                <h1 class="text-2xl sm:text-3xl font-bold">{{ $creature->Name }}</h1>
                @if(!empty($creature->NameInformal))
                    <span class="text-sm font-semibold text-stone-600 italic">({{ $creature->NameInformal }})</span>
                @endif
                <span class="text-xs bg-amber-900/10 text-amber-950 px-2 py-0.5 rounded border border-amber-900/25 font-mono font-semibold">
                    RL {{ $isTemplate && ($creature->BaseRL ?? 0) >= 0 ? '+' : '' }}{{ $creature->BaseRL ?? 0 }} / CL {{ ($creature->CLModifier ?? 0) >= 0 ? '+' : '' }}{{ $creature->CLModifier ?? 0 }}
                </span>
                @if(!empty($creature->Descriptors))
                    <span class="text-xs bg-amber-100 text-amber-950 px-2 py-0.5 rounded border border-amber-300 font-mono">
                        {{ $creature->Descriptors }}
                    </span>
                @endif
                @if(isset($creature->PCSuitability) && $creature->PCSuitability >= 3)
                    <span class="text-xs bg-emerald-50 text-emerald-800 px-2 py-0.5 rounded border border-emerald-300 font-medium">
                        {{ $isTemplate ? 'Playable Template' : 'Playable Race' }}
                    </span>
                @endif
            </div>
            <p class="text-stone-600 text-xs sm:text-sm mt-1">
                Type: <span class="font-medium text-stone-900">{{ $creature->TypeName ?? 'Creature' }} {{ $creature->SubtypeName ? '— ' . $creature->SubtypeName : '' }}</span> | 
                Size: <span class="font-medium text-stone-900">{{ $sizeDesc }} ({{ $sizeAbbr }})</span> | 
                Environment: <span class="font-medium text-stone-900">{{ $creature->Environment ?? 'Any' }}</span>
            </p>
        </div>
        <div class="flex items-center gap-2 shrink-0 self-start sm:self-auto">
            @if(!empty($creature->ExternalURL))
                <a href="{{ $creature->ExternalURL }}" target="_blank" rel="noopener noreferrer" class="btn-rol-secondary text-xs py-1.5 px-3" title="View official 3.5E SRD entry for this creature">
                    <span>📖 SRD Entry</span> <span class="text-amber-700 text-xs">↗</span>
                </a>
            @endif
            <a href="{{ route('reference.creatures', [], false) }}" class="btn-rol-secondary text-xs py-1.5 px-3">
                &larr; Back to Bestiary
            </a>
        </div>
    </div>

    @if($resolvedImg)
        <div class="parchment-card p-4 shadow-sm flex justify-center">
            <img src="{{ Str::startsWith($resolvedImg, ['http', '/']) ? $resolvedImg : '/' . $resolvedImg }}" alt="{{ $creature->Name }}" style="max-height: 500px; max-width: 100%;" class="w-auto object-contain rounded-lg border border-amber-900/20 shadow-sm" onerror="this.parentElement.style.display='none';" />
        </div>
    @endif

    <!-- Base Species Profile Card -->
    <div class="parchment-card p-6 shadow-sm space-y-6">
        <div class="flex items-center justify-between border-b border-amber-900/20 pb-3">
            <h2 class="text-lg font-bold text-stone-900 font-serif">{{ $isTemplate ? 'Template Characteristics' : 'Base Species Characteristics' }}</h2>
            <span class="text-xs text-stone-600 font-mono">{{ $sizeDesc }} (Class {{ $creature->SizeClass ?? 0 }})</span>
        </div>

        <!-- Ability Modifiers / Scores -->
        <div>
            <h3 class="text-xs uppercase font-bold text-amber-900/80 tracking-wider mb-2">{{ $isTemplate ? 'Template Ability Adjustments' : 'Racial Ability Adjustments' }}</h3>
            <div class="grid grid-cols-6 gap-2 text-center text-xs">
                <div class="p-2 parchment-inset rounded"><div class="text-stone-600 font-medium">STR</div><div class="font-bold text-sm text-stone-900">{{ $creature->StrAdj !== null ? (($creature->StrAdj >= 0 ? '+' : '') . $creature->StrAdj) : '–' }}</div></div>
                <div class="p-2 parchment-inset rounded"><div class="text-stone-600 font-medium">CON</div><div class="font-bold text-sm text-stone-900">{{ $creature->ConAdj !== null ? (($creature->ConAdj >= 0 ? '+' : '') . $creature->ConAdj) : '–' }}</div></div>
                <div class="p-2 parchment-inset rounded"><div class="text-stone-600 font-medium">DEX</div><div class="font-bold text-sm text-stone-900">{{ $creature->DexAdj !== null ? (($creature->DexAdj >= 0 ? '+' : '') . $creature->DexAdj) : '–' }}</div></div>
                <div class="p-2 parchment-inset rounded"><div class="text-stone-600 font-medium">INT</div><div class="font-bold text-sm text-stone-900">{{ $creature->IntAdj !== null ? (($creature->IntAdj >= 0 ? '+' : '') . $creature->IntAdj) : '–' }}</div></div>
                <div class="p-2 parchment-inset rounded"><div class="text-stone-600 font-medium">WIS</div><div class="font-bold text-sm text-stone-900">{{ $creature->WisAdj !== null ? (($creature->WisAdj >= 0 ? '+' : '') . $creature->WisAdj) : '–' }}</div></div>
                <div class="p-2 parchment-inset rounded"><div class="text-stone-600 font-medium">CHA</div><div class="font-bold text-sm text-stone-900">{{ $creature->ChaAdj !== null ? (($creature->ChaAdj >= 0 ? '+' : '') . $creature->ChaAdj) : '–' }}</div></div>
            </div>
        </div>

        <!-- Vital Statistics & Speeds Grid -->
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
            <div class="p-3 parchment-inset rounded-lg">
                <div class="text-[11px] font-semibold text-stone-600 uppercase">Movement Speeds</div>
                <div class="text-xs font-bold text-stone-900 mt-1 font-mono">
                    G: {{ $creature->GroundSpeed ?: '-' }} | S: {{ $creature->SwimSpeed ?: '-' }} | F: {{ $creature->FlySpeed ?: '-' }} sq
                </div>
            </div>
            <div class="p-3 parchment-inset rounded-lg">
                <div class="text-[11px] font-semibold text-stone-600 uppercase">DR / MR</div>
                <div class="text-xs font-bold text-stone-900 mt-1 font-mono">
                    {{ $creature->DR ?: '-' }} / {{ $creature->MR ?: '-' }}
                </div>
            </div>
            <div class="p-3 parchment-inset rounded-lg">
                <div class="text-[11px] font-semibold text-stone-600 uppercase">Body Type</div>
                <div class="text-xs font-bold text-stone-900 mt-1">{{ $bodyDesc }}</div>
            </div>
            <div class="p-3 parchment-inset rounded-lg">
                <div class="text-[11px] font-semibold text-stone-600 uppercase">Alignment</div>
                <div class="text-xs font-bold text-stone-900 mt-1">{{ $creature->Alignment ?? '—' }}</div>
            </div>
            @if(!empty($creature->AvgLengthM) || !empty($creature->AvgLengthF))
                <div class="p-3 parchment-inset rounded-lg">
                    <div class="text-[11px] font-semibold text-stone-600 uppercase">Avg Size (M/F)</div>
                    <div class="text-xs font-bold text-stone-900 mt-1">
                        {{ $creature->AvgLengthM ?? '-' }} m {{ !empty($creature->AvgLengthF) ? '/ ' . $creature->AvgLengthF . ' m' : '' }}
                    </div>
                </div>
            @endif
            @if(!empty($creature->AvgMassM) || !empty($creature->AvgMassF))
                <div class="p-3 parchment-inset rounded-lg">
                    <div class="text-[11px] font-semibold text-stone-600 uppercase">Avg Weight (M/F)</div>
                    <div class="text-xs font-bold text-stone-900 mt-1">
                        {{ $creature->AvgMassM ?? '-' }} kg {{ !empty($creature->AvgMassF) ? '/ ' . $creature->AvgMassF . ' kg' : '' }}
                    </div>
                </div>
            @endif
            @if(!empty($creature->AdultAge) || !empty($creature->MatureAge) || !empty($creature->OldAge) || !empty($creature->VenerableAge))
                <div class="p-3 parchment-inset rounded-lg">
                    <div class="text-[11px] font-semibold text-stone-600 uppercase">Age Categories (A/M/O/V)</div>
                    <div class="text-xs font-bold text-stone-900 mt-1 font-mono">
                        {{ $creature->AdultAge ?: '-' }} / {{ $creature->MatureAge ?: '-' }} / {{ $creature->OldAge ?: '-' }} / {{ $creature->VenerableAge ?: '-' }} yrs
                    </div>
                </div>
            @endif
            @if(!empty($creature->Feeding))
                <div class="p-3 parchment-inset rounded-lg">
                    <div class="text-[11px] font-semibold text-stone-600 uppercase">Feeding Habits</div>
                    <div class="text-xs font-bold text-stone-900 mt-1">{{ $creature->Feeding }}</div>
                </div>
            @endif
        </div>

        <!-- Combat & Attacks -->
        @if(!empty($creature->NaturalAttacks))
            <div>
                <h3 class="text-xs uppercase font-bold text-amber-900/80 tracking-wider mb-1">Natural Attacks</h3>
                <div class="text-xs text-stone-800 parchment-inset p-3 rounded-lg leading-relaxed space-y-1">
                    {!! \App\Helpers\RolLink::parseNaturalAttacks($creature->NaturalAttacks, (int)($creature->SizeClass ?? 0)) !!}
                </div>
            </div>
        @endif

        <!-- Racial Traits -->
        @if(!empty($creature->RacialTraits))
            <div>
                <h3 class="text-xs uppercase font-bold text-amber-900/80 tracking-wider mb-1">Racial Traits &amp; Special Abilities</h3>
                <div class="text-xs text-stone-800 bg-amber-100/50 p-3 rounded-lg border border-amber-900/20 leading-relaxed space-y-1">
                    {!! \App\Helpers\RolLink::parseTraits($creature->RacialTraits, false) !!}
                </div>
            </div>
        @endif

        <!-- Default Culture & Cultural Traits -->
        @if(!empty($culture))
            <div class="p-4 parchment-inset rounded-xl text-sm space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-bold text-amber-950">Default Culture: {{ $culture->Name }}</span>
                    @if(!empty($cultureClasses))
                        <span class="text-xs text-stone-700 font-medium">Class Configurations: {{ implode(', ', array_filter($cultureClasses)) }}</span>
                    @endif
                </div>
                @if(!empty($culture->Traits))
                    <div class="text-xs text-stone-800 bg-amber-50/70 p-3 rounded-lg border border-amber-900/15 leading-relaxed space-y-1">
                        {!! \App\Helpers\RolLink::parseTraits($culture->Traits, false) !!}
                    </div>
                @endif
            </div>
        @endif

        <!-- Description / Lore -->
        @if(!empty($creature->Appearance) || !empty($creature->Personality) || !empty($creature->Organization))
            <div class="pt-4 border-t border-amber-900/20 text-sm space-y-3">
                @if(!empty($creature->Organization))
                    <div>
                        <span class="font-bold text-stone-900 block mb-1">Organization:</span>
                        <div class="text-stone-700 text-xs leading-relaxed">{!! \App\Helpers\RolLink::formatText($creature->Organization) !!}</div>
                    </div>
                @endif
                @if(!empty($creature->Appearance))
                    <div>
                        <span class="font-bold text-stone-900 block mb-1">Physical Appearance:</span>
                        <div class="text-stone-700 text-xs leading-relaxed">{!! \App\Helpers\RolLink::formatText($creature->Appearance) !!}</div>
                    </div>
                @endif
                @if(!empty($creature->Personality))
                    <div>
                        <span class="font-bold text-stone-900 block mb-1">Personality &amp; Behavior:</span>
                        <div class="text-stone-700 text-xs leading-relaxed">{!! \App\Helpers\RolLink::formatText($creature->Personality) !!}</div>
                    </div>
                @endif
            </div>
        @endif
    </div>

    <!-- Generated Stat Block(s) -->
    @if(!empty($statBlocks))
        <div class="space-y-4">
            <div class="flex items-center justify-between border-b border-amber-900/20 pb-2">
                <h2 class="text-lg font-bold text-stone-900 font-serif flex items-center gap-2">
                    <span>📜</span> Full Creature / NPC Stat Block{{ count($statBlocks) > 1 ? 's' : '' }}
                </h2>
                <span class="text-xs text-stone-600 font-mono">{{ count($statBlocks) }} Configuration{{ count($statBlocks) > 1 ? 's' : '' }}</span>
            </div>
            <div class="space-y-4">
                @foreach($statBlocks as $sb)
                    <x-statblock-interactive 
                        :calc="$sb['calc_state']" 
                        :rawEntity="$sb['entity_data']" 
                        :configString="$sb['config_string']" 
                        :classicHtml="$sb['classic_html']"
                        :initialMode="'interactive'"
                        :canToggleMode="true"
                    />
                @endforeach
            </div>
        </div>
    @elseif(!empty($statBlocksHtml))
        <div class="parchment-card border-2 border-amber-800/40 rounded-xl p-6 shadow-sm space-y-4">
            <div class="flex items-center justify-between border-b border-amber-900/20 pb-3">
                <h2 class="text-lg font-bold text-amber-950 font-serif flex items-center gap-2">
                    <span>📜</span> Full Creature / NPC Stat Block(s)
                </h2>
                <span class="text-xs text-amber-900 font-medium">RoL d20 Format</span>
            </div>
            <div class="space-y-4 text-xs leading-relaxed font-mono text-stone-900">
                @foreach(explode("\n", trim($statBlocksHtml)) as $block)
                    @if(trim($block) !== '')
                        <div class="p-4 parchment-inset rounded-lg shadow-sm">
                            {!! $block !!}
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
