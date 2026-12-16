<?php

namespace App\Modules\Matrimony\Database\seeders;

/**
 * Flat cartoon portraits for demo data, drawn locally with GD (no real faces, no external service).
 * Drawn at 2x and scaled down for smooth edges.
 */
class DemoAvatar
{
    private const SKIN = [[241, 194, 160], [224, 172, 135], [198, 145, 108], [176, 124, 90], [232, 184, 148]];

    private const HAIR = [[35, 25, 22], [52, 36, 28], [24, 20, 20], [70, 45, 30]];

    private const CLOTH = [[231, 12, 42], [37, 99, 235], [16, 150, 120], [124, 58, 237], [217, 119, 6], [15, 118, 110], [190, 24, 93]];

    private const SCARF = [[190, 24, 93], [30, 64, 175], [5, 122, 85], [109, 40, 217], [180, 83, 9], [100, 116, 139]];

    private const BG = [[255, 237, 213], [224, 242, 254], [220, 252, 231], [243, 232, 255], [254, 226, 226], [254, 249, 195]];

    /**
     * @param  string  $style  'short' | 'beard' (male); 'hijab' | 'long' | 'bun' (female)
     * @param  string  $format  'png' | 'jpg' | 'webp'
     */
    public static function render(string $gender, string $style, int $seed, string $path, string $format = 'png'): void
    {
        $S = 2;
        $W = 600 * $S;
        $H = 750 * $S;
        $im = imagecreatetruecolor($W, $H);
        imagealphablending($im, true);
        $c = fn (array $rgb, int $alpha = 0) => imagecolorallocatealpha($im, $rgb[0], $rgb[1], $rgb[2], $alpha);
        $pick = fn (array $list, int $k = 0) => $list[($seed + $k) % count($list)];
        $shade = fn (array $rgb, float $f) => array_map(fn ($v) => (int) max(0, min(255, $v * $f)), $rgb);

        $bg = $pick(self::BG);
        $skin = $pick(self::SKIN, 1);
        $hair = $pick(self::HAIR, 2);
        $cloth = $pick(self::CLOTH, 3);
        $scarf = $pick(self::SCARF, 4);

        // Background with soft circles
        imagefilledrectangle($im, 0, 0, $W, $H, $c($bg));
        imagefilledellipse($im, (int) ($W * 0.82), (int) ($H * 0.16), 420 * $S, 420 * $S, $c($shade($bg, 1.04), 40));
        imagefilledellipse($im, (int) ($W * 0.12), (int) ($H * 0.62), 300 * $S, 300 * $S, $c($shade($bg, 0.95), 70));

        $cx = $W / 2;
        $faceY = 330 * $S;
        $faceW = 230 * $S;
        $faceH = 270 * $S;

        // Long hair falls behind the shoulders
        if ($style === 'long') {
            imagefilledellipse($im, $cx, $faceY + 60 * $S, 330 * $S, 420 * $S, $c($hair));
            imagefilledrectangle($im, $cx - 165 * $S, $faceY + 40 * $S, $cx + 165 * $S, $faceY + 300 * $S, $c($hair));
        }
        // Hijab: drape around head down to the chest
        if ($style === 'hijab') {
            imagefilledellipse($im, $cx, $faceY + 10 * $S, 330 * $S, 360 * $S, $c($scarf));
            imagefilledellipse($im, $cx, $faceY + 260 * $S, 420 * $S, 340 * $S, $c($scarf));
        }

        // Body and clothing
        imagefilledellipse($im, $cx, $H + 40 * $S, 560 * $S, 560 * $S, $c($cloth));
        if ($gender === 'male') {
            // collar
            imagefilledpolygon($im, [$cx - 70 * $S, $H - 230 * $S, $cx, $H - 150 * $S, $cx - 20 * $S, $H - 245 * $S], $c([255, 255, 255]));
            imagefilledpolygon($im, [$cx + 70 * $S, $H - 230 * $S, $cx, $H - 150 * $S, $cx + 20 * $S, $H - 245 * $S], $c([255, 255, 255]));
        }
        if ($style === 'hijab') {
            imagefilledellipse($im, $cx, $faceY + 250 * $S, 400 * $S, 300 * $S, $c($scarf));
        }

        // Neck
        if ($style !== 'hijab') {
            imagefilledrectangle($im, $cx - 45 * $S, $faceY + 90 * $S, $cx + 45 * $S, $H - 215 * $S, $c($shade($skin, 0.9)));
            imagefilledellipse($im, $cx, $H - 225 * $S, 90 * $S, 50 * $S, $c($shade($skin, 0.9)));
        }

        // Ears (not under a hijab)
        if ($style !== 'hijab') {
            imagefilledellipse($im, $cx - $faceW / 2, $faceY + 15 * $S, 50 * $S, 70 * $S, $c($shade($skin, 0.95)));
            imagefilledellipse($im, $cx + $faceW / 2, $faceY + 15 * $S, 50 * $S, 70 * $S, $c($shade($skin, 0.95)));
        }

        // Face
        imagefilledellipse($im, $cx, $faceY, $faceW, $faceH, $c($skin));

        // Hair on top
        if ($style === 'short' || $style === 'beard') {
            imagefilledellipse($im, $cx, $faceY - 95 * $S, 250 * $S, 130 * $S, $c($hair));
            imagefilledellipse($im, $cx - 95 * $S, $faceY - 45 * $S, 60 * $S, 110 * $S, $c($hair));
            imagefilledellipse($im, $cx + 95 * $S, $faceY - 45 * $S, 60 * $S, 110 * $S, $c($hair));
            imagefilledellipse($im, $cx + 30 * $S, $faceY - 70 * $S, 170 * $S, 60 * $S, $c($hair)); // side fringe
        } elseif ($style === 'long' || $style === 'bun') {
            imagefilledellipse($im, $cx, $faceY - 90 * $S, 260 * $S, 140 * $S, $c($hair));
            imagefilledellipse($im, $cx - 105 * $S, $faceY - 20 * $S, 60 * $S, 170 * $S, $c($hair));
            imagefilledellipse($im, $cx + 105 * $S, $faceY - 20 * $S, 60 * $S, 170 * $S, $c($hair));
            if ($style === 'bun') {
                imagefilledellipse($im, $cx, $faceY - 175 * $S, 120 * $S, 100 * $S, $c($hair));
            }
        } elseif ($style === 'hijab') {
            // inner band framing the face
            imagesetthickness($im, 14 * $S);
            imagearc($im, $cx, $faceY + 5 * $S, $faceW + 18 * $S, $faceH + 18 * $S, 180, 360, $c($shade($scarf, 0.8)));
            imagesetthickness($im, 1);
        }

        // Beard
        if ($style === 'beard') {
            imagefilledellipse($im, $cx, $faceY + 70 * $S, 236 * $S, 190 * $S, $c($hair));       // jaw
            imagefilledellipse($im, $cx, $faceY + 5 * $S, 232 * $S, 190 * $S, $c($skin));        // cheeks above the beard line
            imagefilledellipse($im, $cx, $faceY + 60 * $S, 100 * $S, 26 * $S, $c($hair));        // moustache
        }

        // Eyebrows
        imagesetthickness($im, 9 * $S);
        $brow = $c($shade($hair, 1.1));
        imagearc($im, $cx - 50 * $S, $faceY - 30 * $S, 60 * $S, 24 * $S, 200, 340, $brow);
        imagearc($im, $cx + 50 * $S, $faceY - 30 * $S, 60 * $S, 24 * $S, 200, 340, $brow);

        // Eyes
        foreach ([-1, 1] as $side) {
            $ex = $cx + $side * 50 * $S;
            imagefilledellipse($im, $ex, $faceY, 34 * $S, 38 * $S, $c([255, 255, 255]));
            imagefilledellipse($im, $ex, $faceY + 3 * $S, 22 * $S, 26 * $S, $c([45, 30, 25]));
            imagefilledellipse($im, $ex + 5 * $S, $faceY - 3 * $S, 8 * $S, 8 * $S, $c([255, 255, 255]));
            if ($gender === 'female') { // lashes
                imagesetthickness($im, 4 * $S);
                imageline($im, $ex + $side * 14 * $S, $faceY - 14 * $S, $ex + $side * 24 * $S, $faceY - 24 * $S, $c([30, 20, 20]));
            }
        }

        // Nose
        imagesetthickness($im, 5 * $S);
        imagearc($im, $cx, $faceY + 40 * $S, 30 * $S, 20 * $S, 20, 160, $c($shade($skin, 0.8)));

        // Smile
        imagesetthickness($im, 7 * $S);
        $lip = $gender === 'female' ? [196, 72, 92] : ($style === 'beard' ? [235, 200, 180] : $shade($skin, 0.6));
        imagearc($im, $cx, $faceY + 68 * $S, 80 * $S, 44 * $S, 15, 165, $c($lip));
        imagesetthickness($im, 1);

        // Cheeks
        imagefilledellipse($im, $cx - 78 * $S, $faceY + 45 * $S, 44 * $S, 26 * $S, $c([244, 114, 128], 95));
        imagefilledellipse($im, $cx + 78 * $S, $faceY + 45 * $S, 44 * $S, 26 * $S, $c([244, 114, 128], 95));

        $out = imagecreatetruecolor(600, 750);
        imagecopyresampled($out, $im, 0, 0, 0, 0, 600, 750, $W, $H);
        imagedestroy($im);

        match ($format) {
            'jpg', 'jpeg' => imagejpeg($out, $path, 88),
            'webp' => imagewebp($out, $path, 85),
            default => imagepng($out, $path),
        };
        imagedestroy($out);
    }

    public static function styleFor(string $gender, string $religion, int $n): string
    {
        if ($gender === 'male') {
            return $n % 3 === 0 ? 'beard' : 'short';
        }
        if ($religion === 'Islam' && $n % 2 === 1) {
            return 'hijab';
        }

        return $n % 4 === 0 ? 'bun' : 'long';
    }
}
