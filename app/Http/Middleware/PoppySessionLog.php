<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Poppy Session presence logging (Stage 1, 2026-12-01).
 *
 * Stage 1 uses NO Session claims: nothing here verifies the
 * Session JWT and nothing attributes a request to a Personal
 * Agent, User, or Session (Poppy §5.3 forbids using unverified
 * claims that way). When a request on dquizz.glenride.com carries
 * a Poppy-Session header, record that it happened: path, method,
 * Poppy-Version, a SHA-256 hash of the unverified `sid` claim
 * (for counting distinct Sessions), and a truncated User-Agent.
 * The raw JWT is never stored or logged; `iss` and `sub` are
 * never read. Fail-open: any error is swallowed.
 */
class PoppySessionLog
{
    private const MAX_HEADER = 8192;

    private const MAX_UA = 200;

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            $jwt = $request->header('Poppy-Session');
            if (is_string($jwt) && $jwt !== '' && $request->getHost() === 'dquizz.glenride.com') {
                $sid = $this->unverifiedSid($jwt);
                DB::table('poppy_sessions')->insert([
                    'received_at' => (int) (microtime(true) * 1000),
                    'path' => substr($request->path(), 0, 200),
                    'method' => substr($request->method(), 0, 10),
                    'poppy_version' => $request->header('Poppy-Version')
                        ? substr((string) $request->header('Poppy-Version'), 0, 20)
                        : null,
                    'sid_hash' => $sid !== null ? hash('sha256', $sid) : null,
                    'user_agent' => $request->userAgent()
                        ? substr((string) $request->userAgent(), 0, self::MAX_UA)
                        : null,
                    'created_at' => now(),
                ]);
            }
        } catch (\Throwable) {
            // Fail-open by design: measurement never breaks the response.
        }

        return $response;
    }

    /** Unverified `sid` claim from a Session JWT, or null. Never throws. */
    private function unverifiedSid(string $jwt): ?string
    {
        try {
            if (strlen($jwt) > self::MAX_HEADER) {
                return null;
            }
            $parts = explode('.', $jwt);
            if (count($parts) !== 3) {
                return null;
            }
            $b64 = strtr($parts[1], '-_', '+/');
            $b64 .= str_repeat('=', (4 - strlen($b64) % 4) % 4);
            $payload = json_decode((string) base64_decode($b64, true), true);
            $sid = is_array($payload) && isset($payload['sid']) && is_string($payload['sid'])
                ? $payload['sid']
                : null;
            if ($sid === null || $sid === '' || strlen($sid) > 200) {
                return null;
            }

            return $sid;
        } catch (\Throwable) {
            return null;
        }
    }
}
