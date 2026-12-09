<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import AdlForm from '@/components/AdlForm.vue';
import type { ChartTab } from '@/components/ChartTabs.vue';
import ChartTabs from '@/components/ChartTabs.vue';
import IntakeForm from '@/components/IntakeForm.vue';
import PatientBanner from '@/components/PatientBanner.vue';
import VitalsForm from '@/components/VitalsForm.vue';
import patients from '@/routes/patients';

type Patient = {
    id: number;
    name: string;
    gender: string;
    birth_date: string;
    mrn: string;
    room: string;
    admission_date: string;
    attending_md: string;
    diagnosis: string;
    diet_order: string;
    activity_level: string;
    procedure: string;
    status: string;
    isolation: string;
    unit: string;
};

type Option = { value: string; label: string };

type Intake = {
    id: number;
    created_at: string;
    deleted_at: string | null;
    user: { id: number; name: string };
    appetite: string[] | null;
    appetite_comment: string | null;
    percentage_eaten: number | null;
    liquids: number | null;
    urine: number | null;
    stool: number | null;
    unmeasured_emesis_occurrence: number | null;
};

type Adl = {
    id: number;
    created_at: string;
    deleted_at: string | null;
    user: { id: number; name: string };
    bathing: string[] | null;
    activity: string[] | null;
    mobility: string[] | null;
    observations: string | null;
};

type Vital = {
    id: number;
    created_at: string;
    deleted_at: string | null;
    user: { id: number; name: string };
    deleted_by_user?: { id: number; name: string } | null;
    temperature: number | null;
    temperature_source: string | null;
    heart_rate: number | null;
    heart_rate_source: string | null;
    resp: number | null;
    systolic: number | null;
    diastolic: number | null;
    bp_source: string | null;
    bp_method: string | null;
    patient_position: string | null;
    abdominal_girth: string | null;
    pain_scale: string | null;
    pain_score: string | null;
    pain_goal: number | null;
    pain_location: string | null;
    pain_descriptors: string[] | null;
    sp02: number | null;
    oxygen_device: string | null;
    o2: number | null;
    glucose: number | null;
    height_inches: number | null;
    weight_kg: number | null;
};

const props = defineProps<{
    patient: Patient;
    vitals: Vital[];
    intakes: Intake[];
    adls: Adl[];
    options: {
        temp: Option[];
        heart: Option[];
        bp_source: Option[];
        bp_method: Option[];
        patient_position: Option[];
        pain_scale: Option[];
        pain_descriptors: Option[];
        oxygen: Option[];
        numeric_pain_scale: Option[];
        face_pain_scale: Option[];
        appetite: Option[];
        unable_to_eat_drink: Option[];
        urine_characteristics: Option[];
        stool_amount: Option[];
        stool_characteristics: Option[];
        emesis_characteristics: Option[];
        emesis_amount: Option[];
    };
}>();

defineOptions({
    layout: (page: { patient: Patient }) => ({
        breadcrumbs: [
            { title: 'Patients', href: patients.index() },
            {
                title: page.patient.name,
                href: patients.show(page.patient.id),
            },
        ],
    }),
});

const tab = ref('vitals');

const tabs: ChartTab[] = [
    { id: 'vitals', label: 'Vital signs' },
    { id: 'intake', label: 'Intake / output' },
    { id: 'adl', label: 'ADLs' },
];

/** Latest non-voided value of a measure, so a voided entry never shows. */
const latestCharted = <K extends 'height_inches' | 'weight_kg'>(
    key: K,
): number | null =>
    [...props.vitals]
        .filter((vital) => vital.deleted_at === null && vital[key] !== null)
        .sort(
            (a, b) =>
                new Date(b.created_at).getTime() -
                new Date(a.created_at).getTime(),
        )[0]?.[key] ?? null;

const measurements = computed(() => ({
    heightInches: latestCharted('height_inches'),
    weightKg: latestCharted('weight_kg'),
}));

/** Standing orders — the context every entry below is charted against. */
const orders = computed(() => [
    { label: 'Working diagnosis', value: props.patient.diagnosis },
    { label: 'Procedure', value: props.patient.procedure },
    { label: 'Diet order', value: props.patient.diet_order },
    { label: 'Activity level', value: props.patient.activity_level },
]);
</script>

<template>
    <Head :title="patient.name" />

    <div class="flex flex-1 flex-col gap-4">
        <Link
            :href="patients.index().url"
            class="inline-flex w-fit items-center gap-1.5 text-[11px] font-semibold tracking-[0.08em] text-muted-foreground uppercase transition-colors hover:text-foreground"
        >
            <ArrowLeft class="size-3.5" /> Back to census
        </Link>

        <PatientBanner :patient="patient" :measurements="measurements" />

        <dl
            class="grid overflow-hidden rounded-lg border border-border bg-card sm:grid-cols-2 xl:grid-cols-4"
        >
            <div
                v-for="order in orders"
                :key="order.label"
                class="border-b border-border px-4 py-3 last:border-b-0 sm:border-r sm:last:border-r-0 xl:border-b-0"
            >
                <dt class="chart-label">{{ order.label }}</dt>
                <dd class="mt-0.5 text-sm">{{ order.value || '—' }}</dd>
            </div>
        </dl>

        <div class="mt-1">
            <ChartTabs v-model="tab" :tabs="tabs" />

            <div class="pt-4">
                <VitalsForm
                    v-if="tab === 'vitals'"
                    :patient-id="patient.id"
                    :vitals="vitals"
                    :options="options"
                />
                <IntakeForm
                    v-else-if="tab === 'intake'"
                    :patient-id="patient.id"
                    :intakes="intakes"
                    :options="options"
                />
                <AdlForm
                    v-else-if="tab === 'adl'"
                    :patient-id="patient.id"
                    :adls="adls"
                    :options="options"
                />
            </div>
        </div>
    </div>
</template>
