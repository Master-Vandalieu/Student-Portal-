<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Ginatilan Elementary School - Student Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Alpine.js for Modals & Interactive Logic -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        skyBg: '#E0F2FE',
                        cardBg: '#FFFFFF',
                        kidPurple: '#C084FC',
                        kidPink: '#F472B6',
                        kidYellow: '#FDE047',
                        kidGreen: '#4ADE80',
                        kidOrange: '#FB923C',
                        kidBlue: '#38BDF8',
                        darkText: '#1E293B'
                    },
                    fontFamily: {
                        sans: ['Fredoka', 'sans-serif']
                    }
                }
            }
        }
    </script>
    <style>
        .custom-scrollbar::-webkit-scrollbar {
            width: 4px;
        }
        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.15);
            border-radius: 4px;
        }
    </style>
</head>
@php
    $user = Auth::user();

    $studentRecord = \App\Models\Student::with(['schoolClass.teacher'])
        ->when($user?->lrn, function ($q) use ($user) {
            $q->where('lrn', $user->lrn);
        }, function ($q) use ($user) {
            $q->whereRaw("CONCAT(first_name, ' ', IFNULL(CONCAT(middle_name, ' '), ''), last_name) = ?", [$user?->name])
              ->orWhereRaw("CONCAT(first_name, ' ', last_name) = ?", [$user?->name]);
        })
        ->first();

    $schoolClass = $studentRecord?->schoolClass;
    $gradeLevel  = $schoolClass?->grade_level ?: 'Grade 1';

    $rawSection = trim((string) ($schoolClass?->section ?? ''));
    if ($rawSection !== '' && strcasecmp($rawSection, 'section') !== 0) {
        $sectionName = $rawSection;
    } elseif (!empty($schoolClass?->class_name)) {
        $parts = explode('-', $schoolClass->class_name, 2);
        $sectionName = trim($parts[1] ?? $schoolClass->class_name);
    } else {
        $sectionName = 'Unassigned';
    }

    $adviser = $schoolClass?->teacher;
    $adviserName = $adviser
        ? trim($adviser->first_name . ' ' . $adviser->last_name)
        : 'Unassigned Teacher';

    // Real-time assignments from the teacher for this student's class/section
    $classAssignments = $studentRecord?->class_id
        ? \App\Models\Assignment::where('class_id', $studentRecord->class_id)
            ->orderByRaw('due_date IS NULL, due_date ASC')
            ->latest()
            ->get()
        : collect();

    // Load completed assignment IDs from database
    $dbCompletedIds = $studentRecord
        ? \Illuminate\Support\Facades\DB::table('assignment_submissions')
            ->where('student_id', $studentRecord->id)
            ->pluck('assignment_id')
            ->map(fn ($id) => (int) $id)
            ->values()
        : collect();

    $earnedStars = $classAssignments
        ->whereIn('id', $dbCompletedIds)
        ->sum('total_points');
@endphp
<body class="bg-skyBg min-h-screen text-darkText font-sans antialiased overflow-x-hidden"
      x-data="{ 
          showModal: false, 
          showAssignmentDetailModal: false,
          selectedAssignment: null,
          showTeacherModal: false,
          showScheduleModal: false,
          showHelpModal: false,
          showToast: false,
          teacherMessage: '',
          sendingMessage: false,
          completedIds: @js($dbCompletedIds),
          totalAssignmentsCount: {{ $classAssignments->count() }},
          stars: {{ $earnedStars }},
          sidebarCollapsed: localStorage.getItem('gradely_student_sidebar_collapsed') === 'true',
          mobileSidebarOpen: false,
          showQuickFind: false,
          quickSearchQuery: '',
          isCompleted(id) {
              return this.completedIds.includes(Number(id));
          },
          async toggleCompleted(id, points) {
              id = Number(id);
              const token = document.head.querySelector('meta[name=csrf-token]').content;
              const res = await fetch(`/student/assignments/${id}/toggle`, {
                  method: 'POST',
                  headers: {
                      'Content-Type': 'application/json',
                      'Accept': 'application/json',
                      'X-CSRF-TOKEN': token
                  }
              });

              if (res.ok) {
                  const data = await res.json();
                  if (data.completed) {
                      if (!this.completedIds.includes(id)) {
                          this.completedIds.push(id);
                          this.stars += Number(points || 0);
                      }
                  } else {
                      this.completedIds = this.completedIds.filter(item => item !== id);
                      this.stars = Math.max(0, this.stars - Number(points || 0));
                  }
              }
          },
          get validCompletedCount() {
              const currentIds = @js($classAssignments->pluck('id')->map(fn($id) => (int) $id)->values());
              return this.completedIds.filter(id => currentIds.includes(Number(id))).length;
          },
          get progressPercent() {
              if (this.totalAssignmentsCount === 0) return 0;
              return Math.round((this.validCompletedCount / this.totalAssignmentsCount) * 100);
          },
          openAssignment(assignment) {
              this.selectedAssignment = assignment;
              this.showAssignmentDetailModal = true;
          },
          toggleSidebar() {
              this.sidebarCollapsed = !this.sidebarCollapsed;
              localStorage.setItem('gradely_student_sidebar_collapsed', this.sidebarCollapsed);
          },
          async sendTeacherMessage() {
              if (this.teacherMessage.trim() === '' || this.sendingMessage) return;
              this.sendingMessage = true;

              try {
                  const token = document.head.querySelector('meta[name=csrf-token]').content;
                  const res = await fetch('{{ route('student.messages.send') }}', {
                      method: 'POST',
                      headers: {
                          'Content-Type': 'application/json',
                          'Accept': 'application/json',
                          'X-CSRF-TOKEN': token
                      },
                      body: JSON.stringify({
                          teacher_id: {{ $adviser?->id ?? 'null' }},
                          message: this.teacherMessage
                      })
                  });

                  if (res.ok) {
                      this.showTeacherModal = false;
                      this.teacherMessage = '';
                      this.showToast = true;
                      setTimeout(() => { this.showToast = false; }, 3500);
                  } else {
                      alert('Error sending message: ' + res.status);
                  }
              } finally {
                  this.sendingMessage = false;
              }
          }
      }">

    <!-- Global Modals (Teacher Chat, Homework, Schedule, Guide, Toast) -->
    @include('student.partials.student-modals', [
        'adviserName' => $adviserName,
        'gradeLevel' => $gradeLevel,
        'sectionName' => $sectionName,
    ])

    <!-- Dynamic Assignment Details Modal -->
    <template x-teleport="body">
        <div x-show="showAssignmentDetailModal"
             x-transition.opacity
             @keydown.window.escape="showAssignmentDetailModal = false"
             class="fixed inset-0 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 z-50"
             style="display: none;">
            <div @click.away="showAssignmentDetailModal = false"
                 class="bg-white rounded-[2rem] p-6 sm:p-7 max-w-md w-full shadow-2xl border-4 border-kidOrange/30 space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="inline-block text-[10px] font-bold uppercase px-2.5 py-1 rounded-full bg-orange-100 text-orange-700 mb-1.5"
                              x-text="selectedAssignment?.subject"></span>
                        <h3 class="text-xl font-bold text-darkText" x-text="selectedAssignment?.title"></h3>
                    </div>
                    <button type="button" @click="showAssignmentDetailModal = false" class="text-gray-400 hover:text-gray-700 text-2xl leading-none cursor-pointer">&times;</button>
                </div>

                <div class="bg-slate-50 rounded-2xl p-4 space-y-2 text-xs text-gray-600 border border-slate-100">
                    <p><strong class="text-darkText">Due Date:</strong> <span x-text="selectedAssignment?.due_date || 'No due date'"></span></p>
                    <p><strong class="text-darkText">Points:</strong> <span x-text="(selectedAssignment?.total_points || 0) + ' ⭐'"></span></p>
                    <p><strong class="text-darkText">Status:</strong> <span x-text="selectedAssignment?.status"></span></p>
                    <div class="pt-2 border-t border-slate-200/70">
                        <strong class="text-darkText block mb-1">Teacher's Instructions:</strong>
                        <p class="text-gray-700 whitespace-pre-line" x-text="selectedAssignment?.description || 'Follow your teacher\'s instructions in class.'"></p>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button"
                            @click="showAssignmentDetailModal = false"
                            class="px-4 py-2 rounded-xl text-xs font-bold text-gray-600 hover:bg-gray-100 cursor-pointer">
                        Close
                    </button>
                    <button type="button"
                            @click="toggleCompleted(selectedAssignment.id, selectedAssignment.total_points); showAssignmentDetailModal = false"
                            :class="isCompleted(selectedAssignment?.id) ? 'bg-gray-200 text-gray-700 hover:bg-gray-300' : 'bg-kidGreen text-white hover:bg-emerald-500'"
                            class="px-5 py-2.5 rounded-xl text-xs font-bold shadow-sm transition cursor-pointer">
                        <span x-text="isCompleted(selectedAssignment?.id) ? 'Mark as Not Done' : 'Mark as Done ✓'"></span>
                    </button>
                </div>
            </div>
        </div>
    </template>

    <!-- Quick Find Global Modal (Ctrl+K / Cmd+K) -->
    @include('student.partials.quick-find')

    <!-- Layout Wrapper with Sidebar -->
    <div class="min-h-screen flex flex-row relative">

        <!-- Desktop Sidebar (Sticky left) -->
        <div class="hidden md:block shrink-0 sticky top-0 h-screen">
            @include('student.partials.sidebar', ['active' => 'dashboard'])
        </div>

        <!-- Mobile Drawer Sidebar (< md) -->
        <div x-show="mobileSidebarOpen" 
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="md:hidden fixed inset-0 z-50 flex"
             style="display: none;">
            
            <!-- Backdrop -->
            <div @click="mobileSidebarOpen = false" class="fixed inset-0 bg-black/60 backdrop-blur-xs"></div>

            <!-- Drawer Container -->
            <div class="relative flex-1 flex flex-col max-w-[270px] w-full h-full z-10 shadow-2xl">
                <!-- Mobile Close Button -->
                <button @click="mobileSidebarOpen = false" 
                        class="absolute top-3 right-3 z-50 h-8 w-8 rounded-full bg-slate-800/80 text-white flex items-center justify-center border border-white/20 cursor-pointer shadow-md">
                    ✕
                </button>
                @include('student.partials.sidebar', ['active' => 'dashboard'])
            </div>
        </div>

        <!-- Main Content Column -->
        <div class="flex-1 flex flex-col min-w-0 min-h-screen">
            <!-- Initial Password Reminder -->
            @if(auth()->user()->role === 'student' && auth()->user()->password_changed_at === null)
                <div class="mx-4 mt-5 sm:mx-6 lg:mx-8 p-4 sm:p-5 bg-amber-50 border border-amber-200 rounded-2xl shadow-sm">
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 shrink-0 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center">
                            <i class="fa-solid fa-shield-halved text-lg"></i>
                        </div>

                        <div class="flex-1">
                            <h3 class="font-bold text-amber-800">
                                Account Security Reminder
                            </h3>

                            <p class="text-sm text-amber-700 mt-1">
                                You're still using your initial password. For your security,
                                we recommend changing it to a password known only to you.
                            </p>

                            <a href="{{ route('student.profile.edit') }}"
                                class="inline-flex items-center gap-2 mt-3 text-sm font-bold text-amber-800 hover:text-amber-950 transition">
                                 Go to My Profile
                                 <i class="fa-solid fa-arrow-right text-xs"></i>
                            </a>
                        </div>
                    </div>
                </div>
            @endif
            
            <!-- Mobile Header Bar (< md) -->
            <div class="md:hidden flex items-center justify-between px-4 py-3 bg-[#101a2a] text-white shadow-md sticky top-0 z-30 border-b border-white/10">
                <div class="flex items-center space-x-3">
                    <button @click="mobileSidebarOpen = true" 
                            class="p-2 rounded-xl bg-white/10 hover:bg-white/20 text-white cursor-pointer focus:outline-none">
                        <i class="fa-solid fa-bars text-lg"></i>
                    </button>
                    
                    <div class="flex items-center space-x-2 bg-[#00adef] px-3 py-1.5 rounded-xl text-white shadow-xs">
                        <svg class="w-4 h-4 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 4.5c1.2-1.5 2.8-2.5 4.5-2.5 0 2-1 3.5-2.5 4.5"/>
                            <path d="M8.5 7.5C5.5 7.5 3 9.8 3 13.5c0 4.5 3.2 8.5 6 8.5 1.4 0 2.2-.8 3-0.8s1.6.8 3 .8c2.8 0 6-4 6-8.5 0-3.7-2.5-6-5.5-6-1.5 0-2.8.8-3.5 1.5-.7-.7-2-1.5-3.5-1.5z"/>
                        </svg>
                        <span class="text-xs font-bold">Student</span>
                    </div>
                </div>

                <div class="flex items-center space-x-2">
                    <button @click="showQuickFind = true" class="p-2 rounded-xl bg-white/10 text-slate-300 hover:text-white cursor-pointer">
                        <i class="fa-solid fa-magnifying-glass text-sm"></i>
                    </button>
                    <div class="bg-white/15 px-3 py-1 rounded-xl text-xs font-bold text-amber-300 flex items-center space-x-1">
                        <span>⭐</span>
                        <span x-text="stars"></span>
                    </div>
                </div>
            </div>

            <!-- Page Main Content -->
            <main class="flex-1 p-3 sm:p-6 lg:p-8 flex justify-center items-start">
                <div class="w-full max-w-6xl bg-white/90 backdrop-blur-md rounded-[3rem] shadow-xl p-5 sm:p-8 border-4 border-white flex flex-col gap-6 relative">

                    <!-- Top School Header & Student Welcome Banner -->
                    <header class="bg-gradient-to-r from-kidPink via-kidPurple to-kidBlue rounded-[2.5rem] p-6 text-white flex flex-col sm:flex-row items-center justify-between gap-4 shadow-md relative overflow-hidden">
                        
                        <div class="flex items-center space-x-4 z-10">
                            <!-- School Logo & Student Avatar -->
                            <div class="relative flex items-center -space-x-3 shrink-0">
                                <img src="{{ asset('images/school-logo2.png') }}" alt="Ginatilan Elementary School Logo" class="w-20 h-20 rounded-full border-4 border-white shadow-md object-cover bg-white z-10">
                                <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=150&q=80" alt="Student Avatar" class="w-16 h-16 rounded-full border-4 border-white shadow-md object-cover">
                            </div>

                            <div>
                                <!-- School Name & Grade/Section Badges -->
                                <div class="flex flex-wrap items-center gap-2 mb-1.5">
                                    <div class="inline-flex items-center space-x-2 bg-white/20 backdrop-blur-sm px-3 py-1 rounded-full border border-white/30 text-xs font-bold uppercase tracking-wider">
                                        <i class="fa-solid fa-school text-kidYellow"></i>
                                        <span>Ginatilan Elementary School</span>
                                    </div>

                                    <div class="inline-flex items-center space-x-1.5 bg-kidYellow text-darkText px-3 py-1 rounded-full shadow-xs text-xs font-bold uppercase tracking-wider">
                                        <i class="fa-solid fa-chalkboard-user"></i>
                                        <span>{{ $gradeLevel }} &bull; {{ $sectionName }}</span>
                                    </div>
                                </div>
                                
                                <h1 class="text-3xl sm:text-4xl font-bold">Hi, {{ Auth::user()->name ?? 'Super Star' }}! 👋</h1>
                                <p class="text-white/80 text-sm sm:text-base">Ready for another fun learning day?</p>
                            </div>
                        </div>

                        <!-- Stars Badge & Quick Find Action Button -->
                        <div class="flex items-center gap-3 z-10">
                            <div class="bg-white/20 backdrop-blur-md px-4 py-2 rounded-2xl flex items-center space-x-2 border border-white/30">
                                <span class="text-2xl">⭐</span>
                                <div>
                                    <p class="text-xs text-white/80 uppercase font-bold">My Stars</p>
                                    <p class="text-xl font-bold leading-tight" x-text="stars + ' Stars'"></p>
                                </div>
                            </div>

                            <button @click="showQuickFind = true" 
                                    class="bg-white/20 hover:bg-white/30 text-white px-3.5 py-3 rounded-2xl font-bold transition flex items-center space-x-2 border border-white/30 text-xs cursor-pointer">
                                <i class="fa-solid fa-magnifying-glass"></i>
                                <span class="hidden sm:inline">Quick Find</span>
                            </button>
                        </div>
                    </header>

                    <!-- Quick Subject Cards -->
                    <section id="subjects">
                        <h2 class="text-xl font-bold text-darkText mb-3 flex items-center gap-2">
                            <i class="fa-solid fa-book-open text-kidBlue"></i> My Subjects
                        </h2>
                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-7 gap-3">
                            
                            <!-- Math -->
                            <div class="bg-kidYellow/20 border-2 border-kidYellow p-3 rounded-3xl shadow-sm flex flex-col items-center justify-center text-center h-28 hover:scale-105 transition-transform duration-200 cursor-pointer">
                                <div class="w-12 h-12 bg-kidYellow rounded-2xl flex items-center justify-center text-xl text-darkText mb-1 shadow-sm">🔢</div>
                                <h3 class="font-bold text-sm text-darkText">Math</h3>
                            </div>

                            <!-- Science -->
                            <div class="bg-kidGreen/20 border-2 border-kidGreen p-3 rounded-3xl shadow-sm flex flex-col items-center justify-center text-center h-28 hover:scale-105 transition-transform duration-200 cursor-pointer">
                                <div class="w-12 h-12 bg-kidGreen rounded-2xl flex items-center justify-center text-xl text-white mb-1 shadow-sm">🔬</div>
                                <h3 class="font-bold text-sm text-darkText">Science</h3>
                            </div>

                            <!-- English -->
                            <div class="bg-kidPink/20 border-2 border-kidPink p-3 rounded-3xl shadow-sm flex flex-col items-center justify-center text-center h-28 hover:scale-105 transition-transform duration-200 cursor-pointer">
                                <div class="w-12 h-12 bg-kidPink rounded-2xl flex items-center justify-center text-xl text-white mb-1 shadow-sm">📚</div>
                                <h3 class="font-bold text-sm text-darkText">English</h3>
                            </div>

                            <!-- Filipino -->
                            <div class="bg-kidPurple/20 border-2 border-kidPurple p-3 rounded-3xl shadow-sm flex flex-col items-center justify-center text-center h-28 hover:scale-105 transition-transform duration-200 cursor-pointer">
                                <div class="w-12 h-12 bg-kidPurple rounded-2xl flex items-center justify-center text-xl text-white mb-1 shadow-sm">✍️</div>
                                <h3 class="font-bold text-sm text-darkText">Filipino</h3>
                            </div>

                            <!-- Araling Panlipunan -->
                            <div class="bg-orange-100 border-2 border-kidOrange p-3 rounded-3xl shadow-sm flex flex-col items-center justify-center text-center h-28 hover:scale-105 transition-transform duration-200 cursor-pointer">
                                <div class="w-12 h-12 bg-kidOrange rounded-2xl flex items-center justify-center text-xl text-white mb-1 shadow-sm">🌏</div>
                                <h3 class="font-bold text-xs text-darkText leading-tight">Araling Panlipunan</h3>
                            </div>

                            <!-- MAPEH -->
                            <div class="bg-emerald-100 border-2 border-teal-400 p-3 rounded-3xl shadow-sm flex flex-col items-center justify-center text-center h-28 hover:scale-105 transition-transform duration-200 cursor-pointer">
                                <div class="w-12 h-12 bg-teal-400 rounded-2xl flex items-center justify-center text-xl text-white mb-1 shadow-sm">🎨</div>
                                <h3 class="font-bold text-sm text-darkText">MAPEH</h3>
                            </div>

                            <!-- Edukasyon sa Pagpapakatao (EsP) -->
                            <div class="bg-sky-100 border-2 border-kidBlue p-3 rounded-3xl shadow-sm flex flex-col items-center justify-center text-center h-28 hover:scale-105 transition-transform duration-200 cursor-pointer">
                                <div class="w-12 h-12 bg-kidBlue rounded-2xl flex items-center justify-center text-xl text-white mb-1 shadow-sm">🤝</div>
                                <h3 class="font-bold text-sm text-darkText">EsP</h3>
                            </div>

                        </div>
                    </section>

                    <!-- Main Content Area -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

                        <!-- Dynamic Today's Homework Checklist (Left 2 Columns) -->
                        <div id="homework" class="md:col-span-2 bg-slate-50 border-2 border-slate-100 p-6 rounded-3xl flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between mb-4">
                                    <h2 class="text-xl font-bold text-darkText flex items-center gap-2">
                                        <i class="fa-solid fa-list-check text-kidOrange"></i> Today's Homework
                                    </h2>
                                    <span class="bg-kidOrange/20 text-kidOrange font-bold px-3 py-1 rounded-full text-xs"
                                          x-text="validCompletedCount + ' / ' + totalAssignmentsCount + ' Done'"></span>
                                </div>

                                <div class="space-y-3">
                                    @forelse($classAssignments as $index => $assignment)
                                        @php
                                            $assignmentPayload = [
                                                'id' => $assignment->id,
                                                'title' => $assignment->title,
                                                'subject' => $assignment->subject,
                                                'description' => $assignment->description,
                                                'due_date' => $assignment->due_date ? $assignment->due_date->format('M d, Y') : 'No due date',
                                                'total_points' => $assignment->total_points,
                                                'status' => $assignment->status,
                                            ];
                                        @endphp

                                        <div class="bg-white p-4 rounded-2xl shadow-sm transition-all duration-300"
                                             :class="isCompleted({{ $assignment->id }}) ? 'border border-gray-100' : 'border-2 border-kidOrange/40'">
                                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                                <div class="flex items-start sm:items-center space-x-3">
                                                    <button type="button"
                                                            @click="toggleCompleted({{ $assignment->id }}, {{ $assignment->total_points }})"
                                                            class="w-8 h-8 shrink-0 rounded-full flex items-center justify-center font-bold text-sm transition-colors duration-300 cursor-pointer"
                                                            :class="isCompleted({{ $assignment->id }}) ? 'bg-kidGreen text-white' : 'bg-gray-200 text-gray-500 hover:bg-kidOrange hover:text-white'">
                                                        <span x-text="isCompleted({{ $assignment->id }}) ? '✓' : '{{ $index + 1 }}'"></span>
                                                    </button>

                                                    <div>
                                                        <div class="flex flex-wrap items-center gap-2">
                                                            <h4 class="font-bold text-sm"
                                                                :class="isCompleted({{ $assignment->id }}) ? 'text-gray-800 line-through' : 'text-darkText'">
                                                                {{ $assignment->title }}
                                                            </h4>
                                                            <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full bg-orange-100 text-orange-700">
                                                                {{ $assignment->subject }}
                                                            </span>
                                                            @if($assignment->status === 'Graded')
                                                                <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700">
                                                                    Graded
                                                                </span>
                                                            @endif
                                                        </div>

                                                        <p class="text-xs text-gray-500 mt-0.5">
                                                            {{ $assignment->description ?: 'Class assignment' }}
                                                            &bull; Due: <strong class="text-gray-700">{{ $assignment->due_date ? $assignment->due_date->format('M d, Y') : 'No due date' }}</strong>
                                                        </p>
                                                    </div>
                                                </div>

                                                <div class="flex items-center gap-2 self-end sm:self-center shrink-0">
                                                    <span class="text-xs font-bold px-3 py-1 rounded-xl"
                                                          :class="isCompleted({{ $assignment->id }}) ? 'text-kidGreen bg-kidGreen/10' : 'text-amber-600 bg-amber-50'">
                                                        +{{ $assignment->total_points }} ⭐
                                                    </span>

                                                    <button type="button"
                                                            @click="openAssignment(@js($assignmentPayload))"
                                                            class="bg-kidOrange hover:bg-orange-500 text-white font-bold text-xs px-3.5 py-2 rounded-xl shadow-sm transition cursor-pointer">
                                                        <span x-text="isCompleted({{ $assignment->id }}) ? 'View' : 'Start Now!'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="bg-white p-8 rounded-2xl border border-dashed border-slate-200 text-center space-y-1">
                                            <p class="font-bold text-sm text-gray-600">No homework assigned yet! 🎉</p>
                                            <p class="text-xs text-gray-400">Assignments posted by {{ $adviserName }} for {{ $gradeLevel }} &bull; {{ $sectionName }} will appear here automatically.</p>
                                        </div>
                                    @endforelse
                                </div>
                            </div>

                            <!-- Daily Progress Bar -->
                            <div class="mt-6 pt-4 border-t border-gray-200">
                                <div class="flex justify-between items-center mb-1 text-xs font-bold text-gray-600">
                                    <span>Daily Goal Progress</span>
                                    <span x-text="progressPercent + '%'"></span>
                                </div>
                                <div class="w-full bg-gray-200 h-4 rounded-full overflow-hidden p-0.5">
                                    <div class="bg-gradient-to-r from-kidYellow to-kidGreen h-full rounded-full transition-all duration-500" 
                                         :style="'width: ' + progressPercent + '%'"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Right Sidebar Cards (Grades + My Teacher) -->
                        <div class="flex flex-col gap-6">
                            <!-- View My Grades Card -->
                            <div class="bg-emerald-50/80 border-2 border-emerald-200 p-6 rounded-3xl flex flex-col justify-between space-y-4">
                                <div>
                                    <div class="flex items-center justify-between gap-2 mb-2">
                                        <h3 class="text-lg font-bold text-darkText flex items-center gap-2">
                                            <i class="fa-solid fa-graduation-cap text-teal-600"></i> View My Grades
                                        </h3>
                                        <span class="text-[10px] font-bold uppercase px-2.5 py-1 rounded-full bg-teal-600 text-white">Report Card</span>
                                    </div>
                                    <p class="text-xs text-gray-600">
                                        Check your quarterly grades and academic standing from 1st to 3rd Quarter.
                                    </p>
                                </div>

                                <a href="{{ route('student.grades') }}"
                                   class="w-full bg-teal-600 hover:bg-teal-700 text-white font-bold text-xs py-3 px-4 rounded-2xl shadow-sm transition flex items-center justify-center gap-2">
                                    <i class="fa-solid fa-file-lines"></i>
                                    <span>View Report Card</span>
                                </a>
                            </div>

                            <!-- My Teacher Card -->
                            <div class="bg-sky-50/80 border-2 border-sky-200 p-6 rounded-3xl flex flex-col justify-between space-y-4">
                                <h3 class="text-lg font-bold text-darkText flex items-center gap-2">
                                    <i class="fa-solid fa-chalkboard-user text-kidBlue"></i> My Teacher
                                </h3>

                                <div class="bg-white p-3.5 rounded-2xl border border-sky-100 flex items-center justify-between gap-3 shadow-xs">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-11 h-11 rounded-full bg-sky-100 text-sky-700 font-bold text-sm flex items-center justify-center shrink-0">
                                            {{ collect(explode(' ', $adviserName))->map(fn($w) => strtoupper(substr($w, 0, 1)))->take(2)->join('') ?: 'TR' }}
                                        </div>
                                        <div class="min-w-0">
                                            <p class="font-bold text-sm text-darkText truncate">{{ $adviserName }}</p>
                                            <p class="text-[11px] text-gray-500 truncate">Homeroom Teacher</p>
                                            <p class="text-[11px] text-gray-400 truncate">({{ $gradeLevel }} &bull; {{ $sectionName }})</p>
                                        </div>
                                    </div>

                                    <button type="button"
                                            @click="showTeacherModal = true"
                                            class="bg-kidBlue hover:bg-sky-500 text-white font-bold text-xs px-3.5 py-2 rounded-xl shadow-xs transition shrink-0 cursor-pointer">
                                        Ask Help
                                    </button>
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- Footer -->
                    <footer class="text-center text-xs text-gray-400 pt-2">
                        Ginatilan Elementary School Student Portal &copy; 2026 &bull; Learning Made Fun!
                    </footer>

                </div>
            </main>
        </div>
    </div>

</body>
</html>