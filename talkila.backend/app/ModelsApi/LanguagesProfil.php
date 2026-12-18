<?php

namespace App\ModelsApi;

use App\Models;
use App\Models\Language;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * App\ModelsApi\LanguagesProfil
 *
 * @property int $id
 * @property int|null $level
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property int $user_id
 * @property int $language_id
 * @property-read Language $language
 * @property-read User $user
 *
 * @method static \Illuminate\Database\Eloquent\Builder|LanguagesProfil newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|LanguagesProfil newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|LanguagesProfil query()
 * @method static \Illuminate\Database\Eloquent\Builder|LanguagesProfil whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LanguagesProfil whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LanguagesProfil whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LanguagesProfil whereLanguageId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LanguagesProfil whereLevel($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LanguagesProfil whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|LanguagesProfil whereUserId($value)
 *
 * @mixin \Eloquent
 */
class LanguagesProfil extends Models\LanguagesProfil
{
    protected static function boot()
    {
        parent::boot();
    }
}
