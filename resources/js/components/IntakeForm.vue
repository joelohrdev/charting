<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import ChartPanel from '@/components/ChartPanel.vue';
import EnumCheckboxGroup from '@/components/EnumCheckboxGroup.vue';
import type { FlowsheetColumn, FlowsheetRow } from '@/components/Flowsheet.vue';
import Flowsheet from '@/components/Flowsheet.vue';
import FormSection from '@/components/FormSection.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useCanVoidEntry } from '@/composables/useCanVoidEntry';
import intakesRoutes from '@/routes/intakes';
import patientsRoutes from '@/routes/patients';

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

const props = defineProps<{
    patientId: number;
    intakes: Intake[];
    options: {
        appetite: Option[];
        unable_to_eat_drink: Option[];
        urine_characteristics: Option[];
        stool_amount: Option[];
        stool_characteristics: Option[];
        emesis_characteristics: Option[];
        emesis_amount: Option[];
    };
}>();

const showForm = ref(false);

type IntakeFormShape = {
    appetite: string[];
    appetite_comment: string;
    unable_to_eat_drink: string[];
    unable_to_eat_drink_comment: string;
    percentage_eaten: number | null;
    liquids: number | null;
    urine: number | null;
    unmeasured_urine_occurrence: number | null;
    urine_characteristics: string[];
    urine_characteristics_comment: string;
    stool: number | null;
    stool_amount: string[];
    stool_amount_comment: string;
    unmeasured_stool_occurrence: number | null;
    stool_characteristics: string[];
    stool_characteristics_comment: string;
    unmeasured_emesis_occurrence: number | null;
    emesis_characteristics: string[];
    emesis_characteristics_comment: string;
    emesis_amount: string[];
    emesis_amount_comment: string;
};

const blank = (): IntakeFormShape => ({
    appetite: [],
    appetite_comment: '',
    unable_to_eat_drink: [],
    unable_to_eat_drink_comment: '',
    percentage_eaten: null,
    liquids: null,
    urine: null,
    unmeasured_urine_occurrence: null,
    urine_characteristics: [],
    urine_characteristics_comment: '',
    stool: null,
    stool_amount: [],
    stool_amount_comment: '',
    unmeasured_stool_occurrence: null,
    stool_characteristics: [],
    stool_characteristics_comment: '',
    unmeasured_emesis_occurrence: null,
    emesis_characteristics: [],
    emesis_characteristics_comment: '',
    emesis_amount: [],
    emesis_amount_comment: '',
});

const form = useForm<IntakeFormShape>(blank());

const canVoidEntry = useCanVoidEntry();

/** The void control shows only on entries the signed-in user may void. */
const canVoid = (id: number | string): boolean => {
    const entry = props.intakes.find((intake) => intake.id === Number(id));

    return entry !== undefined && canVoidEntry(entry.user.id);
};

const closeForm = () => {
    showForm.value = false;
    form.reset();
    form.clearErrors();
};

const submit = () => {
    form.post(patientsRoutes.intakes.store(props.patientId).url, {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            showForm.value = false;
        },
    });
};

const removeIntake = (id: number | string) => {
    if (!confirm('Void this entry? It stays on the record, struck through.')) {
        return;
    }

    router.delete(intakesRoutes.destroy(Number(id)).url, {
        preserveScroll: true,
    });
};

const labelFor = (options: Option[], value: string): string =>
    options.find((option) => option.value === value)?.label ?? value;

const labelList = (options: Option[], values: string[] | null): string =>
    values && values.length > 0
        ? values.map((value) => labelFor(options, value)).join(', ')
        : '—';

/** Voided entries stay visible but are excluded from the running balance. */
const counted = computed(() =>
    props.intakes.filter((intake) => intake.deleted_at === null),
);

const totalIntake = computed(() =>
    counted.value.reduce((total, intake) => total + (intake.liquids ?? 0), 0),
);

const totalOutput = computed(() =>
    counted.value.reduce(
        (total, intake) => total + (intake.urine ?? 0) + (intake.stool ?? 0),
        0,
    ),
);

const balance = computed(() => totalIntake.value - totalOutput.value);

const rows: FlowsheetRow[] = [
    { key: 'appetite', label: 'Appetite', group: 'Intake' },
    {
        key: 'percentage_eaten',
        label: 'Meal eaten',
        unit: '%',
        group: 'Intake',
    },
    { key: 'liquids', label: 'Oral liquids', unit: 'mL', group: 'Intake' },
    { key: 'urine', label: 'Urine', unit: 'mL', group: 'Output' },
    { key: 'stool', label: 'Stool', unit: 'mL', group: 'Output' },
    { key: 'emesis', label: 'Emesis episodes', group: 'Output' },
];

const text = (value: string | number | null | undefined) => ({
    display:
        value === null || value === undefined || value === ''
            ? '—'
            : String(value),
});

const columns = computed<FlowsheetColumn[]>(() =>
    [...props.intakes]
        .sort(
            (a, b) =>
                new Date(b.created_at).getTime() -
                new Date(a.created_at).getTime(),
        )
        .map((intake) => ({
            id: intake.id,
            recordedAt: intake.created_at,
            recordedBy: intake.user.name,
            voided: intake.deleted_at !== null,
            values: {
                appetite: text(
                    labelList(props.options.appetite, intake.appetite),
                ),
                percentage_eaten: text(intake.percentage_eaten),
                liquids: text(intake.liquids),
                urine: text(intake.urine),
                stool: text(intake.stool),
                emesis: text(intake.unmeasured_emesis_occurrence ?? 0),
            },
        })),
);
</script>

<template>
    <div class="flex flex-col gap-4">
        <ChartPanel
            v-if="showForm"
            eyebrow="New entry"
            title="Chart intake and output"
        >
            <form class="space-y-7" @submit.prevent="submit">
                <FormSection title="Nutrition">
                    <div
                        class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4"
                    >
                        <div class="space-y-1.5">
                            <Label for="percentage_eaten">Meal eaten (%)</Label>
                            <Input
                                id="percentage_eaten"
                                v-model.number="form.percentage_eaten"
                                type="number"
                                min="0"
                                max="100"
                                placeholder="75"
                                class="clinical-num"
                            />
                            <InputError
                                :message="form.errors.percentage_eaten"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="liquids">Oral liquids (mL)</Label>
                            <Input
                                id="liquids"
                                v-model.number="form.liquids"
                                type="number"
                                min="0"
                                placeholder="500"
                                class="clinical-num"
                            />
                        </div>
                    </div>

                    <div class="space-y-2">
                        <Label>Appetite</Label>
                        <EnumCheckboxGroup
                            v-model="form.appetite"
                            :options="options.appetite"
                            :columns="3"
                        />
                        <Input
                            v-model="form.appetite_comment"
                            placeholder="Add a note"
                        />
                    </div>

                    <div class="space-y-2">
                        <Label>Unable to eat or drink</Label>
                        <EnumCheckboxGroup
                            v-model="form.unable_to_eat_drink"
                            :options="options.unable_to_eat_drink"
                            :columns="3"
                        />
                        <Input
                            v-model="form.unable_to_eat_drink_comment"
                            placeholder="Add a note"
                        />
                    </div>
                </FormSection>

                <FormSection title="Urine">
                    <div
                        class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4"
                    >
                        <div class="space-y-1.5">
                            <Label for="urine">Measured (mL)</Label>
                            <Input
                                id="urine"
                                v-model.number="form.urine"
                                type="number"
                                min="0"
                                placeholder="400"
                                class="clinical-num"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="unmeasured_urine_occurrence"
                                >Unmeasured episodes</Label
                            >
                            <Input
                                id="unmeasured_urine_occurrence"
                                v-model.number="
                                    form.unmeasured_urine_occurrence
                                "
                                type="number"
                                min="0"
                                placeholder="0"
                                class="clinical-num"
                            />
                        </div>
                    </div>

                    <div class="space-y-2">
                        <Label>Characteristics</Label>
                        <EnumCheckboxGroup
                            v-model="form.urine_characteristics"
                            :options="options.urine_characteristics"
                            :columns="3"
                        />
                        <Input
                            v-model="form.urine_characteristics_comment"
                            placeholder="Add a note"
                        />
                    </div>
                </FormSection>

                <FormSection title="Stool">
                    <div
                        class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4"
                    >
                        <div class="space-y-1.5">
                            <Label for="stool">Measured (mL)</Label>
                            <Input
                                id="stool"
                                v-model.number="form.stool"
                                type="number"
                                min="0"
                                placeholder="0"
                                class="clinical-num"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="unmeasured_stool_occurrence"
                                >Unmeasured episodes</Label
                            >
                            <Input
                                id="unmeasured_stool_occurrence"
                                v-model.number="
                                    form.unmeasured_stool_occurrence
                                "
                                type="number"
                                min="0"
                                placeholder="0"
                                class="clinical-num"
                            />
                        </div>
                    </div>

                    <div class="space-y-2">
                        <Label>Amount</Label>
                        <EnumCheckboxGroup
                            v-model="form.stool_amount"
                            :options="options.stool_amount"
                            :columns="3"
                        />
                        <Input
                            v-model="form.stool_amount_comment"
                            placeholder="Add a note"
                        />
                    </div>

                    <div class="space-y-2">
                        <Label>Characteristics</Label>
                        <EnumCheckboxGroup
                            v-model="form.stool_characteristics"
                            :options="options.stool_characteristics"
                            :columns="3"
                        />
                        <Input
                            v-model="form.stool_characteristics_comment"
                            placeholder="Add a note"
                        />
                    </div>
                </FormSection>

                <FormSection title="Emesis">
                    <div
                        class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4"
                    >
                        <div class="space-y-1.5">
                            <Label for="unmeasured_emesis_occurrence"
                                >Episodes</Label
                            >
                            <Input
                                id="unmeasured_emesis_occurrence"
                                v-model.number="
                                    form.unmeasured_emesis_occurrence
                                "
                                type="number"
                                min="0"
                                placeholder="0"
                                class="clinical-num"
                            />
                        </div>
                    </div>

                    <div class="space-y-2">
                        <Label>Characteristics</Label>
                        <EnumCheckboxGroup
                            v-model="form.emesis_characteristics"
                            :options="options.emesis_characteristics"
                            :columns="3"
                        />
                        <Input
                            v-model="form.emesis_characteristics_comment"
                            placeholder="Add a note"
                        />
                    </div>

                    <div class="space-y-2">
                        <Label>Amount</Label>
                        <EnumCheckboxGroup
                            v-model="form.emesis_amount"
                            :options="options.emesis_amount"
                            :columns="3"
                        />
                        <Input
                            v-model="form.emesis_amount_comment"
                            placeholder="Add a note"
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

        <ChartPanel eyebrow="Flowsheet" title="Intake and output" flush>
            <template #actions>
                <Button v-if="!showForm" size="sm" @click="showForm = true">
                    <Plus class="size-4" /> Chart intake / output
                </Button>
            </template>

            <!-- Running totals: the number the shift hand-off actually asks for. -->
            <dl
                v-if="columns.length > 0"
                class="grid grid-cols-3 border-b border-border"
            >
                <div class="border-r border-border px-4 py-2.5">
                    <dt class="chart-label">Total intake</dt>
                    <dd class="clinical-num text-lg font-semibold">
                        {{ totalIntake }}
                        <span class="text-xs font-normal text-muted-foreground"
                            >mL</span
                        >
                    </dd>
                </div>
                <div class="border-r border-border px-4 py-2.5">
                    <dt class="chart-label">Total output</dt>
                    <dd class="clinical-num text-lg font-semibold">
                        {{ totalOutput }}
                        <span class="text-xs font-normal text-muted-foreground"
                            >mL</span
                        >
                    </dd>
                </div>
                <div class="px-4 py-2.5">
                    <dt class="chart-label">Balance</dt>
                    <dd
                        class="clinical-num text-lg font-semibold"
                        :class="balance < 0 ? 'text-warning' : 'text-success'"
                    >
                        {{ balance > 0 ? '+' : '' }}{{ balance }}
                        <span class="text-xs font-normal text-muted-foreground"
                            >mL</span
                        >
                    </dd>
                </div>
            </dl>

            <Flowsheet
                :rows="rows"
                :columns="columns"
                measure-label="Observation"
                empty-message="No intake or output charted for this patient yet."
            >
                <template #column-action="{ column }">
                    <button
                        v-if="!column.voided && canVoid(column.id)"
                        type="button"
                        class="rounded-sm p-1 text-muted-foreground transition-colors hover:bg-destructive/10 hover:text-destructive"
                        @click="removeIntake(column.id)"
                    >
                        <Trash2 class="size-3.5" />
                        <span class="sr-only">Void this entry</span>
                    </button>
                </template>
            </Flowsheet>
        </ChartPanel>
    </div>
</template>
