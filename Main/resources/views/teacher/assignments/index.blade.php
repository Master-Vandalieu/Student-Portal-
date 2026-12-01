<x-teacher-layout active="assignments" title="Assignments Manager">

@php
    $subjectOptions = [
        'Mother Tongue (MTB-MLE)',
        'Filipino',
        'English',
        'Mathematics',
        'Science',
        'Araling Panlipunan',
        'Edukasyon sa Pagpapakatao (EsP)',
        'MAPEH',
        'Music',
        'Arts',
        'Physical Education',
        'Health',
        'EPP / TLE',
    ];
@endphp

<div x-data="{
        showCreateModal: false,
        showEditModal: false,
        classFilter: 'all',
        statusFilter: 'all',
        subjectOptions: @js($subjectOptions),
        editForm: {
            id: '',
            class_id: '',
            title: '',
            subject: '',
            description: '',
            due_date: '',
            total_points: 50,
            status: 'Active'
        },
        openEdit(item) {
            this.editForm = { ...item };
            this.showEditModal = true;
        }
    }">

    <!-- Top Navigation Header -->
    <header class="bg-white border-b border-slate-200/80 sticky top-0 z-20 px-6 py-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 max-w-7xl mx-auto">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-2xl bg-orange-50 text-orange-600 flex items-center justify-center border border-orange-100 shadow-xs">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="3" width="20" height="13" rx="2"/>
                        <path d="M8 20h8"/>
                        <path d="M12 16v4"/>
                        <rect x="7" y="6" width="10" height="7" rx="1"/>
                        <path d="M9.5 8.5h5"/>
                        <path d="M9.5 10.5h3.5"/>
                    </svg>
                </div>
                <div>
                    <h1 class="text-xl font-extrabold text-slate-900 tracking-tight">
                        Assignments Manager
                    </h1>
                    <p class="text-xs font-semibold text-slate-500">
                        Create homework, projects, track submissions, and grade student work
                    </p>
                </div>
            </div>

            <!-- Action button -->
            <button type="button" 
                    @click="showCreateModal = true"
                    class="inline-flex items-center space-x-2 px-4 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold shadow-md shadow-orange-600/20 transition cursor-pointer">
                <i class="fa-solid fa-plus text-xs"></i>
                <span>Create Assignment</span>
            </button>
        </div>
    </header>

    <div class="max-w-7xl mx-auto p-4 sm:p-6 lg:p-8 space-y-6">

        @if(session('success'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-3.5 text-xs font-bold text-emerald-800 flex items-center space-x-2">
                <i class="fa-solid fa-circle-check text-emerald-600"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-2xl border border-red-200 bg-red-50 px-5 py-3.5 text-xs text-red-700 space-y-1">
                <p class="font-bold">Please fix the following errors:</p>
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Filter Bar -->
        <div class="bg-white rounded-3xl border border-slate-200/80 p-5 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
            <!-- Dynamic Teacher Section Pills -->
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" 
                        @click="classFilter = 'all'"
                        :class="classFilter === 'all' ? 'bg-[#172554] text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                        class="px-3 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer">
                    All Classes ({{ $classes->count() }})
                </button>

                @forelse($classes as $class)
                    <button type="button" 
                            @click="classFilter = '{{ $class->id }}'"
                            :class="String(classFilter) === '{{ $class->id }}' ? 'bg-[#172554] text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer">
                        {{ $class->class_name }}
                    </button>
                @empty
                    <span class="text-xs text-slate-400">No sections assigned yet.</span>
                @endforelse
            </div>

            <!-- Status buttons -->
            <div class="flex items-center space-x-3">
                <button type="button" 
                        @click="statusFilter = 'all'"
                        :class="statusFilter === 'all' ? 'text-slate-900 border-b-2 border-orange-500 font-bold' : 'text-slate-500 hover:text-slate-700'"
                        class="text-xs pb-1 px-1 transition cursor-pointer">
                    All Status
                </button>
                <button type="button" 
                        @click="statusFilter = 'Active'"
                        :class="statusFilter === 'Active' ? 'text-slate-900 border-b-2 border-orange-500 font-bold' : 'text-slate-500 hover:text-slate-700'"
                        class="text-xs pb-1 px-1 transition cursor-pointer">
                    Active
                </button>
                <button type="button" 
                        @click="statusFilter = 'Graded'"
                        :class="statusFilter === 'Graded' ? 'text-slate-900 border-b-2 border-orange-500 font-bold' : 'text-slate-500 hover:text-slate-700'"
                        class="text-xs pb-1 px-1 transition cursor-pointer">
                    Graded
                </button>
            </div>
        </div>

        <!-- Assignments Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse($assignments as $assignment)
                @php
                    $totalStudents = $assignment->schoolClass?->students?->count() ?? 0;
                    $completedCount = \Illuminate\Support\Facades\DB::table('assignment_submissions')
                        ->where('assignment_id', $assignment->id)
                        ->count();
                    $completionPercent = $totalStudents > 0
                        ? round(($completedCount / $totalStudents) * 100)
                        : 0;
                @endphp
                <div x-show="(classFilter === 'all' || String(classFilter) === '{{ $assignment->class_id }}') && (statusFilter === 'all' || statusFilter === '{{ $assignment->status }}')"
                     class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-xs hover:shadow-md transition space-y-4 flex flex-col justify-between group">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] font-extrabold uppercase px-2.5 py-1 rounded-lg bg-orange-50 text-orange-700 border border-orange-200">
                                {{ $assignment->subject }}
                            </span>
                            <span class="text-xs font-bold px-2.5 py-0.5 rounded-full {{ $assignment->status === 'Graded' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-sky-50 text-sky-700 border border-sky-200' }}">
                                {{ $assignment->status }}
                            </span>
                        </div>

                        <h3 class="font-bold text-slate-900 text-base group-hover:text-orange-600 transition">
                            {{ $assignment->title }}
                        </h3>

                        @if($assignment->description)
                            <p class="text-xs text-slate-500 line-clamp-2">{{ $assignment->description }}</p>
                        @endif

                        <div class="text-xs text-slate-500 space-y-1">
                            <p class="flex items-center space-x-1.5">
                                <i class="fa-solid fa-chalkboard-user text-slate-400"></i>
                                <span class="font-semibold text-slate-700">{{ $assignment->schoolClass->class_name ?? 'Assigned Class' }}</span>
                            </p>
                            <p class="flex items-center space-x-1.5">
                                <i class="fa-regular fa-clock text-slate-400"></i>
                                <span>Due: <strong class="text-slate-800">{{ $assignment->due_date ? $assignment->due_date->format('M d, Y') : 'No due date' }}</strong></span>
                            </p>
                            <p class="flex items-center space-x-1.5">
                                <i class="fa-solid fa-star text-amber-500"></i>
                                <span>Total Points: <strong class="text-slate-800">{{ $assignment->total_points }} pts</strong></span>
                            </p>
                        </div>

                        <!-- Class Size / Submissions Progress Bar -->
                        <div class="pt-2">
                            <div class="flex justify-between text-xs font-semibold mb-1">
                                <span class="text-slate-500">Assigned Students</span>
                                <span class="text-slate-900 font-bold">{{ $completedCount }} / {{ $totalStudents }} ({{ $completionPercent }}%)</span>
                            </div>
                            <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                                <div class="bg-gradient-to-r from-orange-500 to-amber-500 h-2 rounded-full transition-all duration-300" style="width: {{ $completionPercent }}%"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Actions: Edit & Delete -->
                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                        <button type="button"
                                @click="openEdit(@js([
                                    'id' => $assignment->id,
                                    'class_id' => $assignment->class_id,
                                    'title' => $assignment->title,
                                    'subject' => $assignment->subject,
                                    'description' => $assignment->description ?? '',
                                    'due_date' => $assignment->due_date ? $assignment->due_date->format('Y-m-d') : '',
                                    'total_points' => $assignment->total_points,
                                    'status' => $assignment->status,
                                ]))"
                                class="text-xs font-bold text-amber-600 hover:text-amber-700 transition flex items-center space-x-1 cursor-pointer">
                            <i class="fa-solid fa-pen-to-square"></i>
                            <span>Edit / Update</span>
                        </button>

                        <form method="POST"
                              action="{{ route('teacher.assignments.destroy', $assignment->id) }}"
                              onsubmit="return confirm('Delete assignment \'{{ addslashes($assignment->title) }}\'? This cannot be undone.');"
                              class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="text-xs font-bold text-red-600 hover:text-red-700 transition flex items-center space-x-1 cursor-pointer">
                                <i class="fa-solid fa-trash-can"></i>
                                <span>Delete</span>
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="col-span-full rounded-3xl border border-slate-200 bg-white px-6 py-16 text-center shadow-xs space-y-2">
                    <p class="text-slate-500 font-bold text-sm">No assignments created yet.</p>
                    <p class="text-slate-400 text-xs">Click "Create Assignment" in the top right to assign work to your sections.</p>
                </div>
            @endforelse
        </div>

    </div>

    <!-- Create Assignment Modal -->
    <template x-teleport="body">
        <div x-show="showCreateModal"
             x-transition.opacity
             @keydown.window.escape="showCreateModal = false"
             class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4 z-50"
             style="display: none;">
            <div @click.away="showCreateModal = false"
                 class="bg-white rounded-3xl p-6 sm:p-7 max-w-lg w-full shadow-2xl max-h-[90vh] overflow-y-auto space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-extrabold text-slate-900">Create Assignment</h2>
                        <p class="text-xs text-slate-500">Assign homework or a project to one of your sections.</p>
                    </div>
                    <button type="button" @click="showCreateModal = false" class="text-slate-400 hover:text-slate-700 text-xl cursor-pointer">&times;</button>
                </div>

                <form method="POST" action="{{ route('teacher.assignments.store') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Section / Class <span class="text-red-500">*</span></label>
                        <select name="class_id" required class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm bg-white">
                            @forelse($classes as $class)
                                <option value="{{ $class->id }}">{{ $class->class_name }}</option>
                            @empty
                                <option value="">No assigned sections</option>
                            @endforelse
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Assignment Title <span class="text-red-500">*</span></label>
                        <input type="text" name="title" required placeholder="e.g. Chapter 2 Practice Worksheet" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Subject <span class="text-red-500">*</span></label>
                            <select name="subject" required class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm bg-white">
                                <option value="">Select a subject</option>
                                @foreach($subjectOptions as $subjectOption)
                                    <option value="{{ $subjectOption }}">{{ $subjectOption }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Total Points <span class="text-red-500">*</span></label>
                            <input type="number" name="total_points" value="50" min="1" required class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Due Date</label>
                        <input type="date" name="due_date" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Instructions / Description</label>
                        <textarea name="description" rows="3" placeholder="Optional instructions for students..." class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm"></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="showCreateModal = false" class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 cursor-pointer">Cancel</button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold cursor-pointer">Save Assignment</button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    <!-- Edit / Update Assignment Modal -->
    <template x-teleport="body">
        <div x-show="showEditModal"
             x-transition.opacity
             @keydown.window.escape="showEditModal = false"
             class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4 z-50"
             style="display: none;">
            <div @click.away="showEditModal = false"
                 class="bg-white rounded-3xl p-6 sm:p-7 max-w-lg w-full shadow-2xl max-h-[90vh] overflow-y-auto space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-extrabold text-slate-900">Update Assignment</h2>
                        <p class="text-xs text-slate-500">Edit assignment details, due date, or grading status.</p>
                    </div>
                    <button type="button" @click="showEditModal = false" class="text-slate-400 hover:text-slate-700 text-xl cursor-pointer">&times;</button>
                </div>

                <form method="POST"
                      :action="'{{ route('teacher.assignments.update', ['assignmentId' => '__ID__']) }}'.replace('__ID__', editForm.id)"
                      class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Section / Class <span class="text-red-500">*</span></label>
                        <select name="class_id" x-model="editForm.class_id" required class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm bg-white">
                            @foreach($classes as $class)
                                <option value="{{ $class->id }}">{{ $class->class_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Assignment Title <span class="text-red-500">*</span></label>
                        <input type="text" name="title" x-model="editForm.title" required class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Subject <span class="text-red-500">*</span></label>
                            <select name="subject" x-model="editForm.subject" required class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm bg-white">
                                <option value="">Select a subject</option>
                                @foreach($subjectOptions as $subjectOption)
                                    <option value="{{ $subjectOption }}">{{ $subjectOption }}</option>
                                @endforeach
                                <template x-if="editForm.subject && !subjectOptions.includes(editForm.subject)">
                                    <option :value="editForm.subject" x-text="editForm.subject"></option>
                                </template>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Total Points <span class="text-red-500">*</span></label>
                            <input type="number" name="total_points" x-model="editForm.total_points" min="1" required class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Due Date</label>
                            <input type="date" name="due_date" x-model="editForm.due_date" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Status</label>
                            <select name="status" x-model="editForm.status" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm bg-white">
                                <option value="Active">Active</option>
                                <option value="Graded">Graded</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Instructions / Description</label>
                        <textarea name="description" x-model="editForm.description" rows="3" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm"></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="showEditModal = false" class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 cursor-pointer">Cancel</button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold cursor-pointer">Update Assignment</button>
                    </div>
                </form>
            </div>
        </div>
    </template>

</div>

</x-teacher-layout>