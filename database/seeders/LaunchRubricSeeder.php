<?php

namespace Database\Seeders;

use App\Enums\PositionStatus;
use App\Enums\RubricSource;
use App\Models\Organization;
use App\Models\Position;
use App\Prompts\RubricDraftPrompt;
use App\Services\Rubrics\RubricDraftPersister;
use App\Services\Rubrics\RubricDraftValidator;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * The SURI launch rubric library: 5 technical (AWS, Laravel, PostgreSQL, ReactJS,
 * VueJS) + 3 non-technical demos (Accountant, HR Officer, Systems Analyst).
 *
 * Authored to the interview-science-expert pattern (depth 1->2->3, BARS anchors,
 * Taglish concept anchors, content-validity traces). Seeded as DRAFTS, source
 * human_authored, under the demo org — Ryan reviews and promotes each to
 * expert_reviewed/live in the UI (the kickoff reserves that approval for him).
 *
 * Each role ships one fully-realised must_verify competency as the reference;
 * additional competencies are added during expert review.
 */
class LaunchRubricSeeder extends Seeder
{
    public function run(): void
    {
        $org = Organization::firstOrCreate(
            ['slug' => 'demo-agency'],
            ['name' => 'Demo Recruitment Agency', 'retention_days' => 365],
        );

        $validator = new RubricDraftValidator;
        $persister = app(RubricDraftPersister::class);

        foreach ($this->roles() as $role) {
            $position = Position::firstOrCreate(
                ['organization_id' => $org->id, 'title' => $role['title']],
                ['description' => $role['description'], 'job_post' => $role['job_post'], 'status' => PositionStatus::Open],
            );

            // Skip if already seeded (idempotent).
            if ($position->competencies()->exists()) {
                continue;
            }

            $draft = [
                'schema_version' => RubricDraftPrompt::SCHEMA_VERSION,
                'competencies' => [$role['competency']],
            ];

            $errors = $validator->validate($draft);
            if ($errors !== []) {
                throw new RuntimeException("Launch rubric '{$role['title']}' is invalid: ".implode('; ', $errors));
            }

            $persister->persist($position, $draft, RubricSource::HumanAuthored);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function roles(): array
    {
        return [
            $this->role(
                'AWS Cloud Engineer',
                'Design, operate, and troubleshoot production workloads on AWS. Own reliability, scaling, and cost. Must debug live incidents across EC2/ECS, RDS, and load balancers.',
                'reliability-on-aws',
                'Architecting and troubleshooting for reliability on AWS',
                "Job post: 'own reliability, scaling, and cost; debug live incidents across EC2/ECS, RDS, and load balancers.'",
                [
                    'q1' => 'A production service on AWS is intermittently returning 5xx errors. How do you investigate?',
                    'read1' => 'One of your AWS services is throwing intermittent errors in production. Where do you start?',
                    'concepts1' => ['look at metrics/logs first', 'CloudWatch / load balancer target health', 'narrow which layer (app, DB, network)'],
                    'methods1' => ['CloudWatch metrics & logs', 'ALB target group health', 'check recent deploys'],
                    'taglish1' => ['tinitignan ko muna yung CloudWatch logs', 'chinecheck ko kung healthy pa yung targets sa load balancer'],
                    'q2' => 'CloudWatch shows healthy CPU but rising latency and some unhealthy targets. What now?',
                    'read2' => 'Say CPU looks fine but latency is climbing and a few targets are unhealthy. What do you do next?',
                    'concepts2' => ['health check failing != CPU', 'connection pool / DB saturation', 'check RDS connections and slow queries'],
                    'methods2' => ['RDS Performance Insights', 'check max connections', 'ALB/target deregistration', 'scale out vs fix root cause'],
                    'taglish2' => ['baka puno na yung connection pool sa RDS', 'hindi naman CPU yung problema, baka yung database connections'],
                    'q3' => 'You scale out and it helps briefly, then degrades again. How do you reason about the real fix vs the tradeoffs?',
                    'read3' => 'You add more instances, it helps for a bit, then gets bad again. How do you think about the real fix and the tradeoffs?',
                    'concepts3' => ['scaling app behind a saturated DB just moves the bottleneck', 'connection limits, read replicas, caching', 'cost vs reliability tradeoff'],
                    'methods3' => ['RDS read replica / proxy', 'connection pooling (RDS Proxy / PgBouncer)', 'cache layer', 'autoscaling policy tuning'],
                    'taglish3' => ['kahit dagdagan mo pa ng instances, kung saturated yung DB, doon pa rin mabubulok', 'naglagay ako ng RDS Proxy para sa connection pooling'],
                ],
            ),
            $this->role(
                'Laravel Backend Developer',
                'Build and maintain Laravel APIs and queued jobs. Own data access via Eloquent, performance, and test coverage with Pest. Must handle high-traffic endpoints.',
                'eloquent-query-performance',
                'Eloquent query performance and N+1 avoidance',
                "Job post: 'own data access via Eloquent, performance, and handle high-traffic endpoints.'",
                [
                    'q1' => 'An index endpoint that lists records with related data is slow under load. How do you approach it?',
                    'read1' => 'A page that lists records with their related data is slow when traffic is high. How would you approach it?',
                    'concepts1' => ['suspect N+1 queries', 'measure the query count', 'eager loading'],
                    'methods1' => ['Laravel Debugbar / Telescope query count', 'with() eager loading', 'Clockwork'],
                    'taglish1' => ['baka N+1 yung problema', 'tinitignan ko ilan ang queries na tumatakbo gamit Telescope'],
                    'q2' => 'You add with() and the query count drops. What else do you check before calling it done?',
                    'read2' => 'You add eager loading and the number of queries goes down. What else would you check before you call it fixed?',
                    'concepts2' => ['select only needed columns', 'pagination', 'indexes on foreign keys', 'over-eager loading too much data'],
                    'methods2' => ['select()/addSelect', 'cursor/lazy for large sets', 'chunk()', 'DB indexes'],
                    'taglish2' => ['hindi lang basta with(), tinitignan ko rin kung anong columns lang ang kailangan', 'nilagyan ko ng index yung foreign key'],
                    'q3' => 'Eager loading helped but memory spikes on large result sets. How do you weigh the options?',
                    'read3' => 'Eager loading helped, but memory spikes when the result set is big. How do you weigh your options?',
                    'concepts3' => ['eager loading loads everything into memory', 'lazy collections / cursors stream rows', 'tradeoff: queries vs memory', 'caching expensive aggregates'],
                    'methods3' => ['lazy()/cursor()', 'chunkById', 'cache layer', 'denormalize/precompute'],
                    'taglish3' => ['yung with() kasi nilo-load lahat sa memory, kaya minsan cursor na lang', 'tradeoff yan: mas konti query pero mas mataas memory'],
                ],
            ),
            $this->postgresRole(),
            $this->role(
                'React Frontend Engineer',
                'Build accessible React 19 + TypeScript components. Own render performance, state management, and design-system collaboration. Must diagnose slow, janky UIs.',
                'react-render-performance',
                'React render performance and state management',
                "Job post: 'own render performance and state management; diagnose slow, janky UIs.'",
                [
                    'q1' => 'A React page re-renders too much and feels janky. How do you investigate?',
                    'read1' => 'A React page feels janky and seems to re-render a lot. How would you look into it?',
                    'concepts1' => ['find what re-renders and why', 'React DevTools Profiler', 'state placed too high'],
                    'methods1' => ['React DevTools Profiler', 'why-did-you-render', 'check state location'],
                    'taglish1' => ['tinitignan ko sa Profiler kung ano yung paulit-ulit nagre-render', 'baka masyadong mataas yung state kaya lahat nare-render'],
                    'q2' => 'The Profiler shows a big subtree re-rendering on every keystroke. What do you do?',
                    'read2' => 'The profiler shows a whole section re-rendering on every keystroke. What would you do?',
                    'concepts2' => ['colocate or lift state correctly', 'memoization where it pays', 'stable callbacks/identities'],
                    'methods2' => ['useMemo/useCallback judiciously', 'React.memo', 'split components', 'move state down'],
                    'taglish2' => ['ililipat ko pababa yung state para hindi apektado yung buong subtree', 'nag-memo ako pero doon lang sa mabigat'],
                    'q3' => 'Someone wraps everything in useMemo/useCallback. Why is that a problem, and how do you decide where it helps?',
                    'read3' => 'Imagine someone wraps everything in useMemo and useCallback. Why might that be a problem, and how do you decide where it actually helps?',
                    'concepts3' => ['memoization has its own cost', 'premature memoization adds complexity with no win', 'measure before optimizing', 'referential stability only matters across renders that matter'],
                    'methods3' => ['profile first', 'memoize expensive compute or stable props to memoized children', 'avoid blanket memoization'],
                    'taglish3' => ['hindi lahat dapat i-useMemo, may cost din yun', 'mini-measure ko muna bago ako mag-optimize, hindi basta-basta'],
                ],
            ),
            $this->role(
                'Vue Frontend Engineer',
                'Build Vue 3 components with the Composition API. Own reactivity correctness, component design, and performance. Must debug stale or missing UI updates.',
                'vue-reactivity',
                'Vue 3 reactivity correctness',
                "Job post: 'own reactivity correctness and debug stale or missing UI updates.'",
                [
                    'q1' => 'A Vue component shows stale data — the UI does not update when the data changes. How do you investigate?',
                    'read1' => "A Vue component shows old data and doesn't update when the data changes. How would you investigate?",
                    'concepts1' => ['reactivity not tracking the change', 'ref vs reactive', 'losing reactivity by destructuring'],
                    'methods1' => ['Vue DevTools', 'check ref/reactive usage', 'inspect where the value is read'],
                    'taglish1' => ['baka nawala yung reactivity kasi na-destructure', 'tinitignan ko sa Vue DevTools kung nagba-bago ba talaga yung value'],
                    'q2' => 'You find the value was destructured out of a reactive object. Why does that break it, and how do you fix it?',
                    'read2' => 'You find the value was pulled out of a reactive object by destructuring. Why does that break things, and how do you fix it?',
                    'concepts2' => ['destructuring loses the reactive proxy', 'toRef/toRefs', 'keep the reactive source intact'],
                    'methods2' => ['toRefs()', 'storeToRefs for Pinia', 'access via the reactive object', 'computed'],
                    'taglish2' => ['pag dinestructure mo, nawawala yung proxy kaya hindi na reactive', 'ginamit ko yung toRefs para hindi mawala'],
                    'q3' => 'When do you reach for ref vs reactive vs computed, and what are the tradeoffs?',
                    'read3' => 'How do you decide between ref, reactive, and computed — and what are the tradeoffs?',
                    'concepts3' => ['ref for primitives & reassignment', 'reactive for objects but cannot be reassigned', 'computed for derived cached state', 'watch side effects sparingly'],
                    'methods3' => ['ref/reactive/computed chosen by case', 'avoid watch where computed fits'],
                    'taglish3' => ['ref pag pwedeng i-reassign, reactive pag object pero bawal i-reassign', 'computed na lang pag derived para naka-cache'],
                ],
            ),
            $this->role(
                'Staff Accountant',
                'Own month-end close, reconciliations, and financial statement preparation. Ensure BIR compliance and support audits. Must reconcile complex accounts accurately.',
                'reconciliation-month-end',
                'Account reconciliation and month-end close',
                "Job post: 'own month-end close, reconciliations, and financial statement preparation.'",
                [
                    'q1' => 'A bank reconciliation does not match the general ledger at month-end. How do you approach it?',
                    'read1' => "At month-end, the bank reconciliation doesn't match the ledger. How would you go about it?",
                    'concepts1' => ['find the difference systematically', 'timing differences vs errors', 'outstanding items'],
                    'methods1' => ['compare statement vs GL line by line', 'list outstanding checks/deposits', 'check for double entries'],
                    'taglish1' => ['hinahanap ko muna kung timing difference lang ba o may mali talaga', 'chinecheck ko yung outstanding checks at deposits in transit'],
                    'q2' => 'You isolate the variance to a few entries. How do you decide whether it is a timing difference or a real error?',
                    'read2' => "You narrow it to a few entries. How do you tell if it's just timing or an actual error?",
                    'concepts2' => ['timing clears next period', 'errors need adjusting entries', 'supporting documents'],
                    'methods2' => ['trace to source documents', 'adjusting journal entries', 'check cut-off'],
                    'taglish2' => ['kung timing lang, magcceclear next month; pag error, kailangan ng adjusting entry', 'binabalik ko sa source documents para sigurado'],
                    'q3' => 'You find a recurring variance from a misclassified expense. How do you correct it and prevent recurrence, considering controls?',
                    'read3' => 'You trace a recurring difference to an expense booked to the wrong account. How do you fix it and stop it from happening again?',
                    'concepts3' => ['reclassifying entry vs restating', 'materiality', 'root-cause in the process/control', 'audit trail'],
                    'methods3' => ['reclassification entry with documentation', 'update the chart-of-accounts mapping', 'add a review control'],
                    'taglish3' => ['nag-reclass ako pero dineterminahan ko muna kung material ba', 'inayos ko yung proseso para hindi na maulit, hindi lang yung entry'],
                ],
            ),
            $this->role(
                'HR Officer',
                'Own end-to-end recruitment and lawful, structured screening. Conduct interviews, handle employee relations, and ensure DOLE/labor-law compliance.',
                'structured-lawful-screening',
                'Structured, lawful candidate screening',
                "Job post: 'own lawful, structured screening; ensure DOLE/labor-law compliance.'",
                [
                    'q1' => 'How do you screen candidates fairly and consistently for a role?',
                    'read1' => 'How do you make sure your screening of candidates is fair and consistent?',
                    'concepts1' => ['job-related criteria only', 'same questions for all candidates', 'structured scorecard'],
                    'methods1' => ['structured interview guide', 'job-relevant criteria', 'consistent rating scale'],
                    'taglish1' => ['pareho yung tanong sa lahat para fair', 'naka-base lang sa job yung criteria, hindi sa personal'],
                    'q2' => 'A hiring manager wants you to ask candidates non-job-relevant personal questions about their family circumstances. How do you handle it?',
                    'read2' => 'A hiring manager asks you to probe candidates about their personal and family situation, which is not job-related. How would you handle that?',
                    'concepts2' => ['that is an illegal/non-job-relevant line of questioning', 'redirect to job-relevant ability', 'protect the company and candidate'],
                    'methods2' => ['decline and explain', 'reframe to availability/role requirements lawfully', 'coach the manager'],
                    'taglish2' => ['bawal yung ganung tanong, hindi job-related at illegal', 'iri-redirect ko sa kaya bang gawin yung trabaho, hindi sa personal na buhay'],
                    'q3' => 'How do you build a screening process that is both fair/legal and actually predictive of performance?',
                    'read3' => 'How do you design a screening process that is fair and legal but also actually predicts who will do well?',
                    'concepts3' => ['structured > unstructured for validity', 'job analysis drives criteria', 'avoid proxies for protected attributes', 'consistency + evidence'],
                    'methods3' => ['job analysis', 'behaviorally anchored ratings', 'documented evidence', 'audit for adverse impact'],
                    'taglish3' => ['structured talaga kasi mas predictive at mas patas', 'iniiwasan ko yung mga tanong na proxy lang para sa edad o status'],
                ],
            ),
            $this->role(
                'Systems Analyst',
                'Elicit requirements, model processes, and bridge business and engineering. Own gap analysis and clear specifications. Must turn vague asks into precise requirements.',
                'requirements-elicitation',
                'Requirements elicitation and gap analysis',
                "Job post: 'elicit requirements, own gap analysis, and turn vague asks into precise specifications.'",
                [
                    'q1' => 'A stakeholder says "we need a dashboard." How do you turn that into real requirements?',
                    'read1' => 'A stakeholder says they "need a dashboard." How do you turn that into actual requirements?',
                    'concepts1' => ['ask who/why/what decision', 'underlying problem not the solution', 'success criteria'],
                    'methods1' => ['stakeholder interviews', '5 whys', 'use cases / user stories'],
                    'taglish1' => ['tinatanong ko muna kung para kanino at anong desisyon ang gagawin', 'hindi yung dashboard agad, kundi anong problema talaga'],
                    'q2' => 'Two stakeholders give you conflicting requirements. How do you resolve it?',
                    'read2' => 'Two stakeholders tell you conflicting things. How do you resolve that?',
                    'concepts2' => ['trace to business goals', 'prioritization', 'surface the conflict explicitly'],
                    'methods2' => ['MoSCoW prioritization', 'traceability to objectives', 'facilitated workshop'],
                    'taglish2' => ['binabalik ko sa business goal kung alin yung mas mahalaga', 'pinag-uusap namin nang harapan yung conflict, hindi tinatago'],
                    'q3' => 'How do you do gap analysis between the current and target state, and decide what is in scope?',
                    'read3' => 'How do you do a gap analysis between where things are now and where they should be, and decide what makes the cut?',
                    'concepts3' => ['current vs target state mapping', 'gaps prioritized by value/effort/risk', 'scope tied to objectives', 'non-functional requirements'],
                    'methods3' => ['as-is / to-be process models', 'gap matrix', 'cost-benefit + risk', 'traceability matrix'],
                    'taglish3' => ['nimo-model ko yung as-is tapos yung to-be, tapos yung pagitan yun yung gap', 'piniprioritize ko base sa value at risk, hindi lahat isasama'],
                ],
            ),
        ];
    }

    /**
     * @param  array<string, mixed>  $c  per-level content
     * @return array<string, mixed>
     */
    private function role(string $title, string $jobPost, string $slug, string $compName, string $ref, array $c): array
    {
        return [
            'title' => $title,
            'description' => $compName.' and related skills for the '.$title.' role.',
            'job_post' => $jobPost,
            'competency' => [
                'name' => $compName,
                'slug' => $slug,
                'description' => "Whether the candidate can actually perform {$compName} at method and judgment level, demonstrated with evidence under follow-up.",
                'criticality' => 'must_verify',
                'weight' => 90,
                'job_post_reference' => $ref,
                'rubric' => [
                    'scoring_guide' => [
                        'scale_min' => 0,
                        'scale_max' => 10,
                        'anchors' => [
                            ['score' => 2, 'depth' => 1, 'behavior' => 'Makes a claim but names no concrete tool or method even after a follow-up. Stops at the assertion.'],
                            ['score' => 5, 'depth' => 2, 'behavior' => 'Names a correct method and walks through the steps accurately, but discusses no tradeoffs or failure modes.'],
                            ['score' => 8, 'depth' => 3, 'behavior' => 'Correct method plus at least one real tradeoff or failure mode tied to a concrete condition, with a specific example.'],
                            ['score' => 10, 'depth' => 3, 'behavior' => 'Method, multiple tradeoffs and failure modes with conditions, and a consistent, specific war story.'],
                        ],
                    ],
                    'model_answers' => [
                        'level_1' => 'A bare claim of competence with no method.',
                        'level_2' => 'The correct approach with accurate steps.',
                        'level_3' => 'When the approach fails, the tradeoffs, and a concrete worked example.',
                    ],
                ],
                'questions' => [
                    [
                        'depth_level' => 1,
                        'question_text' => $c['q1'],
                        'read_aloud_text' => $c['read1'],
                        'intent' => 'See whether the candidate has a real diagnostic/working process or jumps to a solution with no method.',
                        'trigger_condition' => null,
                        'expected_signals' => ['concepts' => $c['concepts1'], 'methods' => $c['methods1'], 'taglish_anchors' => $c['taglish1']],
                        'red_flags' => ['bluff_markers' => ['names a buzzword as the whole answer', 'jumps to a fix with no diagnosis'], 'wrong_methods' => ['guesses without evidence'], 'evasions' => ["'it depends' with no detail", 'deflects to someone else']],
                        'model_answer' => ['summary' => 'Has a method: measures/investigates before acting.', 'must_mention' => ['a concrete first step', 'how they confirm']],
                        'follow_ups' => [
                            [
                                'depth_level' => 2,
                                'question_text' => $c['q2'],
                                'read_aloud_text' => $c['read2'],
                                'intent' => 'Confirm Level-2 method: can they apply the right technique to the specific situation?',
                                'trigger_condition' => 'Candidate gave a general process at Level 1 but has not shown a specific method.',
                                'expected_signals' => ['concepts' => $c['concepts2'], 'methods' => $c['methods2'], 'taglish_anchors' => $c['taglish2']],
                                'red_flags' => ['bluff_markers' => ['applies a method without understanding why'], 'wrong_methods' => ['reaches for an irrelevant tool'], 'evasions' => ['cannot get specific']],
                                'model_answer' => ['summary' => 'Applies the correct, specific method.', 'must_mention' => ['the right method for this case']],
                                'follow_ups' => [
                                    [
                                        'depth_level' => 3,
                                        'question_text' => $c['q3'],
                                        'read_aloud_text' => $c['read3'],
                                        'intent' => 'Reach Level-3 judgment: tradeoffs, failure modes, and when the obvious fix is wrong.',
                                        'trigger_condition' => 'Candidate gave the correct method at Level 2; now probe judgment and tradeoffs.',
                                        'expected_signals' => ['concepts' => $c['concepts3'], 'methods' => $c['methods3'], 'taglish_anchors' => $c['taglish3']],
                                        'red_flags' => ['bluff_markers' => ['claims there are no tradeoffs', "'it depends' but names no condition"], 'wrong_methods' => ['doubles down on the naive fix'], 'evasions' => ['pivots to a vague story with no specifics']],
                                        'model_answer' => ['summary' => 'Names a real tradeoff/failure mode and reasons about the right fix.', 'must_mention' => ['a concrete tradeoff', 'judgment about when the obvious answer is wrong']],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * PostgreSQL uses the expert-authored exemplar fixture verbatim.
     *
     * @return array<string, mixed>
     */
    private function postgresRole(): array
    {
        $draft = json_decode((string) file_get_contents(base_path('tests/Prompts/fixtures/postgres-query-optimization.json')), true);

        return [
            'title' => 'Senior PostgreSQL Engineer',
            'description' => 'Query optimization and database performance for high-volume PostgreSQL.',
            'job_post' => 'Senior PostgreSQL Engineer. Must diagnose and optimize slow queries on large production tables (100M+ rows) and own database performance.',
            'competency' => $draft['competencies'][0],
        ];
    }
}
