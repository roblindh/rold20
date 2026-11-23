<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add remember_token column to players table so "Remember Me" auth works cleanly
        if (Schema::hasTable('players') && !Schema::hasColumn('players', 'remember_token')) {
            Schema::table('players', function (Blueprint $table) {
                $table->string('remember_token', 100)->nullable();
            });
        }

        // Secondary indexes on frequently filtered/joined columns across dynamic & reference tables
        $indexes = [
            ['characters', ['Player'], 'idx_characters_player'],
            ['characters', ['Campaign'], 'idx_characters_campaign'],
            ['characters', ['BaseRace'], 'idx_characters_baserace'],
            ['ref_actions', ['Category'], 'idx_ref_actions_category'],
            ['ref_classconfigs', ['ClassID'], 'idx_ref_classconfigs_classid'],
            ['ref_creatures', ['CreatureType'], 'idx_ref_creatures_creaturetype'],
            ['ref_items', ['Subtype'], 'idx_ref_items_subtype'],
            ['ref_itemsubtypes', ['Type'], 'idx_ref_itemsubtypes_type'],
            ['ref_skills', ['Type'], 'idx_ref_skills_type'],
            ['ref_skillaccess', ['SkillID', 'ClassID'], 'idx_ref_skillaccess_skill_class'],
            ['ref_skillbenefits', ['Skill'], 'idx_ref_skillbenefits_skill'],
            ['ref_skillspecializations', ['Skill'], 'idx_ref_skillspecializations_skill'],
            ['ref_spelloptions', ['SpellID'], 'idx_ref_spelloptions_spellid'],
            ['ref_stagedconditions', ['Type'], 'idx_ref_stagedconditions_type'],
            ['ref_deities', ['Pantheon'], 'idx_ref_deities_pantheon'],
            ['ref_organizations', ['Type'], 'idx_ref_organizations_type'],
        ];

        foreach ($indexes as [$tableName, $columns, $indexName]) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }
            $allColumnsPresent = true;
            foreach ($columns as $col) {
                if (!Schema::hasColumn($tableName, $col)) {
                    $allColumnsPresent = false;
                    break;
                }
            }
            if (!$allColumnsPresent) {
                continue;
            }
            try {
                Schema::table($tableName, function (Blueprint $table) use ($columns, $indexName) {
                    $table->index($columns, $indexName);
                });
            } catch (\Throwable $e) {
                // Index already exists on this connection — skip safely
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $indexes = [
            ['characters', 'idx_characters_player'],
            ['characters', 'idx_characters_campaign'],
            ['characters', 'idx_characters_baserace'],
            ['ref_actions', 'idx_ref_actions_category'],
            ['ref_classconfigs', 'idx_ref_classconfigs_classid'],
            ['ref_creatures', 'idx_ref_creatures_creaturetype'],
            ['ref_items', 'idx_ref_items_subtype'],
            ['ref_itemsubtypes', 'idx_ref_itemsubtypes_type'],
            ['ref_skills', 'idx_ref_skills_type'],
            ['ref_skillaccess', 'idx_ref_skillaccess_skill_class'],
            ['ref_skillbenefits', 'idx_ref_skillbenefits_skill'],
            ['ref_skillspecializations', 'idx_ref_skillspecializations_skill'],
            ['ref_spelloptions', 'idx_ref_spelloptions_spellid'],
            ['ref_stagedconditions', 'idx_ref_stagedconditions_type'],
            ['ref_deities', 'idx_ref_deities_pantheon'],
            ['ref_organizations', 'idx_ref_organizations_type'],
        ];

        foreach ($indexes as [$tableName, $indexName]) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }
            try {
                Schema::table($tableName, function (Blueprint $table) use ($indexName) {
                    $table->dropIndex($indexName);
                });
            } catch (\Throwable $e) {
                // Ignore if index does not exist
            }
        }

        if (Schema::hasTable('players') && Schema::hasColumn('players', 'remember_token')) {
            Schema::table('players', function (Blueprint $table) {
                $table->dropColumn('remember_token');
            });
        }
    }
};
