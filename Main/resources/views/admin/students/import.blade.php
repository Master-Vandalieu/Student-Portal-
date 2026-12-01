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
                    <p class="font-extrabold">What gets generated automatically on upload:</p>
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