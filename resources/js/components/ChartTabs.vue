<script setup lang="ts">
import type { InertiaLinkProps } from '@inertiajs/vue3';
import { Link } from '@inertiajs/vue3';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { cn } from '@/lib/utils';

export type ChartTab = {
    id: string;
    label: string;
    /** Present for tabs that navigate; omitted for tabs held in local state. */
    href?: NonNullable<InertiaLinkProps['href']>;
};

type Props = {
    tabs: readonly ChartTab[];
    /** Active tab id for state-driven tabs. Ignored when tabs have hrefs. */
    modelValue?: string;
};

const props = defineProps<Props>();

const emit = defineEmits<{ 'update:modelValue': [value: string] }>();

const { isCurrentUrl } = useCurrentUrl();

const isActive = (tab: ChartTab): boolean =>
    tab.href ? isCurrentUrl(tab.href) : props.modelValue === tab.id;

const tabClass = (tab: ChartTab): string =>
    cn(
        'relative inline-flex items-center gap-2 rounded-t-md border border-b-0 px-4 py-2 text-xs font-semibold tracking-[0.08em] uppercase transition-colors',
        isActive(tab)
            ? 'border-border bg-card text-foreground'
            : 'border-transparent text-muted-foreground hover:bg-card/60 hover:text-foreground',
    );
</script>

<template>
    <!--
        The rule lives on the wrapper and the strip is pulled down onto it, so
        the active tab masks it without any child overflowing the scroll
        container — a child `-mb-px` here would raise a stray 1px scrollbar,
        because `overflow-x: auto` makes `overflow-y` compute to `auto` too.
    -->
    <div class="border-b border-border">
        <nav class="-mb-px flex items-end gap-1 overflow-x-auto">
            <template v-for="tab in tabs" :key="tab.id">
                <Link
                    v-if="tab.href"
                    :href="tab.href"
                    :class="tabClass(tab)"
                    :aria-current="isActive(tab) ? 'page' : undefined"
                >
                    <span
                        v-if="isActive(tab)"
                        class="absolute inset-x-0 top-0 h-0.5 bg-primary"
                    />
                    {{ tab.label }}
                </Link>
                <button
                    v-else
                    type="button"
                    :class="tabClass(tab)"
                    :aria-selected="isActive(tab)"
                    @click="emit('update:modelValue', tab.id)"
                >
                    <span
                        v-if="isActive(tab)"
                        class="absolute inset-x-0 top-0 h-0.5 bg-primary"
                    />
                    {{ tab.label }}
                </button>
            </template>
        </nav>
    </div>
</template>
