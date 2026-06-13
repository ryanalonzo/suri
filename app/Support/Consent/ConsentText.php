<?php

declare(strict_types=1);

namespace App\Support\Consent;

/**
 * Versioned candidate-consent copy (English + Tagalog). `consent_records` stores
 * which VERSION a candidate saw, so this text must never be edited in place —
 * bump VERSION and add a new block, keeping old versions resolvable for disputes
 * (Phase 2 compliance note D1, minimal form).
 *
 * DRAFTED IN-HOUSE, RA 10173-aligned. Flagged for formal legal review before
 * production launch (Phase 12 external counsel).
 *
 * CHANGELOG
 *  - v1 (2026-06-12): Initial bilingual consent for the candidate_link flow.
 */
final class ConsentText
{
    public const VERSION = 'v1';

    /**
     * @return array{title: string, intro: string, bullets: list<string>, rights: string, affirmation: string, decline: string}
     */
    public static function for(string $locale, string $organizationName, string $retentionPeriod): array
    {
        return $locale === 'tl'
            ? self::tagalog($organizationName, $retentionPeriod)
            : self::english($organizationName, $retentionPeriod);
    }

    /**
     * @return array{title: string, intro: string, bullets: list<string>, rights: string, affirmation: string, decline: string}
     */
    private static function english(string $org, string $retention): array
    {
        return [
            'title' => 'Consent to record and evaluate your interview',
            'intro' => "{$org} would like to record your upcoming interview and use SURI, an AI tool, to help evaluate your answers. Please read this before you continue. Your consent is voluntary.",
            'bullets' => [
                'What we collect: an audio recording of the interview and a written transcript of it.',
                "Why: to help {$org} review your answers fairly and consistently. SURI assists the evaluation — a person at {$org} makes the hiring decision, not the AI.",
                "How you're assessed: on the substance of your answers. Your accent, fluency, or whether you answer in English, Tagalog, or a mix is never scored against you.",
                "How long we keep it: your recording and transcript are kept for {$retention}, then permanently deleted.",
                "Who can see it: only authorized staff at {$org}. Your data is not sold or used to train AI models.",
            ],
            'rights' => 'Your rights under the Data Privacy Act (RA 10173): you may ask to see your data, ask us to correct it, withdraw your consent, or ask us to delete it at any time — contact the organization that invited you. Withdrawing later does not affect processing already done with your consent.',
            'affirmation' => 'I have read and understood the above, and I voluntarily consent to the recording, transcription, and AI-assisted evaluation of my interview.',
            'decline' => "I don't consent",
        ];
    }

    /**
     * @return array{title: string, intro: string, bullets: list<string>, rights: string, affirmation: string, decline: string}
     */
    private static function tagalog(string $org, string $retention): array
    {
        return [
            'title' => 'Pahintulot na i-record at suriin ang iyong interview',
            'intro' => "Nais ng {$org} na i-record ang iyong paparating na interview at gamitin ang SURI, isang AI tool, para tumulong sa pagsusuri ng iyong mga sagot. Pakibasa muna ito bago magpatuloy. Boluntaryo ang iyong pahintulot.",
            'bullets' => [
                'Ano ang kinokolekta: isang audio recording ng interview at nakasulat na transcript nito.',
                "Bakit: para matulungan ang {$org} na suriin ang iyong mga sagot nang patas at pare-pareho. Tumutulong lang ang SURI sa pagsusuri — isang tao sa {$org} ang gumagawa ng desisyon sa pagkuha, hindi ang AI.",
                'Paano ka sinusuri: base sa nilalaman ng iyong mga sagot. Hindi kailanman ibinabawas sa iyo ang iyong accent, fluency, o kung sumasagot ka sa Ingles, Tagalog, o halo.',
                "Gaano katagal itatago: ang iyong recording at transcript ay itatago nang {$retention}, pagkatapos ay permanenteng buburahin.",
                "Sino ang makakakita: mga awtorisadong tauhan lang ng {$org}. Hindi ibinebenta ang iyong datos o ginagamit para mag-train ng AI models.",
            ],
            'rights' => 'Ang iyong mga karapatan sa ilalim ng Data Privacy Act (RA 10173): maaari mong hilingin na makita ang iyong datos, itama ito, bawiin ang iyong pahintulot, o hilingin na burahin ito anumang oras — makipag-ugnayan sa organisasyong nag-imbita sa iyo. Ang pagbawi mamaya ay hindi nakakaapekto sa pagproseso na nagawa na nang may pahintulot mo.',
            'affirmation' => 'Nabasa at naunawaan ko ang nasa itaas, at kusang-loob akong pumapayag sa pag-record, pag-transcribe, at AI-assisted na pagsusuri ng aking interview.',
            'decline' => 'Hindi ako pumapayag',
        ];
    }
}
