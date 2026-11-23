@extends('layouts.app', ['title' => $item->Name . ' - Item Details'])

@section('content')
<div class="space-y-6">
    <div class="border-b border-amber-900/20 pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl sm:text-3xl font-bold">{{ $item->Name }}</h1>
            </div>
            <p class="text-stone-600 text-xs sm:text-sm mt-1">
                Type: <span class="font-medium text-stone-900">{{ $item->TypeName ?? 'Mundane' }} {{ $item->SubtypeName ? '— ' . $item->SubtypeName : '' }}</span>
            </p>
        </div>
        <a href="{{ route('reference.equipment', [], false) }}" class="btn-rol-secondary text-xs py-1.5 px-3 shrink-0 self-start sm:self-auto">
            &larr; Back to Equipment
        </a>
    </div>

    <!-- Quick Stats Grid -->
    <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-8 gap-2.5 sm:gap-3">
        <div class="p-3 parchment-inset rounded-xl text-center">
            <div class="text-[10px] font-semibold text-stone-600 uppercase tracking-wider">Value</div>
            <div class="text-sm font-bold text-amber-900 mt-1 font-mono">{{ $item->Cost ? $item->Cost . ' sp' : '—' }}</div>
        </div>
        <div class="p-3 parchment-inset rounded-xl text-center">
            <div class="text-[10px] font-semibold text-stone-600 uppercase tracking-wider">Weight</div>
            <div class="text-sm font-bold text-stone-900 mt-1 font-mono">{{ $item->Weight ? $item->Weight . ' kg' : '—' }}</div>
        </div>
        <div class="p-3 parchment-inset rounded-xl text-center">
            <div class="text-[10px] font-semibold text-stone-600 uppercase tracking-wider">Size</div>
            <div class="text-sm font-bold text-stone-900 mt-1">{{ $sizeAbbr }} <span class="text-[11px] text-stone-600">({{ $sizeDesc }})</span></div>
        </div>
        <div class="p-3 parchment-inset rounded-xl text-center">
            <div class="text-[10px] font-semibold text-stone-600 uppercase tracking-wider">EC Mod</div>
            <div class="text-sm font-bold text-stone-900 mt-1 font-mono">{{ ($item->ECMod ?? 0) >= 0 ? '+' : '' }}{{ $item->ECMod ?? 0 }}</div>
        </div>
        <div class="p-3 parchment-inset rounded-xl text-center">
            <div class="text-[10px] font-semibold text-stone-600 uppercase tracking-wider">Item DR</div>
            <div class="text-sm font-bold text-stone-900 mt-1 font-mono">{{ $itemDR }}</div>
        </div>
        <div class="p-3 parchment-inset rounded-xl text-center">
            <div class="text-[10px] font-semibold text-stone-600 uppercase tracking-wider">Item HP</div>
            <div class="text-sm font-bold text-stone-900 mt-1 font-mono">{{ $itemHP }}</div>
        </div>
        <div class="p-3 parchment-inset rounded-xl text-center">
            <div class="text-[10px] font-semibold text-stone-600 uppercase tracking-wider">Frequency</div>
            <div class="text-sm font-bold text-stone-900 mt-1 font-mono">{{ $item->Frequency ?? 5 }}/9</div>
        </div>
        <div class="p-3 parchment-inset rounded-xl text-center">
            <div class="text-[10px] font-semibold text-stone-600 uppercase tracking-wider">Base Material</div>
            <div class="text-sm font-bold text-stone-900 mt-1 truncate">{{ $item->MaterialName ?? '—' }}</div>
        </div>
    </div>

    <!-- Details Card -->
    <div class="parchment-card p-6 shadow-sm space-y-5">
        @if(!empty($item->Description))
            <div>
                <h2 class="text-lg font-bold text-stone-900 font-serif mb-2">Description</h2>
                <div class="text-stone-800 leading-relaxed text-sm">{!! \App\Helpers\RolLink::formatText($item->Description) !!}</div>
            </div>
        @endif

        @if(!empty($item->Traits))
            <div class="p-4 parchment-inset rounded-xl text-sm space-y-1">
                <span class="font-bold block text-amber-950 mb-1">Item Traits &amp; Combat Properties:</span>
                <div class="text-xs text-stone-800 bg-amber-50/70 p-3 rounded-lg border border-amber-900/15 leading-relaxed space-y-1 font-mono">
                    {!! \App\Helpers\RolLink::parseTraits($item->Traits, false) !!}
                </div>
            </div>
        @endif

        @if(!empty($item->Special))
            <div class="p-4 bg-amber-50/80 rounded-xl border border-amber-300 text-sm space-y-1">
                <span class="font-bold block text-amber-950 mb-1">Special Properties:</span>
                <div class="text-xs text-stone-800 leading-relaxed">{!! \App\Helpers\RolLink::formatText($item->Special) !!}</div>
            </div>
        @endif

        @if(!empty($item->MaterialSpecial))
            <div class="p-4 parchment-inset rounded-xl text-sm space-y-1">
                <span class="font-bold block text-amber-950 mb-1">Material Properties ({{ $item->MaterialName }}):</span>
                <div class="text-xs text-stone-800 leading-relaxed">{!! \App\Helpers\RolLink::formatText($item->MaterialSpecial) !!}</div>
            </div>
        @endif
    </div>
</div>
@endsection
