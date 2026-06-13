import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';

interface InterviewForm {
    position_id: string;
    candidate_name: string;
    candidate_email: string;
    scheduled_at: string;
    [key: string]: string;
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Interviews', href: '/interviews' },
    { title: 'New', href: '/interviews/create' },
];

export default function InterviewCreate({ positions }: { positions: Array<{ id: number; title: string }> }) {
    const { data, setData, post, processing, errors } = useForm<InterviewForm>({
        position_id: positions[0] ? String(positions[0].id) : '',
        candidate_name: '',
        candidate_email: '',
        scheduled_at: '',
    });

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="New interview" />
            <div className="mx-auto flex w-full max-w-2xl flex-1 flex-col gap-6 p-4">
                <PageHeader title="New interview" description="Minimal candidate details by design — name and optional email only." />

                {positions.length === 0 ? (
                    <p className="text-muted-foreground text-sm">Create a position first, then you can schedule an interview against it.</p>
                ) : (
                    <form
                        className="space-y-5"
                        onSubmit={(e) => {
                            e.preventDefault();
                            post('/interviews');
                        }}
                    >
                        <div className="space-y-2">
                            <Label htmlFor="position_id">Position</Label>
                            <select
                                id="position_id"
                                className="border-input focus-visible:ring-ring/50 h-9 w-full rounded-md border bg-transparent px-3 text-sm outline-none focus-visible:ring-[3px]"
                                value={data.position_id}
                                onChange={(e) => setData('position_id', e.target.value)}
                            >
                                {positions.map((p) => (
                                    <option key={p.id} value={p.id}>
                                        {p.title}
                                    </option>
                                ))}
                            </select>
                            {errors.position_id && <p className="text-destructive text-sm">{errors.position_id}</p>}
                        </div>

                        <div className="space-y-2">
                            <Label htmlFor="candidate_name">Candidate name</Label>
                            <Input
                                id="candidate_name"
                                value={data.candidate_name}
                                onChange={(e) => setData('candidate_name', e.target.value)}
                                autoFocus
                            />
                            {errors.candidate_name && <p className="text-destructive text-sm">{errors.candidate_name}</p>}
                        </div>

                        <div className="space-y-2">
                            <Label htmlFor="candidate_email">Candidate email (optional)</Label>
                            <Input
                                id="candidate_email"
                                type="email"
                                value={data.candidate_email}
                                onChange={(e) => setData('candidate_email', e.target.value)}
                            />
                            {errors.candidate_email && <p className="text-destructive text-sm">{errors.candidate_email}</p>}
                        </div>

                        <div className="space-y-2">
                            <Label htmlFor="scheduled_at">Scheduled (optional)</Label>
                            <Input
                                id="scheduled_at"
                                type="datetime-local"
                                value={data.scheduled_at}
                                onChange={(e) => setData('scheduled_at', e.target.value)}
                            />
                        </div>

                        <Button type="submit" disabled={processing}>
                            {processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                            Create interview
                        </Button>
                    </form>
                )}
            </div>
        </AppLayout>
    );
}
