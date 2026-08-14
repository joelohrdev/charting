<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import ChartPanel from '@/components/ChartPanel.vue';
import InviteTeacherDialog from '@/components/InviteTeacherDialog.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import TeacherNav from '@/components/TeacherNav.vue';
import { Badge } from '@/components/ui/badge';
import {
    Table,
    TableBody,
    TableCell,
    TableEmpty,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import teachersRoutes from '@/routes/teachers';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Instructors', href: teachersRoutes.index() }],
    },
});

type Teacher = {
    id: number;
    name: string;
    email: string;
    is_admin: boolean;
    students_count: number;
};

defineProps<{
    teachers: {
        data: Teacher[];
        links: { url: string | null; label: string; active: boolean }[];
        from: number | null;
        to: number | null;
        total: number;
    };
}>();
</script>

<template>
    <Head title="Instructors" />

    <div class="flex flex-1 flex-col gap-5">
        <PageHeader
            eyebrow="Roster"
            title="Instructors"
            description="Everyone who can supervise students and open patient records."
        >
            <template #actions>
                <InviteTeacherDialog />
            </template>
        </PageHeader>

        <div>
            <TeacherNav />

            <ChartPanel class="rounded-t-none border-t-0" flush>
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Name</TableHead>
                            <TableHead>Email</TableHead>
                            <TableHead class="text-right">Students</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow
                            v-for="teacher in teachers.data"
                            :key="teacher.id"
                        >
                            <TableCell>
                                <span class="inline-flex items-center gap-2">
                                    <span class="font-medium">{{
                                        teacher.name
                                    }}</span>
                                    <Badge
                                        v-if="teacher.is_admin"
                                        variant="info"
                                        >Admin</Badge
                                    >
                                </span>
                            </TableCell>
                            <TableCell class="text-muted-foreground">{{
                                teacher.email
                            }}</TableCell>
                            <TableCell class="text-right clinical-num">{{
                                teacher.students_count
                            }}</TableCell>
                        </TableRow>
                        <TableEmpty
                            v-if="teachers.data.length === 0"
                            :colspan="3"
                        >
                            No instructors have an account yet.
                        </TableEmpty>
                    </TableBody>
                </Table>

                <Pagination :paginator="teachers" />
            </ChartPanel>
        </div>
    </div>
</template>
