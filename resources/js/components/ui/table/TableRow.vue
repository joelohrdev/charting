<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';

const props = defineProps<{ class?: HTMLAttributes['class'] }>();
</script>

<template>
    <tr
        data-slot="table-row"
        :class="
            cn(
                'border-b border-border transition-colors last:border-b-0 hover:bg-accent/40 data-[state=selected]:bg-accent',
                props.class,
            )
        "
    >
        <slot />
    </tr>
</template>
