<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AppLogo from '@/components/AppLogo.vue';
import { dashboard, login } from '@/routes';

/** A real strip of a flowsheet, one value out of range — the whole product. */
const sample = {
    times: ['0600', '1000', '1400'],
    rows: [
        {
            label: 'Temperature',
            unit: '°F',
            values: ['98.4', '99.1', '100.8'],
            flagged: 2,
        },
        {
            label: 'Heart rate',
            unit: 'bpm',
            values: ['72', '78', '104'],
            flagged: 2,
        },
        {
            label: 'Blood pressure',
            unit: 'mmHg',
            values: ['118/74', '122/78', '128/82'],
            flagged: -1,
        },
        { label: 'SpO₂', unit: '%', values: ['98', '97', '96'], flagged: -1 },
        { label: 'Pain score', unit: '', values: ['2', '3', '6'], flagged: 2 },
    ],
};

const capabilities = [
    {
        title: 'Chart at the bedside',
        body: 'Vitals, intake and output, and ADLs are entered on the forms students will meet on placement.',
    },
    {
        title: 'Flag what matters',
        body: 'Values outside the adult reference range are marked as they are charted, so a student learns to look twice.',
    },
    {
        title: 'Supervise the record',
        body: 'Every entry carries a name and a time. Instructors see what each student documented, and when.',
    },
];
</script>

<template>
    <Head title="Charting" />

    <div class="flex min-h-svh flex-col bg-background chart-paper">
        <header class="bg-sidebar">
            <div
                class="mx-auto flex h-14 w-full max-w-[1200px] items-center justify-between px-4"
            >
                <AppLogo />

                <nav class="flex items-center">
                    <Link
                        :href="$page.props.auth.user ? dashboard() : login()"
                        class="rounded-md px-3 py-1.5 text-xs font-semibold tracking-[0.08em] text-white uppercase transition-colors hover:bg-white/10"
                    >
                        {{ $page.props.auth.user ? 'Open chart' : 'Sign in' }}
                    </Link>
                </nav>
            </div>
        </header>

        <main
            class="mx-auto grid w-full max-w-[1200px] flex-1 items-center gap-10 px-4 py-14 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.05fr)] lg:py-20"
        >
            <div>
                <p class="chart-label">
                    Clinical documentation for nursing programs
                </p>
                <h1
                    class="mt-3 text-3xl leading-tight font-semibold tracking-tight text-balance sm:text-4xl"
                >
                    Students learn to chart by charting.
                </h1>
                <p class="mt-4 max-w-lg text-base text-muted-foreground">
                    A flowsheet, a patient banner, and a running record — built
                    the way a hospital chart is built, so what a student
                    practises here transfers to the floor.
                </p>

                <div class="mt-7 flex flex-wrap items-center gap-3">
                    <Link
                        :href="$page.props.auth.user ? dashboard() : login()"
                        class="rounded-md bg-primary px-5 py-2.5 text-sm font-semibold text-primary-foreground transition-colors hover:bg-primary/90"
                    >
                        {{ $page.props.auth.user ? 'Open chart' : 'Sign in' }}
                    </Link>
                    <span class="text-xs text-muted-foreground">
                        Accounts are issued by your program.
                    </span>
                </div>
            </div>

            <!-- The product, not a picture of it. -->
            <div
                class="overflow-hidden rounded-lg border border-border bg-card"
                aria-hidden="true"
            >
                <div
                    class="flex items-center justify-between border-b border-border bg-panel px-4 py-2.5"
                >
                    <div>
                        <p class="chart-label">Flowsheet</p>
                        <p class="text-sm font-semibold">Vital signs</p>
                    </div>
                    <span
                        class="inline-flex items-baseline gap-1.5 rounded-sm bg-info/10 px-2 py-1 text-info ring-1 ring-info/25"
                    >
                        <span class="chart-label !text-info/80">Room</span>
                        <span class="clinical-num text-sm font-semibold"
                            >412-A</span
                        >
                    </span>
                </div>

                <table class="w-full border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-border">
                            <th
                                class="w-40 border-r border-border bg-panel px-3 py-2 text-left"
                            >
                                <span class="chart-label">Measure</span>
                            </th>
                            <th
                                v-for="time in sample.times"
                                :key="time"
                                class="border-r border-border bg-panel px-3 py-2 text-center clinical-num text-sm font-semibold last:border-r-0"
                            >
                                {{ time }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="row in sample.rows"
                            :key="row.label"
                            class="border-b border-border last:border-b-0 odd:bg-muted/40"
                        >
                            <th
                                class="border-r border-border px-3 py-1.5 text-left font-medium"
                            >
                                {{ row.label }}
                                <span
                                    v-if="row.unit"
                                    class="ml-1 text-xs font-normal text-muted-foreground"
                                    >{{ row.unit }}</span
                                >
                            </th>
                            <td
                                v-for="(value, index) in row.values"
                                :key="index"
                                class="border-r border-border px-3 py-1.5 text-center clinical-num last:border-r-0"
                                :class="
                                    index === row.flagged
                                        ? 'font-semibold text-destructive'
                                        : ''
                                "
                            >
                                {{ value }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </main>

        <section class="border-t border-border bg-card">
            <dl class="mx-auto grid w-full max-w-[1200px] md:grid-cols-3">
                <div
                    v-for="capability in capabilities"
                    :key="capability.title"
                    class="border-b border-border px-4 py-6 last:border-b-0 md:border-r md:border-b-0 md:last:border-r-0"
                >
                    <dt class="text-sm font-semibold">
                        {{ capability.title }}
                    </dt>
                    <dd class="mt-1.5 text-sm text-muted-foreground">
                        {{ capability.body }}
                    </dd>
                </div>
            </dl>
        </section>
    </div>
</template>
