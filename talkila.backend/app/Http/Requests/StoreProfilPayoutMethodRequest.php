<?php

namespace App\Http\Requests;

use App\Http\Controllers\Frontend\PayoutController;
use App\Models\ProfilPayoutMethod;
use Closure;
use Gate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/** Admin: a payout destination for a teacher, validated like the teacher's own (saved by PayoutService, with the hold). */
class StoreProfilPayoutMethodRequest extends FormRequest
{
    public function authorize()
    {
        abort_if(Gate::denies('profil_payout_method_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return true;
    }

    public function rules()
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'method' => ['required', Rule::in(ProfilPayoutMethod::METHOD)],
            'value' => ['required', 'string', 'max:254', function (string $attribute, mixed $value, Closure $fail) {
                $valid = (string) $this->input('method') === ProfilPayoutMethod::METHOD['paypal']
                    ? filter_var(trim((string) $value), FILTER_VALIDATE_EMAIL) !== false
                    : PayoutController::validIban(PayoutController::normalizeIban((string) $value));
                if (! $valid) {
                    $fail(__('validation.regex', ['attribute' => $attribute]));
                }
            }],
            'state' => ['nullable', Rule::in(ProfilPayoutMethod::STATE)],
        ];
    }

    /** The destination as stored: a lower-case PayPal e-mail or a compact upper-case IBAN. */
    public function destinationValue(): string
    {
        return (string) $this->input('method') === ProfilPayoutMethod::METHOD['paypal']
            ? mb_strtolower(trim((string) $this->input('value')))
            : PayoutController::normalizeIban((string) $this->input('value'));
    }
}
