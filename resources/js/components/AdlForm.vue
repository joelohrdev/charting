<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import ChartPanel from '@/components/ChartPanel.vue';
import EnumCheckboxGroup from '@/components/EnumCheckboxGroup.vue';
import type { FlowsheetColumn, FlowsheetRow } from '@/components/Flowsheet.vue';
import Flowsheet from '@/components/Flowsheet.vue';
import FormSection from '@/components/FormSection.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useCanVoidEntry } from '@/composables/useCanVoidEntry';
import { chartDateShort, chartTime } from '@/lib/clinical';
import adlsRoutes from '@/routes/adls';
import patientsRoutes from '@/routes/patients';

type Option = { value: string; label: string };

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

const props = defineProps<{
    patientId: number;
    adls: Adl[];
    options: Record<string, Option[]>;
}>();

const showForm = ref(false);

const blank = () => ({
    bathing: [] as string[],
    bathing_comment: '',
    bathing_level_of_assist: [] as string[],
    bathing_level_of_assist_comment: '',
    oral_care: [] as string[],
    oral_care_comment: '',
    oral_care_level_of_assist: [] as string[],
    oral_care_level_of_assist_comment: '',
    linen_change: [] as string[],
    linen_change_comment: '',
    hair: [] as string[],
    hair_comment: '',
    shave: [] as string[],
    shave_comment: '',
    deodorant: [] as string[],
    deodorant_comment: '',
    nail_care: [] as string[],
    nail_care_comment: '',
    skin: [] as string[],
    skin_comment: '',
    observations: '',
    activity: [] as string[],
    activity_comment: '',
    mobility: [] as string[],
    mobility_comment: '',
    level_of_transfer_assist: [] as string[],
    level_of_transfer_assist_comment: '',
    assistive_device: [] as string[],
    assistive_device_comment: '',
    distance_ambulated: null as number | null,
    ambulation_response: [] as string[],
    ambulation_response_comment: '',
    level_of_repositioning_assistance: [] as string[],
    level_of_repositioning_assistance_comment: '',
    repositioned: [] as string[],
    repositioned_comment: '',
    positioning_frequency: [] as string[],
    positioning_frequency_comment: '',
    head_of_bed_elevated: [] as string[],
    head_of_bed_elevated_comment: '',
    heels_feet: [] as string[],
    heels_feet_comment: '',
    hands_arms: [] as string[],
    hands_arms_comment: '',
    range_of_motion: [] as string[],
    range_of_motion_comment: '',
    transport_method: [] as string[],
    transport_method_comment: '',
    anti_embolism_device: [] as string[],
    anti_embolism_device_comment: '',
    anti_embolism_status: [] as string[],
    anti_embolism_status_comment: '',
});

const form = useForm(blank());

const canVoidEntry = useCanVoidEntry();

/** The void control shows only on entries the signed-in user may void. */
const canVoid = (id: number | string): boolean => {
    const entry = props.adls.find((adl) => adl.id === Number(id));

    return entry !== undefined && canVoidEntry(entry.user.id);
};

const closeForm = () => {
    showForm.value = false;
    form.reset();
    form.clearErrors();
};

const submit = () => {
    form.post(patientsRoutes.adls.store(props.patientId).url, {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            showForm.value = false;
        },
    });
};

const removeAdl = (id: number | string) => {
    if (!confirm('Void this entry? It stays on the record, struck through.')) {
        return;
    }

    router.delete(adlsRoutes.destroy(Number(id)).url, { preserveScroll: true });
};

type Section = {
    title: string;
    fields: {
        key: keyof ReturnType<typeof blank>;
        label: string;
        optionsKey: keyof typeof props.options;
        commentKey: keyof ReturnType<typeof blank>;
    }[];
};

const sections: Section[] = [
    {
        title: 'Hygiene',
        fields: [
            {
                key: 'bathing',
                label: 'Bathing',
                optionsKey: 'bathing',
                commentKey: 'bathing_comment',
            },
            {
                key: 'bathing_level_of_assist',
                label: 'Bathing level of assist',
                optionsKey: 'level_of_assist',
                commentKey: 'bathing_level_of_assist_comment',
            },
            {
                key: 'oral_care',
                label: 'Oral care',
                optionsKey: 'oral_care',
                commentKey: 'oral_care_comment',
            },
            {
                key: 'oral_care_level_of_assist',
                label: 'Oral care level of assist',
                optionsKey: 'level_of_assist',
                commentKey: 'oral_care_level_of_assist_comment',
            },
            {
                key: 'hair',
                label: 'Hair',
                optionsKey: 'hair',
                commentKey: 'hair_comment',
            },
            {
                key: 'shave',
                label: 'Shave',
                optionsKey: 'shave',
                commentKey: 'shave_comment',
            },
            {
                key: 'deodorant',
                label: 'Deodorant',
                optionsKey: 'deodorant',
                commentKey: 'deodorant_comment',
            },
            {
                key: 'nail_care',
                label: 'Nail care',
                optionsKey: 'nail_care',
                commentKey: 'nail_care_comment',
            },
            {
                key: 'linen_change',
                label: 'Linen change',
                optionsKey: 'linen_change',
                commentKey: 'linen_change_comment',
            },
        ],
    },
    {
        title: 'Skin',
        fields: [
            {
                key: 'skin',
                label: 'Skin',
                optionsKey: 'skin',
                commentKey: 'skin_comment',
            },
        ],
    },
    {
        title: 'Activity and mobility',
        fields: [
            {
                key: 'activity',
                label: 'Activity',
                optionsKey: 'activity',
                commentKey: 'activity_comment',
            },
            {
                key: 'mobility',
                label: 'Mobility',
                optionsKey: 'mobility',
                commentKey: 'mobility_comment',
            },
            {
                key: 'level_of_transfer_assist',
                label: 'Level of transfer assist',
                optionsKey: 'level_of_transfer',
                commentKey: 'level_of_transfer_assist_comment',
            },
            {
                key: 'assistive_device',
                label: 'Assistive device',
                optionsKey: 'mobility_assist_devices',
                commentKey: 'assistive_device_comment',
            },
            {
                key: 'ambulation_response',
                label: 'Ambulation response',
                optionsKey: 'ambulation_response',
                commentKey: 'ambulation_response_comment',
            },
        ],
    },
    {
        title: 'Positioning',
        fields: [
            {
                key: 'level_of_repositioning_assistance',
                label: 'Level of repositioning assistance',
                optionsKey: 'level_of_repositioning',
                commentKey: 'level_of_repositioning_assistance_comment',
            },
            {
                key: 'repositioned',
                label: 'Repositioned',
                optionsKey: 'repositioned',
                commentKey: 'repositioned_comment',
            },
            {
                key: 'positioning_frequency',
                label: 'Positioning frequency',
                optionsKey: 'positioning_frequency',
                commentKey: 'positioning_frequency_comment',
            },
            {
                key: 'head_of_bed_elevated',
                label: 'Head of bed elevated',
                optionsKey: 'head_bed_elevated',
                commentKey: 'head_of_bed_elevated_comment',
            },
            {
                key: 'heels_feet',
                label: 'Heels and feet',
                optionsKey: 'hands_feet',
                commentKey: 'heels_feet_comment',
            },
            {
                key: 'hands_arms',
                label: 'Hands and arms',
                optionsKey: 'hands_arms',
                commentKey: 'hands_arms_comment',
            },
            {
                key: 'range_of_motion',
                label: 'Range of motion',
                optionsKey: 'range_of_motion',
                commentKey: 'range_of_motion_comment',
            },
        ],
    },
    {
        title: 'Transport and DVT prophylaxis',
        fields: [
            {
                key: 'transport_method',
                label: 'Transport method',
                optionsKey: 'transport_method',
                commentKey: 'transport_method_comment',
            },
            {
                key: 'anti_embolism_device',
                label: 'Anti-embolism device',
                optionsKey: 'anti_embolism_device',
                commentKey: 'anti_embolism_device_comment',
            },
            {
                key: 'anti_embolism_status',
                label: 'Anti-embolism status',
                optionsKey: 'anti_embolism_status',
                commentKey: 'anti_embolism_status_comment',
            },
        ],
    },
];

const labelFor = (options: Option[], value: string): string =>
    options.find((option) => option.value === value)?.label ?? value;

const labelList = (optionsKey: string, values: string[] | null): string =>
    values && values.length > 0
        ? values
              .map((value) => labelFor(props.options[optionsKey] ?? [], value))
              .join(', ')
        : '—';

const rows: FlowsheetRow[] = [
    { key: 'bathing', label: 'Bathing', group: 'Hygiene' },
    { key: 'activity', label: 'Activity', group: 'Activity and mobility' },
    { key: 'mobility', label: 'Mobility', group: 'Activity and mobility' },
];

const ordered = computed(() =>
    [...props.adls].sort(
        (a, b) =>
            new Date(b.created_at).getTime() - new Date(a.created_at).getTime(),
    ),
);

const columns = computed<FlowsheetColumn[]>(() =>
    ordered.value.map((adl) => ({
        id: adl.id,
        recordedAt: adl.created_at,
        recordedBy: adl.user.name,
        voided: adl.deleted_at !== null,
        values: {
            bathing: { display: labelList('bathing', adl.bathing) },
            activity: { display: labelList('activity', adl.activity) },
            mobility: { display: labelList('mobility', adl.mobility) },
        },
    })),
);

/** Narrative notes read as a running record, not as grid cells. */
const notes = computed(() =>
    ordered.value.filter(
        (adl) => adl.observations !== null && adl.observations.trim() !== '',
    ),
);
</script>

<template>
    <div class="flex flex-col gap-4">
        <ChartPanel
            v-if="showForm"
            eyebrow="New entry"
            title="Chart activities of daily living"
        >
            <form class="space-y-7" @submit.prevent="submit">
                <FormSection
                    v-for="section in sections"
                    :key="section.title"
                    :title="section.title"
                >
                    <div
                        v-for="field in section.fields"
                        :key="field.key as string"
                        class="space-y-2 rounded-md border border-border bg-panel p-3"
                    >
                        <Label>{{ field.label }}</Label>
                        <EnumCheckboxGroup
                            :model-value="form[field.key] as string[]"
                            :options="options[field.optionsKey] ?? []"
                            :columns="3"
                            @update:model-value="
                                (val) => {
                                    (form as any)[field.key] = val;
                                }
                            "
                        />
                        <Input
                            :model-value="form[field.commentKey] as string"
                            placeholder="Add a note"
                            @update:model-value="
                                (val) => {
                                    (form as any)[field.commentKey] = val;
                                }
                            "
                        />
                    </div>
                </FormSection>

                <FormSection title="Ambulation and observations">
                    <div
                        class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4"
                    >
                        <div class="space-y-1.5">
                            <Label for="distance_ambulated"
                                >Distance ambulated (ft)</Label
                            >
                            <Input
                                id="distance_ambulated"
                                v-model.number="form.distance_ambulated"
                                type="number"
                                min="0"
                                placeholder="50"
                                class="clinical-num"
                            />
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="observations">Observations</Label>
                        <textarea
                            id="observations"
                            v-model="form.observations"
                            rows="3"
                            placeholder="What you saw, in your own words"
                            class="flex min-h-16 w-full rounded-md border border-input bg-card px-2.5 py-2 text-sm placeholder:text-muted-foreground/70 focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                        />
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

        <ChartPanel
            eyebrow="Flowsheet"
            title="Activities of daily living"
            flush
        >
            <template #actions>
                <Button v-if="!showForm" size="sm" @click="showForm = true">
                    <Plus class="size-4" /> Chart ADLs
                </Button>
            </template>

            <Flowsheet
                :rows="rows"
                :columns="columns"
                measure-label="Care given"
                empty-message="No activities of daily living charted for this patient yet."
            >
                <template #column-action="{ column }">
                    <button
                        v-if="!column.voided && canVoid(column.id)"
                        type="button"
                        class="rounded-sm p-1 text-muted-foreground transition-colors hover:bg-destructive/10 hover:text-destructive"
                        @click="removeAdl(column.id)"
                    >
                        <Trash2 class="size-3.5" />
                        <span class="sr-only">Void this entry</span>
                    </button>
                </template>
            </Flowsheet>
        </ChartPanel>

        <ChartPanel
            v-if="notes.length > 0"
            eyebrow="Narrative"
            title="Nursing observations"
            flush
        >
            <ol class="divide-y divide-border">
                <li
                    v-for="note in notes"
                    :key="note.id"
                    class="flex gap-4 px-4 py-3"
                    :class="note.deleted_at ? 'opacity-50' : ''"
                >
                    <div class="w-20 shrink-0">
                        <div class="clinical-num text-sm font-semibold">
                            {{ chartTime(note.created_at) }}
                        </div>
                        <div
                            class="clinical-num text-[10px] text-muted-foreground"
                        >
                            {{ chartDateShort(note.created_at) }}
                        </div>
                    </div>
                    <div class="min-w-0">
                        <p
                            class="text-sm"
                            :class="note.deleted_at ? 'line-through' : ''"
                        >
                            {{ note.observations }}
                        </p>
                        <p class="mt-1 chart-label">
                            Charted by {{ note.user.name }}
                        </p>
                    </div>
                </li>
            </ol>
        </ChartPanel>
    </div>
</template>
