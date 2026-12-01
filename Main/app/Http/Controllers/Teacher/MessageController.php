<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\TeacherMessage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;

class MessageController extends Controller
{
    /**
     * Send a message from the authenticated teacher to a student.
     */
    public function store(Request $request): RedirectResponse
    {
        $teacher = auth('teacher')->user();

        abort_unless($teacher, 403);

        $validated = $request->validate([
            'lrn' => ['required', 'digits:12'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        // Find the student, ensuring they belong to this teacher.
        $student = Student::query()
            ->where('lrn', $validated['lrn'])
            ->whereHas('schoolClass', function ($query) use ($teacher) {
                $query->where('teacher_id', $teacher->id);
            })
            ->firstOrFail();

        // Find the student's login account using their LRN.
        $studentUser = User::where('lrn', $student->lrn)
            ->where('role', 'student')
            ->firstOrFail();

        // Save the message in the same table the student inbox reads from.
        TeacherMessage::create([
            'student_id' => $student->id,
            'student_user_id' => $studentUser->id,
            'teacher_id' => $teacher->id,
            'sender' => 'teacher',
            'message' => $validated['body'],
            'is_read' => false,
        ]);

        return back()->with('success', 'Message sent successfully!');
    }
}
