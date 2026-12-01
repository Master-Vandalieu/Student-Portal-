<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Sf9ReportController;
use App\Http\Controllers\Teacher\ClassSettingsController;
use App\Http\Controllers\Teacher\EClassRecordController;
use App\Http\Controllers\Teacher\MessageController;
use App\Http\Controllers\Teacher\StudentController;
use App\Http\Controllers\TeacherController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

/*
|--------------------------------------------------------------------------
| Dashboard Redirect
|--------------------------------------------------------------------------
*/

Route::get('/dashboard', function () {

    $user = auth()->user();

    if (! $user) {
        abort(403);
    }

    return match ($user->role) {
        'admin' => redirect()->route('admin.dashboard'),
        'teacher' => redirect()->route('teacher.dashboard'),
        'student' => redirect()->route('student.dashboard'),
        default => abort(403),
    };

})->middleware(['auth', 'verified'])->name('dashboard');

/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard'])
            ->name('dashboard');

        // Teachers CRUD & Section Assignment
        Route::get('/teachers', [AdminController::class, 'teachers'])
            ->name('teachers.index');
        Route::post('/teachers', [AdminController::class, 'storeTeacher'])
            ->name('teachers.store');
        Route::put('/teachers/{teacherId}', [AdminController::class, 'updateTeacher'])
            ->name('teachers.update');
        Route::post('/teachers/{teacherId}/assign-section', [AdminController::class, 'assignTeacherSection'])
            ->name('teachers.assign-section');
        Route::delete('/teachers/{teacherId}', [AdminController::class, 'destroyTeacher'])
            ->name('teachers.destroy');

        // Classes & Teacher Assignments
        Route::get('/classes', [AdminController::class, 'classes'])
            ->name('classes.index');
        Route::post('/classes', [AdminController::class, 'storeClass'])
            ->name('classes.store');
        Route::put('/classes/{classId}', [AdminController::class, 'updateClass'])
            ->name('classes.update');
        Route::delete('/classes/{classId}', [AdminController::class, 'destroyClass'])
            ->name('classes.destroy');

        // Students Enrollment & Section Placement
        Route::get('/students', [AdminController::class, 'students'])
            ->name('students.index');

        // Bulk Student Import (Excel/CSV)
        Route::get('/students/import', [AdminController::class, 'studentsImport'])
            ->name('students.import');
        Route::get('/students/import/template', [AdminController::class, 'downloadStudentImportTemplate'])
            ->name('students.import.template');
        Route::post('/students/import/preview', [AdminController::class, 'previewStudentImport'])
            ->name('students.import.preview');
        Route::post('/students/import/confirm', [AdminController::class, 'confirmStudentImport'])
            ->name('students.import.confirm');
        Route::post('/students/import/cancel', [AdminController::class, 'cancelStudentImport'])
            ->name('students.import.cancel');

        Route::post('/students', [AdminController::class, 'storeStudent'])
            ->name('students.store');
        Route::put('/students/{studentId}', [AdminController::class, 'updateStudent'])
            ->name('students.update');
        Route::delete('/students/{studentId}', [AdminController::class, 'destroyStudent'])
            ->name('students.destroy');

        // Master Class Schedules (Manual Assignment)
        Route::get('/schedules', [AdminController::class, 'schedules'])
            ->name('schedules.index');
        Route::post('/schedules', [AdminController::class, 'storeSchedule'])
            ->name('schedules.store');
        Route::delete('/schedules/{scheduleId}', [AdminController::class, 'destroySchedule'])
            ->name('schedules.destroy');

        // School-Wide Academic Reports (1st - 3rd Term) & SF9 Print
        Route::get('/reports', [AdminController::class, 'reports'])
            ->name('reports.index');
        Route::get('/students/{studentId}/sf9', [Sf9ReportController::class, 'adminShow'])
            ->name('students.sf9');
    });

/*
|--------------------------------------------------------------------------
| Teacher Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:teacher'])
    ->prefix('teacher')
    ->name('teacher.')
    ->group(function () {

        // View Class
        Route::get('/classes/{classId}', [ClassSettingsController::class, 'show'])
            ->name('classes.show');

        // Dashboard
        Route::get('/dashboard', [TeacherController::class, 'dashboard'])
            ->name('dashboard');

        // My Students
        Route::get('/my-students', function () {

            $teacher = auth('teacher')->user();

            abort_unless((bool) $teacher, 403);

            $classes = $teacher->classes()
                ->withCount('students')
                ->orderBy('class_name')
                ->get();

            $search = trim(request('search', ''));
            $classFilter = request('class', '');

            $students = \App\Models\Student::query()
                ->with('schoolClass')
                ->whereIn('class_id', $classes->pluck('id'))

                ->when($classFilter, function ($query) use ($classFilter, $classes) {
                    $classIds = $classes
                        ->where('class_name', $classFilter)
                        ->pluck('id');

                    $query->whereIn('class_id', $classIds);
                })

                ->when($search, function ($query) use ($search) {
                    $query->where(function ($q) use ($search) {
                        $q->where('first_name', 'like', "%{$search}%")
                            ->orWhere('middle_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('lrn', 'like', "%{$search}%");
                    });
                })

                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get();

            return view('teacher.students.all', compact(
                'students',
                'classes',
                'search',
                'classFilter'
            ));

        })->name('my-students');

        // Attendance
        Route::get('/attendance', [TeacherController::class, 'attendance'])
            ->name('attendance.index');

        Route::post('/attendance', [TeacherController::class, 'saveAttendance'])
            ->name('attendance.store');

        // Assignments
        Route::get('/assignments', [TeacherController::class, 'assignments'])
            ->name('assignments.index');

        Route::post('/assignments', [TeacherController::class, 'storeAssignment'])
            ->name('assignments.store');

        Route::put('/assignments/{assignmentId}', [TeacherController::class, 'updateAssignment'])
            ->name('assignments.update');

        Route::delete('/assignments/{assignmentId}', [TeacherController::class, 'destroyAssignment'])
            ->name('assignments.destroy');

        // Grades (1st-3rd Term + Excel Upload + Grade 1 Narratives + SF9 Print)
        Route::get('/grades', [TeacherController::class, 'grades'])
            ->name('grades.index');

        Route::get('/grades/template', [TeacherController::class, 'downloadGradeTemplate'])
            ->name('grades.template');

        Route::post('/grades/upload', [TeacherController::class, 'uploadGradesExcel'])
            ->name('grades.upload');

        Route::post('/grades/grade1-narratives', [TeacherController::class, 'saveGrade1Narratives'])
            ->name('grades.grade1-narratives');

        Route::get('/students/{studentId}/sf9', [Sf9ReportController::class, 'teacherShow'])
            ->name('students.sf9');

        // Messages
        Route::get('/messages', [TeacherController::class, 'messages'])
            ->name('messages.index');

        Route::post('/messages', [MessageController::class, 'store'])
            ->name('messages.store');

        // Send message to a student
        Route::post('/messages/send', function (\Illuminate\Http\Request $request) {

            $teacher = auth('teacher')->user();

            abort_unless($teacher, 403);

            $validated = $request->validate([
                'student_user_id' => ['required', 'integer', 'exists:users,id'],
                'message' => ['required', 'string', 'max:1000'],
            ]);

            $studentUser = \App\Models\User::query()
                ->whereKey($validated['student_user_id'])
                ->where('role', 'student')
                ->whereNotNull('lrn')
                ->firstOrFail();

            $studentRecord = \App\Models\Student::query()
                ->with('schoolClass')
                ->where('lrn', $studentUser->lrn)
                ->firstOrFail();

            abort_unless(
                $studentRecord->schoolClass &&
                (int) $studentRecord->schoolClass->teacher_id === (int) $teacher->id,
                403,
                'You are not authorized to message this student.'
            );

            $msg = \App\Models\TeacherMessage::create([
                'student_id' => $studentRecord->id,
                'student_user_id' => $studentUser->id,
                'teacher_id' => $teacher->id,
                'sender' => 'teacher',
                'message' => $validated['message'],
                'is_read' => false,
            ]);

            return response()->json([
                'status' => 'sent',
                'time' => $msg->created_at->format('g:i A'),
            ]);

        })->name('messages.send');

        // Mark incoming student messages as read
        Route::post('/messages/{studentUserId}/read', function ($studentUserId) {

            $teacher = auth('teacher')->user();

            abort_unless($teacher, 403);

            $studentUser = \App\Models\User::query()
                ->whereKey($studentUserId)
                ->where('role', 'student')
                ->whereNotNull('lrn')
                ->firstOrFail();

            $studentRecord = \App\Models\Student::query()
                ->with('schoolClass')
                ->where('lrn', $studentUser->lrn)
                ->firstOrFail();

            abort_unless(
                $studentRecord->schoolClass &&
                (int) $studentRecord->schoolClass->teacher_id === (int) $teacher->id,
                403,
                'You are not authorized to access this conversation.'
            );

            \App\Models\TeacherMessage::query()
                ->where('teacher_id', $teacher->id)
                ->where('student_user_id', $studentUser->id)
                ->where('sender', 'student')
                ->where('is_read', false)
                ->update(['is_read' => true]);

            return response()->json([
                'status' => 'read',
            ]);

        })->name('messages.read');

        // Class Settings
        Route::get('/class-settings', [ClassSettingsController::class, 'index'])
            ->name('class-settings');

        Route::post('/class-settings', [ClassSettingsController::class, 'store'])
            ->name('class-settings.store');

        Route::put('/class-settings/{classId}', [ClassSettingsController::class, 'update'])
            ->name('class-settings.update');

        // Delete Class
        Route::delete('/class-settings/{classId}', [ClassSettingsController::class, 'destroy'])
            ->name('class-settings.destroy');

        // Student Enrollment
        Route::post('/my-students', [StudentController::class, 'store'])
            ->name('students.store');

        // Edit Student
        Route::put('/my-students/{studentId}', [StudentController::class, 'update'])
            ->name('students.update');

        // Remove Student from Class
        Route::delete('/my-students/{studentId}', [StudentController::class, 'removeFromClass'])
            ->name('students.remove');

        /*
        |--------------------------------------------------------------------------
        | E-Class Record
        |--------------------------------------------------------------------------
        */

        Route::get('/e-class-record', [EClassRecordController::class, 'index'])
            ->name('e-class-record');

        // Assessment Activities
        Route::post('/e-class-record/activities', [EClassRecordController::class, 'storeActivity'])
            ->name('e-class-record.activities.store');

        Route::put('/e-class-record/activities/{activity}', [EClassRecordController::class, 'updateActivity'])
            ->name('e-class-record.activities.update');

        Route::delete('/e-class-record/activities/{activity}', [EClassRecordController::class, 'destroyActivity'])
            ->name('e-class-record.activities.destroy');

        // Student Assessment Scores
        Route::put('/e-class-record/activities/{activity}/students/{student}/score', [EClassRecordController::class, 'updateScore'])
            ->name('e-class-record.scores.update');

        // Grading Configuration
        Route::put('/e-class-record/grading-configuration', [EClassRecordController::class, 'updateGradingConfiguration'])
            ->name('e-class-record.grading-configuration.update');
    });

/*
|--------------------------------------------------------------------------
| Student Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified', 'role:student'])
    ->prefix('student')
    ->name('student.')
    ->group(function () {

        Route::get('/dashboard', function () {
            return view('student.dashboard');
        })->name('dashboard');

        // Toggle Assignment Completion in Database
        Route::post('/assignments/{assignmentId}/toggle', function ($assignmentId) {
            $user = auth()->user();

            $studentRecord = \App\Models\Student::when($user?->lrn, function ($q) use ($user) {
                $q->where('lrn', $user->lrn);
            }, function ($q) use ($user) {
                $q->whereRaw("CONCAT(first_name, ' ', IFNULL(CONCAT(middle_name, ' '), ''), last_name) = ?", [$user?->name])
                  ->orWhereRaw("CONCAT(first_name, ' ', last_name) = ?", [$user?->name]);
            })->firstOrFail();

            $assignment = \App\Models\Assignment::findOrFail($assignmentId);

            $existing = DB::table('assignment_submissions')
                ->where('assignment_id', $assignment->id)
                ->where('student_id', $studentRecord->id)
                ->first();

            if ($existing) {
                DB::table('assignment_submissions')
                    ->where('id', $existing->id)
                    ->delete();
                $completed = false;
            } else {
                DB::table('assignment_submissions')->insert([
                    'assignment_id' => $assignment->id,
                    'student_id' => $studentRecord->id,
                    'completed_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $completed = true;
            }

            return response()->json([
                'completed' => $completed,
            ]);
        })->name('assignments.toggle');

        Route::get('/grades', function () {
            return view('student.grades');
        })->name('grades');

        Route::get('/sf9', [Sf9ReportController::class, 'studentShow'])
            ->name('sf9');

        // Fetch student-teacher conversation thread
        Route::get('/messages/thread', function () {

            $studentUser = auth()->user();

            abort_unless(
                $studentUser && $studentUser->role === 'student' && $studentUser->lrn,
                403
            );

            $studentRecord = \App\Models\Student::query()
                ->with('schoolClass.teacher')
                ->where('lrn', $studentUser->lrn)
                ->firstOrFail();

            $teacher = $studentRecord->schoolClass?->teacher;

            if (! $teacher) {
                return response()->json(['messages' => []]);
            }

            // Mark teacher replies as read when student views thread
            \App\Models\TeacherMessage::query()
                ->where('student_id', $studentRecord->id)
                ->where('teacher_id', $teacher->id)
                ->where('sender', 'teacher')
                ->where('is_read', false)
                ->update(['is_read' => true]);

            $messages = \App\Models\TeacherMessage::query()
                ->where('student_id', $studentRecord->id)
                ->where('teacher_id', $teacher->id)
                ->orderBy('created_at')
                ->get()
                ->map(fn ($m) => [
                    'id' => $m->id,
                    'sender' => $m->sender,
                    'message' => $m->message,
                    'time' => $m->created_at->timezone('Asia/Manila')->format('M d, g:i A'),
                ]);

            return response()->json([
                'messages' => $messages,
            ]);

        })->name('messages.thread');

        // Send message to the student's assigned teacher
        Route::post('/messages/send', function (\Illuminate\Http\Request $request) {

            $validated = $request->validate([
                'message' => ['required', 'string', 'max:1000'],
            ]);

            $studentUser = auth()->user();

            abort_unless(
                $studentUser && $studentUser->role === 'student' && $studentUser->lrn,
                403,
                'Your student account is not linked to a student record.'
            );

            $studentRecord = \App\Models\Student::query()
                ->with('schoolClass.teacher')
                ->where('lrn', $studentUser->lrn)
                ->firstOrFail();

            $teacher = $studentRecord->schoolClass?->teacher;

            abort_unless(
                $teacher,
                403,
                'You do not have an assigned teacher.'
            );

            $msg = \App\Models\TeacherMessage::create([
                'student_id' => $studentRecord->id,
                'student_user_id' => $studentUser->id,
                'teacher_id' => $teacher->id,
                'sender' => 'student',
                'message' => $validated['message'],
                'is_read' => false,
            ]);

            return response()->json([
                'status' => 'sent',
                'message' => [
                    'id' => $msg->id,
                    'sender' => 'student',
                    'message' => $msg->message,
                    'time' => $msg->created_at->timezone('Asia/Manila')->format('M d, g:i A'),
                ],
            ]);

        })->name('messages.send');

        // Student Profile
        Route::get('/profile', [\App\Http\Controllers\Student\ProfileController::class, 'edit'])
            ->name('profile.edit');

        Route::put('/profile', [\App\Http\Controllers\Student\ProfileController::class, 'update'])
            ->name('profile.update');

        // Change Password
        Route::put('/profile/password', [\App\Http\Controllers\Student\ProfileController::class, 'updatePassword'])
            ->name('profile.password');
    });

/*
|--------------------------------------------------------------------------
| Profile Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');
});

require __DIR__.'/auth.php';