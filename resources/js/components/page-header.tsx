import { type ReactNode } from 'react';

interface PageHeaderProps {
    title: string;
    description?: string;
    /** Right-aligned actions (buttons, menus). */
    actions?: ReactNode;
}

/**
 * Standard page-header pattern: display-font title, optional description, and
 * right-aligned actions. Use at the top of every content page for consistent
 * hierarchy (see docs/DESIGN_DIRECTION.md).
 */
export function PageHeader({ title, description, actions }: PageHeaderProps) {
    return (
        <header className="border-border flex flex-col gap-3 border-b pb-4 sm:flex-row sm:items-center sm:justify-between">
            <div className="space-y-1">
                <h1 className="font-display text-foreground text-2xl font-semibold tracking-tight">{title}</h1>
                {description && <p className="text-muted-foreground text-sm">{description}</p>}
            </div>
            {actions && <div className="flex shrink-0 items-center gap-2">{actions}</div>}
        </header>
    );
}
