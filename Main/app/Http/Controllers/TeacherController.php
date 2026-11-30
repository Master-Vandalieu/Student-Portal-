<?php

namespace App\Http\Controllers;

use App\Models\Teacher;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Attendance;
use App\Models\Assignment;
use App\Models\Grade;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TeacherController extends Controller
{
    /**
     * Helper to retrieve currently authenticated teacher.
     */
    protected function getTeacher(): Teacher
    {
        $teacher = auth('teacher')->user();

        abort_unless($teacher, 403);

        return $teacher;
    }

    /**
     * Teacher Main Dashboard
     */
    public function dashboard(): View
    {
        $teacher = $this->getTeacher();

        $classes = $teacher->classes()->withCount('students')->get();
        $totalClasses = $classes->count();
        $totalStudents = $classes->sum('students_count');

        $overallAverage = $teacher->grades()->avg('quarterly_grade');

        $todayManila = Carbon::now('Asia/Manila')->toDateString();

        $attendanceToday = $teacher->attendances()
            ->whereDate('attendance_date', $todayManila)
            ->get();

        $attendanceCount = $attendanceToday->count();
        $presentCount = $attendanceToday->where('status', 'present')->count();
        $lateCount = $attendanceToday->where('status', 'late')->count();
        $absentCount = $attendanceToday->where('status', 'absent')->count();

        $attendanceRate = $attendanceCount > 0
            ? round((($presentCount + $lateCount) / $attendanceCount) * 100, 1)
            : 96.5;

        $recentStudents = Student::whereIn('class_id', $classes->pluck('id'))
            ->latest()
            ->take(6)
            ->get();

        return view('teacher.dashboard', compact(
            'teacher',
            'classes',
            'totalClasses',
            'totalStudents',
            'overallAverage',
            'attendanceToday',
            'attendanceCount',
            'presentCount',
            'lateCount',
            'absentCount',
            'attendanceRate',
            'recentStudents'
        ));
    }

    /**
     * Attendance Management, Daily 12 AM Reset & Section History
     */
    public function attendance(Request $request): View
    {
        $teacher = $this->getTeacher();
        $classes = $teacher->classes()->withCount('students')->orderBy('class_name')->get();

        $todayDate = Carbon::now('Asia/Manila')->toDateString();

        $selectedClassId = $request->query('class_id', $classes->first()->id ?? null);
        $selectedDate = $request->query('date') ?: $todayDate;
        $activeTab = $request->query('tab', 'roll-call');

        $selectedClass = $classes->firstWhere('id', $selectedClassId) ?? $classes->first();
        $selectedClassId = $selectedClass?->id;

        $students = $selectedClass
            ? $selectedClass->students()->orderBy('last_name')->orderBy('first_name')->get()
            : collect();

        $attendanceRecords = $selectedClassId
            ? Attendance::where('class_id', $selectedClassId)
                ->whereDate('attendance_date', $selectedDate)
                ->get()
                ->keyBy('student_id')
            : collect();

        $isSavedForDate = $attendanceRecords->isNotEmpty();

        $presentCount = $attendanceRecords->where('status', 'present')->count();
        $lateCount = $attendanceRecords->where('status', 'late')->count();
        $absentCount = $attendanceRecords->where('status', 'absent')->count();
        $excusedCount = $attendanceRecords->where('status', 'excused')->count();

        $sectionHistory = $selectedClassId
            ? Attendance::with('student')
                ->where('class_id', $selectedClassId)
                ->orderByDesc('attendance_date')
                ->get()
                ->groupBy(fn ($record) => Carbon::parse($record->attendance_date)->format('Y-m-d'))
                ->map(function ($records, $date) {
                    return [
                        'date' => $date,
                        'formatted_date' => Carbon::parse($date)->format('F d, Y (l)'),
                        'total' => $records->count(),
                        'present' => $records->where('status', 'present')->count(),
                        'late' => $records->where('status', 'late')->count(),
                        'absent' => $records->where('status', 'absent')->count(),
                        'excused' => $records->where('status', 'excused')->count(),
                        'records' => $records->sortBy(fn ($r) => ($r->student->last_name ?? '') . ' ' . ($r->student->first_name ?? '')),
                    ];
                })
            : collect();

        return view('teacher.attendance.index', compact(
            'teacher',
            'classes',
            'selectedClass',
            'selectedClassId',
            'selectedDate',
            'todayDate',
            'activeTab',
            'isSavedForDate',
            'students',
            'attendanceRecords',
            'presentCount',
            'lateCount',
            'absentCount',
            'excusedCount',
            'sectionHistory'
        ));
    }

    /**
     * Save Attendance Roll Call
     */
    public function saveAttendance(Request $request): RedirectResponse
    {
        $teacher = $this->getTeacher();

        $request->validate([
            'class_id' => 'required|exists:classes,id',
            'attendance_date' => 'required|date',
            'attendance' => 'required|array',
        ]);

        $classId = $request->input('class_id');
        $date = $request->input('attendance_date');
        $attendanceData = $request->input('attendance', []);

        abort_unless($teacher->classes()->whereKey($classId)->exists(), 403);

        foreach ($attendanceData as $studentId => $status) {
            Attendance::updateOrCreate(
                [
                    'class_id' => $classId,
                    'student_id' => $studentId,
                    'attendance_date' => $date,
                ],
                [
                    'teacher_id' => $teacher->id,
                    'status' => in_array($status, ['present', 'late', 'absent', 'excused']) ? $status : 'present',
                ]
            );
        }

        return redirect()->route('teacher.attendance.index', [
            'class_id' => $classId,
            'date' => $date,
        ])->with('success', 'Attendance for ' . date('F d, Y', strtotime($date)) . ' saved successfully!');
    }

    /**
     * Class Schedule & Timetable (Synced from Admin Master Schedules)
     */
    public function schedule(Request $request): View
    {
        $teacher = $this->getTeacher();
        $classes = $teacher->classes()->orderBy('class_name')->get();

        $schedules = \App\Models\Schedule::with(['schoolClass', 'teacher'])
            ->where(function ($q) use ($teacher, $classes) {
                $q->whereIn('class_id', $classes->pluck('id'))
                  ->orWhere('teacher_id', $teacher->id);
            })
            ->orderBy('class_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $schedulesByClass = $schedules->groupBy('class_id');

        return view('teacher.schedule.index', compact('teacher', 'classes', 'schedules', 'schedulesByClass'));
    }

    /**
     * Assignments Management
     */
    public function assignments(Request $request): View
    {
        $teacher = $this->getTeacher();
        $classes = $teacher->classes()->withCount('students')->orderBy('class_name')->get();

        $assignments = Assignment::with('schoolClass.students')
            ->where('teacher_id', $teacher->id)
            ->whereIn('class_id', $classes->pluck('id'))
            ->latest()
            ->get();

        return view('teacher.assignments.index', compact('teacher', 'classes', 'assignments'));
    }

    /**
     * Store New Assignment
     */
    public function storeAssignment(Request $request): RedirectResponse
    {
        $teacher = $this->getTeacher();

        $validated = $request->validate([
            'class_id' => ['required', 'integer', Rule::exists('classes', 'id')->where('teacher_id', $teacher->id)],
            'title' => ['required', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'due_date' => ['nullable', 'date'],
            'total_points' => ['required', 'integer', 'min:1', 'max:1000'],
            'status' => ['nullable', 'in:Active,Graded'],
        ]);

        Assignment::create([
            'teacher_id' => $teacher->id,
            'class_id' => $validated['class_id'],
            'title' => $validated['title'],
            'subject' => $validated['subject'],
            'description' => $validated['description'] ?? null,
            'due_date' => $validated['due_date'] ?? null,
            'total_points' => $validated['total_points'],
            'status' => $validated['status'] ?? 'Active',
        ]);

        return redirect()->route('teacher.assignments.index')
            ->with('success', 'Assignment created successfully!');
    }

    /**
     * Update Existing Assignment
     */
    public function updateAssignment(Request $request, $assignmentId): RedirectResponse
    {
        $teacher = $this->getTeacher();

        $assignment = Assignment::whereKey($assignmentId)
            ->where('teacher_id', $teacher->id)
            ->firstOrFail();

        $validated = $request->validate([
            'class_id' => ['required', 'integer', Rule::exists('classes', 'id')->where('teacher_id', $teacher->id)],
            'title' => ['required', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'due_date' => ['nullable', 'date'],
            'total_points' => ['required', 'integer', 'min:1', 'max:1000'],
            'status' => ['required', 'in:Active,Graded'],
        ]);

        $assignment->update($validated);

        return redirect()->route('teacher.assignments.index')
            ->with('success', 'Assignment updated successfully!');
    }

    /**
     * Delete Assignment
     */
    public function destroyAssignment($assignmentId): RedirectResponse
    {
        $teacher = $this->getTeacher();

        $assignment = Assignment::whereKey($assignmentId)
            ->where('teacher_id', $teacher->id)
            ->firstOrFail();

        $assignment->delete();

        return redirect()->route('teacher.assignments.index')
            ->with('success', 'Assignment deleted successfully!');
    }

    /**
     * Grades & Reports Matrix (1st-3rd Quarter + Excel Upload)
     */
    public function grades(Request $request): View
    {
        $teacher = $this->getTeacher();
        $classes = $teacher->classes()->orderBy('class_name')->get();

        $selectedClassId = $request->query('class_id', $classes->first()->id ?? null);
        $selectedQuarter = in_array($request->query('quarter'), ['1st', '2nd', '3rd'])
            ? $request->query('quarter')
            : '1st';
        $schoolYear = '2026-2027';

        $selectedClass = $classes->firstWhere('id', $selectedClassId) ?? $classes->first();
        $selectedClassId = $selectedClass?->id;

        $students = $selectedClass
            ? $selectedClass->students()->orderBy('last_name')->orderBy('first_name')->get()
            : collect();

        $subjects = [
            'Mathematics',
            'Science',
            'English',
            'Filipino',
            'Araling Panlipunan',
            'MAPEH',
            'EsP',
            'Mother Tongue',
        ];

        $gradesByStudent = $selectedClassId
            ? Grade::where('class_id', $selectedClassId)
                ->where('quarter', $selectedQuarter)
                ->where('school_year', $schoolYear)
                ->get()
                ->groupBy('student_id')
                ->map(fn ($items) => $items->keyBy('subject'))
            : collect();

        return view('teacher.grades.index', compact(
            'teacher',
            'classes',
            'selectedClass',
            'selectedClassId',
            'selectedQuarter',
            'schoolYear',
            'subjects',
            'students',
            'gradesByStudent'
        ));
    }

    /**
     * Download Pre-filled Excel/CSV Grading Sheet Template for the Section & Quarter
     */
    public function downloadGradeTemplate(Request $request)
    {
        $teacher = $this->getTeacher();

        $classId = $request->query('class_id');
        $quarter = in_array($request->query('quarter'), ['1st', '2nd', '3rd'])
            ? $request->query('quarter')
            : '1st';

        $schoolClass = $teacher->classes()->whereKey($classId)->firstOrFail();
        $students = $schoolClass->students()->orderBy('last_name')->orderBy('first_name')->get();

        $subjects = [
            'Mathematics',
            'Science',
            'English',
            'Filipino',
            'Araling Panlipunan',
            'MAPEH',
            'EsP',
            'Mother Tongue',
        ];

        $existingGrades = Grade::where('class_id', $schoolClass->id)
            ->where('quarter', $quarter)
            ->where('school_year', '2026-2027')
            ->get()
            ->groupBy('student_id')
            ->map(fn ($items) => $items->keyBy('subject'));

        $filename = str_replace(' ', '_', $schoolClass->class_name) . "_{$quarter}_Quarter_Grades.csv";

        return response()->streamDownload(function () use ($students, $subjects, $existingGrades) {
            $handle = fopen('php://output', 'w');

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, array_merge(['LRN', 'Student Name'], $subjects));

            foreach ($students as $student) {
                $row = [
                    $student->lrn,
                    $student->last_name . ', ' . $student->first_name,
                ];

                foreach ($subjects as $subject) {
                    $gradeRecord = $existingGrades->get($student->id)?->get($subject);
                    $row[] = $gradeRecord?->quarterly_grade !== null
                        ? (float) $gradeRecord->quarterly_grade
                        : '';
                }

                fputcsv($handle, $row);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Upload & Import Grades from Excel/CSV File
     */
    public function uploadGradesExcel(Request $request): RedirectResponse
    {
        $teacher = $this->getTeacher();

        $validated = $request->validate([
            'class_id' => ['required', 'integer'],
            'quarter' => ['required', 'in:1st,2nd,3rd'],
            'grades_file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls'],
        ]);

        $schoolClass = $teacher->classes()->whereKey($validated['class_id'])->firstOrFail();
        $quarter = $validated['quarter'];
        $schoolYear = '2026-2027';

        $file = $request->file('grades_file');
        $extension = strtolower($file->getClientOriginalExtension());

        $rows = [];
        if (in_array($extension, ['csv', 'txt'])) {
            $handle = fopen($file->getRealPath(), 'r');
            $firstLine = fgets($handle);
            $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
            rewind($handle);

            while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
                if (!empty($data)) {
                    $data[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $data[0]);
                    $rows[] = $data;
                }
            }
            fclose($handle);
        } elseif ($extension === 'xlsx' && class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive();
            if ($zip->open($file->getRealPath()) === true) {
                $sharedStrings = [];
                if (($ssXml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
                    $ss = simplexml_load_string($ssXml);
                    foreach ($ss->si as $si) {
                        $text = '';
                        foreach ($si->t as $t) {
                            $text .= (string) $t;
                        }
                        if ($text === '' && isset($si->r)) {
                            foreach ($si->r as $r) {
                                $text .= (string) $r->t;
                            }
                        }
                        $sharedStrings[] = $text;
                    }
                }

                if (($sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml')) !== false) {
                    $sheet = simplexml_load_string($sheetXml);
                    foreach ($sheet->sheetData->row as $rowNode) {
                        $rowValues = [];
                        foreach ($rowNode->c as $cell) {
                            $ref = (string) $cell['r'];
                            $colLetters = preg_replace('/\d+/', '', $ref);
                            $colIndex = 0;
                            for ($i = 0; $i < strlen($colLetters); $i++) {
                                $colIndex = $colIndex * 26 + (ord($colLetters[$i]) - 64);
                            }
                            $colIndex--;

                            $type = (string) $cell['t'];
                            $val = (string) $cell->v;
                            if ($type === 's' && isset($sharedStrings[(int) $val])) {
                                $val = $sharedStrings[(int) $val];
                            } elseif ($type === 'inlineStr') {
                                $val = (string) $cell->is->t;
                            }
                            $rowValues[$colIndex] = $val;
                        }
                        if (!empty($rowValues)) {
                            $maxCol = max(array_keys($rowValues));
                            $normalized = [];
                            for ($c = 0; $c <= $maxCol; $c++) {
                                $normalized[] = $rowValues[$c] ?? '';
                            }
                            $rows[] = $normalized;
                        }
                    }
                }
                $zip->close();
            }
        } else {
            return back()->withErrors([
                'grades_file' => 'Please save your Excel file as .xlsx or .csv (Comma delimited) before uploading.',
            ]);
        }

        if (count($rows) < 2) {
            return back()->withErrors([
                'grades_file' => 'The uploaded file is empty or missing student grade rows.',
            ]);
        }

        $headers = array_map(fn ($h) => trim((string) $h), $rows[0]);
        $subjectColumns = [];
        for ($i = 2; $i < count($headers); $i++) {
            if ($headers[$i] !== '') {
                $subjectColumns[$i] = $headers[$i];
            }
        }

        if (empty($subjectColumns)) {
            return back()->withErrors([
                'grades_file' => 'No subject columns found. Please use the provided Excel/CSV template.',
            ]);
        }

        $studentsByLrn = $schoolClass->students()->get()->keyBy(fn ($s) => trim((string) $s->lrn));
        $importedCount = 0;

        foreach (array_slice($rows, 1) as $row) {
            $lrn = trim((string) ($row[0] ?? ''));
            if ($lrn === '' || !$studentsByLrn->has($lrn)) {
                continue;
            }

            $student = $studentsByLrn->get($lrn);

            foreach ($subjectColumns as $colIdx => $subjectName) {
                $rawGrade = trim((string) ($row[$colIdx] ?? ''));
                if ($rawGrade === '' || !is_numeric($rawGrade)) {
                    continue;
                }

                $numericGrade = round((float) $rawGrade, 2);
                $remarks = $numericGrade >= 75 ? 'Passed' : 'Failed';

                Grade::updateOrCreate(
                    [
                        'student_id' => $student->id,
                        'subject' => $subjectName,
                        'quarter' => $quarter,
                        'school_year' => $schoolYear,
                    ],
                    [
                        'class_id' => $schoolClass->id,
                        'teacher_id' => $teacher->id,
                        'written_work' => $numericGrade,
                        'performance_task' => $numericGrade,
                        'quarterly_assessment' => $numericGrade,
                        'initial_grade' => $numericGrade,
                        'quarterly_grade' => $numericGrade,
                        'remarks' => $remarks,
                    ]
                );

                $importedCount++;
            }
        }

        return redirect()->route('teacher.grades.index', [
            'class_id' => $schoolClass->id,
            'quarter' => $quarter,
        ])->with('success', "Successfully imported {$importedCount} subject grade(s) for {$schoolClass->class_name} ({$quarter} Quarter)!");
    }

    /**
     * Messages & Communication Center
     */
    public function messages(Request $request): View
    {
        $teacher = $this->getTeacher();
        $classes = $teacher->classes()->get();

        return view('teacher.messages.index', compact('teacher', 'classes'));
    }
}