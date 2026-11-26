<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Eye, LogIn, MoreHorizontal, Trash2 } from 'lucide-vue-next';
import { computed } from 'vue';
import ChartPanel from '@/components/ChartPanel.vue';
import ImportStudentsDialog from '@/components/ImportStudentsDialog.vue';
import InviteStudentDialog from '@/components/InviteStudentDialog.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import StudentNav from '@/components/StudentNav.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Table,
    TableBody,
    TableCell,
    TableEmpty,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { chartDateTime, sinceLabel } from '@/lib/clinical';
import impersonate from '@/routes/impersonate';
import studentsRoutes from '@/routes/students';
import type { Auth } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Students', href: studentsRoutes.index() }],
    },
});

type Student = {
    id: number;
    name: string;
    email: string;
    last_login_at: string | null;
};

defineProps<{
    students: {
        data: Student[];
        links: { url: string | null; label: string; active: boolean }[];
        from: number | null;
        to: number | null;
        total: number;
    };
}>();

const page = usePage<{ auth: Auth }>();

/** Switching users is a local development aid; hidden everywhere else. */
const canImpersonate = computed(
    () => page.props.auth?.abilities?.impersonate ?? false,
);

const signInAs = (student: Student) => {
    router.post(impersonate.store(student.id).url);
};

const remove = (student: Student) => {
    if (confirm(`Remove ${student.name} from your roster?`)) {
        router.delete(studentsRoutes.destroy(student.id).url, {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <Head title="Students" />

    <div class="flex flex-1 flex-col gap-5">
        <PageHeader
            eyebrow="Roster"
            title="Students"
            description="Students you supervise and the invitations you have sent."
        >
            <template #actions>
                <div class="flex items-center gap-2">
                    <ImportStudentsDialog />
                    <InviteStudentDialog />
                </div>
            </template>
        </PageHeader>

        <div>
            <StudentNav />

            <ChartPanel class="rounded-t-none border-t-0" flush>
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Name</TableHead>
                            <TableHead>Email</TableHead>
                            <TableHead>Last signed in</TableHead>
                            <TableHead class="w-12"></TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow
                            v-for="student in students.data"
                            :key="student.id"
                        >
                            <TableCell class="font-medium">
                                {{ student.name }}
                            </TableCell>
                            <TableCell class="text-muted-foreground">{{
                                student.email
                            }}</TableCell>
                            <TableCell>
                                <template v-if="student.last_login_at">
                                    <div class="text-sm">
                                        {{ sinceLabel(student.last_login_at) }}
                                    </div>
                                    <div
                                        class="clinical-num text-xs text-muted-foreground"
                                    >
                                        {{
                                            chartDateTime(student.last_login_at)
                                        }}
                                    </div>
                                </template>
                                <span
                                    v-else
                                    class="text-sm text-muted-foreground"
                                    >Never</span
                                >
                            </TableCell>
                            <TableCell class="text-right">
                                <DropdownMenu>
                                    <DropdownMenuTrigger as-child>
                                        <Button variant="ghost" size="icon-sm">
                                            <MoreHorizontal class="size-4" />
                                            <span class="sr-only"
                                                >Actions for
                                                {{ student.name }}</span
                                            >
                                        </Button>
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent align="end">
                                        <DropdownMenuItem as-child>
                                            <Link
                                                :href="
                                                    studentsRoutes.show(
                                                        student.id,
                                                    ).url
                                                "
                                            >
                                                <Eye class="size-4" /> Open
                                                record
                                            </Link>
                                        </DropdownMenuItem>
                                        <DropdownMenuItem
                                            v-if="canImpersonate"
                                            @select="signInAs(student)"
                                        >
                                            <LogIn class="size-4" /> Sign in as
                                        </DropdownMenuItem>
                                        <DropdownMenuItem
                                            variant="destructive"
                                            @select="remove(student)"
                                        >
                                            <Trash2 class="size-4" /> Remove
                                        </DropdownMenuItem>
                                    </DropdownMenuContent>
                                </DropdownMenu>
                            </TableCell>
                        </TableRow>
                        <TableEmpty
                            v-if="students.data.length === 0"
                            :colspan="4"
                        >
                            No students on your roster yet. Send an invitation
                            to add one.
                        </TableEmpty>
                    </TableBody>
                </Table>

                <Pagination :paginator="students" />
            </ChartPanel>
        </div>
    </div>
</template>
