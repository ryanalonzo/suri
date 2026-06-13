<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ConsentType;
use App\Enums\InterviewStatus;
use App\Http\Requests\StoreRecordingRequest;
use App\Models\Interview;
use App\Models\Recording;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class RecordingController extends Controller
{
    /**
     * Upload a recording for an interview. CONSENT-GATED: no consent record =>
     * no upload, enforced here AND by the recordings.consent_record_id NOT NULL
     * foreign key at the database layer.
     */
    public function store(StoreRecordingRequest $request, Interview $interview): RedirectResponse
    {
        $this->authorize('update', $interview);

        $consent = $interview->consentRecord()->where('type', ConsentType::Granted->value)->first();

        if ($consent === null) {
            return back()->with('error', 'Cannot upload a recording before candidate consent is captured.');
        }

        $file = $request->file('recording');
        $disk = (string) config('suri.storage.disk');
        $key = "recordings/{$interview->organization_id}/{$interview->id}/".Str::uuid()->toString().'.'.$file->getClientOriginalExtension();

        // sha-256 over the uploaded file for integrity before it leaves local disk.
        $checksum = hash_file('sha256', $file->getRealPath());

        Storage::disk($disk)->putFileAs(dirname($key), $file, basename($key));

        $recording = Recording::create([
            'organization_id' => $interview->organization_id,
            'interview_id' => $interview->id,
            'consent_record_id' => $consent->id,
            'storage_disk' => $disk,
            'storage_key' => $key,
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
            'checksum_sha256' => $checksum,
            'channels' => 1,
            // duration_ms is probed in Phase 5 (transcription pipeline).
        ]);

        if ($interview->canTransitionTo(InterviewStatus::Recorded)) {
            $interview->transitionTo(InterviewStatus::Recorded);
        }

        return back()->with('success', 'Recording uploaded.');
    }
}
