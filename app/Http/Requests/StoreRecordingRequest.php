<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRecordingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // interview ownership checked in the controller via policy
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // mp3/m4a/wav/webm, up to ~2h. Large/resumable uploads come later;
            // 512MB covers a 2h compressed recording for the core flow.
            'recording' => [
                'required',
                'file',
                'mimetypes:audio/mpeg,audio/mp4,audio/x-m4a,audio/wav,audio/x-wav,audio/webm,video/webm',
                'max:512000',
            ],
        ];
    }
}
