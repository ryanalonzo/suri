<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInterviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->organization_id !== null;
    }

    /**
     * Candidate PII is minimal by design: name + optional email only.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'position_id' => [
                'required',
                // Position must belong to the recruiter's org (tenant guard).
                Rule::exists('positions', 'id')->where('organization_id', $this->user()->organization_id),
            ],
            'candidate_name' => ['required', 'string', 'max:255'],
            'candidate_email' => ['nullable', 'email', 'max:255'],
            'scheduled_at' => ['nullable', 'date'],
        ];
    }
}
