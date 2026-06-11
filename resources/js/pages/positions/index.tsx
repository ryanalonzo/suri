import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem, type Position, type PositionStatus } from '@/types';
import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Positions', href: '/positions' }];

const statusVariant: Record<PositionStatus, 'default' | 'secondary' | 'outline'> = {
    open: 'default',
    draft: 'secondary',
    closed: 'outline',
    archived: 'outline',
};

export default function PositionsIndex({ positions }: { positions: Position[] }) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Positions" />
            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <PageHeader
                    title="Positions"
                    description="Roles you're hiring for. Each position holds the competencies and rubrics SURI scores against."
                    actions={
                        <Button asChild>
                            <Link href="/positions/create">
                                <Plus className="h-4 w-4" />
                                New position
                            </Link>
                        </Button>
                    }
                />

                {positions.length === 0 ? (
                    <div className="border-border bg-card/40 flex flex-1 flex-col items-center justify-center rounded-xl border border-dashed p-10 text-center">
                        <h2 className="font-display text-foreground text-lg font-semibold">No positions yet</h2>
                        <p className="text-muted-foreground mt-1 max-w-md text-sm">
                            Create a position, paste its job post, and SURI drafts a rubric you can review and make live.
                        </p>
                        <Button asChild className="mt-4">
                            <Link href="/positions/create">
                                <Plus className="h-4 w-4" />
                                New position
                            </Link>
                        </Button>
                    </div>
                ) : (
                    <div className="border-border bg-card overflow-hidden rounded-xl border">
                        <table className="w-full text-sm">
                            <thead className="border-border text-muted-foreground border-b text-left">
                                <tr>
                                    <th className="px-4 py-3 font-medium">Title</th>
                                    <th className="px-4 py-3 font-medium">Status</th>
                                    <th className="px-4 py-3 font-medium">Competencies</th>
                                </tr>
                            </thead>
                            <tbody>
                                {positions.map((position) => (
                                    <tr key={position.id} className="border-border hover:bg-accent/40 border-b last:border-0">
                                        <td className="px-4 py-3">
                                            <Link href={`/positions/${position.id}`} className="text-foreground font-medium hover:underline">
                                                {position.title}
                                            </Link>
                                        </td>
                                        <td className="px-4 py-3">
                                            <Badge variant={statusVariant[position.status]}>{position.status}</Badge>
                                        </td>
                                        <td className="text-muted-foreground px-4 py-3 font-mono tabular-nums">{position.competencies_count ?? 0}</td>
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
