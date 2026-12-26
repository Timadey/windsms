<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\RefusedException;
use App\Models\ApiKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

abstract class ApiController
{
    protected function key(Request $request): ApiKey
    {
        return $request->attributes->get('api_key');
    }

    protected function notFound(string $what): RefusedException
    {
        return new RefusedException('resource_not_found', "There is no {$what} with this id.");
    }

    /**
     * One page, newest first. The cursor is the last id on the page before, so
     * pages do not shift while new things arrive.
     */
    protected function page(Request $request, Builder $query, callable $present, array $extra = []): JsonResponse
    {
        $limit = $request->query('limit', '20');

        if (! is_string($limit) || ! ctype_digit($limit) || (int) $limit < 1 || (int) $limit > 100) {
            throw ValidationException::withMessages(['limit' => 'limit must be from 1 to 100.']);
        }

        if (($cursor = $request->query('cursor')) !== null) {
            $last = is_string($cursor) ? (clone $query)->where('public_id', $cursor)->value('id') : null;
            $query->where('id', '<', $last ?? throw ValidationException::withMessages(['cursor' => 'Use the next_cursor from the page before.']));
        }

        $found = $query->latest('id')->limit($limit + 1)->get();
        $page = $found->take((int) $limit);
        $more = $found->count() > $limit;

        return response()->json([
            'object' => 'list',
            'data' => $page->map($present)->values(),
            'has_more' => $more,
            'next_cursor' => $more ? $page->last()->public_id : null,
        ] + $extra);
    }
}
