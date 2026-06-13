import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem, type Interview } from '@/types';
import { Head, useForm } from '@inertiajs/react';
import { CheckCircle2, Copy, LoaderCircle, ShieldCheck, Upload } from 'lucide-react';
import { useState } from 'react';

interface ShowProps {
    interview: Interview;
    consentUrl: string | null;
    hasConsent: boolean;
}

export default function InterviewShow({ interview, consentUrl, hasConsent }: ShowProps) {
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Interviews', href: '/interviews' },
        { title: interview.candidate_name, href: `/interviews/${interview.id}` },
    ];

    const [copied, setCopied] = useState(false);
    const upload = useForm<{ recording: File | null }>({ recording: null });
    const recordings = interview.recordings ?? [];

    const copyLink = async () => {
        if (!consentUrl) return;
        await navigator.clipboard.writeText(consentUrl);
        setCopied(true);
        setTimeout(() => setCopied(false), 2000);
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={interview.candidate_name} />
            <div className="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-6 p-4">
                <PageHeader title={interview.candidate_name} description={interview.position?.title} actions={<Badge>{interview.status}</Badge>} />

                {/* Consent */}
                <section className="border-border bg-card rounded-xl border p-5">
                    <div className="flex items-center gap-2">
                        <ShieldCheck className={`h-5 w-5 ${hasConsent ? 'text-verified' : 'text-muted-foreground'}`} />
                        <h2 className="font-display text-foreground text-base font-semibold">Candidate consent</h2>
                    </div>

                    {hasConsent ? (
                        <p className="text-verified mt-2 text-sm">Consent captured. Recording is unlocked.</p>
                    ) : (
                        <div className="mt-2 space-y-3">
                            <p className="text-muted-foreground text-sm">
                                Share this link with the candidate. They consent on their phone before any recording is allowed.
                            </p>
                            {consentUrl && (
                                <div className="flex items-center gap-2">
                                    <Input readOnly value={consentUrl} className="font-mono text-xs" />
                                    <Button type="button" variant="outline" onClick={copyLink}>
                                        {copied ? <CheckCircle2 className="text-verified h-4 w-4" /> : <Copy className="h-4 w-4" />}
                                        {copied ? 'Copied' : 'Copy'}
                                    </Button>
                                </div>
                            )}
                        </div>
                    )}
                </section>

                {/* Recording intake — gated on consent */}
                <section className="border-border bg-card rounded-xl border p-5">
                    <h2 className="font-display text-foreground text-base font-semibold">Recording</h2>
                    {!hasConsent ? (
                        <p className="text-muted-foreground mt-2 text-sm">Upload is locked until the candidate consents — by design (DPA).</p>
                    ) : (
                        <form
                            className="mt-3 space-y-3"
                            onSubmit={(e) => {
                                e.preventDefault();
                                upload.post(`/interviews/${interview.id}/recordings`, {
                                    forceFormData: true,
                                    onSuccess: () => upload.reset('recording'),
                                });
                            }}
                        >
                            <Input
                                type="file"
                                accept="audio/mpeg,audio/mp4,audio/x-m4a,audio/wav,audio/x-wav,audio/webm"
                                onChange={(e) => upload.setData('recording', e.target.files?.[0] ?? null)}
                            />
                            {upload.errors.recording && <p className="text-destructive text-sm">{upload.errors.recording}</p>}
                            <Button type="submit" disabled={upload.processing || !upload.data.recording}>
                                {upload.processing ? <LoaderCircle className="h-4 w-4 animate-spin" /> : <Upload className="h-4 w-4" />}
                                Upload recording
                            </Button>
                        </form>
                    )}

                    {recordings.length > 0 && (
                        <ul className="mt-4 space-y-2">
                            {recordings.map((r) => (
                                <li key={r.id} className="border-border flex items-center justify-between rounded-md border px-3 py-2 text-sm">
                                    <span className="text-foreground">{r.original_filename ?? `recording #${r.id}`}</span>
                                    <span className="text-muted-foreground font-mono text-xs">
                                        {r.size_bytes ? `${Math.round(r.size_bytes / 1024)} KB` : ''}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>
        </AppLayout>
    );
}
