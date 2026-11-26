import { usePage } from '@inertiajs/vue3';
import type { Auth } from '@/types';

/**
 * Whether the signed-in user may void a chart entry. Students may void only
 * what they charted; instructors and administrators may void any entry.
 * Mirrors the check the server makes, so the void control only shows where
 * it will work.
 */
export function useCanVoidEntry(): (authorId: number) => boolean {
    const page = usePage<{ auth: Auth }>();

    return (authorId: number): boolean => {
        const user = page.props.auth.user;

        return user.role !== 'student' || user.id === authorId;
    };
}
