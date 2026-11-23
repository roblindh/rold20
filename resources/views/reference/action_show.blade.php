@extends('layouts.app', ['title' => $action->Name . ' - Action Details'])

@section('content')
<div class="space-y-6">
    <div class="border-b border-amber-900/20 pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                <h1 class="text-2xl sm:text-3xl font-bold">{{ $action->Name }}</h1>
                @if($action->Descriptors)
                    <span class="text-xs bg-amber-900/10 text-amber-950 px-2 py-0.5 rounded border border-amber-900/25 font-mono font-semibold">
                        {{ $action->Descriptors }}
                    </span>
                @endif
            </div>
            <p class="text-stone-600 text-xs sm:text-sm mt-1">
                Category: <span class="font-medium text-stone-900">{{ $action->CategoryName ?? 'General Action' }}</span>
            </p>
        </div>
        <a href="{{ route('reference.actions', [], false) }}" class="btn-rol-secondary text-xs py-1.5 px-3 shrink-0 self-start sm:self-auto">
            &larr; Back to Actions
        </a>
    </div>

    <!-- Quick Stats & Mechanics Grid -->
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3 sm:gap-4">
        <div class="parchment-inset rounded-xl p-3.5">
            <div class="text-[11px] text-stone-600 font-semibold uppercase tracking-wider">Action Time</div>
            <div class="text-sm font-bold text-stone-900 mt-1 font-mono">{!! \App\Helpers\RolLink::formatText($action->ActionTime ?? '1 AP') !!}</div>
        </div>
        @if(!empty($action->Cost))
            <div class="parchment-inset rounded-xl p-3.5">
                <div class="text-[11px] text-stone-600 font-semibold uppercase tracking-wider">Cost</div>
                <div class="text-sm font-bold text-stone-900 mt-1">{!! \App\Helpers\RolLink::formatText($action->Cost) !!}</div>
            </div>
        @endif
        @if(!empty($action->Range))
            <div class="parchment-inset rounded-xl p-3.5">
                <div class="text-[11px] text-stone-600 font-semibold uppercase tracking-wider">Range</div>
                <div class="text-sm font-bold text-stone-900 mt-1">{!! \App\Helpers\RolLink::formatText($action->Range) !!}</div>
            </div>
        @endif
        @if(!empty($action->Duration))
            <div class="parchment-inset rounded-xl p-3.5">
                <div class="text-[11px] text-stone-600 font-semibold uppercase tracking-wider">Duration</div>
                <div class="text-sm font-bold text-stone-900 mt-1">{!! \App\Helpers\RolLink::formatText($action->Duration) !!}</div>
            </div>
        @endif
        @if(!empty($action->Target))
            <div class="parchment-inset rounded-xl p-3.5">
                <div class="text-[11px] text-stone-600 font-semibold uppercase tracking-wider">Target / Area</div>
                <div class="text-sm font-bold text-stone-900 mt-1">{!! \App\Helpers\RolLink::formatText($action->Target) !!}</div>
            </div>
        @endif
        @if(!empty($action->Implements))
            <div class="parchment-inset rounded-xl p-3.5">
                <div class="text-[11px] text-stone-600 font-semibold uppercase tracking-wider">Implements</div>
                <div class="text-sm font-bold text-stone-900 mt-1">{!! \App\Helpers\RolLink::formatText($action->Implements) !!}</div>
            </div>
        @endif
        @if(!empty($action->Trigger))
            <div class="bg-rose-50/80 border border-rose-300 rounded-xl p-3.5 sm:col-span-2">
                <div class="text-[11px] text-rose-800 font-semibold uppercase tracking-wider">Reaction Trigger</div>
                <div class="text-sm font-bold text-rose-950 mt-1">{!! \App\Helpers\RolLink::formatText($action->Trigger) !!}</div>
            </div>
        @endif
    </div>

    <!-- Action Check Banner -->
    @if(!empty($action->ActionCheck))
        <div class="bg-amber-900/10 border border-amber-900/25 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <span class="text-xs uppercase font-bold text-amber-900 tracking-wider block">Required Action Check:</span>
                <div class="text-sm font-bold text-stone-900 font-mono mt-0.5">{!! \App\Helpers\RolLink::formatText($action->ActionCheck) !!}</div>
            </div>
        </div>
    @endif

    <!-- Details Card -->
    <div class="parchment-card p-6 shadow-sm space-y-5">
        @if(!empty($action->Description))
            <div>
                <h2 class="text-lg font-bold text-stone-900 font-serif mb-2">Description</h2>
                <div class="text-stone-800 leading-relaxed text-sm">{!! \App\Helpers\RolLink::formatText($action->Description) !!}</div>
            </div>
        @endif

        @if(!empty($action->Results))
            <div class="p-4 parchment-inset rounded-xl text-sm space-y-1">
                <span class="font-bold block text-amber-950">Check Results &amp; Effects:</span>
                <div class="text-xs text-stone-800 leading-relaxed font-mono">{!! \App\Helpers\RolLink::formatText($action->Results) !!}</div>
            </div>
        @endif

        @if(!empty($action->Difficulties))
            <div class="p-4 bg-amber-50/80 rounded-xl border border-amber-300 text-sm space-y-1">
                <span class="font-bold block text-amber-950">Difficulties:</span>
                <div class="text-xs text-stone-800 leading-relaxed font-mono">{!! \App\Helpers\RolLink::formatText($action->Difficulties) !!}</div>
            </div>
        @endif

        @if(!empty($action->Modifiers))
            <div class="p-4 parchment-inset rounded-xl text-sm space-y-1">
                <span class="font-bold block text-amber-950">Situational Modifiers:</span>
                <div class="text-xs text-stone-800 leading-relaxed font-mono">{!! \App\Helpers\RolLink::formatText($action->Modifiers) !!}</div>
            </div>
        @endif

        @if(!empty($action->APBoost))
            <div class="p-4 bg-amber-100/50 rounded-xl border border-amber-900/20 text-sm space-y-1">
                <span class="font-bold block text-amber-950">Action Point (AP) Boosts:</span>
                <div class="text-xs text-stone-800 leading-relaxed">{!! \App\Helpers\RolLink::formatText($action->APBoost) !!}</div>
            </div>
        @endif
    </div>
</div>
@endsection
