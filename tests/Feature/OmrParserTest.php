<?php

namespace Tests\Feature;

use App\Services\Omr\OmrLayout;
use App\Services\Omr\OmrParser;
use GdImage;
use RuntimeException;
use Tests\Support\SyntheticSheet;
use Tests\TestCase;

class OmrParserTest extends TestCase
{
    /** @var array<int, string> */
    private array $tempFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }

        parent::tearDown();
    }

    public function test_it_reads_the_sheet_code_and_answers(): void
    {
        $key = $this->key();
        $answers = $key;
        $answers[5] = 'D';
        $answers[10] = null;
        $answers[12] = ['B', 'C'];

        $result = (new OmrParser)->parse($this->pngFile(SyntheticSheet::png('00042', $answers)), 20, 4);

        $this->assertSame('00042', $result['code']);
        $this->assertSame($key[1], $result['answers'][1]);
        $this->assertSame('D', $result['answers'][5]);
        $this->assertNull($result['answers'][10]);
        $this->assertContains($result['answers'][12], ['B', 'C']);
        $this->assertSame('multiple', $result['flags'][12]);
        $this->assertSame(0, $result['orientation']);
        $this->assertGreaterThan(0.8, $result['confidence']);
    }

    public function test_it_reads_rotated_sheets_in_every_orientation(): void
    {
        $key = $this->key();
        $image = SyntheticSheet::draw('00007', $key);
        $white = imagecolorallocate($image, 255, 255, 255);

        foreach ([90, 180, 270] as $angle) {
            $rotated = imagerotate($image, $angle, $white);
            $result = (new OmrParser)->parse($this->imageFile($rotated), 20, 4);

            $this->assertSame('00007', $result['code'], "code after {$angle} degrees");
            $this->assertSame($key, $result['answers'], "answers after {$angle} degrees");
            $this->assertSame([], $result['flags'], "flags after {$angle} degrees");
        }
    }

    public function test_it_reads_small_jpeg_scans(): void
    {
        $key = $this->key();
        $image = SyntheticSheet::draw('00013', $key, 20, 4, 760);

        ob_start();
        imagejpeg($image, null, 65);
        $bytes = (string) ob_get_clean();

        $result = (new OmrParser)->parse($this->writeFile('jpg', $bytes), 20, 4);

        $this->assertSame('00013', $result['code']);
        $this->assertSame($key, $result['answers']);
    }

    public function test_a_sheet_with_two_filled_code_digits_is_flagged(): void
    {
        $image = SyntheticSheet::draw('00042', $this->key());
        $scale = imagesx($image) / OmrLayout::PAGE_WIDTH;
        $ink = imagecolorallocate($image, 15, 15, 15);
        $extra = OmrLayout::codeBubbles()[0][5];
        $radius = (int) round(OmrLayout::CODE_RADIUS * $scale * 0.95);

        imagefilledellipse(
            $image,
            (int) round($extra['x'] * $scale),
            (int) round($extra['y'] * $scale),
            $radius * 2,
            $radius * 2,
            $ink,
        );

        $result = (new OmrParser)->parse($this->imageFile($image), 20, 4);

        $this->assertSame('ambiguous', $result['flags']['code']);
        $this->assertSame(5, strlen((string) $result['code']));
    }

    public function test_a_blank_sheet_has_no_code_and_no_answers(): void
    {
        $result = (new OmrParser)->parse($this->pngFile(SyntheticSheet::png(null, [])), 20, 4);

        $this->assertNull($result['code']);
        $this->assertSame('missing', $result['flags']['code']);
        $this->assertCount(20, $result['answers']);
        $this->assertSame([], array_filter($result['answers'], fn ($answer) => $answer !== null));
        $this->assertSame(0.0, $result['confidence']);
    }

    public function test_it_rejects_images_without_the_sheet_border(): void
    {
        $image = imagecreatetruecolor(300, 300);
        $white = imagecolorallocate($image, 255, 255, 255);
        imagefilledrectangle($image, 0, 0, 299, 299, $white);

        $path = $this->imageFile($image);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('sheet border');

        (new OmrParser)->parse($path, 20, 4);
    }

    public function test_it_rejects_files_that_are_not_images(): void
    {
        $path = $this->writeFile('png', 'this is not an image');

        $this->expectException(RuntimeException::class);

        (new OmrParser)->parse($path, 20, 4);
    }

    /**
     * @return array<int, string>
     */
    private function key(int $count = 20): array
    {
        $letters = ['A', 'B', 'C', 'D'];
        $key = [];

        for ($number = 1; $number <= $count; $number++) {
            $key[$number] = $letters[($number - 1) % 4];
        }

        return $key;
    }

    private function pngFile(string $bytes): string
    {
        return $this->writeFile('png', $bytes);
    }

    private function imageFile(GdImage $image): string
    {
        ob_start();
        imagepng($image);

        return $this->writeFile('png', (string) ob_get_clean());
    }

    private function writeFile(string $extension, string $bytes): string
    {
        $path = tempnam(sys_get_temp_dir(), 'omr').'.'.$extension;
        file_put_contents($path, $bytes);
        $this->tempFiles[] = $path;

        return $path;
    }
}
