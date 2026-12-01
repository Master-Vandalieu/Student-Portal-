<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DepEd SF9 — {{ $student->last_name }}, {{ $student->first_name }} ({{ $schoolYear }})</title>
    @vite(['resources/css/app.css'])
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 14mm;
        }
        body {
            font-family: "Times New Roman", Times, Georgia, serif;
            color: #0f172a;
            background: #f1f5f9;
        }
        .sf9-sheet {
            width: 210mm;
            min-height: 297mm;
            margin: 16px auto;
            background: #ffffff;
            padding: 12mm 14mm;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.12);
        }
        .sf9-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10.5px;
        }
        .sf9-table th,
        .sf9-table td {
            border: 1px solid #1e293b;
            padding: 4px 6px;
        }
        .sf9-table th {
            background-color: #f8fafc;
            font-weight: 700;
        }
        @media print {
            body {
                background: #ffffff !important;
                margin: 0 !important;
            }
            .no-print {
                display: none !important;
            }
            .sf9-sheet {
                width: 100%;
                min-height: auto;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>

    <!-- Top Print Action Bar (Hidden when printing) -->
    <div class="no-print max-w-[210mm] mx-auto mt-4 mb-2 flex items-center justify-between bg-slate-900 text-white px-5 py-3 rounded-2xl shadow-md font-sans">
        <div class="text-xs">
            <span class="font-extrabold text-sky-400">DepEd School Form 9 (Three-Term)</span>
            <span class="mx-2 text-slate-500">|</span>
            <span>{{ $student->last_name }}, {{ $student->first_name }} ({{ $schoolClass?->class_name ?? 'Unassigned' }})</span>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="window.history.back()"
                    class="px-3.5 py-1.5 rounded-xl bg-slate-700 hover:bg-slate-600 text-xs font-bold cursor-pointer">
                ← Back
            </button>
            <button type="button" onclick="window.print()"
                    class="px-4 py-1.5 rounded-xl bg-sky-500 hover:bg-sky-400 text-slate-950 text-xs font-extrabold cursor-pointer">
                🖨️ Print / Save A4 PDF
            </button>
        </div>
    </div>

    <!-- A4 Report Card Sheet -->
    <div class="sf9-sheet">

        <!-- Official DepEd Header -->
        <div class="flex items-center justify-between border-b-2 border-slate-900 pb-2.5 mb-3">
            <div class="w-16 text-left text-[9px] font-bold uppercase tracking-wider">
                DepEd Form 9
            </div>

            <div class="text-center leading-tight">
                <p class="text-[11px]">Republic of the Philippines</p>
                <p class="text-xs font-bold uppercase">Department of Education</p>
                <p class="text-[10px]">Region XII &bull; Division of Cotabato &bull; Kabacan District</p>
                <p class="text-sm font-bold uppercase mt-0.5">Elementary School</p>
            </div>

            <div class="w-16 text-right text-[9px] font-bold">
                SY {{ $schoolYear }}
            </div>
        </div>

        <!-- Title Banner -->
        <div class="text-center mb-3">
            <h1 class="text-sm font-bold uppercase tracking-wider">LEARNER'S PERFORMANCE REPORT</h1>
            <p class="text-[11px] font-bold">School Year {{ $schoolYear }}</p>
        </div>

        <!-- Learner Personal Information -->
        @php
            $fullName = trim($student->last_name . ', ' . $student->first_name . ' ' . ($student->middle_name ?? ''));
            $age = $student->birth_date ? \Carbon\Carbon::parse($student->birth_date)->age : ($student->age ?? '—');
            $sex = $student->gender ?? $student->sex ?? '—';
        @endphp
        <div class="text-[11px] space-y-1.5 mb-3">
            <div class="grid grid-cols-12 gap-2">
                <div class="col-span-7">
                    <span class="font-bold">Name:</span>
                    <span class="inline-block border-b border-slate-800 px-2 min-w-[210px] font-bold uppercase">{{ $fullName }}</span>
                </div>
                <div class="col-span-2">
                    <span class="font-bold">Age:</span>
                    <span class="inline-block border-b border-slate-800 px-2 min-w-[32px] text-center">{{ $age }}</span>
                </div>
                <div class="col-span-3">
                    <span class="font-bold">Sex:</span>
                    <span class="inline-block border-b border-slate-800 px-2 min-w-[55px] text-center">{{ $sex }}</span>
                </div>
            </div>
            <div class="grid grid-cols-12 gap-2">
                <div class="col-span-5">
                    <span class="font-bold">LRN:</span>
                    <span class="inline-block border-b border-slate-800 px-2 min-w-[130px] font-mono font-bold">{{ $student->lrn }}</span>
                </div>
                <div class="col-span-3">
                    <span class="font-bold">Grade:</span>
                    <span class="inline-block border-b border-slate-800 px-2 min-w-[65px] text-center font-bold">{{ $schoolClass?->grade_level ?? '—' }}</span>
                </div>
                <div class="col-span-4">
                    <span class="font-bold">Section:</span>
                    <span class="inline-block border-b border-slate-800 px-2 min-w-[95px] text-center font-bold">{{ $schoolClass?->section ?? $schoolClass?->class_name ?? '—' }}</span>
                </div>
            </div>
        </div>

        @if($isGrade1)
            <!-- ================================================================= -->
            <!-- GRADE 1 DESCRIPTIVE & A-E COMPETENCY REPORT CARD                  -->
            <!-- ================================================================= -->
            <div class="text-[10.5px] leading-snug mb-3 text-justify border border-slate-300 bg-slate-50/70 p-2.5">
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
                    '1st' => 'TERM 1 (UNANG TERMINO)',
                    '2nd' => 'TERM 2 (IKALAWANG TERMINO)',
                    '3rd' => 'TERM 3 (IKATLONG TERMINO)',
                ];
            @endphp

            @foreach($grade1Terms as $termKey => $termHeading)
                @php
                    $rep = $grade1Reports->get($termKey);
                @endphp
                <div class="mb-2.5">
                    <table class="sf9-table">
                        <thead>
                            <tr>
                                <th colspan="2" class="text-left uppercase bg-slate-100">{{ $termHeading }}</th>
                            </tr>
                            <tr>
                                <th class="w-1/2 text-center">What your child can do<br><span class="font-normal italic">(Mga Nagagawa)</span></th>
                                <th class="w-1/2 text-center">What your child is learning to improve<br><span class="font-normal italic">(Dapat Linangin)</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="!align-middle !text-center min-h-[52px] h-14 !p-2.5 !text-[15px] !font-bold !text-slate-950 !leading-snug">{{ $rep?->strengths ?: ' ' }}</td>
                                <td class="!align-middle !text-center min-h-[52px] h-14 !p-2.5 !text-[15px] !font-bold !text-slate-950 !leading-snug">{{ $rep?->improvements ?: ' ' }}</td>
                            </tr>
                            <tr>
                                <td colspan="2" class="text-[10px] py-1.5">
                                    <span class="font-bold">Parent's / Guardian's Signature:</span>
                                    <span class="inline-block border-b border-slate-800 w-64 ml-2"></span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            @endforeach

            <!-- Competency Monitoring Summary (A - E) -->
            <div class="mb-2.5">
                <p class="text-[10.5px] font-bold uppercase mb-1">MONITORING OF CORE LEARNING COMPETENCIES (A–E)</p>
                <table class="sf9-table text-center">
                    <thead>
                        <tr>
                            <th class="text-left">Learning Competency Area</th>
                            <th class="w-16">Term 1</th>
                            <th class="w-16">Term 2</th>
                            <th class="w-16">Term 3</th>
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
                                <td class="!text-sm !font-extrabold">{{ $grade1Reports->get('1st')?->$field ?? '—' }}</td>
                                <td class="!text-sm !font-extrabold">{{ $grade1Reports->get('2nd')?->$field ?? '—' }}</td>
                                <td class="!text-sm !font-extrabold">{{ $grade1Reports->get('3rd')?->$field ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Performance Level Key (A - E) -->
            <div class="mb-3">
                <p class="text-[10.5px] font-bold uppercase mb-1">PERFORMANCE LEVEL IN MONITORING</p>
                <table class="sf9-table text-[9.5px]">
                    <thead>
                        <tr>
                            <th class="w-16 text-center">Letter Grade</th>
                            <th class="w-36 text-center">Descriptor</th>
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
            <!-- ================================================================= -->
            <!-- GRADES 2 - 6 THREE-TERM NUMERICAL REPORT CARD                     -->
            <!-- ================================================================= -->
            <div class="text-[10.5px] leading-snug mb-3 text-justify">
                <p class="font-bold">Dear Parents,</p>
                <p class="indent-6">
                    This Performance Report shows the ability and progress your child has made in the different learning areas as well as his/her core values. The school welcomes you should you desire to know more about your child's progress.
                </p>
            </div>

            <p class="text-[11px] font-bold uppercase mb-1">LEARNING PROGRESS AND ACHIEVEMENT</p>
            <table class="sf9-table mb-3">
                <thead>
                    <tr>
                        <th rowspan="2" class="text-left">Learning Areas</th>
                        <th colspan="3" class="text-center">TERM</th>
                        <th rowspan="2" class="w-20 text-center">Final Grade</th>
                        <th rowspan="2" class="w-24 text-center">Remarks</th>
                    </tr>
                    <tr>
                        <th class="w-12 text-center">1</th>
                        <th class="w-12 text-center">2</th>
                        <th class="w-12 text-center">3</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($subjectRows as $row)
                        <tr>
                            <td class="{{ $row['is_sub'] ? 'pl-6 italic' : 'font-bold' }}">
                                {{ $row['subject'] }}
                            </td>
                            <td class="text-center">{{ $row['t1'] ?? '' }}</td>
                            <td class="text-center">{{ $row['t2'] ?? '' }}</td>
                            <td class="text-center">{{ $row['t3'] ?? '' }}</td>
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

            <!-- Performance Descriptors (5-Tier DepEd Scale) -->
            <p class="text-[10.5px] font-bold uppercase mb-1">PERFORMANCE DESCRIPTORS</p>
            <table class="sf9-table mb-3 text-center text-[10px]">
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

        <!-- ================================================================= -->
        <!-- ATTENDANCE RECORD (Jun - Apr)                                     -->
        <!-- ================================================================= -->
        <p class="text-[10.5px] font-bold uppercase mb-1">ATTENDANCE RECORD</p>
        <table class="sf9-table text-center text-[9.5px] mb-3">
            <thead>
                <tr>
                    <th class="text-left w-32">Month</th>
                    @foreach($attendanceByMonth as $m)
                        <th>{{ $m['label'] }}</th>
                    @endforeach
                    <th class="w-12">Total</th>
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

        <!-- Teacher's Comments & Parents Signature -->
        @if(! $isGrade1)
            <div class="grid grid-cols-12 gap-3 mb-3 text-[10px]">
                <div class="col-span-7 border border-slate-800 p-2 min-h-[68px]">
                    <p class="font-bold uppercase mb-1">TEACHER'S COMMENTS / REMARKS</p>
                </div>
                <div class="col-span-5">
                    <table class="sf9-table text-[9.5px]">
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
        <div class="border-t border-slate-800 pt-2 text-[10px] space-y-2">
            <p class="font-bold uppercase text-center">CERTIFICATE OF TRANSFER</p>
            <p class="text-center">
                This is to certify that the above-named learner has satisfactorily completed the requirements for the grade level indicated.
            </p>
            <div class="flex justify-between px-4">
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
                <div class="flex justify-between px-4">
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

</body>
</html>