<x-teacher-layout active="grades" title="Grades & Reports">

    <!-- Top Navigation Header -->
    <header class="bg-white border-b border-slate-200/80 sticky top-0 z-20 px-6 py-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 max-w-7xl mx-auto">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-2xl bg-teal-50 text-teal-600 flex items-center justify-center border border-teal-100 shadow-xs">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="13" cy="13" r="7.5"/>
                        <path d="m10 13 2 2 4-4"/>
                        <circle cx="6" cy="6" r="3.2"/>
                        <path d="m4.8 6h2.4"/>
                        <path d="m6 4.8v2.4"/>
                    </svg>
                </div>
                <div>
                    <h1 class="text-xl font-extrabold text-slate-900 tracking-tight">
                        Grades & DepEd Reports Center
                    </h1>
                    <p class="text-xs font-semibold text-slate-500">
                        Download Excel grading sheet, upload quarterly grades, and sync student report cards
                    </p>
                </div>
            </div>

            <!-- Download Excel Template Button -->
            @if($selectedClassId)
                <div class="flex items-center space-x-2">
                    <a href="{{ route('teacher.grades.template', ['class_id' => $selectedClassId, 'quarter' => $selectedQuarter]) }}"
                       class="px-4 py-2.5 rounded-xl border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-bold transition shadow-2xs flex items-center space-x-1.5">
                        <i class="fa-solid fa-file-excel text-emerald-600 text-sm"></i>
                        <span>Download Excel Template ({{ $selectedQuarter }} Qtr)</span>
                    </a>
                </div>
            @endif
        </div>
    </header>

    <div class="max-w-7xl mx-auto p-4 sm:p-6 lg:p-8 space-y-6"
         x-data="{
             showForm138Modal: false,
             cardStudent: null,
             fileName: '',
             openReportCard(st) {
                 this.cardStudent = st;
                 this.showForm138Modal = true;
             }
         }">

        @if(session('success'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-3.5 text-xs font-bold text-emerald-800 flex items-center space-x-2">
                <i class="fa-solid fa-circle-check text-emerald-600"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-2xl border border-red-200 bg-red-50 px-5 py-3.5 text-xs text-red-700 space-y-1">
                <p class="font-bold">Upload error:</p>
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Filter Bar (Class Section & 1st-3rd Quarter Only) -->
        <div class="bg-white rounded-3xl border border-slate-200/80 p-5 shadow-xs">
            <form method="GET" action="{{ route('teacher.grades.index') }}" class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                
                <!-- Class Section Selector -->
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Class Section</label>
                    <select name="class_id" onchange="this.form.submit()" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-800 bg-white shadow-2xs focus:outline-none focus:ring-2 focus:ring-teal-500">
                        @forelse($classes as $c)
                            <option value="{{ $c->id }}" {{ $selectedClassId == $c->id ? 'selected' : '' }}>
                                {{ $c->class_name }}
                            </option>
                        @empty
                            <option value="">No assigned sections</option>
                        @endforelse
                    </select>
                </div>

                <!-- Quarter Tabs (1st, 2nd, 3rd Quarter only) -->
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Grading Quarter</label>
                    <div class="flex items-center space-x-1 bg-slate-100 p-1 rounded-2xl">
                        @foreach(['1st', '2nd', '3rd'] as $q)
                            <a href="{{ route('teacher.grades.index', ['class_id' => $selectedClassId, 'quarter' => $q]) }}"
                               class="px-4 py-1.5 rounded-xl text-xs font-bold transition {{ $selectedQuarter === $q ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-800' }}">
                                {{ $q }} Quarter
                            </a>
                        @endforeach
                    </div>
                </div>

            </form>
        </div>

        <!-- Excel Grade Upload Card -->
        @if($selectedClassId)
            <div class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-xs">
                <form method="POST"
                      action="{{ route('teacher.grades.upload') }}"
                      enctype="multipart/form-data"
                      class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    @csrf
                    <input type="hidden" name="class_id" value="{{ $selectedClassId }}">
                    <input type="hidden" name="quarter" value="{{ $selectedQuarter }}">

                    <div class="space-y-1">
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-teal-50 text-teal-700 border border-teal-200 text-[10px] font-extrabold uppercase tracking-wider">
                            <i class="fa-solid fa-file-arrow-up"></i>
                            <span>Excel Grade Upload</span>
                        </div>
                        <h3 class="text-base font-extrabold text-slate-900">
                            Upload {{ $selectedClass->class_name }} — {{ $selectedQuarter }} Quarter Excel Grades
                        </h3>
                        <p class="text-xs text-slate-500">
                            1. Download the Excel template &rarr; 2. Encode student grades per subject &rarr; 3. Upload (.xlsx or .csv) to publish to student report cards.
                        </p>
                    </div>

                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 shrink-0">
                        <label class="px-4 py-2.5 rounded-xl border-2 border-dashed border-slate-300 hover:border-teal-500 bg-slate-50 hover:bg-teal-50/40 text-xs font-bold text-slate-700 cursor-pointer transition flex items-center justify-center gap-2">
                            <i class="fa-solid fa-paperclip text-teal-600"></i>
                            <span x-text="fileName ? fileName : 'Choose Excel File (.xlsx / .csv)'"></span>
                            <input type="file"
                                   name="grades_file"
                                   accept=".xlsx,.xls,.csv"
                                   required
                                   @change="fileName = $event.target.files[0]?.name || ''"
                                   class="hidden">
                        </label>

                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold shadow-md shadow-teal-600/20 transition cursor-pointer flex items-center justify-center gap-2">
                            <i class="fa-solid fa-cloud-arrow-up"></i>
                            <span>Upload & Publish Grades</span>
                        </button>
                    </div>
                </form>
            </div>
        @endif

        <!-- Uploaded Class Gradebook Table -->
        <div class="bg-white rounded-3xl border border-slate-200/80 overflow-hidden shadow-xs">
            <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/50">
                <div>
                    <h3 class="font-bold text-slate-900 text-base">
                        {{ $selectedClass->class_name ?? 'Class' }} — {{ $selectedQuarter }} Quarter Grade Summary (S.Y. {{ $schoolYear }})
                    </h3>
                    <p class="text-xs text-slate-500">
                        Live synced with student report cards • Automatically updates when a new Excel sheet is uploaded
                    </p>
                </div>

                <span class="text-xs font-bold text-teal-700 bg-teal-50 border border-teal-200 px-3 py-1.5 rounded-xl">
                    Passing Standard: 75%
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700">
                    <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider text-[10px] border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">#</th>
                            <th class="py-3 px-4">Student Name</th>
                            <th class="py-3 px-4">LRN</th>
                            @foreach($subjects as $subj)
                                <th class="py-3 px-3 text-center">{{ $subj }}</th>
                            @endforeach
                            <th class="py-3 px-4 text-center">Average</th>
                            <th class="py-3 px-4 text-right">Card</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($students as $idx => $student)
                            @php
                                $studentGrades = $gradesByStudent->get($student->id) ?? collect();
                                $numericValues = [];
                                $subjectMap = [];
                                foreach ($subjects as $subj) {
                                    $val = $studentGrades->get($subj)?->quarterly_grade;
                                    $subjectMap[$subj] = $val !== null ? (float) $val : null;
                                    if ($val !== null) {
                                        $numericValues[] = (float) $val;
                                    }
                                }
                                $avg = count($numericValues) > 0
                                    ? round(array_sum($numericValues) / count($numericValues), 1)
                                    : null;
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-4 font-mono text-slate-400">{{ $idx + 1 }}</td>
                                <td class="py-3.5 px-4 font-bold text-slate-900 whitespace-nowrap">
                                    {{ $student->last_name }}, {{ $student->first_name }}
                                </td>
                                <td class="py-3.5 px-4 font-mono text-slate-500">{{ $student->lrn }}</td>

                                @foreach($subjects as $subj)
                                    @php $gVal = $subjectMap[$subj]; @endphp
                                    <td class="py-3.5 px-3 text-center font-semibold">
                                        @if($gVal !== null)
                                            <span class="{{ $gVal >= 75 ? 'text-slate-800' : 'text-rose-600 font-bold' }}">
                                                {{ $gVal }}
                                            </span>
                                        @else
                                            <span class="text-slate-300">—</span>
                                        @endif
                                    </td>
                                @endforeach

                                <td class="py-3.5 px-4 text-center">
                                    @if($avg !== null)
                                        <span class="inline-block px-2.5 py-1 rounded-lg font-extrabold text-xs {{ $avg >= 75 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                                            {{ $avg }}%
                                        </span>
                                    @else
                                        <span class="text-slate-400 text-[11px]">No grades</span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                    <button type="button" 
                                            @click="openReportCard(@js([
                                                'name' => $student->last_name . ', ' . $student->first_name,
                                                'lrn' => $student->lrn,
                                                'class_name' => $selectedClass->class_name ?? '',
                                                'adviser' => trim($teacher->first_name . ' ' . $teacher->last_name),
                                                'quarter' => $selectedQuarter . ' Quarter',
                                                'subjects' => $subjectMap,
                                                'average' => $avg,
                                            ]))"
                                            class="text-xs font-bold text-sky-600 hover:text-sky-700 hover:underline cursor-pointer">
                                        Form 138
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($subjects) + 5 }}" class="py-8 text-center text-slate-400">
                                    No students enrolled in this section.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Form 138 Preview Modal -->
        <div x-show="showForm138Modal" 
             x-transition.opacity 
             @keydown.window.escape="showForm138Modal = false"
             class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4 z-50 select-none" 
             style="display: none;">
            
            <div @click.away="showForm138Modal = false" 
                 class="bg-white rounded-3xl p-6 sm:p-8 max-w-lg w-full shadow-2xl border-4 border-slate-100 space-y-4 relative text-slate-800">
                
                <button @click="showForm138Modal = false" class="absolute top-4 right-5 text-slate-400 hover:text-slate-700 text-xl font-bold cursor-pointer">
                    ✕
                </button>

                <div class="text-center pb-3 border-b border-slate-200">
                    <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Republic of the Philippines • Department of Education</p>
                    <h3 class="text-base font-extrabold text-slate-900 mt-1">PROGRESS REPORT CARD (SF 9 / Form 138)</h3>
                    <p class="text-xs text-slate-500 font-semibold">Ginatilan Elementary School • S.Y. {{ $schoolYear }}</p>
                </div>

                <div class="bg-slate-50 p-3.5 rounded-2xl text-xs space-y-1">
                    <p>Student Name: <strong class="text-slate-900" x-text="cardStudent?.name"></strong></p>
                    <p>LRN: <strong class="font-mono text-slate-900" x-text="cardStudent?.lrn"></strong></p>
                    <p>Grade & Section: <strong x-text="cardStudent?.class_name"></strong></p>
                    <p>Adviser: <strong x-text="cardStudent?.adviser"></strong></p>
                </div>

                <div class="border rounded-2xl overflow-hidden text-xs">
                    <table class="w-full text-left">
                        <thead class="bg-slate-100 text-[10px] uppercase text-slate-600 font-bold">
                            <tr>
                                <th class="p-2.5">Learning Area</th>
                                <th class="p-2.5 text-center" x-text="cardStudent?.quarter"></th>
                                <th class="p-2.5 text-center">Remarks</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium">
                            <template x-for="(gradeVal, subjName) in (cardStudent?.subjects || {})" :key="subjName">
                                <tr>
                                    <td class="p-2.5" x-text="subjName"></td>
                                    <td class="p-2.5 text-center font-bold text-teal-700" x-text="gradeVal !== null ? gradeVal : '—'"></td>
                                    <td class="p-2.5 text-center font-bold"
                                        :class="gradeVal === null ? 'text-slate-400' : (gradeVal >= 75 ? 'text-emerald-600' : 'text-rose-600')"
                                        x-text="gradeVal === null ? 'Pending' : (gradeVal >= 75 ? 'Passed' : 'Failed')"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <div class="flex items-center justify-end space-x-2 pt-2">
                    <button type="button" @click="showForm138Modal = false" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-500 hover:bg-slate-100 transition cursor-pointer">
                        Close
                    </button>
                    <button type="button" @click="window.print()" class="px-5 py-2 rounded-xl bg-[#172554] text-white text-xs font-bold hover:bg-[#1e3a8a] transition cursor-pointer flex items-center space-x-1.5">
                        <i class="fa-solid fa-print text-xs"></i>
                        <span>Print Official Card</span>
                    </button>
                </div>
            </div>
        </div>

    </div>

</x-teacher-layout>