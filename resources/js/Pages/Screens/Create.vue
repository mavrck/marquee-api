<script lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import PageHeader from '@/Components/Molecules/PageHeader.vue';
import ScreenForm from '@/Components/Organisms/ScreenForm.vue';
import type { PlaylistOption, ScreenFormData, TimezoneGroup } from '@/Types/models';

const FALLBACK_TIMEZONE = 'America/New_York';

export default defineComponent({
    name: 'ScreensCreatePage',
    components: { Head, PageHeader, ScreenForm },
    props: {
        timezones: {
            type: Array as PropType<TimezoneGroup[]>,
            required: true,
        },
        playlists: {
            type: Array as PropType<PlaylistOption[]>,
            required: true,
        },
    },
    data() {
        return {
            form: useForm<ScreenFormData>({
                name: '',
                // The prototype display: four 64 × 64 panels in a row.
                width_px: 256,
                height_px: 64,
                timezone: this.browserTimezone(),
                brightness: 70,
                clock_24h: false,
                allow_interruptions: true,
                playlist_id: '',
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
            this.form.post('/screens');
        },
    },
});
</script>

<template>
    <Head title="Add screen" />

    <PageHeader title="Add screen" description="A screen is what a display shows. You'll add the physical device next." />
    <ScreenForm
        :form="form"
        :timezones="timezones"
        :playlists="playlists"
        submit-label="Add screen"
        @submit="save"
    />
</template>
