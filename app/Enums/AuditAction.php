<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * Auditable actions on sensitive candidate data. Append-only audit trail
 * (see audit_logs). Extend as new sensitive surfaces are added.
 */
enum AuditAction: string
{
    use HasValues;

    case RecordingRead = 'recording.read';
    case RecordingExport = 'recording.export';
    case TranscriptRead = 'transcript.read';
    case ScorecardRead = 'scorecard.read';
    case ScorecardExport = 'scorecard.export';
    case ScorecardShareLinkCreated = 'scorecard.share_link.created';
    case ConsentCreated = 'consent.created';
    case ConsentWithdrawn = 'consent.withdrawn';
    case RubricPublished = 'rubric.published';

    // Data-subject rights (RA 10173): a request-to-fulfillment trail the NPC expects.
    case CandidateDataAccessFulfilled = 'candidate_data.access_fulfilled';
    case CandidateDataErasureRequested = 'candidate_data.erasure_requested';
    case CandidateDataErasedOnRequest = 'candidate_data.erased_on_request';
    case CandidateDataPurged = 'candidate_data.purged'; // scheduled retention purge
}
