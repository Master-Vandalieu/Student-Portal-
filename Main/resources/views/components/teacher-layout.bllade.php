<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Teacher Portal - Gradely' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-slate-50 text-slate-900 antialiased font-sans" x-data="{ sidebarOpen: false }">

    <div class="min-h-screen flex">
        <!-- Mobile Backdrop -->
        <div x-show="sidebarOpen"
             x-transition.opacity
             @click="sidebarOpen = false"
             class="fixed inset-0 bg-slate-900/50 z-30 lg:hidden"></div>

        <!-- Sidebar -->
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed lg:static inset-y-0 left-0 z-40 w-64 bg-white border-r border-slate-200 flex flex-col transition-transform duration-200 ease-in-out shrink-0">

            <!-- Brand Header -->
            <div class="px-5 py-5 border-b border-slate-100 flex items-center justify-between">
                <a href="{{ route('teacher.dashboard') }}" class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-sky-600 text-white flex items-center justify-center font-black text-base shadow-sm">
                        G
                    </div>
                    <div>
                        <span class="block text-sm font-black tracking-tight text-slate-900 leading-none">Gradely</span>
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-sky-600 mt-1">Teacher Portal</span>
                    </div>
                </a>
                <button @click="sidebarOpen = false" class="lg:hidden text-slate-400 hover:text-slate-600 text-lg">✕</button>
            </div>

            <!-- Teacher Info Pill -->
            @php
                $authTeacher = auth('teacher')->user();
            @endphp
            @if($authTeacher)
                <div class="px-4 py-3.5 mx-3 mt-4 rounded-2xl bg-slate-50 border border-slate-200/70">
                    <p class="text-xs font-extrabold text-slate-900 truncate">
                        {{ $authTeacher->first_name }} {{ $authTeacher->last_name }}
                    </p>
                    <p class="text-[11px] font-semibold text-slate-500 mt-0.5">
                        ID: {{ $authTeacher->employee_id }}
                    </p>
                </div>
            @endif

            <!-- Navigation -->
            <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
                <a href="{{ route('teacher.dashboard') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition {{ ($active ?? '') === 'dashboard' ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span>📊</span> <span>Dashboard</span>
                </a>

                <a href="{{ route('teacher.my-students') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition {{ ($active ?? '') === 'students' ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span>🎓</span> <span>My Students</span>
                </a>

                <a href="{{ route('teacher.attendance.index') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition {{ ($active ?? '') === 'attendance' ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span>📋</span> <span>Attendance</span>
                </a>

                <a href="{{ route('teacher.schedule.index') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition {{ ($active ?? '') === 'schedule' ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span>📅</span> <span>Class Schedule</span>
                </a>

                <a href="{{ route('teacher.assignments.index') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition {{ ($active ?? '') === 'assignments' ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span>📝</span> <span>Assignments</span>
                </a>

                <a href="{{ route('teacher.grades.index') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition {{ ($active ?? '') === 'grades' ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span>📈</span> <span>Grades (1st–3rd Qtr)</span>
                </a>

                <a href="{{ route('teacher.e-class-record') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition {{ ($active ?? '') === 'e-class-record' ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span>🧮</span> <span>E-Class Record</span>
                </a>

                <a href="{{ route('teacher.messages.index') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition {{ ($active ?? '') === 'messages' ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span>💬</span> <span>Messages</span>
                </a>

                <a href="{{ route('teacher.class-settings') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition {{ ($active ?? '') === 'class-settings' ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span>⚙️</span> <span>Class Settings</span>
                </a>
            </nav>

            <!-- Logout -->
            <div class="p-3 border-t border-slate-100">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold text-rose-600 hover:bg-rose-50 transition cursor-pointer">
                        <span>🚪</span> <span>Log Out</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Content Wrapper -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Mobile Top Bar -->
            <div class="lg:hidden bg-white border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <button @click="sidebarOpen = true" class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-bold text-slate-700">
                    ☰ Menu
                </button>
                <span class="text-xs font-extrabold text-slate-900">Gradely Teacher</span>
                <span class="w-10"></span>
            </div>

            {{ $slot }}
        </div>
    </div>

</body>
</html>