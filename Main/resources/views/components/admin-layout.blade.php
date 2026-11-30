@props(['active' => 'dashboard', 'title' => 'Admin Portal'])

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — Ginatilan Elementary School Admin</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-slate-100 text-slate-800 font-sans antialiased"
      x-data="{
          sidebarCollapsed: localStorage.getItem('gradely_admin_sidebar_collapsed') === 'true',
          mobileSidebarOpen: false,
          toggleSidebar() {
              this.sidebarCollapsed = !this.sidebarCollapsed;
              localStorage.setItem('gradely_admin_sidebar_collapsed', this.sidebarCollapsed);
          }
      }">

    <div class="min-h-screen flex flex-row">

        <!-- Desktop Sidebar -->
        <aside class="hidden md:flex flex-col justify-between shrink-0 sticky top-0 h-screen transition-all duration-300 z-30"
               :class="sidebarCollapsed ? 'w-20' : 'w-64'"
               style="background: linear-gradient(180deg, #0f172a 0%, #1e1b4b 65%, #312e81 100%);">

            <div class="p-3.5 space-y-4">
                <!-- Collapse Button -->
                <div class="flex justify-end">
                    <button type="button" @click="toggleSidebar()"
                            class="h-7 w-7 rounded-lg bg-white/10 hover:bg-white/20 text-slate-300 hover:text-white flex items-center justify-center transition cursor-pointer">
                        <i class="fa-solid text-xs" :class="sidebarCollapsed ? 'fa-chevron-right' : 'fa-chevron-left'"></i>
                    </button>
                </div>

                <!-- Admin Identity Banner -->
                <div class="bg-indigo-600 text-white rounded-2xl p-3 flex items-center space-x-3 shadow-lg border border-indigo-400/30"
                     :class="sidebarCollapsed ? 'justify-center' : ''">
                    <div class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-user-shield text-base"></i>
                    </div>
                    <div x-show="!sidebarCollapsed" class="min-w-0">
                        <p class="text-sm font-extrabold leading-tight">School Admin</p>
                        <p class="text-[11px] text-indigo-200 truncate">{{ Auth::user()->name ?? 'Administrator' }}</p>
                    </div>
                </div>

                <!-- Nav Links -->
                <nav class="space-y-1 pt-2">
                    <p x-show="!sidebarCollapsed" class="px-3 text-[10px] font-bold uppercase tracking-wider text-indigo-300/70 pb-1">
                        Administration
                    </p>

                    <a href="{{ route('admin.dashboard') }}"
                       class="flex items-center rounded-xl px-3 py-2.5 text-sm font-semibold transition {{ $active === 'dashboard' ? 'bg-white/15 text-white shadow-xs border border-white/10' : 'text-slate-300 hover:text-white hover:bg-white/5' }}"
                       :class="sidebarCollapsed ? 'justify-center' : 'space-x-3'">
                        <i class="fa-solid fa-gauge-high w-5 text-center {{ $active === 'dashboard' ? 'text-indigo-300' : '' }}"></i>
                        <span x-show="!sidebarCollapsed">Dashboard</span>
                    </a>

                    <a href="{{ route('admin.teachers.index') }}"
                       class="flex items-center rounded-xl px-3 py-2.5 text-sm font-semibold transition {{ $active === 'teachers' ? 'bg-white/15 text-white shadow-xs border border-white/10' : 'text-slate-300 hover:text-white hover:bg-white/5' }}"
                       :class="sidebarCollapsed ? 'justify-center' : 'space-x-3'">
                        <i class="fa-solid fa-chalkboard-user w-5 text-center {{ $active === 'teachers' ? 'text-sky-300' : '' }}"></i>
                        <span x-show="!sidebarCollapsed">Teachers</span>
                    </a>

                    <a href="{{ route('admin.classes.index') }}"
                       class="flex items-center rounded-xl px-3 py-2.5 text-sm font-semibold transition {{ $active === 'classes' ? 'bg-white/15 text-white shadow-xs border border-white/10' : 'text-slate-300 hover:text-white hover:bg-white/5' }}"
                       :class="sidebarCollapsed ? 'justify-center' : 'space-x-3'">
                        <i class="fa-solid fa-school w-5 text-center {{ $active === 'classes' ? 'text-teal-300' : '' }}"></i>
                        <span x-show="!sidebarCollapsed">Sections & Assignments</span>
                    </a>

                    <a href="{{ route('admin.students.index') }}"
                       class="flex items-center rounded-xl px-3 py-2.5 text-sm font-semibold transition {{ $active === 'students' ? 'bg-white/15 text-white shadow-xs border border-white/10' : 'text-slate-300 hover:text-white hover:bg-white/5' }}"
                       :class="sidebarCollapsed ? 'justify-center' : 'space-x-3'">
                        <i class="fa-solid fa-user-graduate w-5 text-center {{ $active === 'students' ? 'text-amber-300' : '' }}"></i>
                        <span x-show="!sidebarCollapsed">Students</span>
                    </a>

                    <a href="{{ route('admin.schedules.index') }}"
                       class="flex items-center rounded-xl px-3 py-2.5 text-sm font-semibold transition {{ $active === 'schedules' ? 'bg-white/15 text-white shadow-xs border border-white/10' : 'text-slate-300 hover:text-white hover:bg-white/5' }}"
                       :class="sidebarCollapsed ? 'justify-center' : 'space-x-3'">
                        <i class="fa-solid fa-calendar-days w-5 text-center {{ $active === 'schedules' ? 'text-purple-300' : '' }}"></i>
                        <span x-show="!sidebarCollapsed">Class Schedules</span>
                    </a>

                    <a href="{{ route('admin.reports.index') }}"
                       class="flex items-center rounded-xl px-3 py-2.5 text-sm font-semibold transition {{ $active === 'reports' ? 'bg-white/15 text-white shadow-xs border border-white/10' : 'text-slate-300 hover:text-white hover:bg-white/5' }}"
                       :class="sidebarCollapsed ? 'justify-center' : 'space-x-3'">
                        <i class="fa-solid fa-chart-column w-5 text-center {{ $active === 'reports' ? 'text-emerald-300' : '' }}"></i>
                        <span x-show="!sidebarCollapsed">Grades & Reports</span>
                    </a>
                </nav>
            </div>

            <!-- Logout -->
            <div class="p-3.5 border-t border-white/10">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="w-full flex items-center rounded-xl px-3 py-2.5 text-sm font-bold text-rose-200 hover:text-white hover:bg-rose-500/25 transition cursor-pointer"
                            :class="sidebarCollapsed ? 'justify-center' : 'space-x-3'">
                        <i class="fa-solid fa-right-from-bracket w-5 text-center"></i>
                        <span x-show="!sidebarCollapsed">Log Out</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Content -->
        <div class="flex-1 flex flex-col min-w-0">
            {{ $slot }}
        </div>

    </div>

</body>
</html>