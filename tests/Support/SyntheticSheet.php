<?php

namespace Tests\Support;

use App\Services\Omr\OmrLayout;
use GdImage;

/**
 * Draws synthetic OMR answer sheets straight from the shared layout geometry,
 * so the parser tests do not depend on the PDF renderer.
 */
final class SyntheticSheet
{
    /**
     * @param  array<int, string|array<int, string>|null>  $answers  question number => letter, letters, or null
     */
    public static function png(?string $code, array $answers, int $questionCount = 20, int $optionCount = 4, int $width = 1000): string
    {
        $image = self::draw($code, $answers, $questionCount, $optionCount, $width);

        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }

    /**
     * @param  array<int, string|array<int, string>|null>  $answers
     */
    public static function draw(?string $code, array $answers, int $questionCount = 20, int $optionCount = 4, int $width = 1000): GdImage
    {
        $scale = $width / OmrLayout::PAGE_WIDTH;
        $height = (int) round(OmrLayout::PAGE_HEIGHT * $scale);

        $image = imagecreatetruecolor($width, $height);
        $white = imagecolorallocate($image, 255, 255, 255);
        imagefilledrectangle($image, 0, 0, $width - 1, $height - 1, $white);
        $ink = imagecolorallocate($image, 15, 15, 15);

        $frame = OmrLayout::FRAME_OUTER;
        $thickness = max(1, (int) round(OmrLayout::FRAME_THICKNESS * $scale));

        imagefilledrectangle(
            $image,
            (int) round($frame['x0'] * $scale),
            (int) round($frame['y0'] * $scale),
            (int) round($frame['x1'] * $scale),
            (int) round($frame['y0'] * $scale) + $thickness - 1,
            $ink,
        );
        imagefilledrectangle(
            $image,
            (int) round($frame['x0'] * $scale),
            (int) round($frame['y1'] * $scale) - $thickness + 1,
            (int) round($frame['x1'] * $scale),
            (int) round($frame['y1'] * $scale),
            $ink,
        );
        imagefilledrectangle(
            $image,
            (int) round($frame['x0'] * $scale),
            (int) round($frame['y0'] * $scale),
            (int) round($frame['x0'] * $scale) + $thickness - 1,
            (int) round($frame['y1'] * $scale),
            $ink,
        );
        imagefilledrectangle(
            $image,
            (int) round($frame['x1'] * $scale) - $thickness + 1,
            (int) round($frame['y0'] * $scale),
            (int) round($frame['x1'] * $scale),
            (int) round($frame['y1'] * $scale),
            $ink,
        );

        if ($code !== null) {
            $digits = str_split(str_pad($code, OmrLayout::CODE_DIGITS, '0', STR_PAD_LEFT));
        } else {
            $digits = [];
        }

        $codeThickness = max(1, (int) round(0.25 * $scale));
        $codeRadius = OmrLayout::CODE_RADIUS * $scale * 0.95;
        $codeOuter = OmrLayout::CODE_RADIUS * $scale;
        imagesetthickness($image, $codeThickness);

        foreach (OmrLayout::codeBubbles() as $position => $column) {
            foreach ($column as $digit => $centre) {
                $cx = (int) round($centre['x'] * $scale);
                $cy = (int) round($centre['y'] * $scale);
                $r = (int) round($codeOuter);

                imageellipse($image, $cx, $cy, $r * 2, $r * 2, $ink);

                if (($digits[$position] ?? null) === (string) $digit) {
                    imagefilledellipse($image, $cx, $cy, (int) round($codeRadius * 2), (int) round($codeRadius * 2), $ink);
                }
            }
        }

        $radius = OmrLayout::BUBBLE_RADIUS * $scale * 0.95;
        $outer = OmrLayout::BUBBLE_RADIUS * $scale;
        imagesetthickness($image, max(1, (int) round(0.3 * $scale)));

        foreach (OmrLayout::questions($questionCount, $optionCount) as $question) {
            $answer = $answers[$question['number']] ?? null;

            foreach ($question['options'] as $letter => $centre) {
                $cx = (int) round($centre['x'] * $scale);
                $cy = (int) round($centre['y'] * $scale);
                $r = (int) round($outer);

                imageellipse($image, $cx, $cy, $r * 2, $r * 2, $ink);

                if ($answer === null || ! in_array($letter, (array) $answer, true)) {
                    continue;
                }

                imagefilledellipse($image, $cx, $cy, (int) round($radius * 2), (int) round($radius * 2), $ink);
            }
        }

        return $image;
    }
}
