@extends('layouts.app', ['title' => $skill->Name . ' - Skill Details'])

@section('content')
<div class="space-y-6">
    <div class="border-b border-amber-900/20 pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl sm:text-3xl font-bold">{{ $skill->Name }}</h1>
                <span class="text-xs sm:text-sm font-mono bg-amber-900/10 text-amber-950 px-2 py-0.5 rounded border border-amber-900/25 font-bold">
                    {{ $skill->Abbreviation }}
                </span>
            </div>
            <p class="text-stone-600 text-xs sm:text-sm mt-1">
                Category: <span class="font-medium text-stone-900">{{ $skill->TypeName ?? 'General Skill' }}</span> |
                Type ID: {{ $skill->Type }}
            </p>
        </div>
        <a href="{{ route('reference.skills', [], false) }}" class="btn-rol-secondary text-xs py-1.5 px-3 shrink-0 self-start sm:self-auto">
            &larr; Back to Skills
        </a>
    </div>

    <!-- Description Card -->
    <div class="parchment-card p-6 shadow-sm space-y-4">
        @if(!empty($skill->Description))
            <div>
                <h2 class="text-lg font-bold text-stone-900 font-serif mb-2">Description</h2>
                <div class="text-stone-800 leading-relaxed text-sm">{!! \App\Helpers\RolLink::formatText($skill->Description) !!}</div>
            </div>
        @endif

        @if(!empty($skill->Prereqs))
            <div class="p-3 bg-amber-50/90 rounded-lg border border-amber-300 text-sm text-amber-950">
                <span class="font-bold">Prerequisites:</span> {!! \App\Helpers\RolLink::formatText($skill->Prereqs) !!}
            </div>
        @endif
    </div>

    <!-- Specializations -->
    @if(count($specializations) > 0)
        <div class="parchment-card p-6 shadow-sm space-y-4">
            <h2 class="text-lg font-bold text-stone-900 font-serif">{{ $skill->Name }} Specializations</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-amber-900/15 text-sm">
                    <thead class="font-semibold">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Specialization</th>
                            <th class="px-4 py-2.5 text-left">Description</th>
                            <th class="px-4 py-2.5 text-left">Prerequisites</th>
                            <th class="px-4 py-2.5 text-left">Benefits</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-amber-900/10">
                        @foreach($specializations as $spec)
                            @php
                                $specBenefits = !empty($spec->Traits) ? \App\Helpers\RolLink::parseTraits($spec->Traits, false) : '';
                            @endphp
                            <tr>
                                <td class="px-4 py-2.5 font-semibold text-stone-900 whitespace-nowrap">{{ $spec->Name }}</td>
                                <td class="px-4 py-2.5 text-stone-700 text-xs sm:text-sm">{!! \App\Helpers\RolLink::formatText($spec->Description ?? '—') !!}</td>
                                <td class="px-4 py-2.5 text-xs text-stone-600 whitespace-nowrap">{!! \App\Helpers\RolLink::formatText($spec->Prereqs ?? '—') !!}</td>
                                <td class="px-4 py-2.5 text-xs text-stone-800">{!! $specBenefits ?: '—' !!}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Skill Benefits -->
    @if(count($benefits) > 0)
        <div class="parchment-card p-6 shadow-sm space-y-4">
            <h2 class="text-lg font-bold text-stone-900 font-serif">{{ $skill->Name }} Level Benefits</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-amber-900/15 text-sm">
                    <thead class="font-semibold">
                        <tr>
                            <th class="px-4 py-2.5 text-center w-24">Level</th>
                            <th class="px-4 py-2.5 text-left">Benefits &amp; Modifiers</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-amber-900/10">
                        @foreach($benefits as $ben)
                            @php
                                $benefitDesc = !empty($ben->Traits) 
                                    ? \App\Helpers\RolLink::parseTraits($ben->Traits, false) 
                                    : ($ben->Benefit ?? '—');
                            @endphp
                            <tr>
                                <td class="px-4 py-2.5 text-center font-bold text-amber-900 font-mono">{{ $ben->SkillLevel }}</td>
                                <td class="px-4 py-2.5 text-xs sm:text-sm text-stone-800 leading-relaxed">{!! $benefitDesc !!}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Skill-Related Actions -->
    @if(isset($actions) && count($actions) > 0)
        <div class="parchment-card p-6 shadow-sm space-y-4">
            <div class="flex items-center justify-between border-b border-amber-900/20 pb-3">
                <h2 class="text-lg font-bold text-stone-900 font-serif flex items-center gap-2">
                    <span>⚡</span> {{ $skill->Name }} Actions ({{ count($actions) }})
                </h2>
                <span class="text-xs text-stone-600 font-medium">* Untrained actions marked</span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-amber-900/15 text-sm">
                    <thead class="font-semibold">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Action</th>
                            <th class="px-3 py-2.5 text-left">Category</th>
                            <th class="px-3 py-2.5 text-left">Time</th>
                            <th class="px-4 py-2.5 text-left">Action Check</th>
                            <th class="col-action px-3 py-2.5">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-amber-900/10">
                        @foreach($actions as $act)
                            <tr class="hover:bg-amber-900/5 transition">
                                <td class="px-4 py-2.5 font-semibold text-amber-950 whitespace-nowrap">
                                    <a href="{{ route('reference.actions.show', ['name' => urlencode($act->Name)], false) }}" class="hover:underline text-amber-900 hover:text-amber-700">
                                        {{ $act->Name }}{{ !str_contains($act->Descriptors ?? '', 'Untrained') ? '*' : '' }}
                                    </a>
                                </td>
                                <td class="px-3 py-2.5 text-xs text-stone-700 whitespace-nowrap">
                                    <span class="bg-amber-900/10 text-amber-950 px-2 py-0.5 rounded text-xs border border-amber-900/20">
                                        {{ $act->CategoryName ?? 'General' }}
                                    </span>
                                </td>
                                <td class="px-3 py-2.5 text-xs font-mono text-stone-700 whitespace-nowrap">{{ $act->ActionTime ?? '1 AP' }}</td>
                                <td class="px-4 py-2.5 text-xs font-mono text-stone-800">{!! \App\Helpers\RolLink::formatText($act->ActionCheck ?? '—') !!}</td>
                                <td class="col-action px-3 py-2.5">
                                    <a href="{{ route('reference.actions.show', ['name' => urlencode($act->Name)], false) }}" class="btn-action-view">
                                        <span>View</span> <span>&rarr;</span>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Class Access Matrix -->
    @if(count($classes) > 0 && !empty($access))
        <div class="parchment-card p-6 shadow-sm space-y-3">
            <h2 class="text-lg font-bold text-stone-900 font-serif">Class Access Matrix</h2>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-2">
                @foreach($classes as $cls)
                    @php
                        $isPrim = isset($access[$cls->ID]) && $access[$cls->ID] == 1;
                        $isSec = isset($access[$cls->ID]) && $access[$cls->ID] == 0;
                    @endphp
                    <div class="p-2.5 rounded-lg border text-center text-xs {{ $isPrim ? 'bg-emerald-50 border-emerald-400 text-emerald-950 font-bold' : ($isSec ? 'parchment-inset text-stone-800 font-medium' : 'bg-stone-100/60 border-stone-200/80 text-stone-400') }}">
                        <div class="font-mono text-xs uppercase tracking-wider text-stone-500">{{ $cls->Abbreviation }}</div>
                        <div class="truncate text-stone-900 font-semibold mt-0.5">{{ $cls->Name }}</div>
                        <div class="text-[11px] mt-1 {{ $isPrim ? 'text-emerald-800 font-bold' : ($isSec ? 'text-stone-700' : 'text-stone-400') }}">
                            {{ $isPrim ? 'X (Primary)' : ($isSec ? '/ (Secondary)' : '—') }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
