<x-teacher-layout active="class-settings" title="View Class">

    <!-- Header -->
    <header class="bg-white border-b border-slate-200 px-6 py-4">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center">
                    <i class="fa-solid fa-school text-lg"></i>
                </div>

                <div>
                    <h1 class="text-xl font-extrabold text-slate-900">
                        {{ $class->class_name }}
                    </h1>
                    <form
    method="POST"
    action="{{ route('teacher.class-settings.destroy', $class->id) }}"
    onsubmit="return confirm('Are you sure you want to delete this class? This action cannot be undone.');"
    class="mt-3"
>
    @csrf
    @method('DELETE')

    <button
        type="submit"
        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold transition"
    >
        <i class="fa-solid fa-trash"></i>
        Delete Class
    </button>
</form>
                    <p class="text-xs font-semibold text-slate-500 mt-1">
                        Class Information and Student List
                    </p>
                </div>
            </div>

            <a href="{{ route('teacher.class-settings') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-sm font-bold transition">
                <i class="fa-solid fa-arrow-left"></i>
                Back to Class Settings
            </a>
        </div>
    </header>

    <div class="max-w-7xl mx-auto p-4 sm:p-6 lg:p-8 space-y-6">

        <!-- Class Information -->
        <section class="bg-white rounded-3xl border border-slate-200 p-6 shadow-sm">
            <div class="flex items-center gap-3 mb-6">
                <div class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                    <i class="fa-solid fa-info-circle"></i>
                </div>

                <h2 class="text-base font-extrabold text-slate-900">
                    Class Details
                </h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

                <!-- Grade -->
                <div class="bg-slate-50 border border-slate-100 rounded-2xl p-4">
                    <p class="text-xs font-bold text-slate-500 mb-1">Grade Level</p>
                    <p class="text-sm font-extrabold text-slate-900">
                        {{ $class->grade_level }}
                    </p>
                </div>

                <!-- Section -->
                <div class="bg-slate-50 border border-slate-100 rounded-2xl p-4">
                    <p class="text-xs font-bold text-slate-500 mb-1">Section</p>
                    <p class="text-sm font-extrabold text-slate-900">
                        {{ $class->section }}
                    </p>
                </div>

                <!-- Room -->
                <div class="bg-slate-50 border border-slate-100 rounded-2xl p-4">
                    <p class="text-xs font-bold text-slate-500 mb-1">Room</p>
                    <p class="text-sm font-extrabold text-slate-900">
                        {{ $class->room ?: 'Not assigned' }}
                    </p>
                </div>

                <!-- School Year -->
                <div class="bg-slate-50 border border-slate-100 rounded-2xl p-4">
                    <p class="text-xs font-bold text-slate-500 mb-1">School Year</p>
                    <p class="text-sm font-extrabold text-slate-900">
                        {{ $class->school_year }}
                    </p>
                </div>

            </div>
        </section>

        <!-- Students -->
        <section class="bg-white rounded-3xl border border-slate-200 p-6 shadow-sm"
                 x-data="{ search: '' }">

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">
                        Enrolled Students
                    </h2>
                    <p class="text-xs text-slate-500 mt-1">
                        {{ $class->students_count }}
                        {{ $class->students_count === 1 ? 'student enrolled' : 'students enrolled' }}
                    </p>
                </div>

                <!-- Search -->
                <div class="relative w-full sm:max-w-xs">
                    <i class="fa-solid fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>

                    <input
                        type="text"
                        x-model="search"
                        placeholder="Search students..."
                        class="w-full pl-10 pr-4 py-3 rounded-xl border border-slate-200 bg-slate-50 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500 focus:bg-white"
                    >
                </div>
            </div>

            <!-- Student List -->
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead>
                        <tr class="border-b border-slate-200 text-xs uppercase text-slate-500">
                            <th class="px-4 py-3 font-bold">#</th>
                            <th class="px-4 py-3 font-bold">LRN</th>
                            <th class="px-4 py-3 font-bold">Student Name</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @forelse($class->students as $student)
                            <tr
                                x-show="
                                    search === '' ||
                                    '{{ strtolower($student->lrn) }}'.includes(search.toLowerCase()) ||
                                    '{{ strtolower($student->first_name) }}'.includes(search.toLowerCase()) ||
                                    '{{ strtolower($student->middle_name ?? '') }}'.includes(search.toLowerCase()) ||
                                    '{{ strtolower($student->last_name) }}'.includes(search.toLowerCase())
                                "
                                class="hover:bg-slate-50 transition"
                            >
                                <td class="px-4 py-4 text-slate-400 font-semibold">
                                    {{ $loop->iteration }}
                                </td>

                                <td class="px-4 py-4 font-mono text-slate-600">
                                    {{ $student->lrn }}
                                </td>

                                <td class="px-4 py-4 font-bold text-slate-800">
                                    {{ $student->last_name }},
                                    {{ $student->first_name }}
                                    {{ $student->middle_name }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-4 py-12 text-center">
                                    <div class="text-slate-400 mb-3">
                                        <i class="fa-solid fa-user-graduate text-3xl"></i>
                                    </div>
                                    <p class="font-bold text-slate-600">
                                        No students enrolled yet.
                                    </p>
                                    <p class="text-xs text-slate-400 mt-1">
                                        Use Add Student from Class Settings to enroll students.
                                    </p>
                                </td>
                            </tr>
                        @endforelse

                        <!-- No Search Results -->
                        <tr x-show="search !== '' && !$el.parentElement.querySelector('tr[x-show]:not([style*=display:none])')">
                            <td colspan="3" class="px-4 py-8 text-center text-slate-500">
                                No matching students found.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

        </section>

    </div>


</x-teacher-layout>
