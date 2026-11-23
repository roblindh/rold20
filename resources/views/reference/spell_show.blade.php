@extends('layouts.app', ['title' => $spell->Name . ' - Spell Details'])

@section('content')
<div class="space-y-6">
    <div class="border-b border-amber-900/20 pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                <h1 class="text-2xl sm:text-3xl font-bold">{{ $spell->Name }}</h1>
                @if($spell->Descriptors)
                    <span class="text-xs bg-amber-900/10 text-amber-950 px-2 py-0.5 rounded border border-amber-900/25 font-mono font-semibold">
                        {{ $spell->Descriptors }}
                    </span>
                @endif
            </div>
            <p class="text-stone-600 text-xs sm:text-sm mt-1">
                Associated Skills: <span class="font-medium text-stone-900">{!! \App\Helpers\RolLink::formatText($spell->Skills) !!}</span>
            </p>
        </div>
        <a href="{{ route('reference.spells', [], false) }}" class="btn-rol-secondary text-xs py-1.5 px-3 shrink-0 self-start sm:self-auto">
            &larr; Back to Spells
        </a>
    </div>

    <!-- Quick Stats Grid -->
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-3 sm:gap-4">
        <div class="parchment-inset rounded-xl p-3.5">
            <div class="text-[11px] text-stone-600 font-semibold uppercase tracking-wider">Action Time</div>
            <div class="text-sm font-bold text-stone-900 mt-1 font-mono">{!! \App\Helpers\RolLink::formatText($spell->ActionTime ?? '7 AP') !!}</div>
        </div>
        <div class="parchment-inset rounded-xl p-3.5">
            <div class="text-[11px] text-stone-600 font-semibold uppercase tracking-wider">Base Cost</div>
            <div class="text-sm font-bold mt-1 font-mono text-amber-900">{!! \App\Helpers\RolLink::formatText($spell->Cost ?? '0 PP') !!}</div>
        </div>
        <div class="parchment-inset rounded-xl p-3.5">
            <div class="text-[11px] text-stone-600 font-semibold uppercase tracking-wider">Range</div>
            <div class="text-sm font-bold text-stone-900 mt-1">{!! \App\Helpers\RolLink::formatText($spell->Range ?? 'Touch') !!}</div>
        </div>
        <div class="parchment-inset rounded-xl p-3.5">
            <div class="text-[11px] text-stone-600 font-semibold uppercase tracking-wider">Duration</div>
            <div class="text-sm font-bold text-stone-900 mt-1">{!! \App\Helpers\RolLink::formatText($spell->Duration ?? 'Instantaneous') !!}</div>
        </div>
        <div class="parchment-inset rounded-xl p-3.5">
            <div class="text-[11px] text-stone-600 font-semibold uppercase tracking-wider">Frequency / Rarity</div>
            <div class="text-sm font-bold text-stone-900 mt-1">
                {{ $spell->Frequency ? $spell->Frequency . '/9' : '5/9' }}
                <span class="text-[11px] font-normal text-stone-600">({{ match((int)($spell->Frequency ?? 5)) {
                    9 => 'Ubiquitous',
                    8 => 'Very Common',
                    7 => 'Common',
                    6 => 'Fairly Common',
                    5 => 'Uncommon',
                    4 => 'Rare',
                    3 => 'Very Rare',
                    2 => 'Extremely Rare',
                    1 => 'Unique',
                    default => 'Average',
                } }})</span>
            </div>
        </div>
        @if(!empty($spell->Target))
            <div class="parchment-inset rounded-xl p-3.5">
                <div class="text-[11px] text-stone-600 font-semibold uppercase tracking-wider">Target / Area</div>
                <div class="text-sm font-bold text-stone-900 mt-1">{!! \App\Helpers\RolLink::formatText($spell->Target) !!}</div>
            </div>
        @endif
        @if(!empty($spell->Implements))
            <div class="parchment-inset rounded-xl p-3.5">
                <div class="text-[11px] text-stone-600 font-semibold uppercase tracking-wider">Implements</div>
                <div class="text-sm font-bold text-stone-900 mt-1">{!! \App\Helpers\RolLink::formatText($spell->Implements) !!}</div>
            </div>
        @endif
    </div>

    <!-- Attack / Saving Check Banner -->
    @if(!empty($spell->AttackCheck))
        <div class="bg-amber-900/10 border border-amber-900/25 rounded-xl p-4">
            <span class="text-xs uppercase font-bold text-amber-900 tracking-wider block">Attack Check:</span>
            <div class="text-sm font-bold text-stone-900 font-mono mt-0.5">{!! \App\Helpers\RolLink::formatText($spell->AttackCheck) !!}</div>
        </div>
    @endif

    <!-- Description & Details Card -->
    <div class="parchment-card p-6 shadow-sm space-y-5">
        @if(!empty($spell->Description))
            <div>
                <h2 class="text-lg font-bold text-stone-900 font-serif mb-2">Description</h2>
                <div class="text-stone-800 leading-relaxed text-sm">{!! \App\Helpers\RolLink::formatText($spell->Description) !!}</div>
            </div>
        @endif

        <!-- Spell Variations & Options -->
        @if(isset($options) && count($options) > 0)
            <div class="space-y-3 pt-2">
                <h3 class="text-base font-bold text-amber-950 font-serif flex items-center gap-2">
                    <span>✨</span> Spell Variations &amp; Sub-Powers ({{ count($options) }})
                </h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-amber-900/15 text-sm border border-amber-900/20 rounded-lg overflow-hidden">
                        <thead class="font-semibold text-xs uppercase">
                            <tr>
                                <th class="px-4 py-2.5 text-left">Variation</th>
                                <th class="px-3 py-2.5 text-left">Descriptors</th>
                                <th class="px-3 py-2.5 text-left">Required Skills</th>
                                <th class="px-3 py-2.5 text-center">Cost</th>
                                <th class="px-4 py-2.5 text-left">Description</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-amber-900/10">
                            @foreach($options as $opt)
                                <tr>
                                    <td class="px-4 py-3 font-semibold text-amber-950 whitespace-nowrap">{{ $opt->Name }}</td>
                                    <td class="px-3 py-3 text-xs font-mono text-stone-600 whitespace-nowrap">{{ $opt->Descriptors ?? '—' }}</td>
                                    <td class="px-3 py-3 text-xs text-stone-800 whitespace-nowrap">{!! \App\Helpers\RolLink::formatText($opt->Skills ?? '—') !!}</td>
                                    <td class="px-3 py-3 text-xs font-mono font-bold text-amber-800 text-center whitespace-nowrap">{!! \App\Helpers\RolLink::formatText($opt->Cost ?? '—') !!}</td>
                                    <td class="px-4 py-3 text-xs text-stone-800 leading-relaxed">{!! \App\Helpers\RolLink::formatText($opt->Description ?? '—') !!}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if(!empty($spell->Options))
            <div class="p-4 bg-amber-100/50 rounded-xl border border-amber-900/20 text-sm space-y-1">
                <span class="font-bold block text-amber-950">Additional Options &amp; Configurations:</span>
                <div class="text-xs text-stone-800 leading-relaxed">{!! \App\Helpers\RolLink::formatText($spell->Options) !!}</div>
            </div>
        @endif

        @if(!empty($spell->Results))
            <div class="p-4 parchment-inset rounded-xl text-sm space-y-1">
                <span class="font-bold block text-amber-950">Resolution &amp; Action Check Results:</span>
                <div class="text-xs text-stone-800 leading-relaxed font-mono">{!! \App\Helpers\RolLink::formatText($spell->Results) !!}</div>
            </div>
        @endif

        @if(!empty($spell->Modifiers))
            <div class="p-4 parchment-inset rounded-xl text-sm space-y-1">
                <span class="font-bold block text-amber-950">Modifiers &amp; Triggers:</span>
                <div class="text-xs text-stone-800 leading-relaxed font-mono">{!! \App\Helpers\RolLink::formatText($spell->Modifiers) !!}</div>
            </div>
        @endif
    </div>
</div>
@endsection
