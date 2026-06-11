import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem, type Position } from '@/types';
import { Head, useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';

interface PositionForm {
    title: string;
    description: string;
    job_post: string;
    status: string;
    [key: string]: string;
}

export default function PositionEdit({ position }: { position: Pick<Position, 'id' | 'title' | 'description' | 'job_post' | 'status'> }) {
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Positions', href: '/positions' },
        { title: position.title, href: `/positions/${position.id}` },
        { title: 'Edit', href: `/positions/${position.id}/edit` },
    ];

    const { data, setData, put, processing, errors } = useForm<PositionForm>({
        title: position.title,
        description: position.description ?? '',
        job_post: position.job_post ?? '',
        status: position.status,
    });

    const statuses = ['draft', 'open', 'closed', 'archived'];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Edit ${position.title}`} />
            <div className="mx-auto flex w-full max-w-2xl flex-1 flex-col gap-6 p-4">
                <PageHeader title="Edit position" />

                <form
                    className="space-y-5"
                    onSubmit={(e) => {
                        e.preventDefault();
                        put(`/positions/${position.id}`);
                    }}
                >
                    <div className="space-y-2">
                        <Label htmlFor="title">Title</Label>
                        <Input id="title" value={data.title} onChange={(e) => setData('title', e.target.value)} />
                        {errors.title && <p className="text-destructive text-sm">{errors.title}</p>}
                    </div>

                    <div className="space-y-2">
                        <Label htmlFor="status">Status</Label>
                        <select
                            id="status"
                            className="border-input focus-visible:ring-ring/50 h-9 w-full rounded-md border bg-transparent px-3 text-sm outline-none focus-visible:ring-[3px]"
                            value={data.status}
                            onChange={(e) => setData('status', e.target.value)}
                        >
                            {statuses.map((s) => (
                                <option key={s} value={s}>
                                    {s}
                                </option>
                            ))}
                        </select>
                    </div>

                    <div className="space-y-2">
                        <Label htmlFor="description">Description</Label>
                        <Textarea id="description" value={data.description} onChange={(e) => setData('description', e.target.value)} />
                    </div>

                    <div className="space-y-2">
                        <Label htmlFor="job_post">Job post</Label>
                        <Textarea
                            id="job_post"
                            className="min-h-40 font-mono text-xs"
                            value={data.job_post}
                            onChange={(e) => setData('job_post', e.target.value)}
                        />
                    </div>

                    <Button type="submit" disabled={processing}>
                        {processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                        Save changes
                    </Button>
                </form>
            </div>
        </AppLayout>
    );
}
