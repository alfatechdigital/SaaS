<?php

namespace Tests\Unit;

use App\Models\Team;
use App\Support\IndustryPreset;
use Tests\TestCase;

/**
 * The industry preset is vocabulary only (TBU C1/C6, §5.4).
 */
class IndustryPresetTest extends TestCase
{
    public function test_a_tenant_without_a_setting_uses_the_default_preset(): void
    {
        $this->assertSame('general', IndustryPreset::default());
        $this->assertSame('general', IndustryPreset::key(Team::factory()->make()));
    }

    public function test_an_unknown_preset_falls_back_to_the_default(): void
    {
        $team = Team::factory()->make(['settings' => ['industry' => 'unicorn']]);

        $this->assertSame('general', IndustryPreset::key($team));
    }

    public function test_a_stored_preset_wins(): void
    {
        $team = Team::factory()->make(['settings' => ['industry' => 'school']]);

        $this->assertSame('school', IndustryPreset::key($team));
        $this->assertSame('Programs', IndustryPreset::terms($team)['project']);
        $this->assertSame('Staff', IndustryPreset::terms($team)['member']);
    }

    public function test_every_preset_fills_every_slot(): void
    {
        foreach (IndustryPreset::keys() as $preset) {
            $team = Team::factory()->make(['settings' => ['industry' => $preset]]);

            $this->assertSame(
                IndustryPreset::slots(),
                array_keys(IndustryPreset::terms($team)),
                "Preset [{$preset}] tidak mengisi semua slot.",
            );
        }
    }

    public function test_an_unknown_slot_in_a_preset_is_ignored(): void
    {
        config(['industry_presets.presets.general.terms.mystery' => 'Whatever']);

        $team = Team::factory()->make(['settings' => ['industry' => 'general']]);

        $this->assertArrayNotHasKey('mystery', IndustryPreset::terms($team));
    }

    public function test_every_label_and_term_exists_in_the_dictionary(): void
    {
        $english = json_decode((string) file_get_contents(base_path('lang/en.json')), true);

        $this->assertIsArray($english);

        foreach (IndustryPreset::presets() as $preset => $definition) {
            $this->assertArrayHasKey(
                $definition['label'],
                $english,
                "Label preset [{$preset}] belum ada di kamus: {$definition['label']}",
            );

            foreach ($definition['terms'] as $slot => $term) {
                $this->assertArrayHasKey(
                    $term,
                    $english,
                    "Istilah [{$preset}.{$slot}] belum ada di kamus: {$term}",
                );
            }
        }
    }

    public function test_label_translates_the_slots_term(): void
    {
        $team = Team::factory()->make(['settings' => ['industry' => 'general']]);

        $this->assertSame('Work', IndustryPreset::label($team, 'project', 'Projects'));

        app()->setLocale('id');

        $this->assertSame('Pekerjaan', IndustryPreset::label($team, 'project', 'Projects'));
    }

    public function test_label_falls_back_when_the_preset_has_no_term(): void
    {
        config(['industry_presets.presets.general.terms.project' => '']);

        $team = Team::factory()->make(['settings' => ['industry' => 'general']]);

        $this->assertSame('Projects', IndustryPreset::label($team, 'project', 'Projects'));
        $this->assertSame('', IndustryPreset::label($team, 'project'));
    }

    public function test_options_list_every_preset_with_a_label(): void
    {
        $options = IndustryPreset::options();

        $this->assertCount(count(IndustryPreset::keys()), $options);
        $this->assertContains(['value' => 'general', 'label' => 'General'], $options);
    }
}
