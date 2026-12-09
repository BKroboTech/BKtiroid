<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\I18n;
use App\Support\Paths;
use PHPUnit\Framework\TestCase;

final class I18nTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/bkt-i18n-' . bin2hex(random_bytes(4));
        mkdir($this->dir);
        file_put_contents($this->dir . '/tr.json', json_encode(['hello' => 'Merhaba {name}', 'only_tr' => 'Yalnız TR']));
        file_put_contents($this->dir . '/en.json', json_encode(['hello' => 'Hello {name}']));
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->dir . '/*') ?: []);
        rmdir($this->dir);
    }

    public function testTranslatesWithParameters(): void
    {
        $i18n = new I18n($this->dir, 'en');
        self::assertSame('Hello Ada', $i18n->t('hello', ['name' => 'Ada']));
    }

    public function testFallsBackToTurkishThenToKey(): void
    {
        $i18n = new I18n($this->dir, 'en');
        self::assertSame('Yalnız TR', $i18n->t('only_tr'));
        self::assertSame('missing.key', $i18n->t('missing.key'));
    }

    public function testUnsupportedLocaleFallsBackToTurkish(): void
    {
        $i18n = new I18n($this->dir, 'fr');
        self::assertSame('tr', $i18n->locale());
    }

    public function testShippedLanguageFilesHaveIdenticalKeysAndPlaceholders(): void
    {
        $catalogs = [];
        foreach (I18n::LOCALES as $locale) {
            $data = json_decode((string) file_get_contents(Paths::root('lang/' . $locale . '.json')), true, flags: JSON_THROW_ON_ERROR);
            self::assertIsArray($data);
            $catalogs[$locale] = $data;
        }
        $reference = $catalogs['tr'];
        foreach ($catalogs as $locale => $catalog) {
            self::assertSame([], array_diff_key($reference, $catalog), "Keys missing in {$locale}.json");
            self::assertSame([], array_diff_key($catalog, $reference), "Extra keys in {$locale}.json");
            foreach ($reference as $key => $text) {
                preg_match_all('/\{[a-z_]+\}/', (string) $text, $expected);
                preg_match_all('/\{[a-z_]+\}/', (string) $catalog[$key], $actual);
                sort($expected[0]);
                sort($actual[0]);
                self::assertSame($expected[0], $actual[0], "Placeholders differ for {$key} in {$locale}.json");
            }
        }
    }
}
