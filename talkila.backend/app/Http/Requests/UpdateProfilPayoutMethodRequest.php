<?php

namespace App\Http\Requests;

use App\Models\ProfilPayoutMethod;
use Gate;
use Symfony\Component\HttpFoundation\Response;

/** Admin edit: the same checks as a new destination; the owner never changes (user_id is ignored). */
class UpdateProfilPayoutMethodRequest extends StoreProfilPayoutMethodRequest
{
    public function authorize()
    {
        abort_if(Gate::denies('profil_payout_method_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return true;
    }

    public function rules()
    {
        $rules = array_diff_key(parent::rules(), ['user_id' => true]);
        if ((string) $this->input('state') === ProfilPayoutMethod::STATE['not_valid']) {
            // disabling keeps the stored destination (the form never shows it unmasked), whatever its method: old IBANs too
            $rules['value'] = ['nullable'];
            $rules['method'] = ['nullable'];
        }

        return $rules;
    }
}
