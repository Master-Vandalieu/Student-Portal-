<x-admin-layout active="schedules" title="Class Schedules Manager">
    <header class="bg-white border-b border-slate-200 px-6 py-4 sticky top-0 z-20">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Master Class Schedules</h1>
                <p class="text-xs font-semibold text-slate-500">Manually assign schedules per section—entries automatically appear on the assigned teacher &amp; enrolled students' portals</p>
            </div>

            <form method="GET" action="{{ route('admin.schedules.index') }}" class="flex items-center gap-2">
                <label class="text-[11px] font-bold uppercase text-slate-400">Section:</label>
                <select name="class_id" onchange="this.form.submit()" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-800 bg-white shadow-2xs">
                    @foreach($classes as $c)
                        <option value="{{ $c->id }}" {{ $selectedClassId == $c->id ? 'selected' : '' }}>
                            {{ $c->class_name }} ({{ $c->teacher ? $c->teacher->first_name . ' ' . $c->teacher->last_name : 'Unassigned' }})
                        </option>
                    @endforeach
                </select>
            </form>
        </div>
    </header>

    <main class="max-w-7xl w-full mx-auto p-4 sm:p-6 lg:p-8 space-y-6">

        @if(session('success'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-3 text-xs font-bold text-emerald-800">
                ✅ {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-2xl border border-red-200 bg-red-50 px-5 py-3 text-xs text-red-700 space-y-1">
                @foreach($errors->all() as $error)
                    <p>• {{ $error }}</p>
                @endforeach
            </div>
        @endif

        @if($selectedClass)
            <!-- Manual Schedule Assignment Form -->
            <div class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-xs" x-data="{ isBreak: false }">
                <div class="mb-5 pb-4 border-b border-slate-100">
                    <h2 class="text-base font-extrabold text-slate-900">
                        Assign Schedule Slot for {{ $selectedClass->class_name }}
                    </h2>
                    <p class="text-xs text-slate-500">
                        Adviser: <span class="font-bold text-indigo-700">{{ $selectedClass->teacher ? $selectedClass->teacher->first_name . ' ' . $selectedClass->teacher->last_name : 'Unassigned' }}</span>
                        &bull; Default Room: <span class="font-bold text-slate-700">{{ $selectedClass->room ?: 'Main Bldg' }}</span>
                    </p>
                </div>

                <form method="POST" action="{{ route('admin.schedules.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4 items-end">
                    @csrf
                    <input type="hidden" name="class_id" value="{{ $selectedClass->id }}">

                    <!-- 1. Days -->
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Days *</label>
                        <input type="text"
                               name="day_of_week"
                               value="{{ old('day_of_week', 'Mon - Fri') }}"
                               required
                               placeholder="e.g. Mon - Fri or Monday"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold bg-slate-50 focus:bg-white">
                    </div>

                    <!-- 2. Time Slot -->
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Time Slot *</label>
                        <input type="text"
                               name="time_slot"
                               value="{{ old('time_slot') }}"
                               required
                               placeholder="e.g. 8:00 AM - 9:00 AM"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold bg-slate-50 focus:bg-white">
                    </div>

                    <!-- 3. Subject / Activity -->
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Subject / Activity *</label>
                        <input type="text"
                               name="subject"
                               value="{{ old('subject') }}"
                               required
                               placeholder="e.g. Mathematics or Recess"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold bg-slate-50 focus:bg-white">
                    </div>

                    <!-- 4. Room -->
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Room</label>
                        <input type="text"
                               name="room"
                               value="{{ old('room', $selectedClass->room) }}"
                               placeholder="e.g. Room 2"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold bg-slate-50 focus:bg-white">
                    </div>

                    <!-- 5. Assigned Teacher -->
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Assigned Teacher</label>
                        <select name="teacher_id"
                                :disabled="isBreak"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold bg-slate-50 focus:bg-white disabled:opacity-50">
                            @foreach($teachers as $t)
                                <option value="{{ $t->id }}" {{ $selectedClass->teacher_id == $t->id ? 'selected' : '' }}>
                                    {{ $t->last_name }}, {{ $t->first_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- 6. Break Checkbox & Submit -->
                    <div class="flex items-center gap-3">
                        <label class="flex items-center space-x-1.5 text-xs font-bold text-slate-600 cursor-pointer shrink-0">
                            <input type="checkbox" name="is_break" value="1" x-model="isBreak" class="rounded border-slate-300 text-purple-600">
                            <span>Break</span>
                        </label>

                        <button type="submit" class="flex-1 px-4 py-2.5 rounded-xl bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold shadow-sm transition cursor-pointer">
                            + Add Slot
                        </button>
                    </div>
                </form>
            </div>

            <!-- Current Section Timetable -->
            <div class="bg-white rounded-3xl border border-slate-200/80 overflow-hidden shadow-xs">
                <div class="p-5 border-b border-slate-100">
                    <h2 class="font-extrabold text-base text-slate-900">{{ $selectedClass->class_name }} Weekly Schedule ({{ $schedules->count() }} slots)</h2>
                    <p class="text-xs text-slate-500">Live synced to assigned teachers &amp; all students enrolled in {{ $selectedClass->class_name }}</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-700">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-4">Days</th>
                                <th class="py-3 px-4">Time Slot</th>
                                <th class="py-3 px-4">Subject / Activity</th>
                                <th class="py-3 px-4">Room</th>
                                <th class="py-3 px-4">Assigned Teacher</th>
                                <th class="py-3 px-4 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($schedules as $slot)
                                <tr class="{{ $slot->is_break ? 'bg-amber-50/70' : 'hover:bg-slate-50' }}">
                                    <td class="py-3.5 px-4 font-semibold text-slate-500">{{ $slot->day_of_week }}</td>
                                    <td class="py-3.5 px-4 font-bold text-indigo-700">{{ $slot->time_slot }}</td>
                                    <td class="py-3.5 px-4 font-bold text-slate-900">
                                        @if($slot->is_break)
                                            <span class="px-2.5 py-0.5 rounded-full bg-amber-200/80 text-amber-900 text-[11px]">🍎 {{ $slot->subject }}</span>
                                        @else
                                            {{ $slot->subject }}
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-500">{{ $slot->room ?: '—' }}</td>
                                    <td class="py-3.5 px-4 text-slate-600">
                                        {{ $slot->is_break ? 'Break / Recess' : ($slot->teacher ? $slot->teacher->first_name . ' ' . $slot->teacher->last_name : '—') }}
                                    </td>
                                    <td class="py-3.5 px-4 text-right">
                                        <form method="POST" action="{{ route('admin.schedules.destroy', $slot->id) }}" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-bold text-rose-600 hover:underline cursor-pointer">Remove</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-10 text-center text-slate-400">
                                        No schedule slots added for this section yet. Fill out the form above to manually assign schedules.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

    </main>
</x-admin-layout>