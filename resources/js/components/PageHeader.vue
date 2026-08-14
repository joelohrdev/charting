<script setup lang="ts">
type Props = {
    title: string;
    eyebrow?: string;
    description?: string;
};

defineProps<Props>();
</script>

<template>
    <header
        class="flex flex-wrap items-end justify-between gap-x-6 gap-y-3 border-b border-border pb-3"
    >
        <div class="min-w-0">
            <p v-if="eyebrow" class="chart-label">{{ eyebrow }}</p>
            <h1 class="text-lg font-semibold tracking-tight">{{ title }}</h1>
            <p v-if="description" class="mt-1 text-sm text-muted-foreground">
                {{ description }}
            </p>
        </div>

        <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2">
            <slot name="actions" />
        </div>
    </header>
</template>
