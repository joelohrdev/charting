<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import { computed } from 'vue';
import type { ActivityEntry } from '@/components/ActivityFeed.vue';
import ActivityFeed from '@/components/ActivityFeed.vue';
import ChartPanel from '@/components/ChartPanel.vue';
import DataTile from '@/components/DataTile.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import { chartDateTime, sinceLabel } from '@/lib/clinical';
import students from '@/routes/students';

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

const lastSeen = computed(() =>
    props.student.last_login_at
        ? sinceLabel(props.student.last_login_at)
        : 'Never',
);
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
                caption="Distinct records"
            />
            <DataTile
                label="Vital signs"
                :value="totals.vitals"
                caption="Sets charted, including voided"
            />
            <DataTile
                label="Intake / output"
                :value="totals.intakes"
                caption="Entries charted"
            />
            <DataTile
                label="ADLs"
                :value="totals.adls"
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
                <ActivityFeed :entries="activity.data" />

                <Pagination :paginator="activity" />
            </div>
        </ChartPanel>
    </div>
</template>
