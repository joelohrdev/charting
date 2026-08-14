<script setup lang="ts">
type Props = {
    label: string;
    value: string | number;
    unit?: string;
    caption?: string;
};

defineProps<Props>();
</script>

<template>
    <div class="rounded-lg border border-border bg-card px-4 py-3">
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
