<x-admin-layout active="students" title="Student Enrollment & Directory">
    <header class="bg-white border-b border-slate-200 px-6 py-4 sticky top-0 z-20">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Student Master Enrollment</h1>
                <p class="text-xs font-semibold text-slate-500">Enroll learners with 12-digit LRN, create student portal accounts, and assign sections</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.students.import.template') }}"
                   class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-700 hover:bg-slate-50 transition">
                    <i class="fa-solid fa-download"></i> Template
                </a>
                <a href="{{ route('admin.students.import') }}"
                   class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold transition">
                    <i class="fa-solid fa-file-arrow-up"></i> Bulk Import (Excel/CSV)
                </a>
            </div>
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

        <!-- Enroll New Student Form -->
        <div class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-xs">
            <h2 class="text-base font-extrabold text-slate-900 mb-4">Enroll New Student</h2>
            <form method="POST" action="{{ route('admin.students.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4">
                @csrf
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">12-Digit LRN *</label>
                    <input type="text" name="lrn" maxlength="12" required placeholder="098765432112"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-mono font-bold">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">First Name *</label>
                    <input type="text" name="first_name" required placeholder="Juan"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Middle Name</label>
                    <input type="text" name="middle_name" placeholder="Dela"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Last Name *</label>
                    <input type="text" name="last_name" required placeholder="Cruz"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Assign Section *</label>
                    <select name="class_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold">
                        @foreach($classes as $c)
                            <option value="{{ $c->id }}">{{ $c->class_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="w-full px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold cursor-pointer">
                        + Enroll Student
                    </button>
                </div>
            </form>
        </div>

        <!-- Enrolled Students Table -->
        <div class="bg-white rounded-3xl border border-slate-200/80 overflow-hidden shadow-xs">
            <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <h2 class="font-extrabold text-base text-slate-900">Enrolled Students ({{ $students->count() }})</h2>
                <form method="GET" class="flex flex-wrap items-center gap-2">
                    <select name="class_id" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-bold">
                        <option value="">All Sections</option>
                        @foreach($classes as $c)
                            <option value="{{ $c->id }}" {{ $classFilter == $c->id ? 'selected' : '' }}>{{ $c->class_name }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Search student or LRN..."
                           class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs">
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-800 text-white text-xs font-bold cursor-pointer">Filter</button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">LRN</th>
                            <th class="py-3 px-4">Student Name</th>
                            <th class="py-3 px-4">Current Section</th>
                            <th class="py-3 px-4">Adviser</th>
                            <th class="py-3 px-4">Transfer Section</th>
                            <th class="py-3 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($students as $st)
                            <tr class="hover:bg-slate-50">
                                <td class="py-3.5 px-4 font-mono font-bold text-slate-700">{{ $st->lrn }}</td>
                                <td class="py-3.5 px-4 font-bold text-slate-900">{{ $st->last_name }}, {{ $st->first_name }} {{ $st->middle_name }}</td>
                                <td class="py-3.5 px-4">
                                    <span class="px-2.5 py-1 rounded-full bg-sky-50 text-sky-700 border border-sky-200 font-bold text-[11px]">
                                        {{ $st->schoolClass->class_name ?? 'Unassigned' }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-slate-600">
                                    {{ $st->schoolClass?->teacher ? $st->schoolClass->teacher->first_name . ' ' . $st->schoolClass->teacher->last_name : '—' }}
                                </td>
                                <td class="py-3.5 px-4">
                                    <form method="POST" action="{{ route('admin.students.update', $st->id) }}" class="flex items-center gap-2">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="lrn" value="{{ $st->lrn }}">
                                        <input type="hidden" name="first_name" value="{{ $st->first_name }}">
                                        <input type="hidden" name="middle_name" value="{{ $st->middle_name }}">
                                        <input type="hidden" name="last_name" value="{{ $st->last_name }}">
                                        <select name="class_id" class="px-2.5 py-1.5 rounded-xl border border-slate-200 text-xs font-bold">
                                            @foreach($classes as $c)
                                                <option value="{{ $c->id }}" {{ $st->class_id == $c->id ? 'selected' : '' }}>
                                                    {{ $c->class_name }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-[11px] font-bold cursor-pointer">
                                            Move
                                        </button>
                                    </form>
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    <form method="POST" action="{{ route('admin.students.destroy', $st->id) }}" onsubmit="return confirm('Delete this student record?')" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-bold text-rose-600 hover:underline cursor-pointer">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-slate-400">No students enrolled yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </main>
</x-admin-layout>