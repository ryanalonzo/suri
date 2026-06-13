import { Button } from '@/components/ui/button';
import { type SharedData } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { CheckCircle2, LoaderCircle } from 'lucide-react';
import { useState } from 'react';

interface ConsentCopy {
    title: string;
    intro: string;
    bullets: string[];
    rights: string;
    affirmation: string;
    decline: string;
}

interface ConsentProps {
    token: string;
    locale: 'en' | 'tl';
    organizationName: string;
    candidateName: string;
    alreadyConsented: boolean;
    copy: ConsentCopy;
    consentTextVersion: string;
}

export default function ConsentShow({ token, locale, organizationName, candidateName, alreadyConsented, copy }: ConsentProps) {
    const { flash } = usePage<SharedData>().props;
    const [declined, setDeclined] = useState(false);
    const form = useForm({ affirm: false as boolean, locale });

    const done = alreadyConsented || Boolean(flash?.success);

    return (
        <div className="bg-background text-foreground min-h-screen">
            <Head title={copy.title} />
            <div className="mx-auto flex min-h-screen w-full max-w-md flex-col px-5 py-8">
                <div className="flex items-center justify-between">
                    <span className="font-display text-lg font-semibold tracking-tight">SURI</span>
                    <div className="flex gap-1 text-xs">
                        <button
                            onClick={() => router.get(`/consent/${token}`, { lang: 'en' }, { preserveScroll: true })}
                            className={`rounded px-2 py-1 ${locale === 'en' ? 'bg-accent font-medium' : 'text-muted-foreground'}`}
                        >
                            English
                        </button>
                        <button
                            onClick={() => router.get(`/consent/${token}`, { lang: 'tl' }, { preserveScroll: true })}
                            className={`rounded px-2 py-1 ${locale === 'tl' ? 'bg-accent font-medium' : 'text-muted-foreground'}`}
                        >
                            Tagalog
                        </button>
                    </div>
                </div>

                {done ? (
                    <div className="mt-16 flex flex-1 flex-col items-center text-center">
                        <CheckCircle2 className="text-verified h-12 w-12" />
                        <h1 className="font-display mt-4 text-xl font-semibold">{locale === 'tl' ? 'Salamat!' : 'Thank you!'}</h1>
                        <p className="text-muted-foreground mt-2 text-sm">
                            {locale === 'tl'
                                ? 'Naitala na ang iyong pahintulot. Maaari mo nang isara ang pahinang ito.'
                                : 'Your consent has been recorded. You can close this page.'}
                        </p>
                    </div>
                ) : declined ? (
                    <div className="mt-16 flex flex-1 flex-col items-center text-center">
                        <h1 className="font-display mt-4 text-xl font-semibold">{locale === 'tl' ? 'Naunawaan namin.' : 'Understood.'}</h1>
                        <p className="text-muted-foreground mt-2 text-sm">
                            {locale === 'tl'
                                ? 'Hindi ka pumayag, kaya walang ire-record. Maaari kang makipag-ugnayan sa organisasyon kung may tanong.'
                                : 'You did not consent, so nothing will be recorded. You may contact the organization with any questions.'}
                        </p>
                    </div>
                ) : (
                    <div className="mt-6 flex flex-1 flex-col">
                        <h1 className="font-display text-2xl font-semibold tracking-tight">{copy.title}</h1>
                        <p className="text-muted-foreground mt-3 text-sm">{copy.intro}</p>

                        <ul className="mt-5 space-y-3">
                            {copy.bullets.map((b, i) => (
                                <li key={i} className="text-foreground/90 flex gap-2 text-sm">
                                    <span className="text-primary mt-1">•</span>
                                    <span>{b}</span>
                                </li>
                            ))}
                        </ul>

                        <p className="text-muted-foreground mt-5 text-xs leading-relaxed">{copy.rights}</p>

                        <form
                            className="mt-6 space-y-4"
                            onSubmit={(e) => {
                                e.preventDefault();
                                form.post(`/consent/${token}`);
                            }}
                        >
                            <label className="border-border flex items-start gap-3 rounded-lg border p-3 text-sm">
                                <input
                                    type="checkbox"
                                    className="mt-0.5 h-4 w-4"
                                    checked={form.data.affirm}
                                    onChange={(e) => form.setData('affirm', e.target.checked)}
                                />
                                <span>{copy.affirmation}</span>
                            </label>
                            {form.errors.affirm && (
                                <p className="text-destructive text-sm">
                                    {locale === 'tl' ? 'Kailangang lagyan ng check para magpatuloy.' : 'Please tick the box to continue.'}
                                </p>
                            )}

                            <div className="flex flex-col gap-2">
                                <Button type="submit" disabled={form.processing || !form.data.affirm} className="w-full">
                                    {form.processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                                    {locale === 'tl' ? 'Pumapayag ako' : 'I consent'}
                                </Button>
                                <Button type="button" variant="ghost" className="w-full" onClick={() => setDeclined(true)}>
                                    {copy.decline}
                                </Button>
                            </div>
                        </form>

                        <p className="text-muted-foreground mt-auto pt-8 text-center text-xs">
                            {candidateName} · {organizationName}
                        </p>
                    </div>
                )}
            </div>
        </div>
    );
}
