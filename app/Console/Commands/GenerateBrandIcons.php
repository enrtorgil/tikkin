<?php

namespace App\Console\Commands;

use App\Support\BrandPalette;
use GdImage;
use Illuminate\Console\Command;

/**
 * Los iconos de `public/` son el respaldo del favicon SVG en línea: navegadores antiguos,
 * marcadores y la pantalla de inicio de iOS. Salen de la paleta por defecto y de la marca,
 * así que se regeneran con este comando en vez de editarse a mano.
 */
class GenerateBrandIcons extends Command
{
    protected $signature = 'brand:icons {--path= : Carpeta de salida (por defecto, public/)}';

    protected $description = 'Regenera favicon.svg, favicon.ico y apple-touch-icon.png desde la paleta por defecto y la marca';

    /** Se dibuja a este múltiplo del tamaño final y se reduce: así salen los bordes suavizados. */
    private const SUPERSAMPLING = 4;

    public function handle(): int
    {
        $dir = rtrim($this->option('path') ?: public_path(), '/\\');
        $shades = BrandPalette::shades(BrandPalette::DEFAULT);

        $files = [
            'favicon.svg' => BrandPalette::faviconSvg(BrandPalette::DEFAULT)."\n",
            // iOS recorta las esquinas por su cuenta y pinta de negro lo transparente: va a sangre.
            'apple-touch-icon.png' => $this->png($shades, 180, rounded: false),
            'favicon.ico' => $this->ico($this->png($shades, 32, rounded: true), 32),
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

    /** @param  array<string, string>  $shades */
    private function png(array $shades, int $size, bool $rounded): string
    {
        $big = $size * self::SUPERSAMPLING;
        $scale = $big / 64;
        $radius = $rounded ? 14 * $scale : 0.0;

        // Degradado en diagonal, como el SVG: el color solo depende de x + y.
        [$from, $to] = [$this->rgb($shades['400']), $this->rgb($shades['700'])];
        $steps = 2 * $big - 1;
        $ramp = [];
        for ($i = 0; $i < $steps; $i++) {
            $ramp[] = $this->mix($from, $to, $i / ($steps - 1));
        }

        $canvas = $this->transparentCanvas($big);

        for ($y = 0; $y < $big; $y++) {
            for ($x = 0; $x < $big; $x++) {
                if ($this->insideRoundedSquare($x + 0.5, $y + 0.5, $big, $radius)) {
                    imagesetpixel($canvas, $x, $y, $ramp[$x + $y]);
                }
            }
        }

        $points = [];
        foreach (BrandPalette::MARK as [$px, $py]) {
            $points[] = (int) round($px * $scale);
            $points[] = (int) round($py * $scale);
        }
        imagefilledpolygon($canvas, $points, imagecolorallocate($canvas, 255, 255, 255));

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

    private function insideRoundedSquare(float $x, float $y, int $size, float $radius): bool
    {
        $dx = max($radius - $x, 0, $x - ($size - $radius));
        $dy = max($radius - $y, 0, $y - ($size - $radius));

        return $dx * $dx + $dy * $dy <= $radius * $radius;
    }

    /** @return array{int, int, int} */
    private function rgb(string $hex): array
    {
        return array_map('hexdec', str_split(ltrim($hex, '#'), 2));
    }

    /**
     * @param  array{int, int, int}  $from
     * @param  array{int, int, int}  $to
     */
    private function mix(array $from, array $to, float $t): int
    {
        $channel = fn (int $i): int => (int) round($from[$i] + ($to[$i] - $from[$i]) * $t);

        return ($channel(0) << 16) | ($channel(1) << 8) | $channel(2);
    }
}
