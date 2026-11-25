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

    public function test_it_draws_the_three_icons_from_the_default_palette_and_the_mark(): void
    {
        $this->artisan('brand:icons', ['--path' => $this->dir])->assertSuccessful();

        $default = BrandPalette::PALETTES[BrandPalette::DEFAULT];

        $svg = (string) file_get_contents($this->dir.'/favicon.svg');
        $this->assertStringContainsString($default['400'], $svg);
        $this->assertStringContainsString(BrandPalette::markPath(), $svg);

        // A sangre para iOS: la esquina es el arranque del degradado y el tronco de la T, blanco.
        $apple = imagecreatefromstring((string) file_get_contents($this->dir.'/apple-touch-icon.png'));
        $this->assertSame([180, 180], [imagesx($apple), imagesy($apple)]);
        $this->assertColorNear($default['400'], $this->hexAt($apple, 1, 1));
        $this->assertSame('#ffffff', $this->hexAt($apple, 90, 110));

        // Cabecera ICO (reservado, tipo icono, 1 imagen) seguida de un PNG de 32×32 con esquinas transparentes.
        $ico = (string) file_get_contents($this->dir.'/favicon.ico');
        $this->assertSame([1 => 0, 2 => 1, 3 => 1], unpack('v3', $ico));
        $favicon = imagecreatefromstring(substr($ico, 22));
        $this->assertSame([32, 32], [imagesx($favicon), imagesy($favicon)]);
        $this->assertSame(127, (imagecolorat($favicon, 0, 0) >> 24) & 0x7F);
        $this->assertSame('#ffffff', $this->hexAt($favicon, 16, 20));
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
