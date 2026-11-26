import { usePage } from '@inertiajs/vue3';
import {
    Activity,
    ClipboardList,
    GraduationCap,
    LayoutGrid,
    Users,
} from 'lucide-vue-next';
import type { ComputedRef } from 'vue';
import { computed } from 'vue';
import { dashboard } from '@/routes';
import activity from '@/routes/activity';
import patients from '@/routes/patients';
import students from '@/routes/students';
import teachers from '@/routes/teachers';
import type { Auth, NavItem, NavSection } from '@/types';

/**
 * The chart's navigation, grouped the way the work is: what you document on,
 * and who you supervise. Sections are shared by the toolbar and the rail so
 * the two can never drift apart.
 */
export function useNavigation(): {
    sections: ComputedRef<NavSection[]>;
    items: ComputedRef<NavItem[]>;
} {
    const page = usePage<{ auth: Auth }>();
    const abilities = computed(() => page.props.auth?.abilities);

    const sections = computed<NavSection[]>(() => {
        const result: NavSection[] = [
            {
                title: 'Chart',
                items: [
                    { title: 'Dashboard', href: dashboard(), icon: LayoutGrid },
                    {
                        title: 'Patients',
                        href: patients.index(),
                        icon: ClipboardList,
                    },
                ],
            },
        ];

        const roster: NavItem[] = [];

        if (abilities.value?.viewStudentPages) {
            roster.push({
                title: 'Students',
                href: students.index(),
                icon: GraduationCap,
            });
            roster.push({
                title: 'Activity',
                href: activity.index(),
                icon: Activity,
            });
        }

        if (abilities.value?.viewTeacherPages) {
            roster.push({
                title: 'Instructors',
                href: teachers.index(),
                icon: Users,
            });
        }

        if (roster.length > 0) {
            result.push({ title: 'Roster', items: roster });
        }

        return result;
    });

    const items = computed<NavItem[]>(() =>
        sections.value.flatMap((section) => section.items),
    );

    return { sections, items };
}
