<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    public function store(Request $request)
    {
        $teacher = auth('teacher')->user();

        abort_unless($teacher, 403);

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],

            'lrn' => [
                'required',
                'digits:12',
                'unique:students,lrn',
                'unique:users,lrn',
            ],

            'password' => ['required', 'string', 'min:8'],

            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'gender' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],

            'class_id' => [
                'required',
                'integer',
                Rule::exists('classes', 'id')
                    ->where('teacher_id', $teacher->id),
            ],
        ]);

        DB::transaction(function () use ($validated) {
            Student::create([
                'lrn' => $validated['lrn'],
                'first_name' => $validated['first_name'],
                'middle_name' => $validated['middle_name'] ?? null,
                'last_name' => $validated['last_name'],
                'date_of_birth' => $validated['date_of_birth'] ?? null,
                'gender' => $validated['gender'] ?? null,
                'address' => $validated['address'] ?? null,
                'class_id' => $validated['class_id'],
            ]);

            $fullName = trim(
                $validated['first_name'] . ' ' .
                ($validated['middle_name'] ?? '') . ' ' .
                $validated['last_name']
            );

            User::create([
                'name' => $fullName,
                'lrn' => $validated['lrn'],
                'role' => 'student',
                'password' => $validated['password'],
                'password_changed_at' => null,
            ]);
        });

        return redirect()
            ->route('teacher.class-settings')
            ->with('success', 'Student enrolled successfully!');
    }

    /**
     * Update a student's information and linked login account.
     */
    public function update(Request $request, $studentId)
    {
        $teacher = auth('teacher')->user();
        abort_unless($teacher, 403);

        // Find the student only if they belong to one of this teacher's classes.
        $student = Student::whereKey($studentId)
            ->whereIn('class_id', $teacher->classes()->pluck('id'))
            ->firstOrFail();

        // Find the student's linked login account (may not exist for older records).
        $user = User::where('lrn', $student->lrn)
            ->where('role', 'student')
            ->first();

        $lrnRules = [
            'required',
            'digits:12',
            Rule::unique('students', 'lrn')->ignore($student->id),
        ];

        if ($user) {
            $lrnRules[] = Rule::unique('users', 'lrn')->ignore($user->id);
        }

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],

            'lrn' => $lrnRules,

            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'gender' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($student, $user, $validated) {
            $student->update([
                'lrn' => $validated['lrn'],
                'first_name' => $validated['first_name'],
                'middle_name' => $validated['middle_name'] ?? null,
                'last_name' => $validated['last_name'],
                'date_of_birth' => $validated['date_of_birth'] ?? null,
                'gender' => $validated['gender'] ?? null,
                'address' => $validated['address'] ?? null,
            ]);

            if (! $user) {
                return;
            }

            $fullName = trim(
                $validated['first_name'] . ' ' .
                ($validated['middle_name'] ?? '') . ' ' .
                $validated['last_name']
            );

            $user->update([
                'name' => $fullName,
                'lrn' => $validated['lrn'],
            ]);
        });

        return redirect()
            ->route('teacher.my-students')
            ->with('success', 'Student information updated successfully.');
    }

    /**
     * Remove a student from the class without deleting their records.
     */
    public function removeFromClass($studentId)
    {
        $teacher = auth('teacher')->user();
        abort_unless($teacher, 403);

        $student = Student::whereKey($studentId)
            ->whereIn('class_id', $teacher->classes()->pluck('id'))
            ->firstOrFail();

        $classId = $student->class_id;

        $student->update([
            'class_id' => null,
        ]);

        return redirect()
            ->route('teacher.classes.show', $classId)
            ->with('success', 'Student has been removed from this class.');
    }
}
