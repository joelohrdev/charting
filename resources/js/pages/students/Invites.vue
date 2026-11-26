<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Mail, MoreHorizontal, Trash2 } from 'lucide-vue-next';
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
import { chartDate } from '@/lib/clinical';
import invitationsRoutes from '@/routes/invitations';
import studentsRoutes from '@/routes/students';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Students', href: studentsRoutes.index() },
            { title: 'Invited', href: studentsRoutes.invites() },
        ],
    },
});

type Invitation = { id: number; email: string; created_at: string };

defineProps<{
    invitations: {
        data: Invitation[];
        links: { url: string | null; label: string; active: boolean }[];
        from: number | null;
        to: number | null;
        total: number;
    };
}>();

const resend = (invitation: Invitation) => {
    if (confirm(`Send this invitation to ${invitation.email} again?`)) {
        router.post(
            invitationsRoutes.resend(invitation.id).url,
            {},
            { preserveScroll: true },
        );
    }
};

const remove = (invitation: Invitation) => {
    if (confirm(`Withdraw the invitation to ${invitation.email}?`)) {
        router.delete(invitationsRoutes.destroy(invitation.id).url, {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <Head title="Invited students" />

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
                            <TableHead>Email</TableHead>
                            <TableHead>Sent</TableHead>
                            <TableHead class="w-12"></TableHead>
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
                                class="clinical-num text-muted-foreground"
                            >
                                {{ chartDate(invitation.created_at) }}
                            </TableCell>
                            <TableCell class="text-right">
                                <DropdownMenu>
                                    <DropdownMenuTrigger as-child>
                                        <Button variant="ghost" size="icon-sm">
                                            <MoreHorizontal class="size-4" />
                                            <span class="sr-only"
                                                >Actions for
                                                {{ invitation.email }}</span
                                            >
                                        </Button>
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent align="end">
                                        <DropdownMenuItem
                                            @select="resend(invitation)"
                                        >
                                            <Mail class="size-4" /> Send again
                                        </DropdownMenuItem>
                                        <DropdownMenuItem
                                            variant="destructive"
                                            @select="remove(invitation)"
                                        >
                                            <Trash2 class="size-4" /> Withdraw
                                        </DropdownMenuItem>
                                    </DropdownMenuContent>
                                </DropdownMenu>
                            </TableCell>
                        </TableRow>
                        <TableEmpty
                            v-if="invitations.data.length === 0"
                            :colspan="3"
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
