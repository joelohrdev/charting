<script setup lang="ts">
import ChartPanel from '@/components/ChartPanel.vue';
import type { ChartTab } from '@/components/ChartTabs.vue';
import ChartTabs from '@/components/ChartTabs.vue';
import PageHeader from '@/components/PageHeader.vue';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';

const tabs: ChartTab[] = [
    { id: 'profile', label: 'Profile', href: editProfile() },
    { id: 'security', label: 'Security', href: editSecurity() },
    { id: 'appearance', label: 'Appearance', href: editAppearance() },
];
</script>

<template>
    <div class="flex flex-1 flex-col gap-5">
        <PageHeader
            eyebrow="Account"
            title="Settings"
            description="Your details, sign-in security, and how the chart looks on this device."
        />

        <div>
            <ChartTabs :tabs="tabs" />

            <ChartPanel class="rounded-t-none border-t-0" body-class="p-5">
                <div class="max-w-2xl space-y-10">
                    <slot />
                </div>
            </ChartPanel>
        </div>
    </div>
</template>
