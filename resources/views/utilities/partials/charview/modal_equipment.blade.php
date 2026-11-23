<!-- Equipment & Possessions Management Modal -->
<div x-show="showEquipmentModal" role="dialog" aria-modal="true" aria-label="Manage Equipment" style="display: none; z-index: 9999;" class="fixed inset-0 z-[9999] overflow-y-auto bg-slate-900/75 backdrop-blur-sm min-h-full flex items-start sm:items-center justify-center p-2 sm:p-4 pt-4 sm:pt-8" @keydown.escape.window="showEquipmentModal = false">
    <div class="bg-white rounded-xl shadow-2xl max-w-5xl w-full border border-slate-200 overflow-hidden relative z-[10000] max-h-[94vh] flex flex-col my-auto" @click.outside="showEquipmentModal = false">
        <!-- Modal Header -->
        <div class="px-6 py-4 flex items-center justify-between border-b border-slate-700 rounded-t-xl shrink-0" style="background-color: #3a4f63; color: #ffffff;">
            <div class="font-bold text-lg flex items-center gap-2" style="color: #ffffff;">
                <span>🎒</span>
                <span>Manage Equipment &amp; Possessions — {{ $character->Name }}</span>
                <span class="text-xs bg-amber-400 text-slate-950 font-bold px-2 py-0.5 rounded ml-2">
                    Wealth: {{ number_format($wealth) }} sp
                </span>
            </div>
            <button @click="showEquipmentModal = false" style="color: #cbd5e1;" class="hover:text-white font-bold text-xl cursor-pointer">&times;</button>
        </div>

        <!-- Modal Form -->
        <form action="{{ route('utilities.charview.manage-equipment', ['id' => $character->ID], false) }}" method="POST" class="p-6 overflow-y-auto space-y-4 flex-1 text-xs">
            @csrf

            <!-- Global Hidden Form Inputs for Reliable Submission -->
            <div class="hidden" aria-hidden="true">
                <template x-for="(item, idx) in equipmentItems" :key="(item.uid || 'item') + '_' + idx">
                    <div>
                        <input type="hidden" :name="'items[' + idx + '][uid]'" :value="item.uid">
                        <input type="hidden" :name="'items[' + idx + '][item_id]'" :value="item.item_id">
                        <input type="hidden" :name="'items[' + idx + '][name]'" :value="item.name">
                        <input type="hidden" :name="'items[' + idx + '][qty]'" :value="item.qty">
                        <input type="hidden" :name="'items[' + idx + '][unit_price]'" :value="item.unit_price">
                        <input type="hidden" :name="'items[' + idx + '][unit_weight]'" :value="item.unit_weight">
                        <input type="hidden" :name="'items[' + idx + '][is_container]'" :value="item.is_container ? '1' : '0'">
                        <input type="hidden" :name="'items[' + idx + '][item_type_id]'" :value="item.item_type_id">
                        <input type="hidden" :name="'items[' + idx + '][subtype]'" :value="item.subtype">
                        <input type="hidden" :name="'items[' + idx + '][traits]'" :value="item.traits || item.Traits || ''">
                        <input type="hidden" :name="'items[' + idx + '][mods]'" :value="item.mods || item.Mods || ''">
                        <input type="hidden" :name="'items[' + idx + '][config]'" :value="item.config || item.Config || item.config_string || ''">
                        <input type="hidden" :name="'items[' + idx + '][appearance]'" :value="item.appearance || item.Appearance || ''">
                        <input type="hidden" :name="'items[' + idx + '][history]'" :value="item.history || item.History || ''">
                        <input type="hidden" :name="'items[' + idx + '][container_id]'" :value="item.container_id || ''">
                        <input type="hidden" :name="'items[' + idx + '][slot]'" :value="item.slot || ''">
                        <template x-for="(locVal, cIdx) in (item.locations || [1,1,1,1,1])" :key="cIdx">
                            <input type="hidden" :name="'items[' + idx + '][locations][' + cIdx + ']'" :value="locVal">
                        </template>
                    </div>
                </template>
            </div>

            <!-- Top Control Bar: View Tabs & Preset Selector -->
            <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-200 pb-2">
                    <!-- View Mode Switcher -->
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <span class="font-bold text-slate-800 font-serif mr-1">View:</span>
                        <div class="inline-flex p-0.5 bg-slate-200/80 rounded-lg border border-slate-300">
                            <button type="button" 
                                    @click="equipmentViewMode = 'slots'"
                                    :class="equipmentViewMode === 'slots' ? 'bg-indigo-700 text-white font-bold shadow-sm' : 'text-slate-700 hover:text-slate-950 font-semibold'"
                                    class="px-3 py-1 rounded-md text-xs transition flex items-center gap-1.5 cursor-pointer">
                                <span>👤</span>
                                <span>Character Outline &amp; Slots</span>
                            </button>
                            <button type="button" 
                                    @click="equipmentViewMode = 'list'"
                                    :class="equipmentViewMode === 'list' ? 'bg-indigo-700 text-white font-bold shadow-sm' : 'text-slate-700 hover:text-slate-950 font-semibold'"
                                    class="px-3 py-1 rounded-md text-xs transition flex items-center gap-1.5 cursor-pointer">
                                <span>📋</span>
                                <span>All Items List (<span x-text="equipmentItems.length"></span>)</span>
                            </button>
                        </div>
                    </div>

                    <!-- Preset Selector Tabs -->
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <span class="font-bold text-slate-800 font-serif">Preset:</span>
                        <div class="flex items-center gap-1">
                            <template x-for="(pName, pIdx) in ['Combat', 'Travel', 'Rest', 'Sleep', 'Formal']" :key="pIdx">
                                <button type="button" 
                                        @click="modalActivePreset = pIdx"
                                        :class="modalActivePreset === pIdx ? 'modal-tab-active' : 'modal-tab-inactive'"
                                        class="modal-tab-btn"
                                        x-text="pName">
                                </button>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- Weight & Stats Row -->
                <div class="flex items-center justify-between flex-wrap gap-2 text-[11px] text-slate-600">
                    <div class="flex items-center gap-3 font-mono">
                        <span>Preset Weight: <strong class="text-indigo-900" x-text="calcPresetWeight(modalActivePreset).toFixed(1) + ' kg'"></strong></span>
                        <span>&bull;</span>
                        <span>Equipped: <strong class="text-emerald-700" x-text="equipmentItems.filter(it => (it.locations ? it.locations[modalActivePreset] : 1) == 2).length"></strong></span>
                        <span>&bull;</span>
                        <span>Carried: <strong class="text-slate-800" x-text="equipmentItems.filter(it => (it.locations ? it.locations[modalActivePreset] : 1) == 1).length"></strong></span>
                    </div>

                    <div class="flex items-center gap-3">
                        <span class="hidden sm:inline text-slate-500">
                            <strong>Equipped:</strong> 50% wt &bull; <strong>Carried:</strong> 100% wt &bull; <strong>Stowed:</strong> 0% wt
                        </span>
                        <button type="button" @click="showAddCustomItem = !showAddCustomItem" class="text-indigo-600 hover:text-indigo-800 font-bold flex items-center gap-1 cursor-pointer">
                            <span x-text="showAddCustomItem ? '▲ Hide Custom Form' : '+ Add Custom Gear'"></span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Optional Add Custom Gear Card -->
            <div x-show="showAddCustomItem" class="p-4 bg-amber-50/70 border border-amber-200 rounded-xl space-y-3" style="display: none;">
                <div class="font-bold text-amber-950 text-xs flex items-center gap-1.5">
                    <span>✨</span> Add Custom / Unlisted Item
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-5 gap-2.5">
                    <div class="sm:col-span-2">
                        <label class="block text-[10px] font-bold text-slate-700 uppercase mb-0.5">Item Name</label>
                        <input type="text" x-model="customItem.name" placeholder="e.g. Ancient Relic, Saddle, Lantern..." class="w-full px-2.5 py-1.5 border border-slate-300 rounded bg-white text-black text-xs">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-700 uppercase mb-0.5">Quantity</label>
                        <input type="number" x-model.number="customItem.qty" min="1" class="w-full px-2.5 py-1.5 border border-slate-300 rounded bg-white text-black text-xs font-mono">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-700 uppercase mb-0.5">Unit Value (sp)</label>
                        <input type="number" x-model.number="customItem.unit_price" min="0" step="0.1" class="w-full px-2.5 py-1.5 border border-slate-300 rounded bg-white text-black text-xs font-mono">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-700 uppercase mb-0.5">Unit Weight (kg)</label>
                        <input type="number" x-model.number="customItem.unit_weight" min="0" step="0.1" class="w-full px-2.5 py-1.5 border border-slate-300 rounded bg-white text-black text-xs font-mono">
                    </div>
                </div>
                <div class="flex items-center justify-between pt-1">
                    <label class="inline-flex items-center gap-1.5 text-xs text-slate-800 cursor-pointer">
                        <input type="checkbox" x-model="customItem.is_container" class="rounded text-indigo-600">
                        <span>This item is a container (can hold other items)</span>
                    </label>
                    <button type="button" @click="addCustomItemToInventory()" :disabled="!customItem.name.trim()" class="px-3 py-1.5 bg-amber-800 hover:bg-amber-900 disabled:opacity-50 text-white font-bold rounded text-xs cursor-pointer shadow-sm">
                        + Add to Inventory
                    </button>
                </div>
            </div>

            <!-- ========================================================= -->
            <!-- VIEW MODE 1: CHARACTER OUTLINE & EQUIPMENT SLOTS (PAPERDOLL) -->
            <!-- ========================================================= -->
            <div x-show="equipmentViewMode === 'slots'" class="space-y-4">
                <!-- Body Type & Race Header Banner -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-3 rounded-xl border shadow-sm" style="background-color: #1e293b; border-color: #334155; color: #ffffff;">
                    <div class="flex items-center gap-2.5">
                        <span class="text-xl">🧬</span>
                        <div>
                            <div class="font-bold text-xs sm:text-sm flex items-center gap-2" style="color: #ffffff;">
                                <span x-text="characterRaceName"></span>
                                <span class="text-[10px] px-2 py-0.5 rounded-full font-mono font-semibold" style="background-color: #334155; color: #f1f5f9; border: 1px solid #475569;" x-text="'Body Type: ' + getBodyTypeInfo().name"></span>
                            </div>
                            <div class="text-[10px] mt-0.5" style="color: #94a3b8;">
                                <span x-text="getAvailableSlotsForCharacter().length + ' dedicated item slot(s) available for this race and body anatomy.'"></span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 text-xs font-mono" style="color: #cbd5e1;">
                        <span>Active Preset: <strong class="text-amber-300" x-text="['Combat', 'Travel', 'Rest', 'Sleep', 'Formal'][modalActivePreset]"></strong></span>
                    </div>
                </div>

                <!-- Empty State (e.g. Blob or No Slots) -->
                <template x-if="getAvailableSlotsForCharacter().length === 0">
                    <div class="p-8 text-center bg-slate-50 border border-slate-200 rounded-xl space-y-2">
                        <div class="text-3xl">🫧</div>
                        <div class="font-bold text-slate-800 text-sm" x-text="getBodyTypeInfo().name + ' Anatomy'"></div>
                        <p class="text-slate-600 max-w-md mx-auto text-xs">
                            This body type has no dedicated equipment slots. All inventory items are carried or stowed in the inventory list.
                        </p>
                    </div>
                </template>

                <!-- Paperdoll 3-Column Flex Layout: Left Slots | Center Outline SVG | Right Slots -->
                <template x-if="getAvailableSlotsForCharacter().length > 0">
                    <div style="display: flex; flex-direction: row; align-items: flex-start; gap: 12px; width: 100%;">
                        <!-- Left Slots Column -->
                        <div style="flex: 1 1 0%; min-width: 0;" class="space-y-1.5">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-600 px-1 flex items-center justify-between">
                                <span>Upper Body &amp; Accessories</span>
                                <span class="font-mono text-slate-500" x-text="getAvailableSlotsLeft().length + ' slots'"></span>
                            </div>
                            <template x-for="slot in getAvailableSlotsLeft()" :key="slot.key">
                                <!-- Slot Card -->
                                <div class="bg-white rounded-lg border p-1.5 shadow-sm transition hover:border-indigo-400"
                                     :class="getEquippedItemForSlot(slot.key, modalActivePreset) ? 'border-amber-300 bg-amber-50/20' : 'border-dashed border-slate-300 bg-slate-50/50'">
                                    <div class="flex items-center justify-between gap-1 mb-1">
                                        <span class="font-bold text-[11px] text-slate-800 flex items-center gap-1.5">
                                            <span x-text="slot.icon"></span>
                                            <span x-text="slot.name"></span>
                                        </span>
                                        <template x-if="getEquippedItemForSlot(slot.key, modalActivePreset)">
                                            <button type="button" 
                                                    @click="assignItemToSlot(slot.key, '')" 
                                                    class="text-[9px] text-rose-600 hover:text-rose-800 font-bold px-1 py-0.5 rounded hover:bg-rose-50 cursor-pointer"
                                                    title="Unequip this slot">
                                                ✕ Unequip
                                            </button>
                                        </template>
                                    </div>

                                    <!-- Dropdown Selector -->
                                    <select :value="getEquippedItemForSlot(slot.key, modalActivePreset)?.uid || ''"
                                            @change="assignItemToSlot(slot.key, $event.target.value)"
                                            class="w-full px-2 py-1 border rounded text-[11px] font-semibold truncate text-slate-900"
                                            :style="getEquippedItemForSlot(slot.key, modalActivePreset) ? 'color: #451a03 !important; background-color: #fef3c7 !important; border-color: #fcd34d !important;' : 'color: #0f172a !important; background-color: #ffffff !important; border-color: #cbd5e1 !important;'">
                                        <option value="" class="text-slate-900 bg-white font-medium" style="color: #0f172a !important; background-color: #ffffff !important;">(Empty / None)</option>
                                        <template x-for="(optItem, optIdx) in getEligibleItemsForSlot(slot.key)" :key="(optItem.uid || optItem.id || 'opt') + '_' + slot.key + '_' + optIdx">
                                            <option :value="optItem.uid || optItem.id"
                                                    :selected="(optItem.uid || optItem.id) === (getEquippedItemForSlot(slot.key, modalActivePreset)?.uid || '')"
                                                    class="text-slate-900 bg-white font-medium"
                                                    style="color: #0f172a !important; background-color: #ffffff !important;"
                                                    x-text="(optItem.name || optItem.Name) + (optItem.qty > 1 ? ' (x' + optItem.qty + ')' : '') + (getEquippedItemForSlot(slot.key, modalActivePreset)?.uid === (optItem.uid || optItem.id) ? ' ✓' : '')">
                                            </option>
                                        </template>
                                    </select>
                                </div>
                            </template>
                        </div>

                        <!-- Center Outline SVG Panel (Doubled Size, Compact & Sticky) -->
                        <div style="width: 220px !important; min-width: 220px !important; max-width: 220px !important; flex-shrink: 0 !important; background: linear-gradient(to bottom, #0f172a, #1e293b, #1e1b4b); border: 1px solid #334155; border-radius: 12px; padding: 10px; display: flex; flex-direction: column; align-items: center; justify-content: center; position: sticky; top: 8px;">
                            <!-- Blueprint Grid Background -->
                            <div class="absolute inset-0 opacity-10 bg-[linear-gradient(to_right,#80808012_1px,transparent_1px),linear-gradient(to_bottom,#80808012_1px,transparent_1px)] bg-[size:16px_16px]"></div>

                            <div style="width: 100%; display: flex; flex-direction: column; align-items: center; position: relative; z-index: 10;">
                                <!-- SVG Container -->
                                <div style="width: 190px !important; height: 270px !important; max-width: 190px !important; max-height: 270px !important; display: flex; align-items: center; justify-content: center; position: relative; overflow: hidden;">
                                    @include('utilities.partials.charview.body_outlines_svg')
                                </div>

                                <!-- Center Badge -->
                                <div style="margin-top: 6px; text-align: center;">
                                    <span style="display: inline-block; font-size: 10px; font-weight: bold; color: #cbd5e1; background-color: rgba(15, 23, 42, 0.9); padding: 2px 8px; border-radius: 9999px; border: 1px solid #475569;" x-text="getBodyTypeInfo().name + ' Silhouette'"></span>
                                </div>
                            </div>
                        </div>

                        <!-- Right Slots Column -->
                        <div style="flex: 1 1 0%; min-width: 0;" class="space-y-1.5">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-600 px-1 flex items-center justify-between">
                                <span>Torso, Weapons &amp; Lower Body</span>
                                <span class="font-mono text-slate-500" x-text="getAvailableSlotsRight().length + ' slots'"></span>
                            </div>
                            <template x-for="slot in getAvailableSlotsRight()" :key="slot.key">
                                <!-- Slot Card -->
                                <div class="bg-white rounded-lg border p-1.5 shadow-sm transition hover:border-indigo-400"
                                     :class="getEquippedItemForSlot(slot.key, modalActivePreset) ? 'border-amber-300 bg-amber-50/20' : 'border-dashed border-slate-300 bg-slate-50/50'">
                                    <div class="flex items-center justify-between gap-1 mb-1">
                                        <span class="font-bold text-[11px] text-slate-800 flex items-center gap-1.5">
                                            <span x-text="slot.icon"></span>
                                            <span x-text="slot.name"></span>
                                        </span>
                                        <template x-if="getEquippedItemForSlot(slot.key, modalActivePreset)">
                                            <button type="button" 
                                                    @click="assignItemToSlot(slot.key, '')" 
                                                    class="text-[9px] text-rose-600 hover:text-rose-800 font-bold px-1 py-0.5 rounded hover:bg-rose-50 cursor-pointer"
                                                    title="Unequip this slot">
                                                ✕ Unequip
                                            </button>
                                        </template>
                                    </div>

                                    <!-- Dropdown Selector -->
                                    <select :value="getEquippedItemForSlot(slot.key, modalActivePreset)?.uid || ''"
                                            @change="assignItemToSlot(slot.key, $event.target.value)"
                                            class="w-full px-2 py-1 border rounded text-[11px] font-semibold truncate text-slate-900"
                                            :style="getEquippedItemForSlot(slot.key, modalActivePreset) ? 'color: #451a03 !important; background-color: #fef3c7 !important; border-color: #fcd34d !important;' : 'color: #0f172a !important; background-color: #ffffff !important; border-color: #cbd5e1 !important;'">
                                        <option value="" class="text-slate-900 bg-white font-medium" style="color: #0f172a !important; background-color: #ffffff !important;">(Empty / None)</option>
                                        <template x-for="(optItem, optIdx) in getEligibleItemsForSlot(slot.key)" :key="(optItem.uid || optItem.id || 'opt') + '_' + slot.key + '_' + optIdx">
                                            <option :value="optItem.uid || optItem.id"
                                                    :selected="(optItem.uid || optItem.id) === (getEquippedItemForSlot(slot.key, modalActivePreset)?.uid || '')"
                                                    class="text-slate-900 bg-white font-medium"
                                                    style="color: #0f172a !important; background-color: #ffffff !important;"
                                                    x-text="(optItem.name || optItem.Name) + (optItem.qty > 1 ? ' (x' + optItem.qty + ')' : '') + (getEquippedItemForSlot(slot.key, modalActivePreset)?.uid === (optItem.uid || optItem.id) ? ' ✓' : '')">
                                            </option>
                                        </template>
                                    </select>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>

            <!-- ========================================================= -->
            <!-- VIEW MODE 2: INVENTORY ITEMS TABLE (ALL ITEMS LIST) -->
            <!-- ========================================================= -->
            <div x-show="equipmentViewMode === 'list'" class="border border-slate-200 rounded-xl overflow-hidden shadow-sm bg-white">
                <div class="max-h-[50vh] overflow-y-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-slate-100 text-slate-700 text-[11px] uppercase tracking-wider font-bold border-b border-slate-200 sticky top-0 z-10 select-none">
                            <tr>
                                <th class="p-3 cursor-pointer hover:bg-slate-200 transition" @click="sortModalEquipment('name')">
                                    <div class="flex items-center gap-1">
                                        <span>Item Name &amp; Properties</span>
                                        <span class="text-indigo-600" x-show="modalEquipmentSortCol === 'name'" x-text="modalEquipmentSortAsc ? '▲' : '▼'"></span>
                                    </div>
                                </th>
                                <th class="p-3 text-center cursor-pointer hover:bg-slate-200 transition" style="width: 130px;" @click="sortModalEquipment('category')">
                                    <div class="flex items-center justify-center gap-1">
                                        <span>Category</span>
                                        <span class="text-indigo-600" x-show="modalEquipmentSortCol === 'category'" x-text="modalEquipmentSortAsc ? '▲' : '▼'"></span>
                                    </div>
                                </th>
                                <th class="p-3 text-center" style="width: 80px;">Qty</th>
                                <th class="p-3 text-center cursor-pointer hover:bg-slate-200 transition" style="width: 90px;" @click="sortModalEquipment('value')">
                                    <div class="flex items-center justify-center gap-1">
                                        <span>Value</span>
                                        <span class="text-indigo-600" x-show="modalEquipmentSortCol === 'value'" x-text="modalEquipmentSortAsc ? '▲' : '▼'"></span>
                                    </div>
                                </th>
                                <th class="p-3 text-center cursor-pointer hover:bg-slate-200 transition" style="width: 90px;" @click="sortModalEquipment('weight')">
                                    <div class="flex items-center justify-center gap-1">
                                        <span>Weight</span>
                                        <span class="text-indigo-600" x-show="modalEquipmentSortCol === 'weight'" x-text="modalEquipmentSortAsc ? '▲' : '▼'"></span>
                                    </div>
                                </th>
                                <th class="p-3 text-center" style="width: 160px;">Container</th>
                                <th class="p-3 text-center cursor-pointer hover:bg-slate-200 transition" style="width: 170px;" @click="sortModalEquipment('placement')">
                                    <div class="flex items-center justify-center gap-1">
                                        <span>Placement (<span x-text="['Combat', 'Travel', 'Rest', 'Sleep', 'Formal'][modalActivePreset]"></span>)</span>
                                        <span class="text-indigo-600" x-show="modalEquipmentSortCol === 'placement'" x-text="modalEquipmentSortAsc ? '▲' : '▼'"></span>
                                    </div>
                                </th>
                                <th class="p-3 text-center" style="width: 40px;"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 text-xs">
                            <template x-if="equipmentItems.length === 0">
                                <tr>
                                    <td colspan="8" class="p-8 text-center text-slate-400 italic">
                                        No items in inventory. Use "Buy Items" or "+ Add Custom Gear" above to equip your character.
                                    </td>
                                </tr>
                            </template>

                            <template x-for="(item, idx) in equipmentItems" :key="(item.uid || 'item') + '_' + idx">
                                <tr class="hover:bg-slate-50/80 transition">
                                    <td class="p-3">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="font-bold text-slate-900 hover:text-indigo-700 cursor-pointer"
                                                  @click="selectedEquipmentPreviewItem = (selectedEquipmentPreviewItem?.uid === item.uid ? null : item)"
                                                  x-text="item.name"></span>
                                            <template x-if="item.SubtypeName || item.subtype_name">
                                                <span class="text-[10px] text-slate-400 font-medium" x-text="'(' + (item.SubtypeName || item.subtype_name) + ')'"></span>
                                            </template>
                                            <template x-if="item.is_container">
                                                <span class="px-1.5 py-0.5 bg-amber-100 text-amber-900 border border-amber-300 rounded text-[10px] font-bold">🎒 Container</span>
                                            </template>
                                            <template x-if="item.container_id && getContainerName(item.container_id)">
                                                <span class="px-1.5 py-0.5 bg-indigo-50 text-indigo-800 border border-indigo-200 rounded text-[10px] font-mono" x-text="'(In ' + getContainerName(item.container_id) + ')'"></span>
                                            </template>
                                            <button type="button" @click="selectedEquipmentPreviewItem = (selectedEquipmentPreviewItem?.uid === item.uid ? null : item)" class="text-[10px] text-indigo-600 hover:text-indigo-800 font-bold ml-1 cursor-pointer">ℹ️ Details</button>
                                        </div>

                                        <!-- Parsed Traits Badges Inline -->
                                        <template x-if="getItemTraitsBadges(item).length > 0">
                                            <div class="flex flex-wrap gap-1 mt-1">
                                                <template x-for="(tr, trIdx) in getItemTraitsBadges(item)" :key="trIdx">
                                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9px] font-bold border"
                                                          :class="{
                                                              'bg-emerald-100 text-emerald-900 border-emerald-300': tr.color === 'emerald',
                                                              'bg-amber-100 text-amber-900 border-amber-300': tr.color === 'amber',
                                                              'bg-indigo-100 text-indigo-900 border-indigo-300': tr.color === 'indigo',
                                                              'bg-rose-100 text-rose-900 border-rose-300': tr.color === 'rose',
                                                              'bg-blue-100 text-blue-900 border-blue-300': tr.color === 'blue',
                                                              'bg-teal-100 text-teal-900 border-teal-300': tr.color === 'teal',
                                                              'bg-purple-100 text-purple-900 border-purple-300': tr.color === 'purple',
                                                              'bg-slate-100 text-slate-800 border-slate-300': tr.color === 'slate'
                                                          }"
                                                          :title="tr.label + ': ' + tr.value"
                                                          x-text="tr.badge">
                                                    </span>
                                                </template>
                                            </div>
                                        </template>
                                    </td>

                                    <!-- Item Category Column -->
                                    <td class="p-3 text-center">
                                        <span class="text-[11px] font-medium text-slate-700 bg-slate-100 px-2 py-0.5 rounded border border-slate-200" x-text="getItemCategoryName(item)"></span>
                                    </td>

                                    <!-- Quantity Adjustment -->
                                    <td class="p-3 text-center">
                                        <template x-if="isItemStackable(item)">
                                            <div class="flex flex-col items-center gap-1">
                                                <div class="flex items-center justify-center gap-1">
                                                    <button type="button" @click="decrementItemQty(idx)" class="w-5 h-5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded flex items-center justify-center cursor-pointer text-xs" title="Decrease quantity">-</button>
                                                    <span class="w-7 text-center font-mono font-bold text-xs" x-text="item.qty"></span>
                                                    <button type="button" @click="item.qty++" class="w-5 h-5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded flex items-center justify-center cursor-pointer text-xs" title="Increase quantity">+</button>
                                                </div>
                                                <template x-if="item.qty > 1">
                                                    <button type="button" @click="splitStackableItem(idx)" class="text-[10px] text-indigo-600 hover:text-indigo-800 underline font-medium cursor-pointer" title="Divide stack into separate container/pouch">Split stack</button>
                                                </template>
                                            </div>
                                        </template>
                                        <template x-if="!isItemStackable(item)">
                                            <div>
                                                <template x-if="item.qty > 1">
                                                    <div class="flex flex-col items-center gap-1">
                                                        <span class="text-xs font-bold text-amber-800 bg-amber-50 px-1.5 py-0.5 rounded border border-amber-200" x-text="item.qty + 'x'"></span>
                                                        <button type="button" @click="splitNonStackableItem(idx)" class="px-1.5 py-0.5 text-[10px] font-semibold bg-amber-100 hover:bg-amber-200 text-amber-900 border border-amber-300 rounded shadow-sm cursor-pointer" title="Separate into individual tracked items">Split</button>
                                                    </div>
                                                </template>
                                                <template x-if="item.qty <= 1">
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-slate-100 text-slate-600 border border-slate-200">1</span>
                                                </template>
                                            </div>
                                        </template>
                                    </td>

                                    <!-- Value -->
                                    <td class="p-3 text-center font-mono text-xs font-bold text-slate-800">
                                        <span x-text="((item.unit_price || item.BaseValue || 0) * (item.qty || 1)) + ' sp'"></span>
                                    </td>

                                    <!-- Weight -->
                                    <td class="p-3 text-center font-mono text-[11px] text-slate-600">
                                        <span x-text="((item.unit_weight || item.BaseWeight || 0) * (item.qty || 1)).toFixed(1) + ' kg'"></span>
                                        <template x-if="getItemECMod(item) !== null && getItemECMod(item) !== undefined && getItemECMod(item) !== 0">
                                            <span class="font-semibold text-indigo-700 block text-[10px]" x-text="' (' + (getItemECMod(item) > 0 ? '+' : '') + getItemECMod(item) + ' EC)'"></span>
                                        </template>
                                    </td>

                                    <!-- Container Assignment Dropdown -->
                                    <td class="p-3 text-center">
                                        <template x-if="!item.is_container && getAvailableContainers(item).length > 0">
                                            <select x-model="item.container_id" class="px-2 py-1 border border-slate-300 rounded text-[11px] bg-slate-50 font-medium text-slate-800 w-full">
                                                <option value="">None (On Person)</option>
                                                <template x-for="(c, cIdx) in getAvailableContainers(item)" :key="(c.uid || 'cnt') + '_' + cIdx">
                                                    <option :value="c.uid" x-text="'In ' + c.name"></option>
                                                </template>
                                            </select>
                                        </template>
                                        <template x-if="item.is_container || getAvailableContainers(item).length === 0">
                                            <span class="text-[11px] text-slate-400 italic">
                                                <span x-text="item.is_container ? 'Primary Container' : 'On Person'"></span>
                                            </span>
                                        </template>
                                    </td>

                                    <!-- Preset Placement Dropdown -->
                                    <td class="p-3 text-center">
                                        <select :value="item.locations ? item.locations[modalActivePreset] : 1"
                                                @change="setItemLocation(item, modalActivePreset, $event.target.value)"
                                                class="px-2 py-1 border border-slate-300 rounded text-[11px] font-semibold text-slate-900 w-full"
                                                :class="{
                                                    'bg-amber-50 text-amber-950 border-amber-300 font-bold': (item.locations ? item.locations[modalActivePreset] : 1) == 2,
                                                    'bg-slate-50 text-slate-800': (item.locations ? item.locations[modalActivePreset] : 1) == 1,
                                                    'bg-slate-100 text-stone-500': (item.locations ? item.locations[modalActivePreset] : 1) == 0
                                                }">
                                            <template x-for="loc in getAllowedLocations(item)" :key="loc.value">
                                                <option :value="loc.value" :selected="(item.locations ? item.locations[modalActivePreset] : 1) == loc.value" x-text="loc.label"></option>
                                            </template>
                                        </select>
                                    </td>

                                    <!-- Delete Item Button -->
                                    <td class="p-3 text-center">
                                        <button type="button" @click="removeItem(idx)" class="text-rose-500 hover:text-rose-700 font-bold text-sm cursor-pointer" title="Remove Item">&times;</button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Selected Inventory Item Details Card -->
            <template x-if="selectedEquipmentPreviewItem">
                <div class="p-3.5 bg-gradient-to-br from-amber-50/90 to-indigo-50/80 border border-indigo-200 rounded-xl space-y-2 shadow-sm">
                    <div class="flex items-start justify-between gap-2 border-b border-indigo-200/60 pb-1.5">
                        <div>
                            <div class="font-bold text-xs sm:text-sm text-slate-900 flex items-center gap-1.5 flex-wrap">
                                <span x-text="selectedEquipmentPreviewItem.name || selectedEquipmentPreviewItem.Name"></span>
                                <template x-if="selectedEquipmentPreviewItem.SubtypeName || selectedEquipmentPreviewItem.subtype_name">
                                    <span class="text-[10px] px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-800 font-semibold" x-text="selectedEquipmentPreviewItem.SubtypeName || selectedEquipmentPreviewItem.subtype_name"></span>
                                </template>
                                <template x-if="selectedEquipmentPreviewItem.is_container">
                                    <span class="text-[10px] px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 font-bold border border-amber-300">🎒 Container</span>
                                </template>
                            </div>
                            <div class="text-[11px] text-slate-600 font-mono mt-0.5 flex items-center gap-2 flex-wrap">
                                <span>Value: <strong class="text-indigo-900" x-text="((selectedEquipmentPreviewItem.unit_price || selectedEquipmentPreviewItem.BaseValue || 0) * (selectedEquipmentPreviewItem.qty || 1)) + ' sp (' + (selectedEquipmentPreviewItem.unit_price || selectedEquipmentPreviewItem.BaseValue || 0) + ' sp each)'"></strong></span>
                                <span>&bull;</span>
                                <span>Weight: <strong class="text-slate-800" x-text="((selectedEquipmentPreviewItem.unit_weight || selectedEquipmentPreviewItem.BaseWeight || 0) * (selectedEquipmentPreviewItem.qty || 1)).toFixed(1) + ' kg (' + (selectedEquipmentPreviewItem.unit_weight || selectedEquipmentPreviewItem.BaseWeight || 0) + ' kg each)'"></strong></span>
                                <template x-if="selectedEquipmentPreviewItem.BaseMaterial || selectedEquipmentPreviewItem.material">
                                    <span>&bull; Mat: <span x-text="selectedEquipmentPreviewItem.BaseMaterial || selectedEquipmentPreviewItem.material"></span></span>
                                </template>
                            </div>
                        </div>
                        <button type="button" @click="selectedEquipmentPreviewItem = null" class="w-5 h-5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold flex items-center justify-center cursor-pointer text-xs">&times;</button>
                    </div>

                    <!-- Parsed Traits Badges -->
                    <template x-if="getItemTraitsBadges(selectedEquipmentPreviewItem).length > 0">
                        <div class="flex flex-wrap gap-1 pt-0.5">
                            <template x-for="(tr, trIdx) in getItemTraitsBadges(selectedEquipmentPreviewItem)" :key="trIdx">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold border"
                                      :class="{
                                          'bg-emerald-100 text-emerald-900 border-emerald-300': tr.color === 'emerald',
                                          'bg-amber-100 text-amber-900 border-amber-300': tr.color === 'amber',
                                          'bg-indigo-100 text-indigo-900 border-indigo-300': tr.color === 'indigo',
                                          'bg-rose-100 text-rose-900 border-rose-300': tr.color === 'rose',
                                          'bg-blue-100 text-blue-900 border-blue-300': tr.color === 'blue',
                                          'bg-teal-100 text-teal-900 border-teal-300': tr.color === 'teal',
                                          'bg-purple-100 text-purple-900 border-purple-300': tr.color === 'purple',
                                          'bg-slate-100 text-slate-800 border-slate-300': tr.color === 'slate'
                                      }"
                                      :title="tr.label + ': ' + tr.value"
                                      x-text="tr.badge">
                                </span>
                            </template>
                        </div>
                    </template>

                    <!-- Custom Mods / Enhancements (if any) -->
                    <template x-if="selectedEquipmentPreviewItem.mods">
                        <div class="text-[11px] text-indigo-900 bg-indigo-50/60 p-1.5 rounded border border-indigo-100 font-mono">
                            <strong>Mods:</strong> <span x-text="selectedEquipmentPreviewItem.mods"></span>
                        </div>
                    </template>

                    <!-- Config String (if any) -->
                    <template x-if="selectedEquipmentPreviewItem.config && selectedEquipmentPreviewItem.config !== selectedEquipmentPreviewItem.name">
                        <div class="text-[11px] text-amber-900 bg-amber-50/60 p-1.5 rounded border border-amber-200 font-mono">
                            <strong>Config:</strong> <span x-text="selectedEquipmentPreviewItem.config"></span>
                        </div>
                    </template>

                    <!-- Item Lore: Appearance & Background History -->
                    <div class="bg-amber-50/60 p-2.5 rounded-lg border border-amber-200 space-y-2" x-data="{ editingModalItemLore: false }">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-amber-950 flex items-center gap-1">
                                <span>🏺</span> Item Lore (Appearance &amp; History)
                            </span>
                            <button type="button" @click="editingModalItemLore = !editingModalItemLore"
                                    class="text-[10px] font-bold px-2 py-0.5 rounded bg-white border border-amber-300 text-amber-900 hover:bg-amber-100 cursor-pointer"
                                    x-text="editingModalItemLore ? 'Done' : ((selectedEquipmentPreviewItem.appearance || selectedEquipmentPreviewItem.history) ? '✏️ Edit Lore' : '➕ Add Lore')">
                            </button>
                        </div>
                        <div x-show="!editingModalItemLore && (selectedEquipmentPreviewItem.appearance || selectedEquipmentPreviewItem.history)" class="space-y-1 text-xs text-slate-800">
                            <template x-if="selectedEquipmentPreviewItem.appearance">
                                <div><strong class="text-amber-950">👁️ Appearance:</strong> <span x-text="selectedEquipmentPreviewItem.appearance"></span></div>
                            </template>
                            <template x-if="selectedEquipmentPreviewItem.history">
                                <div><strong class="text-amber-950">📜 History:</strong> <span x-text="selectedEquipmentPreviewItem.history"></span></div>
                            </template>
                        </div>
                        <div x-show="!editingModalItemLore && !selectedEquipmentPreviewItem.appearance && !selectedEquipmentPreviewItem.history" class="text-[11px] text-slate-500 italic">
                            No custom appearance or background history recorded for this item.
                        </div>
                        <div x-show="editingModalItemLore" class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-amber-950 mb-0.5">👁️ Appearance &amp; Craftsmanship</label>
                                <textarea x-model="selectedEquipmentPreviewItem.appearance" rows="3"
                                          placeholder="Physical craftsmanship, material details, and visual or magical traits..."
                                          class="w-full px-2 py-1 bg-white border border-amber-300 rounded text-xs text-slate-800 focus:outline-none focus:ring-1 focus:ring-amber-500"></textarea>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-amber-950 mb-0.5">📜 Background History &amp; Provenance</label>
                                <textarea x-model="selectedEquipmentPreviewItem.history" rows="3"
                                          placeholder="Who forged or commissioned the item, past wielders, and provenance..."
                                          class="w-full px-2 py-1 bg-white border border-amber-300 rounded text-xs text-slate-800 focus:outline-none focus:ring-1 focus:ring-amber-500"></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Full Description -->
                    <div class="text-xs text-slate-700 bg-white/80 p-2 rounded-lg border border-slate-200 whitespace-pre-line leading-relaxed"
                         x-text="selectedEquipmentPreviewItem.description || selectedEquipmentPreviewItem.Description || (selectedEquipmentPreviewItem.mods ? 'Custom crafted and enchanted item in inventory.' : 'Standard adventuring equipment item.')">
                    </div>
                </div>
            </template>

            <!-- Footer & Coin Purse / Wealth Adjustment -->
            <div class="space-y-3 pt-3 border-t border-slate-200">
                <div class="bg-amber-50/70 border border-amber-200 rounded-xl p-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-amber-200 pb-2 mb-2.5">
                        <div class="flex items-center gap-1.5 font-bold text-amber-950 text-xs font-serif">
                            <span>💰</span> Coin Purse &amp; Monetary Wealth
                        </div>
                        <div class="flex items-center gap-2 text-[11px] text-slate-600">
                            <span>Total Wealth: <strong class="text-amber-900 font-mono text-xs" x-text="calcPurseSp().toLocaleString() + ' sp'"></strong></span>
                            <span>&bull;</span>
                            <span>Coins Weight: <strong class="text-indigo-900 font-mono text-xs" x-text="calcPurseWeight(modalActivePreset).toFixed(2) + ' kg'"></strong></span>
                            <button type="button" @click="optimizePurseCoins()" class="text-indigo-600 hover:text-indigo-800 font-bold ml-1 flex items-center gap-0.5" title="Convert smaller coins to platinum/gold to reduce carried weight">
                                <span>⚡</span> Condense Coins
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs mb-3">
                        <div>
                            <label class="block text-[10px] font-bold text-slate-700 uppercase mb-0.5">Platinum (pp = 100 sp)</label>
                            <input type="number" name="coins[pp]" x-model.number="wallet.pp" min="0" class="w-full px-2.5 py-1.5 border border-slate-300 rounded bg-white text-black font-mono font-bold">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-amber-800 uppercase mb-0.5">Gold (gp = 10 sp)</label>
                            <input type="number" name="coins[gp]" x-model.number="wallet.gp" min="0" class="w-full px-2.5 py-1.5 border border-slate-300 rounded bg-white text-black font-mono font-bold">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-800 uppercase mb-0.5">Silver (sp = 1 sp)</label>
                            <input type="number" name="coins[sp]" x-model.number="wallet.sp" min="0" class="w-full px-2.5 py-1.5 border border-slate-300 rounded bg-white text-black font-mono font-bold">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-orange-800 uppercase mb-0.5">Copper (cp = 0.1 sp)</label>
                            <input type="number" name="coins[cp]" x-model.number="wallet.cp" min="0" class="w-full px-2.5 py-1.5 border border-slate-300 rounded bg-white text-black font-mono font-bold">
                        </div>
                    </div>

                    <!-- Coin Purse Placement & Container Row -->
                    <div class="pt-2.5 border-t border-amber-200/80 grid grid-cols-1 sm:grid-cols-2 gap-3 items-center">
                        <div>
                            <label class="block text-[10px] font-bold text-slate-700 uppercase mb-0.5">Coin Purse Container</label>
                            <select x-model="wallet.container_id" class="px-2.5 py-1.5 border border-slate-300 rounded text-xs bg-white font-medium text-slate-800 w-full">
                                <option value="">None (On Person / Belt)</option>
                                <template x-for="(c, cIdx) in getAvailableContainers({uid: 'wallet'})" :key="(c.uid || 'wcnt') + '_' + cIdx">
                                    <option :value="c.uid" x-text="'In ' + (c.name || c.Name)"></option>
                                </template>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-700 uppercase mb-0.5">
                                Coin Purse Placement (<span x-text="['Combat', 'Travel', 'Rest', 'Sleep', 'Formal'][modalActivePreset]"></span>)
                            </label>
                            <select :value="wallet.locations ? wallet.locations[modalActivePreset] : 1"
                                    @change="setPurseLocation(modalActivePreset, $event.target.value)"
                                    class="px-2.5 py-1.5 border border-slate-300 rounded text-xs font-semibold text-slate-900 w-full"
                                    :class="{
                                        'bg-amber-50 text-amber-950 border-amber-300 font-bold': (wallet.locations ? wallet.locations[modalActivePreset] : 1) == 2,
                                        'bg-slate-50 text-slate-800': (wallet.locations ? wallet.locations[modalActivePreset] : 1) == 1,
                                        'bg-slate-100 text-stone-500': (wallet.locations ? wallet.locations[modalActivePreset] : 1) == 0
                                    }">
                                <option value="2">🛡️ Equipped (Belt Pouch — 50% Weight)</option>
                                <option value="1">🎒 Carried (In Pocket / Hand — 100% Weight)</option>
                                <option value="0">📦 Stowed (At Camp / Bank / Vault — 0% Weight)</option>
                            </select>
                        </div>
                    </div>

                    <input type="hidden" name="coins[container_id]" :value="wallet.container_id || ''">
                    <template x-for="(locVal, cIdx) in (wallet.locations || [1,1,1,1,1])" :key="cIdx">
                        <input type="hidden" :name="'coins[locations][' + cIdx + ']'" :value="locVal">
                    </template>
                    <input type="hidden" name="wealth" :value="calcPurseSp()">
                </div>

                <div class="flex items-center justify-end gap-2">
                    <button type="button" @click="showEquipmentModal = false" class="px-4 py-2 text-xs font-bold text-slate-600 hover:text-slate-800 cursor-pointer">Cancel</button>
                    <button type="submit"
                            style="background-color: #059669; color: #ffffff;"
                            class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs sm:text-sm rounded-lg shadow-md border border-emerald-800 transition flex items-center gap-1.5 cursor-pointer">
                        <span>💾</span> Save Equipment &amp; Coin Purse
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
