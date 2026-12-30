<?php

declare(strict_types=1);

namespace Cosmos\Cms\Tests;

use Cosmos\Cms\UI\Block\ScriptTexts;
use Cosmos\Framework\Testing\TestCase;
use Cosmos\Framework\Translation\PhraseScanner;
use Cosmos\Framework\Translation\TranslationLoader;
use ReflectionClass;

final class TranslationTest extends TestCase
{
    public function test_every_phrase_of_the_module_is_translated_into_polish(): void
    {
        $root = dirname(__DIR__);
        $framework = dirname((string) new ReflectionClass(TranslationLoader::class)->getFileName(), 4);
        $phrases = (new PhraseScanner)->scan([$root]);
        foreach (['menu' => 'title', 'acl' => 'label'] as $file => $key) {
            $phrases = [...$phrases, ...array_column(require "{$root}/etc/{$file}.php", $key)];
        }
        $own = $this->read("{$root}/i18n/pl.json");
        $known = $own;
        foreach ([TranslationLoader::PATH.'/pl.json', ...glob("{$framework}/modules/Cosmos/*/i18n/pl.json") ?: []] as $file) {
            $known += $this->read($file);
        }

        $this->assertSame([], array_values(array_diff($phrases, array_keys($known))));
        $this->assertSame([], array_values(array_diff(array_keys($own), $phrases)));
        foreach ($own as $phrase => $text) {
            preg_match_all('/(?<![\w:]):[a-z]+/', $phrase, $expected);
            preg_match_all('/(?<![\w:]):[a-z]+/', $text, $found);
            $this->assertEqualsCanonicalizing(array_unique($expected[0]), array_unique($found[0]), $phrase);
        }
    }

    public function test_every_text_of_a_script_is_listed_for_it(): void
    {
        foreach (['builder' => ScriptTexts::builder(), 'page' => ScriptTexts::page()] as $script => $texts) {
            $source = (string) file_get_contents(dirname(__DIR__)."/view/admin/web/js/{$script}.js");
            // t('Text') and both branches of t(condition ? 'One' : 'Other')
            preg_match_all("/(?<![\\w.])t\\((?:[\\w.]+ \\? )?'((?:[^'\\\\]|\\\\.)*)'(?: : '((?:[^'\\\\]|\\\\.)*)')?/", $source, $calls);
            $used = array_values(array_unique(array_filter([...$calls[1], ...$calls[2]], fn (string $text) => $text !== '')));

            $this->assertNotSame([], $used);
            $this->assertEqualsCanonicalizing($used, array_keys($texts), $script);
        }
    }

    public function test_the_menu_and_a_broken_rule_are_polish(): void
    {
        app()->setLocale('pl');

        $polish = $this->read(dirname(__DIR__).'/i18n/pl.json');

        $this->assertSame($polish['Blocks'], __('Blocks'));
        $this->assertSame(
            str_replace(':code', 'x', $polish['The code ":code" is already used.']),
            __('The code ":code" is already used.', ['code' => 'x']),
        );
    }

    /** @return array<string, string> */
    private function read(string $file): array
    {
        return json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
    }
}
