<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\ProcessAuditFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProcessAudit extends Model
{
    /** @use HasFactory<ProcessAuditFactory> */
    use BelongsToOrganization, HasFactory;

    protected $fillable = [
        'organization_id',
        'evaluation_id',
        'must_verify_covered',
        'must_verify_total',
        'avg_drill_depth',
        'talk_time',
        'flagged_questions',
        'coaching_notes',
        'prompt_version',
        'model',
    ];

    protected function casts(): array
    {
        return [
            'must_verify_covered' => 'integer',
            'must_verify_total' => 'integer',
            'avg_drill_depth' => 'decimal:1',
            'talk_time' => 'array',
            'flagged_questions' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Evaluation, $this>
     */
    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class);
    }
}
