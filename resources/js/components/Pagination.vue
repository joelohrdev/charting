<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

type Paginator = {
    links: PaginationLink[];
    from: number | null;
    to: number | null;
    total: number;
};

defineProps<{ paginator: Paginator }>();
</script>

<template>
    <div
        v-if="paginator.total > 0"
        class="flex flex-wrap items-center justify-between gap-3 border-t border-border bg-panel px-4 py-2.5"
    >
        <p class="chart-label">
            Records
            <span class="clinical-num"
                >{{ paginator.from ?? 0 }}–{{ paginator.to ?? 0 }}</span
            >
            of
            <span class="clinical-num">{{ paginator.total }}</span>
        </p>

        <div class="flex flex-wrap items-center gap-1">
            <template v-for="(link, idx) in paginator.links" :key="idx">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    preserve-scroll
                    :class="[
                        'inline-flex h-7 min-w-7 items-center justify-center rounded-sm border px-2 clinical-num text-xs transition-colors',
                        link.active
                            ? 'border-primary bg-primary font-semibold text-primary-foreground'
                            : 'border-border bg-card hover:bg-accent hover:text-accent-foreground',
                    ]"
                >
                    <span v-html="link.label" />
                </Link>
                <span
                    v-else
                    class="inline-flex h-7 min-w-7 items-center justify-center rounded-sm border border-border px-2 clinical-num text-xs text-muted-foreground/60"
                    v-html="link.label"
                />
            </template>
        </div>
    </div>
</template>
