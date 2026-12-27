@extends('layouts.admin')
@section('title', 'Assessments & Exams')
@section('heading', 'Assignments, Examinations & Practical Assessments')

@section('content')
<div class="space-y-8 text-xs">
    {{-- Assignments --}}
    <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-4">
        <h2 class="font-semibold text-base text-stone-900">Assignments</h2>
        <form method="POST" action="{{ route('admin.assessments.assignments.store') }}" class="grid md:grid-cols-5 gap-2.5">
            @csrf
            <select name="course_id" required class="rounded-xl border px-3 py-2">
                <option value="">Course *</option>
                @foreach($courses as $c)<option value="{{ $c->id }}">{{ $c->title }}</option>@endforeach
            </select>
            <input type="text" name="title" required placeholder="Assignment Title *" class="rounded-xl border px-3 py-2">
            <input type="datetime-local" name="due_at" class="rounded-xl border px-3 py-2">
            <input type="number" name="max_marks" value="100" min="1" required class="rounded-xl border px-3 py-2" placeholder="Max Marks">
            <input type="hidden" name="status" value="published">
            <button class="px-4 py-2 rounded-xl bg-amber-600 text-white font-semibold cursor-pointer">Create Assignment</button>
        </form>

        <div class="divide-y divide-stone-100">
            @forelse($assignments as $assignment)
                <div class="py-3 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="font-semibold text-stone-900">{{ $assignment->title }}</span>
                            <span class="text-stone-500">({{ $assignment->course?->title }} · Max {{ $assignment->max_marks }} marks)</span>
                        </div>
                        <span class="text-stone-500">Submissions: {{ $assignment->submissions->count() }}</span>
                    </div>
                    <form method="POST" action="{{ route('admin.assessments.assignments.submit', $assignment) }}" class="flex flex-wrap items-center gap-2 bg-stone-50 p-2 rounded-xl">
                        @csrf
                        <select name="user_id" required class="rounded-lg border px-2 py-1">
                            @foreach($students as $st)<option value="{{ $st->id }}">{{ $st->name }}</option>@endforeach
                        </select>
                        <input type="text" name="submission_text" placeholder="Record student submission notes..." class="flex-1 rounded-lg border px-2 py-1">
                        <button class="px-3 py-1 rounded-lg bg-stone-950 text-amber-300 font-semibold cursor-pointer">Record Submission</button>
                    </form>
                    @foreach($assignment->submissions as $sub)
                        <form method="POST" action="{{ route('admin.assessments.submissions.grade', $sub) }}" class="flex flex-wrap items-center justify-between gap-2 pl-4">
                            @csrf
                            <span>{{ $sub->user?->name }} — <em class="text-stone-500">{{ ucfirst($sub->status) }}</em></span>
                            <div class="flex items-center gap-2">
                                <input type="number" step="0.5" name="marks" value="{{ $sub->marks }}" placeholder="Marks" required class="w-20 rounded-lg border px-2 py-1">
                                <input type="text" name="feedback" value="{{ $sub->feedback }}" placeholder="Feedback" class="w-48 rounded-lg border px-2 py-1">
                                <input type="hidden" name="status" value="graded">
                                <button class="px-2.5 py-1 rounded-lg bg-emerald-700 text-white font-semibold cursor-pointer">Grade</button>
                            </div>
                        </form>
                    @endforeach
                </div>
            @empty
                <div class="text-stone-500 py-2">No assignments created yet.</div>
            @endforelse
        </div>
    </div>

    {{-- Examinations --}}
    <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-4">
        <h2 class="font-semibold text-base text-stone-900">Examinations &amp; Question Bank</h2>
        <form method="POST" action="{{ route('admin.assessments.exams.store') }}" class="grid md:grid-cols-5 gap-2.5">
            @csrf
            <select name="course_id" required class="rounded-xl border px-3 py-2">
                <option value="">Course *</option>
                @foreach($courses as $c)<option value="{{ $c->id }}">{{ $c->title }}</option>@endforeach
            </select>
            <input type="text" name="title" required placeholder="Exam Title *" class="rounded-xl border px-3 py-2">
            <input type="number" name="duration_minutes" value="30" min="5" required class="rounded-xl border px-3 py-2" placeholder="Minutes">
            <input type="number" name="pass_marks" value="50" min="0" required class="rounded-xl border px-3 py-2" placeholder="Pass Marks">
            <input type="hidden" name="total_marks" value="100">
            <button class="px-4 py-2 rounded-xl bg-amber-600 text-white font-semibold cursor-pointer">Create Exam</button>
        </form>

        <div class="divide-y divide-stone-100">
            @forelse($examinations as $exam)
                <div class="py-3 space-y-2">
                    <div class="font-semibold text-stone-900">{{ $exam->title }} <span class="text-stone-500">({{ $exam->course?->title }} · {{ $exam->questions->count() }} questions · {{ $exam->attempts->count() }} attempts)</span></div>
                    <form method="POST" action="{{ route('admin.assessments.exams.questions.store', $exam) }}" class="grid md:grid-cols-5 gap-2 bg-stone-50 p-2 rounded-xl">
                        @csrf
                        <select name="type" class="rounded-lg border px-2 py-1">
                            <option value="mcq">MCQ</option>
                            <option value="written">Written</option>
                        </select>
                        <input type="text" name="question" required placeholder="Question *" class="rounded-lg border px-2 py-1 md:col-span-2">
                        <input type="text" name="correct_answer" placeholder="Correct Answer (MCQ)" class="rounded-lg border px-2 py-1">
                        <input type="hidden" name="marks" value="10">
                        <button class="px-3 py-1 rounded-lg bg-stone-950 text-amber-300 font-semibold cursor-pointer">+ Add Question</button>
                    </form>
                </div>
            @empty
                <div class="text-stone-500 py-2">No examinations created yet.</div>
            @endforelse
        </div>
    </div>

    {{-- Practical Assessments --}}
    <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-4">
        <h2 class="font-semibold text-base text-stone-900">Practical Beauty Skill Assessments</h2>
        <form method="POST" action="{{ route('admin.assessments.practicals.store') }}" class="grid md:grid-cols-4 gap-2.5">
            @csrf
            <select name="course_id" required class="rounded-xl border px-3 py-2">
                <option value="">Course *</option>
                @foreach($courses as $c)<option value="{{ $c->id }}">{{ $c->title }}</option>@endforeach
            </select>
            <select name="user_id" required class="rounded-xl border px-3 py-2">
                <option value="">Student *</option>
                @foreach($students as $st)<option value="{{ $st->id }}">{{ $st->name }}</option>@endforeach
            </select>
            <input type="text" name="title" required placeholder="Practical Skill Title *" class="rounded-xl border px-3 py-2">
            <select name="completion_status" class="rounded-xl border px-3 py-2">
                <option value="competent">Competent</option>
                <option value="pending">Pending</option>
                <option value="needs_improvement">Needs Improvement</option>
            </select>
            <input type="number" step="0.5" name="total_marks" value="85" required class="rounded-xl border px-3 py-2" placeholder="Marks">
            <input type="hidden" name="max_marks" value="100">
            <input type="text" name="trainer_feedback" placeholder="Trainer feedback..." class="rounded-xl border px-3 py-2 md:col-span-2">
            <button class="px-4 py-2 rounded-xl bg-amber-600 text-white font-semibold cursor-pointer">Save Practical</button>
        </form>

        <div class="divide-y divide-stone-100">
            @forelse($practicals as $p)
                <div class="py-2 flex items-center justify-between">
                    <div><span class="font-semibold">{{ $p->user?->name }}</span> — {{ $p->title }} ({{ $p->course?->title }})</div>
                    <div class="font-semibold text-amber-700">{{ $p->total_marks }}/{{ $p->max_marks }} · {{ ucfirst(str_replace('_', ' ', $p->completion_status)) }}</div>
                </div>
            @empty
                <div class="text-stone-500 py-2">No practical assessments recorded yet.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
