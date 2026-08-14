<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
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
import { chartDateTime, durationLabel, sinceLabel } from '@/lib/clinical';
import { dashboard } from '@/routes';
import patientsRoutes from '@/routes/patients';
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

type OverdueRow = {
    id: number;
    name: string;
    mrn: string;
    room: string;
    unit: string;
    status: string;
    last_vitals_at: string | null;
    due_since: string;
    minutes_overdue: number;
};

type QuietStudentRow = {
    id: number;
    name: string;
    email: string;
    last_login_at: string | null;
    last_charted_at: string | null;
    never_charted: boolean;
    never_signed_in: boolean;
};

type Props = {
    role: 'admin' | 'teacher' | 'student';
    days: number;
    students?: StudentRow[];
    metrics?: Record<string, number>;
    overdue?: OverdueRow[];
    quiet?: QuietStudentRow[];
    thresholds?: { observationHours: number; quietHours: number };
};

const props = defineProps<Props>();

const overdue = computed<OverdueRow[]>(() => props.overdue ?? []);
const quiet = computed<QuietStudentRow[]>(() => props.quiet ?? []);

const neverSignedIn = computed(
    () => quiet.value.filter((student) => student.never_signed_in).length,
);

const openPatient = (id: number) => {
    router.visit(patientsRoutes.show(id).url);
};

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
        caption: 'Records you opened',
    },
    {
        label: 'Vital signs',
        value: props.metrics?.vitals ?? 0,
        caption: 'Sets charted',
    },
    {
        label: 'Intake / output',
        value: props.metrics?.intakes ?? 0,
        caption: 'Entries charted',
    },
    {
        label: 'ADLs',
        value: props.metrics?.adls ?? 0,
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
            <!--
                The exception lists come first: the dashboard's job is to say
                what needs attention, not to recount what already exists.
            -->
            <div
                class="grid gap-4 lg:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)]"
            >
                <ChartPanel
                    eyebrow="Observations"
                    :title="`Overdue past ${thresholds?.observationHours ?? 4} hours`"
                    flush
                >
                    <template #actions>
                        <span class="clinical-num text-sm font-semibold">{{
                            overdue.length
                        }}</span>
                    </template>

                    <p
                        v-if="overdue.length === 0"
                        class="px-4 py-8 text-center text-sm text-muted-foreground"
                    >
                        Every patient has been observed within the last
                        {{ thresholds?.observationHours ?? 4 }} hours.
                    </p>

                    <Table v-else>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Room</TableHead>
                                <TableHead>Patient</TableHead>
                                <TableHead>Last observed</TableHead>
                                <TableHead class="text-right"
                                    >Overdue by</TableHead
                                >
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow
                                v-for="patient in overdue"
                                :key="patient.id"
                                class="cursor-pointer"
                                @click="openPatient(patient.id)"
                            >
                                <TableCell>
                                    <span
                                        class="clinical-num text-sm font-semibold"
                                        >{{ patient.room }}</span
                                    >
                                    <div class="chart-label">
                                        {{ patient.unit }}
                                    </div>
                                </TableCell>
                                <TableCell>
                                    <div class="font-medium">
                                        {{ patient.name }}
                                    </div>
                                    <div
                                        class="clinical-num text-xs text-muted-foreground"
                                    >
                                        {{ patient.mrn }}
                                    </div>
                                </TableCell>
                                <TableCell>
                                    <span
                                        v-if="patient.last_vitals_at"
                                        class="clinical-num text-sm"
                                        >{{
                                            chartDateTime(
                                                patient.last_vitals_at,
                                            )
                                        }}</span
                                    >
                                    <span
                                        v-else
                                        class="text-xs font-semibold text-destructive uppercase"
                                        >Never charted</span
                                    >
                                </TableCell>
                                <TableCell class="text-right">
                                    <span
                                        class="clinical-num text-sm font-semibold"
                                        :class="
                                            patient.minutes_overdue > 480
                                                ? 'text-destructive'
                                                : 'text-warning'
                                        "
                                        >{{
                                            durationLabel(
                                                patient.minutes_overdue,
                                            )
                                        }}</span
                                    >
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </ChartPanel>

                <ChartPanel
                    eyebrow="Supervision"
                    :title="`Not charting for ${thresholds?.quietHours ?? 48} hours`"
                    flush
                >
                    <template #actions>
                        <span class="clinical-num text-sm font-semibold">{{
                            quiet.length
                        }}</span>
                    </template>

                    <p
                        v-if="quiet.length === 0"
                        class="px-4 py-8 text-center text-sm text-muted-foreground"
                    >
                        Every student has charted recently.
                    </p>

                    <ol v-else class="divide-y divide-border">
                        <li
                            v-for="student in quiet"
                            :key="student.id"
                            class="flex items-center justify-between gap-3 px-4 py-2.5"
                        >
                            <div class="min-w-0">
                                <Link
                                    :href="studentsRoutes.show(student.id).url"
                                    class="text-sm font-medium hover:text-primary hover:underline"
                                >
                                    {{ student.name }}
                                </Link>
                                <div class="text-xs text-muted-foreground">
                                    <template v-if="student.never_signed_in"
                                        >Has never signed in</template
                                    >
                                    <template v-else
                                        >Last signed in
                                        {{
                                            sinceLabel(student.last_login_at!)
                                        }}</template
                                    >
                                </div>
                            </div>

                            <span
                                v-if="student.never_charted"
                                class="shrink-0 rounded-sm bg-destructive/10 px-1.5 py-0.5 text-[10px] font-semibold tracking-[0.08em] text-destructive uppercase"
                                >Nothing charted</span
                            >
                            <span
                                v-else
                                class="shrink-0 text-right text-xs text-muted-foreground"
                            >
                                <span class="chart-label">Last charted</span>
                                <span class="block clinical-num">{{
                                    sinceLabel(student.last_charted_at!)
                                }}</span>
                            </span>
                        </li>
                    </ol>

                    <p
                        v-if="neverSignedIn > 0"
                        class="border-t border-border bg-warning/10 px-4 py-2 text-xs font-semibold text-warning"
                    >
                        {{ neverSignedIn }}
                        {{
                            neverSignedIn === 1
                                ? 'student has'
                                : 'students have'
                        }}
                        never signed in.
                    </p>
                </ChartPanel>
            </div>

            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <DataTile
                    label="Students assigned"
                    :value="students.length"
                    caption="On your roster"
                />
                <DataTile
                    label="Documenting"
                    :value="documentingCount"
                    :caption="`${students.length - documentingCount} with nothing charted`"
                />
                <DataTile
                    label="Entries charted"
                    :value="totalEntries"
                    caption="Vitals, I&O and ADLs"
                />
                <DataTile
                    label="Average per student"
                    :value="averagePerDocumenting"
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
                    caption="With an active account"
                />
                <DataTile
                    label="Students"
                    :value="props.metrics?.students ?? 0"
                    caption="With an active account"
                />
            </div>
        </template>
    </div>
</template>
