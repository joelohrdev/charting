<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { X } from 'lucide-vue-next';
import { computed, reactive, watch } from 'vue';
import type { ActivityEntry } from '@/components/ActivityFeed.vue';
import ActivityFeed from '@/components/ActivityFeed.vue';
import ChartPanel from '@/components/ChartPanel.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import activityRoutes from '@/routes/activity';

type Option = { value: string; label: string };

type Filters = {
    student: number | null;
    patient: number | null;
    action: string | null;
    from: string | null;
    to: string | null;
};

const props = defineProps<{
    activity: {
        data: ActivityEntry[];
        links: { url: string | null; label: string; active: boolean }[];
        from: number | null;
        to: number | null;
        total: number;
    };
    filters: Filters;
    options: {
        students: Option[];
        patients: Option[];
        actions: Option[];
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Activity', href: activityRoutes.index() }],
    },
});

/** Select items cannot hold an empty value, so "any" stands in for no filter. */
const ANY = 'any';

const form = reactive({
    student: props.filters.student?.toString() ?? ANY,
    patient: props.filters.patient?.toString() ?? ANY,
    action: props.filters.action ?? ANY,
    from: props.filters.from ?? '',
    to: props.filters.to ?? '',
});

const hasFilters = computed(
    () =>
        form.student !== ANY ||
        form.patient !== ANY ||
        form.action !== ANY ||
        form.from !== '' ||
        form.to !== '',
);

const query = () => ({
    student: form.student === ANY ? undefined : form.student,
    patient: form.patient === ANY ? undefined : form.patient,
    action: form.action === ANY ? undefined : form.action,
    from: form.from || undefined,
    to: form.to || undefined,
});

watch(form, () => {
    router.get(activityRoutes.index().url, query(), {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
});

const clearFilters = () => {
    Object.assign(form, {
        student: ANY,
        patient: ANY,
        action: ANY,
        from: '',
        to: '',
    });
};
</script>

<template>
    <Head title="Activity" />

    <div class="flex flex-1 flex-col gap-5">
        <PageHeader
            eyebrow="Roster"
            title="Activity"
            description="Everything your students have been doing, newest first."
        />

        <ChartPanel eyebrow="Filter" title="Narrow the feed">
            <template #actions>
                <Button
                    v-if="hasFilters"
                    size="sm"
                    variant="ghost"
                    @click="clearFilters"
                >
                    <X class="size-4" /> Clear filters
                </Button>
            </template>

            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
                <div class="grid gap-1.5">
                    <Label for="filter-student">Student</Label>
                    <Select v-model="form.student">
                        <SelectTrigger id="filter-student" class="w-full">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem :value="ANY">All students</SelectItem>
                            <SelectItem
                                v-for="option in options.students"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <div class="grid gap-1.5">
                    <Label for="filter-patient">Patient</Label>
                    <Select v-model="form.patient">
                        <SelectTrigger id="filter-patient" class="w-full">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem :value="ANY">All patients</SelectItem>
                            <SelectItem
                                v-for="option in options.patients"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <div class="grid gap-1.5">
                    <Label for="filter-action">Action</Label>
                    <Select v-model="form.action">
                        <SelectTrigger id="filter-action" class="w-full">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem :value="ANY">All actions</SelectItem>
                            <SelectItem
                                v-for="option in options.actions"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <div class="grid gap-1.5">
                    <Label for="filter-from">From</Label>
                    <Input
                        id="filter-from"
                        v-model="form.from"
                        type="date"
                        :max="form.to || undefined"
                        class="clinical-num"
                    />
                </div>

                <div class="grid gap-1.5">
                    <Label for="filter-to">To</Label>
                    <Input
                        id="filter-to"
                        v-model="form.to"
                        type="date"
                        :min="form.from || undefined"
                        class="clinical-num"
                    />
                </div>
            </div>
        </ChartPanel>

        <ChartPanel
            eyebrow="Audit trail"
            :title="`${activity.total} ${activity.total === 1 ? 'entry' : 'entries'}`"
            flush
        >
            <div
                v-if="activity.data.length === 0"
                class="px-4 py-10 text-center text-sm text-muted-foreground"
            >
                {{
                    hasFilters
                        ? 'No activity matches these filters.'
                        : 'Nothing recorded yet. Activity appears here as soon as a student signs in or charts an entry.'
                }}
            </div>

            <div v-else>
                <ActivityFeed :entries="activity.data" show-student />

                <Pagination :paginator="activity" />
            </div>
        </ChartPanel>
    </div>
</template>
