<?php

namespace App\Services\Omr;

use GdImage;
use RuntimeException;

/**
 * Reads a scanned or photographed OMR answer sheet.
 *
 * The printed border of the sheet gives the parser its four corners, so it can
 * undo rotation and perspective with a homography. The printed bubble outlines
 * then tell the parser which way is up, and every bubble is sampled at the
 * exact position the layout class says was printed.
 */
class OmrParser
{
    private const MAX_WIDTH = 900;

    private const RING_SAMPLES = 12;

    private const RING_MIN_SCORE = 0.22;

    /**
     * @return array{code: ?string, answers: array<int, ?string>, flags: array<string, string>, confidence: float, orientation: int}
     */
    public function parse(string $path, int $questionCount, int $optionCount): array
    {
        $blob = @file_get_contents($path);

        if ($blob === false) {
            throw new RuntimeException('The scan file could not be read.');
        }

        $info = @getimagesizefromstring($blob);

        if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw new RuntimeException('Unsupported image type. Use JPG, PNG or WebP.');
        }

        $source = @imagecreatefromstring($blob);

        if (! $source instanceof GdImage) {
            throw new RuntimeException('The scan image could not be decoded.');
        }

        if (! imageistruecolor($source)) {
            imagepalettetotruecolor($source);
        }

        [$width, $height, $image] = $this->normalise($source);

        [$luminance, $threshold] = $this->luminance($image, $width, $height);

        $located = $this->locateByFrame($luminance, $width, $height, $threshold, $questionCount, $optionCount);

        if ($located === null) {
            throw new RuntimeException('Could not find the sheet border. Print the answer sheets again with this version and scan the whole page.');
        }

        $bubbleRadius = max(1.2, OmrLayout::BUBBLE_RADIUS * $located['scale'] * 0.5);
        $codeRadius = max(1.0, OmrLayout::CODE_RADIUS * $located['scale'] * 0.5);
        $homography = $located['homography'];

        $layout = OmrLayout::questions($questionCount, $optionCount);

        $questionScores = [];
        $codeScores = [];
        $allScores = [];

        foreach ($layout as $question) {
            foreach ($question['options'] as $letter => $position) {
                [$u, $v] = $this->mapPoint($homography, $position['x'], $position['y']);
                $score = $this->darkness($luminance, $width, $height, $u, $v, $bubbleRadius, $threshold);
                $questionScores[$question['number']][$letter] = $score;
                $allScores[] = $score;
            }
        }

        foreach (OmrLayout::codeBubbles() as $position => $digits) {
            foreach ($digits as $digit => $centre) {
                [$u, $v] = $this->mapPoint($homography, $centre['x'], $centre['y']);
                $score = $this->darkness($luminance, $width, $height, $u, $v, $codeRadius, $threshold);
                $codeScores[$position][$digit] = $score;
                $allScores[] = $score;
            }
        }

        $cutoff = $this->bubbleCutoff($allScores);

        $answers = [];
        $flags = [];
        $gaps = [];

        foreach ($layout as $question) {
            $number = $question['number'];
            $scores = $questionScores[$number];

            $marked = [];

            foreach ($scores as $letter => $score) {
                if ($score >= $cutoff) {
                    $marked[] = $letter;
                }
            }

            if ($marked === []) {
                $answers[$number] = null;

                continue;
            }

            $sorted = $scores;
            arsort($sorted);
            $bestLetter = array_key_first($sorted);
            $values = array_values($sorted);
            $top = $values[0];
            $second = $values[1] ?? 0.0;

            if (count($marked) > 1) {
                $answers[$number] = $bestLetter;
                $flags[(string) $number] = 'multiple';
                $gaps[] = 0.0;

                continue;
            }

            $answers[$number] = $marked[0];
            $gaps[] = max(0.0, $top - $second);
        }

        $code = $this->readCode($codeScores, $cutoff, $flags);

        $confidence = $gaps === [] ? 0.0 : round(array_sum($gaps) / count($gaps), 3);

        return [
            'code' => $code,
            'answers' => $answers,
            'flags' => $flags,
            'confidence' => $confidence,
            'orientation' => $located['shift'],
        ];
    }

    /**
     * @return array{0: int, 1: int, 2: GdImage}
     */
    private function normalise(GdImage $source): array
    {
        $width = imagesx($source);
        $height = imagesy($source);

        if ($width <= self::MAX_WIDTH) {
            return [$width, $height, $source];
        }

        $scaledWidth = self::MAX_WIDTH;
        $scaledHeight = max(1, (int) round($height * $scaledWidth / $width));
        $scaled = imagescale($source, $scaledWidth, $scaledHeight);

        if ($scaled === false) {
            throw new RuntimeException('The scan image could not be resized.');
        }

        return [$scaledWidth, $scaledHeight, $scaled];
    }

    /**
     * @return array{0: string, 1: int} packed luminance bytes and the Otsu threshold
     */
    private function luminance(GdImage $image, int $width, int $height): array
    {
        $total = $width * $height;
        $luminance = str_repeat("\0", $total);
        $histogram = array_fill(0, 256, 0);
        $index = 0;

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($image, $x, $y);
                $value = ((($rgb >> 16) & 0xFF) * 77 + (($rgb >> 8) & 0xFF) * 150 + ($rgb & 0xFF) * 29) >> 8;
                $luminance[$index++] = chr($value);
                $histogram[$value]++;
            }
        }

        return [$luminance, $this->otsu($histogram, $total)];
    }

    private function otsu(array $histogram, int $total): int
    {
        $sumAll = 0;

        foreach ($histogram as $value => $count) {
            $sumAll += $value * $count;
        }

        $weightBelow = 0;
        $sumBelow = 0;
        $maxVariance = -1.0;
        $threshold = 127;

        for ($t = 0; $t < 256; $t++) {
            $weightBelow += $histogram[$t];

            if ($weightBelow === 0) {
                continue;
            }

            $weightAbove = $total - $weightBelow;

            if ($weightAbove === 0) {
                break;
            }

            $sumBelow += $t * $histogram[$t];
            $meanBelow = $sumBelow / $weightBelow;
            $meanAbove = ($sumAll - $sumBelow) / $weightAbove;
            $variance = $weightBelow * $weightAbove * ($meanBelow - $meanAbove) ** 2;

            if ($variance > $maxVariance) {
                $maxVariance = $variance;
                $threshold = $t;
            }
        }

        return $threshold;
    }

    /**
     * Find the printed border and work out which corner is the top-left one.
     *
     * @return array{homography: array<int, float>, shift: int, scale: float}|null
     */
    private function locateByFrame(string $luminance, int $width, int $height, int $threshold, int $questionCount, int $optionCount): ?array
    {
        $corners = $this->findFrame($luminance, $width, $height, $threshold, 0);

        if ($corners === null) {
            $mask = $this->dilate($this->darkMask($luminance, $width * $height, $threshold), $width, $height);
            $corners = $this->findFrame($luminance, $width, $height, $threshold, 1, $mask);
        }

        if ($corners === null) {
            return null;
        }

        $sheetCorners = OmrLayout::frameCorners();
        $best = null;
        $bestScore = 0.0;

        for ($shift = 0; $shift < 4; $shift++) {
            $destination = [];

            for ($i = 0; $i < 4; $i++) {
                $destination[] = $corners[($i + $shift) % 4];
            }

            try {
                $homography = $this->homography($sheetCorners, $destination);
            } catch (RuntimeException) {
                continue;
            }

            $scale = $this->pixelsPerMm($homography);

            if ($scale <= 0.0) {
                continue;
            }

            $score = $this->ringScore($homography, $scale, $luminance, $width, $height, $threshold, $questionCount, $optionCount);

            if ($score > $bestScore) {
                $bestScore = $score;
                $best = ['homography' => $homography, 'shift' => $shift, 'scale' => $scale];
            }
        }

        if ($best === null || $bestScore < self::RING_MIN_SCORE) {
            return null;
        }

        return $best;
    }

    /**
     * @return string dark pixel mask ("\1" for dark)
     */
    private function darkMask(string $luminance, int $total, int $threshold): string
    {
        $mask = str_repeat("\0", $total);

        for ($i = 0; $i < $total; $i++) {
            if (ord($luminance[$i]) <= $threshold) {
                $mask[$i] = "\1";
            }
        }

        return $mask;
    }

    /**
     * Grow the dark mask by one pixel so a blurred or broken border still closes.
     */
    private function dilate(string $mask, int $width, int $height): string
    {
        $grown = $mask;

        for ($y = 0; $y < $height; $y++) {
            $row = $y * $width;

            for ($x = 0; $x < $width; $x++) {
                $index = $row + $x;

                if ($mask[$index] === "\1") {
                    continue;
                }

                $dark = ($x > 0 && $mask[$index - 1] === "\1")
                    || ($x < $width - 1 && $mask[$index + 1] === "\1")
                    || ($y > 0 && $mask[$index - $width] === "\1")
                    || ($y < $height - 1 && $mask[$index + $width] === "\1");

                if ($dark) {
                    $grown[$index] = "\1";
                }
            }
        }

        return $grown;
    }

    /**
     * The border is the largest thin component that spans most of the page.
     *
     * @return array<int, array{0: int, 1: int}>|null clockwise corners
     */
    private function findFrame(string $luminance, int $width, int $height, int $threshold, int $inset, ?string $mask = null): ?array
    {
        $total = $width * $height;
        $mask ??= $this->darkMask($luminance, $total, $threshold);

        $minWidth = (int) round($width * 0.45);
        $minHeight = (int) round($height * 0.45);
        $best = null;
        $bestBox = 0;

        for ($start = 0; $start < $total; $start++) {
            if ($mask[$start] !== "\1") {
                continue;
            }

            $stack = [$start];
            $mask[$start] = "\0";
            $area = 0;
            $minX = $width;
            $maxX = -1;
            $minY = $height;
            $maxY = -1;
            $topLeft = $bottomRight = $topRight = $bottomLeft = [0, 0];
            $topLeftSum = PHP_INT_MAX;
            $bottomRightSum = -PHP_INT_MAX;
            $topRightDiff = -PHP_INT_MAX;
            $bottomLeftDiff = PHP_INT_MAX;

            while ($stack !== []) {
                $index = array_pop($stack);
                $y = intdiv($index, $width);
                $x = $index - $y * $width;

                $area++;

                if ($x < $minX) {
                    $minX = $x;
                }
                if ($x > $maxX) {
                    $maxX = $x;
                }
                if ($y < $minY) {
                    $minY = $y;
                }
                if ($y > $maxY) {
                    $maxY = $y;
                }

                $sum = $x + $y;
                $diff = $x - $y;

                if ($sum < $topLeftSum) {
                    $topLeftSum = $sum;
                    $topLeft = [$x, $y];
                }
                if ($sum > $bottomRightSum) {
                    $bottomRightSum = $sum;
                    $bottomRight = [$x, $y];
                }
                if ($diff > $topRightDiff) {
                    $topRightDiff = $diff;
                    $topRight = [$x, $y];
                }
                if ($diff < $bottomLeftDiff) {
                    $bottomLeftDiff = $diff;
                    $bottomLeft = [$x, $y];
                }

                if ($x > 0) {
                    $neighbour = $index - 1;
                    if ($mask[$neighbour] === "\1") {
                        $mask[$neighbour] = "\0";
                        $stack[] = $neighbour;
                    }
                }
                if ($x < $width - 1) {
                    $neighbour = $index + 1;
                    if ($mask[$neighbour] === "\1") {
                        $mask[$neighbour] = "\0";
                        $stack[] = $neighbour;
                    }
                }
                if ($y > 0) {
                    $neighbour = $index - $width;
                    if ($mask[$neighbour] === "\1") {
                        $mask[$neighbour] = "\0";
                        $stack[] = $neighbour;
                    }
                }
                if ($y < $height - 1) {
                    $neighbour = $index + $width;
                    if ($mask[$neighbour] === "\1") {
                        $mask[$neighbour] = "\0";
                        $stack[] = $neighbour;
                    }
                }
            }

            $boxWidth = $maxX - $minX + 1;
            $boxHeight = $maxY - $minY + 1;

            if ($boxWidth < $minWidth || $boxHeight < $minHeight) {
                continue;
            }

            $box = $boxWidth * $boxHeight;
            $fill = $area / $box;

            // A border is mostly empty inside; a shadow or dark background is not.
            if ($fill > 0.25) {
                continue;
            }

            $thickness = $area / max(1, 2 * ($boxWidth + $boxHeight));

            if ($thickness > 0.03 * min($boxWidth, $boxHeight)) {
                continue;
            }

            if ($box > $bestBox) {
                $bestBox = $box;
                $best = [$topLeft, $topRight, $bottomRight, $bottomLeft];
            }
        }

        if ($best === null) {
            return null;
        }

        if ($inset > 0) {
            $best = [
                [$best[0][0] + $inset, $best[0][1] + $inset],
                [$best[1][0] - $inset, $best[1][1] + $inset],
                [$best[2][0] - $inset, $best[2][1] - $inset],
                [$best[3][0] + $inset, $best[3][1] - $inset],
            ];
        }

        return $best;
    }

    /**
     * How much of the printed bubble outlines line up with the layout.
     *
     * @param  array<int, float>  $homography
     */
    private function ringScore(array $homography, float $scale, string $luminance, int $width, int $height, int $threshold, int $questionCount, int $optionCount): float
    {
        $positions = [];

        foreach (OmrLayout::codeBubbles() as $digits) {
            foreach ($digits as $centre) {
                $positions[] = [$centre['x'], $centre['y'], OmrLayout::CODE_RADIUS - 0.125];
            }
        }

        foreach (OmrLayout::questions($questionCount, $optionCount) as $question) {
            foreach ($question['options'] as $centre) {
                $positions[] = [$centre['x'], $centre['y'], OmrLayout::BUBBLE_RADIUS - 0.15];
            }
        }

        $hits = 0;
        $total = 0;

        foreach ($positions as [$x, $y, $radius]) {
            [$u, $v] = $this->mapPoint($homography, $x, $y);
            $r = $radius * $scale;

            for ($k = 0; $k < self::RING_SAMPLES; $k++) {
                $angle = $k * 2 * M_PI / self::RING_SAMPLES;
                $px = (int) round($u + cos($angle) * $r);
                $py = (int) round($v + sin($angle) * $r);

                $total++;

                if ($this->darkNear($luminance, $width, $height, $px, $py, $threshold, 1)) {
                    $hits++;
                }
            }
        }

        return $total === 0 ? 0.0 : $hits / $total;
    }

    private function darkNear(string $luminance, int $width, int $height, int $x, int $y, int $threshold, int $radius): bool
    {
        for ($dy = -$radius; $dy <= $radius; $dy++) {
            $yy = $y + $dy;

            if ($yy < 0 || $yy >= $height) {
                continue;
            }

            for ($dx = -$radius; $dx <= $radius; $dx++) {
                $xx = $x + $dx;

                if ($xx < 0 || $xx >= $width) {
                    continue;
                }

                if (ord($luminance[$yy * $width + $xx]) <= $threshold) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Solve the homography that maps sheet millimetres to image pixels.
     *
     * @param  array<int, array{0: float, 1: float}>  $source
     * @param  array<int, array{0: float, 1: float}>  $destination
     * @return array<int, float>
     */
    private function homography(array $source, array $destination): array
    {
        $matrix = [];
        $vector = [];

        for ($i = 0; $i < 4; $i++) {
            [$x, $y] = $source[$i];
            [$u, $v] = $destination[$i];

            $matrix[] = [$x, $y, 1.0, 0.0, 0.0, 0.0, -$x * $u, -$y * $u];
            $vector[] = $u;
            $matrix[] = [0.0, 0.0, 0.0, $x, $y, 1.0, -$x * $v, -$y * $v];
            $vector[] = $v;
        }

        $solution = $this->solve($matrix, $vector);

        return [...$solution, 1.0];
    }

    /**
     * Gaussian elimination with partial pivoting.
     *
     * @param  array<int, array<int, float>>  $matrix
     * @param  array<int, float>  $vector
     * @return array<int, float>
     */
    private function solve(array $matrix, array $vector): array
    {
        $size = count($vector);

        for ($column = 0; $column < $size; $column++) {
            $pivot = $column;

            for ($row = $column + 1; $row < $size; $row++) {
                if (abs($matrix[$row][$column]) > abs($matrix[$pivot][$column])) {
                    $pivot = $row;
                }
            }

            if (abs($matrix[$pivot][$column]) < 1e-12) {
                throw new RuntimeException('The sheet corners are too close together.');
            }

            if ($pivot !== $column) {
                [$matrix[$column], $matrix[$pivot]] = [$matrix[$pivot], $matrix[$column]];
                [$vector[$column], $vector[$pivot]] = [$vector[$pivot], $vector[$column]];
            }

            $divisor = $matrix[$column][$column];

            for ($c = $column; $c < $size; $c++) {
                $matrix[$column][$c] /= $divisor;
            }

            $vector[$column] /= $divisor;

            for ($row = 0; $row < $size; $row++) {
                if ($row === $column) {
                    continue;
                }

                $factor = $matrix[$row][$column];

                if (abs($factor) < 1e-15) {
                    continue;
                }

                for ($c = $column; $c < $size; $c++) {
                    $matrix[$row][$c] -= $factor * $matrix[$column][$c];
                }

                $vector[$row] -= $factor * $vector[$column];
            }
        }

        return $vector;
    }

    /**
     * @param  array<int, float>  $homography
     * @return array{0: float, 1: float}
     */
    private function mapPoint(array $homography, float $x, float $y): array
    {
        $denominator = $homography[6] * $x + $homography[7] * $y + $homography[8];

        if (abs($denominator) < 1e-12) {
            return [0.0, 0.0];
        }

        return [
            ($homography[0] * $x + $homography[1] * $y + $homography[2]) / $denominator,
            ($homography[3] * $x + $homography[4] * $y + $homography[5]) / $denominator,
        ];
    }

    /**
     * @param  array<int, float>  $homography
     */
    private function pixelsPerMm(array $homography): float
    {
        $corners = OmrLayout::frameCorners();
        $topLeft = $this->mapPoint($homography, $corners[0][0], $corners[0][1]);
        $topRight = $this->mapPoint($homography, $corners[1][0], $corners[1][1]);
        $bottomLeft = $this->mapPoint($homography, $corners[3][0], $corners[3][1]);

        $horizontal = sqrt(($topRight[0] - $topLeft[0]) ** 2 + ($topRight[1] - $topLeft[1]) ** 2);
        $vertical = sqrt(($bottomLeft[0] - $topLeft[0]) ** 2 + ($bottomLeft[1] - $topLeft[1]) ** 2);

        $widthMm = $corners[1][0] - $corners[0][0];
        $heightMm = $corners[3][1] - $corners[0][1];

        return ($horizontal / $widthMm + $vertical / $heightMm) / 2.0;
    }

    /**
     * Fraction of dark pixels inside a small disk around the point.
     */
    private function darkness(string $luminance, int $width, int $height, float $centreX, float $centreY, float $radius, int $threshold): float
    {
        $r = max(1.0, $radius);
        $minX = max(0, (int) floor($centreX - $r));
        $maxX = min($width - 1, (int) ceil($centreX + $r));
        $minY = max(0, (int) floor($centreY - $r));
        $maxY = min($height - 1, (int) ceil($centreY + $r));

        if ($maxX < $minX || $maxY < $minY) {
            return 0.0;
        }

        $r2 = $r * $r;
        $count = 0;
        $dark = 0;

        for ($y = $minY; $y <= $maxY; $y++) {
            $offset = $y * $width;

            for ($x = $minX; $x <= $maxX; $x++) {
                $dx = $x - $centreX;
                $dy = $y - $centreY;

                if ($dx * $dx + $dy * $dy > $r2) {
                    continue;
                }

                $count++;

                if (ord($luminance[$offset + $x]) <= $threshold) {
                    $dark++;
                }
            }
        }

        return $count === 0 ? 0.0 : $dark / $count;
    }

    /**
     * Find the fill threshold that best separates empty and filled bubbles.
     *
     * @param  array<int, float>  $scores
     */
    private function bubbleCutoff(array $scores): float
    {
        if ($scores === []) {
            return 0.35;
        }

        $bins = array_fill(0, 101, 0);
        $total = count($scores);

        foreach ($scores as $score) {
            $bins[(int) round(max(0.0, min(1.0, $score)) * 100)]++;
        }

        $sumAll = 0.0;

        foreach ($bins as $value => $count) {
            $sumAll += $value * $count;
        }

        $weightBelow = 0;
        $sumBelow = 0.0;
        $maxVariance = -1.0;
        $cutoff = 35;

        for ($t = 0; $t <= 100; $t++) {
            $weightBelow += $bins[$t];

            if ($weightBelow === 0) {
                continue;
            }

            $weightAbove = $total - $weightBelow;

            if ($weightAbove === 0) {
                break;
            }

            $sumBelow += $t * $bins[$t];
            $meanBelow = $sumBelow / $weightBelow;
            $meanAbove = ($sumAll - $sumBelow) / $weightAbove;
            $variance = $weightBelow * $weightAbove * ($meanBelow - $meanAbove) ** 2;

            if ($variance > $maxVariance) {
                $maxVariance = $variance;
                $cutoff = $t;
            }
        }

        return max(30, min(75, $cutoff)) / 100.0;
    }

    /**
     * @param  array<int, array<int, float>>  $codeScores
     * @param  array<string, string>  $flags
     */
    private function readCode(array $codeScores, float $cutoff, array &$flags): ?string
    {
        ksort($codeScores);

        $code = '';

        foreach ($codeScores as $digits) {
            $marked = [];

            foreach ($digits as $digit => $score) {
                if ($score >= $cutoff) {
                    $marked[$digit] = $score;
                }
            }

            if ($marked === []) {
                $flags['code'] = 'missing';

                return null;
            }

            arsort($marked);

            if (count($marked) > 1) {
                $flags['code'] = 'ambiguous';
            }

            $code .= (string) array_key_first($marked);
        }

        return str_pad($code, OmrLayout::CODE_DIGITS, '0', STR_PAD_LEFT);
    }
}
