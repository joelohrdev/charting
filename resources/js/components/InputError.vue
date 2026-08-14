<script setup lang="ts">
defineProps<{
    message?: string;
}>();
</script>

<template>
    <p
        v-show="message"
        class="text-xs font-medium text-destructive"
        role="alert"
    >
        {{ message }}
    </p>
</template>
