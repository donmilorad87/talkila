<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One question/answer of a user's own FAQ, shown on their profile. */
class UserFaq extends Model
{
    /** How many of the site's default FAQ items (FAQ_QUESTION_HEADLINE_n) a user starts with. */
    public const DEFAULT_COUNT = 6;

    public const MAX_PER_USER = 20;

    public const RULES = [
        'question' => 'required|string|max:255',
        'answer'   => 'required|string|max:2000',
    ];

    protected $fillable = ['question', 'answer'];
}
