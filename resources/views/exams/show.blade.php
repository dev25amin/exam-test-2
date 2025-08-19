@extends('layouts.app')

@section('title', 'الامتحان')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="max-w-4xl mx-auto">
        <!-- معلومات الامتحان -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <div class="flex justify-between items-center mb-4">
                <h1 class="text-2xl font-bold text-gray-800">امتحان {{ $exam->subject }}</h1>
                <div class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm">
                    {{ $exam->educational_level }}
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm text-gray-600">
                <div class="flex items-center">
                    <i class="fas fa-clock ml-2"></i>
                    <span>المدة: {{ $exam->duration }} دقيقة</span>
                </div>
                <div class="flex items-center">
                    <i class="fas fa-question-circle ml-2"></i>
                    <span>عدد الأسئلة: {{ $exam->questions->count() }}</span>
                </div>
                <div class="flex items-center">
                    <i class="fas fa-calendar ml-2"></i>
                    <span>تاريخ الإنشاء: {{ $exam->created_at->format('Y-m-d') }}</span>
                </div>
            </div>
        </div>

        <!-- عداد الوقت -->
        <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
            <div class="flex items-center justify-center">
                <i class="fas fa-clock text-red-500 ml-2"></i>
                <span class="text-lg font-semibold text-red-700">الوقت المتبقي: </span>
                <span id="timer" class="text-xl font-bold text-red-600 mr-2">{{ $exam->duration }}:00</span>
            </div>
        </div>

        <!-- تعليمات الامتحان -->
        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
            <h3 class="font-semibold text-yellow-800 mb-2">تعليمات الامتحان:</h3>
            <ul class="text-sm text-yellow-700 space-y-1">
                <li>• اقرأ كل سؤال بعناية قبل الإجابة</li>
                <li>• أجب على جميع الأسئلة</li>
                <li>• يمكنك مراجعة إجاباتك قبل التسليم</li>
                <li>• سيتم تسليم الامتحان تلقائياً عند انتهاء الوقت</li>
            </ul>
        </div>

        <!-- نموذج الامتحان -->
        <form action="{{ route('exams.submit', $exam->id) }}" method="POST" id="examForm">
            @csrf

            <div class="space-y-6">
                @foreach($exam->questions as $index => $question)
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <div class="mb-4">
                            <h3 class="text-lg font-semibold text-gray-800 mb-3">
                                السؤال {{ $index + 1 }}:
                            </h3>
                            <p class="text-gray-700 leading-relaxed">{{ $question->question_text }}</p>
                        </div>

                        <div>
                            <label for="answer_{{ $question->id }}" class="block text-sm font-medium text-gray-700 mb-2">
                                إجابتك:
                            </label>
                            <textarea name="answers[{{ $question->id }}]"
                                      id="answer_{{ $question->id }}"
                                      rows="4"
                                      class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none"
                                      placeholder="اكتب إجابتك هنا..."
                                      required></textarea>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- أزرار التحكم -->
            <div class="flex justify-between mt-8">
                <a href="{{ route('exams.index') }}"
                   class="bg-gray-500 hover:bg-gray-600 text-white font-bold py-3 px-6 rounded transition duration-200">
                    العودة للقائمة
                </a>

                <button type="submit"
                        class="bg-green-500 hover:bg-green-600 text-white font-bold py-3 px-6 rounded transition duration-200">
                    <i class="fas fa-paper-plane ml-2"></i>
                    تسليم الامتحان
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// عداد الوقت
let timeLeft = {{ $exam->duration * 60 }}; // تحويل إلى ثواني
const timer = document.getElementById('timer');
const form = document.getElementById('examForm');

function updateTimer() {
    const minutes = Math.floor(timeLeft / 60);
    const seconds = timeLeft % 60;

    timer.textContent = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;

    // تغيير لون العداد عند اقتراب انتهاء الوقت
    if (timeLeft <= 300) { // 5 دقائق أو أقل
        timer.className = 'text-xl font-bold text-red-600 mr-2 animate-pulse';
    }

    if (timeLeft <= 0) {
        // انتهى الوقت - تسليم تلقائي
        alert('انتهى وقت الامتحان. سيتم تسليم الامتحان تلقائياً.');
        form.submit();
        return;
    }

    timeLeft--;
}

// تشغيل العداد كل ثانية
const timerInterval = setInterval(updateTimer, 1000);

// تأكيد قبل مغادرة الصفحة
window.addEventListener('beforeunload', function(e) {
    if (timeLeft > 0) {
        e.preventDefault();
        e.returnValue = 'هل أنت متأكد من مغادرة الامتحان؟ ستفقد إجاباتك.';
    }
});

// تأكيد قبل تسليم الامتحان
form.addEventListener('submit', function(e) {
    const confirmed = confirm('هل أنت متأكد من تسليم الامتحان؟ لن تتمكن من تعديل إجاباتك بعد التسليم.');
    if (confirmed) {
        clearInterval(timerInterval);
        // تعطيل زر التسليم لمنع الإرسال المتكرر
        const submitBtn = this.querySelector('button[type="submit"]');
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin ml-2"></i>جاري التسليم...';
        submitBtn.disabled = true;
    } else {
        e.preventDefault();
    }
});

// حفظ الإجابات محلياً كل 30 ثانية
setInterval(function() {
    const formData = new FormData(form);
    const answers = {};

    for (let [key, value] of formData.entries()) {
        if (key.startsWith('answers[')) {
            answers[key] = value;
        }
    }

    localStorage.setItem('exam_{{ $exam->id }}_answers', JSON.stringify(answers));
}, 30000);

// استرجاع الإجابات المحفوظة عند تحميل الصفحة
window.addEventListener('load', function() {
    const savedAnswers = localStorage.getItem('exam_{{ $exam->id }}_answers');
    if (savedAnswers) {
        const answers = JSON.parse(savedAnswers);
        for (let [key, value] of Object.entries(answers)) {
            const input = document.querySelector(`textarea[name="${key}"]`);
            if (input && !input.value) {
                input.value = value;
            }
        }
    }
});
</script>
@endsection
