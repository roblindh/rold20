@extends('layouts.app', ['title' => 'Treasure Generator'])

@section('content')
<div class="space-y-4" x-data="treasureGeneratorApp()" x-init="rollTreasure()">
    <!-- Header -->
    <div class="border-b border-amber-900/20 pb-3 flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-stone-900 flex items-center gap-2">
                <span>💎</span> Random Treasure & Hoard Generator
            </h1>
            <p class="text-stone-700 text-xs mt-0.5">Generate balanced loot hoards based on Encounter Level (EL), including coins, trade goods, gems, and procedurally rolled magic items.</p>
        </div>

        <div class="flex items-center gap-2.5 shrink-0 flex-wrap">
            <div class="flex items-center gap-1.5">
                <label class="text-xs font-bold text-amber-950 uppercase tracking-wider font-display shrink-0">EL:</label>
                <select x-model="el" @change="rollTreasure()" class="select-rol text-xs sm:text-sm font-semibold">
                    @foreach($levels as $lvl)
                        <option value="{{ $lvl }}">Encounter Level {{ $lvl }}</option>
                    @endforeach
                </select>
            </div>
            <button @click="rollTreasure()" :disabled="loading" class="btn-rol-primary text-xs sm:text-sm py-1.5 px-3.5 shadow-sm shrink-0">
                <span x-show="!loading">🎲 Roll Hoard</span>
                <span x-show="loading" class="animate-pulse">⏳</span>
                <span x-show="loading">Rolling...</span>
            </button>
        </div>
    </div>

    <!-- Results Display -->
    <div class="relative min-h-[300px]">
        <div x-show="loading" class="absolute inset-0 bg-white/70 backdrop-blur-sm flex flex-col items-center justify-center z-10 rounded-2xl gap-2" style="display: none;">
            <div class="text-2xl animate-pulse">🎲</div>
            <span class="text-amber-900 font-bold animate-pulse text-sm">Rolling treasure hoard...</span>
        </div>
        <div id="treasureResultContainer"></div>
    </div>

    <!-- Floating Toast Notification -->
    <div x-show="toastMsg" x-transition class="fixed bottom-6 right-6 z-50 bg-slate-900 text-white px-4 py-3 rounded-xl shadow-xl border border-amber-500/50 flex items-center gap-2.5 text-sm" style="display: none;">
        <span class="text-emerald-400 font-bold">✓</span>
        <span x-text="toastMsg"></span>
    </div>
</div>

<script>
function treasureGeneratorApp() {
    return {
        el: 1,
        loading: false,
        savingItemIdx: null,
        toastMsg: null,
        async rollTreasure() {
            this.loading = true;
            try {
                const res = await fetch('{{ route('utilities.treasuregen.roll', [], false) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ el: parseInt(this.el) || 1 })
                });
                const data = await res.json();
                const container = document.getElementById('treasureResultContainer');
                if (container) {
                    if (window.Alpine && typeof window.Alpine.destroyTree === 'function') {
                        window.Alpine.destroyTree(container);
                    }
                    container.innerHTML = data.html;
                    if (window.Alpine && typeof window.Alpine.initTree === 'function') {
                        window.Alpine.initTree(container);
                    }
                }
            } catch (e) {
                console.error('Treasure error', e);
            }
            this.loading = false;
        },
        async saveLootToChar(item, charId, idx) {
            if (!charId) return;
            this.savingItemIdx = idx;
            this.toastMsg = null;
            try {
                const res = await fetch('{{ route("utilities.itemgen.save-to-character", [], false) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    },
                    body: JSON.stringify({
                        character_id: charId,
                        name: item.name,
                        config_string: item.config_string,
                        value: item.value,
                        weight: item.weight,
                        size: item.size,
                        ec: item.ec,
                        pl: item.pl,
                        dr: item.dr,
                        hp: item.hp,
                        traits: item.traits,
                        mods: item.mods
                    })
                });
                const data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.message || 'Failed to save item.');
                this.toastMsg = data.message;
                setTimeout(() => this.toastMsg = null, 4000);
            } catch(e) {
                window.rolToast(e.message, 'error');
            } finally {
                this.savingItemIdx = null;
            }
        },
        async saveLootToCamp(item, campId, idx) {
            if (!campId) return;
            this.savingItemIdx = idx;
            this.toastMsg = null;
            try {
                const res = await fetch('{{ route("utilities.itemgen.save-to-campaign", [], false) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    },
                    body: JSON.stringify({
                        campaign_id: campId,
                        name: item.name,
                        config_string: item.config_string,
                        value: item.value,
                        weight: item.weight,
                        size: item.size,
                        ec: item.ec,
                        pl: item.pl,
                        dr: item.dr,
                        hp: item.hp,
                        traits: item.traits,
                        mods: item.mods
                    })
                });
                const data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.message || 'Failed to store item.');
                this.toastMsg = data.message;
                setTimeout(() => this.toastMsg = null, 4000);
            } catch(e) {
                window.rolToast(e.message, 'error');
            } finally {
                this.savingItemIdx = null;
            }
        }
    };
}

function hoardDistributor(config) {
    return {
        hoard: config.hoard || {},
        allCharacters: config.characters || [],
        campaigns: config.campaigns || [],
        selectedCampaign: '',
        selectedCharIds: [],
        showAllCharsOverride: false,
        mode: 'quick_split',
        assignedMagic: {},
        assignedGoods: {},
        distributing: false,
        distributed: false,
        distributionMessage: '',

        init() {
            if (config.initialCampaignId && this.campaigns.some(c => c.ID == config.initialCampaignId)) {
                this.selectedCampaign = String(config.initialCampaignId);
            } else {
                this.selectedCampaign = '';
            }
            this.syncCampaignParty();

            (this.hoard.magic_items || []).forEach((item, idx) => {
                this.assignedMagic[idx] = (this.selectedCharIds.length > 0) ? this.selectedCharIds[idx % this.selectedCharIds.length] : 'vault';
            });

            (this.hoard.goods || []).forEach((item, idx) => {
                this.assignedGoods[idx] = 'vault';
            });
        },

        syncCampaignParty() {
            if (!this.selectedCampaign || this.showAllCharsOverride) {
                this.selectedCharIds = this.allCharacters.map(c => c.ID);
                return;
            }
            const campId = parseInt(this.selectedCampaign);
            const campChars = this.allCharacters.filter(c => c.Campaign === campId || c.Campaign == campId);
            this.selectedCharIds = campChars.map(c => c.ID);
        },

        toggleChar(id) {
            id = parseInt(id);
            if (this.selectedCharIds.includes(id)) {
                this.selectedCharIds = this.selectedCharIds.filter(x => x !== id);
            } else {
                this.selectedCharIds.push(id);
            }
        },

        selectAll() {
            this.selectedCharIds = this.displayCharacters.map(c => c.ID);
        },

        deselectAll() {
            this.selectedCharIds = [];
        },

        get displayCharacters() {
            if (!this.selectedCampaign || this.showAllCharsOverride) return this.allCharacters;
            const campId = parseInt(this.selectedCampaign);
            return this.allCharacters.filter(c => c.Campaign === campId || c.Campaign == campId);
        },

        get partyCount() {
            return this.selectedCharIds.length;
        },

        get coinsSp() {
            if (this.hoard.coins_sp !== undefined) return this.hoard.coins_sp;
            const c = this.hoard.coins || {};
            return ((c.pp || 0) * 100) + ((c.gp || 0) * 10) + (c.sp || 0) + ((c.cp || 0) / 10);
        },

        get goodsSp() {
            const goods = this.hoard.goods || [];
            return goods.reduce((sum, g) => sum + (parseFloat(g.value || g.Value || 0)), 0);
        },

        get totalLiquidSp() {
            return Math.round(this.coinsSp + this.goodsSp);
        },

        get quickSplitPerCharSp() {
            if (this.partyCount === 0) return 0;
            return Math.floor(this.totalLiquidSp / this.partyCount);
        },

        get quickSplitRemainderSp() {
            if (this.partyCount === 0) return this.totalLiquidSp;
            return Math.round(this.totalLiquidSp - (this.quickSplitPerCharSp * this.partyCount));
        },

        get realisticSplitCoinsPerChar() {
            if (this.partyCount === 0) return { pp: 0, gp: 0, sp: 0, cp: 0 };
            const c = this.hoard.coins || {};
            return {
                pp: Math.floor((c.pp || 0) / this.partyCount),
                gp: Math.floor((c.gp || 0) / this.partyCount),
                sp: Math.floor((c.sp || 0) / this.partyCount),
                cp: Math.floor((c.cp || 0) / this.partyCount)
            };
        },

        get realisticSplitRemainderSp() {
            if (this.partyCount === 0) return this.coinsSp;
            const c = this.hoard.coins || {};
            const remPp = (c.pp || 0) % this.partyCount;
            const remGp = (c.gp || 0) % this.partyCount;
            const remSp = (c.sp || 0) % this.partyCount;
            const remCp = (c.cp || 0) % this.partyCount;
            return (remPp * 100) + (remGp * 10) + remSp + (remCp / 10);
        },

        async executeDistribution() {
            if (this.partyCount === 0 && !this.selectedCampaign) {
                window.rolToast('Please select at least one party member or a campaign vault to receive loot.', 'warning');
                return;
            }
            this.distributing = true;
            this.distributed = false;
            this.distributionMessage = '';

            try {
                const goodsPayload = (this.hoard.goods || []).map((g, idx) => ({
                    ...g,
                    assign_to: this.mode === 'realistic_split' ? (this.assignedGoods[idx] || 'vault') : 'vault'
                }));

                const magicPayload = (this.hoard.magic_items || []).map((m, idx) => ({
                    ...m,
                    assign_to: this.assignedMagic[idx] || 'vault'
                }));

                const payload = {
                    mode: this.mode,
                    character_ids: this.selectedCharIds,
                    campaign_id: this.selectedCampaign ? parseInt(this.selectedCampaign) : null,
                    coins: this.hoard.coins || {},
                    goods: goodsPayload,
                    magic: magicPayload
                };

                const res = await fetch('{{ route("utilities.treasuregen.distribute", [], false) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}'
                    },
                    body: JSON.stringify(payload)
                });

                const data = await res.json();
                if (!res.ok || !data.success) {
                    throw new Error(data.message || 'Failed to distribute hoard.');
                }

                this.distributed = true;
                this.distributionMessage = data.message;
            } catch (err) {
                window.rolToast('Distribution error: ' + err.message, 'error');
            } finally {
                this.distributing = false;
            }
        }
    };
}
</script>
@endsection
