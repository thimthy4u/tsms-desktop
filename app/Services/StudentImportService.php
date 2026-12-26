<?php

namespace App\Services;

use App\Models\ImportHistory;
use App\Models\SchoolClass;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as XlDate;

class StudentImportService
{
    /*
     * These are the column headings in the Excel/CSV file.
     */
    public const HEADINGS = [
        'student_id',
        'first_name_en',
        'last_name_en',
        'first_name_km',
        'last_name_km',
        'gender',
        'date_of_birth',
        'phone',
        'address',
        'guardian_name',
        'guardian_phone',
        'class',
        'enrollment_date',
        'status',
    ];

    /*
     * Example row used when downloading the import template.
     */
    public static function templateRows(): array
    {
        return [
            [
                'KH-2026-001',
                'Dara',
                'Sok',
                'ដារ៉ា',
                'សុខ',
                'male',
                '2012-05-14',
                '012345678',
                'Phnom Penh',
                'Sok Vanna',
                '098765432',
                'Grade 6A',
                '2025-11-01',
                'active',
            ],
        ];
    }

    /*
     * Read the uploaded file and validate every row.
     *
     * Returns valid rows and invalid rows for preview.
     */
    public function preview(UploadedFile $file): array
    {
        $sheets = Excel::toArray(
            new class implements ToArray, WithHeadingRow
            {
                public function array(array $array): void
                {
                    // Excel::toArray() returns the parsed rows.
                }
            },
            $file
        );

        $raw = $sheets[0] ?? [];

        /*
         * Get the latest available classes.
         */
        $classes = SchoolClass::orderByDesc('academic_year')
            ->get()
            ->unique('name')
            ->keyBy(
                fn ($class) => mb_strtolower(trim($class->name))
            );

        /*
         * Existing student IDs.
         */
        $existing = Student::pluck('student_id')
            ->mapWithKeys(
                fn ($studentId) => [
                    mb_strtolower(trim($studentId)) => true,
                ]
            )
            ->all();

        $seen = [];
        $valid = [];
        $invalid = [];

        foreach ($raw as $i => $row) {
            /*
             * Excel row number.
             * Row 1 contains the headings.
             */
            $line = $i + 2;

            /*
             * Clean string values.
             */
            $row = array_map(
                fn ($value) => is_string($value)
                    ? trim($value)
                    : $value,
                $row
            );

            /*
             * Skip completely empty rows.
             */
            if (
                ! array_filter(
                    $row,
                    fn ($value) => $value !== null && $value !== ''
                )
            ) {
                continue;
            }

            /*
             * Convert the Excel row to student data.
             */
            $data = [
                'student_id' => isset($row['student_id'])
                    ? trim((string) $row['student_id'])
                    : null,

                'first_name_en' => $row['first_name_en']
                    ?? null,

                'last_name_en' => $row['last_name_en']
                    ?? null,

                'first_name_km' => $row['first_name_km']
                    ?? null,

                'last_name_km' => $row['last_name_km']
                    ?? null,

                'gender' => isset($row['gender'])
                    ? mb_strtolower(trim((string) $row['gender']))
                    : null,

                'date_of_birth' => $this->date(
                    $row['date_of_birth'] ?? null
                ),

                'phone' => isset($row['phone'])
                    ? (string) $row['phone']
                    : null,

                'address' => $row['address']
                    ?? null,

                'guardian_name' => $row['guardian_name']
                    ?? null,

                'guardian_phone' => isset(
                    $row['guardian_phone']
                )
                    ? (string) $row['guardian_phone']
                    : null,

                /*
                 * Class is only used during the import process.
                 * It is not a column in the students table.
                 */
                'class' => $row['class']
                    ?? null,

                'enrollment_date' => $this->date(
                    $row['enrollment_date'] ?? null
                ),

                'status' => mb_strtolower(
                    trim((string) ($row['status'] ?? 'active'))
                ) ?: 'active',
            ];

            /*
             * Validate the student data.
             *
             * At least one Khmer or English name should be provided.
             */
            $validator = Validator::make(
                $data,
                [
                    'student_id' => [
                        'required',
                        'string',
                        'max:30',
                    ],

                    'first_name_en' => [
                        'nullable',
                        'string',
                        'max:100',
                    ],

                    'last_name_en' => [
                        'nullable',
                        'string',
                        'max:100',
                    ],

                    'first_name_km' => [
                        'nullable',
                        'string',
                        'max:100',
                    ],

                    'last_name_km' => [
                        'nullable',
                        'string',
                        'max:100',
                    ],

                    'gender' => [
                        'required',
                        'in:male,female',
                    ],

                    'date_of_birth' => [
                        'nullable',
                        'date',
                    ],

                    'enrollment_date' => [
                        'nullable',
                        'date',
                    ],

                    'status' => [
                        'required',
                        'in:active,inactive,graduated,transferred',
                    ],
                ]
            );

            $errors = $validator->errors()->all();

            /*
             * A student must have at least one name.
             */
            $hasName =
                filled($data['first_name_en'])
                || filled($data['last_name_en'])
                || filled($data['first_name_km'])
                || filled($data['last_name_km']);

            if (! $hasName) {
                $errors[] =
                    'At least one student name is required.';
            }

            /*
             * Check for duplicate Student ID in the database
             * and inside the uploaded file.
             */
            if ($data['student_id']) {
                $studentIdKey = mb_strtolower(
                    trim($data['student_id'])
                );

                if (isset($existing[$studentIdKey])) {
                    $errors[] =
                        "Student ID {$data['student_id']} already exists in the system.";
                }

                if (isset($seen[$studentIdKey])) {
                    $errors[] =
                        "Student ID {$data['student_id']} is duplicated (also on row {$seen[$studentIdKey]}).";
                }

                $seen[$studentIdKey] ??= $line;
            }

            /*
             * Check that the class exists.
             */
            if ($data['class']) {
                $classKey = mb_strtolower(
                    trim((string) $data['class'])
                );

                if (! $classes->has($classKey)) {
                    $errors[] =
                        "Class \"{$data['class']}\" was not found.";
                }
            }

            $entry = [
                'row' => $line,
                'data' => $data,
            ];

            if ($errors) {
                $invalid[] = $entry + [
                    'errors' => $errors,
                ];
            } else {
                $valid[] = $entry;
            }
        }

        return [
            'valid' => $valid,
            'invalid' => $invalid,
            'filename' => $file->getClientOriginalName(),
        ];
    }

    /*
     * Import previously validated rows.
     */
    public function commit(
        array $preview,
        int $userId
    ): ImportHistory {
        return DB::transaction(
            function () use ($preview, $userId) {
                $classes = SchoolClass::orderByDesc(
                    'academic_year'
                )
                    ->get()
                    ->unique('name')
                    ->keyBy(
                        fn ($class) => mb_strtolower(
                            trim($class->name)
                        )
                    );

                $count = 0;

                foreach ($preview['valid'] as $entry) {
                    $data = $entry['data'];

                    /*
                     * Save the class name before removing it
                     * from the student data.
                     */
                    $className = $data['class'] ?? null;

                    unset($data['class']);

                    /*
                     * Create the student.
                     */
                    $student = Student::create($data);

                    /*
                     * Attach the student to the selected class.
                     */
                    if ($className) {
                        $classKey = mb_strtolower(
                            trim((string) $className)
                        );

                        if ($classes->has($classKey)) {
                            $student->classes()->attach(
                                $classes[$classKey]->id
                            );
                        }
                    }

                    $count++;
                }

                /*
                 * Save import history.
                 */
                return ImportHistory::create([
                    'user_id' => $userId,
                    'filename' => $preview['filename'],
                    'total_rows' => $count
                        + count($preview['invalid']),
                    'imported_rows' => $count,
                    'failed_rows' => count(
                        $preview['invalid']
                    ),
                    'errors' => collect(
                        $preview['invalid']
                    )
                        ->map(
                            fn ($entry) => [
                                'row' => $entry['row'],
                                'errors' => $entry['errors'],
                            ]
                        )
                        ->values()
                        ->all(),
                ]);
            }
        );
    }

    /*
     * Convert Excel dates and normal date strings to Y-m-d.
     */
    private function date($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            if (is_numeric($value)) {
                return Carbon::instance(
                    XlDate::excelToDateTimeObject($value)
                )->format('Y-m-d');
            }

            return Carbon::parse($value)
                ->format('Y-m-d');
        } catch (\Throwable) {
            /*
             * Return the invalid value so Laravel's
             * date validation rule can report the error.
             */
            return (string) $value;
        }
    }
}
