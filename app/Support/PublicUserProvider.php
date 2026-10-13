<?php

namespace App\Support;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;

class PublicUserProvider extends EloquentUserProvider
{
    /**
     * @param  Model|null  $model
     * @return Builder<Model>
     */
    protected function newModelQuery($model = null): Builder
    {
        $model ??= $this->createModel();

        return parent::newModelQuery($model)
            ->whereNotExists(function (QueryBuilder $query) use ($model): void {
                $query
                    ->selectRaw('1')
                    ->from('admins')
                    ->whereColumn('admins.email', $model->qualifyColumn('email'));
            });
    }
}
