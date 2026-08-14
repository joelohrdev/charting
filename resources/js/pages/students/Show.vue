<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import { computed } from 'vue';
import ChartPanel from '@/components/ChartPanel.vue';
import DataTile from '@/components/DataTile.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import { chartDateTime, chartTime, sinceLabel } from '@/lib/clinical';
import patients from '@/routes/patients';
import students from '@/routes/students';

type ActivityProperties = {
    patient_id?: number;
    patient_name?: string;
    patient_mrn?: string;
    patient_room?: string;
    impersonated_by?: number;
    imported?: number;
    skipped?: number;
};

type ActivityEntry = {
    id: number;
    action: string;
    label: string;
    tone: 'muted' | 'caution' | 'critical' | 'primary';
    properties: ActivityProperties | null;
    created_at: string;
};

const props = defineProps<{
    student: {
        id: number;
        name: string;
        email: string;
        created_at: string;
        last_login_at: string | null;
    };
    totals: {
        vitals: number;
        intakes: number;
        adls: number;
        patients: number;
    };
    activity: {
        data: ActivityEntry[];
        links: { url: string | null; label: string; active: boolean }[];
        from: number | null;
        to: number | null;
        total: number;
    };
}>();

defineOptions({
    layout: (page: { student: { id: number; name: string } }) => ({
        breadcrumbs: [
            { title: 'Students', href: students.index() },
            { title: page.student.name, href: students.show(page.student.id) },
        ],
    }),
});

const toneClass: Record<ActivityEntry['tone'], string> = {
    muted: 'bg-border',
    caution: 'bg-warning',
    critical: 'bg-destructive',
    primary: 'bg-primary',
};

const lastSeen = computed(() =>
    props.student.last_login_at
        ? sinceLabel(props.student.last_login_at)
        : 'Never',
);

/**
 * Entries are grouped by calendar day, the way a chart is reviewed — one day's
 * work at a time rather than an undifferentiated list.
 */
const days = computed(() => {
    const groups = new Map<string, ActivityEntry[]>();

    props.activity.data.forEach((entry) => {
        const day = new Date(entry.created_at).toDateString();
        groups.set(day, [...(groups.get(day) ?? []), entry]);
    });

    return [...groups.entries()].map(([day, entries]) => ({
        day,
        heading: new Date(day).toLocaleDateString('en-US', {
            weekday: 'long',
            day: '2-digit',
            month: 'short',
            year: 'numeric',
        }),
        entries,
    }));
});

const subjectLine = (entry: ActivityEntry): string | null => {
    const properties = entry.properties;

    if (!properties) {
        return null;
    }

    if (properties.patient_name) {
        const room = properties.patient_room
            ? ` · Rm ${properties.patient_room}`
            : '';

        return `${properties.patient_name}${room}`;
    }

    if (properties.imported !== undefined) {
        return `${properties.imported} imported, ${properties.skipped ?? 0} skipped`;
    }

    return null;
};
</script>

<template>
    <Head :title="student.name" />

    <div class="flex flex-1 flex-col gap-5">
        <Link
            :href="students.index().url"
            class="inline-flex w-fit items-center gap-1.5 text-[11px] font-semibold tracking-[0.08em] text-muted-foreground uppercase transition-colors hover:text-foreground"
        >
            <ArrowLeft class="size-3.5" /> Back to roster
        </Link>

        <PageHeader
            eyebrow="Student"
            :title="student.name"
            :description="student.email"
        >
            <template #actions>
                <span
                    class="inline-flex flex-col items-end rounded-sm border border-border bg-card px-3 py-1.5"
                >
                    <span class="chart-label">Last signed in</span>
                    <span class="text-sm font-semibold">{{ lastSeen }}</span>
                    <span
                        v-if="student.last_login_at"
                        class="clinical-num text-[10px] text-muted-foreground"
                        >{{ chartDateTime(student.last_login_at) }}</span
                    >
                </span>
            </template>
        </PageHeader>

        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <DataTile
                label="Patients charted on"
                :value="totals.patients"
                accent="info"
                caption="Distinct records"
            />
            <DataTile
                label="Vital signs"
                :value="totals.vitals"
                accent="critical"
                caption="Sets charted, including voided"
            />
            <DataTile
                label="Intake / output"
                :value="totals.intakes"
                accent="positive"
                caption="Entries charted"
            />
            <DataTile
                label="ADLs"
                :value="totals.adls"
                accent="caution"
                caption="Entries charted"
            />
        </div>

        <ChartPanel
            eyebrow="Audit trail"
            title="Everything this student did"
            flush
        >
            <div
                v-if="activity.data.length === 0"
                class="px-4 py-10 text-center text-sm text-muted-foreground"
            >
                Nothing recorded yet. Activity appears here as soon as the
                student signs in or charts an entry.
            </div>

            <div v-else>
                <section v-for="group in days" :key="group.day">
                    <h3
                        class="sticky top-24 border-y border-border bg-panel px-4 py-1.5 chart-label"
                    >
                        {{ group.heading }}
                    </h3>

                    <ol class="divide-y divide-border">
                        <li
                            v-for="entry in group.entries"
                            :key="entry.id"
                            class="flex items-start gap-3 px-4 py-2.5"
                        >
                            <span
                                class="mt-1.5 size-2 shrink-0 rounded-full"
                                :class="toneClass[entry.tone]"
                                aria-hidden="true"
                            />
                            <span
                                class="w-12 shrink-0 pt-px clinical-num text-xs text-muted-foreground"
                                >{{ chartTime(entry.created_at) }}</span
                            >
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm">{{
                                    entry.label
                                }}</span>
                                <Link
                                    v-if="entry.properties?.patient_id"
                                    :href="
                                        patients.show(
                                            entry.properties.patient_id,
                                        ).url
                                    "
                                    class="text-xs text-muted-foreground hover:text-primary hover:underline"
                                >
                                    {{ subjectLine(entry) }}
                                </Link>
                                <span
                                    v-else-if="subjectLine(entry)"
                                    class="text-xs text-muted-foreground"
                                    >{{ subjectLine(entry) }}</span
                                >
                            </span>
                            <span
                                v-if="entry.properties?.impersonated_by"
                                class="shrink-0 rounded-sm bg-warning/10 px-1.5 py-0.5 text-[10px] font-semibold tracking-[0.08em] text-warning uppercase"
                                title="An administrator was signed in as this student"
                                >Via admin</span
                            >
                        </li>
                    </ol>
                </section>

                <Pagination :paginator="activity" />
            </div>
        </ChartPanel>
    </div>
</template>
