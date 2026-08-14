<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import PatientController from '@/actions/App/Http/Controllers/PatientController';
import ChartPanel from '@/components/ChartPanel.vue';
import FormSection from '@/components/FormSection.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import patients from '@/routes/patients';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Patients', href: patients.index() },
            { title: 'Admit patient', href: patients.create() },
        ],
    },
});

type Field = {
    name: string;
    label: string;
    type: string;
    placeholder?: string;
    mono?: boolean;
};

type Group = {
    title: string;
    accent: 'primary' | 'critical' | 'caution' | 'positive' | 'info';
    fields: Field[];
};

/** Grouped the way an admission is taken: who, where, why, what to watch. */
const groups: Group[] = [
    {
        title: 'Identification',
        accent: 'info',
        fields: [
            {
                name: 'name',
                label: 'Full name',
                type: 'text',
                placeholder: 'Marla Chen',
            },
            {
                name: 'gender',
                label: 'Gender',
                type: 'text',
                placeholder: 'Female',
            },
            {
                name: 'birth_date',
                label: 'Date of birth',
                type: 'date',
                mono: true,
            },
            {
                name: 'mrn',
                label: 'MRN',
                type: 'text',
                placeholder: 'MRN-004821',
                mono: true,
            },
        ],
    },
    {
        title: 'Location and admission',
        accent: 'primary',
        fields: [
            {
                name: 'unit',
                label: 'Unit',
                type: 'text',
                placeholder: 'Med-Surg 4W',
            },
            {
                name: 'room',
                label: 'Room',
                type: 'text',
                placeholder: '412-A',
                mono: true,
            },
            {
                name: 'admission_date',
                label: 'Admitted',
                type: 'datetime-local',
                mono: true,
            },
            {
                name: 'attending_md',
                label: 'Attending',
                type: 'text',
                placeholder: 'Dr. Okafor',
            },
        ],
    },
    {
        title: 'Clinical picture',
        accent: 'positive',
        fields: [
            {
                name: 'diagnosis',
                label: 'Working diagnosis',
                type: 'text',
                placeholder: 'Community-acquired pneumonia',
            },
            {
                name: 'procedure',
                label: 'Procedure',
                type: 'text',
                placeholder: 'None',
            },
            {
                name: 'diet_order',
                label: 'Diet order',
                type: 'text',
                placeholder: 'Regular, no added salt',
            },
            {
                name: 'activity_level',
                label: 'Activity level',
                type: 'text',
                placeholder: 'Up with assist',
            },
        ],
    },
    {
        title: 'Indicators',
        accent: 'caution',
        fields: [
            {
                name: 'status',
                label: 'Condition',
                type: 'text',
                placeholder: 'Stable',
            },
            {
                name: 'isolation',
                label: 'Precautions',
                type: 'text',
                placeholder: 'Standard',
            },
        ],
    },
];
</script>

<template>
    <Head title="Admit patient" />

    <div class="mx-auto flex w-full max-w-4xl flex-1 flex-col gap-5">
        <PageHeader
            eyebrow="New record"
            title="Admit patient"
            description="Open a chart so vitals, intake and output, and ADLs can be documented against it."
        />

        <Form
            v-bind="PatientController.store.form()"
            v-slot="{ errors, processing }"
        >
            <ChartPanel
                accent="primary"
                eyebrow="Face sheet"
                title="Patient details"
            >
                <div class="space-y-7">
                    <FormSection
                        v-for="group in groups"
                        :key="group.title"
                        :title="group.title"
                        :accent="group.accent"
                    >
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div
                                v-for="field in group.fields"
                                :key="field.name"
                                class="space-y-1.5"
                            >
                                <Label :for="field.name">{{
                                    field.label
                                }}</Label>
                                <Input
                                    :id="field.name"
                                    :name="field.name"
                                    :type="field.type"
                                    :placeholder="field.placeholder"
                                    :class="field.mono ? 'clinical-num' : ''"
                                />
                                <InputError :message="errors[field.name]" />
                            </div>
                        </div>
                    </FormSection>
                </div>

                <template #footer>
                    <div class="flex w-full items-center justify-end gap-2">
                        <Button as-child variant="ghost">
                            <Link :href="patients.index().url">Cancel</Link>
                        </Button>
                        <Button :disabled="processing" type="submit">
                            Open chart
                        </Button>
                    </div>
                </template>
            </ChartPanel>
        </Form>
    </div>
</template>
