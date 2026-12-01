<x-admin-layout active="teachers" title="Manage Teachers">
    <header class="bg-white border-b border-slate-200 px-6 py-4 sticky top-0 z-20">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Faculty &amp; Teacher Management</h1>
                <p class="text-xs font-semibold text-slate-500">Register teacher accounts, edit details, and assign sections</p>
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

        <!-- Register New Teacher Card -->
        <div class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-xs">
            <h2 class="text-base font-extrabold text-slate-900 mb-4">Register New Teacher</h2>
            <form method="POST" action="{{ route('admin.teachers.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @csrf
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Employee ID *</label>
                    <input type="text" name="employee_id" required placeholder="e.g. TCH-2026-005"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">First Name *</label>
                    <input type="text" name="first_name" required placeholder="Maria"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Last Name *</label>
                    <input type="text" name="last_name" required placeholder="Santos"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Initial Password *</label>
                    <input type="text" name="password" required value="Teacher123!"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Middle Name</label>
                    <input type="text" name="middle_name" placeholder="Optional"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Contact Number</label>
                    <input type="text" name="contact_number" placeholder="09XX-XXX-XXXX"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                </div>
                <div class="sm:col-span-2 flex items-end gap-3">
                    <div class="flex-1">
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Address</label>
                        <input type="text" name="address" placeholder="Ginatilan, Cebu"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                    </div>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm cursor-pointer shrink-0">
                        + Add Teacher
                    </button>
                </div>
            </form>
        </div>

        <!-- Registered Teachers Table -->
        <div class="bg-white rounded-3xl border border-slate-200/80 overflow-hidden shadow-xs">
            <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <h2 class="font-extrabold text-base text-slate-900">Registered Teachers ({{ $teachers->count() }})</h2>
                <form method="GET" class="flex items-center gap-2">
                    <input type="text" name="search" value="{{ $search }}" placeholder="Search name or Employee ID..."
                           class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs">
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-800 text-white text-xs font-bold cursor-pointer">Search</button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">Employee ID</th>
                            <th class="py-3 px-4">Teacher Name</th>
                            <th class="py-3 px-4">Assigned Sections</th>
                            <th class="py-3 px-4">Contact &amp; Address</th>
                            <th class="py-3 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($teachers as $t)
                            <tr class="hover:bg-slate-50">
                                <td class="py-3.5 px-4 font-mono font-bold text-indigo-700">{{ $t->employee_id }}</td>
                                <td class="py-3.5 px-4 font-bold text-slate-900">
                                    {{ $t->last_name }}, {{ $t->first_name }} {{ $t->middle_name }}
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @forelse($t->classes as $c)
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-teal-50 text-teal-700 border border-teal-200 text-[10px] font-bold">
                                                {{ $c->class_name }}
                                            </span>
                                        @empty
                                            <span class="text-slate-400">No section assigned</span>
                                        @endforelse
                                        <button type="button"
                                                data-id="{{ $t->id }}"
                                                data-name="{{ $t->first_name }} {{ $t->last_name }}"
                                                onclick="openAssignModal(this)"
                                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-[10px] font-bold cursor-pointer transition">
                                            + Assign
                                        </button>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 text-slate-500">
                                    <div>{{ $t->contact_number ?: '—' }}</div>
                                    @if($t->address)
                                        <div class="text-[11px] text-slate-400 truncate max-w-xs">{{ $t->address }}</div>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-3">
                                    <button type="button"
                                            data-id="{{ $t->id }}"
                                            data-employee-id="{{ $t->employee_id }}"
                                            data-first-name="{{ $t->first_name }}"
                                            data-middle-name="{{ $t->middle_name ?? '' }}"
                                            data-last-name="{{ $t->last_name }}"
                                            data-contact-number="{{ $t->contact_number ?? '' }}"
                                            data-address="{{ $t->address ?? '' }}"
                                            onclick="openEditTeacherModal(this)"
                                            class="text-xs font-bold text-indigo-600 hover:underline cursor-pointer">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('admin.teachers.destroy', $t->id) }}" onsubmit="return confirm('Remove this teacher?')" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-bold text-rose-600 hover:underline cursor-pointer">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-slate-400">No teachers found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </main>

    <!-- Edit Teacher Modal -->
    <div id="editTeacherModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
        <div class="bg-white rounded-3xl border border-slate-200 w-full max-w-lg p-6 shadow-xl space-y-5">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-base font-extrabold text-slate-900">Edit Teacher Information</h3>
                <button type="button" onclick="closeEditTeacherModal()" class="text-slate-400 hover:text-slate-700 text-sm font-bold cursor-pointer">✕</button>
            </div>

            <form id="editTeacherForm" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Employee ID *</label>
                        <input type="text" id="edit_employee_id" name="employee_id" required
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Contact Number</label>
                        <input type="text" id="edit_contact_number" name="contact_number"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">First Name *</label>
                        <input type="text" id="edit_first_name" name="first_name" required
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Middle Name</label>
                        <input type="text" id="edit_middle_name" name="middle_name"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Last Name *</label>
                        <input type="text" id="edit_last_name" name="last_name" required
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Address</label>
                    <input type="text" id="edit_address" name="address"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">New Password (Leave blank to keep current)</label>
                    <input type="text" name="password" placeholder="Optional new password (min 6 chars)"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="closeEditTeacherModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold cursor-pointer">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Assign Section Modal -->
    <div id="assignSectionModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
        <div class="bg-white rounded-3xl border border-slate-200 w-full max-w-md p-6 shadow-xl space-y-5">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900">Assign Section to Teacher</h3>
                    <p id="assignTeacherLabel" class="text-xs font-semibold text-indigo-600 mt-0.5"></p>
                </div>
                <button type="button" onclick="closeAssignModal()" class="text-slate-400 hover:text-slate-700 text-sm font-bold cursor-pointer">✕</button>
            </div>

            <form id="assignSectionForm" method="POST" class="space-y-4">
                @csrf

                <div class="flex gap-2 bg-slate-100 p-1 rounded-xl">
                    <label class="flex-1 text-center cursor-pointer">
                        <input type="radio" name="mode" value="existing" checked onchange="toggleAssignMode('existing')" class="sr-only peer">
                        <span class="block py-1.5 rounded-lg text-xs font-bold text-slate-600 peer-checked:bg-white peer-checked:text-indigo-700 peer-checked:shadow-xs transition">
                            Existing Section
                        </span>
                    </label>
                    <label class="flex-1 text-center cursor-pointer">
                        <input type="radio" name="mode" value="new" onchange="toggleAssignMode('new')" class="sr-only peer">
                        <span class="block py-1.5 rounded-lg text-xs font-bold text-slate-600 peer-checked:bg-white peer-checked:text-indigo-700 peer-checked:shadow-xs transition">
                            + New Section
                        </span>
                    </label>
                </div>

                <!-- Existing Section Picker -->
                <div id="existingSectionFields">
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Select Section *</label>
                    <select name="class_id" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold">
                        @foreach($allClasses as $cls)
                            <option value="{{ $cls->id }}">
                                {{ $cls->class_name }} (Current: {{ $cls->teacher ? $cls->teacher->first_name . ' ' . $cls->teacher->last_name : 'Unassigned' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- New Section Fields -->
                <div id="newSectionFields" class="hidden space-y-3">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Grade Level *</label>
                            <input type="text" name="grade_level" placeholder="e.g. Grade 1"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Section *</label>
                            <input type="text" name="section" placeholder="e.g. Section B"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">School Year</label>
                            <input type="text" name="school_year" value="2026-2027"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Room</label>
                            <input type="text" name="room" placeholder="e.g. Room 102"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold">
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="closeAssignModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold cursor-pointer">
                        Assign Section
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditTeacherModal(btn) {
            const form = document.getElementById('editTeacherForm');
            form.action = `/admin/teachers/${btn.dataset.id}`;
            document.getElementById('edit_employee_id').value = btn.dataset.employeeId || '';
            document.getElementById('edit_first_name').value = btn.dataset.firstName || '';
            document.getElementById('edit_middle_name').value = btn.dataset.middleName || '';
            document.getElementById('edit_last_name').value = btn.dataset.lastName || '';
            document.getElementById('edit_contact_number').value = btn.dataset.contactNumber || '';
            document.getElementById('edit_address').value = btn.dataset.address || '';

            const modal = document.getElementById('editTeacherModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeEditTeacherModal() {
            const modal = document.getElementById('editTeacherModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function openAssignModal(btn) {
            const form = document.getElementById('assignSectionForm');
            form.action = `/admin/teachers/${btn.dataset.id}/assign-section`;
            document.getElementById('assignTeacherLabel').textContent = `Adviser: ${btn.dataset.name}`;

            const modal = document.getElementById('assignSectionModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeAssignModal() {
            const modal = document.getElementById('assignSectionModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function toggleAssignMode(mode) {
            document.getElementById('existingSectionFields').classList.toggle('hidden', mode !== 'existing');
            document.getElementById('newSectionFields').classList.toggle('hidden', mode !== 'new');
        }
    </script>
</x-admin-layout>