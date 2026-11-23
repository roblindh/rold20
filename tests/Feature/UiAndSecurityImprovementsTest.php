<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\Api\V1\RolApiController;
use App\Models\Dynamic\CampaignEncounter;
use App\Models\Dynamic\Player;
use App\Services\Random\LoreGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UiAndSecurityImprovementsTest extends TestCase
{
    protected $app;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app = require __DIR__ . '/../../bootstrap/app.php';
        $this->app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        if (function_exists('application_start')) {
            application_start();
        }
    }

    protected function tearDown(): void
    {
        Auth::logout();
        parent::tearDown();
    }

    public function test_compendium_list_and_auth_views_render_unified_theme_and_global_dialog(): void
    {
        $routes = [
            '/reference/skills/list',
            '/reference/actions/list',
            '/reference/spells/list',
            '/reference/spells/by-skill',
            '/reference/equipment/list',
            '/reference/creatures/list',
            '/reference/cultures/list',
            '/reference/other/list',
            '/login',
            '/register',
            '/search',
        ];

        foreach ($routes as $uri) {
            $res = $this->app->handle(Request::create($uri, 'GET'));
            $this->assertEquals(200, $res->getStatusCode(), "Failed rendering {$uri}");
            $html = (string) $res->getContent();
            $this->assertStringNotContainsString('style="background-color: #8b1a1a;"', $html, "Legacy inline button style found in {$uri}");
            $this->assertStringContainsString('id="rol-confirm-dialog"', $html, "Missing global native <dialog> in {$uri}");
            $this->assertStringContainsString('id="rol-toast-region"', $html, "Missing global toast region in {$uri}");
        }
    }

    public function test_auth_views_include_modern_autofill_attributes(): void
    {
        $loginRes = $this->app->handle(Request::create('/login', 'GET'));
        $this->assertEquals(200, $loginRes->getStatusCode());
        $loginHtml = (string) $loginRes->getContent();
        $this->assertStringContainsString('autocomplete="username"', $loginHtml);
        $this->assertStringContainsString('autocomplete="current-password"', $loginHtml);
        $this->assertStringContainsString('spellcheck="false"', $loginHtml);

        $regRes = $this->app->handle(Request::create('/register', 'GET'));
        $this->assertEquals(200, $regRes->getStatusCode());
        $registerHtml = (string) $regRes->getContent();
        $this->assertStringContainsString('autocomplete="username"', $registerHtml);
        $this->assertStringContainsString('autocomplete="new-password"', $registerHtml);
    }

    public function test_utility_views_have_no_native_alert_confirm_or_prompt_calls(): void
    {
        $files = [
            'resources/views/utilities/campaign.blade.php',
            'resources/views/utilities/chargen_wizard.blade.php',
            'resources/views/utilities/charview.blade.php',
            'resources/views/utilities/treasuregen.blade.php',
            'resources/views/utilities/combat_tracker.blade.php',
            'resources/views/utilities/partials/treasure_result.blade.php',
            'resources/views/utilities/partials/charview/modal_portrait_generator.blade.php',
        ];

        foreach ($files as $relPath) {
            $content = file_get_contents(base_path($relPath));
            $this->assertNotFalse($content, "Could not read {$relPath}");
            $this->assertDoesNotMatchRegularExpression('/(?<![.\w])(?:alert|confirm|prompt)\s*\(/', $content, "Native alert/confirm/prompt still present in {$relPath}");
        }
    }

    public function test_logout_route_rejects_get_requests(): void
    {
        $res = $this->app->handle(Request::create('/logout', 'GET'));
        $this->assertEquals(405, $res->getStatusCode());
    }

    public function test_api_v1_encounters_strip_gm_secrets_for_non_gm_and_show_for_gm(): void
    {
        $campId = DB::table('campaigns')->insertGetId([
            'Name' => 'API Secret Test Campaign ' . uniqid(),
            'Description' => 'Test',
            'GameMaster' => 1,
        ]);

        $enc = CampaignEncounter::create([
            'campaign_id' => $campId,
            'name' => 'Secret Ambush',
            'type' => 'combat',
            'encounter_level' => 3.0,
            'description' => 'Visible player description',
            'gm_notes' => 'TOP SECRET GM NOTE',
            'traps_and_hazards' => [['name' => 'Hidden Pit Trap']],
            'resolution_notes' => 'GM resolution secret',
        ]);

        try {
            $ctrl = new RolApiController();

            // 1. Unauthenticated caller
            Auth::logout();
            $guestResp = $ctrl->getEncounter((int)$enc->id);
            $guestData = $guestResp->getData(true);
            $this->assertSame('Secret Ambush', $guestData['name']);
            $this->assertArrayNotHasKey('gm_notes', $guestData);
            $this->assertArrayNotHasKey('traps_and_hazards', $guestData);
            $this->assertArrayNotHasKey('resolution_notes', $guestData);

            // 2. Non-GM player caller
            $player = new Player();
            $player->ID = 999991;
            $player->Name = 'RegularPlayer';
            $player->Type = Player::TYPE_PLAYER;
            Auth::setUser($player);

            $listResp = $ctrl->getCampaignEncounters((int)$campId);
            $listData = $listResp->getData(true);
            $this->assertCount(1, $listData);
            $this->assertArrayNotHasKey('gm_notes', $listData[0]);
            $this->assertArrayNotHasKey('traps_and_hazards', $listData[0]);

            // 3. Authenticated GM caller
            $gm = new Player();
            $gm->ID = 999992;
            $gm->Name = 'MasterGM';
            $gm->Type = Player::TYPE_GM;
            Auth::setUser($gm);

            $gmResp = $ctrl->getEncounter((int)$enc->id);
            $gmData = $gmResp->getData(true);
            $this->assertSame('TOP SECRET GM NOTE', $gmData['gm_notes']);
            $this->assertSame('GM resolution secret', $gmData['resolution_notes']);
            $this->assertNotEmpty($gmData['traps_and_hazards']);
        } finally {
            DB::table('campaign_encounters')->where('id', $enc->id)->delete();
            DB::table('campaigns')->where('ID', $campId)->delete();
        }
    }

    public function test_players_table_has_remember_token_column(): void
    {
        $this->assertTrue(Schema::hasColumn('players', 'remember_token'));
    }

    public function test_lore_generator_full_profile_with_reused_context(): void
    {
        $profile = LoreGenerator::generateFullProfile([
            'race' => 'Human',
            'class' => 'Fighter',
            'gender' => 'Male',
        ]);

        $this->assertArrayHasKey('name', $profile);
        $this->assertArrayHasKey('appearance', $profile);
        $this->assertArrayHasKey('personality', $profile);
        $this->assertArrayHasKey('background', $profile);
        $this->assertArrayHasKey('connections', $profile);
    }
}
