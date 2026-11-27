<script lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import PageHeader from '@/Components/Molecules/PageHeader.vue';
import InterruptionForm from '@/Components/Organisms/InterruptionForm.vue';
import type { Interruption, InterruptionFormData, InterruptionLevelOption, InterruptionScreenOption } from '@/Types/models';

export default defineComponent({
    name: 'InterruptionsEditPage',
    components: { Head, InterruptionForm, PageHeader },
    props: {
        interruption: {
            type: Object as PropType<Interruption>,
            required: true,
        },
        screens: {
            type: Array as PropType<InterruptionScreenOption[]>,
            required: true,
        },
        levels: {
            type: Array as PropType<InterruptionLevelOption[]>,
            required: true,
        },
    },
    data() {
        const started = new Date(this.interruption.starts_at).getTime() <= Date.now();

        return {
            form: useForm<InterruptionFormData>({
                title: this.interruption.title,
                message: this.interruption.message ?? '',
                level: this.interruption.level,
                duration_s: this.interruption.duration_s,
                repeat_every_s: this.interruption.repeat_every_s,
                // Already showing: saving keeps it going from now.
                starts_at: started ? null : this.interruption.starts_at,
                expires_at: this.interruption.expires_at,
                all_screens: this.interruption.all_screens,
                screen_ids: this.interruption.screens.map((screen) => screen.id),
            }),
        };
    },
    methods: {
        save(): void {
            this.form.put(`/interruptions/${this.interruption.id}`);
        },
    },
});
</script>

<template>
    <Head :title="interruption.title" />

    <PageHeader :title="interruption.title" description="Edit this message." />
    <InterruptionForm :form="form" :screens="screens" :levels="levels" submit-label="Save" @submit="save" />
</template>
