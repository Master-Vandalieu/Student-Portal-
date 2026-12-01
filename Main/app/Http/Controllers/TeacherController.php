<?php

namespace App\Http\Controllers;

use App\Models\Teacher;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Attendance;
use App\Models\Assignment;
use App\Models\Grade;
use App\Models\Grade1TermReport;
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

        $validated = $request->validate([
            'class_id' => 'required|exists:classes,id',
            'attendance_date' => 'required|date',
            'attendance' => 'required|array|min:1',
            'attendance.*' => 'required|in:present,late,absent,excused',
        ]);

        $classId = $validated['class_id'];
        $date = $validated['attendance_date'];
        $attendanceData = $validated['attendance'];

        $class = $teacher->classes()
            ->whereKey($classId)
            ->first();

        abort_unless($class, 403);

        $validStudentIds = $class->students()
            ->pluck('students.id')
            ->all();

        $invalidStudentIds = array_diff(
            array_keys($attendanceData),
            $validStudentIds
        );

        abort_if(
            ! empty($invalidStudentIds),
            403,
            'Some students do not belong to this class.'
        );

        foreach ($attendanceData as $studentId => $status) {
            Attendance::updateOrCreate(
                [
                    'student_id' => $studentId,
                    'attendance_date' => $date,
                ],
                [
                    'class_id' => $classId,
                    'teacher_id' => $teacher->id,
                    'status' => $status,
                ]
            );
        }

        return redirect()->route('teacher.attendance.index', [
            'class_id' => $classId,
            'date' => $date,
        ])->with(
            'success',
            'Attendance for ' . date('F d, Y', strtotime($date)) . ' saved successfully!'
        );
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
     * Resolve DepEd SF9 learning areas and descriptor rules based on Grade Level.
     */
    protected function getDepEdCurriculumForGrade(?string $gradeLevel): array
    {
        $normalized = strtolower(trim((string) $gradeLevel));

        if (str_contains($normalized, 'grade 1') || $normalized === '1') {
            return [
                'is_grade1' => true,
                'subjects' => [],
                'competencies' => [
                    'reading_literacy' => 'Reading and Literacy',
                    'language' => 'Language',
                    'mathematics' => 'Mathematics',
                    'gmrc' => 'Good Manners and Right Conduct (GMRC)',
                    'makabansa' => 'Makabansa',
                ],
            ];
        }

        if (str_contains($normalized, 'grade 2') || $normalized === '2') {
            return [
                'is_grade1' => false,
                'subjects' => [
                    'Filipino',
                    'English',
                    'Mathematics',
                    'MAKABANSA',
                    'GMRC',
                ],
                'competencies' => [],
            ];
        }

        if (str_contains($normalized, 'grade 3') || $normalized === '3') {
            return [
                'is_grade1' => false,
                'subjects' => [
                    'Filipino',
                    'English',
                    'Mathematics',
                    'Science',
                    'MAKABANSA',
                    'GMRC',
                ],
                'competencies' => [],
            ];
        }

        // Grades 4 - 6
        return [
            'is_grade1' => false,
            'subjects' => [
                'Filipino',
                'English',
                'Mathematics',
                'Science',
                'Araling Panlipunan (AP)',
                'GMRC/Values Education',
                'EPP / TLE',
                'MAPEH',
                'Music and Arts',
                'Physical Education and Health',
            ],
            'competencies' => [],
        ];
    }

    /**
     * DepEd Three-Term SF9 Performance Descriptor & Remarks
     */
    public static function getDepEdDescriptor(?float $grade): array
    {
        if ($grade === null) {
            return ['descriptor' => '—', 'remarks' => '—', 'passed' => null];
        }
        if ($grade >= 90) {
            return ['descriptor' => 'Advancing', 'remarks' => 'Passed', 'passed' => true];
        }
        if ($grade >= 80) {
            return ['descriptor' => 'Benchmarking', 'remarks' => 'Passed', 'passed' => true];
        }
        if ($grade >= 75) {
            return ['descriptor' => 'Connecting', 'remarks' => 'Passed', 'passed' => true];
        }
        if ($grade >= 65) {
            return ['descriptor' => 'Developing', 'remarks' => 'Failed', 'passed' => false];
        }

        return ['descriptor' => 'Emerging', 'remarks' => 'Failed', 'passed' => false];
    }

    /**
     * Grades & Reports Matrix (DepEd Three-Term SF9 + Excel Upload + Grade 1 Narratives)
     */
    public function grades(Request $request): View
    {
        $teacher = $this->getTeacher();
        $classes = $teacher->classes()->orderBy('grade_level')->orderBy('section')->get();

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

        $curriculum = $this->getDepEdCurriculumForGrade($selectedClass?->grade_level);
        $isGrade1 = $curriculum['is_grade1'];
        $subjects = $curriculum['subjects'];
        $competencies = $curriculum['competencies'];

        $gradesByStudent = ($selectedClassId && ! $isGrade1)
            ? Grade::where('class_id', $selectedClassId)
                ->where('quarter', $selectedQuarter)
                ->where('school_year', $schoolYear)
                ->get()
                ->groupBy('student_id')
                ->map(fn ($items) => $items->keyBy('subject'))
            : collect();

        $grade1ReportsByStudent = ($selectedClassId && $isGrade1)
            ? Grade1TermReport::where('class_id', $selectedClassId)
                ->where('term', $selectedQuarter)
                ->where('school_year', $schoolYear)
                ->get()
                ->keyBy('student_id')
            : collect();

        return view('teacher.grades.index', compact(
            'teacher',
            'classes',
            'selectedClass',
            'selectedClassId',
            'selectedQuarter',
            'schoolYear',
            'isGrade1',
            'subjects',
            'competencies',
            'students',
            'gradesByStudent',
            'grade1ReportsByStudent'
        ));
    }

    /**
     * Save Grade 1 Descriptive Narratives & A-E Competency Ratings (Term 1 - Term 3)
     */
    public function saveGrade1Narratives(Request $request): RedirectResponse
    {
        $teacher = $this->getTeacher();

        $validated = $request->validate([
            'class_id' => ['required', 'integer'],
            'term' => ['required', 'in:1st,2nd,3rd'],
            'reports' => ['required', 'array'],
            'reports.*.strengths' => ['nullable', 'string', 'max:2000'],
            'reports.*.improvements' => ['nullable', 'string', 'max:2000'],
            'reports.*.reading_literacy' => ['nullable', 'in:A,B,C,D,E'],
            'reports.*.language' => ['nullable', 'in:A,B,C,D,E'],
            'reports.*.mathematics' => ['nullable', 'in:A,B,C,D,E'],
            'reports.*.gmrc' => ['nullable', 'in:A,B,C,D,E'],
            'reports.*.makabansa' => ['nullable', 'in:A,B,C,D,E'],
        ]);

        $schoolClass = $teacher->classes()->whereKey($validated['class_id'])->firstOrFail();
        $validStudentIds = $schoolClass->students()->pluck('students.id')->all();
        $schoolYear = '2026-2027';

        foreach ($validated['reports'] as $studentId => $entry) {
            if (! in_array((int) $studentId, $validStudentIds, true)) {
                continue;
            }

            Grade1TermReport::updateOrCreate(
                [
                    'student_id' => (int) $studentId,
                    'term' => $validated['term'],
                    'school_year' => $schoolYear,
                ],
                [
                    'class_id' => $schoolClass->id,
                    'teacher_id' => $teacher->id,
                    'strengths' => $entry['strengths'] ?? null,
                    'improvements' => $entry['improvements'] ?? null,
                    'reading_literacy' => $entry['reading_literacy'] ?? null,
                    'language' => $entry['language'] ?? null,
                    'mathematics' => $entry['mathematics'] ?? null,
                    'gmrc' => $entry['gmrc'] ?? null,
                    'makabansa' => $entry['makabansa'] ?? null,
                ]
            );
        }

        $termLabel = match ($validated['term']) {
            '1st' => 'Term 1',
            '2nd' => 'Term 2',
            '3rd' => 'Term 3',
        };

        return redirect()->route('teacher.grades.index', [
            'class_id' => $schoolClass->id,
            'quarter' => $validated['term'],
        ])->with('success', "Grade 1 descriptive report saved for {$schoolClass->class_name} ({$termLabel})!");
    }

    /**
     * Download Pre-filled Excel/CSV Grading Sheet Template matching DepEd Grade-Level Subjects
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
        $curriculum = $this->getDepEdCurriculumForGrade($schoolClass->grade_level);

        $termSlug = match ($quarter) {
            '1st' => 'Term_1',
            '2nd' => 'Term_2',
            '3rd' => 'Term_3',
        };

        if ($curriculum['is_grade1']) {
            $existingReports = Grade1TermReport::where('class_id', $schoolClass->id)
                ->where('term', $quarter)
                ->where('school_year', '2026-2027')
                ->get()
                ->keyBy('student_id');

            $filename = str_replace(' ', '_', $schoolClass->class_name) . "_{$termSlug}_DepEd_SF9.csv";

            return response()->streamDownload(function () use ($students, $existingReports) {
                $handle = fopen('php://output', 'w');
                fwrite($handle, "\xEF\xBB\xBF");
                fputcsv($handle, [
                    'LRN',
                    'Student Name',
                    'Reading and Literacy (A-E)',
                    'Language (A-E)',
                    'Mathematics (A-E)',
                    'GMRC (A-E)',
                    'Makabansa (A-E)',
                    'What Your Child Can Do (Mga Nagagawa)',
                    'What Your Child Is Learning to Improve (Dapat Linangin)',
                ]);

                foreach ($students as $student) {
                    $rep = $existingReports->get($student->id);
                    fputcsv($handle, [
                        $student->lrn,
                        $student->last_name . ', ' . $student->first_name,
                        $rep?->reading_literacy ?? '',
                        $rep?->language ?? '',
                        $rep?->mathematics ?? '',
                        $rep?->gmrc ?? '',
                        $rep?->makabansa ?? '',
                        $rep?->strengths ?? '',
                        $rep?->improvements ?? '',
                    ]);
                }

                fclose($handle);
            }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $subjects = $curriculum['subjects'];

        $existingGrades = Grade::where('class_id', $schoolClass->id)
            ->where('quarter', $quarter)
            ->where('school_year', '2026-2027')
            ->get()
            ->groupBy('student_id')
            ->map(fn ($items) => $items->keyBy('subject'));

        $filename = str_replace(' ', '_', $schoolClass->class_name) . "_{$termSlug}_DepEd_Grades.csv";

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
     * Upload & Import Grades (or Grade 1 Narratives & Ratings) from Excel/CSV File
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
        $curriculum = $this->getDepEdCurriculumForGrade($schoolClass->grade_level);

        $file = $request->file('grades_file');
        $extension = strtolower($file->getClientOriginalExtension());

        $rows = [];
        if (in_array($extension, ['csv', 'txt'])) {
            $handle = fopen($file->getRealPath(), 'r');
            $firstLine = fgets($handle);
            $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
            rewind($handle);

            while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
                if (! empty($data)) {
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
                        if (! empty($rowValues)) {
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
                'grades_file' => 'The uploaded file is empty or missing student rows.',
            ]);
        }

        $studentsByLrn = $schoolClass->students()->get()->keyBy(fn ($s) => trim((string) $s->lrn));
        $importedCount = 0;

        // Grade 1 Descriptive + A-E Competency Import
        if ($curriculum['is_grade1']) {
            foreach (array_slice($rows, 1) as $row) {
                $lrn = trim((string) ($row[0] ?? ''));
                if ($lrn === '' || ! $studentsByLrn->has($lrn)) {
                    continue;
                }

                $student = $studentsByLrn->get($lrn);
                $cleanLetter = fn ($v) => in_array(strtoupper(trim((string) $v)), ['A', 'B', 'C', 'D', 'E'], true)
                    ? strtoupper(trim((string) $v))
                    : null;

                Grade1TermReport::updateOrCreate(
                    [
                        'student_id' => $student->id,
                        'term' => $quarter,
                        'school_year' => $schoolYear,
                    ],
                    [
                        'class_id' => $schoolClass->id,
                        'teacher_id' => $teacher->id,
                        'reading_literacy' => $cleanLetter($row[2] ?? ''),
                        'language' => $cleanLetter($row[3] ?? ''),
                        'mathematics' => $cleanLetter($row[4] ?? ''),
                        'gmrc' => $cleanLetter($row[5] ?? ''),
                        'makabansa' => $cleanLetter($row[6] ?? ''),
                        'strengths' => filled($row[7] ?? null) ? trim((string) $row[7]) : null,
                        'improvements' => filled($row[8] ?? null) ? trim((string) $row[8]) : null,
                    ]
                );

                $importedCount++;
            }

            return redirect()->route('teacher.grades.index', [
                'class_id' => $schoolClass->id,
                'quarter' => $quarter,
            ])->with('success', "Successfully imported {$importedCount} Grade 1 learner report(s)!");
        }

        // Grades 2 - 6 Numerical Subject Grades Import
        $headers = array_map(fn ($h) => trim((string) $h), $rows[0]);
        $subjectColumns = [];
        for ($i = 2; $i < count($headers); $i++) {
            if ($headers[$i] !== '') {
                $subjectColumns[$i] = $headers[$i];
            }
        }

        if (empty($subjectColumns)) {
            return back()->withErrors([
                'grades_file' => 'No subject columns found. Please use the provided DepEd SF9 template.',
            ]);
        }

        foreach (array_slice($rows, 1) as $row) {
            $lrn = trim((string) ($row[0] ?? ''));
            if ($lrn === '' || ! $studentsByLrn->has($lrn)) {
                continue;
            }

            $student = $studentsByLrn->get($lrn);

            foreach ($subjectColumns as $colIdx => $subjectName) {
                $rawGrade = trim((string) ($row[$colIdx] ?? ''));
                if ($rawGrade === '' || ! is_numeric($rawGrade)) {
                    continue;
                }

                $numericGrade = round((float) $rawGrade, 2);
                $descInfo = self::getDepEdDescriptor($numericGrade);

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
                        'remarks' => $descInfo['remarks'],
                    ]
                );

                $importedCount++;
            }
        }

        return redirect()->route('teacher.grades.index', [
            'class_id' => $schoolClass->id,
            'quarter' => $quarter,
        ])->with('success', "Successfully imported {$importedCount} subject grade(s) for {$schoolClass->class_name}!");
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