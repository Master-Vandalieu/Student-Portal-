@props(['active' => 'dashboard'])

@php
    $teacher = auth('teacher')->user();
    $unreadMessages = $teacher
        ? \App\Models\TeacherMessage::unreadCountForTeacher($teacher->id)
        : 0;
@endphp

@include('teacher.partials.sidebar', ['active' => $active, 'unreadMessages' => $unreadMessages])
