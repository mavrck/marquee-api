<script lang="ts">
import type { InertiaForm } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import ButtonLink from '@/Components/Atoms/ButtonLink.vue';
import FormFieldset from '@/Components/Molecules/FormFieldset.vue';
import type { PlaylistOption, ScreenFormData, TimezoneGroup } from '@/Types/models';
import { errorsFor } from '@/Utils/forms';

/** A screen's settings. Used for creating and editing; the page owns the form. */
export default defineComponent({
    name: 'ScreenForm',
    components: { AppButton, ButtonLink, FormFieldset },
    props: {
        form: {
            type: Object as PropType<InertiaForm<ScreenFormData>>,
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
    computed: {
        errors(): Partial<Record<string, string>> {
            return this.form.errors as Partial<Record<string, string>>;
        },
        playlistOptions(): Array<{ value: string; label: string }> {
            return [{ value: '', label: 'None' }, ...this.playlists.map((playlist) => ({ value: playlist.id, label: playlist.name }))];
        },
        brightnessPercent(): number {
            return Math.round((Number(this.form.brightness) / 255) * 100);
        },
    },
    methods: {
        err(key: string): string[] {
            return errorsFor(this.errors, key);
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

            <FormFieldset legend="Size" description="The whole display in pixels, across all its panels. For reference only: each device draws its templates to fit its own panels.">
                <div class="screen-form__size">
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

            <FormFieldset legend="Playlist" description="What this screen shows.">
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
                <FormKit
                    v-model="form.allow_interruptions"
                    type="checkbox"
                    name="allow_interruptions"
                    label="Allow interruptions"
                    help="Messages and alerts cut into the playlist. Turn off to show the playlist only."
                    :errors="err('allow_interruptions')"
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

.screen-form__size {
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
