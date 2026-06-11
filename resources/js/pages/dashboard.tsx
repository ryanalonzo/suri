import { PageHeader } from '@/components/page-header';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, usePage } from '@inertiajs/react';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Dashboard', href: '/dashboard' }];

interface PipelineStat {
    label: string;
    value: string;
    hint: string;
}

// Phase 1 foundation: real interview data lands in later phases. These are
// honest zero-states, not fabricated numbers (Product Principle 3).
const stats: PipelineStat[] = [
    { label: 'Interviews in progress', value: '0', hint: 'No interviews scheduled yet' },
    { label: 'Awaiting scorecard', value: '0', hint: 'Evaluations run after an interview ends' },
    { label: 'Completed this month', value: '0', hint: 'Scorecards delivered to recruiters' },
];

export default function Dashboard() {
    const { auth } = usePage<SharedData>().props;
    const firstName = auth.user.name.split(' ')[0];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Dashboard" />
            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <PageHeader
                    title={`Kumusta, ${firstName}`}
                    description="Your interview pipeline at a glance. Set up a position to begin screening."
                />

                <div className="grid auto-rows-min gap-4 md:grid-cols-3">
                    {stats.map((stat) => (
                        <div key={stat.label} className="border-border bg-card rounded-xl border p-5">
                            <p className="text-muted-foreground text-sm">{stat.label}</p>
                            <p className="text-foreground mt-2 font-mono text-3xl font-medium tabular-nums">{stat.value}</p>
                            <p className="text-muted-foreground mt-1 text-xs">{stat.hint}</p>
                        </div>
                    ))}
                </div>

                <div className="border-border bg-card/40 flex flex-1 flex-col items-center justify-center rounded-xl border border-dashed p-10 text-center">
                    <h2 className="font-display text-foreground text-lg font-semibold">No positions yet</h2>
                    <p className="text-muted-foreground mt-1 max-w-md text-sm">
                        SURI scores candidates on the substance of their answers — across Taglish and any role. Define a position and its rubric to
                        start. (Coming in Phase 3.)
                    </p>
                </div>
            </div>
        </AppLayout>
    );
}
