import { useAppearance } from '@/hooks/use-appearance';
import { Toaster as SonnerToaster } from 'sonner';

/**
 * App-wide toast surface. Themed to follow SURI's appearance setting and design
 * tokens. Mount once near the app root; fire toasts with `toast()` from sonner.
 *
 * Convention (see docs/DESIGN_DIRECTION.md): toasts are for async *outcomes*
 * (success / error / loading), never for form-field validation — those render
 * inline beneath the field.
 */
export function Toaster() {
    const { appearance } = useAppearance();

    return (
        <SonnerToaster
            theme={appearance}
            position="bottom-right"
            richColors
            closeButton
            toastOptions={{
                classNames: {
                    toast: 'font-sans',
                },
            }}
        />
    );
}

export { toast } from 'sonner';
