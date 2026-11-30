<x-admin-layout active="teachers" title="Manage Teachers">
    <header class="bg-white border-b border-slate-200 px-6 py-4 sticky top-0 z-20">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Faculty & Teacher Management</h1>
                <p class="text-xs font-semibold text-slate-500">Register teacher accounts, generate Employee IDs, and manage credentials</p>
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
                            <th class="py-3 px-4">Contact</th>
                            <th class="py-3 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($teachers as $t)
                            <tr class="hover:bg-slate-50">
                                <td class="py-3.5 px-4 font-mono font-bold text-indigo-700">{{ $t->employee_id }}</td>
                                <td class="py-3.5 px-4 font-bold text-slate-900">{{ $t->last_name }}, {{ $t->first_name }} {{ $t->middle_name }}</td>
                                <td class="py-3.5 px-4">
                                    @forelse($t->classes as $c)
                                        <span class="inline-block px-2 py-0.5 rounded-full bg-teal-50 text-teal-700 border border-teal-200 text-[10px] font-bold mr-1">
                                            {{ $c->class_name }}
                                        </span>
                                    @empty
                                        <span class="text-slate-400">No section assigned</span>
                                    @endforelse
                                </td>
                                <td class="py-3.5 px-4 text-slate-500">{{ $t->contact_number ?: '—' }}</td>
                                <td class="py-3.5 px-4 text-right">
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
</x-admin-layout>