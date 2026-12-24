<?php

namespace Tests\Feature;

use App\Admin\SettingGroups;
use App\Admin\StatusFields;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Lang;
use Tests\TestCase;

class TranslationTest extends TestCase
{
    protected bool $install = false;

    /** @return array<string, string> flat key => text */
    private function texts(string $file): array
    {
        return Arr::dot(require $file);
    }

    private function placeholders(string $text): array
    {
        preg_match_all('/(?<![a-z]):[a-z]+/i', $text, $matches);
        sort($matches[0]);

        return array_values(array_unique($matches[0]));
    }

    public function test_both_languages_have_the_same_keys_and_placeholders(): void
    {
        foreach (['admin', 'public'] as $name) {
            $en = $this->texts(lang_path("en/{$name}.php"));
            $tr = $this->texts(lang_path("tr/{$name}.php"));

            $this->assertEqualsCanonicalizing(array_keys($en), array_keys($tr), $name);

            foreach ($en as $key => $text) {
                $this->assertNotSame('', $text, $key);
                $this->assertNotSame('', $tr[$key], $key);
                $this->assertSame($this->placeholders($text), $this->placeholders($tr[$key]), "{$name}.{$key}");
            }
        }
    }

    public function test_turkish_covers_the_framework_messages_it_replaces(): void
    {
        foreach (['auth', 'validation'] as $name) {
            foreach (array_keys($this->texts(lang_path("tr/{$name}.php"))) as $key) {
                $this->assertTrue(Lang::has("{$name}.{$key}", 'en'), "{$name}.{$key}");
            }
        }
    }

    public function test_every_form_field_has_a_label(): void
    {
        foreach (['en', 'tr'] as $locale) {
            foreach (SettingGroups::all() as $group => $fields) {
                $this->assertTrue(Lang::has("admin.setting_groups.{$group}", $locale, false), $group);

                foreach ($fields as $field) {
                    $this->assertTrue(Lang::has("admin.settings.{$field->name}", $locale, false), $field->name);
                }
            }

            foreach (StatusFields::all() as $field) {
                $this->assertTrue(Lang::has("admin.status_fields.{$field->name}", $locale, false), $field->name);
            }
        }
    }
}
