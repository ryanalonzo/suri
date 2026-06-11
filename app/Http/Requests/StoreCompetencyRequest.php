<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\CompetencyCriticality;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCompetencyRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'criticality' => ['required', Rule::enum(CompetencyCriticality::class)],
            'weight' => ['required', 'integer', 'min:1', 'max:100'],
        ];
    }
}
