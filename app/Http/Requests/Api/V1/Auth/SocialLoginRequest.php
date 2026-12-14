<?php

namespace App\Http\Requests\Api\V1\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SocialLoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // id_token carries a generic credential — Google JWT for provider=google,
            // Facebook OAuth user access_token for provider=facebook,
            // Apple identity token (JWT) for provider=apple.
            'provider' => ['required', 'string', 'in:google,facebook,apple'],
            'id_token' => ['required', 'string', 'max:8192'],
            'role' => ['sometimes', 'string', 'in:customer,vendor'],
        ];
    }

    /**
     * Custom error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'provider.in' => 'The selected provider is not supported.',
            'role.in' => 'The role must be either customer or vendor.',
        ];
    }
}
