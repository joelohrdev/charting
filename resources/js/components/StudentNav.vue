<script setup lang="ts">
import type { ChartTab } from '@/components/ChartTabs.vue';
import ChartTabs from '@/components/ChartTabs.vue';
import students from '@/routes/students';

const tabs: ChartTab[] = [
    { id: 'active', label: 'Active', href: students.index().url },
    { id: 'invites', label: 'Invited', href: students.invites().url },
    { id: 'deleted', label: 'Removed', href: students.deleted().url },
];
</script>

<template>
    <ChartTabs :tabs="tabs" />
</template>
