<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import ChartPanel from '@/components/ChartPanel.vue';
import InviteTeacherDialog from '@/components/InviteTeacherDialog.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import TeacherNav from '@/components/TeacherNav.vue';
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
        breadcrumbs: [
            { title: 'Instructors', href: teachersRoutes.index() },
            { title: 'Invited', href: teachersRoutes.invites() },
        ],
    },
});

type Invitation = { id: number; email: string; role: string };

defineProps<{
    invitations: {
        data: Invitation[];
        links: { url: string | null; label: string; active: boolean }[];
        from: number | null;
        to: number | null;
        total: number;
    };
}>();
</script>

<template>
    <Head title="Invited instructors" />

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
                            <TableHead>Email</TableHead>
                            <TableHead>Role</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow
                            v-for="invitation in invitations.data"
                            :key="invitation.id"
                        >
                            <TableCell class="font-medium">
                                {{ invitation.email }}
                            </TableCell>
                            <TableCell
                                class="text-muted-foreground capitalize"
                                >{{ invitation.role }}</TableCell
                            >
                        </TableRow>
                        <TableEmpty
                            v-if="invitations.data.length === 0"
                            :colspan="2"
                        >
                            No invitations are outstanding.
                        </TableEmpty>
                    </TableBody>
                </Table>

                <Pagination :paginator="invitations" />
            </ChartPanel>
        </div>
    </div>
</template>
