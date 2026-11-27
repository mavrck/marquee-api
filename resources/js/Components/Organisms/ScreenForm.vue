<script lang="ts">
import type { InertiaForm } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import ButtonLink from '@/Components/Atoms/ButtonLink.vue';
import FormFieldset from '@/Components/Molecules/FormFieldset.vue';
import type { PlaylistOption, ScreenFormData, ScreenSize, TimezoneGroup } from '@/Types/models';
import { errorsFor } from '@/Utils/forms';

const CUSTOM = 'custom';

/** A screen's settings. Used for creating and editing; the page owns the form. */
export default defineComponent({
    name: 'ScreenForm',
    components: { AppButton, ButtonLink, FormFieldset },
    props: {
        form: {
            type: Object as PropType<InertiaForm<ScreenFormData>>,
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
        submitLabel: {
            type: String,
            required: true,
        },
    },
    emits: {
        submit: () => true,
    },
    data() {
        const current = `${this.form.width_px}x${this.form.height_px}`;
        const isPreset = this.sizePresets.some((size) => `${size.width}x${size.height}` === current);

        return {
            sizeChoice: isPreset ? current : CUSTOM,
        };
    },
    computed: {
        errors(): Partial<Record<string, string>> {
            return this.form.errors as Partial<Record<string, string>>;
        },
        sizeOptions(): Array<{ value: string; label: string }> {
            return [
                ...this.sizePresets.map((size) => ({
                    value: `${size.width}x${size.height}`,
                    label: `${size.width} × ${size.height} pixels`,
                })),
                { value: CUSTOM, label: 'Custom size' },
            ];
        },
        playlistOptions(): Array<{ value: string; label: string; attrs?: { disabled: boolean } }> {
            return [
                { value: '', label: 'None' },
                ...this.playlists.map((playlist) => {
                    const fits = this.fits(playlist);

                    return {
                        value: playlist.id,
                        label: fits ? playlist.name : `${playlist.name} (not for this size)`,
                        attrs: { disabled: !fits },
                    };
                }),
            ];
        },
        brightnessPercent(): number {
            return Math.round((Number(this.form.brightness) / 255) * 100);
        },
    },
    watch: {
        sizeChoice(choice: string): void {
            if (choice === CUSTOM) {
                return;
            }

            const [width, height] = choice.split('x').map(Number);
            this.form.width_px = width;
            this.form.height_px = height;
        },
    },
    methods: {
        err(key: string): string[] {
            return errorsFor(this.errors, key);
        },
        fits(playlist: PlaylistOption): boolean {
            return (
                playlist.sizes === null ||
                playlist.sizes.some((size) => size.width === Number(this.form.width_px) && size.height === Number(this.form.height_px))
            );
        },
    },
});
</script>

<template>
    <FormKit type="form" :actions="false" :incomplete-message="false" @submit="$emit('submit')">
        <div class="screen-form">
            <FormFieldset legend="Screen">
                <FormKit
                    v-model="form.name"
                    type="text"
                    name="name"
                    label="Name"
                    placeholder="Office"
                    validation="required|length:1,255"
                    :errors="err('name')"
                />
            </FormFieldset>

            <FormFieldset legend="Size" description="The whole display in pixels, across all its panels.">
                <FormKit
                    v-model="sizeChoice"
                    type="radio"
                    name="size"
                    label="Size"
                    :options="sizeOptions"
                    :sections-schema="{ legend: { attrs: { class: 'formkit-legend visually-hidden' } } }"
                />
                <div v-if="sizeChoice === 'custom'" class="screen-form__custom-size">
                    <FormKit
                        v-model="form.width_px"
                        type="number"
                        number="integer"
                        name="width_px"
                        label="Width"
                        min="8"
                        max="4096"
                        validation="required|between:8,4096"
                        :errors="err('width_px')"
                    />
                    <FormKit
                        v-model="form.height_px"
                        type="number"
                        number="integer"
                        name="height_px"
                        label="Height"
                        min="8"
                        max="4096"
                        validation="required|between:8,4096"
                        :errors="err('height_px')"
                    />
                </div>
            </FormFieldset>

            <FormFieldset legend="Playlist" description="What this screen shows. Playlists with slides that can't be drawn at this size are disabled.">
                <FormKit
                    v-model="form.playlist_id"
                    type="select"
                    name="playlist_id"
                    label="Playlist"
                    :options="playlistOptions"
                    :sections-schema="{ label: { attrs: { class: 'formkit-label visually-hidden' } } }"
                    :errors="err('playlist_id')"
                />
            </FormFieldset>

            <FormFieldset legend="Display">
                <FormKit
                    v-model="form.timezone"
                    type="select"
                    name="timezone"
                    label="Time zone"
                    help="For clocks and what counts as today."
                    :options="timezones"
                    validation="required"
                    :errors="err('timezone')"
                />
                <FormKit
                    v-model="form.brightness"
                    type="range"
                    number="integer"
                    name="brightness"
                    :label="`Brightness: ${brightnessPercent}%`"
                    min="0"
                    max="255"
                    help="The panels are bright: around 25–40% is plenty indoors."
                    :errors="err('brightness')"
                />
                <FormKit
                    v-model="form.clock_24h"
                    type="radio"
                    name="clock_24h"
                    label="Clock"
                    :options="[
                        { value: false, label: '12-hour (5:19 PM)' },
                        { value: true, label: '24-hour (17:19)' },
                    ]"
                    :errors="err('clock_24h')"
                />
            </FormFieldset>

            <div class="screen-form__actions">
                <AppButton type="submit" :disabled="form.processing">{{ form.processing ? 'Saving…' : submitLabel }}</AppButton>
                <ButtonLink href="/screens" variant="secondary">Cancel</ButtonLink>
            </div>
        </div>
    </FormKit>
</template>

<style scoped>
.screen-form {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-lg);
    max-inline-size: var(--layout-form-width);
}

.screen-form__custom-size {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: var(--spacing-md);
}

.screen-form__actions {
    display: flex;
    flex-wrap: wrap;
    gap: var(--spacing-xs);
}
</style>
