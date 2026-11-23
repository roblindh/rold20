@extends('layouts.app', ['title' => 'Spells Available by Skill - RoL d20'])

@section('content')
<div class="space-y-6">
    <!-- View Switcher -->
    <div class="flex items-center gap-2 border-b border-amber-900/20 pb-3 flex-wrap">
        <a href="{{ route('reference.spells', [], false) }}" class="btn-rol-secondary text-xs py-1.5 px-3">
            <span>🔍 Search View</span>
        </a>
        <a href="{{ route('reference.spells.list', [], false) }}" class="btn-rol-secondary text-xs py-1.5 px-3">
            <span>📋 Complete List &amp; Information Boxes</span>
        </a>
        <span class="btn-rol-primary text-xs py-1.5 px-3 cursor-default">
            <span>✨ By Skill Index</span>
        </span>
    </div>

    <!-- Header -->
    <div class="border-b border-amber-900/20 pb-4 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold flex items-center gap-2">
                <span>✨</span> Spells Available by Skill
            </h1>
            <p class="text-stone-700 text-sm mt-1">
                Index of all spells, powers, and variations mapped directly to their prerequisite supernatural skills.
            </p>
        </div>
    </div>

    <!-- Quick Navigation Jump Bar -->
    <div class="parchment-inset rounded-xl p-4 shadow-sm flex flex-wrap items-center gap-2 text-xs font-semibold">
        <span class="text-stone-600 py-1 mr-1">Jump to category:</span>
        @foreach($skillsData as $categoryTitle => $skillsList)
            @php
                $jumpId = Str::contains($categoryTitle, 'Arcane') ? 'arcane' : (Str::contains($categoryTitle, 'Divine') ? 'divine' : 'psi');
                $jumpIcon = Str::contains($categoryTitle, 'Arcane') ? '🔮' : (Str::contains($categoryTitle, 'Divine') ? '☀️' : '🧠');
            @endphp
            <a href="#{{ $jumpId }}" class="px-3 py-1 bg-amber-50 text-amber-950 hover:bg-amber-800 hover:text-amber-50 rounded-lg border border-amber-900/25 transition inline-flex items-center gap-1">
                <span>{{ $jumpIcon }}</span> {{ $categoryTitle }} ({{ count($skillsList) }})
            </a>
        @endforeach
    </div>

    <!-- Skills Groupings -->
    <div class="space-y-10">
        @foreach($skillsData as $categoryTitle => $skillsList)
            @php
                $anchorId = Str::contains($categoryTitle, 'Arcane') ? 'arcane' : (Str::contains($categoryTitle, 'Divine') ? 'divine' : 'psi');
            @endphp
            <div id="{{ $anchorId }}" class="space-y-6 pt-2">
                <div class="border-b-2 border-amber-900/40 pb-2 flex items-center justify-between">
                    <h2 class="text-xl font-bold text-stone-900 flex items-center gap-2 font-serif">
                        <span>{{ Str::contains($categoryTitle, 'Arcane') ? '🔮' : (Str::contains($categoryTitle, 'Divine') ? '☀️' : '🧠') }}</span>
                        {{ $categoryTitle }}
                    </h2>
                    <span class="text-xs bg-amber-900/10 text-amber-950 border border-amber-800/30 px-2.5 py-1 rounded-full font-bold">
                        {{ count($skillsList) }} Skills
                    </span>
                </div>

                <div class="grid grid-cols-1 gap-6">
                    @foreach($skillsList as $item)
                        @php
                            $skill = $item['skill'];
                            $spells = $item['spells'];
                        @endphp
                        <div class="parchment-card rounded-xl shadow-sm overflow-hidden">
                            <!-- Skill Header -->
                            <div class="bg-amber-900/10 border-b border-amber-900/20 px-5 py-3.5 flex flex-col md:flex-row md:items-center justify-between gap-2">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <h3 class="text-lg font-bold text-stone-900 font-serif">
                                            <a href="{{ route('reference.skills.show', ['name' => urlencode($skill->Name)], false) }}" class="hover:text-amber-800 hover:underline">
                                                {{ $skill->Name }}
                                            </a>
                                        </h3>
                                        <span class="text-xs bg-amber-900/15 text-amber-950 border border-amber-900/20 font-mono px-2 py-0.5 rounded font-bold">
                                            {{ $skill->Abbreviation }}
                                        </span>
                                    </div>
                                    @if($skill->Prereqs)
                                        <p class="text-xs text-stone-600 mt-0.5">Prerequisites: {{ $skill->Prereqs }}</p>
                                    @endif
                                </div>
                                <span class="text-xs font-semibold text-amber-950 bg-amber-50/80 px-2.5 py-1 rounded border border-amber-900/20 shadow-sm">
                                    {{ count($spells) }} available spell{{ count($spells) === 1 ? '' : 's' }}
                                </span>
                            </div>

                            <!-- Spells Table for this Skill -->
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-amber-900/15 text-sm">
                                    <thead class="text-xs uppercase font-semibold">
                                        <tr>
                                            <th class="px-4 py-2.5 text-left">Spell / Variation</th>
                                            <th class="px-3 py-2.5 text-left">Descriptors</th>
                                            <th class="px-3 py-2.5 text-center">Cost / PP</th>
                                            <th class="px-3 py-2.5 text-left">Time</th>
                                            <th class="col-action px-3 py-2.5">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-amber-900/10">
                                        @forelse($spells as $sItem)
                                            @php
                                                $spell = $sItem['spell'];
                                                $options = $sItem['options'];
                                            @endphp
                                            <!-- Main Spell Row -->
                                            <tr class="hover:bg-amber-900/5 transition">
                                                <td class="px-4 py-2.5 font-semibold text-amber-950">
                                                    <a href="{{ route('reference.spells.show', ['name' => urlencode($spell->Name)], false) }}" class="text-amber-900 hover:text-amber-700 hover:underline">
                                                        {{ $spell->Name }}
                                                    </a>
                                                </td>
                                                <td class="px-3 py-2.5 text-xs text-stone-600 font-mono">
                                                    {{ $spell->Descriptors ?? '—' }}
                                                </td>
                                                <td class="px-3 py-2.5 text-center font-mono font-medium text-stone-700 text-xs">
                                                    {{ $spell->Cost ?? '0 PP' }}
                                                </td>
                                                <td class="px-3 py-2.5 text-xs text-stone-600 font-mono">
                                                    {{ $spell->ActionTime ?? '7 AP' }}
                                                </td>
                                                <td class="col-action px-3 py-2.5">
                                                    <a href="{{ route('reference.spells.show', ['name' => urlencode($spell->Name)], false) }}" class="btn-action-view">
                                                        <span>View</span> <span>&rarr;</span>
                                                    </a>
                                                </td>
                                            </tr>
                                            <!-- Sub-options / Variations -->
                                            @foreach($options as $opt)
                                                <tr class="bg-amber-950/5 text-xs text-stone-700">
                                                    <td class="px-4 py-1.5 pl-8 text-stone-600">
                                                        <div class="flex items-center gap-1.5">
                                                            <span class="text-amber-700">&bull;</span>
                                                            <span class="font-medium text-stone-800">Variation: {{ $opt->Name }}</span>
                                                        </div>
                                                    </td>
                                                    <td class="px-3 py-1.5 font-mono text-stone-500">
                                                        {{ $opt->Descriptors ?? '—' }}
                                                    </td>
                                                    <td class="px-3 py-1.5 text-center font-mono text-stone-700">
                                                        {{ $opt->Cost ?? '—' }}
                                                    </td>
                                                    <td class="px-3 py-1.5 text-stone-500 font-mono">
                                                        {{ $opt->ActionTime ?? '—' }}
                                                    </td>
                                                    <td class="col-action px-3 py-1.5"></td>
                                                </tr>
                                            @endforeach
                                        @empty
                                            <tr>
                                                <td colspan="5" class="px-4 py-4 text-center text-stone-500 text-xs italic">
                                                    No specific spells mapped directly to this skill.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
