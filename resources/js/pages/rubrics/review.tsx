import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem, type Competency, type Rubric, type RubricQuestionNode } from '@/types';
import { Head, router } from '@inertiajs/react';
import { CheckCircle2, GitFork, Rocket } from 'lucide-react';

interface ReviewProps {
    rubric: Rubric & { reviewer?: { id: number; name: string } | null };
    competency: Competency;
    position: { id: number; title: string };
    questionTree: RubricQuestionNode[];
}

const depthLabel: Record<number, string> = { 1: 'Claim', 2: 'Method', 3: 'Judgment' };

function SignalList({ title, items, tone }: { title: string; items?: string[]; tone: 'verified' | 'flag' }) {
    if (!items || items.length === 0) return null;
    const color = tone === 'verified' ? 'text-verified' : 'text-flag';
    return (
        <div>
            <p className={`text-xs font-semibold ${color}`}>{title}</p>
            <ul className="mt-1 space-y-0.5">
                {items.map((item, i) => (
                    <li key={i} className="text-muted-foreground font-mono text-xs">
                        {item}
                    </li>
                ))}
            </ul>
        </div>
    );
}

function QuestionNode({ node }: { node: RubricQuestionNode }) {
    return (
        <div className="border-border border-l-2 pl-4">
            <div className="flex items-center gap-2">
                <Badge variant="outline">
                    L{node.depth_level} · {depthLabel[node.depth_level] ?? ''}
                </Badge>
                {node.trigger_condition && <span className="text-muted-foreground text-xs italic">when: {node.trigger_condition}</span>}
            </div>
            <p className="text-foreground mt-1.5 font-medium">{node.question_text}</p>
            {node.read_aloud_text && <p className="text-muted-foreground mt-0.5 text-sm">“{node.read_aloud_text}”</p>}

            <div className="mt-2 grid gap-3 sm:grid-cols-2">
                <SignalList title="Expected signals" items={node.expected_signals?.concepts} tone="verified" />
                <SignalList title="Red flags" items={node.red_flags?.bluff_markers} tone="flag" />
                <SignalList title="Taglish anchors" items={node.expected_signals?.taglish_anchors} tone="verified" />
                <SignalList title="Evasions" items={node.red_flags?.evasions} tone="flag" />
            </div>

            {node.children.length > 0 && (
                <div className="mt-4 space-y-4">
                    {node.children.map((child) => (
                        <QuestionNode key={child.id} node={child} />
                    ))}
                </div>
            )}
        </div>
    );
}

export default function RubricReview({ rubric, competency, position, questionTree }: ReviewProps) {
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Positions', href: '/positions' },
        { title: position.title, href: `/positions/${position.id}` },
        { title: `${competency.name} · v${rubric.version}`, href: `/rubrics/${rubric.id}` },
    ];

    const actions = (
        <div className="flex items-center gap-2">
            {rubric.status === 'draft' && (
                <Button onClick={() => router.post(`/rubrics/${rubric.id}/review`)}>
                    <CheckCircle2 className="h-4 w-4" />
                    Mark expert-reviewed
                </Button>
            )}
            {rubric.status === 'expert_reviewed' && (
                <Button onClick={() => router.post(`/rubrics/${rubric.id}/publish`)}>
                    <Rocket className="h-4 w-4" />
                    Publish live
                </Button>
            )}
            {rubric.status === 'live' && (
                <Button variant="outline" onClick={() => router.post(`/rubrics/${rubric.id}/fork`)}>
                    <GitFork className="h-4 w-4" />
                    Edit as new version
                </Button>
            )}
        </div>
    );

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`${competency.name} — rubric review`} />
            <div className="mx-auto flex w-full max-w-4xl flex-1 flex-col gap-6 p-4">
                <PageHeader title={competency.name} description={competency.description ?? undefined} actions={actions} />

                <div className="flex flex-wrap items-center gap-2 text-sm">
                    <Badge variant="outline">v{rubric.version}</Badge>
                    <Badge>{rubric.status.replace('_', ' ')}</Badge>
                    <Badge variant="secondary">{rubric.source.replace('_', ' ')}</Badge>
                    <Badge variant="outline">{competency.criticality.replace('_', ' ')}</Badge>
                    {rubric.reviewer && <span className="text-muted-foreground">reviewed by {rubric.reviewer.name}</span>}
                </div>

                {competency.job_post_reference && (
                    <div className="border-border bg-card/50 rounded-lg border p-3 text-sm">
                        <p className="text-muted-foreground text-xs font-semibold">Job-post trace (content validity)</p>
                        <p className="text-muted-foreground mt-1">{competency.job_post_reference}</p>
                    </div>
                )}

                {/* BARS scoring anchors */}
                {rubric.scoring_guide && (
                    <section className="border-border bg-card rounded-xl border p-5">
                        <h2 className="font-display text-foreground text-base font-semibold">Scoring anchors (BARS)</h2>
                        <div className="mt-3 space-y-2">
                            {rubric.scoring_guide.anchors.map((anchor) => (
                                <div key={anchor.score} className="flex gap-3 text-sm">
                                    <span className="text-foreground font-mono font-semibold tabular-nums">{anchor.score}</span>
                                    <span className="text-muted-foreground">
                                        <span className="text-foreground/70 text-xs">L{anchor.depth}</span> — {anchor.behavior}
                                    </span>
                                </div>
                            ))}
                        </div>
                    </section>
                )}

                {/* Drill-down question tree */}
                <section className="border-border bg-card rounded-xl border p-5">
                    <h2 className="font-display text-foreground text-base font-semibold">Drill-down questions</h2>
                    <div className="mt-4 space-y-5">
                        {questionTree.map((node) => (
                            <QuestionNode key={node.id} node={node} />
                        ))}
                    </div>
                </section>
            </div>
        </AppLayout>
    );
}
