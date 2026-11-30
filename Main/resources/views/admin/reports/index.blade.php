<x-admin-layout active="reports" title="Grades & Reports Monitor">
    <header class="bg-white border-b border-slate-200 px-6 py-4 sticky top-0 z-20">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">School-Wide Academic Reports</h1>
                <p class="text-xs font-semibold text-slate-500">Monitor teacher-uploaded quarterly grades across all sections (1st–3rd Quarter)</p>
            </div>

            <form method="GET" action="{{ route('admin.reports.index') }}" class="flex items-center gap-2">
                <select name="class_id" onchange="this.form.submit()" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-bold">
                    @foreach($classes as $c)
                        <option value="{{ $c->id }}" {{ $selectedClassId == $c->id ? 'selected' : '' }}>{{ $c->class_name }}</option>
                    @endforeach
                </select>
                <select name="quarter" onchange="this.form.submit()" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-bold">
                    @foreach(['1st', '2nd', '3rd'] as $q)
                        <option value="{{ $q }}" {{ $selectedQuarter === $q ? 'selected' : '' }}>{{ $q }} Quarter</option>
                    @endforeach
                </select>
            </form>
        </div>
    </header>

    <main class="max-w-7xl w-full mx-auto p-4 sm:p-6 lg:p-8 space-y-6">
        <div class="bg-white rounded-3xl border border-slate-200/80 overflow-hidden shadow-xs">
            <div class="p-5 border-b border-slate-100">
                <h2 class="font-extrabold text-base text-slate-900">
                    {{ $selectedClass->class_name ?? 'Section' }} — {{ $selectedQuarter }} Quarter Averages
                </h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">LRN</th>
                            <th class="py-3 px-4">Student Name</th>
                            <th class="py-3 px-4 text-center">Subjects Graded</th>
                            <th class="py-3 px-4 text-center">Quarterly Average</th>
                            <th class="py-3 px-4 text-center">Standing</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($students as $st)
                            @php
                                $stGrades = $gradesByStudent->get($st->id) ?? collect();
                                $avg = $stGrades->count() > 0 ? round($stGrades->avg('quarterly_grade'), 1) : null;
                            @endphp
                            <tr class="hover:bg-slate-50">
                                <td class="py-3.5 px-4 font-mono text-slate-500">{{ $st->lrn }}</td>
                                <td class="py-3.5 px-4 font-bold text-slate-900">{{ $st->last_name }}, {{ $st->first_name }}</td>
                                <td class="py-3.5 px-4 text-center font-semibold">{{ $stGrades->count() }}</td>
                                <td class="py-3.5 px-4 text-center font-extrabold text-teal-700">{{ $avg !== null ? $avg . '%' : '—' }}</td>
                                <td class="py-3.5 px-4 text-center">
                                    @if($avg === null)
                                        <span class="text-slate-400">Pending</span>
                                    @elseif($avg >= 75)
                                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-bold text-[11px]">Passed</span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700 font-bold text-[11px]">Needs Support</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-slate-400">No students in this section.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</x-admin-layout>