<?php

namespace App\ModelsApi;

use App\Models;
use App\Models\BillingAddress;
use App\Models\Booking;
use App\Models\FinanceCurrency;
use App\Models\Language;
use App\Models\TalkCategories;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Spatie\MediaLibrary\Models\Media;

/**
 * App\ModelsApi\Talk
 *
 * @property-read BillingAddress $billing_address
 * @property-read FinanceCurrency $finance_currencies
 * @property-read Language $languages
 * @property-read Collection|Media[] $media
 * @property-read int|null $media_count
 * @property-read Collection|Booking[] $talk_bookings
 * @property-read int|null $talk_bookings_count
 * @property-read TalkCategories $talksCategories
 * @property-read User $teacher_user
 *
 * @method static \Illuminate\Database\Eloquent\Builder|Talk newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Talk newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Talk query()
 *
 * @mixin \Eloquent
 */
class Talk extends Models\Talk
{
    protected static function boot()
    {
        parent::boot();
    }
}
