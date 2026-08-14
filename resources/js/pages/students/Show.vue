<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import ChartPanel from '@/components/ChartPanel.vue';
import PageHeader from '@/components/PageHeader.vue';
import students from '@/routes/students';

defineOptions({
    layout: (page: { student: { id: number; name: string } }) => ({
        breadcrumbs: [
            { title: 'Students', href: students.index() },
            { title: page.student.name, href: students.show(page.student.id) },
        ],
    }),
});

defineProps<{
    student: { id: number; name: string; email: string };
}>();
</script>

<template>
    <Head :title="student.name" />

    <div class="flex flex-1 flex-col gap-4">
        <Link
            :href="students.index().url"
            class="inline-flex w-fit items-center gap-1.5 text-[11px] font-semibold tracking-[0.08em] text-muted-foreground uppercase transition-colors hover:text-foreground"
        >
            <ArrowLeft class="size-3.5" /> Back to roster
        </Link>

        <PageHeader
            eyebrow="Student"
            :title="student.name"
            :description="student.email"
        />

        <ChartPanel eyebrow="Coming soon" title="Documentation history">
            <p class="text-sm text-muted-foreground">
                This student's charted entries will appear here so you can
                review their documentation alongside the patient record.
            </p>
        </ChartPanel>
    </div>
</template>
