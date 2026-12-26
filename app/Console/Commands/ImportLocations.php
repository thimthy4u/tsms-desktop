<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportLocations extends Command
{
    protected $signature = 'locations:import {--path= : Folder with province.ts, district.ts, commune.ts and village.ts (default: database/data)}';

    protected $description = 'Import or update provinces, districts, communes and villages (safe to run again: rows are updated by code)';

    public function handle(): int
    {
        $dir = rtrim($this->option('path') ?: database_path('data'), '/\\');

        // file, table, parent column, JSON key of the parent code
        $sets = [
            ['province.ts', 'provinces', null, null],
            ['district.ts', 'districts', 'province_code', 'provinceCode'],
            ['commune.ts', 'communes', 'district_code', 'districtCode'],
            ['village.ts', 'villages', 'commune_code', 'communeCode'],
        ];

        foreach ($sets as [$file, $table, $parentColumn, $parentKey]) {
            $path = "{$dir}/{$file}";
            if (! is_file($path)) {
                $this->error("Missing file: {$path}");

                return self::FAILURE;
            }

            $rows = array_map(function ($r) use ($parentColumn, $parentKey) {
                $row = ['code' => (string) $r['code']];
                if ($parentColumn) {
                    $row[$parentColumn] = (string) $r[$parentKey];
                }

                return $row + ['name_km' => $r['nameKm'] ?? null, 'name_en' => $r['nameEn'] ?? null];
            }, $this->read($path));

            $update = array_values(array_diff(array_keys($rows[0]), ['code']));
            DB::transaction(function () use ($rows, $table, $update) {
                foreach (array_chunk($rows, 1000) as $chunk) {
                    DB::table($table)->upsert($chunk, ['code'], $update);
                }
            });
            $this->info(sprintf('%-10s %d rows', $table, count($rows)));
        }

        return self::SUCCESS;
    }

    /** The .ts files are `export const x = [ ... ];` with JSON inside the brackets. */
    private function read(string $path): array
    {
        $text = file_get_contents($path);
        $start = strpos($text, '[');
        $end = strrpos($text, ']');
        $data = ($start === false || $end === false) ? null : json_decode(substr($text, $start, $end - $start + 1), true);
        if (! is_array($data) || $data === []) {
            throw new \RuntimeException("Cannot read data from {$path}");
        }

        return $data;
    }
}
