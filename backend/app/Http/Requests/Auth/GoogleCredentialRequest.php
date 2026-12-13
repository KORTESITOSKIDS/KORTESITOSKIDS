<?php

namespace App\Http\Requests\Auth;

use App\Integrations\Google\GoogleIdentity;
use App\Integrations\Google\GoogleIdTokenVerifier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class GoogleCredentialRequest extends FormRequest
{
    private const INVALID = 'No pudimos verificar tu cuenta de Google. Intenta de nuevo.';

    private ?GoogleIdentity $identity = null;

    public function rules(): array
    {
        return [
            'credential' => ['required', 'string', 'max:4096'],
        ];
    }

    public function messages(): array
    {
        return [
            'credential.required' => self::INVALID,
            'credential.string' => self::INVALID,
            'credential.max' => self::INVALID,
        ];
    }

    // The token is checked with Google only when it passed the basic rules.
    public function after(GoogleIdTokenVerifier $verifier): array
    {
        return [
            function (Validator $validator) use ($verifier) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $this->identity = $verifier->verify($this->input('credential'));
                if (! $this->identity) {
                    $validator->errors()->add('credential', self::INVALID);
                }
            },
        ];
    }

    public function identity(): GoogleIdentity
    {
        return $this->identity;
    }
}
