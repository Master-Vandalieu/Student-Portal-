<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ClassSettingsController extends Controller
{
    /**
     * Display the teacher's class settings.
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
     * Create a new class.
     */
    public function store(Request $request)
    {
        $teacher = auth('teacher')->user();

        abort_unless($teacher, 403);

        $validated = $request->validate([
            'grade_level' => ['required', 'string', 'max:255'],
            'section' => ['required', 'string', 'max:255'],
            'room' => ['nullable', 'string', 'max:255'],
            'school_year' => ['required', 'string', 'max:255'],
        ]);

        $validated['class_name'] =
            $validated['grade_level'] . ' - ' . $validated['section'];

        $teacher->classes()->create($validated);

        return redirect()
            ->route('teacher.class-settings')
            ->with('success', 'Class created successfully!');
    }

    /**
     * Update an existing class.
     */
    public function update(Request $request, $classId)
    {
        $teacher = auth('teacher')->user();

        abort_unless($teacher, 403);

        // Only allow the logged-in teacher to update their own class.
        $class = $teacher->classes()
            ->whereKey($classId)
            ->firstOrFail();

        $validated = $request->validate([
            'grade_level' => ['required', 'string', 'max:255'],
            'section' => ['required', 'string', 'max:255'],
            'room' => ['nullable', 'string', 'max:255'],
            'school_year' => ['required', 'string', 'max:255'],
        ]);

        $validated['class_name'] =
            $validated['grade_level'] . ' - ' . $validated['section'];

        $class->update($validated);

        return redirect()
            ->route('teacher.class-settings')
            ->with('success', 'Class updated successfully!');
    }

        /**
     * View an individual class and its enrolled students.
     */
    public function show($classId)
    {
        $teacher = auth('teacher')->user();

        abort_unless($teacher, 403);

        // Only allow the teacher to view their own class.
        $class = $teacher->classes()
            ->with('students')
            ->withCount('students')
            ->whereKey($classId)
            ->firstOrFail();

        return view('teacher.class-view', compact('class'));
    }

    /**
 * Delete a class only if it has no related records.
 */
public function destroy($classId)
{
    $teacher = auth('teacher')->user();

    abort_unless($teacher, 403);

    // Only allow this teacher to delete their own class.
    $class = $teacher->classes()->whereKey($classId)->firstOrFail();

    // Prevent deletion if the class has related records.
    if (
        $class->students()->exists() ||
        $class->attendances()->exists() ||
        $class->grades()->exists() ||
        $class->gradingConfigurations()->exists() ||
        $class->assessmentActivities()->exists()
    ) {
        return redirect()
            ->route('teacher.class-settings')
            ->with('error', 'This class cannot be deleted because it still has students or academic records.');
    }

    $class->delete();

    return redirect()
        ->route('teacher.class-settings')
        ->with('success', 'Class deleted successfully.');
}
}