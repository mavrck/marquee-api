<script lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import PageHeader from '@/Components/Molecules/PageHeader.vue';
import SettingsSection from '@/Components/Molecules/SettingsSection.vue';
import ConfirmDialog from '@/Components/Organisms/ConfirmDialog.vue';
import DeviceManager from '@/Components/Organisms/DeviceManager.vue';
import ScreenForm from '@/Components/Organisms/ScreenForm.vue';
import type { DeviceSummary, PlaylistOption, ScreenDetail, ScreenFormData, ScreenSize, TimezoneGroup } from '@/Types/models';

export default defineComponent({
    name: 'ScreensEditPage',
    components: { AppButton, ConfirmDialog, DeviceManager, Head, PageHeader, ScreenForm, SettingsSection },
    props: {
        screen: {
            type: Object as PropType<ScreenDetail>,
            required: true,
        },
        devices: {
            type: Array as PropType<DeviceSummary[]>,
            required: true,
        },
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
        return {
            form: useForm<ScreenFormData>({
                name: this.screen.name,
                width_px: this.screen.width_px,
                height_px: this.screen.height_px,
                timezone: this.screen.timezone,
                brightness: this.screen.brightness,
                clock_24h: this.screen.clock_24h,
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

    <ScreenForm
        :form="form"
        :size-presets="sizePresets"
        :timezones="timezones"
        :playlists="playlists"
        submit-label="Save"
        @submit="save"
    />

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
