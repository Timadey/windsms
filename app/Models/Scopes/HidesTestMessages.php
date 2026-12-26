<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Messages made with a test API key go through the same tables and jobs as
 * real ones, but must never show up in reports, limits or money. Anything that
 * needs them asks with withTests().
 */
class HidesTestMessages implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $builder->where($model->qualifyColumn('is_test'), false);
    }

    public function extend(Builder $builder): void
    {
        $builder->macro('withTests', fn (Builder $builder) => $builder->withoutGlobalScope($this));
    }
}
