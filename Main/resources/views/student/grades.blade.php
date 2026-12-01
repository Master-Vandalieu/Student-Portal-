<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ginatilan Elementary School - Official SF9 Report Card</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brandTeal: '#459885',
                        brandTealHover: '#377A6B',
                        darkText: '#2D3748',
                        kidPurple: '#C084FC',
                        kidPink: '#F472B6',
                        kidYellow: '#FDE047',
                        kidGreen: '#4ADE80',
                        kidOrange: '#FB923C',
                        kidBlue: '#38BDF8'
                    },
                    fontFamily: {
                        sans: ['Fredoka', 'sans-serif']
                    }
                }
            }
        }
    </script>
    <style>
        .custom-scrollbar::-webkit-scrollbar { width: 4px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.15); border-radius: 4px; }

        .sf9-paper {
            font-family: "Times New Roman", Times, Georgia, serif;
            color: #0f172a;
        }
        .sf9-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
        }
        .sf9-table th,
        .sf9-table td {
            border: 1px solid #1e293b;
            padding: 5px 7px;
        }
        .sf9-table th {
            background-color: #f8fafc;
            font-weight: 700;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 10mm 12mm;
            }
            body {
                background: #ffffff !important;
            }
            .no-print {
                display: none !important;
            }
            .print-wrapper {
                padding: 0 !important;
                margin: 0 !important;
                max-width: 100% !important;
                background: #ffffff !important;
                box-shadow: none !important;
                border: none !important;
            }
            .sf9-paper {
                box-shadow: none !important;
                border: none !important;
                padding: 0 !important;
            }
        }
    </style>
</head>
@php
    $user = Auth::user();
    $schoolYear = '2026-2027';

    $studentRecord = \App\Models\Student::with(['schoolClass.teacher'])
        ->when($user?->lrn, function ($q) use ($user) {
            $q->where('lrn', $user->lrn);
        }, function ($q) use ($user) {
            $q->whereRaw("CONCAT(first_name, ' ', IFNULL(CONCAT(middle_name, ' '), ''), last_name) = ?", [$user?->name])
              ->orWhereRaw("CONCAT(first_name, ' ', last_name) = ?", [$user?->name]);
        })
        ->first();

    $schoolClass = $studentRecord?->schoolClass;
    $gradeLevel = trim((string) ($schoolClass?->grade_level ?? 'Grade 1'));
    $sectionName = $schoolClass?->section ?? $schoolClass?->class_name ?? 'Section A';
    $adviser = $schoolClass?->teacher;
    $adviserName = $adviser
        ? trim($adviser->first_name . ' ' . $adviser->last_name)
        : 'Unassigned Teacher';

    $normalizedGrade = strtolower($gradeLevel);
    $isGrade1 = str_contains($normalizedGrade, 'grade 1') || $normalizedGrade === '1';
    $isGrade2 = str_contains($normalizedGrade, 'grade 2') || $normalizedGrade === '2';
    $isGrade3 = str_contains($normalizedGrade, 'grade 3') || $normalizedGrade === '3';

    // DepEd SF9 Three-Term Subjects by Grade Level
    if ($isGrade1) {
        $subjects = [];
    } elseif ($isGrade2) {
        $subjects = ['Filipino', 'English', 'Mathematics', 'MAKABANSA', 'GMRC'];
    } elseif ($isGrade3) {
        $subjects = ['Filipino', 'English', 'Mathematics', 'Science', 'MAKABANSA', 'GMRC'];
    } else {
        $subjects = [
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
        ];
    }

    // Grade 1 Descriptive Narratives & A-E Competency Reports
    $grade1Reports = ($studentRecord && $isGrade1)
        ? \App\Models\Grade1TermReport::where('student_id', $studentRecord->id)
            ->where('school_year', $schoolYear)
            ->get()
            ->keyBy('term')
        : collect();

    // Grades 2-6 Numerical Subject Grades across Terms 1, 2, 3
    $subjectRows = [];
    $generalAverage = null;
    $generalDescriptor = ['descriptor' => '—', 'remarks' => '—', 'passed' => null];

    if ($studentRecord && ! $isGrade1) {
        $allGrades = \App\Models\Grade::where('student_id', $studentRecord->id)
            ->where('school_year', $schoolYear)
            ->get()
            ->groupBy('subject')
            ->map(fn ($items) => $items->keyBy('quarter'));

        $finalGradesForGenAvg = [];

        foreach ($subjects as $subject) {
            $byTerm = $allGrades->get($subject) ?? collect();
            $t1 = $byTerm->get('1st')?->quarterly_grade;
            $t2 = $byTerm->get('2nd')?->quarterly_grade;
            $t3 = $byTerm->get('3rd')?->quarterly_grade;

            $available = array_filter([$t1, $t2, $t3], fn ($v) => $v !== null);
            $final = count($available) > 0
                ? round(array_sum(array_map('floatval', $available)) / count($available), 0)
                : null;

            $desc = \App\Http\Controllers\TeacherController::getDepEdDescriptor($final);

            $subjectRows[] = [
                'subject' => $subject,
                'is_sub' => in_array($subject, ['Music and Arts', 'Physical Education and Health'], true),
                't1' => $t1 !== null ? round((float) $t1) : null,
                't2' => $t2 !== null ? round((float) $t2) : null,
                't3' => $t3 !== null ? round((float) $t3) : null,
                'final' => $final,
                'remarks' => $desc['remarks'],
            ];

            if ($final !== null && ! in_array($subject, ['Music and Arts', 'Physical Education and Health'], true)) {
                $finalGradesForGenAvg[] = $final;
            }
        }

        if (count($finalGradesForGenAvg) > 0) {
            $generalAverage = round(array_sum($finalGradesForGenAvg) / count($finalGradesForGenAvg), 0);
            $generalDescriptor = \App\Http\Controllers\TeacherController::getDepEdDescriptor($generalAverage);
        }
    }

    // Auto-compute Monthly Attendance Record (Jun - Apr)
    $months = [
        6 => 'Jun', 7 => 'Jul', 8 => 'Aug', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov',
        12 => 'Dec', 1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
    ];

    $attendanceRows = $studentRecord?->class_id
        ? \App\Models\Attendance::where('student_id', $studentRecord->id)->get()
        : collect();

    $attendanceByMonth = [];
    $totalClassDays = 0;
    $totalPresent = 0;
    $totalAbsent = 0;

    foreach ($months as $monthNum => $label) {
        $records = $attendanceRows->filter(
            fn ($r) => (int) \Carbon\Carbon::parse($r->attendance_date)->month === $monthNum
        );

        $classDays = $records->count();
        $present = $records->whereIn('status', ['present', 'late'])->count();
        $absent = $records->where('status', 'absent')->count();

        $attendanceByMonth[$monthNum] = [
            'label' => $label,
            'class_days' => $classDays ?: '',
            'present' => $classDays ? $present : '',
            'absent' => $classDays ? $absent : '',
        ];

        $totalClassDays += $classDays;
        $totalPresent += $present;
        $totalAbsent += $absent;
    }

    $fullName = $studentRecord
        ? trim($studentRecord->last_name . ', ' . $studentRecord->first_name . ' ' . ($studentRecord->middle_name ?? ''))
        : ($user?->name ?? 'Learner');
    $age = $studentRecord?->birth_date
        ? \Carbon\Carbon::parse($studentRecord->birth_date)->age
        : ($studentRecord?->age ?? '—');
    $sex = $studentRecord?->gender ?? $studentRecord?->sex ?? '—';
@endphp
<body class="bg-gradient-to-br from-teal-300 via-sky-400 to-pink-200 min-h-screen text-darkText font-sans antialiased overflow-x-hidden"
      x-data="{
          selectedQuarter: ['q1', 'q2', 'q3'].includes(new URLSearchParams(window.location.search).get('quarter')) ? new URLSearchParams(window.location.search).get('quarter') : 'all',
          showModal: false,
          showTeacherModal: false,
          showScheduleModal: false,
          showHelpModal: false,
          showToast: false,
          teacherMessage: '',
          stars: 125,
          sidebarCollapsed: localStorage.getItem('gradely_student_sidebar_collapsed') === 'true',
          mobileSidebarOpen: false,
          showQuickFind: false,
          quickSearchQuery: '',
          toggleSidebar() {
              this.sidebarCollapsed = !this.sidebarCollapsed;
              localStorage.setItem('gradely_student_sidebar_collapsed', this.sidebarCollapsed);
          },
          sendTeacherMessage() {
              if (this.teacherMessage.trim() === '') return;
              this.showTeacherModal = false;
              this.teacherMessage = '';
              this.showToast = true;
              setTimeout(() => { this.showToast = false; }, 3500);
          }
      }">

    <!-- Global Modals -->
    <div class="no-print">
        @include('student.partials.student-modals', [
            'adviserName' => $adviserName,
            'gradeLevel' => $gradeLevel,
            'sectionName' => $sectionName,
        ])
        @include('student.partials.quick-find')
    </div>

    <!-- Layout Wrapper with Sidebar -->
    <div class="min-h-screen flex flex-row relative">

        <!-- Desktop Sidebar -->
        <div class="no-print hidden md:block shrink-0 sticky top-0 h-screen">
            @include('student.partials.sidebar', ['active' => 'grades'])
        </div>

        <!-- Mobile Drawer Sidebar -->
        <div x-show="mobileSidebarOpen"
             x-transition.opacity
             class="no-print md:hidden fixed inset-0 z-50 flex"
             style="display: none;">
            <div @click="mobileSidebarOpen = false" class="fixed inset-0 bg-black/60 backdrop-blur-xs"></div>
            <div class="relative flex-1 flex flex-col max-w-[270px] w-full h-full z-10 shadow-2xl">
                <button @click="mobileSidebarOpen = false"
                        class="absolute top-3 right-3 z-50 h-8 w-8 rounded-full bg-slate-800/80 text-white flex items-center justify-center border border-white/20 cursor-pointer shadow-md">
                    ✕
                </button>
                @include('student.partials.sidebar', ['active' => 'grades'])
            </div>
        </div>

        <!-- Main Content Column -->
        <div class="flex-1 flex flex-col min-w-0 min-h-screen">

            <!-- Mobile Header Bar -->
            <div class="no-print md:hidden flex items-center justify-between px-4 py-3 bg-[#101a2a] text-white shadow-md sticky top-0 z-30 border-b border-white/10">
                <div class="flex items-center space-x-3">
                    <button @click="mobileSidebarOpen = true"
                            class="p-2 rounded-xl bg-white/10 hover:bg-white/20 text-white cursor-pointer focus:outline-none">
                        <i class="fa-solid fa-bars text-lg"></i>
                    </button>
                    <div class="flex items-center space-x-2 bg-[#00adef] px-3 py-1.5 rounded-xl text-white shadow-xs">
                        <span class="text-xs font-bold">Student</span>
                    </div>
                </div>
                <button @click="window.print()" class="px-3 py-1.5 rounded-xl bg-white/15 text-white text-xs font-bold cursor-pointer">
                    <i class="fa-solid fa-print"></i> Print SF9
                </button>
            </div>

            <!-- Page Main Content -->
            <main class="print-wrapper flex-1 p-3 sm:p-6 lg:p-8 flex justify-center items-start">
                <div class="print-wrapper w-full max-w-5xl bg-white/75 backdrop-blur-xl rounded-[2.5rem] shadow-2xl p-5 sm:p-8 border border-white flex flex-col gap-5">

                    <!-- Compact Single-Row Top Action Bar (Hidden on Print) -->
                    <header class="no-print bg-white/90 backdrop-blur-md rounded-2xl px-4 py-3.5 text-darkText flex flex-col lg:flex-row lg:items-center justify-between gap-3 border border-white shadow-sm">
                        <div class="flex items-center gap-3 min-w-0">
                            <img src="{{ asset('images/school-logo2.png') }}" alt="School Logo" class="w-11 h-11 shrink-0 rounded-full border-2 border-white shadow-sm object-cover bg-white">
                            <div class="min-w-0">
                                <h1 class="text-lg sm:text-xl font-bold text-slate-800 leading-tight truncate">My Official DepEd SF9 Report Card</h1>
                                <p class="text-[11px] text-teal-800 font-semibold uppercase tracking-wider truncate">
                                    Ginatilan Elementary School &bull; {{ $gradeLevel }} - {{ $sectionName }} &bull; SY {{ $schoolYear }}
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0">
                            <button type="button" onclick="window.print()"
                                    class="bg-teal-600 hover:bg-teal-700 text-white font-bold px-3 py-1.5 rounded-xl shadow-xs transition inline-flex items-center gap-1.5 text-xs whitespace-nowrap cursor-pointer">
                                <i class="fa-solid fa-print text-[11px]"></i>
                                <span>Print / Save SF9</span>
                            </button>

                            <a href="{{ route('student.sf9') }}" target="_blank"
                               class="bg-slate-900 hover:bg-slate-800 text-white font-bold px-3 py-1.5 rounded-xl shadow-xs transition inline-flex items-center gap-1.5 text-xs whitespace-nowrap">
                                <i class="fa-solid fa-file-pdf text-[11px]"></i>
                                <span>Full A4</span>
                            </a>

                            <a href="{{ route('student.dashboard') }}"
                               class="bg-white hover:bg-slate-50 text-slate-700 font-bold px-3 py-1.5 rounded-xl border border-slate-200 shadow-2xs transition inline-flex items-center gap-1.5 text-xs whitespace-nowrap">
                                <i class="fa-solid fa-arrow-left text-[11px]"></i>
                                <span>Dashboard</span>
                            </a>
                        </div>
                    </header>

                    <!-- Term Filter Pills (Hidden on Print so Print always outputs complete SF9) -->
                    <div class="no-print flex flex-wrap items-center justify-between gap-2 bg-white/80 px-4 py-2.5 rounded-2xl border border-white shadow-xs">
                        <span class="text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                            <i class="fa-solid fa-filter text-teal-600 mr-1"></i> Highlight Term:
                        </span>
                        <div class="flex flex-wrap gap-1.5">
                            <button type="button" @click="selectedQuarter = 'all'"
                                    :class="selectedQuarter === 'all' ? 'bg-teal-600 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                                    class="px-3 py-1 rounded-lg text-xs font-bold transition cursor-pointer">
                                Complete SF9 (All Terms)
                            </button>
                            <button type="button" @click="selectedQuarter = 'q1'"
                                    :class="selectedQuarter === 'q1' ? 'bg-teal-600 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                                    class="px-3 py-1 rounded-lg text-xs font-bold transition cursor-pointer">
                                🥇 Term 1
                            </button>
                            <button type="button" @click="selectedQuarter = 'q2'"
                                    :class="selectedQuarter === 'q2' ? 'bg-teal-600 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                                    class="px-3 py-1 rounded-lg text-xs font-bold transition cursor-pointer">
                                🥈 Term 2
                            </button>
                            <button type="button" @click="selectedQuarter = 'q3'"
                                    :class="selectedQuarter === 'q3' ? 'bg-teal-600 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                                    class="px-3 py-1 rounded-lg text-xs font-bold transition cursor-pointer">
                                🥉 Term 3
                            </button>
                        </div>
                    </div>

                    <!-- ================================================================= -->
                    <!-- OFFICIAL PRE-FILLED DEPED SF9 REPORT CARD SHEET                   -->
                    <!-- ================================================================= -->
                    <div class="sf9-paper bg-white rounded-2xl border border-slate-300 shadow-lg p-6 sm:p-10">

                        <!-- DepEd Header -->
                        <div class="flex items-center justify-between border-b-2 border-slate-900 pb-3 mb-4">
                            <div class="w-20 text-left text-[10px] font-bold uppercase tracking-wider">
                                DepEd Form 9
                            </div>

                            <div class="text-center leading-tight">
                                <p class="text-xs">Republic of the Philippines</p>
                                <p class="text-sm font-bold uppercase">Department of Education</p>
                                <p class="text-[11px]">Region XII &bull; Division of Cotabato &bull; Kabacan District</p>
                                <p class="text-base font-bold uppercase mt-0.5">Ginatilan Elementary School</p>
                            </div>

                            <div class="w-20 text-right text-[10px] font-bold">
                                SY {{ $schoolYear }}
                            </div>
                        </div>

                        <!-- Title -->
                        <div class="text-center mb-4">
                            <h2 class="text-base font-bold uppercase tracking-wider">LEARNER'S PERFORMANCE REPORT</h2>
                            <p class="text-xs font-bold">School Year {{ $schoolYear }}</p>
                        </div>

                        <!-- Learner Details -->
                        <div class="text-xs space-y-2 mb-4">
                            <div class="grid grid-cols-12 gap-2">
                                <div class="col-span-12 sm:col-span-7">
                                    <span class="font-bold">Name:</span>
                                    <span class="inline-block border-b border-slate-800 px-2 min-w-[200px] font-bold uppercase">{{ $fullName }}</span>
                                </div>
                                <div class="col-span-6 sm:col-span-2">
                                    <span class="font-bold">Age:</span>
                                    <span class="inline-block border-b border-slate-800 px-2 min-w-[36px] text-center">{{ $age }}</span>
                                </div>
                                <div class="col-span-6 sm:col-span-3">
                                    <span class="font-bold">Sex:</span>
                                    <span class="inline-block border-b border-slate-800 px-2 min-w-[60px] text-center">{{ $sex }}</span>
                                </div>
                            </div>
                            <div class="grid grid-cols-12 gap-2">
                                <div class="col-span-12 sm:col-span-5">
                                    <span class="font-bold">LRN:</span>
                                    <span class="inline-block border-b border-slate-800 px-2 min-w-[130px] font-mono font-bold">{{ $studentRecord?->lrn ?? '—' }}</span>
                                </div>
                                <div class="col-span-6 sm:col-span-3">
                                    <span class="font-bold">Grade:</span>
                                    <span class="inline-block border-b border-slate-800 px-2 min-w-[65px] text-center font-bold">{{ $gradeLevel }}</span>
                                </div>
                                <div class="col-span-6 sm:col-span-4">
                                    <span class="font-bold">Section:</span>
                                    <span class="inline-block border-b border-slate-800 px-2 min-w-[95px] text-center font-bold">{{ $sectionName }}</span>
                                </div>
                            </div>
                        </div>

                        @if($isGrade1)
                            <!-- ========================================================= -->
                            <!-- GRADE 1 DESCRIPTIVE & A-E COMPETENCY REPORT CARD          -->
                            <!-- ========================================================= -->
                            <div class="text-[11px] leading-snug mb-4 text-justify border border-slate-300 bg-slate-50/70 p-3">
                                <p class="font-bold mb-1">Dear Parents/Guardian,</p>
                                <p class="indent-6">
                                    This report card provides a descriptive account of your child’s learning progress for each term. It highlights what your child can already do, what they are currently developing and how they can be further supported.
                                </p>
                                <p class="indent-6 mt-1">
                                    This report is based on varied evidence of learning, including classroom activities, observations, learner outputs, and assessments. It is designed to give a clearer and more meaningful understanding of your child’s development rather than relying on numerical or letter grades.
                                </p>
                            </div>

                            @php
                                $grade1Terms = [
                                    ['key' => '1st', 'q' => 'q1', 'heading' => 'TERM 1 (UNANG TERMINO)'],
                                    ['key' => '2nd', 'q' => 'q2', 'heading' => 'TERM 2 (IKALAWANG TERMINO)'],
                                    ['key' => '3rd', 'q' => 'q3', 'heading' => 'TERM 3 (IKATLONG TERMINO)'],
                                ];
                            @endphp

                            @foreach($grade1Terms as $tInfo)
                                @php
                                    $rep = $grade1Reports->get($tInfo['key']);
                                @endphp
                                <div class="mb-3 transition"
                                     :class="selectedQuarter !== 'all' && selectedQuarter !== '{{ $tInfo['q'] }}' ? 'opacity-45 print:opacity-100' : ''">
                                    <table class="sf9-table">
                                        <thead>
                                            <tr>
                                                <th colspan="2" class="text-left uppercase bg-slate-100">{{ $tInfo['heading'] }}</th>
                                            </tr>
                                            <tr>
                                                <th class="w-1/2 text-center">What your child can do<br><span class="font-normal italic">(Mga Nagagawa)</span></th>
                                                <th class="w-1/2 text-center">What your child is learning to improve<br><span class="font-normal italic">(Dapat Linangin)</span></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td class="!align-middle !text-center h-16 !p-3 !text-base !font-bold !text-slate-950 !leading-relaxed">
                                                    {{ $rep?->strengths ?: ' ' }}
                                                </td>
                                                <td class="!align-middle !text-center h-16 !p-3 !text-base !font-bold !text-slate-950 !leading-relaxed">
                                                    {{ $rep?->improvements ?: ' ' }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td colspan="2" class="text-[10.5px] py-1.5">
                                                    <span class="font-bold">Parent's / Guardian's Signature:</span>
                                                    <span class="inline-block border-b border-slate-800 w-64 ml-2"></span>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            @endforeach

                            <!-- Competency Monitoring Summary (A - E) -->
                            <div class="mb-3">
                                <p class="text-[11px] font-bold uppercase mb-1">MONITORING OF CORE LEARNING COMPETENCIES (A–E)</p>
                                <table class="sf9-table text-center">
                                    <thead>
                                        <tr>
                                            <th class="text-left">Learning Competency Area</th>
                                            <th class="w-20" :class="selectedQuarter === 'q1' ? 'bg-teal-100' : ''">Term 1</th>
                                            <th class="w-20" :class="selectedQuarter === 'q2' ? 'bg-teal-100' : ''">Term 2</th>
                                            <th class="w-20" :class="selectedQuarter === 'q3' ? 'bg-teal-100' : ''">Term 3</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach([
                                            'reading_literacy' => 'Reading and Literacy',
                                            'language' => 'Language',
                                            'mathematics' => 'Mathematics',
                                            'gmrc' => 'Good Manners and Right Conduct (GMRC)',
                                            'makabansa' => 'Makabansa',
                                        ] as $field => $compLabel)
                                            <tr>
                                                <td class="text-left font-bold">{{ $compLabel }}</td>
                                                <td class="!text-sm !font-extrabold" :class="selectedQuarter === 'q1' ? 'bg-teal-50/70' : ''">{{ $grade1Reports->get('1st')?->$field ?? '—' }}</td>
                                                <td class="!text-sm !font-extrabold" :class="selectedQuarter === 'q2' ? 'bg-teal-50/70' : ''">{{ $grade1Reports->get('2nd')?->$field ?? '—' }}</td>
                                                <td class="!text-sm !font-extrabold" :class="selectedQuarter === 'q3' ? 'bg-teal-50/70' : ''">{{ $grade1Reports->get('3rd')?->$field ?? '—' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <!-- Performance Level Key (A - E) -->
                            <div class="mb-4">
                                <p class="text-[11px] font-bold uppercase mb-1">PERFORMANCE LEVEL IN MONITORING</p>
                                <table class="sf9-table text-[10px]">
                                    <thead>
                                        <tr>
                                            <th class="w-20 text-center">Letter Grade</th>
                                            <th class="w-40 text-center">Descriptor</th>
                                            <th class="text-left">Description</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td class="text-center font-bold">A</td>
                                            <td class="text-center font-bold">Advancing (Namumukod-tangi)</td>
                                            <td>Consistently demonstrates skills and understanding beyond expectations; applies learning independently and confidently.</td>
                                        </tr>
                                        <tr>
                                            <td class="text-center font-bold">B</td>
                                            <td class="text-center font-bold">Benchmarking (Napapamalas)</td>
                                            <td>Meets expected learning standards; demonstrates skills and understanding with consistency.</td>
                                        </tr>
                                        <tr>
                                            <td class="text-center font-bold">C</td>
                                            <td class="text-center font-bold">Connecting (Natutungo)</td>
                                            <td>Shows developing understanding and skills; requires minimal guidance.</td>
                                        </tr>
                                        <tr>
                                            <td class="text-center font-bold">D</td>
                                            <td class="text-center font-bold">Developing (Napapaunlad)</td>
                                            <td>Demonstrates emerging skills and understanding; requires regular guidance and support.</td>
                                        </tr>
                                        <tr>
                                            <td class="text-center font-bold">E</td>
                                            <td class="text-center font-bold">Emerging (Nagsisimula)</td>
                                            <td>Beginning to demonstrate basic skills; requires close supervision and targeted intervention.</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                        @else
                            <!-- ========================================================= -->
                            <!-- GRADES 2 - 6 THREE-TERM NUMERICAL REPORT CARD             -->
                            <!-- ========================================================= -->
                            <div class="text-[11px] leading-snug mb-3 text-justify">
                                <p class="font-bold">Dear Parents,</p>
                                <p class="indent-6">
                                    This Performance Report shows the ability and progress your child has made in the different learning areas as well as his/her core values. The school welcomes you should you desire to know more about your child's progress.
                                </p>
                            </div>

                            <p class="text-xs font-bold uppercase mb-1">LEARNING PROGRESS AND ACHIEVEMENT</p>
                            <div class="overflow-x-auto mb-4">
                                <table class="sf9-table">
                                    <thead>
                                        <tr>
                                            <th rowspan="2" class="text-left">Learning Areas</th>
                                            <th colspan="3" class="text-center">TERM</th>
                                            <th rowspan="2" class="w-24 text-center">Final Grade</th>
                                            <th rowspan="2" class="w-28 text-center">Remarks</th>
                                        </tr>
                                        <tr>
                                            <th class="w-14 text-center" :class="selectedQuarter === 'q1' ? 'bg-teal-100' : ''">1</th>
                                            <th class="w-14 text-center" :class="selectedQuarter === 'q2' ? 'bg-teal-100' : ''">2</th>
                                            <th class="w-14 text-center" :class="selectedQuarter === 'q3' ? 'bg-teal-100' : ''">3</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($subjectRows as $row)
                                            <tr>
                                                <td class="{{ $row['is_sub'] ? 'pl-6 italic' : 'font-bold' }}">
                                                    {{ $row['subject'] }}
                                                </td>
                                                <td class="text-center" :class="selectedQuarter === 'q1' ? 'bg-teal-50/70 font-bold' : ''">{{ $row['t1'] ?? '' }}</td>
                                                <td class="text-center" :class="selectedQuarter === 'q2' ? 'bg-teal-50/70 font-bold' : ''">{{ $row['t2'] ?? '' }}</td>
                                                <td class="text-center" :class="selectedQuarter === 'q3' ? 'bg-teal-50/70 font-bold' : ''">{{ $row['t3'] ?? '' }}</td>
                                                <td class="text-center font-bold">{{ $row['final'] ?? '' }}</td>
                                                <td class="text-center font-bold">{{ $row['remarks'] !== '—' ? $row['remarks'] : '' }}</td>
                                            </tr>
                                        @endforeach
                                        <tr>
                                            <td colspan="4" class="text-right font-bold uppercase bg-slate-50">General Average</td>
                                            <td class="text-center font-bold bg-slate-50">{{ $generalAverage ?? '' }}</td>
                                            <td class="text-center font-bold bg-slate-50">
                                                {{ $generalDescriptor['remarks'] !== '—' ? $generalDescriptor['remarks'] : '' }}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Performance Descriptors (5-Tier DepEd Scale) -->
                            <p class="text-[11px] font-bold uppercase mb-1">PERFORMANCE DESCRIPTORS</p>
                            <table class="sf9-table mb-4 text-center text-[10.5px]">
                                <thead>
                                    <tr>
                                        <th>Grading Scale</th>
                                        <th>Description</th>
                                        <th>Remarks</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr><td>90–100</td><td class="font-bold">Advancing</td><td>Passed</td></tr>
                                    <tr><td>80–89</td><td class="font-bold">Benchmarking</td><td>Passed</td></tr>
                                    <tr><td>75–79</td><td class="font-bold">Connecting</td><td>Passed</td></tr>
                                    <tr><td>65–74</td><td class="font-bold">Developing</td><td>Failed</td></tr>
                                    <tr><td>0–64</td><td class="font-bold">Emerging</td><td>Failed</td></tr>
                                </tbody>
                            </table>
                        @endif

                        <!-- ========================================================= -->
                        <!-- ATTENDANCE RECORD (Jun - Apr)                             -->
                        <!-- ========================================================= -->
                        <p class="text-[11px] font-bold uppercase mb-1">ATTENDANCE RECORD</p>
                        <div class="overflow-x-auto mb-4">
                            <table class="sf9-table text-center text-[10px]">
                                <thead>
                                    <tr>
                                        <th class="text-left w-36">Month</th>
                                        @foreach($attendanceByMonth as $m)
                                            <th>{{ $m['label'] }}</th>
                                        @endforeach
                                        <th class="w-14">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td class="text-left font-bold">No. of Class Days</td>
                                        @foreach($attendanceByMonth as $m)
                                            <td>{{ $m['class_days'] }}</td>
                                        @endforeach
                                        <td class="font-bold">{{ $totalClassDays ?: '' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="text-left font-bold">No. of Days Present</td>
                                        @foreach($attendanceByMonth as $m)
                                            <td>{{ $m['present'] }}</td>
                                        @endforeach
                                        <td class="font-bold">{{ $totalClassDays ? $totalPresent : '' }}</td>
                                    </tr>
                                    <tr>
                                        <td class="text-left font-bold">No. of Days Absent</td>
                                        @foreach($attendanceByMonth as $m)
                                            <td>{{ $m['absent'] }}</td>
                                        @endforeach
                                        <td class="font-bold">{{ $totalClassDays ? $totalAbsent : '' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        @if(! $isGrade1)
                            <div class="grid grid-cols-12 gap-3 mb-4 text-[10.5px]">
                                <div class="col-span-12 sm:col-span-7 border border-slate-800 p-2.5 min-h-[72px]">
                                    <p class="font-bold uppercase mb-1">TEACHER'S COMMENTS / REMARKS</p>
                                </div>
                                <div class="col-span-12 sm:col-span-5">
                                    <table class="sf9-table text-[10px]">
                                        <thead>
                                            <tr><th colspan="2">PARENTS / GUARDIAN'S SIGNATURE</th></tr>
                                        </thead>
                                        <tbody>
                                            <tr><td class="w-16 font-bold">Term 1</td><td class="h-5"></td></tr>
                                            <tr><td class="font-bold">Term 2</td><td class="h-5"></td></tr>
                                            <tr><td class="font-bold">Term 3</td><td class="h-5"></td></tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif

                        <!-- Certificate of Transfer & Signatories -->
                        <div class="border-t border-slate-800 pt-3 text-[10.5px] space-y-2.5">
                            <p class="font-bold uppercase text-center">CERTIFICATE OF TRANSFER</p>
                            <p class="text-center">
                                This is to certify that the above-named learner has satisfactorily completed the requirements for the grade level indicated.
                            </p>
                            <div class="flex flex-wrap justify-between gap-2 px-4">
                                <span>Admitted to Grade: <span class="inline-block border-b border-slate-800 w-24"></span></span>
                                <span>Eligible for Admission to Grade: <span class="inline-block border-b border-slate-800 w-24"></span></span>
                            </div>

                            <div class="grid grid-cols-2 gap-8 pt-4 text-center">
                                <div>
                                    <p class="font-bold uppercase border-b border-slate-800 mx-6 pb-0.5">&nbsp;</p>
                                    <p class="font-bold">School Head</p>
                                </div>
                                <div>
                                    <p class="font-bold uppercase border-b border-slate-800 mx-6 pb-0.5">{{ $adviserName }}</p>
                                    <p class="font-bold">Adviser</p>
                                </div>
                            </div>

                            <div class="pt-2 border-t border-dashed border-slate-400">
                                <p class="font-bold uppercase text-center mb-1">CANCELLATION OF ELIGIBILITY TO TRANSFER</p>
                                <div class="flex flex-wrap justify-between gap-2 px-4">
                                    <span>Admitted in: <span class="inline-block border-b border-slate-800 w-48"></span></span>
                                    <span>Date: <span class="inline-block border-b border-slate-800 w-32"></span></span>
                                </div>
                                <div class="w-1/2 mx-auto text-center pt-4">
                                    <p class="border-b border-slate-800 mx-6 pb-0.5">&nbsp;</p>
                                    <p class="font-bold">School Head</p>
                                </div>
                            </div>
                        </div>

                    </div>

                </div>
            </main>
        </div>

    </div>

</body>
</html>