<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * D'Quizz Poppy Company surface (2026-12-01).
 *
 * Stage 1 (2026-12-01) was signed-out only. Sign-in was added
 * 2026-12-01: the issuer is the Glenride Poppy Issuer in front of
 * Albert Pass (WorkOS) at auth.glenride.com/dquizz, verified
 * end-to-end (Direct + Device Sign-In, DPoP-bound tokens). Every
 * response here is still the same for every caller, so nothing
 * uses Session claims (Poppy §5.3 forbids attributing a request
 * with unverified claims). No D'Quizz API endpoint verifies
 * access tokens yet — the scopes below describe what sign-in
 * grants; per-endpoint enforcement lands with the signed-in API.
 *
 * All Poppy routes are host-gated to dquizz.glenride.com by the
 * poppy.host middleware: the same app also serves
 * app.dvaughnhouse.com, and only the Glenride host speaks as the
 * Company. Do not add an `agent` or `browser_session_endpoint`
 * entry until the corresponding build exists and is proven.
 */
class PoppyController extends Controller
{
    private const DOMAIN = 'dquizz.glenride.com';

    /** GET /.well-known/poppy.json */
    public function poppyJson(): JsonResponse
    {
        return response()->json([
            'protocol_version' => '1.0',
            'organization' => [
                'name' => "D'Quizz",
                'domain' => self::DOMAIN,
            ],
            'auth' => [
                'issuer' => 'https://auth.glenride.com/dquizz',
                'scopes' => [
                    'quizzes:read' => 'Read your quizzes and their questions',
                    'leads:read' => 'Read your leads and submissions, including respondent contact details',
                ],
                'scope_hints' => [
                    'quizzes:read' => ['changes' => 'none', 'personal_data' => false],
                    'leads:read' => ['changes' => 'none', 'personal_data' => true],
                ],
            ],
            'web' => new \stdClass(),
            'tasks' => [
                'endpoint' => 'https://'.self::DOMAIN.'/poppy/tasks',
            ],
            'apis' => [
                [
                    'type' => 'openapi',
                    'url' => 'https://'.self::DOMAIN.'/poppy/openapi.json',
                    'description' => 'Read public quiz pages as markdown and the markdown route catalog. These endpoints are signed-out.',
                ],
            ],
        ], 200, [], JSON_UNESCAPED_SLASHES);
    }

    /**
     * GET /.well-known/oauth-protected-resource — RFC 9728
     * protected resource metadata (Poppy §3.2): names the issuer
     * Personal Agents use for this domain.
     */
    public function protectedResource(): JsonResponse
    {
        return response()->json([
            'resource' => 'https://'.self::DOMAIN,
            'authorization_servers' => ['https://auth.glenride.com/dquizz'],
            'scopes_supported' => ['quizzes:read', 'leads:read'],
        ], 200, [], JSON_UNESCAPED_SLASHES);
    }

    /**
     * GET /poppy/tasks — excluded tasks (Poppy §9.1) + feedback.
     * Every alternative carries instructions and, only where a real
     * URL exists, a web reference. No alternative invents a contact
     * or a URL.
     */
    public function tasks(): JsonResponse
    {
        return response()->json([
            'excluded_tasks' => [
                [
                    'task' => 'Submit quiz answers or create a lead on behalf of another person',
                    'alternative' => [
                        'instructions' => 'A quiz is taken by the person themselves on the quiz page. Answers create a lead record for the quiz owner, so they are never submitted by an agent for someone else.',
                        'references' => [
                            ['type' => 'web', 'url' => 'https://'.self::DOMAIN.'/'],
                        ],
                    ],
                ],
                [
                    'task' => 'Read leads, submissions, or respondent contact details',
                    'alternative' => [
                        'instructions' => 'Lead and submission data is the quiz owner\'s private account data. It is never available through a Personal Agent.',
                    ],
                ],
                [
                    'task' => 'Export lead or submission data',
                    'alternative' => [
                        'instructions' => 'Exports happen only in the signed-in D\'Quizz dashboard on the website, by the account owner.',
                        'references' => [
                            ['type' => 'web', 'url' => 'https://'.self::DOMAIN.'/login'],
                        ],
                    ],
                ],
                [
                    'task' => 'Create, edit, publish, or delete quizzes, questions, outcomes, or campaigns',
                    'alternative' => [
                        'instructions' => 'Quiz and campaign management happens in the signed-in D\'Quizz dashboard on the website.',
                        'references' => [
                            ['type' => 'web', 'url' => 'https://'.self::DOMAIN.'/login'],
                        ],
                    ],
                ],
                [
                    'task' => 'Read another person\'s quiz results',
                    'alternative' => [
                        'instructions' => 'A results link belongs to the person who took the quiz. Results are never read through a Personal Agent for someone else.',
                    ],
                ],
                [
                    'task' => 'Manage an account, subscription, billing, or payment',
                    'alternative' => [
                        'instructions' => 'Account, subscription, and billing changes happen only in the signed-in D\'Quizz account pages on the website.',
                        'references' => [
                            ['type' => 'web', 'url' => 'https://'.self::DOMAIN.'/login'],
                        ],
                    ],
                ],
            ],
            'feedback' => [
                'endpoint' => 'https://'.self::DOMAIN.'/poppy/feedback',
            ],
        ], 200, [], JSON_UNESCAPED_SLASHES);
    }

    /** GET /poppy/openapi.json — OpenAPI 3.1.0 over public reads only. */
    public function openapi(): JsonResponse
    {
        return response()->json([
            'openapi' => '3.1.0',
            'info' => [
                'title' => "D'Quizz Public API",
                'version' => '1.0.0',
                'description' => 'Signed-out public reads: the markdown route catalog and public quiz pages as markdown. Submitting answers, leads, submissions, quiz management, and billing are not offered through this API; see the excluded tasks at /poppy/tasks.',
            ],
            'servers' => [
                ['url' => 'https://'.self::DOMAIN],
            ],
            'paths' => [
                '/api/md/_catalog' => [
                    'get' => [
                        'operationId' => 'getMarkdownCatalog',
                        'summary' => 'List every page that has a markdown version',
                        'responses' => [
                            '200' => [
                                'description' => 'Catalog of HTML pages and their markdown equivalents',
                                'content' => [
                                    'application/json' => [
                                        'schema' => ['$ref' => '#/components/schemas/MarkdownCatalog'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
                '/q/{slug}.md' => [
                    'get' => [
                        'operationId' => 'getQuizMarkdown',
                        'summary' => 'Read a published quiz as markdown',
                        'parameters' => [
                            [
                                'name' => 'slug',
                                'in' => 'path',
                                'required' => true,
                                'schema' => ['type' => 'string'],
                                'description' => 'The quiz slug from its public URL',
                            ],
                        ],
                        'responses' => [
                            '200' => [
                                'description' => 'The quiz: title, description, questions, and lead-capture mode',
                                'content' => [
                                    'text/markdown' => [
                                        'schema' => ['type' => 'string'],
                                    ],
                                ],
                            ],
                            '404' => ['description' => 'No published quiz with that slug'],
                        ],
                    ],
                ],
                '/q/{slug}' => [
                    'get' => [
                        'operationId' => 'getQuizPage',
                        'summary' => 'Open the quiz page a person takes the quiz on',
                        'parameters' => [
                            [
                                'name' => 'slug',
                                'in' => 'path',
                                'required' => true,
                                'schema' => ['type' => 'string'],
                                'description' => 'The quiz slug from its public URL',
                            ],
                        ],
                        'responses' => [
                            '200' => [
                                'description' => 'The quiz page (HTML)',
                                'content' => [
                                    'text/html' => [
                                        'schema' => ['type' => 'string'],
                                    ],
                                ],
                            ],
                            '404' => ['description' => 'No published quiz with that slug'],
                        ],
                    ],
                ],
            ],
            'components' => [
                'schemas' => [
                    'MarkdownCatalog' => [
                        'type' => 'object',
                        'required' => ['routes'],
                        'properties' => [
                            'routes' => [
                                'type' => 'array',
                                'items' => ['$ref' => '#/components/schemas/MarkdownRoute'],
                            ],
                        ],
                    ],
                    'MarkdownRoute' => [
                        'type' => 'object',
                        'required' => ['html', 'markdown'],
                        'properties' => [
                            'html' => ['type' => 'string', 'format' => 'uri'],
                            'markdown' => ['type' => 'string', 'format' => 'uri'],
                        ],
                    ],
                ],
            ],
        ], 200, [], JSON_UNESCAPED_SLASHES);
    }

    /**
     * POST /poppy/feedback — Poppy §9.3: task <= 200 chars,
     * description <= 2000 chars, both required. Report text is
     * DATA: stored unattributed, never executed, never logged.
     */
    public function feedback(Request $request): JsonResponse
    {
        $body = $request->json()->all();
        if (! is_array($body)) {
            return response()->json(['error' => 'Body must be a JSON object with task and description.'], 400);
        }

        $task = isset($body['task']) && is_string($body['task']) ? trim($body['task']) : '';
        $description = isset($body['description']) && is_string($body['description']) ? trim($body['description']) : '';

        if ($task === '') {
            return response()->json(['error' => 'task is required.'], 400);
        }
        if (mb_strlen($task) > 200) {
            return response()->json(['error' => 'task must be 200 characters or fewer.'], 400);
        }
        if ($description === '') {
            return response()->json(['error' => 'description is required.'], 400);
        }
        if (mb_strlen($description) > 2000) {
            return response()->json(['error' => 'description must be 2000 characters or fewer.'], 400);
        }

        DB::table('poppy_feedback')->insert([
            'task' => $task,
            'description' => $description,
            'created_at' => now(),
        ]);

        return response()->json(['status' => 'accepted'], 202);
    }
}
