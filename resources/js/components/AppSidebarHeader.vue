<script setup lang="ts">
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { useClock } from '@/composables/useClock';
import { chartLongDate, chartTime } from '@/lib/clinical';
import type { BreadcrumbItem } from '@/types';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);

const { now } = useClock();
</script>

<template>
    <header
        class="flex h-11 shrink-0 items-center justify-between gap-4 border-b border-border bg-card px-4"
    >
        <div class="flex min-w-0 items-center gap-2">
            <SidebarTrigger class="-ml-1" />
            <Breadcrumbs
                v-if="breadcrumbs && breadcrumbs.length > 0"
                :breadcrumbs="breadcrumbs"
            />
        </div>

        <div class="hidden shrink-0 items-baseline gap-2 sm:flex">
            <span class="clinical-num text-sm font-semibold">{{
                chartTime(now)
            }}</span>
            <span class="chart-label">{{ chartLongDate(now) }}</span>
        </div>
    </header>
</template>
