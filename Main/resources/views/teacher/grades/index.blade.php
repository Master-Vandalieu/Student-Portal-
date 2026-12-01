<x-teacher-layout active="grades" title="DepEd Three-Term Grades & SF9">
    @php
        $termLabels = [
            '1st' => 'Term 1 (Unang Termino)',
            '2nd' => 'Term 2 (Ikalawang Termino)',
            '3rd' => 'Term 3 (Ikatlong Termino)',
        ];
    @endphp

    <header class="bg-white border-b border-slate-200 px-6 py-4 sticky top-0 z-20">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">DepEd Three-Term Grading &amp; SF9</h1>
                <p class="text-xs font-semibold text-slate-500">
                    School Year {{ $schoolYear }} &bull; {{ $selectedClass?->class_name ?? 'No Section Assigned' }}
                    @if($isGrade1)
                        <span class="ml-2 px-2 py-0.5 rounded-full bg-purple-100 text-purple-700 font-bold text-[10px]">
                            Grade 1 Descriptive &amp; Competency Format
                        </span>
                    @else
                        <span class="ml-2 px-2 py-0.5 rounded-full bg-sky-100 text-sky-700 font-bold text-[10px]">
                            {{ count($subjects) }} DepEd SF9 Learning Areas
                        </span>
                    @endif
                </p>
            </div>

            @if($selectedClassId)
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('teacher.grades.template', ['class_id' => $selectedClassId, 'quarter' => $selectedQuarter]) }}"
                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-2xs transition">
                        <span>↓</span> Download DepEd SF9 Template
                    </a>
                </div>
            @endif
        </div>
    </header>

    <main class="max-w-7xl w-full mx-auto p-4 sm:p-6 lg:p-8 space-y-6">

        @if(session('success'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-3 text-xs font-bold text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-2xl border border-red-200 bg-red-50 px-5 py-3 text-xs text-red-700 space-y-1">
                @foreach($errors->all() as $error)
                    <p>• {{ $error }}</p>
                @endforeach
            </div>
        @endif

        <!-- Section & Term Selector + Excel/CSV Upload -->
        <div class="bg-white rounded-3xl border border-slate-200/80 p-5 shadow-xs flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <form method="GET" action="{{ route('teacher.grades.index') }}" class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Class Section</label>
                    <select name="class_id" onchange="this.form.submit()" class="px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-800">
                        @forelse($classes as $cls)
                            <option value="{{ $cls->id }}" @selected($selectedClassId == $cls->id)>
                                {{ $cls->class_name }}
                            </option>
                        @empty
                            <option value="">No sections assigned</option>
                        @endforelse
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Academic Term</label>
                    <div class="inline-flex rounded-xl bg-slate-100 p-1">
                        @foreach($termLabels as $qKey => $qLabel)
                            <a href="{{ route('teacher.grades.index', ['class_id' => $selectedClassId, 'quarter' => $qKey]) }}"
                               class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ $selectedQuarter === $qKey ? 'bg-white text-sky-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                                {{ explode(' ', $qLabel)[0] . ' ' . explode(' ', $qLabel)[1] }}
                            </a>
                        @endforeach
                    </div>
                </div>
            </form>

            @if($selectedClassId)
                <form method="POST" action="{{ route('teacher.grades.upload') }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-2">
                    @csrf
                    <input type="hidden" name="class_id" value="{{ $selectedClassId }}">
                    <input type="hidden" name="quarter" value="{{ $selectedQuarter }}">
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Import Excel / CSV Sheet</label>
                        <input type="file" name="grades_file" accept=".csv,.xlsx,.xls" required
                               class="text-xs text-slate-600 file:mr-2 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-sky-50 file:text-sky-700 hover:file:bg-sky-100">
                    </div>
                    <button type="submit" class="px-4 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold shadow-sm cursor-pointer">
                        ⇪ Upload Grades
                    </button>
                </form>
            @endif
        </div>

        @if($isGrade1)
            <!-- ========================================================= -->
            <!-- GRADE 1 DESCRIPTIVE & A-E COMPETENCY MONITORING (SF9)     -->
            <!-- ========================================================= -->
            <div class="bg-purple-50/70 border border-purple-200 rounded-2xl p-4 text-xs text-purple-900 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <span class="font-extrabold">DepEd Grade 1 Performance Level Key:</span>
                    <span class="ml-2"><strong>A</strong> = Advancing (Namumukod-tangi)</span> &bull;
                    <span><strong>B</strong> = Benchmarking (Napapamalas)</span> &bull;
                    <span><strong>C</strong> = Connecting (Natutungo)</span> &bull;
                    <span><strong>D</strong> = Developing (Napapaunlad)</span> &bull;
                    <span><strong>E</strong> = Emerging (Nagsisimula)</span>
                </div>
            </div>

            <form method="POST" action="{{ route('teacher.grades.grade1-narratives') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="class_id" value="{{ $selectedClassId }}">
                <input type="hidden" name="term" value="{{ $selectedQuarter }}">

                <div class="space-y-4">
                    @forelse($students as $student)
                        @php
                            $rep = $grade1ReportsByStudent->get($student->id);
                        @endphp
                        <div class="bg-white rounded-3xl border border-slate-200/80 p-5 shadow-xs space-y-4">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-3">
                                <div>
                                    <span class="font-mono text-[11px] font-bold text-slate-400">{{ $student->lrn }}</span>
                                    <h3 class="text-sm font-extrabold text-slate-900">
                                        {{ $student->last_name }}, {{ $student->first_name }} {{ $student->middle_name }}
                                    </h3>
                                </div>
                                <span class="text-[11px] font-bold text-purple-700 bg-purple-50 px-3 py-1 rounded-full">
                                    {{ $termLabels[$selectedQuarter] }}
                                </span>
                            </div>

                            <!-- 5 Core Competencies (A - E) -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                                @foreach($competencies as $field => $label)
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">{{ $label }}</label>
                                        <select name="reports[{{ $student->id }}][{{ $field }}]"
                                                class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-800">
                                            <option value="">— Select Level —</option>
                                            @foreach(['A' => 'A - Advancing', 'B' => 'B - Benchmarking', 'C' => 'C - Connecting', 'D' => 'D - Developing', 'E' => 'E - Emerging'] as $code => $desc)
                                                <option value="{{ $code }}" @selected(($rep?->$field) === $code)>{{ $desc }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endforeach
                            </div>

                            <!-- Narrative Progress Boxes -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-[11px] font-bold text-emerald-700 mb-1">
                                        What your child can do (Mga Nagagawa)
                                    </label>
                                    <textarea name="reports[{{ $student->id }}][strengths]" rows="2"
                                              placeholder="Describe skills the learner already demonstrates independently..."
                                              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs">{{ $rep?->strengths }}</textarea>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-amber-700 mb-1">
                                        What your child is learning to improve (Dapat Linangin)
                                    </label>
                                    <textarea name="reports[{{ $student->id }}][improvements]" rows="2"
                                              placeholder="Describe areas currently developing and how parents can support..."
                                              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs">{{ $rep?->improvements }}</textarea>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="bg-white rounded-3xl border border-slate-200 p-8 text-center text-xs text-slate-400">
                            No students enrolled in this section yet.
                        </div>
                    @endforelse
                </div>

                @if($students->isNotEmpty())
                    <div class="flex justify-end">
                        <button type="submit" class="px-6 py-3 rounded-2xl bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold shadow-md cursor-pointer">
                            Save All Grade 1 Learner Reports ({{ $termLabels[$selectedQuarter] }})
                        </button>
                    </div>
                @endif
            </form>
        @else
            <!-- ========================================================= -->
            <!-- GRADES 2 - 6 NUMERICAL SF9 MATRIX + DEPED DESCRIPTORS     -->
            <!-- ========================================================= -->
            <div class="bg-sky-50/70 border border-sky-200 rounded-2xl p-4 text-xs text-sky-900 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <span class="font-extrabold">DepEd Grading Scale:</span>
                    <span class="ml-2"><strong>90–100</strong> Advancing (Passed)</span> &bull;
                    <span><strong>80–89</strong> Benchmarking (Passed)</span> &bull;
                    <span><strong>75–79</strong> Connecting (Passed)</span> &bull;
                    <span><strong>65–74</strong> Developing (Failed)</span> &bull;
                    <span><strong>0–64</strong> Emerging (Failed)</span>
                </div>
            </div>

            <div class="bg-white rounded-3xl border border-slate-200/80 overflow-hidden shadow-xs">
                <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="font-extrabold text-base text-slate-900">
                        {{ $selectedClass?->class_name }} — {{ $termLabels[$selectedQuarter] }}
                    </h2>
                    <span class="text-xs font-bold text-slate-500">{{ $students->count() }} Learners</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-700">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-4 sticky left-0 bg-slate-50 z-10">LRN</th>
                                <th class="py-3 px-4 sticky left-28 bg-slate-50 z-10">Learner Name</th>
                                @foreach($subjects as $subject)
                                    <th class="py-3 px-3 text-center whitespace-nowrap">{{ $subject }}</th>
                                @endforeach
                                <th class="py-3 px-4 text-center">Term Avg</th>
                                <th class="py-3 px-4 text-center">Descriptor</th>
                                <th class="py-3 px-4 text-center">Remarks</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($students as $student)
                                @php
                                    $studentGrades = $gradesByStudent->get($student->id) ?? collect();
                                    $numericValues = [];
                                    foreach ($subjects as $subj) {
                                        if (in_array($subj, ['Music and Arts', 'Physical Education and Health'], true) && $studentGrades->has('MAPEH')) {
                                            continue;
                                        }
                                        $val = $studentGrades->get($subj)?->quarterly_grade;
                                        if ($val !== null) {
                                            $numericValues[] = (float) $val;
                                        }
                                    }
                                    $termAvg = count($numericValues) > 0 ? round(array_sum($numericValues) / count($numericValues), 2) : null;
                                    $descInfo = \App\Http\Controllers\TeacherController::getDepEdDescriptor($termAvg);
                                @endphp
                                <tr class="hover:bg-slate-50">
                                    <td class="py-3 px-4 font-mono font-bold text-slate-600 sticky left-0 bg-white">{{ $student->lrn }}</td>
                                    <td class="py-3 px-4 font-bold text-slate-900 whitespace-nowrap sticky left-28 bg-white">
                                        {{ $student->last_name }}, {{ $student->first_name }}
                                    </td>
                                    @foreach($subjects as $subject)
                                        @php
                                            $gVal = $studentGrades->get($subject)?->quarterly_grade;
                                        @endphp
                                        <td class="py-3 px-3 text-center font-bold {{ $gVal !== null && $gVal < 75 ? 'text-rose-600' : 'text-slate-800' }}">
                                            {{ $gVal !== null ? number_format((float) $gVal, 0) : '—' }}
                                        </td>
                                    @endforeach
                                    <td class="py-3 px-4 text-center font-extrabold text-slate-900">
                                        {{ $termAvg !== null ? number_format($termAvg, 2) : '—' }}
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        @if($descInfo['descriptor'] !== '—')
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $descInfo['passed'] ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                                {{ $descInfo['descriptor'] }}
                                            </span>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        @if($descInfo['passed'] === true)
                                            <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">Passed</span>
                                        @elseif($descInfo['passed'] === false)
                                            <span class="px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-bold">Failed</span>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ count($subjects) + 5 }}" class="py-8 text-center text-slate-400">
                                        No students enrolled in this section yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

    </main>
</x-teacher-layout>