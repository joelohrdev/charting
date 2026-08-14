<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ChevronRight, Plus, Search } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import ChartPanel from '@/components/ChartPanel.vue';
import ImportPatientsDialog from '@/components/ImportPatientsDialog.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableEmpty,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { ageInYears, chartDate } from '@/lib/clinical';
import {
    acuityBarClass,
    isolationBadgeClass,
    statusBadgeClass,
} from '@/lib/status';
import patientsRoutes from '@/routes/patients';

type Patient = {
    id: number;
    name: string;
    mrn: string;
    gender: string;
    birth_date: string;
    room: string;
    admission_date: string;
    attending_md: string;
    diagnosis: string;
    diet_order: string;
    activity_level: string;
    status: string;
    isolation: string;
    unit: string;
};

const props = defineProps<{
    patients: {
        data: Patient[];
        links: { url: string | null; label: string; active: boolean }[];
        from: number | null;
        to: number | null;
        total: number;
    };
    search: string;
    canCreate: boolean;
    canImport: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Patients', href: patientsRoutes.index() }],
    },
});

const search = ref(props.search ?? '');

let timer: ReturnType<typeof setTimeout> | undefined;
watch(search, (value) => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        router.get(
            patientsRoutes.index().url,
            { search: value || undefined },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }, 300);
});

const openPatient = (patient: Patient) => {
    router.visit(patientsRoutes.show(patient.id).url);
};
</script>

<template>
    <Head title="Patients" />

    <div class="flex flex-1 flex-col gap-5">
        <PageHeader
            eyebrow="Census"
            title="Patients"
            description="Open a record to chart vitals, intake and output, or activities of daily living."
        >
            <template #actions>
                <ImportPatientsDialog v-if="canImport" />
                <Button v-if="canCreate" as-child size="sm">
                    <Link :href="patientsRoutes.create().url">
                        <Plus class="size-4" /> Admit patient
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <ChartPanel flush>
            <template #header>
                <div class="relative w-full max-w-sm">
                    <Search
                        class="absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        v-model="search"
                        placeholder="Search by patient name"
                        class="h-8 pl-8"
                        aria-label="Search patients by name"
                    />
                </div>
            </template>

            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead class="w-1 p-0"
                            ><span class="sr-only">Acuity</span></TableHead
                        >
                        <TableHead>Room</TableHead>
                        <TableHead>Patient</TableHead>
                        <TableHead>Age / Sex</TableHead>
                        <TableHead>Admitted</TableHead>
                        <TableHead>Attending</TableHead>
                        <TableHead>Working diagnosis</TableHead>
                        <TableHead>Diet &amp; activity</TableHead>
                        <TableHead>Precautions</TableHead>
                        <TableHead class="w-8"></TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow
                        v-for="patient in patients.data"
                        :key="patient.id"
                        class="group cursor-pointer"
                        @click="openPatient(patient)"
                    >
                        <TableCell class="w-1 p-0">
                            <span
                                class="block h-full min-h-9 w-1"
                                :class="acuityBarClass(patient.status)"
                                :aria-label="patient.status"
                            />
                        </TableCell>
                        <TableCell>
                            <span class="clinical-num text-sm font-semibold">{{
                                patient.room
                            }}</span>
                            <div class="chart-label">{{ patient.unit }}</div>
                        </TableCell>
                        <TableCell>
                            <div class="font-medium">{{ patient.name }}</div>
                            <div
                                class="clinical-num text-xs text-muted-foreground"
                            >
                                {{ patient.mrn }}
                            </div>
                        </TableCell>
                        <TableCell class="clinical-num text-sm">
                            {{ ageInYears(patient.birth_date) }} /
                            {{ patient.gender.charAt(0).toUpperCase() }}
                            <div
                                class="clinical-num text-xs text-muted-foreground"
                            >
                                {{ chartDate(patient.birth_date) }}
                            </div>
                        </TableCell>
                        <TableCell class="clinical-num text-sm">
                            {{ chartDate(patient.admission_date) }}
                        </TableCell>
                        <TableCell class="text-sm">
                            {{ patient.attending_md }}
                        </TableCell>
                        <TableCell class="max-w-64 whitespace-normal">
                            <div class="line-clamp-2 text-sm">
                                {{ patient.diagnosis }}
                            </div>
                            <span
                                v-if="patient.status"
                                :class="statusBadgeClass(patient.status)"
                                class="mt-1"
                                >{{ patient.status }}</span
                            >
                        </TableCell>
                        <TableCell class="max-w-48 whitespace-normal">
                            <div class="text-sm">{{ patient.diet_order }}</div>
                            <div class="text-xs text-muted-foreground">
                                {{ patient.activity_level }}
                            </div>
                        </TableCell>
                        <TableCell>
                            <span
                                :class="isolationBadgeClass(patient.isolation)"
                                >{{ patient.isolation || 'Standard' }}</span
                            >
                        </TableCell>
                        <TableCell class="text-right">
                            <ChevronRight
                                class="ml-auto size-4 text-muted-foreground transition-transform group-hover:translate-x-0.5 group-hover:text-foreground"
                            />
                        </TableCell>
                    </TableRow>
                    <TableEmpty v-if="patients.data.length === 0" :colspan="10">
                        No patients match this search. Clear the filter to see
                        the full census.
                    </TableEmpty>
                </TableBody>
            </Table>

            <Pagination :paginator="patients" />
        </ChartPanel>
    </div>
</template>
