<?php

namespace App\Http\Requests;

use App\Models\ProfilPayoutMethod;
use Gate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/** Admin: a PayPal payout destination for a teacher, validated like the teacher's own (saved by PayoutService, with the hold). */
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
            'method' => ['required', Rule::in([ProfilPayoutMethod::METHOD['paypal']])], // PayPal-only (card #14)
            'value' => ['required', 'string', 'max:254', 'email:rfc'],
            'state' => ['nullable', Rule::in(ProfilPayoutMethod::STATE)],
        ];
    }

    /** The destination as stored: a lower-case PayPal e-mail. */
    public function destinationValue(): string
    {
        return mb_strtolower(trim((string) $this->input('value')));
    }
}
