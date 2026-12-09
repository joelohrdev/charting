<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import ChartPanel from '@/components/ChartPanel.vue';
import type { FlowsheetColumn, FlowsheetRow } from '@/components/Flowsheet.vue';
import Flowsheet from '@/components/Flowsheet.vue';
import FormSection from '@/components/FormSection.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useCanVoidEntry } from '@/composables/useCanVoidEntry';
import {
    formatBloodPressure,
    formatHeight,
    formatTemperature,
    formatWeight,
    vitalFlag,
} from '@/lib/clinical';
import patientsRoutes from '@/routes/patients';
import vitalsRoutes from '@/routes/vitals';

type Option = { value: string; label: string };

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
    patientId: number;
    vitals: Vital[];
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
    };
}>();

const showForm = ref(false);

type VitalForm = {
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
    pain_descriptors: string[];
    sp02: number | null;
    oxygen_device: string | null;
    o2: number | null;
    glucose: number | null;
    height: string | null;
    weight_kg: number | null;
};

const blankForm = (): VitalForm => ({
    temperature: null,
    temperature_source: null,
    heart_rate: null,
    heart_rate_source: null,
    resp: null,
    systolic: null,
    diastolic: null,
    bp_source: null,
    bp_method: null,
    patient_position: null,
    abdominal_girth: null,
    pain_scale: null,
    pain_score: null,
    pain_goal: null,
    pain_location: null,
    pain_descriptors: [],
    sp02: null,
    oxygen_device: null,
    o2: null,
    glucose: null,
    height: null,
    weight_kg: null,
});

const form = useForm<VitalForm>(blankForm());

const canVoidEntry = useCanVoidEntry();

/** The void control shows only on entries the signed-in user may void. */
const canVoid = (id: number | string): boolean => {
    const entry = props.vitals.find((vital) => vital.id === Number(id));

    return entry !== undefined && canVoidEntry(entry.user.id);
};

const closeForm = () => {
    showForm.value = false;
    form.reset();
    form.clearErrors();
};

const submit = () => {
    form.post(patientsRoutes.vitals.store(props.patientId).url, {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            showForm.value = false;
        },
    });
};

const removeVital = (id: number | string) => {
    if (!confirm('Void this entry? It stays on the record, struck through.')) {
        return;
    }

    router.delete(vitalsRoutes.destroy(Number(id)).url, {
        preserveScroll: true,
    });
};

const togglePainDescriptor = (value: string) => {
    if (form.pain_descriptors.includes(value)) {
        form.pain_descriptors = form.pain_descriptors.filter(
            (descriptor) => descriptor !== value,
        );
    } else {
        form.pain_descriptors = [...form.pain_descriptors, value];
    }
};

const showLitersField = computed(() => form.oxygen_device === 'nasalcanual');

/** Enum values are stored as codes; the flowsheet shows their labels. */
const labelFor = (options: Option[], value: string | null): string =>
    options.find((option) => option.value === value)?.label ?? '—';

const rows: FlowsheetRow[] = [
    {
        key: 'temperature',
        label: 'Temperature',
        unit: '°F',
        group: 'Cardiorespiratory',
    },
    {
        key: 'temperature_source',
        label: 'Temp source',
        group: 'Cardiorespiratory',
    },
    {
        key: 'heart_rate',
        label: 'Heart rate',
        unit: 'bpm',
        group: 'Cardiorespiratory',
    },
    {
        key: 'heart_rate_source',
        label: 'Pulse site',
        group: 'Cardiorespiratory',
    },
    {
        key: 'resp',
        label: 'Respirations',
        unit: '/min',
        group: 'Cardiorespiratory',
    },
    { key: 'sp02', label: 'SpO₂', unit: '%', group: 'Cardiorespiratory' },
    { key: 'oxygen_device', label: 'O₂ delivery', group: 'Cardiorespiratory' },
    { key: 'o2', label: 'O₂ flow', unit: 'L/min', group: 'Cardiorespiratory' },
    {
        key: 'bp',
        label: 'Blood pressure',
        unit: 'mmHg',
        group: 'Blood pressure',
    },
    { key: 'bp_source', label: 'Site', group: 'Blood pressure' },
    { key: 'bp_method', label: 'Method', group: 'Blood pressure' },
    { key: 'patient_position', label: 'Position', group: 'Blood pressure' },
    { key: 'pain_scale', label: 'Scale used', group: 'Pain' },
    { key: 'pain_score', label: 'Pain score', group: 'Pain' },
    { key: 'pain_goal', label: 'Comfort goal', group: 'Pain' },
    { key: 'pain_location', label: 'Location', group: 'Pain' },
    { key: 'pain_descriptors', label: 'Descriptors', group: 'Pain' },
    { key: 'height', label: 'Height', unit: 'ft/in', group: 'Other' },
    { key: 'weight_kg', label: 'Weight', unit: 'kg', group: 'Other' },
    { key: 'glucose', label: 'Glucose', unit: 'mg/dL', group: 'Other' },
    { key: 'abdominal_girth', label: 'Abdominal girth', group: 'Other' },
];

const text = (value: string | number | null | undefined) => ({
    display:
        value === null || value === undefined || value === ''
            ? '—'
            : String(value),
});

/** Most recent entry first, the way a nurse reads a flowsheet on screen. */
const columns = computed<FlowsheetColumn[]>(() =>
    [...props.vitals]
        .sort(
            (a, b) =>
                new Date(b.created_at).getTime() -
                new Date(a.created_at).getTime(),
        )
        .map((vital) => ({
            id: vital.id,
            recordedAt: vital.created_at,
            recordedBy: vital.user.name,
            voided: vital.deleted_at !== null,
            values: {
                temperature: {
                    display: formatTemperature(vital.temperature),
                    flag: vitalFlag('temperature', vital.temperature),
                },
                temperature_source: text(
                    labelFor(props.options.temp, vital.temperature_source),
                ),
                heart_rate: {
                    display: vital.heart_rate?.toString() ?? '—',
                    flag: vitalFlag('heart_rate', vital.heart_rate),
                },
                heart_rate_source: text(
                    labelFor(props.options.heart, vital.heart_rate_source),
                ),
                resp: {
                    display: vital.resp?.toString() ?? '—',
                    flag: vitalFlag('resp', vital.resp),
                },
                sp02: {
                    display: vital.sp02?.toString() ?? '—',
                    flag: vitalFlag('sp02', vital.sp02),
                },
                oxygen_device: text(
                    labelFor(props.options.oxygen, vital.oxygen_device),
                ),
                o2: text(vital.o2),
                bp: {
                    display: formatBloodPressure(
                        vital.systolic,
                        vital.diastolic,
                    ),
                    flag: vitalFlag('systolic', vital.systolic),
                },
                bp_source: text(
                    labelFor(props.options.bp_source, vital.bp_source),
                ),
                bp_method: text(
                    labelFor(props.options.bp_method, vital.bp_method),
                ),
                patient_position: text(
                    labelFor(
                        props.options.patient_position,
                        vital.patient_position,
                    ),
                ),
                pain_scale: text(
                    labelFor(props.options.pain_scale, vital.pain_scale),
                ),
                pain_score: {
                    display: vital.pain_score ?? '—',
                    flag: vitalFlag('pain', Number(vital.pain_score)),
                },
                pain_goal: text(vital.pain_goal),
                pain_location: text(vital.pain_location),
                pain_descriptors: text(
                    vital.pain_descriptors
                        ?.map((descriptor) =>
                            labelFor(
                                props.options.pain_descriptors,
                                descriptor,
                            ),
                        )
                        .join(', ') ?? null,
                ),
                height: text(
                    vital.height_inches !== null
                        ? formatHeight(vital.height_inches)
                        : null,
                ),
                weight_kg: text(
                    vital.weight_kg !== null
                        ? formatWeight(vital.weight_kg)
                        : null,
                ),
                glucose: {
                    display: vital.glucose?.toString() ?? '—',
                    flag: vitalFlag('glucose', vital.glucose),
                },
                abdominal_girth: text(vital.abdominal_girth),
            },
        })),
);
</script>

<template>
    <div class="flex flex-col gap-4">
        <ChartPanel
            v-if="showForm"
            eyebrow="New entry"
            title="Chart vital signs"
        >
            <form class="space-y-7" @submit.prevent="submit">
                <FormSection title="Cardiorespiratory">
                    <div
                        class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4"
                    >
                        <div class="space-y-1.5">
                            <Label for="temperature">Temperature (°F)</Label>
                            <Input
                                id="temperature"
                                v-model.number="form.temperature"
                                type="number"
                                step="0.1"
                                min="50"
                                max="115"
                                placeholder="98.6"
                                class="clinical-num"
                            />
                            <InputError :message="form.errors.temperature" />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="temperature_source">Temp source</Label>
                            <Select v-model="form.temperature_source">
                                <SelectTrigger id="temperature_source">
                                    <SelectValue placeholder="Select" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="opt in options.temp"
                                        :key="opt.value"
                                        :value="opt.value"
                                    >
                                        {{ opt.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="space-y-1.5">
                            <Label for="heart_rate">Heart rate (bpm)</Label>
                            <Input
                                id="heart_rate"
                                v-model.number="form.heart_rate"
                                type="number"
                                min="1"
                                max="300"
                                placeholder="72"
                                class="clinical-num"
                            />
                            <InputError :message="form.errors.heart_rate" />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="heart_rate_source">Pulse site</Label>
                            <Select v-model="form.heart_rate_source">
                                <SelectTrigger id="heart_rate_source">
                                    <SelectValue placeholder="Select" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="opt in options.heart"
                                        :key="opt.value"
                                        :value="opt.value"
                                    >
                                        {{ opt.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="space-y-1.5">
                            <Label for="resp">Respirations (/min)</Label>
                            <Input
                                id="resp"
                                v-model.number="form.resp"
                                type="number"
                                min="1"
                                max="100"
                                placeholder="16"
                                class="clinical-num"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="sp02">SpO₂ (%)</Label>
                            <Input
                                id="sp02"
                                v-model.number="form.sp02"
                                type="number"
                                min="0"
                                max="100"
                                placeholder="98"
                                class="clinical-num"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="oxygen_device">O₂ delivery</Label>
                            <Select v-model="form.oxygen_device">
                                <SelectTrigger id="oxygen_device">
                                    <SelectValue placeholder="Select" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="opt in options.oxygen"
                                        :key="opt.value"
                                        :value="opt.value"
                                    >
                                        {{ opt.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div v-if="showLitersField" class="space-y-1.5">
                            <Label for="o2">O₂ flow (L/min)</Label>
                            <Input
                                id="o2"
                                v-model.number="form.o2"
                                type="number"
                                min="0"
                                max="100"
                                placeholder="2"
                                class="clinical-num"
                            />
                        </div>
                    </div>
                </FormSection>

                <FormSection title="Blood pressure">
                    <div
                        class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4"
                    >
                        <div class="space-y-1.5">
                            <Label>Systolic / diastolic</Label>
                            <div class="flex items-center gap-1.5">
                                <Input
                                    v-model.number="form.systolic"
                                    type="number"
                                    placeholder="120"
                                    min="1"
                                    max="300"
                                    aria-label="Systolic"
                                    class="clinical-num"
                                />
                                <span class="text-muted-foreground">/</span>
                                <Input
                                    v-model.number="form.diastolic"
                                    type="number"
                                    placeholder="80"
                                    min="1"
                                    max="200"
                                    aria-label="Diastolic"
                                    class="clinical-num"
                                />
                            </div>
                        </div>
                        <div class="space-y-1.5">
                            <Label for="bp_source">Site</Label>
                            <Select v-model="form.bp_source">
                                <SelectTrigger id="bp_source">
                                    <SelectValue placeholder="Select" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="opt in options.bp_source"
                                        :key="opt.value"
                                        :value="opt.value"
                                    >
                                        {{ opt.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="space-y-1.5">
                            <Label for="bp_method">Method</Label>
                            <Select v-model="form.bp_method">
                                <SelectTrigger id="bp_method">
                                    <SelectValue placeholder="Select" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="opt in options.bp_method"
                                        :key="opt.value"
                                        :value="opt.value"
                                    >
                                        {{ opt.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="space-y-1.5">
                            <Label for="patient_position">Position</Label>
                            <Select v-model="form.patient_position">
                                <SelectTrigger id="patient_position">
                                    <SelectValue placeholder="Select" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="opt in options.patient_position"
                                        :key="opt.value"
                                        :value="opt.value"
                                    >
                                        {{ opt.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                    </div>
                </FormSection>

                <FormSection title="Pain assessment">
                    <div
                        class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4"
                    >
                        <div class="space-y-1.5">
                            <Label for="pain_scale">Scale used</Label>
                            <Select v-model="form.pain_scale">
                                <SelectTrigger id="pain_scale">
                                    <SelectValue placeholder="Select" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="opt in options.pain_scale"
                                        :key="opt.value"
                                        :value="opt.value"
                                    >
                                        {{ opt.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="space-y-1.5">
                            <Label for="pain_score">Pain score</Label>
                            <Select v-model="form.pain_score">
                                <SelectTrigger id="pain_score">
                                    <SelectValue placeholder="Select" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="opt in form.pain_scale === 'face'
                                            ? options.face_pain_scale
                                            : options.numeric_pain_scale"
                                        :key="opt.value"
                                        :value="opt.value"
                                    >
                                        {{ opt.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="space-y-1.5">
                            <Label for="pain_goal">Comfort goal (0–10)</Label>
                            <Input
                                id="pain_goal"
                                v-model.number="form.pain_goal"
                                type="number"
                                min="0"
                                max="10"
                                placeholder="3"
                                class="clinical-num"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="pain_location">Location</Label>
                            <Input
                                id="pain_location"
                                v-model="form.pain_location"
                                placeholder="Lower back"
                            />
                        </div>
                    </div>
                    <div class="space-y-2">
                        <Label>Descriptors</Label>
                        <div
                            class="grid grid-cols-2 gap-x-4 gap-y-1 sm:grid-cols-3 md:grid-cols-4"
                        >
                            <label
                                v-for="opt in options.pain_descriptors"
                                :key="opt.value"
                                class="flex cursor-pointer items-center gap-2 rounded-sm px-2 py-1 text-sm hover:bg-accent/60"
                            >
                                <Checkbox
                                    :model-value="
                                        form.pain_descriptors.includes(
                                            opt.value,
                                        )
                                    "
                                    @update:model-value="
                                        togglePainDescriptor(opt.value)
                                    "
                                />
                                {{ opt.label }}
                            </label>
                        </div>
                    </div>
                </FormSection>

                <FormSection title="Other measurements">
                    <div
                        class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4"
                    >
                        <div class="space-y-1.5">
                            <Label for="height">Height (ft/in)</Label>
                            <Input
                                id="height"
                                v-model="form.height"
                                placeholder="5'6&quot;"
                                autocomplete="off"
                                class="clinical-num"
                            />
                            <InputError :message="form.errors.height" />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="weight_kg">Weight (kg)</Label>
                            <Input
                                id="weight_kg"
                                v-model.number="form.weight_kg"
                                type="number"
                                step="0.1"
                                min="0.5"
                                max="500"
                                placeholder="70.0"
                                class="clinical-num"
                            />
                            <InputError :message="form.errors.weight_kg" />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="glucose">Glucose (mg/dL)</Label>
                            <Input
                                id="glucose"
                                v-model.number="form.glucose"
                                type="number"
                                min="0"
                                max="999"
                                placeholder="100"
                                class="clinical-num"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="abdominal_girth">Abdominal girth</Label>
                            <Input
                                id="abdominal_girth"
                                v-model="form.abdominal_girth"
                                placeholder="36 in"
                            />
                        </div>
                    </div>
                </FormSection>

                <div
                    class="flex items-center justify-end gap-2 border-t border-border pt-4"
                >
                    <Button type="button" variant="ghost" @click="closeForm">
                        Cancel
                    </Button>
                    <Button :disabled="form.processing" type="submit">
                        Save entry
                    </Button>
                </div>
            </form>
        </ChartPanel>

        <ChartPanel eyebrow="Flowsheet" title="Vital signs" flush>
            <template #actions>
                <Button v-if="!showForm" size="sm" @click="showForm = true">
                    <Plus class="size-4" /> Chart vitals
                </Button>
            </template>

            <Flowsheet
                :rows="rows"
                :columns="columns"
                measure-label="Measure"
                empty-message="No vital signs charted for this patient yet."
            >
                <template #column-action="{ column }">
                    <button
                        v-if="!column.voided && canVoid(column.id)"
                        type="button"
                        class="rounded-sm p-1 text-muted-foreground transition-colors hover:bg-destructive/10 hover:text-destructive"
                        @click="removeVital(column.id)"
                    >
                        <Trash2 class="size-3.5" />
                        <span class="sr-only">Void this entry</span>
                    </button>
                </template>
            </Flowsheet>
        </ChartPanel>
    </div>
</template>
