<?php

use App\Models\AnswerOption;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\ResultOutcome;
use App\Models\Submission;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/*
|--------------------------------------------------------------------------
| Audit intake outcome routing
|--------------------------------------------------------------------------
|
| The live audit-intake quiz (id 12) has seven questions and 12 scored
| points: questions 1, 2 and 7 are unscored, questions 3-6 carry 0-3.
| Outcomes are 9-12 (book the audit), 5-8 (fit call) and 0-4 (not a fit
| yet). These tests pin the band edges, where an off-by-one error would
| send a respondent to the wrong next step.
|
| The fixture mirrors that shape without copying production copy.
|
*/

function makeAuditIntakeFixture(): Quiz
{
    $owner = User::factory()->create();

    $quiz = Quiz::create([
        'owner_id' => $owner->id,
        'title' => 'Audit intake',
        'slug' => 'audit-intake-test',
        'status' => 'published',
        'type' => 'assessment',
        'lead_capture_mode' => 'optional',
    ]);

    $scoredQuestions = [1 => false, 2 => false, 3 => true, 4 => true, 5 => true, 6 => true, 7 => false];

    foreach ($scoredQuestions as $order => $scored) {
        $question = Question::create([
            'quiz_id' => $quiz->id,
            'type' => 'single_choice',
            'question_text' => "Intake question {$order}",
            'order' => $order,
            'required' => true,
        ]);

        foreach ($scored ? [0, 1, 2, 3] : [0] as $index => $value) {
            AnswerOption::create([
                'question_id' => $question->id,
                'label' => "Option worth {$value}",
                'value' => (string) $value,
                'score_value' => $value,
                'order' => $index + 1,
            ]);
        }
    }

    $outcomes = [
        [
            'name' => 'Ready for the audit',
            'description' => 'Books the audit.',
            'score_min' => 9,
            'score_max' => 12,
            'cta_override' => ['label' => 'Book the AI Workflow Audit — $350 + tax', 'url' => 'https://example.test/audit'],
            'order' => 1,
        ],
        [
            'name' => 'Worth a fit call',
            'description' => 'Gets a fit call.',
            'score_min' => 5,
            'score_max' => 8,
            'cta_override' => ['label' => 'Book a 20-minute fit call', 'url' => 'https://example.test/first-build'],
            'order' => 2,
        ],
        [
            'name' => 'Not a fit yet',
            'description' => 'Reads the Dispatch.',
            'score_min' => 0,
            'score_max' => 4,
            'cta_override' => ['label' => 'Read the Dispatch', 'url' => 'https://example.test/dispatch'],
            'order' => 3,
        ],
    ];

    foreach ($outcomes as $outcome) {
        ResultOutcome::create(array_merge($outcome, ['quiz_id' => $quiz->id]));
    }

    return $quiz->load('questions.answerOptions');
}

function auditIntakeAnswers(Quiz $quiz, int $target): array
{
    $remaining = $target;

    return $quiz->questions->map(function (Question $question) use (&$remaining) {
        $options = $question->answerOptions;
        $score = min((int) $options->max('score_value'), $remaining);
        $remaining -= $score;

        $option = $options->firstWhere('score_value', $score) ?? $options->first();

        return [
            'question_id' => $question->id,
            'answer_option_ids' => [$option->id],
            'answer_value' => null,
        ];
    })->all();
}

test('audit intake has a maximum possible score of 12', function () {
    $quiz = makeAuditIntakeFixture();

    $max = $quiz->questions->sum(fn (Question $question) => (int) $question->answerOptions->max('score_value'));

    expect($quiz->questions)->toHaveCount(7);
    expect($max)->toBe(12);
});

test('audit intake routes each band and both boundaries to the right outcome', function (int $score, string $outcome, string $cta) {
    $quiz = makeAuditIntakeFixture();

    $response = $this->post(route('public.quiz.submit', $quiz->slug), [
        'answers' => auditIntakeAnswers($quiz, $score),
        'lead' => [],
    ]);

    $submission = Submission::where('quiz_id', $quiz->id)->latest('id')->firstOrFail();

    expect($submission->total_score)->toBe($score);
    expect($submission->resultOutcome?->name)->toBe($outcome);

    $resultsUrl = route('public.quiz.results', [
        'slug' => $quiz->slug,
        'token' => $submission->view_token,
    ]);

    $response->assertRedirect($resultsUrl);

    $this->get($resultsUrl)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/results')
            ->where('submission.total_score', $score)
            ->where('outcome.name', $outcome)
            ->where('outcome.cta_override.label', $cta)
        );
})->with([
    'top band, 12' => [12, 'Ready for the audit', 'Book the AI Workflow Audit — $350 + tax'],
    'boundary, 9 books the audit' => [9, 'Ready for the audit', 'Book the AI Workflow Audit — $350 + tax'],
    'boundary, 8 drops to the fit call' => [8, 'Worth a fit call', 'Book a 20-minute fit call'],
    'boundary, 5 enters the fit call' => [5, 'Worth a fit call', 'Book a 20-minute fit call'],
    'boundary, 4 drops to not a fit' => [4, 'Not a fit yet', 'Read the Dispatch'],
    'bottom band, 0' => [0, 'Not a fit yet', 'Read the Dispatch'],
]);
