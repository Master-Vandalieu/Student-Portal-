<x-admin-layout active="students" title="Bulk Student Import">
    <header class="bg-white border-b border-slate-200 px-6 py-4 sticky top-0 z-20">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <a href="{{ route('admin.students.index') }}" class="text-[11px] font-bold text-slate-500 hover:text-slate-800">
                    <i class="fa-solid fa-arrow-left mr-1"></i> Back to Student Master Enrollment
                </a>
                <h1 class="text-xl font-extrabold text-slate-900 mt-1">All-in-One Bulk Student Import</h1>
                <p class="text-xs font-semibold text-slate-500">Upload one CSV/Excel file to auto-generate Grade Levels, Sections, Teachers, Students, and Portal Accounts</p>
            </div>
            <a href="{{ route('admin.students.import.template') }}"
               class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-700 hover:bg-slate-50 transition self-start">
                <i class="fa-solid fa-download"></i> Download Master CSV Template
            </a>
        </div>
    </header>

    <main class="max-w-5xl w-full mx-auto p-4 sm:p-6 lg:p-8 space-y-6">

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


@if(session('student_import_preview'))
    @php
        $preview = session('student_import_preview');
    @endphp

    <div class="bg-white rounded-3xl border border-slate-200 p-6 space-y-5">
        <div>
            <h2 class="text-lg font-extrabold text-slate-900">Review Imported Students</h2>
            <p class="text-xs text-slate-500 mt-1">
                File: {{ $preview['file_name'] }}
            </p>
            <p class="text-xs text-slate-500">
                Review the student information and correct any highlighted errors before confirming.
            </p>
        </div>

        <form method="POST" action="{{ route('admin.students.import.confirm') }}" class="space-y-5">
            @csrf
            <input type="hidden" name="token" value="{{ $preview['token'] }}">

            @foreach($preview['rows'] as $index => $row)
                <div class="rounded-2xl border {{ !empty($row['errors']) ? 'border-red-200 bg-red-50/40' : 'border-slate-200' }} p-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-extrabold text-slate-800">
                            Student Row {{ $row['row_number'] }}
                        </h3>

                        @if(!empty($row['errors']))
                            <span class="text-xs font-bold text-red-600">Needs correction</span>
                        @else
                            <span class="text-xs font-bold text-emerald-600">Ready</span>
                        @endif
                    </div>

                    <input type="hidden" name="rows[{{ $index }}][row_number]" value="{{ $row['row_number'] }}">

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                        @foreach([
                            'lrn' => 'LRN',
                            'first_name' => 'First Name',
                            'middle_name' => 'Middle Name',
                            'last_name' => 'Last Name',
                            'gender' => 'Gender',
                            'date_of_birth' => 'Date of Birth',
                            'address' => 'Address',
                            'grade_level' => 'Grade Level',
                            'section' => 'Section',
                            'teacher_name' => 'Teacher Name',
                            'teacher_employee_id' => 'Teacher Employee ID',
                            'school_year' => 'School Year',
                            'room' => 'Room',
                            'class_id' => 'Class ID',
                        ] as $field => $label)
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">
                                    {{ $label }}
                                </label>

                                <input
                                    type="text"
                                    name="rows[{{ $index }}][{{ $field }}]"
                                    value="{{ $row['data'][$field] ?? '' }}"
                                    class="w-full rounded-lg border {{ isset($row['errors'][$field]) ? 'border-red-400 bg-red-50' : 'border-slate-200' }} px-3 py-2 text-xs"
                                >

                                @if(isset($row['errors'][$field]))
                                    <p class="mt-1 text-[10px] font-semibold text-red-600">
                                        {{ $row['errors'][$field] }}
                                    </p>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    @if(!empty($row['errors']))
                        <div class="rounded-lg bg-red-50 border border-red-200 p-3 space-y-1">
                            @foreach($row['errors'] as $message)
                                <p class="text-xs text-red-700">{{ $message }}</p>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach

            <div class="flex flex-wrap justify-end gap-3">
                <button
                    type="submit"
                    class="rounded-xl bg-emerald-600 px-5 py-3 text-xs font-bold text-white hover:bg-emerald-700"
                >
                    Confirm Import
                </button>
            </div>
        </form>
    </div>
@endif

        <div class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-xs space-y-6">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Upload Master School File</h2>
                <p class="text-xs text-slate-500 mt-1">Include <strong>Grade Level</strong>, <strong>Section</strong>, and <strong>Teacher</strong> columns in your CSV/Excel file and everything will be created automatically.</p>
            </div>

            <form method="POST" action="{{ route('admin.students.import.preview') }}" enctype="multipart/form-data" class="space-y-5">
                @csrf

                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1.5">Select CSV or Excel (.xlsx) File *</label>
                    <input type="file" name="students_file" accept=".csv,.txt,.xlsx" required
                           class="w-full px-4 py-3 rounded-xl border border-slate-200 text-xs font-semibold bg-slate-50 file:mr-4 file:px-4 file:py-2 file:rounded-lg file:border-0 file:bg-slate-800 file:text-white file:text-xs file:font-bold cursor-pointer">
                </div>

                @if($classes->isNotEmpty())
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Fallback Grade Level (Optional)</label>
                            <select name="grade_level" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold">
                                <option value="">Use Grade Level from CSV</option>
                                @foreach($gradeLevels as $gradeLevel)
                                    <option value="{{ $gradeLevel }}">{{ $gradeLevel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Fallback Section (Optional)</label>
                            <select name="class_id" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold">
                                <option value="">Use Section from CSV</option>
                                @foreach($classes as $class)
                                    <option value="{{ $class->id }}">{{ $class->class_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                @endif

                <div class="rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3.5 text-xs text-emerald-900 space-y-1">
                    <p class="font-extrabold">What gets generated automatically after confirmation:</p>
                    <p>• Missing <strong>Teachers</strong> (with Employee ID as their initial login password)</p>
                    <p>• Missing <strong>Grade Levels &amp; Sections</strong> linked to their assigned Teacher</p>
                    <p>• All <strong>Student Master Records</strong> &amp; <strong>Student Portal Accounts</strong> (with 12-digit LRN as initial password)</p>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold shadow-md cursor-pointer">
                        <i class="fa-solid fa-wand-magic-sparkles"></i> Upload &amp; Auto-Generate Everything
                    </button>
                </div>
            </form>
        </div>

    </main>
</x-admin-layout>