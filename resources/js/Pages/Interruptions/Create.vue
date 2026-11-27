<script lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import PageHeader from '@/Components/Molecules/PageHeader.vue';
import InterruptionForm from '@/Components/Organisms/InterruptionForm.vue';
import type { InterruptionFormData, InterruptionLevelOption, InterruptionScreenOption } from '@/Types/models';

const HOUR_MS = 60 * 60 * 1000;

export default defineComponent({
    name: 'InterruptionsCreatePage',
    components: { Head, InterruptionForm, PageHeader },
    props: {
        screens: {
            type: Array as PropType<InterruptionScreenOption[]>,
            required: true,
        },
        levels: {
            type: Array as PropType<InterruptionLevelOption[]>,
            required: true,
        },
        /** Set when coming from a screen's page: start with only that screen chosen. */
        preselectedScreenId: {
            type: String as PropType<string | null>,
            default: null,
        },
    },
    data() {
        return {
            form: useForm<InterruptionFormData>({
                title: '',
                message: '',
                level: 'info',
                duration_s: 20,
                repeat_every_s: 300,
                starts_at: null,
                expires_at: new Date(Date.now() + HOUR_MS).toISOString(),
                all_screens: this.preselectedScreenId === null,
                screen_ids: this.preselectedScreenId === null ? [] : [this.preselectedScreenId],
            }),
        };
    },
    methods: {
        save(): void {
            this.form.post('/interruptions');
        },
    },
});
</script>

<template>
    <Head title="Send a message" />

    <PageHeader title="Send a message" description="It cuts into the playlist on the screens you choose." />
    <InterruptionForm :form="form" :screens="screens" :levels="levels" submit-label="Send" @submit="save" />
</template>
