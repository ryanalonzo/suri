<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DraftRubricRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // position ownership checked in controller via policy
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'job_post' => ['required', 'string', 'min:40', 'max:20000'],
        ];
    }
}
