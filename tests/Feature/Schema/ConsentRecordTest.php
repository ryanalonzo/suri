<?php

use App\Enums\ConsentType;
use App\Models\ConsentRecord;
use App\Models\Organization;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

test('consent records form a per-organization hash chain', function () {
    $org = Organization::factory()->create();

    $first = ConsentRecord::factory()->create(['organization_id' => $org->id, 'interview_id' => null]);
    $second = ConsentRecord::factory()->create(['organization_id' => $org->id, 'interview_id' => null]);
    $third = ConsentRecord::factory()->create(['organization_id' => $org->id, 'interview_id' => null]);

    expect($first->sequence)->toBe(1)
        ->and($first->prev_hash)->toBeNull()
        ->and($second->sequence)->toBe(2)
        ->and($second->prev_hash)->toBe($first->hash)
        ->and($third->prev_hash)->toBe($second->hash);
});

test('each consent record hash verifies against its stored payload', function () {
    $record = ConsentRecord::factory()->create();

    expect($record->computeHash())->toBe($record->hash);
});

test('chains are independent per organization', function () {
    $orgA = Organization::factory()->create();
    $orgB = Organization::factory()->create();

    ConsentRecord::factory()->create(['organization_id' => $orgA->id, 'interview_id' => null]);
    $b1 = ConsentRecord::factory()->create(['organization_id' => $orgB->id, 'interview_id' => null]);

    expect($b1->sequence)->toBe(1)
        ->and($b1->prev_hash)->toBeNull();
});

test('the per-org sequence is unique (a forked chain is rejected)', function () {
    $org = Organization::factory()->create();
    $first = ConsentRecord::factory()->create(['organization_id' => $org->id, 'interview_id' => null]);

    // Simulate a fork: a second record claiming the same sequence must be rejected.
    expect(fn () => DB::table('consent_records')->insert([
        'organization_id' => $org->id,
        'method' => 'candidate_link',
        'candidate_name' => 'Fork',
        'consent_text_version' => 'v1',
        'locale' => 'en',
        'payload' => json_encode([]),
        'hash' => str_repeat('a', 64),
        'sequence' => $first->sequence, // duplicate
        'consented_at' => now(),
    ]))->toThrow(QueryException::class);
});

test('withdrawal is a new append-only event in the same chain, not a mutation', function () {
    $grant = ConsentRecord::factory()->create();

    $withdrawal = $grant->withdraw();

    expect($withdrawal->type)->toBe(ConsentType::Withdrawn)
        ->and($withdrawal->supersedes_consent_record_id)->toBe($grant->id)
        ->and($withdrawal->sequence)->toBe($grant->sequence + 1)
        ->and($withdrawal->prev_hash)->toBe($grant->hash) // continues the same chain
        ->and($withdrawal->computeHash())->toBe($withdrawal->hash)
        ->and($grant->fresh()->type)->toBe(ConsentType::Granted); // original grant untouched
});

test('consent records are immutable at the model layer', function () {
    $record = ConsentRecord::factory()->create();

    expect(fn () => $record->update(['candidate_name' => 'Changed']))
        ->toThrow(RuntimeException::class);
    expect(fn () => $record->delete())
        ->toThrow(RuntimeException::class);
});

test('consent records are immutable at the database layer (raw SQL blocked)', function () {
    $record = ConsentRecord::factory()->create();

    // Query-builder update bypasses Eloquent events — must still be blocked by the trigger.
    expect(fn () => ConsentRecord::query()->where('id', $record->id)->update(['candidate_name' => 'Raw']))
        ->toThrow(QueryException::class);
});
