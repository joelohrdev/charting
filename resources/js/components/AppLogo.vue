<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';

withDefaults(
    defineProps<{
        /** Hide the wordmark when the rail is collapsed to icons. */
        showWordmark?: boolean;
    }>(),
    { showWordmark: true },
);

const rhythmStrip =
    'M0 12h8l1.8-1.2 1.4 1.2 1.9-9.4 2.4 12.9 1.9-5.4 1.6 1.9H27q2.2 0 3.2-3 1 3 3.2 3h18.6';
</script>

<template>
    <span v-if="showWordmark" class="flex items-end gap-2">
        <span class="text-[15px] leading-none font-semibold text-white"
            >Charting</span
        >
        <!--
            The rhythm strip carries on past the name: the monitor is still
            running. Fixed width, so it never has to match the wordmark.
        -->
        <svg
            class="mb-px h-4 w-[52px] shrink-0 [mask-image:linear-gradient(to_right,black_65%,transparent)] text-sidebar-primary"
            viewBox="0 0 52 16"
            fill="none"
            stroke="currentColor"
            stroke-width="1.6"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
        >
            <path class="motion-safe:opacity-15" :d="rhythmStrip" />
            <!--
                The sweep: a bright head with a fading tail, redrawing the
                trace the way a bedside monitor does.
            -->
            <path
                class="hidden ecg-sweep opacity-60 motion-safe:block"
                style="--sweep-length: 45"
                pathLength="100"
                :d="rhythmStrip"
            />
            <path
                class="hidden ecg-sweep drop-shadow-[0_0_3px_currentColor] motion-safe:block"
                style="--sweep-length: 10"
                pathLength="100"
                :d="rhythmStrip"
            />
        </svg>
    </span>

    <AppLogoIcon v-else class="size-5 text-sidebar-primary" />
</template>
