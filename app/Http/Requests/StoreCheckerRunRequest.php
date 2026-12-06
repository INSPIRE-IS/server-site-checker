<?php

namespace App\Http\Requests;

use App\Enums\CheckerRunType;
use App\Enums\CheckerRunProfile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCheckerRunRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(CheckerRunType::class)],
            'profile' => ['sometimes', Rule::enum(CheckerRunProfile::class)],
        ];
    }

    public function runType(): CheckerRunType
    {
        return CheckerRunType::from($this->validated('type'));
    }

    public function profile(): CheckerRunProfile
    {
        return CheckerRunProfile::from($this->validated('profile', CheckerRunProfile::Full->value));
    }
}
