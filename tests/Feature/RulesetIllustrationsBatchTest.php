<?php
declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class RulesetIllustrationsBatchTest extends TestCase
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

    public function testEnvironmentRelocatedAridAndAddedUnderwaterIllustration(): void
    {
        $response = $this->app->handle(\Illuminate\Http\Request::create('/rules/environment', 'GET'));
        $content = $response->getContent();

        $this->assertEquals(200, $response->getStatusCode());

        $posEnvEffects = strpos($content, 'id="EnvironEffects"');
        $posArid = strpos($content, '/images/rules/env_arid_wastelands.jpg');
        $posFalling = strpos($content, 'id="Falling"');
        $posUnderwater = strpos($content, '<h4>Underwater</h4>');
        $posUnderwaterImg = strpos($content, '/images/rules/env_underwater_combat.jpg');

        $this->assertNotFalse($posEnvEffects);
        $this->assertNotFalse($posArid);
        $this->assertNotFalse($posFalling);
        $this->assertNotFalse($posUnderwater);
        $this->assertNotFalse($posUnderwaterImg);

        $this->assertGreaterThan($posEnvEffects, $posArid, 'Arid wastelands image should appear after Environmental Effects heading');
        $this->assertLessThan($posFalling, $posArid, 'Arid wastelands image should appear before Falling heading');
        $this->assertGreaterThan($posUnderwater, $posUnderwaterImg, 'Underwater combat image should appear under Underwater section');
        $this->assertFileExists(__DIR__ . '/../../public/images/rules/env_underwater_combat.jpg');
    }

    public function testCoreMechanicsContainsNewIllustrations(): void
    {
        $response = $this->app->handle(\Illuminate\Http\Request::create('/rules/core', 'GET'));
        $content = $response->getContent();

        $this->assertEquals(200, $response->getStatusCode());

        $images = [
            'core_defense_layers.jpg',
            'core_alignment_spectrum.jpg',
            'core_poison_disease.jpg',
            'core_special_senses.jpg',
            'core_gaze_attack.jpg',
            'core_possession.jpg',
        ];

        foreach ($images as $img) {
            $this->assertStringContainsString("/images/rules/{$img}", $content, "Missing {$img} on /rules/core");
            $this->assertFileExists(__DIR__ . "/../../public/images/rules/{$img}");
        }
    }

    public function testChargenContainsRaceLineupAndMulticlassIllustrations(): void
    {
        $response = $this->app->handle(\Illuminate\Http\Request::create('/rules/chargen', 'GET'));
        $content = $response->getContent();

        $this->assertEquals(200, $response->getStatusCode());

        foreach (['chargen_pc_races.jpg', 'chargen_multiclass.jpg'] as $img) {
            $this->assertStringContainsString("/images/rules/{$img}", $content, "Missing {$img} on /rules/chargen");
            $this->assertFileExists(__DIR__ . "/../../public/images/rules/{$img}");
        }
    }

    public function testCombatContainsNewIllustrations(): void
    {
        $response = $this->app->handle(\Illuminate\Http\Request::create('/rules/combat', 'GET'));
        $content = $response->getContent();

        $this->assertEquals(200, $response->getStatusCode());

        $images = [
            'combat_reactions.jpg',
            'combat_damage_types.jpg',
            'combat_mounted_charge.jpg',
            'combat_morale_rally.jpg',
        ];

        foreach ($images as $img) {
            $this->assertStringContainsString("/images/rules/{$img}", $content, "Missing {$img} on /rules/combat");
            $this->assertFileExists(__DIR__ . "/../../public/images/rules/{$img}");
        }
    }

    public function testMagicContainsNewIllustrations(): void
    {
        $response = $this->app->handle(\Illuminate\Http\Request::create('/rules/magic', 'GET'));
        $content = $response->getContent();

        $this->assertEquals(200, $response->getStatusCode());

        foreach (['magic_circle_ritual.jpg', 'magic_wild_antimagic.jpg', 'magic_items_vault.jpg'] as $img) {
            $this->assertStringContainsString("/images/rules/{$img}", $content, "Missing {$img} on /rules/magic");
            $this->assertFileExists(__DIR__ . "/../../public/images/rules/{$img}");
        }
    }

    public function testEnvironmentContainsVisionTrapsAndAstralIllustrations(): void
    {
        $response = $this->app->handle(\Illuminate\Http\Request::create('/rules/environment', 'GET'));
        $content = $response->getContent();

        $this->assertEquals(200, $response->getStatusCode());

        foreach (['env_vision_light.jpg', 'env_dungeon_traps.jpg', 'env_astral_plane.jpg'] as $img) {
            $this->assertStringContainsString("/images/rules/{$img}", $content, "Missing {$img} on /rules/environment");
            $this->assertFileExists(__DIR__ . "/../../public/images/rules/{$img}");
        }
    }

    public function testCultureContainsNewIllustrations(): void
    {
        $response = $this->app->handle(\Illuminate\Http\Request::create('/rules/culture', 'GET'));
        $content = $response->getContent();

        $this->assertEquals(200, $response->getStatusCode());

        $images = [
            'culture_feudal_justice.jpg',
            'culture_punishments.jpg',
            'culture_religion_pantheon.jpg',
            'culture_tournament_joust.jpg',
            'culture_spell_duel.jpg',
        ];

        foreach ($images as $img) {
            $this->assertStringContainsString("/images/rules/{$img}", $content, "Missing {$img} on /rules/culture");
            $this->assertFileExists(__DIR__ . "/../../public/images/rules/{$img}");
        }
    }

    public function testEngagementContainsParleyAndFatePointIllustrations(): void
    {
        $response = $this->app->handle(\Illuminate\Http\Request::create('/rules/encounters', 'GET'));
        $content = $response->getContent();

        $this->assertEquals(200, $response->getStatusCode());

        foreach (['encounters_reactions_parley.jpg', 'encounters_fate_point.jpg'] as $img) {
            $this->assertStringContainsString("/images/rules/{$img}", $content, "Missing {$img} on /rules/encounters");
            $this->assertFileExists(__DIR__ . "/../../public/images/rules/{$img}");
        }
    }

    public function testAllMainClassPortraitsHaveUniform896x1200Dimensions(): void
    {
        foreach (['commoner', 'expert', 'warrior'] as $class) {
            $path = __DIR__ . "/../../public/images/classes/{$class}.jpg";
            $this->assertFileExists($path);
            $size = getimagesize($path);
            $this->assertEquals(896, $size[0], "{$class}.jpg width mismatch");
            $this->assertEquals(1200, $size[1], "{$class}.jpg height mismatch");
        }
    }
}
