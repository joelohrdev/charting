<script setup lang="ts">
import { computed } from 'vue';
import type { VitalFlag } from '@/lib/clinical';
import {
    chartDateShort,
    chartTime,
    vitalFlagClass,
    vitalFlagLabel,
} from '@/lib/clinical';

export type FlowsheetValue = {
    display: string;
    flag?: VitalFlag;
};

export type FlowsheetRow = {
    key: string;
    label: string;
    unit?: string;
    /** Rows sharing a group are banded together under a group heading. */
    group?: string;
};

export type FlowsheetColumn = {
    id: number | string;
    recordedAt: string;
    recordedBy: string;
    voided?: boolean;
    values: Record<string, FlowsheetValue | undefined>;
};

const props = defineProps<{
    rows: readonly FlowsheetRow[];
    columns: readonly FlowsheetColumn[];
    /** Row label for the leading column, e.g. "Measure" or "Observation". */
    measureLabel?: string;
    emptyMessage?: string;
}>();

/**
 * Rows in document order, with a heading inserted wherever the group changes.
 *
 * @type {import('vue').ComputedRef<Array<{ type: 'group', label: string } | { type: 'row', row: FlowsheetRow }>>}
 */
const bodyRows = computed(() => {
    const result: Array<
        { type: 'group'; label: string } | { type: 'row'; row: FlowsheetRow }
    > = [];
    let currentGroup: string | undefined;

    props.rows.forEach((row) => {
        if (row.group && row.group !== currentGroup) {
            currentGroup = row.group;
            result.push({ type: 'group', label: row.group });
        }

        result.push({ type: 'row', row });
    });

    return result;
});

const valueFor = (column: FlowsheetColumn, row: FlowsheetRow): FlowsheetValue =>
    column.values[row.key] ?? { display: '—' };
</script>

<template>
    <div v-if="columns.length === 0" class="px-4 py-10 text-center">
        <p class="text-sm text-muted-foreground">
            {{ emptyMessage ?? 'Nothing charted yet.' }}
        </p>
    </div>

    <div v-else class="overflow-x-auto">
        <table class="w-full border-collapse text-sm">
            <caption class="sr-only">
                Flowsheet, most recent entry first
            </caption>
            <thead>
                <tr class="border-b border-border">
                    <th
                        scope="col"
                        class="sticky left-0 z-10 w-52 min-w-52 border-r border-border bg-panel px-3 py-2 text-left align-top"
                    >
                        <span class="chart-label">{{
                            measureLabel ?? 'Measure'
                        }}</span>
                    </th>
                    <th
                        v-for="column in columns"
                        :key="column.id"
                        scope="col"
                        class="min-w-28 border-r border-border bg-panel px-3 py-2 text-center align-bottom last:border-r-0"
                        :class="column.voided ? 'opacity-50' : ''"
                    >
                        <div class="clinical-num text-sm font-semibold">
                            {{ chartTime(column.recordedAt) }}
                        </div>
                        <div
                            class="clinical-num text-[10px] text-muted-foreground"
                        >
                            {{ chartDateShort(column.recordedAt) }}
                        </div>
                        <div
                            class="mt-0.5 truncate text-[10px] font-normal text-muted-foreground"
                            :title="column.recordedBy"
                        >
                            {{ column.recordedBy }}
                        </div>
                        <div class="mt-1 flex justify-center">
                            <slot name="column-action" :column="column" />
                        </div>
                    </th>
                </tr>
            </thead>
            <tbody>
                <template v-for="(entry, index) in bodyRows" :key="index">
                    <tr
                        v-if="entry.type === 'group'"
                        class="border-b border-border"
                    >
                        <th
                            scope="colgroup"
                            :colspan="columns.length + 1"
                            class="bg-accent/50 p-0 text-left"
                        >
                            <!--
                                The band spans every column, so the cell cannot
                                be sticky itself — its label is instead, and
                                stays pinned to the left edge while the chart
                                scrolls sideways.
                            -->
                            <span
                                class="sticky left-0 inline-block px-3 py-1 chart-label !text-accent-foreground"
                                >{{ entry.label }}</span
                            >
                        </th>
                    </tr>
                    <tr
                        v-else
                        class="border-b border-border last:border-b-0 odd:bg-muted/40"
                    >
                        <th
                            scope="row"
                            class="sticky left-0 z-10 border-r border-border bg-card px-3 py-1.5 text-left font-medium"
                        >
                            {{ entry.row.label }}
                            <span
                                v-if="entry.row.unit"
                                class="ml-1 text-xs font-normal text-muted-foreground"
                                >{{ entry.row.unit }}</span
                            >
                        </th>
                        <td
                            v-for="column in columns"
                            :key="column.id"
                            class="border-r border-border px-3 py-1.5 text-center clinical-num last:border-r-0"
                            :class="[
                                vitalFlagClass(
                                    valueFor(column, entry.row).flag ??
                                        'normal',
                                ),
                                column.voided ? 'line-through opacity-50' : '',
                            ]"
                        >
                            <span
                                v-if="
                                    vitalFlagLabel(
                                        valueFor(column, entry.row).flag ??
                                            'normal',
                                    )
                                "
                                class="sr-only"
                                >{{
                                    vitalFlagLabel(
                                        valueFor(column, entry.row).flag ??
                                            'normal',
                                    )
                                }}</span
                            >
                            {{ valueFor(column, entry.row).display }}
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
</template>
