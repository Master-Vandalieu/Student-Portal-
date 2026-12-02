<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;

class ClassSettingsController extends Controller
{
    /**
     * Display the classes assigned to the logged-in teacher.
     */
    public function index()
    {
        $teacher = auth('teacher')->user();

        abort_unless($teacher, 403);

        $classes = $teacher->classes()
            ->with('students')
            ->withCount('students')
            ->orderBy('grade_level')
            ->orderBy('section')
            ->get();

        return view('teacher.class-settings', compact('classes'));
    }

    /**
     * View an assigned class and its enrolled students.
     */
    public function show($classId)
    {
        $teacher = auth('teacher')->user();

        abort_unless($teacher, 403);

        $class = $teacher->classes()
            ->with('students')
            ->withCount('students')
            ->whereKey($classId)
            ->firstOrFail();

        return view('teacher.class-view', compact('class'));
    }
}