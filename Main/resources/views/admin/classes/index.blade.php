<x-admin-layout active="classes" title="Sections & Teacher Assignments">
    <header class="bg-white border-b border-slate-200 px-6 py-4 sticky top-0 z-20">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Sections &amp; Teacher Assignments</h1>
                <p class="text-xs font-semibold text-slate-500">Create Grade 1–6 sections and assign or reassign homeroom teachers</p>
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

        <!-- Create Section & Assign Teacher Card -->
        <div class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-xs">
            <h2 class="text-base font-extrabold text-slate-900 mb-4">Create Section &amp; Assign Teacher</h2>
            <form method="POST" action="{{ route('admin.classes.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                @csrf
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Grade Level *</label>
                    <select name="grade_level" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold">
                        @foreach(['Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6'] as $grade)
                            <option value="{{ $grade }}">{{ $grade }}</option>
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
                        @foreach($teachers as $t)
                            <option value="{{ $t->id }}">{{ $t->last_name }}, {{ $t->first_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Room / Building</label>
                    <input type="text" name="room" placeholder="Room 101"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                </div>
                <div class="flex items-end gap-2">
                    <div class="flex-1 min-w-0">
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">School Year *</label>
                        <input type="text" name="school_year" required value="2026-2027"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                    </div>
                    <button type="submit" class="px-4 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold shadow-sm cursor-pointer shrink-0">
                        + Assign
                    </button>
                </div>
            </form>
        </div>

        <!-- All School Sections Table -->
        <div class="bg-white rounded-3xl border border-slate-200/80 overflow-hidden shadow-xs">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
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
                        @forelse($classes as $c)
                            <tr class="hover:bg-slate-50">
                                <td class="py-3.5 px-4 font-extrabold text-slate-900">{{ $c->class_name }}</td>
                                <td class="py-3.5 px-4 text-slate-600 font-medium">{{ $c->room ?: '—' }}</td>
                                <td class="py-3.5 px-4 text-slate-600">{{ $c->school_year }}</td>
                                <td class="py-3.5 px-4 text-center font-extrabold text-slate-900">{{ $c->students_count }}</td>
                                <td class="py-3.5 px-4">
                                    <form method="POST" action="{{ route('admin.classes.update', $c->id) }}" class="inline-flex items-center gap-2">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="grade_level" value="{{ $c->grade_level }}">
                                        <input type="hidden" name="section" value="{{ $c->section }}">
                                        <input type="hidden" name="school_year" value="{{ $c->school_year }}">
                                        <input type="hidden" name="room" value="{{ $c->room }}">
                                        <select name="teacher_id" required class="px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-semibold">
                                            @foreach($teachers as $t)
                                                <option value="{{ $t->id }}" @selected($c->teacher_id == $t->id)>
                                                    {{ $t->last_name }}, {{ $t->first_name }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold cursor-pointer">
                                            Save
                                        </button>
                                    </form>
                                </td>
                                <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-3">
                                    <button type="button"
                                            data-id="{{ $c->id }}"
                                            data-grade-level="{{ $c->grade_level }}"
                                            data-section="{{ $c->section }}"
                                            data-teacher-id="{{ $c->teacher_id }}"
                                            data-room="{{ $c->room ?? '' }}"
                                            data-school-year="{{ $c->school_year }}"
                                            onclick="openEditClassModal(this)"
                                            class="text-xs font-bold text-teal-600 hover:underline cursor-pointer">
                                        Edit
                                    </button>
                                    <a href="{{ route('admin.schedules.index', ['class_id' => $c->id]) }}"
                                       class="text-xs font-bold text-indigo-600 hover:underline">
                                        Schedule
                                    </a>
                                    <form method="POST"
      action="{{ route('admin.classes.destroy', $c->id) }}"
      onsubmit="return confirm('Are you sure you want to delete {{ $c->class_name }}? This action is only allowed if the class has no students, grades, attendance, assignments, schedules, or other academic records.')"
      class="inline">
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

    <!-- Edit Section Modal -->
    <div id="editClassModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
        <div class="bg-white rounded-3xl border border-slate-200 w-full max-w-lg p-6 shadow-xl space-y-5">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900">Edit Section Details</h3>
                    <p class="text-xs text-slate-500">Update grade level, section name, room assignment, school year, or adviser</p>
                </div>
                <button type="button" onclick="closeEditClassModal()" class="text-slate-400 hover:text-slate-700 text-sm font-bold cursor-pointer">✕</button>
            </div>

            <form id="editClassForm" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Grade Level *</label>
                        <select id="edit_class_grade_level" name="grade_level" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold">
                            @foreach(['Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6'] as $grade)
                                <option value="{{ $grade }}">{{ $grade }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Section Name *</label>
                        <input type="text" id="edit_class_section" name="section" required placeholder="e.g. Section A"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Homeroom Adviser *</label>
                    <select id="edit_class_teacher_id" name="teacher_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold">
                        @foreach($teachers as $t)
                            <option value="{{ $t->id }}">{{ $t->last_name }}, {{ $t->first_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Room / Building</label>
                        <input type="text" id="edit_class_room" name="room" placeholder="e.g. Room 201"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">School Year *</label>
                        <input type="text" id="edit_class_school_year" name="school_year" required placeholder="2026-2027"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="closeEditClassModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold cursor-pointer">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditClassModal(btn) {
            const form = document.getElementById('editClassForm');
            form.action = `/admin/classes/${btn.dataset.id}`;
            document.getElementById('edit_class_grade_level').value = btn.dataset.gradeLevel || 'Grade 1';
            document.getElementById('edit_class_section').value = btn.dataset.section || '';
            document.getElementById('edit_class_teacher_id').value = btn.dataset.teacherId || '';
            document.getElementById('edit_class_room').value = btn.dataset.room || '';
            document.getElementById('edit_class_school_year').value = btn.dataset.schoolYear || '2026-2027';

            const modal = document.getElementById('editClassModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeEditClassModal() {
            const modal = document.getElementById('editClassModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    </script>
</x-admin-layout>