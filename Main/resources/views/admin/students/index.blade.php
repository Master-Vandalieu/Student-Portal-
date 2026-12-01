<x-admin-layout active="students" title="Student Enrollment & Directory">
    <header class="bg-white border-b border-slate-200 px-6 py-4 sticky top-0 z-20">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Student Master Enrollment</h1>
                <p class="text-xs font-semibold text-slate-500">Enroll learners with 12-digit LRN, create student portal accounts, and assign sections</p>
            </div>
            <div class="flex items-center gap-2.5">
                <a href="{{ route('admin.students.import.template') }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-2xs transition">
                    <span>↓</span> Template
                </a>
                <a href="{{ route('admin.students.import') }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold shadow-sm transition">
                    <span>⇪</span> Bulk Import (Excel/CSV)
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

        <!-- Enroll New Student Card -->
        <div class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-xs">
            <h2 class="text-base font-extrabold text-slate-900 mb-4">Enroll New Student</h2>
            <form method="POST" action="{{ route('admin.students.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                @csrf
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">12-Digit LRN *</label>
                    <input type="text" name="lrn" required maxlength="12" pattern="\d{12}" placeholder="098765432112"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-mono font-semibold">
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
                <div class="flex items-end gap-2">
                    <div class="flex-1 min-w-0">
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Assign Section *</label>
                        <select name="class_id" required class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs font-bold">
                            @foreach($classes as $cls)
                                <option value="{{ $cls->id }}">{{ $cls->class_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold shadow-sm cursor-pointer shrink-0">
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
                    <select name="class_id" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-700">
                        <option value="">All Sections</option>
                        @foreach($classes as $cls)
                            <option value="{{ $cls->id }}" @selected((string) $classFilter === (string) $cls->id)>
                                {{ $cls->class_name }}
                            </option>
                        @endforeach
                    </select>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Search student or LRN..."
                           class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold cursor-pointer">
                        Filter
                    </button>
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
                        @forelse($students as $s)
                            <tr class="hover:bg-slate-50">
                                <td class="py-3.5 px-4 font-mono font-bold text-slate-800">{{ $s->lrn }}</td>
                                <td class="py-3.5 px-4 font-bold text-slate-900">
                                    {{ $s->last_name }}, {{ $s->first_name }} {{ $s->middle_name }}
                                </td>
                                <td class="py-3.5 px-4">
                                    @if($s->schoolClass)
                                        <span class="inline-block px-2.5 py-0.5 rounded-full bg-sky-50 text-sky-700 border border-sky-200 text-[10px] font-bold">
                                            {{ $s->schoolClass->class_name }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">Unassigned</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-slate-600 font-medium">
                                    {{ $s->schoolClass?->teacher ? $s->schoolClass->teacher->first_name . ' ' . $s->schoolClass->teacher->last_name : '—' }}
                                </td>
                                <td class="py-3.5 px-4">
                                    <form method="POST" action="{{ route('admin.students.update', $s->id) }}" class="inline-flex items-center gap-1.5">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="lrn" value="{{ $s->lrn }}">
                                        <input type="hidden" name="first_name" value="{{ $s->first_name }}">
                                        <input type="hidden" name="middle_name" value="{{ $s->middle_name }}">
                                        <input type="hidden" name="last_name" value="{{ $s->last_name }}">
                                        <input type="hidden" name="gender" value="{{ $s->gender ?? 'Male' }}">
                                        <select name="class_id" class="px-2.5 py-1.5 rounded-xl border border-slate-200 text-xs font-semibold">
                                            @foreach($classes as $cls)
                                                <option value="{{ $cls->id }}" @selected($s->class_id == $cls->id)>
                                                    {{ $cls->class_name }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold cursor-pointer">
                                            Move
                                        </button>
                                    </form>
                                </td>
                                <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-3">
                                    <button type="button"
                                            data-id="{{ $s->id }}"
                                            data-lrn="{{ $s->lrn }}"
                                            data-first-name="{{ $s->first_name }}"
                                            data-middle-name="{{ $s->middle_name ?? '' }}"
                                            data-last-name="{{ $s->last_name }}"
                                            data-gender="{{ $s->gender ?? 'Male' }}"
                                            data-class-id="{{ $s->class_id }}"
                                            onclick="openEditStudentModal(this)"
                                            class="text-xs font-bold text-indigo-600 hover:underline cursor-pointer">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('admin.students.destroy', $s->id) }}" onsubmit="return confirm('Remove this student and their portal account?')" class="inline">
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

    <!-- Edit Student Credentials Modal -->
    <div id="editStudentModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
        <div class="bg-white rounded-3xl border border-slate-200 w-full max-w-lg p-6 shadow-xl space-y-5">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900">Edit Student Credentials</h3>
                    <p class="text-xs text-slate-500">Update learner information, section assignment, or portal login password</p>
                </div>
                <button type="button" onclick="closeEditStudentModal()" class="text-slate-400 hover:text-slate-700 text-sm font-bold cursor-pointer">✕</button>
            </div>

            <form id="editStudentForm" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">12-Digit LRN (Login ID) *</label>
                        <input type="text" id="edit_student_lrn" name="lrn" required maxlength="12" pattern="\d{12}"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-mono font-semibold">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Gender</label>
                        <select id="edit_student_gender" name="gender" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">First Name *</label>
                        <input type="text" id="edit_student_first_name" name="first_name" required
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Middle Name</label>
                        <input type="text" id="edit_student_middle_name" name="middle_name"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Last Name *</label>
                        <input type="text" id="edit_student_last_name" name="last_name" required
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Assigned Section *</label>
                    <select id="edit_student_class_id" name="class_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold">
                        @foreach($classes as $cls)
                            <option value="{{ $cls->id }}">{{ $cls->class_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">New Portal Password (Leave blank to keep current)</label>
                    <input type="text" name="password" placeholder="Optional new password (min 6 chars)"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="closeEditStudentModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold cursor-pointer">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditStudentModal(btn) {
            const form = document.getElementById('editStudentForm');
            form.action = `/admin/students/${btn.dataset.id}`;
            document.getElementById('edit_student_lrn').value = btn.dataset.lrn || '';
            document.getElementById('edit_student_first_name').value = btn.dataset.firstName || '';
            document.getElementById('edit_student_middle_name').value = btn.dataset.middleName || '';
            document.getElementById('edit_student_last_name').value = btn.dataset.lastName || '';
            document.getElementById('edit_student_gender').value = btn.dataset.gender || 'Male';
            document.getElementById('edit_student_class_id').value = btn.dataset.classId || '';

            const modal = document.getElementById('editStudentModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeEditStudentModal() {
            const modal = document.getElementById('editStudentModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    </script>
</x-admin-layout>