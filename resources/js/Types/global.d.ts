import type { User } from '@/Types/models';

declare module 'vite/client' {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
    }
}

/** Props shared with every page by app/Http/Middleware/HandleInertiaRequests.php. */
declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: {
                user: User | null;
            };
            flash: {
                /** Fortify's messages, such as "We have emailed your password reset link." */
                status: string | null;
                /** The app's own confirmations, such as 'Added "Ars Technica".' */
                success: string | null;
            };
        };
    }
}

export {};
