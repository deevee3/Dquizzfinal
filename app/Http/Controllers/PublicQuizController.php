<?php

namespace App\Http\Controllers;

use App\Models\AnswerOption;
use App\Models\Lead;
use App\Models\Quiz;
use App\Models\QuizView;
use App\Models\Submission;
use App\Models\SubmissionAnswer;
use App\Services\CampaignSubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

class PublicQuizController extends Controller
{
    /**
     * Display the quiz for taking.
     */
    public function show(string $slug)
    {
        $quiz = Quiz::where('slug', $slug)
            ->published()
            ->with(['questions.answerOptions'])
            ->firstOrFail();

        // Track view
        QuizView::create([
            'quiz_id' => $quiz->id,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'referrer' => request()->header('referer'),
            'viewed_at' => now(),
        ]);

        $alreadyCompleted = request()->cookie('quiz_completed_' . $quiz->id);

        return Inertia::render('public/quiz', [
            'quiz' => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'slug' => $quiz->slug,
                'description' => $quiz->description,
                'type' => $quiz->type,
                'lead_capture_mode' => $quiz->lead_capture_mode,
                'brand_settings' => $quiz->brand_settings,
                'cta_settings' => $quiz->cta_settings,
                'questions' => $quiz->questions->map(fn ($q) => [
                    'id' => $q->id,
                    'type' => $q->type,
                    'question_text' => $q->question_text,
                    'help_text' => $q->help_text,
                    'order' => $q->order,
                    'required' => $q->required,
                    'answer_options' => $q->answerOptions->map(fn ($a) => [
                        'id' => $a->id,
                        'label' => $a->label,
                        'value' => $a->value,
                        'order' => $a->order,
                    ]),
                ]),
            ],
            'already_completed' => (bool) $alreadyCompleted,
        ]);
    }

    /**
     * Submit quiz answers.
     */
    public function submit(Request $request, string $slug)
    {
        $quiz = Quiz::where('slug', $slug)
            ->published()
            ->with(['questions.answerOptions', 'resultOutcomes'])
            ->firstOrFail();

        // Honeypot check
        if ($request->filled('website')) {
            abort(422, 'Spam detected.');
        }

        // Check if already completed
        if ($request->cookie('quiz_completed_' . $quiz->id)) {
            return redirect()->back()->withErrors(['message' => 'You have already completed this quiz.']);
        }

        $validated = $request->validate([
            'answers' => 'required|array',
            'answers.*.question_id' => 'required|integer|exists:questions,id',
            'answers.*.answer_option_ids' => 'nullable|array',
            'answers.*.answer_option_ids.*' => 'integer|exists:answer_options,id',
            'answers.*.answer_value' => 'nullable|string',
            'lead.email' => $quiz->lead_capture_mode === 'required' ? 'required|email' : 'nullable|email',
            'lead.first_name' => 'nullable|string|max:255',
            'lead.last_name' => 'nullable|string|max:255',
            'lead.phone' => 'nullable|string|max:50',
        ]);

        $visitorId = $request->cookie('visitor_id') ?? (string) Str::uuid();

        return DB::transaction(function () use ($quiz, $validated, $request, $visitorId) {
            // Create lead if provided
            $lead = null;
            if (!empty($validated['lead']['email'])) {
                $lead = Lead::updateOrCreate(
                    [
                        'quiz_id' => $quiz->id,
                        'email' => $validated['lead']['email'],
                    ],
                    [
                        'visitor_id' => $visitorId,
                        'first_name' => $validated['lead']['first_name'] ?? null,
                        'last_name' => $validated['lead']['last_name'] ?? null,
                        'phone' => $validated['lead']['phone'] ?? null,
                    ]
                );

                // Auto-subscribe to campaigns triggered by this quiz
                $subscriptionService = new CampaignSubscriptionService();
                $subscriptionService->subscribeFromQuiz($quiz, $lead);
            }

            // Calculate scores
            $totalScore = 0;
            $dimensionScores = [];

            foreach ($validated['answers'] as $answerData) {
                $question = $quiz->questions->find($answerData['question_id']);
                if (!$question) continue;

                $answerScore = 0;
                
                // Score based on question type
                if ($question->type === 'scale') {
                    // For scale questions, use the answer_value directly as the score
                    $answerScore = (int) ($answerData['answer_value'] ?? 0);
                } elseif (!empty($answerData['answer_option_ids'])) {
                    // For choice questions, sum the score_value of selected options
                    $selectedOptions = AnswerOption::whereIn('id', $answerData['answer_option_ids'])->get();
                    $answerScore = $selectedOptions->sum('score_value');
                }
                // open_text questions don't contribute to score

                $totalScore += $answerScore;

                // Track dimension scores
                if ($question->scoring_dimension) {
                    $dimensionScores[$question->scoring_dimension] = 
                        ($dimensionScores[$question->scoring_dimension] ?? 0) + $answerScore;
                }
            }

            // Determine result outcome
            $resultOutcome = $quiz->resultOutcomes
                ->filter(function ($outcome) use ($totalScore) {
                    $meetsMin = $outcome->score_min === null || $totalScore >= $outcome->score_min;
                    $meetsMax = $outcome->score_max === null || $totalScore <= $outcome->score_max;
                    return $meetsMin && $meetsMax;
                })
                ->first();

            // Create submission (view_token makes the result URL unguessable —
            // sequential IDs alone would let anyone enumerate other takers' results)
            $submission = Submission::create([
                'quiz_id' => $quiz->id,
                'lead_id' => $lead?->id,
                'result_outcome_id' => $resultOutcome?->id,
                'view_token' => Str::random(40),
                'total_score' => $totalScore,
                'dimension_scores' => $dimensionScores,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'started_at' => now(),
                'submitted_at' => now(),
            ]);

            // Create submission answers
            foreach ($validated['answers'] as $answerData) {
                $question = $quiz->questions->find($answerData['question_id']);
                if (!$question) continue;

                $answerScore = 0;
                if ($question->type === 'scale') {
                    $answerScore = (int) ($answerData['answer_value'] ?? 0);
                } elseif (!empty($answerData['answer_option_ids'])) {
                    $selectedOptions = AnswerOption::whereIn('id', $answerData['answer_option_ids'])->get();
                    $answerScore = $selectedOptions->sum('score_value');
                }

                SubmissionAnswer::create([
                    'submission_id' => $submission->id,
                    'question_id' => $answerData['question_id'],
                    'answer_value' => $answerData['answer_value'] ?? null,
                    'answer_option_ids' => $answerData['answer_option_ids'] ?? [],
                    'score_value' => $answerScore,
                ]);
            }

            return redirect()->route('public.quiz.results', [
                'slug' => $quiz->slug,
                'token' => $submission->view_token,
            ])
            ->withCookie(cookie('quiz_completed_' . $quiz->id, true, 525600)) // 1 year
            ->withCookie(cookie('visitor_id', $visitorId, 2628000)); // 5 years
        });
    }

    /**
     * Display quiz results. Looked up by unguessable view token —
     * sequential IDs would let anyone enumerate other takers' results.
     *
     * Share-card loop: the score, outcome and share card are free.
     * For quizzes listed in config('dquizz.report_gate_slugs'), the
     * detailed breakdown (dimension scores + outcome content blocks)
     * unlocks with an email — see unlock(). Outcome CTAs are never gated.
     */
    public function results(string $slug, string $token)
    {
        [$quiz, $submission] = $this->findSubmission($slug, $token);

        $submission->load(['resultOutcome', 'answers.question']);

        $reportUnlocked = ! $this->reportGated($quiz) || $submission->lead_id !== null;

        return Inertia::render('public/results', [
            'quiz' => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'slug' => $quiz->slug,
                'brand_settings' => $quiz->brand_settings,
                'cta_settings' => $quiz->cta_settings,
            ],
            'submission' => [
                'id' => $submission->id,
                'total_score' => $submission->total_score,
                'max_score' => $this->maxScore($quiz),
                'dimension_scores' => $reportUnlocked ? $submission->dimension_scores : null,
                'report_locked' => ! $reportUnlocked,
                'share_url' => route('public.quiz.share', ['slug' => $slug, 'token' => $token]),
                'card_url' => route('public.quiz.card', ['slug' => $slug, 'token' => $token]),
                'card_store_url' => route('public.quiz.card.store', ['slug' => $slug, 'token' => $token]),
                'unlock_url' => route('public.quiz.unlock', ['slug' => $slug, 'token' => $token]),
            ],
            'outcome' => $submission->resultOutcome ? [
                'name' => $submission->resultOutcome->name,
                'description' => $submission->resultOutcome->description,
                'content_blocks' => $reportUnlocked ? $submission->resultOutcome->content_blocks : null,
                'cta_override' => $submission->resultOutcome->cta_override,
            ] : null,
        ]);
    }

    /**
     * Unlock the full report on a gated results page with an email.
     * Uses the same Lead path as quiz submission — no new storage.
     */
    public function unlock(Request $request, string $slug, string $token)
    {
        [$quiz, $submission] = $this->findSubmission($slug, $token);

        // Honeypot check, same as submit()
        if ($request->filled('website')) {
            abort(422, 'Spam detected.');
        }

        $validated = $request->validate([
            'email' => 'required|email|max:255',
        ]);

        $visitorId = $request->cookie('visitor_id') ?? (string) Str::uuid();

        $lead = Lead::updateOrCreate(
            [
                'quiz_id' => $quiz->id,
                'email' => $validated['email'],
            ],
            [
                'visitor_id' => $visitorId,
            ]
        );

        $subscriptionService = new CampaignSubscriptionService();
        $subscriptionService->subscribeFromQuiz($quiz, $lead);

        if ($submission->lead_id !== $lead->id) {
            $submission->update(['lead_id' => $lead->id]);
        }

        return redirect()->route('public.quiz.results', [
            'slug' => $quiz->slug,
            'token' => $token,
        ]);
    }

    /**
     * Store the browser-rendered share card PNG for a submission.
     * The card is rendered client-side from real DOM text (no AI text),
     * then uploaded here so crawlers can fetch it at a stable URL.
     */
    public function storeCard(Request $request, string $slug, string $token)
    {
        $this->findSubmission($slug, $token);

        $request->validate([
            'card' => 'required|image|mimes:png|max:2048',
        ]);

        $request->file('card')->storeAs('share-cards', $token . '.png');

        return response()->noContent();
    }

    /**
     * Serve a stored share card PNG (og:image target).
     */
    public function cardImage(string $slug, string $token)
    {
        $this->findSubmission($slug, $token);

        $path = 'share-cards/' . $token . '.png';
        if (! Storage::exists($path)) {
            abort(404);
        }

        return Storage::response($path, 'quiz-result-card.png', [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    /**
     * Share landing page: OG meta for crawlers, quiz redirect for humans.
     * This is the URL the share buttons hand out — never the raw results
     * URL, so a click lands on the quiz, not on someone else's result.
     */
    public function share(string $slug, string $token)
    {
        [$quiz, $submission] = $this->findSubmission($slug, $token);

        $submission->load('resultOutcome');

        $cardExists = Storage::exists('share-cards/' . $token . '.png');

        return view('share', [
            'quiz' => $quiz,
            'submission' => $submission,
            'outcome' => $submission->resultOutcome,
            'maxScore' => $this->maxScore($quiz),
            'cardUrl' => $cardExists
                ? route('public.quiz.card', ['slug' => $slug, 'token' => $token])
                : null,
            'quizUrl' => route('public.quiz.show', $slug),
        ]);
    }

    /**
     * Resolve a quiz + submission by slug and view token.
     * The token is the capability — same rule as results().
     */
    private function findSubmission(string $slug, string $token): array
    {
        $quiz = Quiz::where('slug', $slug)->firstOrFail();
        $submission = Submission::where('view_token', $token)->firstOrFail();

        if ($submission->quiz_id !== $quiz->id) {
            abort(404);
        }

        return [$quiz, $submission];
    }

    /**
     * Whether this quiz gates its detailed report behind an email.
     * Scoped by slug in config so other quizzes keep today's behavior.
     */
    private function reportGated(Quiz $quiz): bool
    {
        return in_array($quiz->slug, config('dquizz.report_gate_slugs', []), true);
    }

    /**
     * Maximum possible score: sum of each choice question's best option,
     * plus scale maxima from question metadata. Null when a scale
     * question has no known maximum (UI then shows the raw score).
     */
    private function maxScore(Quiz $quiz): ?int
    {
        $quiz->loadMissing('questions.answerOptions');

        $max = 0;
        foreach ($quiz->questions as $question) {
            if ($question->hasChoices()) {
                $max += (int) $question->answerOptions->max('score_value');
            } elseif ($question->type === 'scale') {
                $scaleMax = $question->metadata['max'] ?? null;
                if ($scaleMax === null) {
                    return null;
                }
                $max += (int) $scaleMax;
            }
        }

        return $max > 0 ? $max : null;
    }
}
