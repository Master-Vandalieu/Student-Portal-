<x-admin-layout active="classes" title="Sections & Teacher Assignments">
    <header class="bg-white border-b border-slate-200 px-6 py-4 sticky top-0 z-20">
        <div class="max-w-7xl mx-auto">
            <h1 class="text-xl font-extrabold text-slate-900">Sections & Teacher Assignments</h1>
            <p class="text-xs font-semibold text-slate-500">Create Grade 1–6 sections and assign or reassign homeroom teachers</p>
        </div>
    </header>

    <main class="max-w-7xl w-full mx-auto p-4 sm:p-6 lg:p-8 space-y-6">

        @if(session('success'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-3 text-xs font-bold text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <!-- Create & Assign New Section -->
        <div class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-xs">
            <h2 class="text-base font-extrabold text-slate-900 mb-4">Create Section & Assign Teacher</h2>
            <form method="POST" action="{{ route('admin.classes.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                @csrf
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Grade Level *</label>
                    <select name="grade_level" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold">
                        @foreach(['Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6'] as $gl)
                            <option value="{{ $gl }}">{{ $gl }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Section Name *</label>
                    <input type="text" name="section" required placeholder="e.g. Section A"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Assign Teacher *</label>
                    <select name="teacher_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold">
                        <option value="">Select Teacher...</option>
                        @foreach($teachers as $teacher)
                            <option value="{{ $teacher->id }}">
                                {{ $teacher->last_name }}, {{ $teacher->first_name }} ({{ $teacher->employee_id }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Room / Building</label>
                    <input type="text" name="room" placeholder="Room 101"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                </div>

                <div class="flex items-end gap-2">
                    <div class="flex-1">
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">School Year *</label>
                        <input type="text" name="school_year" value="2026-2027" required
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                    </div>
                    <button type="submit" class="px-4 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold cursor-pointer shrink-0">
                        + Assign
                    </button>
                </div>
            </form>
        </div>

        <!-- Sections List with Inline Teacher Reassignment -->
        <div class="bg-white rounded-3xl border border-slate-200/80 overflow-hidden shadow-xs">
            <div class="p-5 border-b border-slate-100">
                <h2 class="font-extrabold text-base text-slate-900">All School Sections ({{ $classes->count() }})</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">Class Section</th>
                            <th class="py-3 px-4">Room</th>
                            <th class="py-3 px-4">School Year</th>
                            <th class="py-3 px-4 text-center">Enrolled</th>
                            <th class="py-3 px-4">Reassign Homeroom Teacher</th>
                            <th class="py-3 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($classes as $class)
                            <tr class="hover:bg-slate-50">
                                <td class="py-3.5 px-4 font-bold text-slate-900">{{ $class->class_name }}</td>
                                <td class="py-3.5 px-4 text-slate-500">{{ $class->room ?: '—' }}</td>
                                <td class="py-3.5 px-4 text-slate-500">{{ $class->school_year }}</td>
                                <td class="py-3.5 px-4 text-center font-bold">{{ $class->students_count }}</td>
                                <td class="py-3.5 px-4">
                                    <form method="POST" action="{{ route('admin.classes.update', $class->id) }}" class="flex items-center gap-2">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="grade_level" value="{{ $class->grade_level }}">
                                        <input type="hidden" name="section" value="{{ $class->section }}">
                                        <input type="hidden" name="school_year" value="{{ $class->school_year }}">
                                        <input type="hidden" name="room" value="{{ $class->room }}">
                                        <select name="teacher_id" class="px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-bold">
                                            @foreach($teachers as $teacher)
                                                <option value="{{ $teacher->id }}" {{ $class->teacher_id == $teacher->id ? 'selected' : '' }}>
                                                    {{ $teacher->last_name }}, {{ $teacher->first_name }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold cursor-pointer">
                                            Save
                                        </button>
                                    </form>
                                </td>
                                <td class="py-3.5 px-4 text-right space-x-3">
                                    <a href="{{ route('admin.schedules.index', ['class_id' => $class->id]) }}" class="text-xs font-bold text-purple-600 hover:underline">
                                        Schedule
                                    </a>
                                    <form method="POST" action="{{ route('admin.classes.destroy', $class->id) }}" onsubmit="return confirm('Delete this section?')" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-bold text-rose-600 hover:underline cursor-pointer">Delete</button>
                                    </form>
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