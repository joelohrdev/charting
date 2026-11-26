<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { chartTime } from '@/lib/clinical';
import patients from '@/routes/patients';
import students from '@/routes/students';

export type ActivityProperties = {
    patient_id?: number;
    patient_name?: string;
    patient_mrn?: string;
    patient_room?: string;
    impersonated_by?: number;
    imported?: number;
    skipped?: number;
};

export type ActivityEntry = {
    id: number;
    action: string;
    label: string;
    tone: 'muted' | 'caution' | 'critical' | 'primary';
    properties: ActivityProperties | null;
    created_at: string;
    student?: { id: number; name: string };
};

const props = defineProps<{
    entries: ActivityEntry[];
    /** Show who did each entry, for feeds that span several students. */
    showStudent?: boolean;
}>();

const toneClass: Record<ActivityEntry['tone'], string> = {
    muted: 'bg-border',
    caution: 'bg-warning',
    critical: 'bg-destructive',
    primary: 'bg-primary',
};

/**
 * Entries are grouped by calendar day, the way a chart is reviewed — one day's
 * work at a time rather than an undifferentiated list.
 */
const days = computed(() => {
    const groups = new Map<string, ActivityEntry[]>();

    props.entries.forEach((entry) => {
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
    <div>
        <section v-for="group in days" :key="group.day">
            <h3 class="border-y border-border bg-panel px-4 py-1.5 chart-label">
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
                        <span class="block text-sm">
                            <Link
                                v-if="showStudent && entry.student"
                                :href="students.show(entry.student.id).url"
                                class="font-semibold hover:text-primary hover:underline"
                                >{{ entry.student.name }}</Link
                            >
                            <span v-if="showStudent && entry.student"> · </span>
                            {{ entry.label }}
                        </span>
                        <Link
                            v-if="entry.properties?.patient_id"
                            :href="
                                patients.show(entry.properties.patient_id).url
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
    </div>
</template>
