<script lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import PageHeader from '@/Components/Molecules/PageHeader.vue';
import CalendarSourceForm from '@/Components/Organisms/CalendarSourceForm.vue';
import type { CalendarSourceFormData, InterruptionLevelOption, InterruptionScreenOption, TimezoneGroup } from '@/Types/models';

const FALLBACK_TIMEZONE = 'America/New_York';

export default defineComponent({
    name: 'CalendarSourcesCreatePage',
    components: { CalendarSourceForm, Head, PageHeader },
    props: {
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
                name: '',
                ics_url: '',
                timezone: this.browserTimezone(),
                lead_minutes: 5,
                level: 'info',
                all_screens: true,
                screen_ids: [],
            }),
        };
    },
    methods: {
        /** The browser's own time zone, if the server knows it. */
        browserTimezone(): string {
            const zone = Intl.DateTimeFormat().resolvedOptions().timeZone;
            const known = this.timezones.some((group) => group.options.some((option) => option.value === zone));

            return known ? zone : FALLBACK_TIMEZONE;
        },
        save(): void {
            this.form.post('/calendar-sources');
        },
    },
});
</script>

<template>
    <Head title="Add a calendar" />

    <PageHeader title="Add a calendar" description="Upcoming events interrupt the screens you choose shortly before they start. Read every five minutes." />
    <CalendarSourceForm :form="form" :screens="screens" :levels="levels" :timezones="timezones" submit-label="Add calendar" @submit="save" />
</template>
