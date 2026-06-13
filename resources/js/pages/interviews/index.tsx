import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem, type Interview, type InterviewStatus } from '@/types';
import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Interviews', href: '/interviews' }];

const statusVariant: Record<InterviewStatus, 'default' | 'secondary' | 'outline' | 'destructive'> = {
    draft: 'outline',
    consented: 'secondary',
    recorded: 'secondary',
    transcribing: 'secondary',
    evaluating: 'secondary',
    complete: 'default',
    archived: 'outline',
    failed: 'destructive',
};

export default function InterviewsIndex({ interviews }: { interviews: Interview[] }) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Interviews" />
            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <PageHeader
                    title="Interviews"
                    description="Each interview captures consent, then a recording. Scoring happens after the session — never live."
                    actions={
                        <Button asChild>
                            <Link href="/interviews/create">
                                <Plus className="h-4 w-4" />
                                New interview
                            </Link>
                        </Button>
                    }
                />

                {interviews.length === 0 ? (
                    <div className="border-border bg-card/40 flex flex-1 flex-col items-center justify-center rounded-xl border border-dashed p-10 text-center">
                        <h2 className="font-display text-foreground text-lg font-semibold">No interviews yet</h2>
                        <p className="text-muted-foreground mt-1 max-w-md text-sm">
                            Create an interview, share the consent link with the candidate, then upload the recording.
                        </p>
                    </div>
                ) : (
                    <div className="border-border bg-card overflow-hidden rounded-xl border">
                        <table className="w-full text-sm">
                            <thead className="border-border text-muted-foreground border-b text-left">
                                <tr>
                                    <th className="px-4 py-3 font-medium">Candidate</th>
                                    <th className="px-4 py-3 font-medium">Position</th>
                                    <th className="px-4 py-3 font-medium">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                {interviews.map((interview) => (
                                    <tr key={interview.id} className="border-border hover:bg-accent/40 border-b last:border-0">
                                        <td className="px-4 py-3">
                                            <Link href={`/interviews/${interview.id}`} className="text-foreground font-medium hover:underline">
                                                {interview.candidate_name}
                                            </Link>
                                        </td>
                                        <td className="text-muted-foreground px-4 py-3">{interview.position?.title ?? '—'}</td>
                                        <td className="px-4 py-3">
                                            <Badge variant={statusVariant[interview.status]}>{interview.status}</Badge>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
