@extends('layouts.app')

@section('title', 'نتائج الامتحان')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="max-w-4xl mx-auto">
        <!-- نتيجة الامتحان -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <div class="text-center mb-6">
                <h1 class="text-3xl font-bold text-gray-800 mb-2">نتائج الامتحان</h1>
                <p class="text-gray-600">{{ $exam->subject }} - {{ $exam->educational_level }}</p>
            </div>

            <!-- إحصائيات النتيجة -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <!-- النتيجة النهائية -->
                <div class="text-center p-6 rounded-lg {{ $score >= 60 ? 'bg-green-100 border-green-200' : 'bg-red-100 border-red-200' }} border">
                    <div class="text-4xl font-bold {{ $score >= 60 ? 'text-green-600' : 'text-red-600' }} mb-2">
                        {{ $score }}%
                    </div>
                    <p class="text-sm {{ $score >= 60 ? 'text-green-700' : 'text-red-700' }}">النتيجة النهائية</p>
                </div>

                <!-- الإجابات الصحيحة -->
                <div class="text-center p-6 bg-blue-100 border border-blue-200 rounded-lg">
                    <div class="text-4xl font-bold text-blue-600 mb-2">{{ $correctAnswers }}</div>
                    <p class="text-sm text-blue-700">إجابات صحيحة</p>
                </div>

                <!-- إجمالي الأسئلة -->
                <div class="text-center p-6 bg-gray-100 border border-gray-200 rounded-lg">
                    <div class="text-4xl font-bold text-gray-600 mb-2">{{ $totalQuestions }}</div>
                    <p class="text-sm text-gray-700">إجمالي الأسئلة</p>
                </div>
            </div>

            <!-- رسالة تحفيزية -->
            <div class="text-center mb-6">
                @if($score >= 90)
                    <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                        <i class="fas fa-trophy text-green-500 text-2xl mb-2"></i>
                        <p class="text-green-700 font-semibold">ممتاز! أداء رائع جداً</p>
                    </div>
                @elseif($score >= 75)
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                        <i class="fas fa-star text-blue-500 text-2xl mb-2"></i>
                        <p class="text-blue-700 font-semibold">جيد جداً! استمر في التقدم</p>
                    </div>
                @elseif($score >= 60)
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                        <i class="fas fa-thumbs-up text-yellow-500 text-2xl mb-2"></i>
                        <p class="text-yellow-700 font-semibold">جيد! يمكنك تحسين أدائك أكثر</p>
                    </div>
                @else
                    <div class="bg-red-50 border border-red-200 rounded-lg p-4">
                        <i class="fas fa-heart text-red-500 text-2xl mb-2"></i>
                        <p class="text-red-700 font-semibold">لا تيأس! المحاولة القادمة ستكون أفضل</p>
                    </div>
                @endif
            </div>
        </div>

        <!-- مراجعة تفصيلية للأسئلة والإجابات -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <h2 class="text-xl font-bold text-gray-800 mb-6">مراجعة تفصيلية</h2>

            <div class="space-y-6">
                @foreach($exam->questions as $index => $question)
                    @php
                        $answer = $question->answers->first();
                        $isCorrect = false;

                        if ($answer && $answer->student_answer) {
                            // استخدام نفس منطق التحقق من الإجابة
                            $studentAnswer = strtolower(trim($answer->student_answer));
                            $correctAnswer = strtolower(trim($answer->correct_answer));

                            if ($studentAnswer === $correctAnswer ||
                                str_contains($correctAnswer, $studentAnswer) ||
                                str_contains($studentAnswer, $correctAnswer)) {
                                $isCorrect = true;
                            }
                        }
                    @endphp

                    <div class="border rounded-lg p-6 {{ $isCorrect ? 'border-green-200 bg-green-50' : 'border-red-200 bg-red-50' }}">
                        <!-- رأس السؤال -->
                        <div class="flex items-center mb-4">
                            <div class="flex items-center">
                                <span class="bg-gray-100 text-gray-700 px-3 py-1 rounded-full text-sm font-medium ml-3">
                                    السؤال {{ $index + 1 }}
                                </span>
                                @if($isCorrect)
                                    <i class="fas fa-check-circle text-green-500 text-lg"></i>
                                @else
                                    <i class="fas fa-times-circle text-red-500 text-lg"></i>
                                @endif
                            </div>
                        </div>

                        <!-- نص السؤال -->
                        <div class="mb-4">
                            <h3 class="font-semibold text-gray-800 mb-2">نص السؤال:</h3>
                            <p class="text-gray-700 bg-white p-3 rounded border">{{ $question->question_text }}</p>
                        </div>

                        <!-- إجابة الطالب -->
                        <div class="mb-4">
                            <h3 class="font-semibold text-gray-800 mb-2">إجابتك:</h3>
                            <div class="bg-white p-3 rounded border">
                                @if($answer && $answer->student_answer)
                                    <p class="text-gray-700">{{ $answer->student_answer }}</p>
                                @else
                                    <p class="text-gray-400 italic">لم يتم الإجابة على هذا السؤال</p>
                                @endif
                            </div>
                        </div>

                        <!-- الإجابة الصحيحة -->
                        <div>
                            <h3 class="font-semibold text-gray-800 mb-2">الإجابة الصحيحة:</h3>
                            <div class="bg-green-100 border border-green-200 p-3 rounded">
                                <p class="text-green-800">{{ $answer->correct_answer ?? 'غير متوفرة' }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- أزرار التحكم -->
        <div class="flex justify-between mt-8">
            <a href="{{ route('exams.index') }}"
               class="bg-gray-500 hover:bg-gray-600 text-white font-bold py-3 px-6 rounded transition duration-200">
                <i class="fas fa-list ml-2"></i>
                قائمة الامتحانات
            </a>

            <div class="space-x-4">
                <button onclick="window.print()"
                        class="bg-blue-500 hover:bg-blue-600 text-white font-bold py-3 px-6 rounded transition duration-200">
                    <i class="fas fa-print ml-2"></i>
                    طباعة النتائج
                </button>

                <a href="{{ route('exams.create') }}"
                   class="bg-green-500 hover:bg-green-600 text-white font-bold py-3 px-6 rounded transition duration-200">
                    <i class="fas fa-plus ml-2"></i>
                    امتحان جديد
                </a>
            </div>
        </div>
    </div>
</div>

<style>
@media print {
    .no-print {
        display: none !important;
    }

    body {
        background: white !important;
    }

    .container {
        max-width: none !important;
        margin: 0 !important;
        padding: 20px !important;
    }
}
</style>

<script>
// إحصائيات بصرية
document.addEventListener('DOMContentLoaded', function() {
    // إنشاء رسم بياني بسيط للنتائج
    const score = {{ $score }};
    const correctAnswers = {{ $correctAnswers }};
    const totalQuestions = {{ $totalQuestions }};

    // إضافة تأثير حركي للأرقام
    animateNumber('score', 0, score, 2000);
    animateNumber('correct', 0, correctAnswers, 1500);
    animateNumber('total', 0, totalQuestions, 1000);
});

function animateNumber(elementId, start, end, duration) {
    const element = document.getElementById(elementId);
    if (!element) return;

    const startTime = performance.now();

    function updateNumber(currentTime) {
        const elapsed = currentTime - startTime;
        const progress = Math.min(elapsed / duration, 1);

        const current = Math.floor(start + (end - start) * progress);
        element.textContent = current + (elementId === 'score' ? '%' : '');

        if (progress < 1) {
            requestAnimationFrame(updateNumber);
        }
    }

    requestAnimationFrame(updateNumber);
}

// تنظيف localStorage بعد عرض النتائج
localStorage.removeItem('exam_{{ $exam->id }}_answers');
</script>
@endsection
