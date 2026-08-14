<script setup lang="ts">
import { computed } from 'vue';

type Props = {
    title: string;
    description?: string;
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
    <section class="space-y-3">
        <header class="flex items-center gap-3">
            <span
                class="h-3.5 w-1 shrink-0 rounded-full"
                :class="accentClass"
                aria-hidden="true"
            />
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
