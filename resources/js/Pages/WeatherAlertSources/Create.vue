<script lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import PageHeader from '@/Components/Molecules/PageHeader.vue';
import WeatherAlertSourceForm from '@/Components/Organisms/WeatherAlertSourceForm.vue';
import type { InterruptionScreenOption, WeatherAlertSourceFormData } from '@/Types/models';

export default defineComponent({
    name: 'WeatherAlertSourcesCreatePage',
    components: { Head, PageHeader, WeatherAlertSourceForm },
    props: {
        screens: {
            type: Array as PropType<InterruptionScreenOption[]>,
            required: true,
        },
        alertLevels: {
            type: Array as PropType<Array<{ value: string; label: string }>>,
            required: true,
        },
    },
    data() {
        return {
            form: useForm<WeatherAlertSourceFormData>({
                name: '',
                location_name: '',
                // Declared so the form sends them once a place is chosen.
                latitude: undefined,
                longitude: undefined,
                alert_level: 'severe',
                all_screens: true,
                screen_ids: [],
            }),
        };
    },
    methods: {
        save(): void {
            this.form.post('/weather-alert-sources');
        },
    },
});
</script>

<template>
    <Head title="Add weather alerts" />

    <PageHeader title="Add weather alerts" description="Severe weather for a place interrupts the screens you choose. Checked every five minutes." />
    <WeatherAlertSourceForm :form="form" :screens="screens" :alert-levels="alertLevels" submit-label="Add weather alerts" @submit="save" />
</template>
