<?php

namespace Tests\Feature;

use App\Support\BrandPalette;
use GdImage;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BrandIconsTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = storage_path('framework/testing/brand-icons');
        File::ensureDirectoryExists($this->dir);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);

        parent::tearDown();
    }

    public function test_it_draws_the_three_icons_from_the_default_palette_and_the_check(): void
    {
        $this->artisan('brand:icons', ['--path' => $this->dir])->assertSuccessful();

        $default = BrandPalette::PALETTES[BrandPalette::DEFAULT];

        // El check en el color de la marca, más claro con el navegador en oscuro.
        $svg = (string) file_get_contents($this->dir.'/favicon.svg');
        $this->assertStringContainsString($default['600'], $svg);
        $this->assertStringContainsString('prefers-color-scheme:dark', $svg);
        $this->assertStringContainsString($default['400'], $svg);
        $this->assertStringContainsString(BrandPalette::markPath(), $svg);

        // iOS: opaco, fondo blanco hasta la esquina y el codo del check en el color de la marca.
        $apple = imagecreatefromstring((string) file_get_contents($this->dir.'/apple-touch-icon.png'));
        $this->assertSame([180, 180], [imagesx($apple), imagesy($apple)]);
        $this->assertSame('#ffffff', $this->hexAt($apple, 1, 1));
        $this->assertColorNear($default['600'], $this->hexAt($apple, 74, 116));

        // Cabecera ICO (reservado, tipo icono, 1 imagen) seguida de un PNG de 32×32 sin fondo.
        $ico = (string) file_get_contents($this->dir.'/favicon.ico');
        $this->assertSame([1 => 0, 2 => 1, 3 => 1], unpack('v3', $ico));
        $favicon = imagecreatefromstring(substr($ico, 22));
        $this->assertSame([32, 32], [imagesx($favicon), imagesy($favicon)]);
        $this->assertSame(127, (imagecolorat($favicon, 0, 0) >> 24) & 0x7F);
        $this->assertColorNear($default['600'], $this->hexAt($favicon, 12, 22));
    }

    private function hexAt(GdImage $image, int $x, int $y): string
    {
        return sprintf('#%06x', imagecolorat($image, $x, $y) & 0xFFFFFF);
    }

    private function assertColorNear(string $expected, string $actual, int $tolerance = 6): void
    {
        foreach ([1, 3, 5] as $offset) {
            $this->assertEqualsWithDelta(
                hexdec(substr($expected, $offset, 2)),
                hexdec(substr($actual, $offset, 2)),
                $tolerance,
                "{$actual} no se parece a {$expected}",
            );
        }
    }
}
