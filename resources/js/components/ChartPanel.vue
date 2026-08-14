<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';

type Props = {
    title?: string;
    eyebrow?: string;
    /** Drop the body padding when the panel holds a full-bleed table. */
    flush?: boolean;
    class?: HTMLAttributes['class'];
    bodyClass?: HTMLAttributes['class'];
};

const props = withDefaults(defineProps<Props>(), {
    flush: false,
});
</script>

<template>
    <section
        :class="
            cn(
                'flex flex-col overflow-hidden rounded-lg border border-border bg-card text-card-foreground',
                props.class,
            )
        "
    >
        <header
            v-if="title || eyebrow || $slots.actions || $slots.header"
            class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 border-b border-border bg-panel px-4 py-2.5"
        >
            <slot name="header">
                <div class="min-w-0">
                    <p v-if="eyebrow" class="chart-label">{{ eyebrow }}</p>
                    <h2
                        v-if="title"
                        class="truncate text-sm font-semibold tracking-tight"
                    >
                        {{ title }}
                    </h2>
                </div>
            </slot>

            <div v-if="$slots.actions" class="flex items-center gap-2">
                <slot name="actions" />
            </div>
        </header>

        <div :class="cn(flush ? '' : 'p-4', props.bodyClass)">
            <slot />
        </div>

        <footer
            v-if="$slots.footer"
            class="border-t border-border bg-panel px-4 py-2.5"
        >
            <slot name="footer" />
        </footer>
    </section>
</template>
