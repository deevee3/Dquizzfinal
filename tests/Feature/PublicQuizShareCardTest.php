<?php

use App\Models\Lead;
use App\Models\Quiz;
use App\Models\ResultOutcome;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

/*
|--------------------------------------------------------------------------
| Public quiz share-card loop + report email gate
|--------------------------------------------------------------------------
|
| The share-card loop: results page renders a card, the browser uploads
| the PNG, the share landing page carries OG meta pointing at it, and
| share buttons hand out the landing URL (quiz), never the results URL.
|
| The report gate: quizzes listed in config('dquizz.report_gate_slugs')
| hide the detailed breakdown (dimension scores + outcome content
| blocks) until an email unlocks it. Score, outcome and CTA stay free.
| Quizzes not listed keep the ungated results page.
|
*/

beforeEach(function () {
    Storage::fake();

    $this->owner = User::factory()->create();

    $this->quiz = Quiz::create([
        'owner_id' => $this->owner->id,
        'title' => 'Readiness Scorecard',
        'slug' => 'readiness-scorecard',
        'status' => 'published',
        'type' => 'scorecard',
        'lead_capture_mode' => 'optional',
    ]);

    $this->outcome = ResultOutcome::create([
        'quiz_id' => $this->quiz->id,
        'name' => 'Ready',
        'description' => 'You are ready.',
        'content_blocks' => [['type' => 'text', 'content' => 'The detailed next step.']],
        'score_min' => 0,
        'score_max' => 100,
        'order' => 1,
    ]);

    $this->submission = Submission::create([
        'quiz_id' => $this->quiz->id,
        'result_outcome_id' => $this->outcome->id,
        'view_token' => Str::random(40),
        'total_score' => 17,
        'dimension_scores' => ['Strategy' => 17],
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Pest',
        'started_at' => now(),
        'submitted_at' => now(),
    ]);
});

function fakePng(): UploadedFile
{
    // 1x1 transparent PNG
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8Xw8AAwMCAO+ip1sAAAAASUVORK5CYII=');
    $path = tempnam(sys_get_temp_dir(), 'card') . '.png';
    file_put_contents($path, $png);

    return new UploadedFile($path, 'card.png', 'image/png', null, true);
}

test('card upload stores the PNG and the card URL serves it', function () {
    $storeUrl = route('public.quiz.card.store', [
        'slug' => $this->quiz->slug,
        'token' => $this->submission->view_token,
    ]);

    $this->post($storeUrl, ['card' => fakePng()])->assertNoContent();

    Storage::assertExists('share-cards/' . $this->submission->view_token . '.png');

    $this->get(route('public.quiz.card', [
        'slug' => $this->quiz->slug,
        'token' => $this->submission->view_token,
    ]))->assertOk()->assertHeader('Content-Type', 'image/png');
});

test('card endpoints reject a guessed token', function () {
    $bad = Str::random(40);

    $this->post(route('public.quiz.card.store', ['slug' => $this->quiz->slug, 'token' => $bad]), [
        'card' => fakePng(),
    ])->assertNotFound();

    $this->get(route('public.quiz.card', ['slug' => $this->quiz->slug, 'token' => $bad]))
        ->assertNotFound();

    $this->get(route('public.quiz.share', ['slug' => $this->quiz->slug, 'token' => $bad]))
        ->assertNotFound();
});

test('share landing carries OG meta with the card image and the score', function () {
    Storage::put('share-cards/' . $this->submission->view_token . '.png', 'png-bytes');

    $response = $this->get(route('public.quiz.share', [
        'slug' => $this->quiz->slug,
        'token' => $this->submission->view_token,
    ]))->assertOk();

    $response->assertSee('property="og:image"', false);
    $response->assertSee('I scored 17', false);
    $response->assertSee(route('public.quiz.show', $this->quiz->slug), false);
});

test('gated quiz hides the breakdown until an email unlocks it', function () {
    config(['dquizz.report_gate_slugs' => [$this->quiz->slug]]);

    $resultsUrl = route('public.quiz.results', [
        'slug' => $this->quiz->slug,
        'token' => $this->submission->view_token,
    ]);

    $this->get($resultsUrl)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/results')
            ->where('submission.report_locked', true)
            ->where('submission.dimension_scores', null)
            ->where('outcome.content_blocks', null)
            ->where('submission.total_score', 17)
        );

    $this->post(route('public.quiz.unlock', [
        'slug' => $this->quiz->slug,
        'token' => $this->submission->view_token,
    ]), ['email' => 'taker@example.com'])->assertRedirect($resultsUrl);

    $lead = Lead::where('quiz_id', $this->quiz->id)->where('email', 'taker@example.com')->firstOrFail();
    expect($this->submission->fresh()->lead_id)->toBe($lead->id);

    $this->get($resultsUrl)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/results')
            ->where('submission.report_locked', false)
            ->where('submission.dimension_scores.Strategy', 17)
            ->where('outcome.content_blocks.0.content', 'The detailed next step.')
        );
});

test('ungated quiz keeps the breakdown without an email', function () {
    config(['dquizz.report_gate_slugs' => ['some-other-quiz']]);

    $this->get(route('public.quiz.results', [
        'slug' => $this->quiz->slug,
        'token' => $this->submission->view_token,
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/results')
            ->where('submission.report_locked', false)
            ->where('outcome.content_blocks.0.content', 'The detailed next step.')
        );
});

test('unlock rejects an invalid email and the honeypot', function () {
    $unlockUrl = route('public.quiz.unlock', [
        'slug' => $this->quiz->slug,
        'token' => $this->submission->view_token,
    ]);

    $this->post($unlockUrl, ['email' => 'not-an-email'])->assertSessionHasErrors('email');

    $this->post($unlockUrl, ['email' => 'taker@example.com', 'website' => 'spam'])
        ->assertStatus(422);

    expect(Lead::where('quiz_id', $this->quiz->id)->count())->toBe(0);
});
