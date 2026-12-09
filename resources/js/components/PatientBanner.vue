<script setup lang="ts">
import { AlertTriangle } from 'lucide-vue-next';
import { computed } from 'vue';
import {
    ageInYears,
    chartDate,
    chartDateTime,
    formatHeight,
    formatWeight,
} from '@/lib/clinical';
import {
    acuityBarClass,
    hasPrecautions,
    isolationBadgeClass,
    statusBadgeClass,
} from '@/lib/status';
import { cn } from '@/lib/utils';

type Patient = {
    name: string;
    gender: string;
    birth_date: string;
    mrn: string;
    room: string;
    unit: string;
    admission_date: string;
    attending_md: string;
    status: string;
    isolation: string;
};

const props = defineProps<{
    patient: Patient;
    /** The most recently charted height and weight, from vital signs. */
    measurements?: { heightInches: number | null; weightKg: number | null };
}>();

const age = computed(() => ageInYears(props.patient.birth_date));

/** The identifiers a nurse reads back before every intervention. */
const identifiers = computed(() => [
    { label: 'MRN', value: props.patient.mrn, mono: true },
    { label: 'DOB', value: chartDate(props.patient.birth_date), mono: true },
    {
        label: 'Age / Sex',
        value: `${age.value} / ${props.patient.gender}`,
        mono: true,
    },
    { label: 'Unit', value: props.patient.unit || '—', mono: false },
    {
        label: 'Attending',
        value: props.patient.attending_md || '—',
        mono: false,
    },
    {
        label: 'Admitted',
        value: chartDateTime(props.patient.admission_date),
        mono: true,
    },
    {
        label: 'Height',
        value: formatHeight(props.measurements?.heightInches ?? null),
        mono: true,
    },
    {
        label: 'Weight',
        value:
            props.measurements?.weightKg != null
                ? `${formatWeight(props.measurements.weightKg)} kg`
                : '—',
        mono: true,
    },
]);

const showPrecautions = computed(() => hasPrecautions(props.patient.isolation));
</script>

<template>
    <section
        class="relative flex overflow-hidden rounded-lg border border-border bg-card"
        aria-label="Patient identification"
    >
        <!-- Acuity edge, standing in for the coloured tab on a chart binder. -->
        <div
            class="w-1.5 shrink-0"
            :class="acuityBarClass(patient.status)"
            aria-hidden="true"
        />

        <div class="min-w-0 flex-1">
            <div
                class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3 px-4 py-3"
            >
                <div class="min-w-0">
                    <p class="chart-label">Patient</p>
                    <h1
                        class="truncate text-xl leading-tight font-semibold tracking-tight"
                    >
                        {{ patient.name }}
                    </h1>
                </div>

                <!-- All three chips share one height so they sit on a common line. -->
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex h-7 items-center rounded-sm bg-info/10 px-2 text-info ring-1 ring-info/25"
                    >
                        <span class="flex items-baseline gap-1.5">
                            <span class="chart-label !text-info/80">Room</span>
                            <span class="clinical-num text-sm font-semibold">{{
                                patient.room
                            }}</span>
                        </span>
                    </span>
                    <span
                        v-if="patient.status"
                        :class="
                            cn(statusBadgeClass(patient.status), 'h-7 px-2')
                        "
                    >
                        {{ patient.status }}
                    </span>
                    <span
                        :class="
                            cn(
                                isolationBadgeClass(patient.isolation),
                                'h-7 px-2',
                            )
                        "
                    >
                        {{ patient.isolation || 'Standard' }}
                    </span>
                </div>
            </div>

            <dl
                class="grid grid-cols-2 border-t border-border sm:grid-cols-4 xl:grid-cols-8"
            >
                <div
                    v-for="field in identifiers"
                    :key="field.label"
                    class="min-w-0 border-r border-b border-border px-4 py-2 last:border-r-0"
                >
                    <dt class="chart-label">{{ field.label }}</dt>
                    <dd
                        class="truncate text-sm"
                        :class="field.mono ? 'clinical-num' : ''"
                    >
                        {{ field.value }}
                    </dd>
                </div>
            </dl>

            <p
                v-if="showPrecautions"
                class="flex items-center gap-2 bg-warning/10 px-4 py-2 text-xs font-semibold text-warning"
            >
                <AlertTriangle class="size-4 shrink-0" />
                {{ patient.isolation }} precautions in force — don required PPE
                before entering the room.
            </p>
        </div>
    </section>
</template>
