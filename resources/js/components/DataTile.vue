<script setup lang="ts">
import { computed } from 'vue';

type Props = {
    label: string;
    value: string | number;
    unit?: string;
    caption?: string;
    accent?: 'primary' | 'critical' | 'caution' | 'positive' | 'info';
};

const props = withDefaults(defineProps<Props>(), {
    accent: 'primary',
});

const accentClass = computed(
    () =>
        ({
            primary: 'bg-primary',
            critical: 'bg-destructive',
            caution: 'bg-warning',
            positive: 'bg-success',
            info: 'bg-info',
        })[props.accent],
);
</script>

<template>
    <div
        class="relative flex flex-col justify-between overflow-hidden rounded-lg border border-border bg-card px-4 py-3"
    >
        <span
            class="absolute inset-y-0 left-0 w-1"
            :class="accentClass"
            aria-hidden="true"
        />
        <p class="chart-label">{{ label }}</p>
        <p class="mt-1.5 flex items-baseline gap-1">
            <span class="clinical-num text-3xl leading-none font-semibold">{{
                value
            }}</span>
            <span v-if="unit" class="text-xs text-muted-foreground">{{
                unit
            }}</span>
        </p>
        <p v-if="caption" class="mt-1.5 text-xs text-muted-foreground">
            {{ caption }}
        </p>
    </div>
</template>
