<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'نظام الامتحانات الذكي')</title>

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Google Fonts - Arabic -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap" rel="stylesheet">

    <style>
        * {
            font-family: 'Cairo', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

        .glass-effect {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .card-hover {
            transition: all 0.3s ease;
        }

        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }

        .btn-primary {
            background: linear-gradient(45deg, #667eea, #764ba2);
            border: none;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        }

        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .fade-in {
            animation: fadeIn 0.5s ease-in;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .pulse-animation {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }

        /* تخصيص Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb {
            background: linear-gradient(45deg, #667eea, #764ba2);
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(45deg, #5a67d8, #6b46c1);
        }

        /* تحسين النصوص العربية */
        .arabic-text {
            line-height: 1.8;
            word-spacing: 2px;
        }

        /* تأثيرات الأزرار */
        .btn-animate {
            position: relative;
            overflow: hidden;
        }

        .btn-animate::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }

        .btn-animate:hover::before {
            left: 100%;
        }
    </style>

    @stack('styles')
</head>
<body class="bg-gray-100">
    <!-- شريط التنقل العلوي -->
    <nav class="glass-effect shadow-lg sticky top-0 z-40">
        <div class="container mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <!-- الشعار -->
                <div class="flex items-center space-x-4">
                    <a href="{{ route('exams.index') }}" class="flex items-center text-white hover:text-blue-200 transition duration-200">
                        <i class="fas fa-graduation-cap text-2xl ml-3"></i>
                        <span class="text-xl font-bold">نظام الامتحانات الذكي</span>
                    </a>
                </div>

                <!-- روابط التنقل -->
                <div class="hidden md:flex items-center space-x-6">
                    <a href="{{ route('exams.index') }}"
                       class="text-white hover:text-blue-200 transition duration-200 flex items-center {{ request()->routeIs('exams.index') ? 'text-blue-200 font-semibold' : '' }}">
                        <i class="fas fa-home ml-2"></i>
                        الرئيسية
                    </a>

                    <a href="{{ route('exams.create') }}"
                       class="text-white hover:text-blue-200 transition duration-200 flex items-center {{ request()->routeIs('exams.create') ? 'text-blue-200 font-semibold' : '' }}">
                        <i class="fas fa-plus ml-2"></i>
                        امتحان جديد
                    </a>

                    <div class="text-white">
                        <i class="fas fa-user ml-2"></i>
                        الضيف
                    </div>
                </div>

                <!-- قائمة الجوال -->
                <div class="md:hidden">
                    <button id="mobile-menu-btn" class="text-white hover:text-blue-200">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                </div>
            </div>

            <!-- قائمة الجوال المخفية -->
            <div id="mobile-menu" class="hidden md:hidden pb-4">
                <div class="flex flex-col space-y-3">
                    <a href="{{ route('exams.index') }}" class="text-white hover:text-blue-200 transition duration-200 py-2">
                        <i class="fas fa-home ml-2"></i>
                        الرئيسية
                    </a>
                    <a href="{{ route('exams.create') }}" class="text-white hover:text-blue-200 transition duration-200 py-2">
                        <i class="fas fa-plus ml-2"></i>
                        امتحان جديد
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- المحتوى الرئيسي -->
    <main class="min-h-screen py-6">
        @yield('content')
    </main>

    <!-- الفوتر -->
    <footer class="glass-effect text-white py-8 mt-12">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <!-- معلومات النظام -->
                <div class="text-center md:text-right">
                    <h3 class="text-lg font-semibold mb-4">نظام الامتحانات الذكي</h3>
                    <p class="text-sm text-gray-200 leading-relaxed">
                        نظام متطور لإنشاء وإدارة الامتحانات التعليمية باستخدام الذكاء الاصطناعي لضمان جودة الأسئلة ومناسبتها للمستوى الدراسي.
                    </p>
                </div>

                <!-- روابط سريعة -->
                <div class="text-center">
                    <h3 class="text-lg font-semibold mb-4">روابط سريعة</h3>
                    <ul class="space-y-2 text-sm">
                        <li><a href="{{ route('exams.index') }}" class="text-gray-200 hover:text-white transition duration-200">قائمة الامتحانات</a></li>
                        <li><a href="{{ route('exams.create') }}" class="text-gray-200 hover:text-white transition duration-200">إنشاء امتحان</a></li>
                        <li><a href="#" class="text-gray-200 hover:text-white transition duration-200">الإحصائيات</a></li>
                        <li><a href="#" class="text-gray-200 hover:text-white transition duration-200">المساعدة</a></li>
                    </ul>
                </div>

                <!-- معلومات التواصل -->
                <div class="text-center md:text-left">
                    <h3 class="text-lg font-semibold mb-4">تواصل معنا</h3>
                    <div class="space-y-2 text-sm text-gray-200">
                        <div class="flex items-center justify-center md:justify-start">
                            <i class="fas fa-envelope ml-2"></i>
                            <span>info@exam-system.com</span>
                        </div>
                        <div class="flex items-center justify-center md:justify-start">
                            <i class="fas fa-phone ml-2"></i>
                            <span>+212 123 456 789</span>
                        </div>
                        <div class="flex justify-center md:justify-start space-x-4 mt-4">
                            <a href="#" class="text-gray-200 hover:text-white transition duration-200">
                                <i class="fab fa-facebook text-lg"></i>
                            </a>
                            <a href="#" class="text-gray-200 hover:text-white transition duration-200">
                                <i class="fab fa-twitter text-lg"></i>
                            </a>
                            <a href="#" class="text-gray-200 hover:text-white transition duration-200">
                                <i class="fab fa-linkedin text-lg"></i>
                            </a>
                        </di
