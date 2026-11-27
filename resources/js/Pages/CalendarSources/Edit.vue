<script lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import PageHeader from '@/Components/Molecules/PageHeader.vue';
import CalendarSourceForm from '@/Components/Organisms/CalendarSourceForm.vue';
import type { CalendarSource, CalendarSourceFormData, InterruptionLevelOption, InterruptionScreenOption, TimezoneGroup } from '@/Types/models';

export default defineComponent({
    name: 'CalendarSourcesEditPage',
    components: { CalendarSourceForm, Head, PageHeader },
    props: {
        source: {
            type: Object as PropType<CalendarSource>,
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
        timezones: {
            type: Array as PropType<TimezoneGroup[]>,
            required: true,
        },
    },
    data() {
        return {
            form: useForm<CalendarSourceFormData>({
                name: this.source.name,
                ics_url: this.source.ics_url,
                timezone: this.source.timezone,
                lead_minutes: this.source.lead_minutes,
                level: this.source.level,
                all_screens: this.source.all_screens,
                screen_ids: this.source.screens.map((screen) => screen.id),
            }),
        };
    },
    methods: {
        save(): void {
            this.form.put(`/calendar-sources/${this.source.id}`);
        },
    },
});
</script>

<template>
    <Head :title="source.name" />

    <PageHeader :title="source.name" description="Upcoming events from this calendar." />
    <CalendarSourceForm :form="form" :screens="screens" :levels="levels" :timezones="timezones" submit-label="Save" @submit="save" />
</template>
