<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\HtmlString;

class Khmer
{
    private const MONTHS = ['មករា', 'កុម្ភៈ', 'មីនា', 'មេសា', 'ឧសភា', 'មិថុនា', 'កក្កដា', 'សីហា', 'កញ្ញា', 'តុលា', 'វិច្ឆិកា', 'ធ្នូ'];

    public static function digits(int|string|null $value): string
    {
        return strtr((string) $value, ['0' => '០', '1' => '១', '2' => '២', '3' => '៣', '4' => '៤', '5' => '៥', '6' => '៦', '7' => '៧', '8' => '៨', '9' => '៩']);
    }

    /** ថ្ងៃទី១២ ខែវិច្ឆិកា ឆ្នាំ២០២៦ */
    public static function date(CarbonInterface $date): string
    {
        return 'ថ្ងៃទី'.self::digits($date->day).' ខែ'.self::MONTHS[$date->month - 1].' ឆ្នាំ'.self::digits($date->year);
    }

    /** Plain text with line breaks. Lines starting with "- " become bold-dash list items. */
    public static function format(?string $text): HtmlString
    {
        $out = '';
        foreach (preg_split('/\r\n|\r|\n/', (string) $text) as $line) {
            $line = rtrim($line);
            if ($line === '') {
                $out .= '<div class="gap"></div>';
            } elseif (preg_match('/^\s*[-•]\s+(.*)$/u', $line, $m)) {
                $out .= '<div class="dash"><b>–</b> '.e($m[1]).'</div>';
            } else {
                $out .= '<div>'.e($line).'</div>';
            }
        }

        return new HtmlString($out);
    }

    /** One bullet per non-empty line (plain text). */
    public static function bullets(?string $text): HtmlString
    {
        $items = collect(preg_split('/\r\n|\r|\n/', (string) $text))
            ->map(fn ($l) => trim(preg_replace('/^\s*[-•]\s*/u', '', $l)))->filter()->values();

        return new HtmlString($items->isEmpty() ? '' : '<ul>'.$items->map(fn ($i) => '<li>'.e($i).'</li>')->implode('').'</ul>');
    }

    /** Non-empty lines of a text as an array. */
    public static function items(?string $text): array
    {
        return collect(preg_split('/\r\n|\r|\n/', (string) $text))
            ->map(fn ($l) => trim(preg_replace('/^\s*[-•]\s*/u', '', $l)))->filter()->values()->all();
    }

    /** Editor HTML (sanitised) or, for older plans, plain text. */
    public static function rich(?string $value, bool $bullets = false): HtmlString
    {
        if (! filled($value)) {
            return new HtmlString('');
        }
        if ($value !== strip_tags($value)) {
            return new HtmlString('<div class="rich">'.(Html::clean($value) ?? '').'</div>');
        }
        $legacy = $bullets ? self::bullets($value) : self::format($value);

        return new HtmlString('<div class="rich">'.$legacy->toHtml().'</div>');
    }
}
