<?php

namespace Database\Seeders;

use App\Models\Assessment;
use App\Models\Attendance;
use App\Models\Commune;
use App\Models\District;
use App\Models\Grade;
use App\Models\LessonPlan;
use App\Models\Province;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Models\Village;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Import Cambodia Locations
        |--------------------------------------------------------------------------
        */

        $this->command->call('locations:import');

        /*
        |--------------------------------------------------------------------------
        | Administrator
        |--------------------------------------------------------------------------
        */

        $admin = User::create([
            'name' => 'Administrator',
            'email' => 'admin@tsms.test',
            'password' => 'password',
            'role' => 'admin',
        ]);

        /*
        |--------------------------------------------------------------------------
        | Subjects
        |--------------------------------------------------------------------------
        */

        $subjects = collect([
            ['MATH', 'Mathematics', 'គណិតវិទ្យា'],
            ['KHM', 'Khmer Language', 'ភាសាខ្មែរ'],
            ['SCI', 'Science', 'វិទ្យាសាស្ត្រ'],
            ['SOC', 'Social Studies', 'សិក្សាសង្គម'],
            ['ENG', 'English', 'ភាសាអង់គ្លេស'],
            ['PE', 'Physical Education', 'អប់រំកាយ'],
            ['ICT', 'Information Communication Technology', 'បច្ចេកវិទ្យាព័ត៌មាន និងគមនាគមន៍'],
        ])->map(fn ($subject) => Subject::create([
            'code' => $subject[0],
            'name' => $subject[1],
            'name_km' => $subject[2],
        ]));

        /*
        |--------------------------------------------------------------------------
        | Teachers
        |--------------------------------------------------------------------------
        */

        $teacherData = [
            ['ចាន់ សុភា', 'sophea@tsms.test', 'T-001'],
            ['កែវ វណ្ណៈ', 'vannak@tsms.test', 'T-002'],
            ['មាស ស្រីលាក់', 'sreyleak@tsms.test', 'T-003'],
        ];

        $teachers = collect($teacherData)->map(function ($teacher, $i) {
            $user = User::create([
                'name' => $teacher[0],
                'email' => $teacher[1],
                'password' => 'password',
                'role' => 'teacher',
            ]);

            return $user->teacher()->create([
                'staff_id' => $teacher[2],
                'phone' => '012 345 ' . (100 + $i),
            ]);
        });

        /*
        |--------------------------------------------------------------------------
        | Classes
        |--------------------------------------------------------------------------
        */

        $classes = collect([
            ['ថ្នាក់ទី៥ ក', '5', 'បន្ទប់ 5A'],
            ['ថ្នាក់ទី៥ ខ', '5', 'បន្ទប់ 5B'],
            ['ថ្នាក់ទី៦ ក', '6', 'បន្ទប់ 6A'],
            ['ថ្នាក់ទី៦ ខ', '6', 'បន្ទប់ 6B'],
            ['ថ្នាក់ទី៦ គ', '6', 'បន្ទប់ 6C'],
        ])->map(fn ($class) => SchoolClass::create([
            'name' => $class[0],
            'grade_level' => $class[1],
            'academic_year' => '2025-2026',
            'room' => $class[2],
        ]));

        /*
        |--------------------------------------------------------------------------
        | Teacher Class and Subject Assignment
        |--------------------------------------------------------------------------
        */

        $assign = [
            [0, 0, 0],
            [0, 1, 1],
            [0, 2, 0],
            [1, 1, 2],
            [1, 3, 1],
            [1, 4, 2],
            [2, 0, 4],
            [2, 2, 4],
            [2, 3, 6],
            [2, 4, 5],
        ];

        foreach ($assign as [$teacherIndex, $classIndex, $subjectIndex]) {
            $classes[$classIndex]->teachers()->attach(
                $teachers[$teacherIndex]->id,
                [
                    'subject_id' => $subjects[$subjectIndex]->id,
                ]
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Khmer Students - 150 Students
        |--------------------------------------------------------------------------
        */

        $lastNames = [
            'សុខ', 'ជា', 'ហេង', 'លឹម', 'ពេជ្រ',
            'ងួន', 'លី', 'ឃុន', 'សេង', 'ទូច',
            'សៅ', 'វង្ស', 'គឹម', 'អ៊ុក', 'យឹម',
        ];

        $maleNames = [
            'ដារ៉ា', 'វិបុល', 'រិទ្ធី', 'សុវណ្ណ', 'ចន្ទធូ',
            'សម្បត្តិ', 'វិសាល', 'មករា', 'ប៊ុនធឿន', 'ពិសី',
        ];

        $femaleNames = [
            'ស្រីមុំ', 'ចន្ទារី', 'សុខា', 'ចន្ទ្រា', 'សុភី',
            'ដាវី', 'ស្រីនាង', 'កញ្ញា', 'វណ្ណី', 'ម៉ាលី',
        ];

        /*
        |--------------------------------------------------------------------------
        | Generate Unique Natural Khmer Names
        |--------------------------------------------------------------------------
        */

        $maleStudents = collect();

        foreach ($lastNames as $lastName) {
            foreach ($maleNames as $firstName) {
                $maleStudents->push([
                    'first_name_km' => $firstName,
                    'last_name_km' => $lastName,
                    'gender' => 'male',
                ]);
            }
        }

        $femaleStudents = collect();

        foreach ($lastNames as $lastName) {
            foreach ($femaleNames as $firstName) {
                $femaleStudents->push([
                    'first_name_km' => $firstName,
                    'last_name_km' => $lastName,
                    'gender' => 'female',
                ]);
            }
        }

        $studentNames = $maleStudents
            ->shuffle()
            ->take(75)
            ->merge(
                $femaleStudents
                    ->shuffle()
                    ->take(75)
            )
            ->shuffle()
            ->values();

        /*
        |--------------------------------------------------------------------------
        | Load Cambodia Location Data
        |--------------------------------------------------------------------------
        */

        $villages = Village::all();

        if ($villages->isEmpty()) {
            throw new \Exception(
                'No village data found. Please check locations:import.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Create 150 Students
        |--------------------------------------------------------------------------
        */

        $students = collect();

        foreach ($studentNames as $i => $studentName) {
            /*
            |--------------------------------------------------------------------------
            | Get Location Hierarchy
            |--------------------------------------------------------------------------
            */

            $village = $villages->random();

            $commune = Commune::find($village->commune_code);

            if (!$commune) {
                throw new \Exception(
                    'Commune not found for village code: ' . $village->code
                );
            }

            $district = District::find($commune->district_code);

            if (!$district) {
                throw new \Exception(
                    'District not found for commune code: ' . $commune->code
                );
            }

            $province = Province::find($district->province_code);

            if (!$province) {
                throw new \Exception(
                    'Province not found for district code: ' . $district->code
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Create Student
            |--------------------------------------------------------------------------
            */

            $student = Student::create([
                'student_id' => sprintf('KH-2025-%03d', $i + 1),

                'first_name_en' => null,
                'last_name_en' => null,
                'first_name_km' => $studentName['first_name_km'],
                'last_name_km' => $studentName['last_name_km'],

                'gender' => $studentName['gender'],

                'date_of_birth' => now()
                    ->subYears(10 + ($i % 3))
                    ->subDays($i * 7)
                    ->toDateString(),

                'phone' => '0' . rand(10, 99) . rand(1000000, 9999999),

                /*
                |--------------------------------------------------------------------------
                | Cambodia Location Codes
                |--------------------------------------------------------------------------
                */

                'province_code' => $province->code,
                'district_code' => $district->code,
                'commune_code' => $commune->code,
                'village_code' => $village->code,

                'address' => 'អាសយដ្ឋានសិស្ស',

                'guardian_name' => 'ឪពុកម្តាយរបស់ ' .
                    $studentName['last_name_km'] . ' ' .
                    $studentName['first_name_km'],

                'guardian_phone' => '0' . rand(10, 99) . rand(1000000, 9999999),

                'enrollment_date' => '2025-10-01',
                'status' => 'active',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Assign Student to Class
            |--------------------------------------------------------------------------
            */

            $student->classes()->attach(
                $classes[$i % count($classes)]->id
            );

            $students->push($student);
        }

        /*
        |--------------------------------------------------------------------------
        | Attendance
        |--------------------------------------------------------------------------
        */

        foreach ($classes as $class) {
            foreach (range(0, 4) as $day) {
                foreach ($class->students as $student) {
                    Attendance::create([
                        'class_id' => $class->id,
                        'student_id' => $student->id,
                        'date' => today()->subDays($day),
                        'status' => collect([
                            'present',
                            'present',
                            'present',
                            'present',
                            'late',
                            'absent',
                            'excused',
                        ])->random(),
                        'recorded_by' => $admin->id,
                    ]);
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Assessments, Grades and Lesson Plans
        |--------------------------------------------------------------------------
        */

        foreach ($assign as [$teacherIndex, $classIndex, $subjectIndex]) {
            $assessment = Assessment::create([
                'class_id' => $classes[$classIndex]->id,
                'subject_id' => $subjects[$subjectIndex]->id,
                'teacher_id' => $teachers[$teacherIndex]->id,
                'title' => $subjects[$subjectIndex]->name . ' Monthly Test',
                'type' => 'test',
                'assessment_date' => today()->subDays(3),
                'max_score' => 100,
            ]);

            foreach ($classes[$classIndex]->students as $student) {
                Grade::create([
                    'assessment_id' => $assessment->id,
                    'student_id' => $student->id,
                    'score' => rand(45, 98),
                ]);
            }

            LessonPlan::create([
                'teacher_id' => $teachers[$teacherIndex]->id,
                'class_id' => $classes[$classIndex]->id,
                'subject_id' => $subjects[$subjectIndex]->id,
                'school_name' => 'សាលាបឋមសិក្សារាជធានីភ្នំពេញ',
                'title' => $subjects[$subjectIndex]->name_km . ': មេរៀនទី៤',
                'lesson_date' => today()->addDays($teacherIndex + 1),
                'duration_minutes' => 45,

                'objectives' =>
                    "សិស្សអាចពន្យល់ពីគំនិតសំខាន់នៃមេរៀន។\n" .
                    "សិស្សអាចអនុវត្តលំហាត់បាន។",

                'materials' =>
                    'សៀវភៅសិក្សា ក្តារខៀន និងសម្ភារៈសិក្សា',

                'teaching_activities' =>
                    "១. សកម្មភាពកម្តៅសាច់ដុំ (៥ នាទី)\n" .
                    "២. ពន្យល់មេរៀនថ្មី (២០ នាទី)\n" .
                    "៣. អនុវត្តជាក្រុម (១៥ នាទី)\n" .
                    "៤. សង្ខេបមេរៀន (៥ នាទី)",

                'student_activities' =>
                    'ពិភាក្សាជាក្រុម ឆ្លើយសំណួរ និងអនុវត្តលំហាត់',

                'assessment_methods' =>
                    'សំណួរផ្ទាល់មាត់ និងលំហាត់ខ្លី',

                'homework' =>
                    'ធ្វើលំហាត់នៅក្នុងសៀវភៅកិច្ចការ',
            ]);
        }
    }
}
