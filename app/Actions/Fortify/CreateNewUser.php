<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Support\NigerianPhone;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        // Checked as it will be stored, so any way of writing it is accepted.
        $input['phone'] = NigerianPhone::normalise($input['phone'] ?? null);

        Validator::make($input, [
            'business_name' => ['required', 'string', 'max:100'],
            'phone' => ['required'],
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class),
            ],
            // Shown on request instead of typed twice.
            'password' => array_filter($this->passwordRules(), fn ($rule) => $rule !== 'confirmed'),
        ], ['phone.required' => 'Enter a Nigerian mobile number, like 0803 456 7890.'])->validate();

        return User::create([
            'business_name' => $input['business_name'],
            'name' => $input['name'],
            'phone' => $input['phone'],
            'email' => $input['email'],
            'password' => $input['password'],
        ]);
    }
}
