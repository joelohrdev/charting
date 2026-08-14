<script setup lang="ts">
import { computed } from 'vue';
import { Checkbox } from '@/components/ui/checkbox';

type Option = { value: string; label: string };

const props = withDefaults(
    defineProps<{
        modelValue: string[];
        options: Option[];
        columns?: 2 | 3 | 4;
    }>(),
    { columns: 3 },
);

const emit = defineEmits<{
    'update:modelValue': [value: string[]];
}>();

/** Written out in full so Tailwind can see every class it needs to build. */
const columnClass = computed(
    () =>
        ({
            2: 'grid-cols-1 sm:grid-cols-2',
            3: 'grid-cols-2 sm:grid-cols-3',
            4: 'grid-cols-2 sm:grid-cols-3 lg:grid-cols-4',
        })[props.columns],
);

const toggle = (value: string) => {
    if (props.modelValue.includes(value)) {
        emit(
            'update:modelValue',
            props.modelValue.filter((entry) => entry !== value),
        );
    } else {
        emit('update:modelValue', [...props.modelValue, value]);
    }
};
</script>

<template>
    <div class="grid gap-x-4 gap-y-1" :class="columnClass">
        <label
            v-for="opt in options"
            :key="opt.value"
            class="flex cursor-pointer items-center gap-2 rounded-sm px-2 py-1 text-sm transition-colors hover:bg-accent/60"
        >
            <Checkbox
                :model-value="modelValue.includes(opt.value)"
                @update:model-value="toggle(opt.value)"
            />
            {{ opt.label }}
        </label>
    </div>
</template>
