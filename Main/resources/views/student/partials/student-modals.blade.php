@php
    $teacherDisplayName = $adviserName ?? 'Maria Santos';
    $gradeDisplay = ($gradeLevel ?? 'Grade 1') . ' - ' . ($sectionName ?? 'Section A');

    $modalUser = Auth::user();
    $modalStudent = $modalUser?->lrn
        ? \App\Models\Student::with('schoolClass.teacher')->where('lrn', $modalUser->lrn)->first()
        : null;
    $modalTeacher = $modalStudent?->schoolClass?->teacher;
    $classRoom = trim((string) ($modalStudent?->schoolClass?->room ?? ''));

    // Fetch live two-way messages between this student and their assigned teacher
    $initialChatMessages = ($modalStudent && $modalTeacher)
        ? \App\Models\TeacherMessage::query()
            ->where('student_id', $modalStudent->id)
            ->where('teacher_id', $modalTeacher->id)
            ->orderBy('created_at')
            ->get()
            ->map(fn ($m) => [
                'id' => $m->id,
                'sender' => $m->sender,
                'message' => $m->message,
                'time' => $m->created_at->timezone('Asia/Manila')->format('M d, g:i A'),
            ])
            ->values()
            ->all()
        : [];

    // Fetch Admin-configured class schedule for this student's section
    $modalSchedules = ($modalStudent && $modalStudent->class_id)
        ? \App\Models\Schedule::with('teacher')
            ->where('class_id', $modalStudent->class_id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
        : collect();
@endphp

<!-- Toast Notification: Message Sent -->
<div x-show="showToast"
     x-transition:enter="transition ease-out duration-300 transform"
     x-transition:enter-start="opacity-0 translate-y-[-20px]"
     x-transition:enter-end="opacity-100 translate-y-0"
     x-transition:leave="transition ease-in duration-200 transform"
     x-transition:leave-start="opacity-100 translate-y-0"
     x-transition:leave-end="opacity-0 translate-y-[-20px]"
     class="fixed top-6 right-6 z-50 bg-kidGreen text-white font-bold px-6 py-4 rounded-2xl shadow-2xl flex items-center space-x-3 border-2 border-white select-none"
     style="display: none;">
    <span class="text-2xl">📩</span>
    <div>
        <p class="text-sm font-bold">Message Sent!</p>
        <p class="text-xs font-normal opacity-90">{{ $teacherDisplayName }} will reply to you soon.</p>
    </div>
</div>

<!-- ========================================== -->
<!-- 1. ASK TEACHER TWO-WAY CHAT MODAL          -->
<!-- ========================================== -->
<div x-show="showTeacherModal" 
     x-transition.opacity 
     @keydown.window.escape="showTeacherModal = false"
     x-data="{
         chatMessages: @js($initialChatMessages),
         draftMessage: '',
         isSending: false,
         pollTimer: null,
         scrollToBottom() {
             this.$nextTick(() => {
                 requestAnimationFrame(() => {
                     const box = this.$refs.chatScrollBox;
                     if (box) {
                         box.scrollTop = box.scrollHeight;
                     }
                 });
             });
         },
         async refreshThread() {
             try {
                 const res = await fetch('{{ route('student.messages.thread') }}', {
                     headers: { 'Accept': 'application/json' }
                 });
                 if (res.ok) {
                     const data = await res.json();
                     const prevLen = this.chatMessages.length;
                     this.chatMessages = data.messages || [];
                     if (this.chatMessages.length !== prevLen) {
                         this.scrollToBottom();
                     }
                 }
             } catch (e) {}
         },
         async sendChat() {
             if (this.draftMessage.trim() === '' || this.isSending) return;
             this.isSending = true;

             try {
                 const token = document.head.querySelector('meta[name=csrf-token]')?.content || '{{ csrf_token() }}';
                 const res = await fetch('{{ route('student.messages.send') }}', {
                     method: 'POST',
                     headers: {
                         'Content-Type': 'application/json',
                         'Accept': 'application/json',
                         'X-CSRF-TOKEN': token
                     },
                     body: JSON.stringify({
                         message: this.draftMessage
                     })
                 });

                 if (res.ok) {
                     const data = await res.json();
                     if (data.message) {
                         this.chatMessages.push(data.message);
                     }
                     this.draftMessage = '';
                     this.scrollToBottom();
                     showToast = true;
                     setTimeout(() => { showToast = false; }, 3000);
                 } else {
                     alert('Could not send message (' + res.status + ').');
                 }
             } finally {
                 this.isSending = false;
             }
         }
     }"
     x-init="$watch('showTeacherModal', value => {
         if (value) {
             refreshThread();
             scrollToBottom();
             pollTimer = setInterval(() => refreshThread(), 5000);
         } else if (pollTimer) {
             clearInterval(pollTimer);
             pollTimer = null;
         }
     })"
     class="fixed inset-0 bg-black/50 backdrop-blur-sm flex items-center justify-center p-4 z-50" 
     style="display: none;">
    
    <div @click.away="showTeacherModal = false" 
         class="bg-white rounded-[2.5rem] p-5 sm:p-6 max-w-lg w-full shadow-2xl border-4 border-kidBlue/30 flex flex-col max-h-[88vh] relative">
        
        <!-- Header -->
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div class="flex items-center space-x-3">
                <img src="https://ui-avatars.com/api/?name={{ urlencode($teacherDisplayName) }}&background=38BDF8&color=fff&bold=true" 
                     alt="{{ $teacherDisplayName }}"
                     class="w-12 h-12 rounded-full border-2 border-kidBlue object-cover shadow-sm shrink-0">
                <div>
                    <h3 class="font-bold text-base text-darkText">{{ $teacherDisplayName }}</h3>
                    <p class="text-[11px] font-semibold text-sky-600 flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 inline-block"></span>
                        <span>Homeroom Teacher &bull; {{ $gradeDisplay }}{{ $classRoom !== '' ? ' • ' . $classRoom : '' }}</span>
                    </p>
                </div>
            </div>

            <button type="button" @click="showTeacherModal = false" class="text-gray-400 hover:text-gray-600 text-xl font-bold cursor-pointer px-2">
                ✕
            </button>
        </div>

        <!-- Conversation Thread Box -->
        <div x-ref="chatScrollBox" class="flex-1 overflow-y-auto py-4 px-2 space-y-3 min-h-[220px] max-h-[340px] bg-slate-50/70 rounded-2xl my-3 border border-slate-100">
            <!-- Default Teacher Welcome Bubble -->
            <div class="flex items-start space-x-2.5">
                <img src="https://ui-avatars.com/api/?name={{ urlencode($teacherDisplayName) }}&background=38BDF8&color=fff&bold=true"
                     class="w-7 h-7 rounded-full shrink-0 mt-0.5">
                <div class="bg-white border border-sky-200 px-3.5 py-2.5 rounded-2xl rounded-tl-none text-darkText shadow-2xs max-w-[80%]">
                    <p class="font-bold text-[11px] text-kidBlue mb-0.5">{{ $teacherDisplayName }}</p>
                    <p class="text-xs sm:text-sm font-medium leading-snug">Hi! 👋 How can I help you today?</p>
                </div>
            </div>

            <!-- Live Messages from Database (Both Student & Teacher Replies) -->
            <template x-for="msg in chatMessages" :key="msg.id">
                <div>
                    <!-- Teacher Reply (Left Bubble) -->
                    <template x-if="msg.sender === 'teacher'">
                        <div class="flex items-start space-x-2.5">
                            <img src="https://ui-avatars.com/api/?name={{ urlencode($teacherDisplayName) }}&background=38BDF8&color=fff&bold=true"
                                 class="w-7 h-7 rounded-full shrink-0 mt-0.5">
                            <div class="bg-sky-100 border border-sky-200 px-3.5 py-2.5 rounded-2xl rounded-tl-none text-darkText shadow-2xs max-w-[80%]">
                                <p class="font-bold text-[11px] text-sky-700 mb-0.5">{{ $teacherDisplayName }}</p>
                                <p class="text-xs sm:text-sm font-medium leading-snug whitespace-pre-line" x-text="msg.message"></p>
                                <p class="text-[10px] text-sky-600/80 mt-1" x-text="msg.time"></p>
                            </div>
                        </div>
                    </template>

                    <!-- Student Message (Right Bubble) -->
                    <template x-if="msg.sender === 'student'">
                        <div class="flex justify-end">
                            <div class="bg-kidBlue text-white px-3.5 py-2.5 rounded-2xl rounded-tr-none shadow-2xs max-w-[80%]">
                                <p class="text-xs sm:text-sm font-medium leading-snug whitespace-pre-line" x-text="msg.message"></p>
                                <p class="text-[10px] text-white/80 mt-1 text-right" x-text="msg.time"></p>
                            </div>
                        </div>
                    </template>
                </div>
            </template>
        </div>

        <!-- Quick Template Chips -->
        <div class="flex flex-wrap gap-1.5 pb-2">
            <button type="button" @click="draftMessage = 'Teacher, I need help with our Math assignment!'" 
                    class="text-[11px] font-bold bg-amber-100 text-amber-800 hover:bg-amber-200 px-3 py-1 rounded-full transition cursor-pointer">
                🔢 Math Help
            </button>
            <button type="button" @click="draftMessage = 'Teacher, I do not understand today\'s assignment.'" 
                    class="text-[11px] font-bold bg-purple-100 text-purple-800 hover:bg-purple-200 px-3 py-1 rounded-full transition cursor-pointer">
                ❓ Assignment Question
            </button>
            <button type="button" @click="draftMessage = 'Teacher, thank you for your help!'" 
                    class="text-[11px] font-bold bg-emerald-100 text-emerald-800 hover:bg-emerald-200 px-3 py-1 rounded-full transition cursor-pointer">
                🙏 Thank You
            </button>
        </div>

        <!-- Reply Input & Send Button -->
        <div class="flex items-end gap-2 pt-2 border-t border-gray-100">
            <textarea x-model="draftMessage" 
                      @keydown.enter.prevent="if(!$event.shiftKey) sendChat()"
                      rows="2" 
                      placeholder="Type a reply to {{ $teacherDisplayName }}..." 
                      class="flex-1 p-3 rounded-2xl border-2 border-sky-100 bg-slate-50 text-xs sm:text-sm text-darkText placeholder-gray-400 focus:outline-none focus:border-kidBlue focus:bg-white transition resize-none font-medium"></textarea>
            <button type="button"
                    @click="sendChat()" 
                    :disabled="draftMessage.trim() === '' || isSending"
                    :class="(draftMessage.trim() === '' || isSending) ? 'opacity-50 cursor-not-allowed' : 'hover:bg-sky-500 cursor-pointer'"
                    class="bg-kidBlue text-white font-bold text-xs px-4 py-3.5 rounded-2xl shadow-md transition flex items-center space-x-1.5 shrink-0">
                <i class="fa-solid fa-paper-plane"></i>
                <span x-text="isSending ? 'Sending...' : 'Send'"></span>
            </button>
        </div>

    </div>
</div>

<!-- ========================================== -->
<!-- 2. HOMEWORK INTERACTIVE MODAL              -->
<!-- ========================================== -->
<div x-show="showModal" 
     x-transition.opacity 
     @keydown.window.escape="showModal = false"
     class="fixed inset-0 bg-black/40 backdrop-blur-sm flex items-center justify-center p-4 z-50 select-none" 
     style="display: none;">
    
    <div @click.away="showModal = false" 
         class="bg-white rounded-3xl p-6 sm:p-8 max-w-sm w-full text-center shadow-2xl border-4 border-kidOrange/20 space-y-5 transform transition-all">
        
        <div class="w-16 h-16 bg-kidOrange/20 text-kidOrange rounded-full flex items-center justify-center text-3xl mx-auto">
            🎨
        </div>

        <div>
            <h3 class="text-xl font-bold text-darkText">Draw Your Favorite Animal</h3>
            <p class="text-sm font-medium text-gray-600 mt-2">Did you finish the homework?</p>
        </div>

        <div class="grid grid-cols-2 gap-3 pt-2">
            <button @click="
                        taskDone = true; 
                        stars += 20; 
                        showModal = false; 
                    " 
                    class="bg-kidGreen hover:bg-green-500 text-white font-bold py-3 px-4 rounded-2xl shadow-md transition flex items-center justify-center space-x-1 cursor-pointer">
                <i class="fa-solid fa-circle-check"></i>
                <span>Yes!</span>
            </button>

            <button @click="showModal = false" 
                    class="bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold py-3 px-4 rounded-2xl shadow-xs transition flex items-center justify-center space-x-1 cursor-pointer">
                <i class="fa-solid fa-circle-xmark"></i>
                <span>No</span>
            </button>
        </div>

    </div>
</div>

<!-- ========================================== -->
<!-- 3. CLASS SCHEDULE MODAL (ADMIN-SYNCED)     -->
<!-- ========================================== -->
<div x-show="showScheduleModal" 
     x-transition.opacity 
     @keydown.window.escape="showScheduleModal = false"
     class="fixed inset-0 bg-black/50 backdrop-blur-sm flex items-center justify-center p-4 z-50 select-none" 
     style="display: none;">
    
    <div @click.away="showScheduleModal = false" 
         class="bg-white rounded-[2.5rem] p-6 sm:p-8 max-w-lg w-full shadow-2xl border-4 border-kidBlue/30 space-y-4 relative transform transition-all">
        
        <!-- Close Button -->
        <button @click="showScheduleModal = false" class="absolute top-5 right-6 text-gray-400 hover:text-gray-600 text-xl font-bold cursor-pointer">
            ✕
        </button>

        <div class="flex items-center space-x-3">
            <div class="w-12 h-12 rounded-2xl bg-sky-100 text-sky-600 flex items-center justify-center text-2xl font-bold">
                📅
            </div>
            <div>
                <h3 class="text-xl font-bold text-slate-800">Class Schedule</h3>
                <p class="text-xs text-sky-600 font-bold uppercase tracking-wider">
                    {{ $gradeDisplay }}{{ $classRoom !== '' ? ' • ' . $classRoom : '' }} &bull; Mon - Fri
                </p>
            </div>
        </div>

        <div class="space-y-2 max-h-80 overflow-y-auto pr-1 text-xs">
            @php
                $badgeThemes = [
                    ['bg' => 'bg-amber-50/70 border-amber-100', 'time' => 'text-amber-700', 'pill' => 'bg-amber-200 text-amber-800'],
                    ['bg' => 'bg-emerald-50/70 border-emerald-100', 'time' => 'text-emerald-700', 'pill' => 'bg-emerald-200 text-emerald-800'],
                    ['bg' => 'bg-sky-50/70 border-sky-100', 'time' => 'text-sky-700', 'pill' => 'bg-sky-200 text-sky-800'],
                    ['bg' => 'bg-purple-50/70 border-purple-100', 'time' => 'text-purple-700', 'pill' => 'bg-purple-200 text-purple-800'],
                    ['bg' => 'bg-teal-50/70 border-teal-100', 'time' => 'text-teal-700', 'pill' => 'bg-teal-200 text-teal-800'],
                ];
            @endphp

            @forelse($modalSchedules as $idx => $sched)
                @if($sched->is_break)
                    <div class="flex items-center justify-center p-2.5 rounded-2xl bg-pink-100/60 border border-pink-200 text-pink-700 font-bold text-center">
                        <span>🍎 {{ $sched->time_slot }}: {{ $sched->subject }}</span>
                    </div>
                @else
                    @php
                        $theme = $badgeThemes[$idx % count($badgeThemes)];
                        $slotTeacher = $sched->teacher
                            ? trim($sched->teacher->first_name . ' ' . $sched->teacher->last_name)
                            : $teacherDisplayName;
                        $slotRoom = trim((string) ($sched->room ?: $classRoom));
                    @endphp
                    <div class="flex items-center justify-between gap-2 p-3 rounded-2xl border {{ $theme['bg'] }}">
                        <div class="shrink-0">
                            <span class="font-bold {{ $theme['time'] }} block">{{ $sched->time_slot }}</span>
                            @if($sched->day_of_week)
                                <span class="text-[10px] font-semibold text-slate-400">{{ $sched->day_of_week }}</span>
                            @endif
                        </div>

                        <div class="text-center min-w-0">
                            <span class="font-bold text-slate-800 block">{{ $sched->subject }}</span>
                            @if($slotRoom !== '')
                                <span class="inline-flex items-center gap-1 text-[10px] font-bold text-slate-500 mt-0.5">
                                    <i class="fa-solid fa-door-open text-[9px] text-sky-500"></i> {{ $slotRoom }}
                                </span>
                            @endif
                        </div>

                        <span class="text-[10px] {{ $theme['pill'] }} px-2 py-0.5 rounded-full font-bold shrink-0">
                            {{ $slotTeacher }}
                        </span>
                    </div>
                @endif
            @empty
                <div class="p-6 text-center rounded-2xl bg-slate-50 border border-slate-100 space-y-1">
                    <p class="text-2xl">🗓️</p>
                    <p class="font-bold text-slate-700">No Class Schedule Posted Yet</p>
                    <p class="text-[11px] text-slate-500">Your school administrator has not published the timetable for {{ $gradeDisplay }} yet.</p>
                </div>
            @endforelse
        </div>

        <div class="pt-3 border-t border-slate-100 flex justify-end">
            <button @click="showScheduleModal = false" class="bg-sky-600 hover:bg-sky-700 text-white font-bold text-xs px-5 py-2.5 rounded-xl shadow-xs transition cursor-pointer">
                Close Schedule
            </button>
        </div>

    </div>
</div>

<!-- ========================================== -->
<!-- 4. STUDENT GUIDE & FAQS MODAL              -->
<!-- ========================================== -->
<div x-show="showHelpModal" 
     x-transition.opacity 
     @keydown.window.escape="showHelpModal = false"
     class="fixed inset-0 bg-black/50 backdrop-blur-sm flex items-center justify-center p-4 z-50 select-none" 
     style="display: none;">
    
    <div @click.away="showHelpModal = false" 
         class="bg-white rounded-[2.5rem] p-6 sm:p-8 max-w-lg w-full shadow-2xl border-4 border-kidPurple/30 space-y-4 relative transform transition-all">
        
        <button @click="showHelpModal = false" class="absolute top-5 right-6 text-gray-400 hover:text-gray-600 text-xl font-bold cursor-pointer">
            ✕
        </button>

        <div class="flex items-center space-x-3">
            <div class="w-12 h-12 rounded-2xl bg-purple-100 text-purple-600 flex items-center justify-center text-2xl font-bold">
                🌟
            </div>
            <div>
                <h3 class="text-xl font-bold text-slate-800">Student Guide & FAQs</h3>
                <p class="text-xs text-purple-600 font-bold uppercase tracking-wider">Everything you need to know</p>
            </div>
        </div>

        <div class="space-y-3 max-h-80 overflow-y-auto pr-1 text-xs">
            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                <p class="font-bold text-slate-800 mb-1">⭐ How do I earn stars?</p>
                <p class="text-slate-600">You get stars whenever you finish your homework checklist, answer activities, or show exemplary kindness in class!</p>
            </div>
            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                <p class="font-bold text-slate-800 mb-1">📊 Where can I see my report card?</p>
                <p class="text-slate-600">Click on "Grading" on the sidebar or click "View Report Card" on your dashboard to see your 1st, 2nd, and 3rd quarter grades.</p>
            </div>
            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                <p class="font-bold text-slate-800 mb-1">👩‍🏫 How do I ask my teacher for help?</p>
                <p class="text-slate-600">Click the "Ask Help" button on {{ $teacherDisplayName }}'s card or click "Support &rarr; Messages with Teacher" in the sidebar anytime you have a question!</p>
            </div>
            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                <p class="font-bold text-slate-800 mb-1">🔍 What is Quick Find (⌘K)?</p>
                <p class="text-slate-600">Quick Find lets you search any subject, homework task, teacher, or grade report with instant live search.</p>
            </div>
        </div>

        <div class="pt-3 border-t border-slate-100 flex justify-end">
            <button @click="showHelpModal = false" class="bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs px-5 py-2.5 rounded-xl shadow-xs transition cursor-pointer">
                Got it, thank you!
            </button>
        </div>

    </div>
</div>