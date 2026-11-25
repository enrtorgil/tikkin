<?php

namespace App\Console\Commands;

use App\Support\BrandPalette;
use GdImage;
use Illuminate\Console\Command;

/**
 * Los iconos de `public/` son el respaldo del favicon SVG en línea: navegadores antiguos,
 * marcadores y la pantalla de inicio de iOS. Salen de la paleta por defecto y del icono,
 * así que se regeneran con este comando en vez de editarse a mano.
 */
class GenerateBrandIcons extends Command
{
    protected $signature = 'brand:icons {--path= : Carpeta de salida (por defecto, public/)}';

    protected $description = 'Regenera favicon.svg, favicon.ico y apple-touch-icon.png desde la paleta por defecto y el icono';

    /** Se dibuja a este múltiplo del tamaño final y se reduce: así salen los bordes suavizados. */
    private const SUPERSAMPLING = 4;

    /** En la pantalla de inicio de iOS el check lleva margen: el sistema redondea las esquinas. */
    private const TOUCH_ICON_SCALE = 0.72;

    public function handle(): int
    {
        $dir = rtrim($this->option('path') ?: public_path(), '/\\');
        $color = BrandPalette::shades(BrandPalette::DEFAULT)['600'];

        $files = [
            'favicon.svg' => BrandPalette::faviconSvg(BrandPalette::DEFAULT)."\n",
            // iOS pinta de negro lo transparente: va sobre blanco y a sangre.
            'apple-touch-icon.png' => $this->png($color, 180, opaque: true, scale: self::TOUCH_ICON_SCALE),
            'favicon.ico' => $this->ico($this->png($color, 32, opaque: false), 32),
        ];

        foreach ($files as $name => $contents) {
            if (file_put_contents($dir.'/'.$name, $contents) === false) {
                $this->error("No se ha podido escribir {$dir}/{$name}");

                return self::FAILURE;
            }
        }

        $this->info("Iconos regenerados en {$dir}");

        return self::SUCCESS;
    }

    /** El check en `$color`, escalado respecto al centro, sobre transparente o sobre blanco. */
    private function png(string $color, int $size, bool $opaque, float $scale = 1.0): string
    {
        $big = $size * self::SUPERSAMPLING;
        $canvas = $this->transparentCanvas($big);

        if ($opaque) {
            imagefilledrectangle($canvas, 0, 0, $big - 1, $big - 1, imagecolorallocate($canvas, 255, 255, 255));
        }

        $points = [];
        foreach (BrandPalette::MARK as [$px, $py]) {
            $points[] = (int) round((32 + ($px - 32) * $scale) * $big / 64);
            $points[] = (int) round((32 + ($py - 32) * $scale) * $big / 64);
        }
        imagefilledpolygon($canvas, $points, imagecolorallocate($canvas, ...$this->rgb($color)));

        $icon = $this->transparentCanvas($size);
        imagecopyresampled($icon, $canvas, 0, 0, 0, 0, $size, $size, $big, $big);

        ob_start();
        imagepng($icon, null, 9);

        return (string) ob_get_clean();
    }

    /** Un `.ico` con un único PNG dentro, el formato que admiten los navegadores actuales. */
    private function ico(string $png, int $size): string
    {
        return pack('vvv', 0, 1, 1)
            .pack('CCCCvvVV', $size, $size, 0, 0, 1, 32, strlen($png), 6 + 16)
            .$png;
    }

    private function transparentCanvas(int $size): GdImage
    {
        $image = imagecreatetruecolor($size, $size);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));

        return $image;
    }

    /** @return array{int, int, int} */
    private function rgb(string $hex): array
    {
        return array_map('hexdec', str_split(ltrim($hex, '#'), 2));
    }
}
