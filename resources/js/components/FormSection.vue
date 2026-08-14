<script setup lang="ts">
type Props = {
    title: string;
    description?: string;
};

defineProps<Props>();
</script>

<template>
    <section class="space-y-3">
        <header class="flex items-center gap-3">
            <h3
                class="text-[11px] font-semibold tracking-[0.1em] text-foreground uppercase"
            >
                {{ title }}
            </h3>
            <span class="h-px flex-1 bg-border" aria-hidden="true" />
        </header>

        <p v-if="description" class="text-xs text-muted-foreground">
            {{ description }}
        </p>

        <slot />
    </section>
</template>
