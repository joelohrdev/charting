<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';

const props = defineProps<{
    class?: HTMLAttributes['class'];
    colspan?: number;
}>();
</script>

<template>
    <tr>
        <td
            :colspan="props.colspan ?? 1"
            :class="
                cn(
                    'text-muted-foreground px-3 py-10 text-center text-sm',
                    props.class,
                )
            "
        >
            <slot />
        </td>
    </tr>
</template>
