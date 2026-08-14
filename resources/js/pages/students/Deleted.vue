<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { MoreHorizontal, RotateCcw } from 'lucide-vue-next';
import ChartPanel from '@/components/ChartPanel.vue';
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
import studentsRoutes from '@/routes/students';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Students', href: studentsRoutes.index() },
            { title: 'Removed', href: studentsRoutes.deleted() },
        ],
    },
});

type Student = { id: number; name: string; email: string };

defineProps<{
    students: {
        data: Student[];
        links: { url: string | null; label: string; active: boolean }[];
        from: number | null;
        to: number | null;
        total: number;
    };
}>();

const restore = (student: Student) => {
    if (confirm(`Return ${student.name} to your roster?`)) {
        router.post(
            studentsRoutes.restore(student.id).url,
            {},
            { preserveScroll: true },
        );
    }
};
</script>

<template>
    <Head title="Removed students" />

    <div class="flex flex-1 flex-col gap-5">
        <PageHeader
            eyebrow="Roster"
            title="Students"
            description="Students you supervise and the invitations you have sent."
        />

        <div>
            <StudentNav />

            <ChartPanel class="rounded-t-none border-t-0" flush>
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Name</TableHead>
                            <TableHead>Email</TableHead>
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
                                        <DropdownMenuItem
                                            @select="restore(student)"
                                        >
                                            <RotateCcw class="size-4" /> Restore
                                        </DropdownMenuItem>
                                    </DropdownMenuContent>
                                </DropdownMenu>
                            </TableCell>
                        </TableRow>
                        <TableEmpty
                            v-if="students.data.length === 0"
                            :colspan="3"
                        >
                            No students have been removed.
                        </TableEmpty>
                    </TableBody>
                </Table>

                <Pagination :paginator="students" />
            </ChartPanel>
        </div>
    </div>
</template>
