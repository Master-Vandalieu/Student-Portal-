<?php

namespace Database\Seeders;

use App\Models\Assignment;
use App\Models\Attendance;
use App\Models\Grade;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. School Admin Account
        User::updateOrCreate(
            ['email' => 'admin@gradely.edu.ph'],
            [
                'name' => 'School Admin',
                'role' => 'admin',
                'password' => Hash::make('password123'),
            ]
        );

        // 2. Sample Teachers
        $teacher1 = Teacher::updateOrCreate(
            ['employee_id' => 'TCH-2026-001'],
            [
                'first_name' => 'Maria',
                'middle_name' => 'Cruz',
                'last_name' => 'Santos',
                'contact_number' => '09171234567',
                'address' => 'Ginatilan, Cebu',
                'password' => Hash::make('password123'),
            ]
        );

        $teacher2 = Teacher::updateOrCreate(
            ['employee_id' => 'TCH-2026-002'],
            [
                'first_name' => 'Juan',
                'middle_name' => 'Dela',
                'last_name' => 'Reyes',
                'contact_number' => '09187654321',
                'address' => 'Ginatilan, Cebu',
                'password' => Hash::make('password123'),
            ]
        );

        // 3. Class Sections
        $class1 = SchoolClass::updateOrCreate(
            ['class_name' => 'Grade 1 - Section A', 'school_year' => '2026-2027'],
            [
                'teacher_id' => $teacher1->id,
                'grade_level' => 'Grade 1',
                'section' => 'Section A',
                'room' => 'Room 101',
            ]
        );

        $class2 = SchoolClass::updateOrCreate(
            ['class_name' => 'Grade 2 - Section B', 'school_year' => '2026-2027'],
            [
                'teacher_id' => $teacher2->id,
                'grade_level' => 'Grade 2',
                'section' => 'Section B',
                'room' => 'Room 102',
            ]
        );

        // 4. Sample Students (with matching Student Portal User accounts)
        $sampleStudents = [
            [
                'lrn' => '123456789001',
                'first_name' => 'Angela',
                'middle_name' => 'Mendoza',
                'last_name' => 'Villanueva',
                'gender' => 'Female',
                'class_id' => $class1->id,
            ],
            [
                'lrn' => '123456789002',
                'first_name' => 'Gabriel',
                'middle_name' => 'Torres',
                'last_name' => 'Bautista',
                'gender' => 'Male',
                'class_id' => $class1->id,
            ],
            [
                'lrn' => '123456789003',
                'first_name' => 'Sofia',
                'middle_name' => 'Ramos',
                'last_name' => 'Fernandez',
                'gender' => 'Female',
                'class_id' => $class2->id,
            ],
        ];

        $createdStudents = [];
        foreach ($sampleStudents as $data) {
            $student = Student::updateOrCreate(
                ['lrn' => $data['lrn']],
                $data
            );
            $createdStudents[] = $student;

            $fullName = trim($data['first_name'] . ' ' . ($data['middle_name'] ? $data['middle_name'] . ' ' : '') . $data['last_name']);
            User::updateOrCreate(
                ['lrn' => $data['lrn']],
                [
                    'name' => $fullName,
                    'email' => $data['lrn'] . '@student.ginatilan.edu.ph',
                    'role' => 'student',
                    'password' => Hash::make($data['lrn']),
                ]
            );
        }

        // 5. Sample Schedule Slots for Grade 1 - Section A
        Schedule::where('class_id', $class1->id)->delete();
        $slots = [
            ['day_of_week' => 'Mon - Fri', 'time_slot' => '7:30 AM - 8:00 AM',   'subject' => 'Flag Ceremony & Homeroom', 'is_break' => false, 'sort_order' => 1],
            ['day_of_week' => 'Mon - Fri', 'time_slot' => '8:00 AM - 9:00 AM',   'subject' => 'Mathematics',              'is_break' => false, 'sort_order' => 2],
            ['day_of_week' => 'Mon - Fri', 'time_slot' => '9:00 AM - 9:30 AM',   'subject' => 'Morning Recess',           'is_break' => true,  'sort_order' => 3],
            ['day_of_week' => 'Mon - Fri', 'time_slot' => '9:30 AM - 10:30 AM',  'subject' => 'English',                  'is_break' => false, 'sort_order' => 4],
            ['day_of_week' => 'Mon - Fri', 'time_slot' => '10:30 AM - 11:30 AM', 'subject' => 'Science',                  'is_break' => false, 'sort_order' => 5],
            ['day_of_week' => 'Mon - Fri', 'time_slot' => '11:30 AM - 1:00 PM',  'subject' => 'Lunch Break',              'is_break' => true,  'sort_order' => 6],
            ['day_of_week' => 'Mon - Fri', 'time_slot' => '1:00 PM - 2:00 PM',   'subject' => 'Filipino',                 'is_break' => false, 'sort_order' => 7],
        ];

        foreach ($slots as $slot) {
            Schedule::create([
                'class_id' => $class1->id,
                'teacher_id' => $slot['is_break'] ? null : $teacher1->id,
                'day_of_week' => $slot['day_of_week'],
                'time_slot' => $slot['time_slot'],
                'subject' => $slot['subject'],
                'room' => $class1->room,
                'is_break' => $slot['is_break'],
                'sort_order' => $slot['sort_order'],
            ]);
        }

        // 6. Sample Grades (1st - 3rd Quarter) & Assignment
        $subjects = ['Mathematics', 'Science', 'English', 'Filipino', 'Araling Panlipunan', 'MAPEH', 'EsP', 'Mother Tongue'];
        foreach ($createdStudents as $student) {
            foreach (['1st', '2nd', '3rd'] as $qIndex => $quarter) {
                foreach ($subjects as $sIndex => $subject) {
                    $score = 86 + (($qIndex + $sIndex) % 9);
                    Grade::updateOrCreate(
                        [
                            'student_id' => $student->id,
                            'subject' => $subject,
                            'quarter' => $quarter,
                            'school_year' => '2026-2027',
                        ],
                        [
                            'class_id' => $student->class_id,
                            'teacher_id' => $student->class_id === $class1->id ? $teacher1->id : $teacher2->id,
                            'written_work' => $score,
                            'performance_task' => $score,
                            'quarterly_assessment' => $score,
                            'initial_grade' => $score,
                            'quarterly_grade' => $score,
                            'remarks' => 'Passed',
                        ]
                    );
                }
            }

            Attendance::updateOrCreate(
                [
                    'class_id' => $student->class_id,
                    'student_id' => $student->id,
                    'attendance_date' => Carbon::now('Asia/Manila')->toDateString(),
                ],
                [
                    'teacher_id' => $student->class_id === $class1->id ? $teacher1->id : $teacher2->id,
                    'status' => 'present',
                ]
            );
        }

        Assignment::updateOrCreate(
            ['class_id' => $class1->id, 'title' => 'Basic Addition & Subtraction Worksheet'],
            [
                'teacher_id' => $teacher1->id,
                'subject' => 'Mathematics',
                'description' => 'Complete numbers 1 to 10 in your math notebook.',
                'due_date' => Carbon::now('Asia/Manila')->addDays(3)->toDateString(),
                'total_points' => 20,
                'status' => 'Active',
            ]
        );
    }
}