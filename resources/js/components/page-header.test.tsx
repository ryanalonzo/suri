import { PageHeader } from '@/components/page-header';
import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

describe('PageHeader', () => {
    it('renders the title as a level-1 heading', () => {
        render(<PageHeader title="Scorecards" />);

        expect(screen.getByRole('heading', { level: 1, name: 'Scorecards' })).toBeInTheDocument();
    });

    it('renders the description when provided', () => {
        render(<PageHeader title="Scorecards" description="Evidence-linked results" />);

        expect(screen.getByText('Evidence-linked results')).toBeInTheDocument();
    });

    it('renders actions when provided', () => {
        render(<PageHeader title="Scorecards" actions={<button>New</button>} />);

        expect(screen.getByRole('button', { name: 'New' })).toBeInTheDocument();
    });
});
