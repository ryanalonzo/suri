<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\RubricSource;
use App\Enums\RubricStatus;
use App\Http\Requests\StoreCompetencyRequest;
use App\Models\Competency;
use App\Models\Position;
use App\Models\Rubric;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class CompetencyController extends Controller
{
    /**
     * Manually add a competency to a position (alongside AI drafting). Creates an
     * empty draft rubric to author by hand.
     */
    public function store(StoreCompetencyRequest $request, Position $position): RedirectResponse
    {
        $this->authorize('update', $position);

        $competency = Competency::create([
            ...$request->validated(),
            'organization_id' => $position->organization_id,
            'position_id' => $position->id,
            'slug' => $this->uniqueSlug($position, $request->string('name')->value()),
            'display_order' => (int) $position->competencies()->max('display_order') + 1,
        ]);

        Rubric::create([
            'organization_id' => $position->organization_id,
            'competency_id' => $competency->id,
            'version' => 1,
            'status' => RubricStatus::Draft,
            'source' => RubricSource::HumanAuthored,
        ]);

        return back()->with('success', 'Competency added.');
    }

    public function destroy(Competency $competency): RedirectResponse
    {
        $this->authorize('delete', $competency);

        $competency->delete();

        return back()->with('success', 'Competency removed.');
    }

    private function uniqueSlug(Position $position, string $name): string
    {
        $base = Str::slug($name) ?: 'competency';
        $slug = $base;
        $i = 2;

        while ($position->competencies()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
