<?php

namespace App\Http\Requests\Workers;

use App\Actions\Workers\FindInvitation;
use App\Rules\PhoneNumber;
use Illuminate\Validation\Rule;

class AcceptInvitationRequest extends InvitationCodeRequest
{
    public function rules(): array
    {
        $invitation = app(FindInvitation::class)->handle((string) $this->input('code'));

        return [
            ...parent::rules(),
            'phone_country_id' => $invitation->needsPhone()
                ? ['required', 'integer', Rule::exists('countries', 'id')->where('active', true)]
                : ['exclude'],
            'phone' => $invitation->needsPhone()
                ? ['required', 'string', new PhoneNumber($this->input('phone_country_id'))]
                : ['exclude'],
            'password' => $invitation->needsPassword()
                ? ['required', 'string', 'min:8', 'max:64', 'confirmed']
                : ['exclude'],
            'terms' => ['accepted'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('phone')) {
            $this->merge(['phone' => preg_replace('/[\s().-]/', '', (string) $this->input('phone'))]);
        }
    }
}
