@extends('layouts.app')

@section('title', 'إنشاء امتحان جديد')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="max-w-2xl mx-auto">
        <div class="bg-white rounded-lg shadow-md p-6">
            <h1 class="text-2xl font-bold text-gray-800 mb-6 text-center">إنشاء امتحان جديد</h1>

            @if(session('error'))
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    {{ session('error') }}
                </div>
            @endif

            <form action="{{ route('exams.store') }}" method="POST" class="space-y-6">
                @csrf

                <!-- المرحلة التعليمية -->
                <div>
                    <label for="educational_level" class="block text-sm font-medium text-gray-700 mb-2">
                        المرحلة التعليمية
                    </label>
                    <select name="educational_level" id="educational_level"
                            class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                        <option value="">اختر المرحلة التعليمية</option>
                        @foreach($educationalLevels as $stage => $levels)
                            <optgroup label="{{ $stage }}">
                                @foreach($levels as $level)
                                    <option value="{{ $level }}" {{ old('educational_level') == $level ? 'selected' : '' }}>
                                        {{ $level }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    @error('educational_level')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- المادة الدراسية -->
                <div>
                    <label for="subject" class="block text-sm font-medium text-gray-700 mb-2">
                        المادة الدراسية
                    </label>
                    <select name="subject" id="subject"
                            class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                        <option value="">اختر المادة الدراسية</option>
                        @foreach($subjects as $subject)
                            <option value="{{ $subject }}" {{ old('subject') == $subject ? 'selected' : '' }}>
                                {{ $subject }}
                            </option>
                        @endforeach
                    </select>
                    @error('subject')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- عدد الأسئلة -->
                <div>
                    <label for="question_count" class="block text-sm font-medium text-gray-700 mb-2">
                        عدد الأسئلة
                    </label>
                    <input type="number" name="question_count" id="question_count"
                           min="1" max="20" value="{{ old('question_count', 5) }}"
                           class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                    <p class="text-sm text-gray-500 mt-1">من 1 إلى 20 سؤال</p>
                    @error('question_count')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- مدة الامتحان -->
                <div>
                    <label for="duration" class="block text-sm font-medium text-gray-700 mb-2">
                        مدة الامتحان (بالدقائق)
                    </label>
                    <input type="number" name="duration" id="duration"
                           min="5" max="120" value="{{ old('duration', 30) }}"
                           class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                    <p class="text-sm text-gray-500 mt-1">من 5 إلى 120 دقيقة</p>
                    @error('duration')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- أزرار التحكم -->
                <div class="flex justify-between pt-4">
                    <a href="{{ route('exams.index') }}"
                       class="bg-gray-500 hover:bg-gray-600 text-white font-bold py-2 px-4 rounded transition duration-200">
                        إلغاء
                    </a>
                    <button type="submit"
                            class="bg-blue-500 hover:bg-blue-600 text-white font-bold py-2 px-6 rounded transition duration-200">
                        إنشاء الامتحان
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// إضافة تأثير تحميل عند الإرسال
document.querySelector('form').addEventListener('submit', function() {
    const button = this.querySelector('button[type="submit"]');
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري إنشاء الامتحان...';
    button.disabled = true;
});
</script>
@endsection
