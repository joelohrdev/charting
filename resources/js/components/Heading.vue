<script setup lang="ts">
type Props = {
    title: string;
    description?: string;
    variant?: 'default' | 'small';
};

withDefaults(defineProps<Props>(), {
    variant: 'default',
});
</script>

<template>
    <header :class="variant === 'small' ? '' : 'mb-6'">
        <h2
            :class="
                variant === 'small'
                    ? 'text-sm font-semibold tracking-tight'
                    : 'text-lg font-semibold tracking-tight'
            "
        >
            {{ title }}
        </h2>
        <p v-if="description" class="mt-1 text-sm text-muted-foreground">
            {{ description }}
        </p>
    </header>
</template>
