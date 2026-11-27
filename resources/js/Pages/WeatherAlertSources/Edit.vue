<script lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import PageHeader from '@/Components/Molecules/PageHeader.vue';
import WeatherAlertSourceForm from '@/Components/Organisms/WeatherAlertSourceForm.vue';
import type { InterruptionScreenOption, WeatherAlertSource, WeatherAlertSourceFormData } from '@/Types/models';

export default defineComponent({
    name: 'WeatherAlertSourcesEditPage',
    components: { Head, PageHeader, WeatherAlertSourceForm },
    props: {
        source: {
            type: Object as PropType<WeatherAlertSource>,
            required: true,
        },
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
                name: this.source.name,
                location_name: this.source.location_name,
                latitude: this.source.latitude,
                longitude: this.source.longitude,
                alert_level: this.source.alert_level,
                all_screens: this.source.all_screens,
                screen_ids: this.source.screens.map((screen) => screen.id),
            }),
        };
    },
    methods: {
        save(): void {
            this.form.put(`/weather-alert-sources/${this.source.id}`);
        },
    },
});
</script>

<template>
    <Head :title="source.name" />

    <PageHeader :title="source.name" description="Weather alerts for this place." />
    <WeatherAlertSourceForm :form="form" :screens="screens" :alert-levels="alertLevels" submit-label="Save" @submit="save" />
</template>
