import { LucideIcon } from 'lucide-react';

export interface Auth {
    user: User;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavGroup {
    title: string;
    items: NavItem[];
}

export interface NavItem {
    title: string;
    url: string;
    icon?: LucideIcon | null;
    isActive?: boolean;
}

export interface FlashMessages {
    success?: string;
    error?: string;
    info?: string;
}

export interface SharedData {
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    flash: FlashMessages;
    [key: string]: unknown;
}

export type UserRole = 'admin' | 'recruiter';

export type PositionStatus = 'draft' | 'open' | 'closed' | 'archived';
export type CompetencyCriticality = 'must_verify' | 'should_verify' | 'nice_to_have';
export type RubricStatus = 'draft' | 'expert_reviewed' | 'live' | 'archived';

export interface Rubric {
    id: number;
    competency_id: number;
    version: number;
    status: RubricStatus;
    source: 'ai_drafted' | 'human_authored';
    scoring_guide: ScoringGuide | null;
    model_answers: Record<string, string> | null;
    reviewed_at: string | null;
    created_at: string;
}

export interface ScoringGuide {
    scale_min: number;
    scale_max: number;
    anchors: Array<{ score: number; depth: number; behavior: string }>;
}

export interface Competency {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    criticality: CompetencyCriticality;
    weight: number;
    job_post_reference: string | null;
    display_order: number;
    rubrics?: Rubric[];
}

export interface Position {
    id: number;
    title: string;
    description: string | null;
    job_post: string | null;
    status: PositionStatus;
    created_at: string;
    competencies_count?: number;
    competencies?: Competency[];
}

export type InterviewStatus = 'draft' | 'consented' | 'recorded' | 'transcribing' | 'evaluating' | 'complete' | 'archived' | 'failed';

export interface Recording {
    id: number;
    original_filename: string | null;
    mime_type: string | null;
    size_bytes: number | null;
    created_at: string;
}

export interface Interview {
    id: number;
    position_id: number;
    candidate_name: string;
    candidate_email: string | null;
    status: InterviewStatus;
    scheduled_at: string | null;
    created_at: string;
    position?: { id: number; title: string };
    recordings?: Recording[];
}

export interface RubricQuestionNode {
    id: number;
    parent_question_id: number | null;
    depth_level: number;
    question_text: string;
    read_aloud_text: string | null;
    intent: string | null;
    trigger_condition: string | null;
    expected_signals: {
        concepts?: string[];
        methods?: string[];
        taglish_anchors?: string[];
    } | null;
    red_flags: {
        bluff_markers?: string[];
        wrong_methods?: string[];
        evasions?: string[];
    } | null;
    children: RubricQuestionNode[];
}

export interface User {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    role: UserRole;
    organization_id: number | null;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown; // This allows for additional properties...
}
