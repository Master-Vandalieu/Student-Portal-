<x-admin-layout active="students" title="Bulk Student Import">
    @php
        $rows = $preview['rows'] ?? [];
        $readyCount = collect($rows)->filter(fn ($row) => empty($row['errors']))->count();
        $errorCount = count($rows) - $readyCount;
        $previewClass = $preview ? $classes->firstWhere('id', $preview['class_id'] ?? null) : null;
    @endphp

    <header class="bg-white border-b border-slate-200 px-6 py-4 sticky top-0 z-20">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <a href="{{ route('admin.students.index') }}" class="text-[11px] font-bold text-slate-500 hover:text-slate-800">
                    <i class="fa-solid fa-arrow-left mr-1"></i> Back to Student Master Enrollment
                </a>
                <h1 class="text-xl font-extrabold text-slate-900 mt-1">Bulk Student Import</h1>
                <p class="text-xs font-semibold text-slate-500">Upload an Excel or CSV file, review the rows, and enroll multiple students at once</p>
            </div>
            <a href="{{ route('admin.students.import.template') }}"
               class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-700 hover:bg-slate-50 transition self-start">
                <i class="fa-solid fa-download"></i> Download CSV Template
            </a>
        </div>
    </header>

    <main class="max-w-7xl w-full mx-auto p-4 sm:p-6 lg:p-8 space-y-6">

        @if(session('status'))
            <div class="rounded-2xl border border-sky-200 bg-sky-50 px-5 py-3 text-xs font-bold text-sky-800">
                {{ session('status') }}
            </div>
        @endif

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

        @if($classes->isEmpty())
            <div class="rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-xs font-semibold text-amber-900">
                No grade levels or sections exist yet. Create a section first so imported students can be assigned automatically.
                <a href="{{ route('admin.classes.index') }}" class="font-bold underline ml-1">Go to Sections &amp; Assignments</a>
            </div>
        @else

            @if(! $preview)
                <!-- Step 1: Upload -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <div class="lg:col-span-2 bg-white rounded-3xl border border-slate-200/80 p-6 shadow-xs">
                        <div class="flex items-center gap-3 mb-5">
                            <span class="h-8 w-8 rounded-full bg-amber-500 text-white text-xs font-extrabold flex items-center justify-center">1</span>
                            <div>
                                <h2 class="text-base font-extrabold text-slate-900">Upload Student File</h2>
                                <p class="text-[11px] font-semibold text-slate-500">The system checks LRNs and validates every row before enrollment.</p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('admin.students.import.preview') }}" enctype="multipart/form-data" class="space-y-5">
                            @csrf

                            <div>
                                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Excel or CSV File *</label>
                                <input type="file" name="students_file" accept=".csv,.txt,.xlsx,.xls" required
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold bg-slate-50 file:mr-3 file:px-3 file:py-1.5 file:rounded-lg file:border-0 file:bg-slate-800 file:text-white file:text-[11px] file:font-bold cursor-pointer">
                                <p class="text-[11px] text-slate-500 mt-1.5">Accepted: .csv, .txt, .xlsx (max 5 MB). If you have an old .xls file, save it as .xlsx first.</p>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Grade Level *</label>
                                    <select id="grade_level" name="grade_level" required onchange="filterImportSections()"
                                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold">
                                        @foreach($gradeLevels as $gradeLevel)
                                            <option value="{{ $gradeLevel }}" @selected((string) old('grade_level', $preview['grade_level'] ?? $gradeLevels->first()) === (string) $gradeLevel)>
                                                {{ $gradeLevel }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Section *</label>
                                    <select id="class_id" name="class_id" required
                                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold">
                                        @foreach($classes as $class)
                                            <option value="{{ $class->id }}" data-grade="{{ $class->grade_level }}"
                                                    @selected((string) old('class_id', $preview['class_id'] ?? ($classes->first()->id ?? '')) === (string) $class->id)>
                                                {{ $class->class_name }}@if($class->teacher) — {{ $class->teacher->first_name }} {{ $class->teacher->last_name }}@endif
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="rounded-2xl bg-slate-50 border border-slate-200 px-4 py-3 text-[11px] text-slate-600 space-y-1">
                                <p class="font-bold text-slate-800">How assignment works</p>
                                <p>• Every imported student is assigned to the grade level and section you select here.</p>
                                <p>• The section's adviser is assigned automatically as the student's teacher.</p>
                                <p>• You can still change a student's section row-by-row on the preview screen.</p>
                            </div>

                            <div class="flex justify-end">
                                <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold cursor-pointer">
                                    <i class="fa-solid fa-magnifying-glass"></i> Preview & Check Students
                                </button>
                            </div>
                        </form>
                    </div>

                    <div class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-xs space-y-4">
                        <h2 class="text-sm font-extrabold text-slate-900">File Requirements</h2>

                        <div class="space-y-2 text-[11px] text-slate-600">
                            <p class="font-bold text-slate-800">Required columns</p>
                            <p>• <span class="font-mono font-bold">LRN</span> — exactly 12 digits</p>
                            <p>• <span class="font-mono font-bold">First Name</span></p>
                            <p>• <span class="font-mono font-bold">Last Name</span></p>
                            <p class="text-slate-500">A single <span class="font-mono font-bold">Student Name</span> column is also accepted and will be split automatically.</p>
                        </div>

                        <div class="space-y-2 text-[11px] text-slate-600">
                            <p class="font-bold text-slate-800">Optional columns</p>
                            <p>Middle Name, Gender (M/F), Date of Birth (YYYY-MM-DD), Address</p>
                        </div>

                        <div class="rounded-xl bg-amber-50 border border-amber-200 px-3.5 py-3 text-[11px] font-semibold text-amber-900 space-y-1">
                            <p class="font-extrabold">Avoid duplicate LRNs</p>
                            <p>LRNs already enrolled, already linked to a portal account, or repeated inside the file are blocked.</p>
                        </div>

                        <div class="rounded-xl bg-sky-50 border border-sky-200 px-3.5 py-3 text-[11px] font-semibold text-sky-900 space-y-1">
                            <p class="font-extrabold">Excel tip</p>
                            <p>Format the LRN column as <span class="font-bold">Text</span> before typing LRNs so Excel does not convert them to scientific notation.</p>
                        </div>

                        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-3.5 py-3 text-[11px] font-semibold text-emerald-900 space-y-1">
                            <p class="font-extrabold">Student portal accounts</p>
                            <p>Each imported student gets a portal account with their LRN as the initial password.</p>
                        </div>
                    </div>
                </div>
            @else
                <!-- Step 2: Review & Confirm -->
                <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
                    <div class="p-5 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                        <div class="flex items-start gap-3">
                            <span class="h-8 w-8 rounded-full bg-emerald-600 text-white text-xs font-extrabold flex items-center justify-center shrink-0">2</span>
                            <div>
                                <h2 class="text-base font-extrabold text-slate-900">Review Imported Students</h2>
                                <p class="text-[11px] font-semibold text-slate-500">
                                    File: <span class="font-bold text-slate-700">{{ $preview['file_name'] ?? 'Uploaded file' }}</span>
                                    @if($previewClass)
                                        &middot; Default section: <span class="font-bold text-slate-700">{{ $previewClass->class_name }}</span>
                                        @if($previewClass->teacher)
                                            &middot; Adviser: <span class="font-bold text-slate-700">{{ $previewClass->teacher->first_name }} {{ $previewClass->teacher->last_name }}</span>
                                        @endif
                                    @endif
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <span class="px-3 py-1.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-extrabold">
                                {{ $readyCount }} ready
                            </span>
                            <span class="px-3 py-1.5 rounded-full {{ $errorCount > 0 ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-slate-50 text-slate-500 border border-slate-200' }} text-[11px] font-extrabold">
                                {{ $errorCount }} with errors
                            </span>
                        </div>
                    </div>

                    <div class="px-5 py-3 bg-amber-50/70 border-b border-amber-100 text-[11px] font-semibold text-amber-900">
                        You can edit any field below before confirming. Every row is re-checked when you confirm — if any row still has an error, no students will be enrolled.
                    </div>

                    <form method="POST" action="{{ route('admin.students.import.confirm') }}">
                        @csrf
                        <input type="hidden" name="token" value="{{ $preview['token'] }}">

                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs text-slate-700 min-w-[1100px]">
                                <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] border-b border-slate-200">
                                    <tr>
                                        <th class="py-3 px-3">Row</th>
                                        <th class="py-3 px-3">Status</th>
                                        <th class="py-3 px-3">LRN *</th>
                                        <th class="py-3 px-3">First Name *</th>
                                        <th class="py-3 px-3">Middle Name</th>
                                        <th class="py-3 px-3">Last Name *</th>
                                        <th class="py-3 px-3">Gender</th>
                                        <th class="py-3 px-3">Birth Date</th>
                                        <th class="py-3 px-3">Address</th>
                                        <th class="py-3 px-3">Grade &amp; Section *</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($rows as $index => $row)
                                        @php
                                            $data = $row['data'];
                                            $rowErrors = $row['errors'];
                                            $inputClass = 'w-full px-2.5 py-2 rounded-lg border text-[11px] font-semibold bg-white';
                                        @endphp
                                        <tr class="{{ empty($rowErrors) ? 'hover:bg-slate-50' : 'bg-rose-50/50' }}">
                                            <td class="py-3 px-3 align-top">
                                                <span class="font-mono font-bold text-slate-500">{{ $row['row_number'] }}</span>
                                                <input type="hidden" name="rows[{{ $index }}][row_number]" value="{{ $row['row_number'] }}">
                                            </td>
                                            <td class="py-3 px-3 align-top">
                                                @if(empty($rowErrors))
                                                    <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-extrabold">
                                                        <i class="fa-solid fa-check"></i> Ready
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-extrabold">
                                                        <i class="fa-solid fa-triangle-exclamation"></i> Needs correction
                                                    </span>
                                                    <ul class="mt-1.5 text-[10px] leading-snug text-rose-700 space-y-0.5 max-w-[190px]">
                                                        @foreach($rowErrors as $message)
                                                            <li>• {{ $message }}</li>
                                                        @endforeach
                                                    </ul>
                                                @endif
                                            </td>
                                            <td class="py-3 px-3 align-top">
                                                <input type="text" name="rows[{{ $index }}][lrn]" value="{{ $data['lrn'] }}" maxlength="14"
                                                       class="{{ $inputClass }} {{ isset($rowErrors['lrn']) ? 'border-rose-400 text-rose-700' : 'border-slate-200' }} font-mono">
                                            </td>
                                            <td class="py-3 px-3 align-top">
                                                <input type="text" name="rows[{{ $index }}][first_name]" value="{{ $data['first_name'] }}" maxlength="100"
                                                       class="{{ $inputClass }} {{ isset($rowErrors['first_name']) ? 'border-rose-400 text-rose-700' : 'border-slate-200' }}">
                                            </td>
                                            <td class="py-3 px-3 align-top">
                                                <input type="text" name="rows[{{ $index }}][middle_name]" value="{{ $data['middle_name'] }}" maxlength="100"
                                                       class="{{ $inputClass }} {{ isset($rowErrors['middle_name']) ? 'border-rose-400 text-rose-700' : 'border-slate-200' }}">
                                            </td>
                                            <td class="py-3 px-3 align-top">
                                                <input type="text" name="rows[{{ $index }}][last_name]" value="{{ $data['last_name'] }}" maxlength="100"
                                                       class="{{ $inputClass }} {{ isset($rowErrors['last_name']) ? 'border-rose-400 text-rose-700' : 'border-slate-200' }}">
                                            </td>
                                            <td class="py-3 px-3 align-top">
                                                <select name="rows[{{ $index }}][gender]"
                                                        class="{{ $inputClass }} {{ isset($rowErrors['gender']) ? 'border-rose-400 text-rose-700' : 'border-slate-200' }}">
                                                    <option value="">—</option>
                                                    <option value="Male" @selected($data['gender'] === 'Male')>Male</option>
                                                    <option value="Female" @selected($data['gender'] === 'Female')>Female</option>
                                                </select>
                                            </td>
                                            <td class="py-3 px-3 align-top">
                                                <input type="text" name="rows[{{ $index }}][date_of_birth]" value="{{ $data['date_of_birth'] }}" maxlength="20" placeholder="YYYY-MM-DD"
                                                       class="{{ $inputClass }} {{ isset($rowErrors['date_of_birth']) ? 'border-rose-400 text-rose-700' : 'border-slate-200' }}">
                                            </td>
                                            <td class="py-3 px-3 align-top">
                                                <input type="text" name="rows[{{ $index }}][address]" value="{{ $data['address'] }}" maxlength="500" placeholder="Optional"
                                                       class="{{ $inputClass }} {{ isset($rowErrors['address']) ? 'border-rose-400 text-rose-700' : 'border-slate-200' }}">
                                            </td>
                                            <td class="py-3 px-3 align-top">
                                                <select name="rows[{{ $index }}][class_id]"
                                                        class="{{ $inputClass }} {{ isset($rowErrors['class_id']) ? 'border-rose-400 text-rose-700' : 'border-slate-200' }}">
                                                    @foreach($classes as $class)
                                                        <option value="{{ $class->id }}" @selected((int) $data['class_id'] === (int) $class->id)>
                                                            {{ $class->class_name }}@if($class->teacher) — {{ $class->teacher->first_name }} {{ $class->teacher->last_name }}@endif
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="p-5 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <p class="text-[11px] text-slate-500 font-semibold">
                                <i class="fa-solid fa-circle-info mr-1 text-sky-500"></i>
                                Initial portal password for every imported student is their LRN.
                            </p>
                            <div class="flex items-center gap-2">
                                <button type="submit" formaction="{{ route('admin.students.import.cancel') }}" formnovalidate
                                        class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-700 hover:bg-slate-50 cursor-pointer">
                                    Cancel
                                </button>
                                <button type="submit"
                                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer">
                                    <i class="fa-solid fa-user-plus"></i>
                                    {{ $errorCount > 0 ? 'Re-check & Enroll Students' : 'Confirm & Enroll ' . count($rows) . ' Student(s)' }}
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            @endif

        @endif
    </main>

    @if(! $preview && $classes->isNotEmpty())
        <script>
            function filterImportSections() {
                const gradeSelect = document.getElementById('grade_level');
                const sectionSelect = document.getElementById('class_id');

                if (!gradeSelect || !sectionSelect) {
                    return;
                }

                const grade = gradeSelect.value;
                let firstVisible = null;

                Array.from(sectionSelect.options).forEach((option) => {
                    const matches = option.dataset.grade === grade;
                    option.hidden = !matches;
                    option.disabled = !matches;

                    if (matches && firstVisible === null) {
                        firstVisible = option;
                    }
                });

                const selected = sectionSelect.selectedOptions[0];

                if (!selected || selected.disabled) {
                    sectionSelect.value = firstVisible ? firstVisible.value : '';
                }
            }

            document.addEventListener('DOMContentLoaded', filterImportSections);
        </script>
    @endif
</x-admin-layout>
