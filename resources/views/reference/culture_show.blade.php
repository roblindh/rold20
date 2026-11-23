@extends('layouts.app', ['title' => $culture->Name . ' - Culture Details'])

@section('content')
<div class="space-y-6">
    <div class="border-b border-amber-900/20 pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                <h1 class="text-2xl sm:text-3xl font-bold">{{ $culture->Name }}</h1>
                @if(isset($culture->PCSuitability))
                    <span class="text-xs bg-amber-900/10 text-amber-950 px-2 py-0.5 rounded border border-amber-900/25 font-mono font-semibold">
                        Suitability {{ $culture->PCSuitability }}/5
                    </span>
                @endif
            </div>
            <p class="text-stone-600 text-xs sm:text-sm mt-1">
                @if(!empty($cultureClasses))
                    Class Configurations: <span class="font-medium text-stone-900">{{ implode(', ', array_filter($cultureClasses)) }}</span> | 
                @endif
                Languages: <span class="font-medium text-stone-900">{{ $culture->Languages ?? 'Common' }}</span>
            </p>
        </div>
        <a href="{{ route('reference.cultures', [], false) }}" class="btn-rol-secondary text-xs py-1.5 px-3 shrink-0 self-start sm:self-auto">
            &larr; Back to Cultures
        </a>
    </div>

    <!-- Quick Stats Grid -->
    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
        <div class="p-3 parchment-inset rounded-xl">
            <div class="text-[11px] font-semibold text-stone-600 uppercase">Native Languages</div>
            <div class="text-sm font-bold text-stone-900 mt-1">{{ $culture->Languages ?? 'Common' }}</div>
        </div>
        @if(!empty($cultureClasses))
            <div class="p-3 parchment-inset rounded-xl">
                <div class="text-[11px] font-semibold text-stone-600 uppercase">Class Configurations</div>
                <div class="text-sm font-bold text-stone-900 mt-1">{{ implode(', ', array_filter($cultureClasses)) }}</div>
            </div>
        @endif
        @if(isset($culture->StartingIP))
            <div class="p-3 parchment-inset rounded-xl">
                <div class="text-[11px] font-semibold text-stone-600 uppercase">Starting Improvement Points</div>
                <div class="text-sm font-bold text-amber-900 mt-1 font-mono">+{{ $culture->StartingIP }} IP</div>
            </div>
        @endif
    </div>

    <!-- Details Card -->
    <div class="parchment-card p-6 shadow-sm space-y-4">
        @if(!empty($culture->Description))
            <div>
                <h2 class="text-lg font-bold text-stone-900 font-serif mb-2">Description &amp; Society</h2>
                <div class="text-stone-800 leading-relaxed text-sm">{!! \App\Helpers\RolLink::formatText($culture->Description) !!}</div>
            </div>
        @endif

        @if(!empty($culture->Traits))
            <div class="p-4 parchment-inset rounded-xl text-sm space-y-1">
                <span class="font-bold block text-amber-950 mb-1">Cultural Traits &amp; Skill Modifiers:</span>
                <div class="text-xs text-stone-800 bg-amber-50/70 p-3 rounded-lg border border-amber-900/15 leading-relaxed space-y-1">
                    {!! \App\Helpers\RolLink::parseTraits($culture->Traits, false) !!}
                </div>
            </div>
        @endif

        @if(!empty($culture->NameTable))
            <div class="p-4 bg-amber-50/80 rounded-xl border border-amber-300 text-sm space-y-1">
                <span class="font-bold block text-amber-950 mb-1">Naming Conventions:</span>
                <div class="text-xs text-stone-800 font-mono leading-relaxed">{!! \App\Helpers\RolLink::formatText($culture->NameTable) !!}</div>
            </div>
        @endif
    </div>
</div>
@endsection
