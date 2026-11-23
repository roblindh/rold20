<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RulesController;
use App\Http\Controllers\ReferenceController;
use App\Http\Controllers\UtilityController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\AnalysisController;
use App\Http\Controllers\CombatSimulatorController;
use App\Http\Controllers\AuthController;

// Authentication Routes
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:15,1');
Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Home redirect / intro
Route::get('/', [RulesController::class, 'intro'])->name('home');

// Rules chapters
Route::prefix('rules')->name('rules.')->group(function () {
    Route::get('/intro', [RulesController::class, 'intro'])->name('intro');
    Route::get('/core', [RulesController::class, 'core'])->name('core');
    Route::get('/chargen', [RulesController::class, 'chargen'])->name('chargen');
    Route::get('/engagement', [RulesController::class, 'encounters'])->name('engagement');
    Route::get('/encounters', [RulesController::class, 'encounters'])->name('encounters');
    Route::get('/combat', [RulesController::class, 'combat'])->name('combat');
    Route::get('/magic', [RulesController::class, 'magic'])->name('magic');
    Route::get('/environment', [RulesController::class, 'environment'])->name('environment');
    Route::get('/culture', [RulesController::class, 'culture'])->name('culture');
    Route::get('/index', [RulesController::class, 'indexList'])->name('index');
    Route::get('/legal', [RulesController::class, 'legal'])->name('legal');
    Route::get('/printable', [RulesController::class, 'printable'])->name('printable');
    Route::get('/all', [RulesController::class, 'printable']);
    Route::get('/complete', [RulesController::class, 'printable']);
});

Route::get('/legal', [RulesController::class, 'legal']);

// Reference tables (interactive search, sort, filter, pagination, and complete list views)
Route::prefix('reference')->name('reference.')->group(function () {
    Route::get('/skills', [ReferenceController::class, 'skills'])->name('skills');
    Route::get('/skills/list', [ReferenceController::class, 'skillsList'])->name('skills.list');
    Route::get('/skills/{name}', [ReferenceController::class, 'showSkill'])->where('name', '.*')->name('skills.show');

    Route::get('/spells', [ReferenceController::class, 'spells'])->name('spells');
    Route::get('/spells/list', [ReferenceController::class, 'spellsList'])->name('spells.list');
    Route::get('/spells/by-skill', [ReferenceController::class, 'spellsBySkill'])->name('spells.by-skill');
    Route::get('/spells/{name}', [ReferenceController::class, 'showSpell'])->where('name', '.*')->name('spells.show');

    Route::get('/creatures', [ReferenceController::class, 'creatures'])->name('creatures');
    Route::get('/creatures/list', [ReferenceController::class, 'creaturesList'])->name('creatures.list');
    Route::get('/creatures/{id}/statblock', [ReferenceController::class, 'creatureStatBlock'])->whereNumber('id')->name('creatures.statblock');
    Route::get('/creatures/scripts/getstatblock.php', [ReferenceController::class, 'creatureStatBlockLegacy']);
    Route::get('/creatures/{name}', [ReferenceController::class, 'showCreature'])->where('name', '.*')->name('creatures.show');

    Route::get('/equipment', [ReferenceController::class, 'equipment'])->name('equipment');
    Route::get('/equipment/list', [ReferenceController::class, 'equipmentList'])->name('equipment.list');
    Route::get('/equipment/{name}', [ReferenceController::class, 'showEquipment'])->where('name', '.*')->name('equipment.show');

    Route::get('/actions', [ReferenceController::class, 'actions'])->name('actions');
    Route::get('/actions/list', [ReferenceController::class, 'actionsList'])->name('actions.list');
    Route::get('/actions/{name}', [ReferenceController::class, 'showAction'])->where('name', '.*')->name('actions.show');

    Route::get('/cultures', [ReferenceController::class, 'cultures'])->name('cultures');
    Route::get('/cultures/list', [ReferenceController::class, 'culturesList'])->name('cultures.list');
    Route::get('/cultures/{name}', [ReferenceController::class, 'showCulture'])->where('name', '.*')->name('cultures.show');

    Route::get('/other', [ReferenceController::class, 'other'])->name('other');
    Route::get('/other/list', [ReferenceController::class, 'otherList'])->name('other.list');
    Route::get('/other/{name}', [ReferenceController::class, 'showOther'])->where('name', '.*')->name('other.show');
    Route::get('/conditions', [ReferenceController::class, 'other']);
    Route::get('/conditions/list', [ReferenceController::class, 'otherList']);
    Route::get('/conditions/{name}', [ReferenceController::class, 'showOther'])->where('name', '.*');
    Route::get('/poisons', fn() => redirect('/reference/other?type=3'));
    Route::get('/diseases', fn() => redirect('/reference/other?type=4'));
    Route::get('/drugs', fn() => redirect('/reference/other?type=6'));
    Route::get('/organizations', fn() => redirect('/reference/other?type=org'));
});

// Generator & Management Utilities
Route::prefix('utilities')->name('utilities.')->group(function () {
    Route::get('/character-generator', [UtilityController::class, 'characterGenerator'])->name('chargen');
    Route::get('/chargen', [UtilityController::class, 'characterGenerator']);
    Route::get('/character-generator/check-name', [UtilityController::class, 'checkCharacterName'])->name('chargen.check-name');
    Route::get('/chargen/check-name', [UtilityController::class, 'checkCharacterName']);
    Route::post('/character-generator/save', [UtilityController::class, 'saveCharacter'])->name('chargen.save');
    Route::post('/chargen/save', [UtilityController::class, 'saveCharacter']);
    Route::post('/character-generator/calculate-preview', [UtilityController::class, 'calculatePreview'])->name('chargen.preview');
    Route::post('/chargen/preview', [UtilityController::class, 'calculatePreview']);

    Route::get('/character-viewer/{id?}', [UtilityController::class, 'characterViewer'])->whereNumber('id')->name('charview');
    Route::get('/charview/{id?}', [UtilityController::class, 'characterViewer'])->whereNumber('id');
    Route::post('/character-viewer/{id}/level-up', [UtilityController::class, 'levelUpCharacter'])->whereNumber('id')->name('charview.levelup');
    Route::post('/charview/{id}/level-up', [UtilityController::class, 'levelUpCharacter'])->whereNumber('id');
    Route::post('/character-viewer/{id}/modify-profile', [UtilityController::class, 'modifyCharacterProfile'])->whereNumber('id')->name('charview.modify');
    Route::post('/charview/{id}/modify-profile', [UtilityController::class, 'modifyCharacterProfile'])->whereNumber('id');
    Route::post('/character-viewer/{id}/trade', [UtilityController::class, 'tradePartyAssets'])->whereNumber('id')->name('charview.trade');
    Route::post('/charview/{id}/trade', [UtilityController::class, 'tradePartyAssets'])->whereNumber('id');
    Route::post('/character-viewer/{id}/buy-items', [UtilityController::class, 'buyCharacterItems'])->whereNumber('id')->name('charview.buy-items');
    Route::post('/charview/{id}/buy-items', [UtilityController::class, 'buyCharacterItems'])->whereNumber('id');
    Route::post('/character-viewer/{id}/sell-items', [UtilityController::class, 'sellCharacterItems'])->whereNumber('id')->name('charview.sell-items');
    Route::post('/charview/{id}/sell-items', [UtilityController::class, 'sellCharacterItems'])->whereNumber('id');
    Route::post('/character-viewer/preview-commission-item', [UtilityController::class, 'previewCommissionItem'])->name('charview.preview-commission-item');
    Route::post('/charview/preview-commission-item', [UtilityController::class, 'previewCommissionItem']);
    Route::post('/character-viewer/{id}/equipment/placement', [UtilityController::class, 'updateEquipmentPlacement'])->whereNumber('id')->name('charview.equipment.placement');
    Route::post('/charview/{id}/equipment/placement', [UtilityController::class, 'updateEquipmentPlacement'])->whereNumber('id');
    Route::post('/character-viewer/{id}/manage-equipment', [UtilityController::class, 'manageCharacterEquipment'])->whereNumber('id')->name('charview.manage-equipment');
    Route::post('/charview/{id}/manage-equipment', [UtilityController::class, 'manageCharacterEquipment'])->whereNumber('id');
    Route::post('/character-viewer/{id}/learn-spells', [UtilityController::class, 'learnCharacterSpells'])->whereNumber('id')->name('charview.learn-spells');
    Route::post('/charview/{id}/learn-spells', [UtilityController::class, 'learnCharacterSpells'])->whereNumber('id');
    Route::post('/character-viewer/{id}/generate-portraits', [UtilityController::class, 'generateCharacterPortraits'])->whereNumber('id')->middleware('throttle:10,1')->name('charview.generate-portraits');
    Route::post('/charview/{id}/generate-portraits', [UtilityController::class, 'generateCharacterPortraits'])->whereNumber('id')->middleware('throttle:10,1');
    Route::post('/character-viewer/{id}/save-portrait', [UtilityController::class, 'saveCharacterPortrait'])->whereNumber('id')->name('charview.save-portrait');
    Route::post('/charview/{id}/save-portrait', [UtilityController::class, 'saveCharacterPortrait'])->whereNumber('id');
    Route::post('/character-viewer/{id}/upload-portrait', [UtilityController::class, 'uploadCharacterPortrait'])->whereNumber('id')->name('charview.upload-portrait');
    Route::post('/charview/{id}/upload-portrait', [UtilityController::class, 'uploadCharacterPortrait'])->whereNumber('id');
    Route::post('/character-viewer/{id}/save-portrait-url', [UtilityController::class, 'saveCharacterPortraitUrl'])->whereNumber('id')->name('charview.save-portrait-url');
    Route::post('/charview/{id}/save-portrait-url', [UtilityController::class, 'saveCharacterPortraitUrl'])->whereNumber('id');
    Route::post('/character-viewer/{id}/companions/call', [UtilityController::class, 'callCompanion'])->whereNumber('id')->name('charview.companions.call');
    Route::post('/charview/{id}/companions/call', [UtilityController::class, 'callCompanion'])->whereNumber('id');
    Route::post('/character-viewer/{id}/companions/dismiss', [UtilityController::class, 'dismissCompanion'])->whereNumber('id')->name('charview.companions.dismiss');
    Route::post('/charview/{id}/companions/dismiss', [UtilityController::class, 'dismissCompanion'])->whereNumber('id');
    Route::post('/character-viewer/{id}/companions/preview', [UtilityController::class, 'previewCompanion'])->whereNumber('id')->name('charview.companions.preview');
    Route::post('/charview/{id}/companions/preview', [UtilityController::class, 'previewCompanion'])->whereNumber('id');

    Route::get('/npc-generator', [UtilityController::class, 'npcGenerator'])->name('npcgen');
    Route::get('/npcgen', [UtilityController::class, 'npcGenerator']);
    Route::post('/npc-generator/generate', [UtilityController::class, 'generateNpc'])->name('npcgen.generate');
    Route::post('/npcgen/generate', [UtilityController::class, 'generateNpc']);
    Route::post('/npc-generator/abilities', [UtilityController::class, 'generateNpcAbilities'])->name('npcgen.abilities');
    Route::post('/npcgen/abilities', [UtilityController::class, 'generateNpcAbilities']);
    Route::post('/npc-generator/loadout', [UtilityController::class, 'generateBlueprintLoadout'])->name('npcgen.loadout');
    Route::post('/npcgen/loadout', [UtilityController::class, 'generateBlueprintLoadout']);
    Route::post('/npc-generator/save-to-campaign', [UtilityController::class, 'saveNpcToCampaign'])->name('npcgen.save-to-campaign');
    Route::post('/npcgen/save-to-campaign', [UtilityController::class, 'saveNpcToCampaign']);
    Route::post('/npc-generator/save-to-encounter', [UtilityController::class, 'saveNpcToEncounter'])->name('npcgen.save-to-encounter');
    Route::post('/npcgen/save-to-encounter', [UtilityController::class, 'saveNpcToEncounter']);

    Route::get('/item-generator', [UtilityController::class, 'itemGenerator'])->name('itemgen');
    Route::get('/itemgen', [UtilityController::class, 'itemGenerator']);
    Route::get('/item-generator/catalog', [UtilityController::class, 'itemCatalog'])->name('itemgen.catalog');
    Route::get('/itemgen/catalog', [UtilityController::class, 'itemCatalog']);
    Route::post('/item-generator/generate', [UtilityController::class, 'generateItem'])->name('itemgen.generate');
    Route::post('/itemgen/generate', [UtilityController::class, 'generateItem']);
    Route::post('/item-generator/procedural', [UtilityController::class, 'generateProceduralItem'])->name('itemgen.procedural');
    Route::post('/itemgen/procedural', [UtilityController::class, 'generateProceduralItem']);
    Route::post('/item-generator/shop', [UtilityController::class, 'generateShopInventory'])->name('itemgen.shop');
    Route::post('/itemgen/shop', [UtilityController::class, 'generateShopInventory']);
    Route::post('/item-generator/save-to-character', [UtilityController::class, 'saveItemToCharacter'])->name('itemgen.save-to-character');
    Route::post('/itemgen/save-to-character', [UtilityController::class, 'saveItemToCharacter']);
    Route::post('/item-generator/save-to-campaign', [UtilityController::class, 'saveItemToCampaign'])->name('itemgen.save-to-campaign');
    Route::post('/itemgen/save-to-campaign', [UtilityController::class, 'saveItemToCampaign']);
    Route::post('/item-generator/save-to-encounter', [UtilityController::class, 'saveItemToEncounter'])->name('itemgen.save-to-encounter');
    Route::post('/itemgen/save-to-encounter', [UtilityController::class, 'saveItemToEncounter']);

    Route::get('/treasure-generator', [UtilityController::class, 'treasureGenerator'])->name('treasuregen');
    Route::get('/treasuregen', [UtilityController::class, 'treasureGenerator']);
    Route::post('/treasure-generator/roll', [UtilityController::class, 'rollTreasure'])->name('treasuregen.roll');
    Route::post('/treasuregen/roll', [UtilityController::class, 'rollTreasure']);
    Route::post('/treasure-generator/distribute', [UtilityController::class, 'distributeHoardLoot'])->name('treasuregen.distribute');
    Route::post('/treasuregen/distribute', [UtilityController::class, 'distributeHoardLoot']);

    Route::get('/combat-tracker', [UtilityController::class, 'combatTracker'])->name('combattracker');
    Route::get('/combattracker', [UtilityController::class, 'combatTracker']);
    Route::get('/combat', [UtilityController::class, 'combatTracker']);
    Route::get('/encounter-tracker', [UtilityController::class, 'combatTracker'])->name('encountertracker');
    Route::get('/encountertracker', [UtilityController::class, 'combatTracker']);
    Route::get('/encounter', [UtilityController::class, 'combatTracker']);

    Route::get('/campaign', [UtilityController::class, 'campaign'])->name('campaign');
    Route::post('/campaign/create', [UtilityController::class, 'createCampaign'])->name('campaign.create');
    Route::post('/campaign/{id}/update', [UtilityController::class, 'updateCampaign'])->whereNumber('id')->name('campaign.update');
    Route::post('/campaign/{id}/update-party-location', [UtilityController::class, 'updatePartyLocation'])->whereNumber('id')->name('campaign.update-party-location');
    Route::post('/campaign/{id}/delete', [UtilityController::class, 'deleteCampaign'])->whereNumber('id')->name('campaign.delete');
    Route::post('/campaign/{id}/add-character', [UtilityController::class, 'addCharacterToCampaign'])->whereNumber('id')->name('campaign.add-character');
    Route::post('/campaign/{id}/remove-character', [UtilityController::class, 'removeCharacterFromCampaign'])->whereNumber('id')->name('campaign.remove-character');
    Route::post('/campaign/{id}/vault/remove', [UtilityController::class, 'removeVaultItemFromCampaign'])->whereNumber('id')->name('campaign.vault.remove');
    Route::post('/campaign/{id}/vault/sell', [UtilityController::class, 'sellVaultItems'])->whereNumber('id')->name('campaign.vault.sell');
    Route::post('/campaign/{id}/award', [UtilityController::class, 'awardCampaign'])->whereNumber('id')->name('campaign.award');

    // Campaign Hierarchy CRUD endpoints
    Route::get('/campaign/{id}/hierarchy', [UtilityController::class, 'getCampaignHierarchyData'])->whereNumber('id')->name('campaign.hierarchy');
    Route::post('/campaign/{id}/adventures/create', [UtilityController::class, 'createCampaignAdventure'])->whereNumber('id')->name('campaign.adventures.create');
    Route::post('/campaign/{id}/adventures/{advId}/update', [UtilityController::class, 'updateCampaignAdventure'])->whereNumber(['id', 'advId'])->name('campaign.adventures.update');
    Route::post('/campaign/{id}/adventures/{advId}/delete', [UtilityController::class, 'deleteCampaignAdventure'])->whereNumber(['id', 'advId'])->name('campaign.adventures.delete');
    
    Route::post('/campaign/{id}/encounters/create', [UtilityController::class, 'createCampaignEncounter'])->whereNumber('id')->name('campaign.encounters.create');
    Route::post('/campaign/{id}/encounters/{encId}/update', [UtilityController::class, 'updateCampaignEncounter'])->whereNumber(['id', 'encId'])->name('campaign.encounters.update');
    Route::post('/campaign/{id}/encounters/{encId}/delete', [UtilityController::class, 'deleteCampaignEncounter'])->whereNumber(['id', 'encId'])->name('campaign.encounters.delete');

    Route::post('/campaign/{id}/locations/create', [UtilityController::class, 'createCampaignLocation'])->whereNumber('id')->name('campaign.locations.create');
    Route::post('/campaign/{id}/locations/{locId}/update', [UtilityController::class, 'updateCampaignLocation'])->whereNumber(['id', 'locId'])->name('campaign.locations.update');
    Route::post('/campaign/{id}/locations/{locId}/delete', [UtilityController::class, 'deleteCampaignLocation'])->whereNumber(['id', 'locId'])->name('campaign.locations.delete');

    // Procedural Generator endpoints
    Route::post('/generator/name', [UtilityController::class, 'generateProceduralName'])->name('generator.name');
    Route::post('/generator/personality', [UtilityController::class, 'generateProceduralPersonality'])->name('generator.personality');
    Route::post('/generator/appearance', [UtilityController::class, 'generateProceduralAppearance'])->name('generator.appearance');
    Route::post('/generator/background', [UtilityController::class, 'generateProceduralBackground'])->name('generator.background');
    Route::post('/generator/connections', [UtilityController::class, 'generateProceduralConnections'])->name('generator.connections');
    Route::post('/generator/full-profile', [UtilityController::class, 'generateProceduralFullProfile'])->name('generator.full-profile');
    Route::post('/generator/adventure', [UtilityController::class, 'generateProceduralAdventure'])->name('generator.adventure');
    Route::post('/generator/encounter', [UtilityController::class, 'generateProceduralEncounter'])->name('generator.encounter');
    Route::post('/generator/encounter-creatures', [UtilityController::class, 'generateProceduralEncounterCreatures'])->name('generator.encounter-creatures');
    Route::post('/generator/encounter-treasure', [UtilityController::class, 'generateProceduralEncounterTreasure'])->name('generator.encounter-treasure');
    Route::post('/generator/location', [UtilityController::class, 'generateProceduralLocation'])->name('generator.location');
    Route::post('/generator/item-lore', [UtilityController::class, 'generateProceduralItemLore'])->name('generator.item-lore');
});

// Global API aliases for generators
Route::prefix('api/generator')->name('api.generator.')->group(function () {
    Route::post('/name', [UtilityController::class, 'generateProceduralName'])->name('name');
    Route::post('/personality', [UtilityController::class, 'generateProceduralPersonality'])->name('personality');
    Route::post('/appearance', [UtilityController::class, 'generateProceduralAppearance'])->name('appearance');
    Route::post('/background', [UtilityController::class, 'generateProceduralBackground'])->name('background');
    Route::post('/connections', [UtilityController::class, 'generateProceduralConnections'])->name('connections');
    Route::post('/full-profile', [UtilityController::class, 'generateProceduralFullProfile'])->name('full-profile');
    Route::post('/adventure', [UtilityController::class, 'generateProceduralAdventure'])->name('adventure');
    Route::post('/encounter', [UtilityController::class, 'generateProceduralEncounter'])->name('encounter');
    Route::post('/encounter-creatures', [UtilityController::class, 'generateProceduralEncounterCreatures'])->name('encounter-creatures');
    Route::post('/encounter-treasure', [UtilityController::class, 'generateProceduralEncounterTreasure'])->name('encounter-treasure');
    Route::post('/location', [UtilityController::class, 'generateProceduralLocation'])->name('location');
    Route::post('/item-lore', [UtilityController::class, 'generateProceduralItemLore'])->name('item-lore');
});

Route::get('/combat-tracker', [UtilityController::class, 'combatTracker']);
Route::get('/encounter-tracker', [UtilityController::class, 'combatTracker']);
Route::post('/treasure-generator/roll', [UtilityController::class, 'rollTreasure']);
Route::post('/treasuregen/roll', [UtilityController::class, 'rollTreasure']);
Route::post('/treasure-generator/distribute', [UtilityController::class, 'distributeHoardLoot']);
Route::post('/treasuregen/distribute', [UtilityController::class, 'distributeHoardLoot']);
Route::post('/campaign/{id}/update-party-location', [UtilityController::class, 'updatePartyLocation'])->whereNumber('id');
Route::post('/campaign/{id}/update', [UtilityController::class, 'updateCampaign'])->whereNumber('id');

// Search endpoints
Route::get('/search', [SearchController::class, 'search'])->name('search');

// Balance Analysis utility
Route::get('/analysis', [AnalysisController::class, 'index'])->name('analysis');
Route::get('/analysis/graph-data', [AnalysisController::class, 'getGraphDataAjax'])->name('analysis.graph-data');

// Combat Simulator utility
Route::get('/utilities/combat-simulator', [CombatSimulatorController::class, 'index'])->name('utilities.combat_simulator');
Route::get('/combat-simulator', [CombatSimulatorController::class, 'index']);
Route::post('/utilities/combat-simulator/entity-info', [CombatSimulatorController::class, 'getEntityInfo'])->name('utilities.combat_simulator.entity_info');
Route::post('/utilities/combat-simulator/simulate', [CombatSimulatorController::class, 'simulate'])->middleware('throttle:30,1')->name('utilities.combat_simulator.simulate');

// Legacy AJAX script endpoints
Route::get('/scripts/getstatblock.php', [ReferenceController::class, 'creatureStatBlockLegacy']);

// Legacy static page redirects
$legacyRedirects = [
    '/hb01_intro.php' => '/rules/intro',
    '/hb02_coremech.php' => '/rules/core',
    '/hb03_chargen.php' => '/rules/chargen',
    '/hb04_combat.php' => '/rules/combat',
    '/hb05_magic.php' => '/rules/magic',
    '/hb06_environment.php' => '/rules/environment',
    '/hb07_culture.php' => '/rules/culture',
    '/hb08_encounters.php' => '/rules/encounters',
    '/hb09_skills.php' => '/reference/skills',
    '/hb09a_skills.php' => '/reference/skills',
    '/hb09b_skills.php' => '/reference/skills',
    '/hb10_actions.php' => '/reference/actions',
    '/hb11_spells.php' => '/reference/spells',
    '/hb12_equipment.php' => '/reference/equipment',
    '/hb12a_equipment.php' => '/reference/equipment',
    '/hb12b_equipment.php' => '/reference/equipment',
    '/hb13_creatures.php' => '/reference/creatures',
    '/hb13a_creatures.php' => '/reference/creatures',
    '/hb13b_creatures.php' => '/reference/creatures',
    '/hb13c_creatures.php' => '/reference/creatures',
    '/hb13d_creatures.php' => '/reference/creatures',
    '/hb13e_creatures.php' => '/reference/creatures',
    '/hb13f_creatures.php' => '/reference/creatures',
    '/hb14_cultures.php' => '/reference/cultures',
    '/hb15_index.php' => '/rules/index',
    '/chargen.php' => '/utilities/chargen',
    '/charview.php' => '/utilities/charview',
    '/npcgen.php' => '/utilities/npcgen',
    '/treasuregen.php' => '/utilities/treasuregen',
    '/util_itemgen.php' => '/utilities/itemgen',
    '/itemgen.php' => '/utilities/itemgen',
];

foreach ($legacyRedirects as $oldUrl => $newUrl) {
    Route::permanentRedirect($oldUrl, $newUrl);
}

// Administrative Maintenance Route to clear compiled views and config cache inside Docker container
Route::get('/clear-cache', function () {
    $user = \Illuminate\Support\Facades\Auth::user();
    if (!app()->environment('local', 'testing') && (!$user || !$user->isGM())) {
        abort(403, 'Unauthorized: GM privileges required to clear application cache.');
    }

    try {
        \Illuminate\Support\Facades\Artisan::call('config:clear');
        \Illuminate\Support\Facades\Artisan::call('view:clear');
        \Illuminate\Support\Facades\Artisan::call('cache:clear');
        \Illuminate\Support\Facades\Artisan::call('route:clear');
        if (request()->has('sync')) {
            \Illuminate\Support\Facades\Artisan::call('rules:sync', ['--force' => true]);
        }
        if (request()->has('reindex') || request()->has('sync')) {
            \Illuminate\Support\Facades\Artisan::call('search:reindex');
        }
    } catch (\Throwable $e) {
        // Continue manual unlinks if artisan encounters environment issue
    }

    $configPath = base_path('bootstrap/cache/config.php');
    if (file_exists($configPath)) {
        @unlink($configPath);
    }

    $viewsPath = storage_path('framework/views');
    if (is_dir($viewsPath)) {
        foreach (glob($viewsPath . '/*.php') as $file) {
            @unlink($file);
        }
    }

    $pagesPath = storage_path('framework/cache/pages');
    if (is_dir($pagesPath)) {
        foreach (glob($pagesPath . '/*.html') as $file) {
            @unlink($file);
        }
    }

    if (function_exists('opcache_reset')) {
        @opcache_reset();
    }
    clearstatcache(true);

    return response()->json([
        'status' => 'success',
        'message' => 'Config, view, route, and application caches cleared successfully!',
        'opcache_reset' => function_exists('opcache_reset'),
        'config_cached' => file_exists($configPath),
        'app_url' => config('app.url'),
        'host' => request()->getHttpHost(),
    ]);
})->name('clear-cache');
