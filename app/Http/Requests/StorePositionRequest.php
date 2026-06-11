<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\PositionStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePositionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->organization_id !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'job_post' => ['nullable', 'string', 'max:20000'],
            'status' => ['required', Rule::enum(PositionStatus::class)],
        ];
    }
}
