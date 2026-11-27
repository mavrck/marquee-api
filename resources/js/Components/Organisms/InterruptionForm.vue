<script lang="ts">
import type { InertiaForm } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import ButtonLink from '@/Components/Atoms/ButtonLink.vue';
import FormFieldset from '@/Components/Molecules/FormFieldset.vue';
import type { InterruptionFormData, InterruptionLevelOption, InterruptionScreenOption } from '@/Types/models';
import { errorsFor } from '@/Utils/forms';
import { fromLocalInput, toLocalInput } from '@/Utils/formatting';

/**
 * A message's content, screens and timing. Used for adding and editing; the page owns
 * the form. Times are typed in the browser's time zone and sent as ISO 8601.
 */
export default defineComponent({
    name: 'InterruptionForm',
    components: { AppButton, ButtonLink, FormFieldset },
    props: {
        form: {
            type: Object as PropType<InertiaForm<InterruptionFormData>>,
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
        submitLabel: {
            type: String,
            required: true,
        },
    },
    emits: {
        submit: () => true,
    },
    data() {
        return {
            startsLater: this.form.starts_at !== null,
            startsAtInput: this.form.starts_at ? toLocalInput(this.form.starts_at) : '',
            expiresAtInput: toLocalInput(this.form.expires_at),
            repeatOptions: [
                { value: 120, label: 'Every 2 minutes' },
                { value: 300, label: 'Every 5 minutes' },
                { value: 600, label: 'Every 10 minutes' },
                { value: 900, label: 'Every 15 minutes' },
                { value: 1800, label: 'Every 30 minutes' },
                { value: 3600, label: 'Every hour' },
            ],
        };
    },
    computed: {
        errors(): Partial<Record<string, string>> {
            return this.form.errors as Partial<Record<string, string>>;
        },
        levelOptions(): Array<{ value: string; label: string }> {
            return this.levels.map((level) => ({ value: level.value, label: level.label }));
        },
        targetOptions(): Array<{ value: boolean; label: string }> {
            return [
                { value: true, label: 'All screens' },
                { value: false, label: 'Only these screens' },
            ];
        },
        screenOptions(): Array<{ value: string; label: string }> {
            return this.screens.map((screen) => ({
                value: screen.id,
                label: screen.allow_interruptions ? screen.name : `${screen.name} (doesn't allow interruptions)`,
            }));
        },
        startOptions(): Array<{ value: boolean; label: string }> {
            return [
                { value: false, label: 'Now' },
                { value: true, label: 'Later' },
            ];
        },
    },
    watch: {
        startsLater(later: boolean): void {
            this.form.starts_at = later ? fromLocalInput(this.startsAtInput) : null;
        },
        startsAtInput(value: string): void {
            this.form.starts_at = this.startsLater ? fromLocalInput(value) : null;
        },
        expiresAtInput(value: string): void {
            this.form.expires_at = fromLocalInput(value) ?? '';
        },
    },
    methods: {
        err(key: string, nested = false): string[] {
            return errorsFor(this.errors, key, nested);
        },
    },
});
</script>

<template>
    <FormKit type="form" :actions="false" :incomplete-message="false" @submit="$emit('submit')">
        <div class="interruption-form">
            <FormFieldset legend="Message">
                <FormKit
                    v-model="form.title"
                    type="text"
                    name="title"
                    label="Title"
                    maxlength="32"
                    help="Shown large, so keep it short."
                    validation="required|length:1,32"
                    :errors="err('title')"
                />
                <FormKit
                    v-model="form.message"
                    type="textarea"
                    name="message"
                    label="Message"
                    maxlength="200"
                    help="Optional. Scrolls if it doesn't fit."
                    validation="length:0,200"
                    :errors="err('message')"
                />
                <FormKit
                    v-model="form.level"
                    type="radio"
                    name="level"
                    label="Level"
                    help="Sets the color: blue for info, orange for a warning, red for danger."
                    :options="levelOptions"
                    :errors="err('level')"
                />
            </FormFieldset>

            <FormFieldset legend="Screens">
                <FormKit
                    v-model="form.all_screens"
                    type="radio"
                    name="all_screens"
                    label="Show on"
                    :options="targetOptions"
                    :errors="err('all_screens')"
                />
                <FormKit
                    v-if="!form.all_screens"
                    v-model="form.screen_ids"
                    type="checkbox"
                    name="screen_ids"
                    label="Screens"
                    :options="screenOptions"
                    validation="required|min:1"
                    :errors="err('screen_ids', true)"
                />
            </FormFieldset>

            <FormFieldset legend="When" description="In your time zone.">
                <FormKit v-model="startsLater" type="radio" name="starts" label="Start" :options="startOptions" :ignore="true" />
                <FormKit
                    v-if="startsLater"
                    v-model="startsAtInput"
                    type="datetime-local"
                    name="starts_at"
                    label="Starts at"
                    validation="required"
                    :errors="err('starts_at')"
                />
                <FormKit
                    v-model="expiresAtInput"
                    type="datetime-local"
                    name="expires_at"
                    label="Stops at"
                    validation="required"
                    :errors="err('expires_at')"
                />
                <div class="interruption-form__timing">
                    <FormKit
                        v-model="form.duration_s"
                        type="number"
                        number="integer"
                        name="duration_s"
                        label="Seconds on screen"
                        min="5"
                        max="120"
                        validation="required|between:5,120"
                        :errors="err('duration_s')"
                    />
                    <FormKit
                        v-model="form.repeat_every_s"
                        type="select"
                        name="repeat_every_s"
                        label="Show again"
                        :options="repeatOptions"
                        :errors="err('repeat_every_s')"
                    />
                </div>
            </FormFieldset>

            <div class="interruption-form__actions">
                <AppButton type="submit" :disabled="form.processing">{{ form.processing ? 'Saving…' : submitLabel }}</AppButton>
                <ButtonLink href="/interruptions" variant="secondary">Cancel</ButtonLink>
            </div>
        </div>
    </FormKit>
</template>

<style scoped>
.interruption-form {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-lg);
    max-inline-size: var(--layout-form-width);
}

.interruption-form__timing {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: var(--spacing-md);
}

.interruption-form__actions {
    display: flex;
    flex-wrap: wrap;
    gap: var(--spacing-xs);
}
</style>
