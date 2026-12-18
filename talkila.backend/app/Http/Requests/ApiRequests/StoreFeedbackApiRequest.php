<?php

namespace App\Http\Requests\ApiRequests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

/**
 * Class StoreFeedbackApiRequest
 */
class StoreFeedbackApiRequest extends FormRequest
{
    /**
     * @return string[][]
     */
    public function rules()
    {
        return [
            'user_id' => [
                'required',
                'integer',
                'min:-2147483648',
                'max:2147483647',
            ],
            'booking_id' => [
                'nullable',
                'integer',
                'min:-2147483648',
                'max:2147483647',
            ],
            'stars_content' => [
                'required',
                'integer',
                'min:0', // a negative score would lower someone's rating sum
                'max:9',
            ],
            'stars_voice_quality' => [
                'nullable',
                'integer',
                'max:9',
            ],
            'description' => [
                'nullable',
            ],
            'state' => [
                'integer',
                'max:9',
            ],
        ];
    }

    /**
     * @throws ValidationException
     */
    protected function failedValidation(Validator $validator)
    {
        $response = response()->json([
            'errors' => $validator->errors(),
            'message' => __('FAILED_FIELDS'),
            'success' => false,
        ], 200);

        throw new ValidationException($validator, $response);
    }
}
