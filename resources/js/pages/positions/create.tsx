import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';

interface PositionForm {
    title: string;
    description: string;
    job_post: string;
    status: string;
    [key: string]: string;
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Positions', href: '/positions' },
    { title: 'New', href: '/positions/create' },
];

export default function PositionCreate() {
    const { data, setData, post, processing, errors } = useForm<PositionForm>({
        title: '',
        description: '',
        job_post: '',
        status: 'open',
    });

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="New position" />
            <div className="mx-auto flex w-full max-w-2xl flex-1 flex-col gap-6 p-4">
                <PageHeader title="New position" description="Define the role. You can paste the job post now or add it later to draft a rubric." />

                <form
                    className="space-y-5"
                    onSubmit={(e) => {
                        e.preventDefault();
                        post('/positions');
                    }}
                >
                    <div className="space-y-2">
                        <Label htmlFor="title">Title</Label>
                        <Input id="title" value={data.title} onChange={(e) => setData('title', e.target.value)} autoFocus />
                        {errors.title && <p className="text-destructive text-sm">{errors.title}</p>}
                    </div>

                    <div className="space-y-2">
                        <Label htmlFor="description">Description</Label>
                        <Textarea id="description" value={data.description} onChange={(e) => setData('description', e.target.value)} />
                        {errors.description && <p className="text-destructive text-sm">{errors.description}</p>}
                    </div>

                    <div className="space-y-2">
                        <Label htmlFor="job_post">Job post (optional)</Label>
                        <Textarea
                            id="job_post"
                            className="min-h-40 font-mono text-xs"
                            placeholder="Paste the full job posting here — SURI uses it to draft the rubric."
                            value={data.job_post}
                            onChange={(e) => setData('job_post', e.target.value)}
                        />
                        {errors.job_post && <p className="text-destructive text-sm">{errors.job_post}</p>}
                    </div>

                    <div className="flex items-center gap-3">
                        <Button type="submit" disabled={processing}>
                            {processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                            Create position
                        </Button>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
