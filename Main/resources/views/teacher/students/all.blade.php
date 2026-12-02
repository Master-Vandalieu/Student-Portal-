<x-teacher-layout active="students" title="My Students Directory">

<div
    x-data="{
        activeModalStudent: null,
        showDropStudentModal: false,
        dropStudent: {
            id: null,
            name: '',
            formId: null
        },
        showAddStudentModal: false,
        showStudentDetailModal: false,
        showEditStudentModal: false,
        editStudent: {
            id: '',
            first_name: '',
            middle_name: '',
            last_name: '',
            lrn: '',
            date_of_birth: '',
            gender: '',
            address: ''
        },
        studentRecipients: @js($students->map(fn ($student) => [
            'lrn' => $student->lrn,
            'name' => trim($student->first_name . ' ' . ($student->middle_name ?? '') . ' ' . $student->last_name),
            'class' => $student->schoolClass->class_name ?? 'No class assigned',
        ])->values()),

        openStudent(st) {
            this.activeModalStudent = st;
            this.showStudentDetailModal = true;
        },

        openEditStudent(st) {
            this.editStudent = { ...st };
            this.showEditStudentModal = true;
        }
    }"
>

    <!-- Top Navigation Header -->
    <header class="bg-white border-b border-slate-200/80 sticky top-0 z-20 px-6 py-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 max-w-7xl mx-auto">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center border border-sky-100 shadow-xs">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                        <circle cx="9" cy="7" r="4"/>
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                </div>
                <div>
                    <h1 class="text-xl font-extrabold text-slate-900 tracking-tight">
                        My Students Directory
                    </h1>
                    <p class="text-xs font-semibold text-slate-500">
                        Complete student registry across all your classes
                    </p>
                </div>
            </div>

            <!-- Header Quick Actions -->
            <div class="flex items-center space-x-2 flex-wrap">
                <a href="{{ route('teacher.class-settings') }}"
                   class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition shadow-2xs">
                    Manage Classes
                </a>

                <button type="button"
                        @click="showAddStudentModal = true"
                        class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition cursor-pointer">
                    <i class="fa-solid fa-user-plus mr-1 text-[11px]"></i> Add Student
                </button>

                <button type="button"
                        @click="$dispatch('open-message', { lrn: '', students: studentRecipients })"
                        class="px-4 py-2.5 rounded-xl bg-[#00adef] hover:bg-[#009fdc] text-white text-xs font-bold shadow-xs transition cursor-pointer">
                    <i class="fa-solid fa-paper-plane mr-1 text-[11px]"></i> Message Student
                </button>
            </div>
        </div>
    </header>

    <div class="max-w-7xl mx-auto p-4 sm:p-6 lg:p-8 space-y-6">

        @if(session('success'))
            <div class="rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs font-bold text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-2xl bg-red-50 border border-red-200 px-4 py-3 text-xs text-red-700 space-y-1">
                <p class="font-bold">Please fix the following errors:</p>
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Filters & Search Toolbar -->
        <div class="bg-white rounded-3xl border border-slate-200/80 p-5 shadow-xs space-y-4">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">

                <!-- Search Form -->
                <form method="GET" action="{{ route('teacher.my-students') }}" class="flex-1 max-w-md relative">
                    @if(request('class'))
                        <input type="hidden" name="class" value="{{ request('class') }}">
                    @endif
                    <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                    <input type="text"
                           name="search"
                           value="{{ $search }}"
                           placeholder="Search by student name or LRN..."
                           class="w-full pl-9 pr-4 py-2.5 rounded-2xl border border-slate-200 text-xs font-medium placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500 bg-slate-50 focus:bg-white transition">
                </form>

                <!-- Class Filter Pills -->
                <div class="flex flex-wrap items-center gap-1.5">
                    <a href="{{ route('teacher.my-students') }}"
                       class="px-3 py-1.5 rounded-xl text-xs font-bold transition {{ !$classFilter ? 'bg-[#172554] text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        All Classes ({{ $classes->sum('students_count') }})
                    </a>
                    @foreach($classes as $c)
                        <a href="{{ route('teacher.my-students') }}?class={{ urlencode($c->class_name) }}"
                           class="px-3 py-1.5 rounded-xl text-xs font-bold transition {{ $classFilter === $c->class_name ? 'bg-[#00adef] text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                            {{ $c->class_name }}
                        </a>
                    @endforeach
                </div>
            </div>

            <!-- Metrics bar -->
            <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between text-xs text-slate-500 gap-2">
                <div class="flex items-center space-x-4">
                    <span>Showing <strong class="text-slate-800">{{ $students->count() }}</strong> students</span>
                    <span>•</span>
                    <span>Males: <strong class="text-slate-800">{{ $students->where('gender', 'Male')->count() }}</strong></span>
                    <span>•</span>
                    <span>Females: <strong class="text-slate-800">{{ $students->where('gender', 'Female')->count() }}</strong></span>
                </div>
                @if($search || $classFilter)
                    <a href="{{ route('teacher.my-students') }}" class="text-sky-600 font-bold hover:underline">
                        Reset Filters ✕
                    </a>
                @endif
            </div>
        </div>

        <!-- Students Cards Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse($students as $student)
                <div class="bg-white rounded-3xl border border-slate-200/80 p-5 shadow-xs hover:shadow-md transition space-y-4 flex flex-col justify-between group">
                    <div>
                        <!-- Header with Avatar and Section Tag -->
                        <div class="flex items-start justify-between">
                            <div class="flex items-center space-x-3">
                                <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-sky-400 to-indigo-500 text-white font-extrabold text-base flex items-center justify-center shadow-sm">
                                    {{ substr($student->first_name, 0, 1) }}{{ substr($student->last_name, 0, 1) }}
                                </div>
                                <div>
                                    <h3 class="font-bold text-slate-900 group-hover:text-sky-600 transition text-sm">
                                        {{ $student->last_name }}, {{ $student->first_name }}
                                    </h3>
                                    <p class="text-[11px] font-mono text-slate-400">LRN: {{ $student->lrn }}</p>
                                </div>
                            </div>

                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase {{ $student->gender === 'Female' ? 'bg-pink-50 text-pink-700 border border-pink-200' : 'bg-blue-50 text-blue-700 border border-blue-200' }}">
                                {{ $student->gender ?? 'Student' }}
                            </span>
                        </div>

                        <!-- Info details -->
                        <div class="mt-4 p-3 rounded-2xl bg-slate-50 space-y-1.5 text-xs">
                            <div class="flex justify-between">
                                <span class="text-slate-400 font-medium">Class Section:</span>
                                <span class="font-bold text-slate-800">{{ $student->schoolClass->class_name ?? 'No class assigned' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-400 font-medium">Birth Date:</span>
                                <span class="font-semibold text-slate-700">{{ $student->date_of_birth ? \Carbon\Carbon::parse($student->date_of_birth)->format('M d, Y') : 'Not provided' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-400 font-medium">Academic Status:</span>
                                <span class="font-bold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-full text-[10px]">Active Enrolled</span>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2 flex-wrap">

                        <button type="button"
                                @click="openStudent(@js([
                                    'name' => trim($student->first_name . ' ' . ($student->middle_name ?? '') . ' ' . $student->last_name),
                                    'lrn' => $student->lrn,
                                    'class' => $student->schoolClass->class_name ?? 'No class assigned',
                                    'gender' => $student->gender ?? 'Not provided',
                                    'address' => $student->address ?? 'Not provided',
                                    'dob' => $student->date_of_birth
                                        ? \Carbon\Carbon::parse($student->date_of_birth)->format('F d, Y')
                                        : 'Not provided'
                                ]))"
                                class="text-xs font-bold text-slate-600 hover:text-sky-600 transition flex items-center space-x-1 cursor-pointer">
                            <i class="fa-solid fa-address-card text-xs"></i>
                            <span>View</span>
                        </button>

                        <!-- Edit Student -->
                        <button
                            type="button"
                            @click="openEditStudent(@js([
                                'id' => $student->id,
                                'first_name' => $student->first_name,
                                'middle_name' => $student->middle_name ?? '',
                                'last_name' => $student->last_name,
                                'lrn' => $student->lrn,
                                'date_of_birth' => $student->date_of_birth
                                    ? \Carbon\Carbon::parse($student->date_of_birth)->format('Y-m-d')
                                    : '',
                                'gender' => $student->gender ?? '',
                                'address' => $student->address ?? '',
                            ]))"
                            class="text-xs font-bold text-amber-600 hover:text-amber-700 transition flex items-center space-x-1 cursor-pointer">
                            <i class="fa-solid fa-pen-to-square"></i>
                            <span>Edit</span>
                        </button>

                      <!-- Drop Student -->
<form method="POST"
      id="drop-student-form-{{ $student->id }}"
      action="{{ route('teacher.students.drop', $student->id) }}"
      class="inline">
    @csrf
    @method('DELETE')

    <button type="button"
            @click="
                dropStudent.id = {{ $student->id }};
                dropStudent.name = @js($student->first_name . ' ' . $student->last_name);
                dropStudent.formId = 'drop-student-form-{{ $student->id }}';
                showDropStudentModal = true;
            "
            class="text-xs font-bold text-orange-600 hover:text-orange-700 transition flex items-center space-x-1 cursor-pointer">
        <i class="fa-solid fa-user-minus"></i>
        <span>Drop Student</span>
    </button>
</form>
                        <button
                            type="button"
                            @click="$dispatch('open-message', {
                                lrn: @js($student->lrn),
                                students: studentRecipients
                            })"
                            class="px-3 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-700 text-xs font-bold transition cursor-pointer">
                            <i class="fa-solid fa-comment-dots text-xs mr-1"></i> Message
                        </button>

                    </div>

                </div>
            @empty
                <div class="col-span-full rounded-3xl border border-slate-200 bg-white px-6 py-16 text-center shadow-xs">
                    <p class="text-slate-400 text-sm">No students found matching your criteria.</p>
                </div>
            @endforelse
        </div>

        <!-- Student Profile Modal -->
        <template x-teleport="body">
            <div x-show="showStudentDetailModal"
                 x-transition.opacity
                 @keydown.window.escape="showStudentDetailModal = false"
                 class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4 z-50 select-none"
                 style="display: none;">

                <div @click.away="showStudentDetailModal = false"
                     class="bg-white rounded-3xl p-6 sm:p-7 max-w-md w-full shadow-2xl border-4 border-slate-100 space-y-4 relative text-slate-800 transform transition-all">

                    <button @click="showStudentDetailModal = false" class="absolute top-4 right-5 text-slate-400 hover:text-slate-700 text-xl font-bold cursor-pointer">
                        ✕
                    </button>

                    <div class="text-center pt-2">
                        <div class="w-16 h-16 rounded-full bg-gradient-to-tr from-sky-400 to-indigo-600 text-white font-extrabold text-2xl flex items-center justify-center mx-auto shadow-md">
                            <span x-text="activeModalStudent ? activeModalStudent.name.charAt(0) : 'S'"></span>
                        </div>
                        <h3 class="text-lg font-bold text-slate-900 mt-2" x-text="activeModalStudent ? activeModalStudent.name : ''"></h3>
                        <p class="text-xs font-mono text-slate-500" x-text="activeModalStudent ? 'LRN: ' + activeModalStudent.lrn : ''"></p>
                    </div>

                    <div class="space-y-2 text-xs bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <div class="flex justify-between py-1 border-b border-slate-200/60">
                            <span class="text-slate-500">Section:</span>
                            <span class="font-bold text-slate-900" x-text="activeModalStudent ? activeModalStudent.class : ''"></span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-200/60">
                            <span class="text-slate-500">Gender:</span>
                            <span class="font-semibold text-slate-800" x-text="activeModalStudent ? activeModalStudent.gender : ''"></span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-200/60">
                            <span class="text-slate-500">Date of Birth:</span>
                            <span class="font-semibold text-slate-800" x-text="activeModalStudent ? activeModalStudent.dob : ''"></span>
                        </div>
                        <div class="flex justify-between py-1">
                            <span class="text-slate-500">Average Attendance:</span>
                            <span class="font-semibold text-slate-500">No attendance data</span>
                        </div>
                    </div>

                    <div class="flex items-center justify-end space-x-2 pt-2 border-t border-slate-100">
                        <button @click="showStudentDetailModal = false" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-500 hover:bg-slate-100 transition cursor-pointer">
                            Close
                        </button>
                        <button @click="showStudentDetailModal = false; $dispatch('open-message', { lrn: activeModalStudent ? activeModalStudent.lrn : '', students: studentRecipients })" class="px-4 py-2 rounded-xl bg-[#00adef] text-white text-xs font-bold hover:bg-[#009fdc] transition cursor-pointer">
                            Send Message
                        </button>
                    </div>
                </div>
            </div>
        </template>

        <!-- Edit Student Modal -->
        <template x-teleport="body">
            <div
                x-show="showEditStudentModal"
                x-transition.opacity
                @keydown.window.escape="showEditStudentModal = false"
                class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4 z-[60]"
                style="display: none;"
            >
                <div
                    @click.away="showEditStudentModal = false"
                    class="bg-white rounded-3xl p-6 sm:p-7 max-w-lg w-full shadow-2xl max-h-[90vh] overflow-y-auto"
                >
                    <div class="flex items-center justify-between mb-5">
                        <div>
                            <h2 class="text-lg font-extrabold text-slate-900">Edit Student</h2>
                            <p class="text-xs text-slate-500">Update the student's personal information.</p>
                        </div>

                        <button
                            type="button"
                            @click="showEditStudentModal = false"
                            class="text-slate-400 hover:text-slate-700 text-xl cursor-pointer"
                        >
                            &times;
                        </button>
                    </div>

                    <form
                        method="POST"
                        :action="'{{ route('teacher.students.update', ['studentId' => '__STUDENT_ID__']) }}'.replace('__STUDENT_ID__', editStudent.id)"
                        class="space-y-4"
                    >
                        @csrf
                        @method('PUT')

                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">First Name</label>
                            <input
                                type="text"
                                name="first_name"
                                x-model="editStudent.first_name"
                                required
                                class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm"
                            >
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Middle Name</label>
                            <input
                                type="text"
                                name="middle_name"
                                x-model="editStudent.middle_name"
                                class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm"
                            >
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Last Name</label>
                            <input
                                type="text"
                                name="last_name"
                                x-model="editStudent.last_name"
                                required
                                class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm"
                            >
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">LRN (12 digits)</label>
                            <input
                                type="text"
                                name="lrn"
                                x-model="editStudent.lrn"
                                inputmode="numeric"
                                maxlength="12"
                                minlength="12"
                                pattern="[0-9]{12}"
                                required
                                class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm"
                            >
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Date of Birth</label>
                            <input
                                type="date"
                                name="date_of_birth"
                                x-model="editStudent.date_of_birth"
                                class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm"
                            >
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Gender</label>
                            <select
                                name="gender"
                                x-model="editStudent.gender"
                                class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm"
                            >
                                <option value="">Select gender</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Address</label>
                            <textarea
                                name="address"
                                x-model="editStudent.address"
                                rows="3"
                                class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm"
                            ></textarea>
                        </div>

                        <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                            <button
                                type="button"
                                @click="showEditStudentModal = false"
                                class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 cursor-pointer"
                            >
                                Cancel
                            </button>

                            <button
                                type="submit"
                                class="px-5 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold cursor-pointer"
                            >
                                Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        <!-- Add Student Modal -->
        <template x-teleport="body">
            <div
                x-show="showAddStudentModal"
                x-transition.opacity
                @keydown.window.escape="showAddStudentModal = false"
                class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4 z-[60]"
                style="display: none;"
            >
                <div
                    @click.away="showAddStudentModal = false"
                    class="bg-white rounded-3xl p-6 sm:p-7 max-w-lg w-full shadow-2xl max-h-[90vh] overflow-y-auto"
                >
                    <div class="flex items-center justify-between mb-5">
                        <div>
                            <h2 class="text-lg font-extrabold text-slate-900">Add New Student</h2>
                            <p class="text-xs text-slate-500">Enroll a student and create their portal login credentials.</p>
                        </div>

                        <button
                            type="button"
                            @click="showAddStudentModal = false"
                            class="text-slate-400 hover:text-slate-700 text-xl cursor-pointer"
                        >
                            &times;
                        </button>
                    </div>

                    <form method="POST" action="{{ route('teacher.students.store') }}" class="space-y-4">
                        @csrf

                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Assign to Class Section <span class="text-red-500">*</span></label>
                            <select
                                name="class_id"
                                required
                                class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm bg-white"
                            >
                                <option value="">Select a class section</option>
                                @foreach($classes as $classOption)
                                    <option value="{{ $classOption->id }}" {{ old('class_id') == $classOption->id ? 'selected' : '' }}>
                                        {{ $classOption->class_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-600 mb-1">First Name <span class="text-red-500">*</span></label>
                                <input
                                    type="text"
                                    name="first_name"
                                    value="{{ old('first_name') }}"
                                    required
                                    class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm"
                                >
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-600 mb-1">Middle Name</label>
                                <input
                                    type="text"
                                    name="middle_name"
                                    value="{{ old('middle_name') }}"
                                    class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm"
                                >
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Last Name <span class="text-red-500">*</span></label>
                            <input
                                type="text"
                                name="last_name"
                                value="{{ old('last_name') }}"
                                required
                                class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm"
                            >
                        </div>

                        <!-- Student Login Credentials Section -->
                        <div class="p-4 rounded-2xl bg-sky-50/70 border border-sky-100 space-y-3">
                            <p class="text-xs font-extrabold text-sky-900 uppercase tracking-wide">
                                Student Login Credentials
                            </p>

                            <div>
                                <label class="block text-xs font-bold text-slate-600 mb-1">LRN / Login ID (12 digits) <span class="text-red-500">*</span></label>
                                <input
                                    type="text"
                                    name="lrn"
                                    value="{{ old('lrn') }}"
                                    inputmode="numeric"
                                    maxlength="12"
                                    minlength="12"
                                    pattern="[0-9]{12}"
                                    placeholder="e.g. 123456789012"
                                    required
                                    class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-mono"
                                >
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-600 mb-1">Initial Password (min. 8 characters) <span class="text-red-500">*</span></label>
                                <input
                                    type="password"
                                    name="password"
                                    minlength="8"
                                    placeholder="Enter temporary password"
                                    required
                                    class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm"
                                >
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-600 mb-1">Date of Birth</label>
                                <input
                                    type="date"
                                    name="date_of_birth"
                                    value="{{ old('date_of_birth') }}"
                                    class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm"
                                >
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-600 mb-1">Gender</label>
                                <select
                                    name="gender"
                                    class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm bg-white"
                                >
                                    <option value="">Select gender</option>
                                    <option value="Male" {{ old('gender') === 'Male' ? 'selected' : '' }}>Male</option>
                                    <option value="Female" {{ old('gender') === 'Female' ? 'selected' : '' }}>Female</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Address</label>
                            <textarea
                                name="address"
                                rows="2"
                                class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm"
                            >{{ old('address') }}</textarea>
                        </div>

                        <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                            <button
                                type="button"
                                @click="showAddStudentModal = false"
                                class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 cursor-pointer"
                            >
                                Cancel
                            </button>

                            <button
                                type="submit"
                                class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer"
                            >
                                Save & Enroll Student
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

                <!-- Drop Student Confirmation Modal -->
        <div
            x-show="showDropStudentModal"
            x-cloak
            class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/60 p-4"
            @keydown.escape.window="showDropStudentModal = false"
        >
            <div
                @click.outside="showDropStudentModal = false"
                x-transition
                class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl"
            >
                <div class="flex items-center gap-3 mb-4">
                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-orange-100 text-orange-600">
                        <i class="fa-solid fa-user-minus text-xl"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-slate-800">Drop Student?</h2>
                        <p class="text-xs text-slate-500">Confirm class removal</p>
                    </div>
                </div>

                <p class="text-sm text-slate-600 mb-3">
                    Are you sure you want to drop
                    <strong class="text-slate-800" x-text="dropStudent.name"></strong>
                    from your class?
                </p>

                <div class="rounded-xl border border-orange-200 bg-orange-50 p-3 mb-5">
                    <p class="text-xs text-orange-800">
                        <i class="fa-solid fa-circle-info mr-1"></i>
                        Their student account, grades, attendance, and existing records will be preserved. Only their class assignment will be removed.
                    </p>
                </div>

                <div class="flex justify-end gap-2">
                    <button
                        type="button"
                        @click="showDropStudentModal = false"
                        class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100"
                    >
                        Cancel
                    </button>

                    <button
                        type="button"
                        @click="
                            const form = document.getElementById(dropStudent.formId);
                            if (form) form.submit();
                        "
                        class="rounded-xl bg-orange-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-orange-700"
                    >
                        <i class="fa-solid fa-user-minus mr-1"></i>
                        Confirm Drop
                    </button>
                </div>
            </div>
        </div>

    </div>
</div>

</x-teacher-layout>