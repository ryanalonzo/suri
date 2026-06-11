import { toast } from '@/components/ui/toast';
import { type SharedData } from '@/types';
import { usePage } from '@inertiajs/react';
import { useEffect } from 'react';

/**
 * Bridges server-side Inertia flash messages to client toasts. Laravel controllers
 * redirect with `->with('success'|'error'|'info', '...')`; this surfaces them once
 * per navigation. Mounted in the app layout.
 */
export function useFlashToasts() {
    const { flash } = usePage<SharedData>().props;

    useEffect(() => {
        if (flash?.success) {
            toast.success(flash.success);
        }
        if (flash?.error) {
            toast.error(flash.error);
        }
        if (flash?.info) {
            toast.info(flash.info);
        }
    }, [flash]);
}
