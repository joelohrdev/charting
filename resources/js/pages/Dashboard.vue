<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import ChartPanel from '@/components/ChartPanel.vue';
import DataTile from '@/components/DataTile.vue';
import PageHeader from '@/components/PageHeader.vue';
import {
    Table,
    TableBody,
    TableCell,
    TableEmpty,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { dashboard } from '@/routes';
import studentsRoutes from '@/routes/students';

type StudentRow = {
    id: number;
    name: string;
    email: string;
    patients_count: number;
    vitals_count: number;
    intakes_count: number;
    adls_count: number;
    total_entries: number;
};

type Props = {
    role: 'admin' | 'teacher' | 'student';
    days: number;
    students?: StudentRow[];
    metrics?: Record<string, number>;
};

const props = defineProps<Props>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
    },
});

const students = computed<StudentRow[]>(() => props.students ?? []);

const totalEntries = computed(() =>
    students.value.reduce((total, row) => total + row.total_entries, 0),
);

const documentingCount = computed(
    () => students.value.filter((row) => row.total_entries > 0).length,
);

const averagePerDocumenting = computed(() =>
    documentingCount.value > 0
        ? (totalEntries.value / documentingCount.value).toFixed(1)
        : '0.0',
);

/** The busiest student sets the scale for the volume bars. */
const busiest = computed(() =>
    Math.max(1, ...students.value.map((row) => row.total_entries)),
);

const rankedStudents = computed(() =>
    [...students.value].sort((a, b) => b.total_entries - a.total_entries),
);

const studentMetrics = computed(() => [
    {
        label: 'Patients on service',
        value: props.metrics?.patients ?? 0,
        accent: 'info' as const,
        caption: 'Records you opened',
    },
    {
        label: 'Vital signs',
        value: props.metrics?.vitals ?? 0,
        accent: 'critical' as const,
        caption: 'Sets charted',
    },
    {
        label: 'Intake / output',
        value: props.metrics?.intakes ?? 0,
        accent: 'positive' as const,
        caption: 'Entries charted',
    },
    {
        label: 'ADLs',
        value: props.metrics?.adls ?? 0,
        accent: 'caution' as const,
        caption: 'Entries charted',
    },
]);
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex flex-1 flex-col gap-5">
        <PageHeader
            eyebrow="Unit overview"
            title="Dashboard"
            :description="`Documentation activity across the last ${days} days.`"
        >
            <template #actions>
                <span
                    class="inline-flex items-baseline gap-1.5 rounded-sm border border-border bg-card px-2.5 py-1.5"
                >
                    <span class="chart-label">Reporting period</span>
                    <span class="clinical-num text-sm font-semibold"
                        >{{ days }}d</span
                    >
                </span>
            </template>
        </PageHeader>

        <template v-if="props.role === 'teacher'">
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <DataTile
                    label="Students assigned"
                    :value="students.length"
                    accent="info"
                    caption="On your roster"
                />
                <DataTile
                    label="Documenting"
                    :value="documentingCount"
                    accent="positive"
                    :caption="`${students.length - documentingCount} with nothing charted`"
                />
                <DataTile
                    label="Entries charted"
                    :value="totalEntries"
                    accent="primary"
                    caption="Vitals, I&O and ADLs"
                />
                <DataTile
                    label="Average per student"
                    :value="averagePerDocumenting"
                    accent="caution"
                    caption="Among those documenting"
                />
            </div>

            <ChartPanel
                eyebrow="Supervision"
                title="Documentation by student"
                flush
            >
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Student</TableHead>
                            <TableHead class="text-right">Patients</TableHead>
                            <TableHead class="text-right">Vitals</TableHead>
                            <TableHead class="text-right">I&amp;O</TableHead>
                            <TableHead class="text-right">ADLs</TableHead>
                            <TableHead class="text-right">Total</TableHead>
                            <TableHead class="w-40">Volume</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow
                            v-for="student in rankedStudents"
                            :key="student.id"
                        >
                            <TableCell>
                                <Link
                                    :href="studentsRoutes.show(student.id).url"
                                    class="font-medium hover:text-primary hover:underline"
                                >
                                    {{ student.name }}
                                </Link>
                                <div class="text-xs text-muted-foreground">
                                    {{ student.email }}
                                </div>
                            </TableCell>
                            <TableCell class="text-right clinical-num">{{
                                student.patients_count
                            }}</TableCell>
                            <TableCell class="text-right clinical-num">{{
                                student.vitals_count
                            }}</TableCell>
                            <TableCell class="text-right clinical-num">{{
                                student.intakes_count
                            }}</TableCell>
                            <TableCell class="text-right clinical-num">{{
                                student.adls_count
                            }}</TableCell>
                            <TableCell
                                class="text-right clinical-num font-semibold"
                                >{{ student.total_entries }}</TableCell
                            >
                            <TableCell>
                                <span
                                    class="block h-1.5 w-full rounded-full bg-muted"
                                >
                                    <span
                                        class="block h-1.5 rounded-full"
                                        :class="
                                            student.total_entries > 0
                                                ? 'bg-primary'
                                                : 'bg-transparent'
                                        "
                                        :style="{
                                            width: `${Math.round((student.total_entries / busiest) * 100)}%`,
                                        }"
                                    />
                                </span>
                            </TableCell>
                        </TableRow>
                        <TableEmpty
                            v-if="rankedStudents.length === 0"
                            :colspan="7"
                        >
                            No students on your roster yet. Send an invitation
                            to get started.
                        </TableEmpty>
                    </TableBody>
                </Table>
            </ChartPanel>
        </template>

        <template v-else-if="props.role === 'student'">
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <DataTile
                    v-for="metric in studentMetrics"
                    :key="metric.label"
                    :label="metric.label"
                    :value="metric.value"
                    :accent="metric.accent"
                    :caption="metric.caption"
                />
            </div>

            <ChartPanel eyebrow="Reminder" title="Charting standards">
                <ul class="space-y-2 text-sm text-muted-foreground">
                    <li class="flex gap-2">
                        <span
                            class="mt-1.5 size-1.5 shrink-0 rounded-full bg-primary"
                        />
                        Chart at the point of care, in 24-hour time, as soon as
                        the observation is made.
                    </li>
                    <li class="flex gap-2">
                        <span
                            class="mt-1.5 size-1.5 shrink-0 rounded-full bg-primary"
                        />
                        Record what you measured, not what you expected —
                        flagged values prompt a second look, never a correction.
                    </li>
                    <li class="flex gap-2">
                        <span
                            class="mt-1.5 size-1.5 shrink-0 rounded-full bg-primary"
                        />
                        Entries carry your name. Deleted entries stay on the
                        record as struck through.
                    </li>
                </ul>
            </ChartPanel>
        </template>

        <template v-else>
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <DataTile
                    label="Instructors"
                    :value="props.metrics?.teachers ?? 0"
                    accent="primary"
                    caption="With an active account"
                />
                <DataTile
                    label="Students"
                    :value="props.metrics?.students ?? 0"
                    accent="info"
                    caption="With an active account"
                />
            </div>
        </template>
    </div>
</template>
