<script lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import PageHeader from '@/Components/Molecules/PageHeader.vue';
import ScreenForm from '@/Components/Organisms/ScreenForm.vue';
import type { PlaylistOption, ScreenFormData, ScreenSize, TimezoneGroup } from '@/Types/models';

const FALLBACK_TIMEZONE = 'America/New_York';

export default defineComponent({
    name: 'ScreensCreatePage',
    components: { Head, PageHeader, ScreenForm },
    props: {
        sizePresets: {
            type: Array as PropType<ScreenSize[]>,
            required: true,
        },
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
        const size = this.sizePresets[0] ?? { width: 256, height: 64 };

        return {
            form: useForm<ScreenFormData>({
                name: '',
                width_px: size.width,
                height_px: size.height,
                timezone: this.browserTimezone(),
                brightness: 70,
                clock_24h: false,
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
        :size-presets="sizePresets"
        :timezones="timezones"
        :playlists="playlists"
        submit-label="Add screen"
        @submit="save"
    />
</template>
