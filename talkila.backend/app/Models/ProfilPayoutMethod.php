<?php

namespace App\Models;

use App\Traits\Auditable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * App\Models\ProfilPayoutMethod
 *
 * @property-read User $user
 *
 * @method static \Illuminate\Database\Eloquent\Builder|ProfilPayoutMethod newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|ProfilPayoutMethod newQuery()
 * @method static \Illuminate\Database\Query\Builder|ProfilPayoutMethod onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder|ProfilPayoutMethod query()
 * @method static \Illuminate\Database\Query\Builder|ProfilPayoutMethod withTrashed()
 * @method static \Illuminate\Database\Query\Builder|ProfilPayoutMethod withoutTrashed()
 *
 * @mixin \Eloquent
 */
class ProfilPayoutMethod extends Model
{
    use Auditable, SoftDeletes;

    public $table = 'payouts_methods';

    protected $dates = [
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $fillable = [
        'user_id',
        'method',
        'value',
        'state',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    const METHOD = [
        'iban' => '1',
        'paypal' => '2',
    ];

    const STATE = [
        'not_valid' => '0',
        'valid' => '1',
    ];

    /** The IBAN or PayPal e-mail is personal and payment data: encrypted at rest with the app key. */
    protected $casts = ['value' => 'encrypted'];

    /** Never serialised (Auditable writes the model to audit_logs). */
    protected $hidden = ['value'];

    /** For screens, e-mails and logs: DE89 **** 3000, j***@example.com. */
    public static function mask(string $method, string $value): string
    {
        if ($method === self::METHOD['paypal']) {
            [$name, $domain] = array_pad(explode('@', $value, 2), 2, '');

            return mb_substr($name, 0, 1).'***@'.$domain;
        }

        return mb_substr($value, 0, 4).' **** '.mb_substr($value, -4);
    }

    public function masked(): string
    {
        return self::mask((string) $this->method, (string) $this->value);
    }

    protected function serializeDate(DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
