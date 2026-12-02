
<x-teacher-layout active="class-settings" title="My Classroom">

    <!-- Page Header -->
    <header class="bg-white border-b border-slate-200/80 px-6 py-4">
        <div class="max-w-7xl mx-auto flex items-center gap-3">
            <div class="w-10 h-10 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center border border-sky-100">
                <i class="fa-solid fa-school text-lg"></i>
            </div>

            <div>
                <h1 class="text-xl font-extrabold text-slate-900">
                    My Classroom
                </h1>
                <p class="text-xs font-semibold text-slate-500">
                    View your assigned classes and enrolled students.
                </p>
            </div>
        </div>
    </header>

    <div class="max-w-7xl mx-auto p-4 sm:p-6 lg:p-8 space-y-6">

        <!-- Information Notice -->
        <div class="rounded-2xl border border-sky-200 bg-sky-50 p-4 flex gap-3">
            <i class="fa-solid fa-circle-info text-sky-600 mt-0.5"></i>
            <p class="text-sm text-sky-800">
                Official class creation, section assignments, and teacher
                assignments are managed by the school administrator.
                Contact your administrator if your class information needs
                to be changed.
            </p>
        </div>

        <!-- Overview Cards -->
        <section class="grid grid-cols-1 sm:grid-cols-2 gap-4">

            <div class="bg-white rounded-3xl border border-slate-200 p-5 shadow-sm">
                <p class="text-xs font-bold text-slate-500 uppercase tracking-wide">
                    Assigned Classes
                </p>

                <h2 class="text-3xl font-extrabold text-slate-900 mt-2">
                    {{ $classes->count() }}
                </h2>
            </div>

            <div class="bg-white rounded-3xl border border-slate-200 p-5 shadow-sm">
                <p class="text-xs font-bold text-slate-500 uppercase tracking-wide">
                    Total Students
                </p>

                <h2 class="text-3xl font-extrabold text-slate-900 mt-2">
                    {{ $classes->sum('students_count') }}
                </h2>
            </div>

        </section>

        <!-- Assigned Classes -->
        <section class="bg-white rounded-3xl border border-slate-200 p-5 sm:p-7 shadow-sm">

            <div class="flex items-center gap-3 mb-6">
                <div class="w-11 h-11 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center">
                    <i class="fa-solid fa-chalkboard"></i>
                </div>

                <div>
                    <h2 class="text-base font-extrabold text-slate-900">
                        My Assigned Classes
                    </h2>

                    <p class="text-xs font-medium text-slate-500 mt-1">
                        Your official classroom assignments.
                    </p>
                </div>
            </div>

            @forelse($classes as $class)

                <div class="border border-slate-200 rounded-2xl p-5 mb-4 last:mb-0 hover:border-sky-200 transition">

                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">

                        <div class="flex items-start gap-4">
                            <div class="w-11 h-11 shrink-0 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                                <i class="fa-solid fa-school"></i>
                            </div>

                            <div>
                                <h3 class="text-sm font-extrabold text-slate-900">
                                    {{ $class->class_name }}
                                </h3>

                                <p class="text-xs font-semibold text-slate-500 mt-1">
                                    {{ $class->grade_level }} · {{ $class->section }}
                                </p>

                                <div class="flex flex-wrap gap-x-4 gap-y-2 mt-3 text-xs text-slate-500">
                                    <span>
                                        <i class="fa-solid fa-door-open mr-1"></i>
                                        {{ $class->room ?: 'No room assigned' }}
                                    </span>

                                    <span>
                                        <i class="fa-solid fa-calendar mr-1"></i>
                                        {{ $class->school_year }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 self-start">

                            <div class="flex items-center gap-2 text-xs font-bold bg-sky-50 text-sky-700 px-4 py-2.5 rounded-xl">
                                <i class="fa-solid fa-users"></i>

                                {{ $class->students_count }}
                                {{ $class->students_count === 1 ? 'Student' : 'Students' }}
                            </div>

                            <a
                                href="{{ route('teacher.classes.show', $class->id) }}"
                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-700 hover:bg-slate-800 text-white text-xs font-bold transition"
                            >
                                <i class="fa-solid fa-eye"></i>
                                View Class
                            </a>

                        </div>
                    </div>
                </div>

            @empty

                <div class="text-center py-12 border-2 border-dashed border-slate-200 rounded-2xl">
                    <div class="w-16 h-16 rounded-2xl bg-slate-50 text-slate-400 flex items-center justify-center mx-auto mb-4">
                        <i class="fa-solid fa-school text-2xl"></i>
                    </div>

                    <h3 class="text-sm font-extrabold text-slate-700">
                        No Assigned Classes
                    </h3>

                    <p class="text-xs text-slate-500 mt-2">
                        Please contact your school administrator for a class assignment.
                    </p>
                </div>

            @endforelse

        </section>

    </div>

</x-teacher-layout>
