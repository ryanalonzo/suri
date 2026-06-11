import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem, type CompetencyCriticality, type Position, type RubricStatus } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import { LoaderCircle, Pencil, Sparkles } from 'lucide-react';

const criticalityLabel: Record<CompetencyCriticality, string> = {
    must_verify: 'Must verify',
    should_verify: 'Should verify',
    nice_to_have: 'Nice to have',
};

const criticalityVariant: Record<CompetencyCriticality, 'default' | 'secondary' | 'outline'> = {
    must_verify: 'default',
    should_verify: 'secondary',
    nice_to_have: 'outline',
};

const rubricStatusVariant: Record<RubricStatus, 'default' | 'secondary' | 'outline' | 'destructive'> = {
    live: 'default',
    expert_reviewed: 'secondary',
    draft: 'outline',
    archived: 'destructive',
};

export default function PositionShow({ position }: { position: Position }) {
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Positions', href: '/positions' },
        { title: position.title, href: `/positions/${position.id}` },
    ];

    const draftForm = useForm({ job_post: position.job_post ?? '' });
    const competencies = position.competencies ?? [];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={position.title} />
            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <PageHeader
                    title={position.title}
                    description={position.description ?? undefined}
                    actions={
                        <Button variant="outline" asChild>
                            <Link href={`/positions/${position.id}/edit`}>
                                <Pencil className="h-4 w-4" />
                                Edit
                            </Link>
                        </Button>
                    }
                />

                {/* Draft a rubric from the job post */}
                <section className="border-border bg-card rounded-xl border p-5">
                    <h2 className="font-display text-foreground text-base font-semibold">Draft a rubric from the job post</h2>
                    <p className="text-muted-foreground mt-1 text-sm">
                        Paste the job posting; SURI drafts competencies and drill-down questions for expert review. Drafting runs in the background.
                    </p>
                    <form
                        className="mt-4 space-y-3"
                        onSubmit={(e) => {
                            e.preventDefault();
                            draftForm.post(`/positions/${position.id}/draft-rubric`);
                        }}
                    >
                        <Textarea
                            className="min-h-32 font-mono text-xs"
                            placeholder="Paste the full job posting here…"
                            value={draftForm.data.job_post}
                            onChange={(e) => draftForm.setData('job_post', e.target.value)}
                        />
                        {draftForm.errors.job_post && <p className="text-destructive text-sm">{draftForm.errors.job_post}</p>}
                        <Button type="submit" disabled={draftForm.processing}>
                            {draftForm.processing ? <LoaderCircle className="h-4 w-4 animate-spin" /> : <Sparkles className="h-4 w-4" />}
                            Draft rubric
                        </Button>
                    </form>
                </section>

                {/* Competencies + their rubric versions */}
                <section className="space-y-3">
                    <h2 className="font-display text-foreground text-base font-semibold">Competencies</h2>
                    {competencies.length === 0 ? (
                        <div className="border-border bg-card/40 text-muted-foreground rounded-xl border border-dashed p-8 text-center text-sm">
                            No competencies yet. Draft a rubric from the job post above to get started.
                        </div>
                    ) : (
                        <div className="space-y-3">
                            {competencies.map((competency) => (
                                <div key={competency.id} className="border-border bg-card rounded-xl border p-4">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <div className="flex items-center gap-2">
                                            <span className="text-foreground font-medium">{competency.name}</span>
                                            <Badge variant={criticalityVariant[competency.criticality]}>
                                                {criticalityLabel[competency.criticality]}
                                            </Badge>
                                            <span className="text-muted-foreground font-mono text-xs">w{competency.weight}</span>
                                        </div>
                                    </div>
                                    {competency.description && <p className="text-muted-foreground mt-1 text-sm">{competency.description}</p>}

                                    <div className="mt-3 flex flex-wrap gap-2">
                                        {(competency.rubrics ?? []).map((rubric) => (
                                            <Link
                                                key={rubric.id}
                                                href={`/rubrics/${rubric.id}`}
                                                className="border-border hover:bg-accent/50 inline-flex items-center gap-2 rounded-md border px-3 py-1.5 text-xs"
                                            >
                                                <span className="text-muted-foreground font-mono">v{rubric.version}</span>
                                                <Badge variant={rubricStatusVariant[rubric.status]}>{rubric.status.replace('_', ' ')}</Badge>
                                            </Link>
                                        ))}
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </section>
            </div>
        </AppLayout>
    );
}
