<x-admin-layout active="dashboard" title="Admin Dashboard">
    <header class="bg-white border-b border-slate-200 px-6 py-4 sticky top-0 z-20">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center space-x-3">
                <img src="{{ asset('images/school-logo2.png') }}" alt="Logo" class="w-10 h-10 rounded-full border border-slate-200 object-cover">
                <div>
                    <h1 class="text-xl font-extrabold text-slate-900">Ginatilan Elementary School — Admin Center</h1>
                    <p class="text-xs font-semibold text-slate-500">School-wide faculty, sections, schedules, and enrollment control</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.teachers.index') }}" class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition shadow-xs">
                    + Register Teacher
                </a>
                <a href="{{ route('admin.classes.index') }}" class="px-3.5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold transition shadow-xs">
                    + Assign Section
                </a>
                <a href="{{ route('admin.schedules.index') }}" class="px-3.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold transition shadow-xs">
                    + Manage Schedules
                </a>
            </div>
        </div>
    </header>

    <main class="max-w-7xl w-full mx-auto p-4 sm:p-6 lg:p-8 space-y-6">

        <!-- KPI Stats Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="bg-white p-5 rounded-3xl border border-slate-200/80 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Faculty / Teachers</p>
                <p class="text-3xl font-extrabold text-indigo-700 mt-1">{{ $totalTeachers }}</p>
                <a href="{{ route('admin.teachers.index') }}" class="text-xs font-bold text-indigo-600 hover:underline mt-2 inline-block">Manage Teachers &rarr;</a>
            </div>

            <div class="bg-white p-5 rounded-3xl border border-slate-200/80 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Active Sections</p>
                <p class="text-3xl font-extrabold text-teal-700 mt-1">{{ $totalClasses }}</p>
                <a href="{{ route('admin.classes.index') }}" class="text-xs font-bold text-teal-600 hover:underline mt-2 inline-block">Assign Advisers &rarr;</a>
            </div>

            <div class="bg-white p-5 rounded-3xl border border-slate-200/80 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Enrolled Students</p>
                <p class="text-3xl font-extrabold text-amber-600 mt-1">{{ $totalStudents }}</p>
                <a href="{{ route('admin.students.index') }}" class="text-xs font-bold text-amber-600 hover:underline mt-2 inline-block">Student Directory &rarr;</a>
            </div>

            <div class="bg-white p-5 rounded-3xl border border-slate-200/80 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Schedule Slots</p>
                <p class="text-3xl font-extrabold text-purple-700 mt-1">{{ $totalSchedules }}</p>
                <a href="{{ route('admin.schedules.index') }}" class="text-xs font-bold text-purple-600 hover:underline mt-2 inline-block">Edit Timetables &rarr;</a>
            </div>

            <div class="bg-white p-5 rounded-3xl border border-slate-200/80 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">School Grade Avg</p>
                <p class="text-3xl font-extrabold text-emerald-600 mt-1">{{ $schoolAverage ? number_format($schoolAverage, 1) . '%' : 'N/A' }}</p>
                <a href="{{ route('admin.reports.index') }}" class="text-xs font-bold text-emerald-600 hover:underline mt-2 inline-block">View Reports &rarr;</a>
            </div>
        </div>

        <!-- Sections & Assigned Advisers Overview -->
        <div class="bg-white rounded-3xl border border-slate-200/80 overflow-hidden shadow-xs">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h2 class="font-extrabold text-base text-slate-900">Sections & Assigned Homeroom Teachers</h2>
                    <p class="text-xs text-slate-500">Live overview of every Grade 1–6 section, room, and adviser assignment</p>
                </div>
                <a href="{{ route('admin.classes.index') }}" class="text-xs font-bold text-indigo-600 hover:underline">Manage All Sections</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">Grade & Section</th>
                            <th class="py-3 px-4">Assigned Teacher</th>
                            <th class="py-3 px-4">Employee ID</th>
                            <th class="py-3 px-4">Room</th>
                            <th class="py-3 px-4 text-center">Students</th>
                            <th class="py-3 px-4 text-right">Schedule</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($classes as $class)
                            <tr class="hover:bg-slate-50">
                                <td class="py-3.5 px-4 font-bold text-slate-900">{{ $class->class_name }}</td>
                                <td class="py-3.5 px-4 font-semibold text-indigo-700">
                                    {{ $class->teacher ? $class->teacher->first_name . ' ' . $class->teacher->last_name : 'Unassigned' }}
                                </td>
                                <td class="py-3.5 px-4 font-mono text-slate-500">{{ $class->teacher->employee_id ?? '—' }}</td>
                                <td class="py-3.5 px-4 text-slate-600">{{ $class->room ?: 'Main Bldg' }}</td>
                                <td class="py-3.5 px-4 text-center font-bold">{{ $class->students_count }}</td>
                                <td class="py-3.5 px-4 text-right">
                                    <a href="{{ route('admin.schedules.index', ['class_id' => $class->id]) }}"
                                       class="text-xs font-bold text-purple-600 hover:underline">
                                        Manage Schedule
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-slate-400">No sections created yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </main>
</x-admin-layout>