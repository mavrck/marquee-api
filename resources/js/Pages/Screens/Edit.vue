<script lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import PageHeader from '@/Components/Molecules/PageHeader.vue';
import SettingsSection from '@/Components/Molecules/SettingsSection.vue';
import ConfirmDialog from '@/Components/Organisms/ConfirmDialog.vue';
import DeviceManager from '@/Components/Organisms/DeviceManager.vue';
import ScreenInterruptions from '@/Components/Organisms/ScreenInterruptions.vue';
import ScheduleManager from '@/Components/Organisms/ScheduleManager.vue';
import ScreenForm from '@/Components/Organisms/ScreenForm.vue';
import type { DeviceSummary, InterruptionSummary, PlaylistOption, ScheduleBlock, ScreenDetail, ScreenFormData, TimezoneGroup } from '@/Types/models';

export default defineComponent({
    name: 'ScreensEditPage',
    components: { AppButton, ConfirmDialog, DeviceManager, Head, ScreenInterruptions, PageHeader, ScheduleManager, ScreenForm, SettingsSection },
    props: {
        screen: {
            type: Object as PropType<ScreenDetail>,
            required: true,
        },
        devices: {
            type: Array as PropType<DeviceSummary[]>,
            required: true,
        },
        schedule: {
            type: Array as PropType<ScheduleBlock[]>,
            required: true,
        },
        interruptions: {
            type: Array as PropType<InterruptionSummary[]>,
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
        return {
            form: useForm<ScreenFormData>({
                name: this.screen.name,
                width_px: this.screen.width_px,
                height_px: this.screen.height_px,
                timezone: this.screen.timezone,
                brightness: this.screen.brightness,
                clock_24h: this.screen.clock_24h,
                allow_interruptions: this.screen.allow_interruptions,
                playlist_id: this.screen.playlist_id ?? '',
            }),
            confirmingDelete: false,
            deleteForm: useForm({}),
        };
    },
    methods: {
        save(): void {
            this.form.put(`/screens/${this.screen.id}`, { preserveScroll: true });
        },
        destroy(): void {
            this.deleteForm.delete(`/screens/${this.screen.id}`);
        },
    },
});
</script>

<template>
    <Head :title="screen.name" />

    <PageHeader :title="screen.name" :description="`${screen.width_px} × ${screen.height_px} screen`" />

    <SettingsSection
        class="screen-edit-page__section"
        title="Devices"
        description="The physical displays showing this screen. Each has its own API token."
    >
        <DeviceManager :screen-id="screen.id" :screen-name="screen.name" :devices="devices" />
    </SettingsSection>

    <SettingsSection
        class="screen-edit-page__section"
        title="Interruptions"
        description="Messages and alerts that cut into the playlist."
    >
        <ScreenInterruptions :screen-id="screen.id" :interruptions="interruptions" :allowed="screen.allow_interruptions" />
    </SettingsSection>

    <ScreenForm
        :form="form"
        :timezones="timezones"
        :playlists="playlists"
        submit-label="Save"
        @submit="save"
    />

    <SettingsSection
        class="screen-edit-page__section"
        title="Schedule"
        description="Another playlist or brightness at certain times, such as dimming at night. Times are in the screen's time zone."
    >
        <ScheduleManager :screen-id="screen.id" :blocks="schedule" :playlists="playlists" />
    </SettingsSection>

    <SettingsSection class="screen-edit-page__section" title="Delete" description="Remove this screen and its devices.">
        <div>
            <AppButton variant="danger" @click="confirmingDelete = true">Delete screen</AppButton>
        </div>
    </SettingsSection>

    <ConfirmDialog
        :open="confirmingDelete"
        :title="`Delete ${screen.name}?`"
        :processing="deleteForm.processing"
        @confirm="destroy"
        @close="confirmingDelete = false"
    >
        <p v-if="devices.length">
            Its {{ devices.length === 1 ? 'device' : `${devices.length} devices` }} will be removed too, and
            {{ devices.length === 1 ? 'its token stops' : 'their tokens stop' }} working. This can't be undone.
        </p>
        <p v-else>This can't be undone.</p>
    </ConfirmDialog>
</template>

<style scoped>
.screen-edit-page__section {
    max-inline-size: var(--layout-form-width);
}
</style>
