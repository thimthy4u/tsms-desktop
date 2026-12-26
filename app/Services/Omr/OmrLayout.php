<?php

namespace App\Services\Omr;

use InvalidArgumentException;

/**
 * Shared geometry of the printed OMR answer sheet.
 *
 * All coordinates are millimetres from the top-left corner of an A4 portrait
 * page. The PDF blade template positions every printed element with these
 * numbers and the scanner parser samples the same positions, so the bubbles
 * the parser reads are always the bubbles that were printed.
 */
final class OmrLayout
{
    public const PAGE_WIDTH = 210.0;

    public const PAGE_HEIGHT = 297.0;

    /**
     * Thin rectangular border around the sheet. Its four corners are what the
     * scanner uses to undo rotation and perspective, so it replaces the old
     * black corner squares and orientation dot.
     */
    public const FRAME_OUTER = ['x0' => 10.0, 'y0' => 10.0, 'x1' => 200.0, 'y1' => 287.0];

    public const FRAME_THICKNESS = 0.5;

    public const CODE_DIGITS = 5;

    public const CODE_X0 = 156.0;

    public const CODE_DX = 6.6;

    public const CODE_Y0 = 63.0;

    public const CODE_DY = 3.0;

    /** Outer radius of a printed code bubble (2.1mm content + 0.25mm border each side). */
    public const CODE_RADIUS = 1.3;

    public const CODE_BOX = ['left' => 146.0, 'top' => 57.5, 'width' => 43.0, 'height' => 35.0];

    public const MAX_QUESTIONS = 100;

    public const QUESTION_COLUMNS = 4;

    public const QUESTION_X0 = 20.0;

    public const QUESTION_COLUMN_WIDTH = 42.5;

    public const QUESTION_Y0 = 105.0;

    public const QUESTION_DY = 5.4;

    /** Offset from the column's left edge to the centre of option A. */
    public const QUESTION_NUMBER_WIDTH = 7.0;

    public const OPTION_DX = 4.8;

    /** Outer radius of a printed answer bubble (2.8mm content + 0.3mm border each side). */
    public const BUBBLE_RADIUS = 1.7;

    public const OPTION_LETTERS = ['A', 'B', 'C', 'D', 'E'];

    /**
     * Bubble centres for every question, keyed by question number.
     *
     * @return array<int, array{number: int, options: array<string, array{x: float, y: float}>}>
     */
    public static function questions(int $count, int $optionCount): array
    {
        if ($count < 0 || $count > self::MAX_QUESTIONS) {
            throw new InvalidArgumentException('The question count must be between 0 and '.self::MAX_QUESTIONS.'.');
        }

        if ($optionCount < 2 || $optionCount > count(self::OPTION_LETTERS)) {
            throw new InvalidArgumentException('Unsupported option count.');
        }

        if ($count === 0) {
            return [];
        }

        $rowsPerColumn = (int) ceil($count / self::QUESTION_COLUMNS);
        $letters = array_slice(self::OPTION_LETTERS, 0, $optionCount);
        $questions = [];

        for ($index = 0; $index < $count; $index++) {
            $column = intdiv($index, $rowsPerColumn);
            $row = $index % $rowsPerColumn;

            $xBase = self::QUESTION_X0 + $column * self::QUESTION_COLUMN_WIDTH + self::QUESTION_NUMBER_WIDTH;
            $y = self::QUESTION_Y0 + $row * self::QUESTION_DY;

            $options = [];

            foreach ($letters as $position => $letter) {
                $options[$letter] = [
                    'x' => $xBase + $position * self::OPTION_DX,
                    'y' => $y,
                ];
            }

            $questions[] = [
                'number' => $index + 1,
                'options' => $options,
            ];
        }

        return $questions;
    }

    /**
     * Bubble centres of the five digit sheet-code grid.
     *
     * @return array<int, array<int, array{x: float, y: float}>> digit position => digit => centre
     */
    public static function codeBubbles(): array
    {
        $grid = [];

        for ($position = 0; $position < self::CODE_DIGITS; $position++) {
            $x = self::CODE_X0 + $position * self::CODE_DX;

            for ($digit = 0; $digit <= 9; $digit++) {
                $grid[$position][$digit] = [
                    'x' => $x,
                    'y' => self::CODE_Y0 + $digit * self::CODE_DY,
                ];
            }
        }

        return $grid;
    }

    /**
     * The four corners of the printed border, clockwise from the top-left.
     *
     * @return array<int, array{0: float, 1: float}>
     */
    public static function frameCorners(): array
    {
        $frame = self::FRAME_OUTER;

        return [
            [$frame['x0'], $frame['y0']],
            [$frame['x1'], $frame['y0']],
            [$frame['x1'], $frame['y1']],
            [$frame['x0'], $frame['y1']],
        ];
    }
}
