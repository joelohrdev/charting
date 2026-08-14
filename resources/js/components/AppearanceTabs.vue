<script setup lang="ts">
import { Monitor, Moon, Sun } from 'lucide-vue-next';
import { useAppearance } from '@/composables/useAppearance';

const { appearance, updateAppearance } = useAppearance();

const tabs = [
    { value: 'light', Icon: Sun, label: 'Day' },
    { value: 'dark', Icon: Moon, label: 'Night' },
    { value: 'system', Icon: Monitor, label: 'Match device' },
] as const;
</script>

<template>
    <div
        class="inline-flex overflow-hidden rounded-md border border-border bg-card"
        role="group"
    >
        <button
            v-for="{ value, Icon, label } in tabs"
            :key="value"
            type="button"
            :aria-pressed="appearance === value"
            :class="[
                'flex items-center gap-1.5 border-r border-border px-3.5 py-2 text-xs font-semibold tracking-[0.08em] uppercase transition-colors last:border-r-0',
                appearance === value
                    ? 'bg-primary text-primary-foreground'
                    : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground',
            ]"
            @click="updateAppearance(value)"
        >
            <component :is="Icon" class="size-4" />
            {{ label }}
        </button>
    </div>
</template>
