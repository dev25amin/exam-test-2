@extends('layouts.app')

@section('title', 'قائمة الامتحانات')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="max-w-6xl mx-auto">
        <!-- العنوان والأزرار -->
        <div class="flex justify-between items-center mb-8">
            <h1 class="text-3xl font-bold text-gray-800">قائمة الامتحانات</h1>
            <a href="{{ route('exams.create') }}"
               class="bg-blue-500 hover:bg-blue-600 text-white font-bold py-3 px-6 rounded-lg transition duration-200 shadow-md">
                <i class="fas fa-plus ml-2"></i>
                إنشاء امتحان جديد
            </a>
        </div>

        @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                <i class="fas fa-check-circle ml-2"></i>
                {{ session('success') }}
            </div>
        @endif

        @if($exams->count() > 0)
            <!-- إحصائيات سريعة -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <div class="bg-white rounded-lg shadow-md p-6 text-center">
                    <div class="text-3xl font-bold text-blue-600 mb-2">{{ $exams->total() }}</div>
                    <p class="text-gray-600">إجمالي الامتحانات</p>
                </div>

                <div class="bg-white rounded-lg shadow-md p-6 text-center">
                    <div class="text-3xl font-bold text-green-600 mb-2">
                        {{ $exams->where('created_at', '>=', now()->startOfWeek())->count() }}
                    </div>
                    <p class="text-gray-600">هذا الأسبوع</p>
                </div>

                <div class="bg-white rounded-lg shadow-md p-6 text-center">
                    <div class="text-3xl font-bold text-purple-600 mb-2">
                        {{ $exams->groupBy('subject')->count() }}
                    </div>
                    <p class="text-gray-600">المواد المختلفة</p>
                </div>

                <div class="bg-white rounded-lg shadow-md p-6 text-center">
                    <div class="text-3xl font-bold text-orange-600 mb-2">
                        {{ $exams->groupBy('educational_level')->count() }}
                    </div>
                    <p class="text-gray-600">المستويات التعليمية</p>
                </div>
            </div>

            <!-- فلترة وبحث -->
            <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                <form method="GET" action="{{ route('exams.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">البحث</label>
                        <input type="text" name="search" value="{{ request('search') }}"
                               placeholder="ابحث في المادة أو المستوى..."
                               class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">المادة</label>
                        <select name="subject" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">جميع المواد</option>
                            @foreach($exams->pluck('subject')->unique() as $subject)
                                <option value="{{ $subject }}" {{ request('subject') == $subject ? 'selected' : '' }}>
                                    {{ $subject }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">المستوى</label>
                        <select name="level" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">جميع المستويات</option>
                            @foreach($exams->pluck('educational_level')->unique() as $level)
                                <option value="{{ $level }}" {{ request('level') == $level ? 'selected' : '' }}>
                                    {{ $level }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-end">
                        <button type="submit" class="w-full bg-gray-500 hover:bg-gray-600 text-white font-bold py-2 px-4 rounded transition duration-200">
                            <i class="fas fa-search ml-2"></i>
                            بحث
                        </button>
                    </div>
                </form>
            </div>

            <!-- قائمة الامتحانات -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($exams as $exam)
                    <div class="bg-white rounded-lg shadow-md hover:shadow-lg transition duration-300 overflow-hidden">
                        <!-- رأس البطاقة -->
                        <div class="bg-gradient-to-r from-blue-500 to-purple-600 text-white p-4">
                            <h3 class="text-lg font-bold truncate">{{ $exam->subject }}</h3>
                            <p class="text-blue-100 text-sm">{{ $exam->educational_level }}</p>
                        </div>

                        <!-- محتوى البطاقة -->
                        <div class="p-6">
                            <div class="grid grid-cols-2 gap-4 text-sm text-gray-600 mb-4">
                                <div class="flex items-center">
                                    <i class="fas fa-question-circle text-blue-500 ml-2"></i>
                                    <span>{{ $exam->question_count }} سؤال</span>
                                </div>
                                <div class="flex items-center">
                                    <i class="fas fa-clock text-green-500 ml-2"></i>
                                    <span>{{ $exam->duration }} دقيقة</span>
                                </div>
                                <div class="flex items-center col-span-2">
                                    <i class="fas fa-calendar text-gray-500 ml-2"></i>
                                    <span>{{ $exam->created_at->format('Y-m-d H:i') }}</span>
                                </div>
                            </div>

                            <!-- معاينة المحتوى -->
                            @if($exam->questions->count() > 0)
                                <div class="bg-gray-50 rounded p-3 mb-4">
                                    <p class="text-xs text-gray-600 mb-1">مثال على الأسئلة:</p>
                                    <p class="text-sm text-gray-800 truncate">
                                        {{ Str::limit($exam->questions->first()->question_text, 60) }}
                                    </p>
                                </div>
                            @endif
                        </div>

                        <!-- أزرار التحكم -->
                        <div class="bg-gray-50 px-6 py-4 border-t">
                            <div class="flex justify-between">
                                <a href="{{ route('exams.show', $exam->id) }}"
                                   class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded text-sm transition duration-200">
                                    <i class="fas fa-play ml-1"></i>
                                    بدء الامتحان
                                </a>

                                <div class="flex space-x-2">
                                    @if($exam->questions->first() && $exam->questions->first()->answers->first() && $exam->questions->first()->answers->first()->student_answer)
                                        <a href="{{ route('exams.results', $exam->id) }}"
                                           class="bg-green-500 hover:bg-green-600 text-white px-3 py-2 rounded text-sm transition duration-200">
                                            <i class="fas fa-chart-bar"></i>
                                        </a>
                                    @endif

                                    <button onclick="deleteExam({{ $exam->id }})"
                                            class="bg-red-500 hover:bg-red-600 text-white px-3 py-2 rounded text-sm transition duration-200">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- صفحات التنقل -->
            <div class="mt-8">
                {{ $exams->appends(request()->query())->links() }}
            </div>

        @else
            <!-- لا توجد امتحانات -->
            <div class="bg-white rounded-lg shadow-md p-12 text-center">
                <div class="mb-6">
                    <i class="fas fa-clipboard-list text-gray-300 text-6xl mb-4"></i>
                    <h3 class="text-xl font-semibold text-gray-600 mb-2">لا توجد امتحانات بعد</h3>
                    <p class="text-gray-500">ابدأ بإنشاء أول امتحان لك</p>
                </div>

                <a href="{{ route('exams.create') }}"
                   class="inline-block bg-blue-500 hover:bg-blue-600 text-white font-bold py-3 px-8 rounded-lg transition duration-200 shadow-md">
                    <i class="fas fa-plus ml-2"></i>
                    إنشاء امتحان جديد
                </a>
            </div>
        @endif
    </div>
</div>

<!-- نموذج تأكيد الحذف -->
<div id="deleteModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3 text-center">
            <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100 mb-4">
                <i class="fas fa-exclamation-triangle text-red-600"></i>
            </div>
            <h3 class="text-lg font-medium text-gray-900 mb-2">تأكيد الحذف</h3>
            <p class="text-sm text-gray-500 mb-4">هل أنت متأكد من حذف هذا الامتحان؟ هذا الإجراء لا يمكن التراجع عنه.</p>
            <div class="flex justify-center space-x-4">
                <button onclick="closeDeleteModal()"
                        class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-4 rounded">
                    إلغاء
                </button>
                <form id="deleteForm" method="POST" style="display: inline;">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="bg-red-500 hover:bg-red-600 text-white font-bold py-2 px-4 rounded">
                        حذف
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function deleteExam(examId) {
    document.getElementById('deleteForm').action = `/exams/${examId}`;
    document.getElementById('deleteModal').classList.remove('hidden');
}

function closeDeleteModal() {
    document.getElementById('deleteModal').classList.add('hidden');
}

// إغلاق المودال عند النقر خارجه
document.getElementById('deleteModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeDeleteModal();
    }
});

// تأثيرات تفاعلية للبطاقات
document.addEventListener('DOMContentLoaded', function() {
    const cards = document.querySelectorAll('.bg-white.rounded-lg.shadow-md');

    cards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.classList.add('transform', 'scale-105');
        });

        card.addEventListener('mouseleave', function() {
            this.classList.remove('transform', 'scale-105');
        });
    });
});
</script>
@endsection
