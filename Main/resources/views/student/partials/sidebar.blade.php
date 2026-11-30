@props(['active' => 'dashboard'])

@php
    $sidebarUser = Auth::user();

    $sidebarStudent = $sidebarUser?->lrn
        ? \App\Models\Student::with(['schoolClass.teacher'])->where('lrn', $sidebarUser->lrn)->first()
        : null;

    $sidebarClass = $sidebarStudent?->schoolClass;
    $sidebarGradeLevel = $sidebarClass?->grade_level ?: 'Grade 1';
    $sidebarSection = $sidebarClass?->section ?: 'Section A';
    $sidebarClassLabel = $sidebarClass?->class_name ?: ($sidebarGradeLevel . ' - ' . $sidebarSection);

    $sidebarTeacher = $sidebarClass?->teacher;
    $sidebarTeacherName = $sidebarTeacher
        ? trim($sidebarTeacher->first_name . ' ' . $sidebarTeacher->last_name)
        : 'My Teacher';

    // Real-time assignments from the teacher for this student's section
    $sidebarAssignments = $sidebarStudent?->class_id
        ? \App\Models\Assignment::where('class_id', $sidebarStudent->class_id)
            ->orderByRaw('due_date IS NULL, due_date ASC')
            ->latest()
            ->get()
        : collect();

    // Real-time quarterly averages from uploaded grades (1st, 2nd, 3rd Quarter)
    $sidebarGrades = $sidebarStudent
        ? \App\Models\Grade::where('student_id', $sidebarStudent->id)
            ->whereIn('quarter', ['1st', '2nd', '3rd'])
            ->get()
        : collect();

    $q1Avg = $sidebarGrades->where('quarter', '1st')->avg('quarterly_grade');
    $q2Avg = $sidebarGrades->where('quarter', '2nd')->avg('quarterly_grade');
    $q3Avg = $sidebarGrades->where('quarter', '3rd')->avg('quarterly_grade');

    // Unread teacher replies count
    $unreadRepliesCount = ($sidebarStudent && $sidebarTeacher)
        ? \App\Models\TeacherMessage::where('student_id', $sidebarStudent->id)
            ->where('teacher_id', $sidebarTeacher->id)
            ->where('sender', 'teacher')
            ->where('is_read', false)
            ->count()
        : 0;
@endphp

<!-- Student Navigation Sidebar Component -->
<aside class="relative flex flex-col justify-between shrink-0 transition-all duration-300 ease-in-out z-40 select-none h-screen max-h-screen overflow-hidden"
       :class="sidebarCollapsed ? 'w-[74px]' : 'w-64'"
       style="background: linear-gradient(180deg, #101a2a 0%, #142236 38%, #1a2b44 72%, #3c516f 90%, #a2b5cc 100%);">

    <!-- Bottom Misty Gradient Overlay -->
    <div class="pointer-events-none absolute bottom-0 left-0 right-0 h-36 bg-gradient-to-t from-slate-200/55 via-slate-300/15 to-transparent z-10"></div>

    <div class="relative z-20 flex flex-col h-full min-h-0 p-3 sm:p-3.5">

        <!-- ============================================================== -->
        <!-- TOP SECTION: Collapse Toggle & Cyan Apple Banner / Button     -->
        <!-- ============================================================== -->

        <!-- EXPANDED TOP BAR -->
        <div x-show="!sidebarCollapsed" class="shrink-0 space-y-3 pb-3">
            
            <!-- Top Right Collapse Button (<) -->
            <div class="flex justify-end pt-1 pr-1">
                <button type="button" 
                        @click="toggleSidebar()" 
                        title="Collapse Sidebar"
                        class="h-7 w-7 rounded-lg bg-[#18273b] hover:bg-[#22354f] text-slate-300 hover:text-white flex items-center justify-center transition border border-white/10 shadow-sm cursor-pointer group">
                    <svg class="w-3.5 h-3.5 transform group-hover:-translate-x-0.5 transition-transform" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m15 18-6-6 6-6"/>
                    </svg>
                </button>
            </div>

            <!-- Cyan "Student" Banner Pill with Apple Icon & Dropdown Caret -->
            <div class="relative" x-data="{ openRoleMenu: false }">
                <button type="button" 
                        @click="openRoleMenu = !openRoleMenu"
                        @click.away="openRoleMenu = false"
                        class="w-full bg-[#00adef] hover:bg-[#009fdc] text-white flex items-center justify-between px-3.5 py-2.5 rounded-2xl shadow-lg transition duration-200 cursor-pointer border border-sky-400/30 group">
                    
                    <div class="flex items-center space-x-3">
                        <!-- Apple Outline Icon -->
                        <div class="w-8 h-8 rounded-xl bg-white/15 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 4.5c1.2-1.5 2.8-2.5 4.5-2.5 0 2-1 3.5-2.5 4.5"/>
                                <path d="M8.5 7.5C5.5 7.5 3 9.8 3 13.5c0 4.5 3.2 8.5 6 8.5 1.4 0 2.2-.8 3-0.8s1.6.8 3 .8c2.8 0 6-4 6-8.5 0-3.7-2.5-6-5.5-6-1.5 0-2.8.8-3.5 1.5-.7-.7-2-1.5-3.5-1.5z"/>
                            </svg>
                        </div>

                        <!-- Role Label -->
                        <div class="text-left">
                            <span class="text-sm font-bold tracking-wide block leading-tight">Student</span>
                            <span class="text-[10px] text-sky-100 font-medium block opacity-90 truncate max-w-[100px]">
                                {{ $sidebarUser->name ?? 'Learner' }}
                            </span>
                        </div>
                    </div>

                    <!-- Small Caret Down (▼) -->
                    <svg class="w-2.5 h-2.5 text-white/90 group-hover:translate-y-0.5 transition-transform" viewBox="0 0 10 6" fill="currentColor">
                        <path d="M0 0l5 6 5-6z"/>
                    </svg>
                </button>

                <!-- Student Profile Quick Dropdown -->
                <div x-show="openRoleMenu" 
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 scale-95 translate-y-[-5px]"
                     x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                     x-transition:leave-end="opacity-0 scale-95 translate-y-[-5px]"
                     class="absolute top-full left-0 right-0 mt-2 bg-[#121c2e] border border-slate-700/80 rounded-2xl shadow-2xl p-3 z-50 text-slate-200 text-xs"
                     style="display: none;">
                    
                    <div class="pb-2 border-b border-slate-700/60 mb-2">
                        <p class="font-bold text-white text-sm">{{ $sidebarUser->name ?? 'Student' }}</p>
                        <p class="text-[11px] text-slate-400">LRN: {{ $sidebarUser->lrn ?? 'N/A' }}</p>
                        <span class="inline-block mt-1 px-2 py-0.5 rounded-full bg-sky-500/20 text-sky-300 font-bold text-[10px]">
                            {{ $sidebarClassLabel }}
                        </span>
                    </div>

                    <div class="space-y-1">
                        <a href="{{ route('student.profile.edit') }}"
                           class="flex items-center justify-between p-2 rounded-xl hover:bg-white/10 transition text-slate-200">
                            <span class="flex items-center space-x-2">
                                <i class="fa-solid fa-user-circle text-cyan-400 text-xs"></i>
                                <span>My Profile</span>
                            </span>
                            <i class="fa-solid fa-chevron-right text-[10px] text-slate-500"></i>
                        </a>
                        <a href="{{ route('student.dashboard') }}" class="flex items-center space-x-2 p-2 rounded-xl hover:bg-white/10 transition text-slate-200">
                            <i class="fa-solid fa-house text-sky-400 text-xs"></i>
                            <span>My Dashboard</span>
                        </a>
                        <a href="{{ route('student.grades') }}" class="flex items-center space-x-2 p-2 rounded-xl hover:bg-white/10 transition text-slate-200">
                            <i class="fa-solid fa-graduation-cap text-teal-400 text-xs"></i>
                            <span>View Grades</span>
                        </a>
                        <button type="button" @click="openRoleMenu = false; showScheduleModal = true" class="w-full flex items-center space-x-2 p-2 rounded-xl hover:bg-white/10 transition text-slate-200 text-left cursor-pointer">
                            <i class="fa-solid fa-calendar-days text-indigo-400 text-xs"></i>
                            <span>Daily Schedule</span>
                        </button>
                        <form method="POST" action="{{ route('logout') }}" class="pt-1 border-t border-slate-700/60 mt-1">
                            @csrf
                            <button type="submit" class="w-full flex items-center space-x-2 p-2 rounded-xl hover:bg-red-500/20 text-red-400 transition cursor-pointer text-left">
                                <i class="fa-solid fa-right-from-bracket text-xs"></i>
                                <span>Log Out</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

        </div>

        <!-- COLLAPSED TOP BAR -->
        <div x-show="sidebarCollapsed" class="shrink-0 flex flex-col items-center space-y-3 pb-3" style="display: none;">
            
            <!-- Apple Icon Squircle Button -->
            <button type="button" 
                    @click="toggleSidebar()" 
                    title="Expand Sidebar"
                    class="w-12 h-12 rounded-2xl bg-[#00adef] hover:bg-[#009fdc] text-white flex items-center justify-center shadow-lg transition duration-200 cursor-pointer border border-sky-400/40 group">
                <svg class="w-6 h-6 text-white group-hover:scale-110 transition-transform" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 4.5c1.2-1.5 2.8-2.5 4.5-2.5 0 2-1 3.5-2.5 4.5"/>
                    <path d="M8.5 7.5C5.5 7.5 3 9.8 3 13.5c0 4.5 3.2 8.5 6 8.5 1.4 0 2.2-.8 3-0.8s1.6.8 3 .8c2.8 0 6-4 6-8.5 0-3.7-2.5-6-5.5-6-1.5 0-2.8.8-3.5 1.5-.7-.7-2-1.5-3.5-1.5z"/>
                </svg>
            </button>

            <!-- Expand Toggle (>) Button -->
            <button type="button" 
                    @click="toggleSidebar()" 
                    title="Expand Sidebar"
                    class="h-6 w-6 rounded-md bg-[#18273b] hover:bg-[#22354f] text-slate-400 hover:text-white flex items-center justify-center transition border border-white/10 shadow-xs cursor-pointer group">
                <svg class="w-3 h-3 transform group-hover:translate-x-0.5 transition-transform" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m9 18 6-6-6-6"/>
                </svg>
            </button>

        </div>

        <!-- ============================================================== -->
        <!-- NAVIGATION MENU ITEMS (Scrollable Container)                   -->
        <!-- ============================================================== -->
        <nav class="flex-1 min-h-0 space-y-1.5 overflow-y-auto overflow-x-hidden pr-1.5 pb-4 custom-scrollbar">

            <!-- 1. DASHBOARD -->
            <div class="relative group">
                <a href="{{ route('student.dashboard') }}" 
                   class="flex items-center rounded-xl transition duration-200 font-medium text-sm cursor-pointer {{ $active === 'dashboard' ? 'bg-[#1b2b42] text-white font-bold shadow-xs border border-white/10' : 'text-slate-300 hover:text-white hover:bg-white/5' }}"
                   :class="sidebarCollapsed ? 'justify-center p-3' : 'justify-between px-3 py-2.5'">
                    
                    <div class="flex items-center space-x-3.5">
                        <svg class="w-5 h-5 shrink-0 {{ $active === 'dashboard' ? 'text-sky-400' : 'text-slate-300 group-hover:text-white' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 10.5L12 3l9 7.5V20a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V10.5z"/>
                            <path d="M9 22V12h6v10"/>
                        </svg>
                        <span x-show="!sidebarCollapsed" class="whitespace-nowrap tracking-wide">Dashboard</span>
                    </div>

                    <div x-show="!sidebarCollapsed && '{{ $active }}' === 'dashboard'" class="w-1.5 h-1.5 rounded-full bg-sky-400"></div>
                </a>

                <div x-show="sidebarCollapsed" 
                     class="opacity-0 group-hover:opacity-100 pointer-events-none transition-opacity duration-200 absolute left-full top-1/2 -translate-y-1/2 ml-3 bg-[#0d1624] text-white text-xs font-semibold px-2.5 py-1.5 rounded-lg shadow-xl border border-slate-700 whitespace-nowrap z-50 flex items-center">
                    <span>Dashboard</span>
                    <div class="absolute -left-1 top-1/2 -translate-y-1/2 w-2 h-2 bg-[#0d1624] border-l border-b border-slate-700 transform rotate-45"></div>
                </div>
            </div>

            <!-- 2. QUICK FIND -->
            <div class="relative group">
                <button type="button" 
                        @click="showQuickFind = true"
                        class="w-full flex items-center rounded-xl transition duration-200 font-medium text-sm text-slate-300 hover:text-white hover:bg-white/5 cursor-pointer text-left"
                        :class="sidebarCollapsed ? 'justify-center p-3' : 'justify-between px-3 py-2.5'">
                    
                    <div class="flex items-center space-x-3.5">
                        <svg class="w-5 h-5 shrink-0 text-slate-300 group-hover:text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="7"/>
                            <path d="M21 21l-4.35-4.35"/>
                        </svg>
                        <span x-show="!sidebarCollapsed" class="whitespace-nowrap tracking-wide">Quick Find</span>
                    </div>

                    <span x-show="!sidebarCollapsed" class="text-[10px] bg-white/10 px-1.5 py-0.5 rounded text-slate-400 font-mono">⌘K</span>
                </button>

                <div x-show="sidebarCollapsed" 
                     class="opacity-0 group-hover:opacity-100 pointer-events-none transition-opacity duration-200 absolute left-full top-1/2 -translate-y-1/2 ml-3 bg-[#0d1624] text-white text-xs font-semibold px-2.5 py-1.5 rounded-lg shadow-xl border border-slate-700 whitespace-nowrap z-50 flex items-center">
                    <span>Quick Find (⌘K)</span>
                    <div class="absolute -left-1 top-1/2 -translate-y-1/2 w-2 h-2 bg-[#0d1624] border-l border-b border-slate-700 transform rotate-45"></div>
                </div>
            </div>

            <!-- 3. CLASSROOM (Accordion) -->
            <div class="relative group" x-data="{ openMenu: false }">
                <button type="button" 
                        @click="if (sidebarCollapsed) { sidebarCollapsed = false; openMenu = true; } else { openMenu = !openMenu; }"
                        class="w-full flex items-center rounded-xl transition duration-200 font-medium text-sm text-slate-300 hover:text-white hover:bg-white/5 cursor-pointer text-left"
                        :class="sidebarCollapsed ? 'justify-center p-3' : 'justify-between px-3 py-2.5'">
                    
                    <div class="flex items-center space-x-3.5">
                        <svg class="w-5 h-5 shrink-0 text-slate-300 group-hover:text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 6v8"/>
                            <path d="M4 12h5"/>
                            <path d="M4 14l-1.5 6"/>
                            <path d="M9 14l-1.5 6"/>
                            <path d="M12 9h8"/>
                            <path d="M13 9v11"/>
                            <path d="M19 9v11"/>
                            <path d="M6.5 17h10"/>
                        </svg>
                        <span x-show="!sidebarCollapsed" class="whitespace-nowrap tracking-wide">Classroom</span>
                    </div>

                    <svg x-show="!sidebarCollapsed" 
                         class="w-2.5 h-2.5 text-slate-400 group-hover:text-slate-200 transition-transform duration-200" 
                         :class="openMenu ? 'rotate-180 text-white' : ''" 
                         viewBox="0 0 10 6" fill="currentColor">
                        <path d="M0 0l5 6 5-6z"/>
                    </svg>
                </button>

                <div x-show="!sidebarCollapsed && openMenu" 
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 -translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="pl-11 pr-2 py-1 space-y-1 text-xs" 
                     style="display: none;">
                    <a href="{{ route('student.dashboard') }}#subjects" class="block py-1.5 text-slate-300 hover:text-white transition truncate">
                        🏫 {{ $sidebarClassLabel }}
                    </a>
                    <button type="button" @click="showScheduleModal = true" class="block py-1.5 text-indigo-300 hover:text-white transition text-left w-full cursor-pointer">
                        📅 Daily Schedule
                    </button>
                    <button type="button" @click="showTeacherModal = true" class="block py-1.5 text-slate-300 hover:text-white transition text-left w-full cursor-pointer">
                        👩‍🏫 Ask {{ $sidebarTeacherName }}
                    </button>
                </div>

                <div x-show="sidebarCollapsed" 
                     class="opacity-0 group-hover:opacity-100 pointer-events-none transition-opacity duration-200 absolute left-full top-1/2 -translate-y-1/2 ml-3 bg-[#0d1624] text-white text-xs font-semibold px-2.5 py-1.5 rounded-lg shadow-xl border border-slate-700 whitespace-nowrap z-50 flex items-center">
                    <span>Classroom</span>
                    <div class="absolute -left-1 top-1/2 -translate-y-1/2 w-2 h-2 bg-[#0d1624] border-l border-b border-slate-700 transform rotate-45"></div>
                </div>
            </div>

            <!-- 4. ASSIGNMENTS (Dynamic Teacher-Assigned Tasks) -->
            <div class="relative group" x-data="{ openMenu: false }">
                <button type="button" 
                        @click="if (sidebarCollapsed) { sidebarCollapsed = false; openMenu = true; } else { openMenu = !openMenu; }"
                        class="w-full flex items-center rounded-xl transition duration-200 font-medium text-sm text-slate-300 hover:text-white hover:bg-white/5 cursor-pointer text-left"
                        :class="sidebarCollapsed ? 'justify-center p-3' : 'justify-between px-3 py-2.5'">
                    
                    <div class="flex items-center space-x-3.5">
                        <svg class="w-5 h-5 shrink-0 text-slate-300 group-hover:text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="2" y="3" width="20" height="13" rx="2"/>
                            <path d="M8 20h8"/>
                            <path d="M12 16v4"/>
                            <rect x="7" y="6" width="10" height="7" rx="1"/>
                            <path d="M9.5 8.5h5"/>
                            <path d="M9.5 10.5h3.5"/>
                        </svg>
                        <span x-show="!sidebarCollapsed" class="whitespace-nowrap tracking-wide">Assignments</span>
                    </div>

                    <div x-show="!sidebarCollapsed" class="flex items-center space-x-1.5">
                        @if($sidebarAssignments->count() > 0)
                            <span class="px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-orange-500/20 text-orange-300">
                                {{ $sidebarAssignments->count() }}
                            </span>
                        @endif
                        <svg class="w-2.5 h-2.5 text-slate-400 group-hover:text-slate-200 transition-transform duration-200" 
                             :class="openMenu ? 'rotate-180 text-white' : ''" 
                             viewBox="0 0 10 6" fill="currentColor">
                            <path d="M0 0l5 6 5-6z"/>
                        </svg>
                    </div>
                </button>

                <div x-show="!sidebarCollapsed && openMenu" 
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 -translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="pl-11 pr-2 py-1 space-y-1 text-xs" 
                     style="display: none;">
                    <a href="{{ route('student.dashboard') }}#homework" class="block py-1.5 text-orange-300 hover:text-white font-semibold transition">
                        📝 Today's Homework ({{ $sidebarAssignments->count() }})
                    </a>

                    @forelse($sidebarAssignments->take(4) as $task)
                        <a href="{{ route('student.dashboard') }}#homework"
                           class="block py-1 text-slate-300 hover:text-white transition truncate"
                           title="{{ $task->title }} ({{ $task->subject }})">
                            • {{ $task->title }}
                        </a>
                    @empty
                        <span class="block py-1 text-slate-400 italic">No active assignments</span>
                    @endforelse
                </div>

                <div x-show="sidebarCollapsed" 
                     class="opacity-0 group-hover:opacity-100 pointer-events-none transition-opacity duration-200 absolute left-full top-1/2 -translate-y-1/2 ml-3 bg-[#0d1624] text-white text-xs font-semibold px-2.5 py-1.5 rounded-lg shadow-xl border border-slate-700 whitespace-nowrap z-50 flex items-center">
                    <span>Assignments ({{ $sidebarAssignments->count() }})</span>
                    <div class="absolute -left-1 top-1/2 -translate-y-1/2 w-2 h-2 bg-[#0d1624] border-l border-b border-slate-700 transform rotate-45"></div>
                </div>
            </div>

            <!-- 5. GRADING (Dynamic 1st-3rd Quarter Averages) -->
            <div class="relative group" x-data="{ openMenu: {{ $active === 'grades' ? 'true' : 'false' }} }">
                <button type="button" 
                        @click="if (sidebarCollapsed) { sidebarCollapsed = false; openMenu = true; } else { openMenu = !openMenu; }"
                        class="w-full flex items-center rounded-xl transition duration-200 font-medium text-sm cursor-pointer text-left {{ $active === 'grades' ? 'bg-[#1b2b42] text-white font-bold shadow-xs border border-white/10' : 'text-slate-300 hover:text-white hover:bg-white/5' }}"
                        :class="sidebarCollapsed ? 'justify-center p-3' : 'justify-between px-3 py-2.5'">
                    
                    <div class="flex items-center space-x-3.5">
                        <svg class="w-5 h-5 shrink-0 {{ $active === 'grades' ? 'text-teal-400' : 'text-slate-300 group-hover:text-white' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="13" cy="13" r="7.5"/>
                            <path d="m10 13 2 2 4-4"/>
                            <circle cx="6" cy="6" r="3.2"/>
                            <path d="m4.8 6h2.4"/>
                            <path d="m6 4.8v2.4"/>
                        </svg>
                        <span x-show="!sidebarCollapsed" class="whitespace-nowrap tracking-wide">Grading</span>
                    </div>

                    <svg x-show="!sidebarCollapsed" 
                         class="w-2.5 h-2.5 text-slate-400 group-hover:text-slate-200 transition-transform duration-200" 
                         :class="openMenu ? 'rotate-180 text-white' : ''" 
                         viewBox="0 0 10 6" fill="currentColor">
                        <path d="M0 0l5 6 5-6z"/>
                    </svg>
                </button>

                <div x-show="!sidebarCollapsed && openMenu" 
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 -translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="pl-11 pr-2 py-1 space-y-1 text-xs" 
                     style="display: none;">
                    <a href="{{ route('student.grades') }}" class="block py-1.5 text-teal-300 hover:text-white font-semibold transition">
                        📊 View Report Card
                    </a>
                    <a href="{{ route('student.grades') }}?quarter=q1" class="block py-1.5 text-slate-300 hover:text-white transition">
                        🥇 1st Quarter {{ $q1Avg !== null ? '(' . number_format($q1Avg, 1) . '%)' : '' }}
                    </a>
                    <a href="{{ route('student.grades') }}?quarter=q2" class="block py-1.5 text-slate-300 hover:text-white transition">
                        🥈 2nd Quarter {{ $q2Avg !== null ? '(' . number_format($q2Avg, 1) . '%)' : '' }}
                    </a>
                    <a href="{{ route('student.grades') }}?quarter=q3" class="block py-1.5 text-slate-300 hover:text-white transition">
                        🥉 3rd Quarter {{ $q3Avg !== null ? '(' . number_format($q3Avg, 1) . '%)' : '' }}
                    </a>
                </div>

                <div x-show="sidebarCollapsed" 
                     class="opacity-0 group-hover:opacity-100 pointer-events-none transition-opacity duration-200 absolute left-full top-1/2 -translate-y-1/2 ml-3 bg-[#0d1624] text-white text-xs font-semibold px-2.5 py-1.5 rounded-lg shadow-xl border border-slate-700 whitespace-nowrap z-50 flex items-center">
                    <span>Grading</span>
                    <div class="absolute -left-1 top-1/2 -translate-y-1/2 w-2 h-2 bg-[#0d1624] border-l border-b border-slate-700 transform rotate-45"></div>
                </div>
            </div>

            <!-- 6. SUPPORT (Messages & Guide) -->
            <div class="relative group" x-data="{ openMenu: false }">
                <button type="button" 
                        @click="if (sidebarCollapsed) { sidebarCollapsed = false; openMenu = true; } else { openMenu = !openMenu; }"
                        class="w-full flex items-center rounded-xl transition duration-200 font-medium text-sm text-slate-300 hover:text-white hover:bg-white/5 cursor-pointer text-left"
                        :class="sidebarCollapsed ? 'justify-center p-3' : 'justify-between px-3 py-2.5'">
                    
                    <div class="flex items-center space-x-3.5">
                        <svg class="w-5 h-5 shrink-0 text-slate-300 group-hover:text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 0 1-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                            <circle cx="8" cy="12" r="1" fill="currentColor"/>
                            <circle cx="12" cy="12" r="1" fill="currentColor"/>
                            <circle cx="16" cy="12" r="1" fill="currentColor"/>
                        </svg>
                        <span x-show="!sidebarCollapsed" class="whitespace-nowrap tracking-wide">Support</span>
                    </div>

                    <div x-show="!sidebarCollapsed" class="flex items-center space-x-1.5">
                        @if($unreadRepliesCount > 0)
                            <span class="px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-sky-500 text-white">
                                {{ $unreadRepliesCount }}
                            </span>
                        @endif
                        <svg class="w-2.5 h-2.5 text-slate-400 group-hover:text-slate-200 transition-transform duration-200" 
                             :class="openMenu ? 'rotate-180 text-white' : ''" 
                             viewBox="0 0 10 6" fill="currentColor">
                            <path d="M0 0l5 6 5-6z"/>
                        </svg>
                    </div>
                </button>

                <div x-show="!sidebarCollapsed && openMenu" 
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 -translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="pl-11 pr-2 py-1 space-y-1 text-xs" 
                     style="display: none;">
                    <button type="button" @click="showTeacherModal = true" class="flex items-center justify-between py-1.5 text-sky-300 hover:text-white transition text-left w-full cursor-pointer">
                        <span>💬 Messages with Teacher</span>
                        @if($unreadRepliesCount > 0)
                            <span class="px-1.5 py-0.2 bg-sky-500 text-white text-[10px] font-bold rounded-full">{{ $unreadRepliesCount }}</span>
                        @endif
                    </button>
                    <button type="button" @click="showHelpModal = true" class="block py-1.5 text-slate-300 hover:text-white transition text-left w-full cursor-pointer">
                        ❓ Student Guide
                    </button>
                </div>

                <div x-show="sidebarCollapsed" 
                     class="opacity-0 group-hover:opacity-100 pointer-events-none transition-opacity duration-200 absolute left-full top-1/2 -translate-y-1/2 ml-3 bg-[#0d1624] text-white text-xs font-semibold px-2.5 py-1.5 rounded-lg shadow-xl border border-slate-700 whitespace-nowrap z-50 flex items-center">
                    <span>Support</span>
                    <div class="absolute -left-1 top-1/2 -translate-y-1/2 w-2 h-2 bg-[#0d1624] border-l border-b border-slate-700 transform rotate-45"></div>
                </div>
            </div>

        </nav>

        <!-- ============================================================== -->
        <!-- BOTTOM FOOTER: Pinned Profile & Logout                         -->
        <!-- ============================================================== -->
        <div class="shrink-0 pt-2 border-t border-white/15">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        title="Log Out"
                        class="w-full flex items-center rounded-xl transition duration-200 font-semibold text-sm text-rose-100 hover:text-white hover:bg-rose-500/25 cursor-pointer"
                        :class="sidebarCollapsed ? 'justify-center p-3' : 'space-x-3.5 px-3 py-2.5'">
                    <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                        <polyline points="16 17 21 12 16 7"/>
                        <line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                    <span x-show="!sidebarCollapsed" class="whitespace-nowrap tracking-wide">Log Out</span>
                </button>
            </form>
        </div>

    </div>
</aside>