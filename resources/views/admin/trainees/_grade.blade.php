{{-- Result of one exam attempt: "Distinction · 13/15". Needs $attempt; optional $score (default true). --}}
@php $showScore = $score ?? true; @endphp
<span class="ms-grade ms-grade--{{ $attempt->result->value }} @if ($attempt->with_distinction && $attempt->result === \App\Enums\ExamResult::Pass) ms-grade--distinction @endif">
    @if ($attempt->with_distinction && $attempt->result === \App\Enums\ExamResult::Pass)<x-icon name="award" />@endif
    <span class="ms-grade__label">{{ $attempt->gradeLabel() }}</span>
    @if ($showScore && $attempt->scoreLabel())<span class="ms-grade__score" dir="ltr">{{ $attempt->scoreLabel() }}</span>@endif
</span>
