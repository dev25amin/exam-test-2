<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\Question;
use App\Models\Answer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ExamController extends Controller
{
    public function create()
    {
        $educationalLevels = [
            'المرحلة الابتدائية' => [
                'المستوى الأول ابتدائي',
                'المستوى الثاني ابتدائي',
                'المستوى الثالث ابتدائي',
                'المستوى الرابع ابتدائي',
                'المستوى الخامس ابتدائي',
                'المستوى السادس ابتدائي',
            ],
            'المرحلة الإعدادية' => [
                'المستوى الأول إعدادي',
                'المستوى الثاني إعدادي',
                'المستوى الثالث إعدادي',
            ],
            'المرحلة الثانوية' => [
                'المستوى الثانوي',
            ],
            'المرحلة الجامعية' => [
                'المستوى الجامعي',
            ]
        ];

        $subjects = [
            'اللغة العربية',
            'اللغة الإنجليزية',
            'اللغة الفرنسية',
            'الرياضيات',
            'العلوم',
            'الفيزياء',
            'الكيمياء',
            'التاريخ',
            'الجغرافيا',
            'الفلسفة',
            'الإسلاميات',
        ];

        return view('exams.create', compact('educationalLevels', 'subjects'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'educational_level' => 'required|string',
            'subject' => 'required|string',
            'question_count' => 'required|integer|min:1|max:20',
            'duration' => 'required|integer|min:5|max:120',
        ]);

        try {
            $examContent = $this->generateExamContent($request);

            // حفظ الامتحان في قاعدة البيانات
            $exam = Exam::create([
                'educational_level' => $request->educational_level,
                'subject' => $request->subject,
                'question_count' => $request->question_count,
                'duration' => $request->duration,
                'exam_content' => $examContent,
            ]);

            // حفظ الأسئلة والإجابات
            $this->saveQuestionsAndAnswers($exam, $examContent);

            return redirect()->route('exams.show', $exam->id)->with('success', 'تم إنشاء الامتحان بنجاح');

        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'فشل في إنشاء الامتحان: ' . $e->getMessage());
        }
    }

    private function generateExamContent(Request $request)
    {
        $prompt = $this->buildPrompt($request);
        $apiKey = env('GEMINI_API_KEY');

        if (!$apiKey) {
            Log::error('Gemini API key not found in .env file');
            return $this->generateFallbackContent($request);
        }

        Log::info('Starting exam generation with Gemini API');
        Log::info('Request details: ' . json_encode([
            'subject' => $request->subject,
            'level' => $request->educational_level,
            'questions' => $request->question_count
        ]));

        try {
            $response = Http::timeout(60)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                ])
                ->post("https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key={$apiKey}", [
                    'contents' => [
                        [
                            'parts' => [
                                [
                                    'text' => $prompt
                                ]
                            ]
                        ]
                    ],
                    'generationConfig' => [
                        'temperature' => 0.3,
                        'topK' => 32,
                        'topP' => 0.8,
                        'maxOutputTokens' => 4096,
                        'stopSequences' => []
                    ],
                    'safetySettings' => [
                        [
                            'category' => 'HARM_CATEGORY_HARASSMENT',
                            'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'
                        ],
                        [
                            'category' => 'HARM_CATEGORY_HATE_SPEECH',
                            'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'
                        ],
                        [
                            'category' => 'HARM_CATEGORY_SEXUALLY_EXPLICIT',
                            'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'
                        ],
                        [
                            'category' => 'HARM_CATEGORY_DANGEROUS_CONTENT',
                            'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'
                        ]
                    ]
                ]);

            Log::info('Gemini API response status: ' . $response->status());

            if ($response->successful()) {
                $responseData = $response->json();
                Log::info('Gemini API response structure: ' . json_encode(array_keys($responseData)));

                if (isset($responseData['candidates'][0]['content']['parts'][0]['text'])) {
                    $generatedContent = $responseData['candidates'][0]['content']['parts'][0]['text'];
                    Log::info('Generated content received: ' . substr($generatedContent, 0, 200) . '...');
                    return $this->parseGeneratedContent($generatedContent, $request);
                } else {
                    Log::error('No content in Gemini response', ['response' => $responseData]);
                    return $this->generateFallbackContent($request);
                }
            } else {
                Log::error('Gemini API request failed', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                return $this->generateFallbackContent($request);
            }

        } catch (\Exception $e) {
            Log::error('Gemini API exception: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return $this->generateFallbackContent($request);
        }
    }

    private function buildPrompt(Request $request)
    {
        return "أنشئ {$request->question_count} أسئلة في مادة {$request->subject} للمستوى {$request->educational_level}.

قواعد مهمة:
1. أسئلة نصية فقط - ممنوع الرسم أو الأشكال
2. أسئلة مناسبة للمستوى الدراسي تماماً
3. إجابات بسيطة وواضحة

أرجع فقط JSON بهذا التنسيق:
{\"questions\":[{\"question\":\"السؤال\",\"answer\":\"الإجابة\"}]}

مثال للمرحلة الابتدائية في العلوم:
{\"questions\":[{\"question\":\"ما اسم النجم الأقرب للأرض؟\",\"answer\":\"الشمس\"}]}

لا تضع شرح إضافي، فقط JSON.";
    }

    private function parseGeneratedContent($generatedContent, Request $request)
    {
        // تنظيف النص من أي محتوى إضافي
        $generatedContent = trim($generatedContent);

        // إزالة أي نص قبل أو بعد JSON
        $generatedContent = preg_replace('/^.*?(\{.*\}).*$/s', '$1', $generatedContent);

        // إزالة أي رموز markdown إذا وجدت
        $generatedContent = preg_replace('/```json\s*|\s*```/', '', $generatedContent);

        // محاولة تنظيف JSON إضافية
        $generatedContent = trim($generatedContent);

        $parsedContent = json_decode($generatedContent, true);

        if (json_last_error() === JSON_ERROR_NONE &&
            isset($parsedContent['questions']) &&
            is_array($parsedContent['questions']) &&
            count($parsedContent['questions']) > 0) {

            // التحقق من صحة بنية الأسئلة
            $validQuestions = [];
            foreach ($parsedContent['questions'] as $question) {
                if (isset($question['question']) && isset($question['answer']) &&
                    !empty(trim($question['question'])) && !empty(trim($question['answer']))) {
                    $validQuestions[] = $question;
                }
            }

            if (count($validQuestions) > 0) {
                $parsedContent['questions'] = $validQuestions;
                return json_encode($parsedContent, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            }
        }

        Log::error('Invalid JSON from Gemini', [
            'json_error' => json_last_error_msg(),
            'content' => $generatedContent
        ]);

        return $this->generateFallbackContent($request);
    }

    private function generateFallbackContent(Request $request)
    {
        // إعادة المحاولة مع Gemini API مرة أخرى بإعدادات مختلفة
        return $this->retryWithGemini($request) ?? $this->finalFallback($request);
    }

    private function retryWithGemini(Request $request)
    {
        $apiKey = env('GEMINI_API_KEY');

        if (!$apiKey) {
            Log::error('GEMINI_API_KEY not found in environment');
            return null;
        }

        // محاولة مع prompt مبسط جداً
        $simplePrompt = "أنشئ {$request->question_count} أسئلة في {$request->subject} للمستوى {$request->educational_level}. JSON فقط: {\"questions\":[{\"question\":\"سؤال\",\"answer\":\"إجابة\"}]}";

        $endpoints = [
            "https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent?key={$apiKey}",
            "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key={$apiKey}"
        ];

        foreach ($endpoints as $endpoint) {
            try {
                Log::info('Trying Gemini endpoint: ' . $endpoint);

                $response = Http::timeout(30)
                    ->withHeaders([
                        'Content-Type' => 'application/json',
                    ])
                    ->post($endpoint, [
                        'contents' => [
                            [
                                'parts' => [['text' => $simplePrompt]]
                            ]
                        ],
                        'generationConfig' => [
                            'temperature' => 0.1,
                            'maxOutputTokens' => 1024,
                        ]
                    ]);

                Log::info('Gemini response status: ' . $response->status());
                Log::info('Gemini response body: ' . $response->body());

                if ($response->successful()) {
                    $responseData = $response->json();
                    if (isset($responseData['candidates'][0]['content']['parts'][0]['text'])) {
                        $content = $responseData['candidates'][0]['content']['parts'][0]['text'];
                        Log::info('Generated content: ' . $content);
                        return $this->parseGeneratedContent($content, $request);
                    }
                } else {
                    Log::error('Gemini API error: ' . $response->body());
                }
            } catch (\Exception $e) {
                Log::error('Gemini API exception: ' . $e->getMessage());
                continue;
            }
        }

        return null;
    }

    private function finalFallback(Request $request)
    {
        // إنشاء أسئلة افتراضية بناءً على المادة والمستوى
        Log::info('Using final fallback for exam generation');

        $fallbackQuestions = $this->generateFallbackQuestions($request);

        if (!empty($fallbackQuestions)) {
            return json_encode(['questions' => $fallbackQuestions], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        }

        throw new \Exception('فشل في إنشاء الامتحان. تأكد من:
1. صحة مفتاح Gemini API في ملف .env
2. اتصالك بالإنترنت
3. عدم تجاوز حدود استخدام API');
    }

    private function generateFallbackQuestions(Request $request)
    {
        $subject = $request->subject;
        $level = $request->educational_level;
        $count = min($request->question_count, 5); // حد أقصى 5 أسئلة للـ fallback

        $questionTemplates = [
            'اللغة العربية' => [
                ['question' => 'ما هو جمع كلمة "كتاب"؟', 'answer' => 'كتب'],
                ['question' => 'اذكر أنواع الكلمة في اللغة العربية؟', 'answer' => 'اسم وفعل وحرف'],
                ['question' => 'ما هو ضد كلمة "كبير"؟', 'answer' => 'صغير'],
                ['question' => 'اذكر حروف الجر؟', 'answer' => 'من، إلى، عن، في، على'],
                ['question' => 'ما هو تعريف الفعل؟', 'answer' => 'كلمة تدل على حدث مقترن بزمن']
            ],
            'الرياضيات' => [
                ['question' => 'كم يساوي 5 + 3؟', 'answer' => '8'],
                ['question' => 'ما هو حاصل ضرب 4 × 6؟', 'answer' => '24'],
                ['question' => 'اذكر الأعداد الزوجية من 1 إلى 10؟', 'answer' => '2، 4، 6، 8، 10'],
                ['question' => 'ما هو جذر العدد 16؟', 'answer' => '4'],
                ['question' => 'كم عدد أضلاع المثلث؟', 'answer' => '3']
            ],
            'العلوم' => [
                ['question' => 'ما اسم النجم الأقرب للأرض؟', 'answer' => 'الشمس'],
                ['question' => 'كم عدد فصول السنة؟', 'answer' => '4'],
                ['question' => 'ما هو رمز الماء الكيميائي؟', 'answer' => 'H2O'],
                ['question' => 'اذكر الحواس الخمس؟', 'answer' => 'البصر، السمع، الشم، التذوق، اللمس'],
                ['question' => 'ما هو أكبر كوكب في المجموعة الشمسية؟', 'answer' => 'المشتري']
            ],
            'التاريخ' => [
                ['question' => 'في أي قارة يقع المغرب؟', 'answer' => 'أفريقيا'],
                ['question' => 'ما هي عاصمة المغرب؟', 'answer' => 'الرباط'],
                ['question' => 'اذكر إحدى المدن المغربية القديمة؟', 'answer' => 'فاس'],
                ['question' => 'ما هو البحر الذي يحد المغرب شمالاً؟', 'answer' => 'البحر الأبيض المتوسط'],
                ['question' => 'ما هو المحيط الذي يحد المغرب غرباً؟', 'answer' => 'المحيط الأطلسي']
            ],
            'الجغرافيا' => [
                ['question' => 'ما هي أكبر قارة في العالم؟', 'answer' => 'آسيا'],
                ['question' => 'كم عدد القارات؟', 'answer' => '7'],
                ['question' => 'ما هو أطول نهر في العالم؟', 'answer' => 'النيل'],
                ['question' => 'اذكر إحدى المحيطات؟', 'answer' => 'المحيط الأطلسي'],
                ['question' => 'ما هي أصغر قارة؟', 'answer' => 'أستراليا']
            ]
        ];

        // البحث عن أسئلة مناسبة للمادة
        $availableQuestions = [];
        foreach ($questionTemplates as $subjectName => $questions) {
            if (str_contains($subject, $subjectName) || str_contains($subjectName, $subject)) {
                $availableQuestions = $questions;
                break;
            }
        }

        // إذا لم نجد أسئلة مخصصة، استخدم أسئلة عامة
        if (empty($availableQuestions)) {
            $availableQuestions = [
                ['question' => 'اذكر شيئاً واحداً تعلمته في مادة ' . $subject, 'answer' => 'أي معلومة صحيحة عن المادة'],
                ['question' => 'ما أهمية دراسة ' . $subject . '؟', 'answer' => 'تساعد في فهم العالم من حولنا'],
                ['question' => 'اذكر مثالاً من مادة ' . $subject, 'answer' => 'أي مثال صحيح من المادة']
            ];
        }

        // اختيار عدد الأسئلة المطلوب
        $selectedQuestions = array_slice($availableQuestions, 0, $count);

        // إذا كان العدد المطلوب أكبر من المتاح، كرر الأسئلة مع تعديل بسيط
        while (count($selectedQuestions) < $count && count($availableQuestions) > 0) {
            $index = count($selectedQuestions) % count($availableQuestions);
            $question = $availableQuestions[$index];
            $question['question'] = 'سؤال إضافي: ' . $question['question'];
            $selectedQuestions[] = $question;
        }

        return $selectedQuestions;
    }

    private function saveQuestionsAndAnswers(Exam $exam, $examContent)
    {
        try {
            $content = json_decode($examContent, true);

            if (isset($content['questions']) && is_array($content['questions'])) {
                foreach ($content['questions'] as $questionData) {
                    if (isset($questionData['question']) && isset($questionData['answer'])) {
                        $question = Question::create([
                            'exam_id' => $exam->id,
                            'question_text' => trim($questionData['question']),
                        ]);

                        Answer::create([
                            'question_id' => $question->id,
                            'correct_answer' => trim($questionData['answer']),
                        ]);
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error('Error saving questions: ' . $e->getMessage());
        }
    }

    public function show(Exam $exam)
    {
        $exam->load('questions.answers');
        return view('exams.show', compact('exam'));
    }

    public function submit(Request $request, Exam $exam)
    {
        $request->validate([
            'answers' => 'required|array',
            'answers.*' => 'required|string|min:1',
        ]);

        if ($request->has('answers') && is_array($request->answers)) {
            foreach ($request->answers as $questionId => $studentAnswer) {
                $answer = Answer::where('question_id', $questionId)->first();
                if ($answer) {
                    $answer->update(['student_answer' => trim($studentAnswer)]);
                }
            }
        }

        return redirect()->route('exams.results', $exam->id)->with('success', 'تم تسليم الامتحان بنجاح');
    }

    public function results(Exam $exam)
    {
        $exam->load('questions.answers');

        $totalQuestions = $exam->questions->count();
        $correctAnswers = 0;

        foreach ($exam->questions as $question) {
            $answer = $question->answers->first();
            if ($answer && $answer->student_answer) {
                // تحسين مقارنة الإجابات لتكون أكثر مرونة
                $studentAnswer = $this->normalizeAnswer($answer->student_answer);
                $correctAnswer = $this->normalizeAnswer($answer->correct_answer);

                // مقارنة متقدمة للإجابات
                if ($this->compareAnswers($studentAnswer, $correctAnswer)) {
                    $correctAnswers++;
                }
            }
        }

        $score = $totalQuestions > 0 ? round(($correctAnswers / $totalQuestions) * 100, 2) : 0;

        return view('exams.results', compact('exam', 'score', 'correctAnswers', 'totalQuestions'));
    }

    /**
     * تطبيع الإجابة لجعل المقارنة أكثر مرونة
     */
    private function normalizeAnswer($answer)
    {
        // تحويل لأحرف صغيرة وإزالة المسافات الزائدة
        $normalized = strtolower(trim($answer));

        // إزالة علامات الترقيم
        $normalized = preg_replace('/[.,;:!?()"\'-]/', '', $normalized);

        // إزالة المسافات المتعددة
        $normalized = preg_replace('/\s+/', ' ', $normalized);

        // إزالة الكلمات الزائدة غير المهمة
        $stopWords = ['هو', 'هي', 'إن', 'أن', 'كان', 'كانت', 'يكون', 'تكون', 'في', 'من', 'إلى', 'عن', 'مع', 'على'];
        $words = explode(' ', $normalized);
        $filteredWords = array_filter($words, function($word) use ($stopWords) {
            return !in_array($word, $stopWords) && strlen($word) > 1;
        });

        return implode(' ', $filteredWords);
    }

    /**
     * مقارنة الإجابات بطريقة ذكية ومرنة
     */
    private function compareAnswers($studentAnswer, $correctAnswer)
    {
        // مقارنة مباشرة أولاً
        if ($studentAnswer === $correctAnswer) {
            return true;
        }

        // مقارنة الاحتواء في الاتجاهين
        if (str_contains($correctAnswer, $studentAnswer) || str_contains($studentAnswer, $correctAnswer)) {
            return true;
        }

        // مقارنة الكلمات المفتاحية
        $studentWords = explode(' ', $studentAnswer);
        $correctWords = explode(' ', $correctAnswer);

        $matchingWords = array_intersect($studentWords, $correctWords);
        $matchPercentage = count($matchingWords) / max(count($correctWords), 1);

        // إذا كانت نسبة التطابق أكثر من 60% اعتبرها صحيحة
        if ($matchPercentage >= 0.6) {
            return true;
        }

        // مقارنة التشابه في النص
        similar_text($studentAnswer, $correctAnswer, $similarity);

        // إذا كان التشابه أكثر من 70% اعتبرها صحيحة
        return $similarity >= 70;
    }

    public function index()
    {
        $exams = Exam::latest()->paginate(10);
        return view('exams.index', compact('exams'));
    }
}
