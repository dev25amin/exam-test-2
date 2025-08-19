<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Question;
use App\Models\Answer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class ExamApiController extends Controller
{
    /**
     * Get all exams with pagination
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->get('per_page', 10);
            $exams = Exam::latest()->paginate($perPage);

            return response()->json([
                'status' => 'success',
                'data' => $exams,
                'message' => 'تم جلب الامتحانات بنجاح'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'فشل في جلب الامتحانات',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get exam configuration data
     */
    public function getExamConfig(): JsonResponse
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

        return response()->json([
            'status' => 'success',
            'data' => [
                'educational_levels' => $educationalLevels,
                'subjects' => $subjects,
                'question_count_range' => [
                    'min' => 1,
                    'max' => 20
                ],
                'duration_range' => [
                    'min' => 5,
                    'max' => 120
                ]
            ],
            'message' => 'تم جلب إعدادات الامتحان بنجاح'
        ]);
    }

    /**
     * Create a new exam
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'educational_level' => 'required|string',
                'subject' => 'required|string',
                'question_count' => 'required|integer|min:1|max:20',
                'duration' => 'required|integer|min:5|max:120',
            ]);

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

            // إرجاع الامتحان مع الأسئلة
            $exam->load('questions.answers');

            return response()->json([
                'status' => 'success',
                'data' => $exam,
                'message' => 'تم إنشاء الامتحان بنجاح'
            ], 201);

        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'بيانات غير صحيحة',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'فشل في إنشاء الامتحان',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get a specific exam with questions
     */
    public function show(Exam $exam): JsonResponse
    {
        try {
            $exam->load('questions.answers');

            return response()->json([
                'status' => 'success',
                'data' => $exam,
                'message' => 'تم جلب الامتحان بنجاح'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'فشل في جلب الامتحان',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Submit exam answers
     */
public function submit(Request $request, Exam $exam)
{
    try {
        $request->validate([
            'answers' => 'required|array',
            'answers.*' => 'required|string|min:1',
        ]);

        \Log::info('Received answers:', $request->all()); // تسجيل البيانات الواردة

        if ($request->has('answers') && is_array($request->answers)) {
            foreach ($request->answers as $questionId => $studentAnswer) {
                $question = Question::where('exam_id', $exam->id)
                    ->where('id', $questionId)
                    ->first();

                if ($question) {
                    $answer = Answer::updateOrCreate(
                        ['question_id' => $question->id],
                        ['student_answer' => trim($studentAnswer)]
                    );

                    \Log::info("Saved answer for question {$questionId}: {$studentAnswer}");
                }
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => 'تم تسليم الامتحان بنجاح',
            'data' => [
                'exam_id' => $exam->id,
                'submitted_at' => now()
            ]
        ]);

    } catch (ValidationException $e) {
        \Log::error('Validation error:', $e->errors());
        return response()->json([
            'status' => 'error',
            'message' => 'بيانات غير صحيحة',
            'errors' => $e->errors()
        ], 422);
    } catch (\Exception $e) {
        \Log::error('Submission error:', ['error' => $e->getMessage()]);
        return response()->json([
            'status' => 'error',
            'message' => 'فشل في تسليم الامتحان',
            'error' => $e->getMessage()
        ], 500);
    }
}

    /**
     * Get exam results
     */
    public function results(Exam $exam): JsonResponse
    {
        try {
            $exam->load('questions.answers');

            $totalQuestions = $exam->questions->count();
            $correctAnswers = 0;
            $questionResults = [];

            foreach ($exam->questions as $question) {
                $answer = $question->answers->first();
                $isCorrect = false;

                if ($answer && $answer->student_answer) {
                    // مقارنة بسيطة للإجابات
                    $studentAnswer = strtolower(trim($answer->student_answer));
                    $correctAnswer = strtolower(trim($answer->correct_answer));

                    if ($studentAnswer === $correctAnswer ||
                        str_contains($correctAnswer, $studentAnswer) ||
                        str_contains($studentAnswer, $correctAnswer)) {
                        $correctAnswers++;
                        $isCorrect = true;
                    }
                }

                $questionResults[] = [
                    'question_id' => $question->id,
                    'question_text' => $question->question_text,
                    'student_answer' => $answer->student_answer ?? null,
                    'correct_answer' => $answer->correct_answer,
                    'is_correct' => $isCorrect
                ];
            }

            $score = $totalQuestions > 0 ? round(($correctAnswers / $totalQuestions) * 100, 2) : 0;

            return response()->json([
                'status' => 'success',
                'data' => [
                    'exam' => [
                        'id' => $exam->id,
                        'subject' => $exam->subject,
                        'educational_level' => $exam->educational_level,
                        'duration' => $exam->duration
                    ],
                    'results' => [
                        'score' => $score,
                        'correct_answers' => $correctAnswers,
                        'total_questions' => $totalQuestions,
                        'percentage' => $score
                    ],
                    'question_results' => $questionResults
                ],
                'message' => 'تم جلب نتائج الامتحان بنجاح'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'فشل في جلب نتائج الامتحان',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete an exam
     */
    public function destroy(Exam $exam): JsonResponse
    {
        try {
            // حذف الأسئلة والإجابات المرتبطة
            foreach ($exam->questions as $question) {
                $question->answers()->delete();
            }
            $exam->questions()->delete();

            // حذف الامتحان
            $exam->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'تم حذف الامتحان بنجاح'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'فشل في حذف الامتحان',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate exam content using Gemini API
     */
    private function generateExamContent(Request $request)
    {
        $prompt = $this->buildPrompt($request);
        $apiKey = env('GEMINI_API_KEY');

        if (!$apiKey) {
            Log::error('Gemini API key not found');
            return $this->generateFallbackContent($request);
        }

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

            if ($response->successful()) {
                $responseData = $response->json();

                if (isset($responseData['candidates'][0]['content']['parts'][0]['text'])) {
                    $generatedContent = $responseData['candidates'][0]['content']['parts'][0]['text'];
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
        return "أنت مدرس خبير في {$request->subject}. أنشئ امتحاناً تفصيلياً في مادة {$request->subject} للمستوى {$request->educational_level} يتكون من {$request->question_count} أسئلة.

المتطلبات:
1. كل سؤال يجب أن يكون واضحاً ومباشراً ومناسباً للمستوى الدراسي
2. الأسئلة يجب أن تغطي جوانب مختلفة من المنهج
3. الإجابات يجب أن تكون دقيقة وشاملة
4. استخدم اللغة العربية الفصحى

قدم النتائج بتنسيق JSON صحيح فقط بدون أي نص إضافي أو تفسير، بالشكل التالي:

{
    \"questions\": [
        {
            \"question\": \"نص السؤال الأول هنا\",
            \"answer\": \"الإجابة الصحيحة المفصلة هنا\"
        },
        {
            \"question\": \"نص السؤال الثاني هنا\",
            \"answer\": \"الإجابة الصحيحة المفصلة هنا\"
        }
    ]
}

تأكد من أن الـ JSON صحيح ومكتمل.";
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
            return null;
        }

        // محاولة مع prompt مبسط
        $simplePrompt = "أنشئ {$request->question_count} أسئلة في {$request->subject} للمستوى {$request->educational_level}.

الرد يجب أن يكون JSON فقط:
{\"questions\":[{\"question\":\"سؤال\",\"answer\":\"إجابة\"}]}";

        try {
            $response = Http::timeout(45)
                ->post("https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent?key={$apiKey}", [
                    'contents' => [
                        [
                            'parts' => [['text' => $simplePrompt]]
                        ]
                    ],
                    'generationConfig' => [
                        'temperature' => 0.1,
                        'maxOutputTokens' => 2048,
                    ]
                ]);

            if ($response->successful()) {
                $responseData = $response->json();
                if (isset($responseData['candidates'][0]['content']['parts'][0]['text'])) {
                    $content = $responseData['candidates'][0]['content']['parts'][0]['text'];
                    return $this->parseGeneratedContent($content, $request);
                }
            }
        } catch (\Exception $e) {
            Log::error('Retry with Gemini failed: ' . $e->getMessage());
        }

        return null;
    }

    private function finalFallback(Request $request)
    {
        // إذا فشل Gemini تماماً، ارجع خطأ واضح
        throw new \Exception('لا يمكن الاتصال بـ Gemini API لإنشاء الامتحان. الرجاء المحاولة مرة أخرى لاحقاً.');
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
}
