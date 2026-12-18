<?php

namespace App\ModelsApi;

use App\Models;
use Illuminate\Support\Carbon;

/**
 * App\ModelsApi\StaticForbiddenName
 *
 * @property int $id
 * @property string $name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 *
 * @method static \Illuminate\Database\Eloquent\Builder|StaticForbiddenName newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|StaticForbiddenName newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|StaticForbiddenName query()
 * @method static \Illuminate\Database\Eloquent\Builder|StaticForbiddenName whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|StaticForbiddenName whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|StaticForbiddenName whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|StaticForbiddenName whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|StaticForbiddenName whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class StaticForbiddenName extends Models\StaticForbiddenName
{
    protected static function boot()
    {
        parent::boot();
    }
}
