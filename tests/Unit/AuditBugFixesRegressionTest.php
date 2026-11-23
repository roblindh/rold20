<?php
declare(strict_types=1);

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Dynamic\Player;
use App\Services\AI\GeminiImageService;
use App\Services\Combat\CombatSimulatorService;
use App\Services\Entity\EntityEngine;
use App\Services\Entity\EquipmentManager;
use App\Services\Entity\ModifierStackingEngine;
use App\Services\Entity\SkillPrerequisiteEvaluator;
use App\Services\Entity\TraitEvaluator;
use App\Services\ItemGeneration\CurrencyService;
use App\Services\ItemGeneration\ProceduralItemFactory;
use App\Helpers\RolLink;

class AuditBugFixesRegressionTest extends TestCase
{
    protected $app;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app = require __DIR__ . '/../../bootstrap/app.php';
        $this->app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    }

    public function testEquipmentManagerGetItemCategoryNameDoesNotCrashOnTypeIdFallback(): void
    {
        $cat = EquipmentManager::getItemCategoryName([
            'item_id' => 999999,
            'ItemTypeID' => 2,
            'name' => 'Custom Blade',
        ]);
        $this->assertNotEmpty($cat);
        $this->assertNotEquals('Misc. Gear', $cat);
    }

    public function testMeleeWeaponsAreNotClassifiedAsProjectileWeapons(): void
    {
        $meleeCfg = ProceduralItemFactory::parseNaturalLanguageItemConfig('Masterwork Longsword');
        $this->assertNotNull($meleeCfg);
        $this->assertStringContainsString('MwMeleeWp', $meleeCfg);
        $this->assertStringNotContainsString('MwProjWp', $meleeCfg);

        $shieldCfg = ProceduralItemFactory::parseNaturalLanguageItemConfig('Masterwork Heavy Steel Shield +2');
        if ($shieldCfg !== null) {
            $this->assertStringContainsString('ParryEnh&x=2', $shieldCfg);
            $this->assertStringNotContainsString('ArmorEnh', $shieldCfg);
        }
    }

    public function testFoodAndDrinkSubtype29RemainsStackable(): void
    {
        $this->assertTrue(EquipmentManager::isStackable([
            'ItemTypeID' => 8,
            'Subtype' => 29,
            'name' => 'Trail Rations',
        ]));
    }

    public function testCombatSimulatorDamageDiceParserAndEmptyStrikesGuard(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $roll = CombatSimulatorService::rollDamageDice('1d10+20 S');
            $this->assertGreaterThanOrEqual(21, $roll);
            $this->assertLessThanOrEqual(30, $roll);

            $roll2 = CombatSimulatorService::rollDamageDice('1d8+15 P HP');
            $this->assertGreaterThanOrEqual(16, $roll2);
            $this->assertLessThanOrEqual(23, $roll2);

            $roll3 = CombatSimulatorService::rollDamageDice('d6+10 B');
            $this->assertGreaterThanOrEqual(11, $roll3);
            $this->assertLessThanOrEqual(16, $roll3);

            $roll4 = CombatSimulatorService::rollDamageDice('1d8+10 + 1d6 fire');
            $this->assertGreaterThanOrEqual(12, $roll4);
            $this->assertLessThanOrEqual(24, $roll4);
        }

        // Empty strikes must not throw DivisionByZeroError
        $boost = CombatSimulatorService::optimizeAPBoosting(['ap' => 6, 'strikes' => []], 10, 15, 0);
        $this->assertGreaterThanOrEqual(1, $boost['executions']);
        $this->assertGreaterThanOrEqual(0, $boost['ap_bonus']);
    }

    public function testSkillPrerequisiteEvaluatorBlocksCodeInjectionWithoutEval(): void
    {
        $res = SkillPrerequisiteEvaluator::evaluate('sleep(1)', []);
        $this->assertFalse($res['passed']);

        $res2 = SkillPrerequisiteEvaluator::evaluate("strstr(true,false)", []);
        $this->assertFalse($res2['passed']);

        $res3 = SkillPrerequisiteEvaluator::evaluate('(Skl(Ath) >= 4 OR Skl(Acr) >= 3) AND Race == Elf', [
            'skills' => ['Ath' => 2, 'Acr' => 4],
            'race' => 'Elf',
        ]);
        $this->assertTrue($res3['passed']);
    }

    public function testTraitEvaluatorUnaryMinusPrecedence(): void
    {
        $this->assertEquals(-3.0, TraitEvaluator::calculateMath('6 / -2'));
        $this->assertEquals(-6.0, TraitEvaluator::calculateMath('-3 * 2'));
        $this->assertEquals(5.0, TraitEvaluator::calculateMath('2 - -3'));
    }

    public function testEntityEngineHitProbabilitiesStayBounded(): void
    {
        // Extreme defender DeC
        $normLow = EntityEngine::calculateHitProbNormal(0.0, 100.0, 0.0);
        $critLow = EntityEngine::calculateHitProbCrit(0.0, 100.0, 0.0);
        $this->assertGreaterThanOrEqual(0.0, $normLow);
        $this->assertGreaterThanOrEqual(0.0, $critLow);
        $this->assertLessThanOrEqual(1.0, $normLow + $critLow);

        // Extreme attacker bonus
        $normHigh = EntityEngine::calculateHitProbNormal(50.0, 5.0, 2.0);
        $critHigh = EntityEngine::calculateHitProbCrit(50.0, 5.0, 2.0);
        $this->assertGreaterThanOrEqual(0.0, $normHigh);
        $this->assertLessThanOrEqual(1.0, $critHigh);
        $this->assertLessThanOrEqual(1.0, $normHigh + $critHigh);
    }

    public function testCurrencyServiceSpToCoinsNonOptimalRounding(): void
    {
        $coins = CurrencyService::spToCoins(1.99, false);
        $this->assertEquals(['cp' => 0, 'sp' => 2, 'gp' => 0, 'pp' => 0], $coins);
    }

    public function testModifierStackingEngineDeduplicatesAliasTypes(): void
    {
        $engine = new ModifierStackingEngine();
        $engine->addModifier('Str', 4, 'Enhancement', 'Belt of Strength');
        $this->assertEquals(4, $engine->getSubtotalByType('Str', ['Enhancement', 'Enh']));
    }

    public function testRolLinkAutoLinkDoesNotCorruptHtmlAttributes(): void
    {
        $input = '<input name="items[0]" value="test"> [Su, AoO]';
        $output = RolLink::autoLink($input);
        $this->assertStringContainsString('<input name="items[0]" value="test">', $output);
        $this->assertStringContainsString('>Su</span>', $output);
        $this->assertStringContainsString('>AoO</span>', $output);
    }

    public function testGeminiImageServiceBlocksSsrfAndSvg(): void
    {
        foreach (['http://127.0.0.1/secret', 'http://169.254.169.254/latest/meta-data/', 'http://localhost/admin', 'file:///etc/passwd'] as $badUrl) {
            $threw = false;
            try {
                GeminiImageService::savePortraitFromUrl($badUrl, 999999);
            } catch (\InvalidArgumentException $e) {
                $threw = true;
            }
            $this->assertTrue($threw, "Expected SSRF rejection for URL: {$badUrl}");
        }

        $svgThrew = false;
        try {
            $svg = base64_encode('<svg onload="alert(1)"></svg>');
            GeminiImageService::savePortraitFromBase64("data:image/svg+xml;base64,{$svg}", 999999, 'image/svg+xml');
        } catch (\InvalidArgumentException $e) {
            $svgThrew = true;
        }
        $this->assertTrue($svgThrew, 'Expected SVG portrait rejection');
    }

    public function testRolcalcHandlesDivisionByZeroAndLargeDiceCaps(): void
    {
        require_once __DIR__ . '/../../RulesSrc/rolcalc.php';
        $parser = new \cExpressionParser();
        $this->assertEquals(0.0, $parser->Evaluate('10 / 0'));
        $this->assertEquals(0.0, $parser->Evaluate('10 % 0'));
        $capped = $parser->Evaluate('DICE(99999999, 6)');
        $this->assertGreaterThanOrEqual(1000, $capped);
        $this->assertLessThanOrEqual(6000, $capped);
    }

    public function testPlayerModelRolesAndPasswordColumn(): void
    {
        $gm = new Player(['Name' => 'GM', 'Type' => 2]);
        $legacyAdmin = new Player(['Name' => 'rol', 'Type' => 4]);
        $player = new Player(['Name' => 'Hero', 'Type' => 1]);

        $this->assertTrue($gm->isGM());
        $this->assertTrue($legacyAdmin->isGM());
        $this->assertFalse($player->isGM());
        $this->assertEquals('Password', $player->getAuthPasswordName());
    }
}
