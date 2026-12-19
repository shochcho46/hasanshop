<?php

namespace Tests\Feature\I18n;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Bangla i18n completeness gate: every English lang file (lang/en/*.php and
 * Modules/<Module>/lang/en/*.php) needs a Bangla twin with exactly the same nested keys,
 * no empty Bangla values, and the same :placeholders in each line.
 */
class LangParityTest extends TestCase
{
    /** @return array<string, array{string, string}> */
    public static function langFiles(): array
    {
        $root = dirname(__DIR__, 3);
        $cases = [];

        $dirs = array_merge([$root.'/lang/en'], glob($root.'/Modules/*/lang/en', GLOB_ONLYDIR) ?: []);

        foreach ($dirs as $enDir) {
            foreach (glob($enDir.'/*.php') ?: [] as $enFile) {
                $bnFile = dirname($enFile, 2).'/bn/'.basename($enFile);
                $cases[str_replace($root.'/', '', $enFile)] = [$enFile, $bnFile];
            }
        }

        return $cases;
    }

    #[DataProvider('langFiles')]
    public function test_bangla_file_matches_english(string $enFile, string $bnFile): void
    {
        $this->assertFileExists($bnFile, "Missing Bangla translation file for {$enFile}");

        $en = require $enFile;
        $bn = require $bnFile;

        $this->assertIsArray($en);
        $this->assertIsArray($bn);

        $enFlat = $this->flatten($en);
        $bnFlat = $this->flatten($bn);

        $missing = array_diff(array_keys($enFlat), array_keys($bnFlat));
        $extra = array_diff(array_keys($bnFlat), array_keys($enFlat));

        $this->assertSame([], array_values($missing), 'Keys missing in '.$bnFile);
        $this->assertSame([], array_values($extra), 'Keys only in '.$bnFile.' (add them to the English file too)');

        foreach ($bnFlat as $key => $value) {
            $this->assertIsString($value, "{$bnFile}: [{$key}] must be a string");
            $this->assertNotSame('', trim($value), "{$bnFile}: [{$key}] is empty");

            $this->assertSame(
                $this->placeholders($enFlat[$key]),
                $this->placeholders($value),
                "{$bnFile}: [{$key}] must use the same :placeholders as English"
            );
        }
    }

    public function test_every_module_has_lang_directories(): void
    {
        $root = dirname(__DIR__, 3);

        foreach (['Admin', 'Role', 'User', 'Setting', 'Category', 'Product', 'Cart', 'Order', 'Payment', 'Courier', 'Report', 'Storefront'] as $module) {
            $this->assertDirectoryExists("{$root}/Modules/{$module}/lang/en");
            $this->assertDirectoryExists("{$root}/Modules/{$module}/lang/bn");
        }
    }

    /** @return array<string, mixed> */
    private function flatten(array $lines, string $prefix = ''): array
    {
        $flat = [];

        foreach ($lines as $key => $value) {
            $path = $prefix === '' ? (string) $key : $prefix.'.'.$key;

            if (is_array($value)) {
                $flat += $value === [] ? [] : $this->flatten($value, $path);
            } else {
                $flat[$path] = $value;
            }
        }

        return $flat;
    }

    /** @return list<string> */
    private function placeholders(mixed $line): array
    {
        preg_match_all('/:([a-z_][a-z0-9_]*)/i', (string) $line, $m);
        $names = array_values(array_unique(array_map('strtolower', $m[1])));
        sort($names);

        return $names;
    }
}
