<?php

namespace Tests\Feature;

use App\Http\Middleware\SetLocale;
use Illuminate\Translation\MessageSelector;
use Tests\TestCase;

/**
 * Con diez idiomas, una clave nueva se olvida en alguno sin que nadie lo note:
 * Laravel cae al idioma por defecto en silencio. Estas pruebas hacen ruido.
 *
 * Revisan también los idiomas apagados (`SetLocale::HIDDEN_LANGUAGES`): así se
 * pueden volver a encender sin descubrir que se quedaron atrás.
 */
class TranslationParityTest extends TestCase
{
    private const REFERENCE = 'es';

    private const FILES = ['app', 'auth', 'pagination', 'passwords', 'validation'];

    public function test_every_locale_has_the_same_keys_as_the_reference(): void
    {
        $problems = [];

        foreach (self::FILES as $file) {
            $reference = $this->lines(self::REFERENCE, $file);

            foreach ($this->otherLocales() as $locale) {
                $path = lang_path("{$locale}/{$file}.php");

                if (! is_file($path)) {
                    $problems[] = "lang/{$locale}/{$file}.php no existe";

                    continue;
                }

                $translated = $this->lines($locale, $file);

                foreach (array_keys(array_diff_key($reference, $translated)) as $key) {
                    $problems[] = "lang/{$locale}/{$file}.php: falta «{$key}»";
                }

                foreach (array_keys(array_diff_key($translated, $reference)) as $key) {
                    $problems[] = "lang/{$locale}/{$file}.php: sobra «{$key}»";
                }
            }
        }

        $this->assertSame([], $problems, 'Claves descuadradas:'.PHP_EOL.implode(PHP_EOL, $problems));
    }

    public function test_every_locale_keeps_the_same_placeholders(): void
    {
        $problems = [];

        foreach (self::FILES as $file) {
            $reference = $this->lines(self::REFERENCE, $file);

            foreach ($this->otherLocales() as $locale) {
                $translated = $this->lines($locale, $file);

                foreach ($reference as $key => $line) {
                    if (! isset($translated[$key])) {
                        continue;
                    }

                    $expected = $this->placeholders($line);
                    $actual = $this->placeholders($translated[$key]);

                    if ($expected !== $actual) {
                        $problems[] = sprintf(
                            'lang/%s/%s.php «%s»: espera %s y tiene %s',
                            $locale, $file, $key,
                            json_encode($expected) ?: '[]',
                            json_encode($actual) ?: '[]',
                        );
                    }
                }
            }
        }

        $this->assertSame([], $problems, 'Placeholders descuadrados:'.PHP_EOL.implode(PHP_EOL, $problems));
    }

    /**
     * El rumano necesita tres formas (1 cerere / 5 cereri / 20 de cereri): con solo
     * dos, Laravel devuelve el singular a partir de 20.
     */
    public function test_plural_strings_have_the_forms_each_locale_needs(): void
    {
        $problems = [];

        foreach (self::FILES as $file) {
            $reference = $this->lines(self::REFERENCE, $file);
            $plurals = array_filter($reference, fn (string $line) => str_contains($line, '|'));

            foreach (array_merge([self::REFERENCE], $this->otherLocales()) as $locale) {
                $translated = $this->lines($locale, $file);
                $expected = $this->pluralForms($locale);

                foreach (array_keys($plurals) as $key) {
                    if (! isset($translated[$key])) {
                        continue;
                    }

                    $actual = count(explode('|', $translated[$key]));

                    if ($actual !== $expected) {
                        $problems[] = sprintf(
                            'lang/%s/%s.php «%s»: %s necesita %d formas y tiene %d',
                            $locale, $file, $key, $locale, $expected, $actual,
                        );
                    }
                }
            }
        }

        $this->assertSame([], $problems, 'Plurales incompletos:'.PHP_EOL.implode(PHP_EOL, $problems));
    }

    public function test_every_locale_has_a_flag_and_datatables_strings(): void
    {
        $problems = [];
        $js = file_get_contents(public_path('js/app.js'));

        foreach ($this->allLocales() as $locale) {
            if (! is_file(resource_path("views/partials/flags/{$locale}.blade.php"))) {
                $problems[] = "falta la bandera de «{$locale}»";
            }

            // El inglés se queda con los textos que DataTables trae de serie.
            if ($locale !== 'en' && preg_match("/^\s*{$locale}:\s*\{/m", $js) !== 1) {
                $problems[] = "faltan las cadenas de DataTables de «{$locale}» en public/js/app.js";
            }
        }

        $this->assertSame([], $problems, implode(PHP_EOL, $problems));
    }

    /** @return list<string> */
    private function otherLocales(): array
    {
        return array_values(array_diff($this->allLocales(), [self::REFERENCE]));
    }

    /** @return list<string> */
    private function allLocales(): array
    {
        return array_keys(SetLocale::LANGUAGES + SetLocale::HIDDEN_LANGUAGES);
    }

    /**
     * Claves del archivo aplanadas a "seccion.clave" => texto.
     *
     * @return array<string, string>
     */
    private function lines(string $locale, string $file): array
    {
        static $cache = [];

        return $cache["{$locale}/{$file}"] ??= $this->flatten(require lang_path("{$locale}/{$file}.php"));
    }

    /**
     * @param  array<mixed>  $lines
     * @return array<string, string>
     */
    private function flatten(array $lines, string $prefix = ''): array
    {
        $flat = [];

        foreach ($lines as $key => $value) {
            $flat = array_merge($flat, is_array($value)
                ? $this->flatten($value, "{$prefix}{$key}.")
                : ["{$prefix}{$key}" => (string) $value]);
        }

        return $flat;
    }

    /**
     * Qué placeholders usa la línea. Se compara el conjunto, no cuántas veces sale
     * cada uno: repetir «:attribute» es estilo, perderlo o inventarlo es un error.
     *
     * @return list<string>
     */
    private function placeholders(string $line): array
    {
        preg_match_all('/:[a-zA-Z_]+/', $line, $matches);
        $unique = array_unique($matches[0]);
        sort($unique);

        return $unique;
    }

    /** Cuántas formas de plural distingue Laravel para este idioma. */
    private function pluralForms(string $locale): int
    {
        $selector = new MessageSelector;
        $probe = implode('|', range(0, 5));

        $used = array_map(
            fn (int $number) => $selector->choose($probe, $number, $locale),
            range(0, 200),
        );

        return count(array_unique($used));
    }
}
