<?php

namespace App\Http\Middleware\Api;

use App\Exceptions\RefusedException;
use App\Models\IdempotencyKey;
use App\Support\Api\ApiErrors;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * A request repeated with the same Idempotency-Key gets the first answer again
 * instead of sending twice.
 *
 * The work and the saved answer are one transaction: if we die in between,
 * neither happened, and a retry is safe. Requests that were refused changed
 * nothing, so their key can be used again once they are fixed.
 */
class AnswerOnce
{
    private const LOCK_SECONDS = 60;

    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('Idempotency-Key');

        if ($key === null || $key === '') {
            return $next($request);
        }

        if (strlen($key) > 255 || ! preg_match('/^[\x20-\x7E]+$/', $key)) {
            throw new RefusedException('validation_failed', 'The Idempotency-Key header can be up to 255 plain characters.', 'Idempotency-Key');
        }

        $where = ['user_id' => $request->user()->id, 'mode' => $request->attributes->get('api_key')->mode, 'key' => $key];
        $hash = hash('sha256', $request->method().' '.$request->path()."\n".$request->getContent());
        $owner = ApiErrors::requestId($request);

        if (! $this->claim($where, $hash, $owner)) {
            return $this->replay(IdempotencyKey::where($where)->first(), $hash);
        }

        DB::beginTransaction();

        try {
            $response = $next($request);

            if ($response->isSuccessful()) {
                $this->save($where, $owner, $response);
                DB::commit();
            } else {
                DB::rollBack();
                IdempotencyKey::where($where)->where('owner', $owner)->delete();
            }

            return $response;
        } catch (\Throwable $e) {
            DB::rollBack();
            IdempotencyKey::where($where)->where('owner', $owner)->delete();

            throw $e;
        }
    }

    private function claim(array $where, string $hash, string $owner): bool
    {
        $mine = ['request_hash' => $hash, 'owner' => $owner, 'status' => null, 'response' => null, 'locked_until' => now()->addSeconds(self::LOCK_SECONDS), 'created_at' => now()];

        return IdempotencyKey::insertOrIgnore($where + $mine) === 1
            // Too old to count, or left behind by a request that died.
            || IdempotencyKey::where($where)
                ->where(fn ($q) => $q->where('created_at', '<', now()->subHours(config('api.idempotency_hours')))
                    ->orWhere(fn ($q) => $q->whereNull('status')->where('locked_until', '<', now())))
                ->toBase()->update($mine) === 1;
    }

    private function save(array $where, string $owner, Response $response): void
    {
        $record = IdempotencyKey::where($where)->where('owner', $owner)->lockForUpdate()->first()
            // Took so long that a retry has taken over; let that one win.
            ?? throw new RefusedException('idempotency_key_in_use', 'This took too long and is being tried again.');

        $record->update(['status' => $response->getStatusCode(), 'response' => $response->getContent()]);
    }

    private function replay(?IdempotencyKey $record, string $hash): Response
    {
        if ($record && ! hash_equals($record->request_hash, $hash)) {
            throw new RefusedException('idempotency_key_reused', 'This Idempotency-Key was already used with a different request.', 'Idempotency-Key');
        }

        if (! $record?->status) {
            throw new RefusedException('idempotency_key_in_use', 'The first request with this Idempotency-Key is still running. Try again in a second.');
        }

        return response($record->response, $record->status, ['Content-Type' => 'application/json', 'Idempotent-Replayed' => 'true']);
    }
}
