<?php

namespace App\Http\Requests;

use App\Models\Commune;
use App\Models\District;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Village;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user) {
            return false;
        }

        $student = $this->route('student');

        if ($student instanceof Student) {
            return $user->canEditStudent($student);
        }

        return $student === null && $user->isAdmin();
    }

    public function rules(): array
    {
        $id = $this->route('student')?->id;

        return [
            'student_id' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('students', 'student_id')->ignore($id),
            ],

            'first_name_en' => 'nullable|string|max:100',
            'last_name_en' => 'nullable|string|max:100',

            'first_name_km' => 'nullable|string|max:100',
            'last_name_km' => 'nullable|string|max:100',

            'gender' => 'required|in:male,female',
            'date_of_birth' => 'nullable|date|before:today',
            'phone' => 'nullable|string|max:30',

            'address' => 'nullable|string|max:255',

            'province_code' => 'nullable|exists:provinces,code',
            'district_code' => 'nullable|exists:districts,code',
            'commune_code' => 'nullable|exists:communes,code',
            'village_code' => 'nullable|exists:villages,code',

            'guardian_name' => 'nullable|string|max:255',
            'guardian_phone' => 'nullable|string|max:30',

            'enrollment_date' => 'nullable|date',

            'status' => [
                'required',
                'in:active,inactive,graduated,transferred',
            ],

            'class_id' => 'nullable|exists:classes,id',
            'avatar' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
            'remove_avatar' => 'nullable|boolean',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $districtCode = $this->input('district_code');
            $communeCode = $this->input('commune_code');
            $villageCode = $this->input('village_code');

            if (
                $districtCode &&
                $this->input('province_code') !==
                    District::whereKey($districtCode)
                        ->value('province_code')
            ) {
                $validator->errors()->add(
                    'district_code',
                    'This district does not belong to the selected province.'
                );
            }

            if (
                $communeCode &&
                $districtCode !==
                    Commune::whereKey($communeCode)
                        ->value('district_code')
            ) {
                $validator->errors()->add(
                    'commune_code',
                    'This commune does not belong to the selected district.'
                );
            }

            if (
                $villageCode &&
                $communeCode !==
                    Village::whereKey($villageCode)
                        ->value('commune_code')
            ) {
                $validator->errors()->add(
                    'village_code',
                    'This village does not belong to the selected commune.'
                );
            }

            if (
                $this->filled('class_id') &&
                $this->user() &&
                ! $this->user()->isAdmin() &&
                ! SchoolClass::visibleTo($this->user())
                    ->whereKey($this->input('class_id'))
                    ->exists()
            ) {
                $validator->errors()->add(
                    'class_id',
                    'You do not have permission to assign students to this class.'
                );
            }
        });
    }
}
