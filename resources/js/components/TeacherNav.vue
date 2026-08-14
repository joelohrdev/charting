<script setup lang="ts">
import type { ChartTab } from '@/components/ChartTabs.vue';
import ChartTabs from '@/components/ChartTabs.vue';
import teachers from '@/routes/teachers';

const tabs: ChartTab[] = [
    { id: 'active', label: 'Active', href: teachers.index().url },
    { id: 'invites', label: 'Invited', href: teachers.invites().url },
];
</script>

<template>
    <ChartTabs :tabs="tabs" />
</template>
