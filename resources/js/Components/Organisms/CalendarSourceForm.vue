<script lang="ts">
import type { InertiaForm } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import ButtonLink from '@/Components/Atoms/ButtonLink.vue';
import FormFieldset from '@/Components/Molecules/FormFieldset.vue';
import ScreenTargetFields from '@/Components/Molecules/ScreenTargetFields.vue';
import type { CalendarSourceFormData, InterruptionLevelOption, InterruptionScreenOption, TimezoneGroup } from '@/Types/models';
import { errorsFor } from '@/Utils/forms';

/** A calendar's link, notice, level and screens. The page owns the form. */
export default defineComponent({
    name: 'CalendarSourceForm',
    components: { AppButton, ButtonLink, FormFieldset, ScreenTargetFields },
    props: {
        form: {
            type: Object as PropType<InertiaForm<CalendarSourceFormData>>,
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
        levelOptions(): Array<{ value: string; label: string }> {
            return this.levels.map((level) => ({ value: level.value, label: level.label }));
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
        <div class="calendar-source-form">
            <FormFieldset legend="Calendar">
                <FormKit
                    v-model="form.ics_url"
                    type="url"
                    name="ics_url"
                    label="Calendar link (ICS)"
                    help='Google Calendar: Settings › the calendar › "Secret address in iCal format". Outlook: Publish calendar › ICS link. webcal:// links work too.'
                    placeholder="https://calendar.google.com/calendar/ical/…/basic.ics"
                    validation="required"
                    :errors="err('ics_url')"
                />
                <FormKit
                    v-model="form.name"
                    type="text"
                    name="name"
                    label="Name"
                    help="For you, in the web UI."
                    validation="required|length:1,255"
                    :errors="err('name')"
                />
                <FormKit
                    v-model="form.timezone"
                    type="select"
                    name="timezone"
                    label="Time zone"
                    help='For the start time shown ("Starts at 3:00PM"), and events without one.'
                    :options="timezones"
                    validation="required"
                    :errors="err('timezone')"
                />
            </FormFieldset>

            <FormFieldset legend="Interruptions">
                <FormKit
                    v-model="form.lead_minutes"
                    type="number"
                    number="integer"
                    name="lead_minutes"
                    label="Minutes of notice"
                    help="Each event shows from this long before it starts until it starts. All-day and cancelled events are skipped."
                    min="1"
                    max="60"
                    validation="required|between:1,60"
                    :errors="err('lead_minutes')"
                />
                <FormKit
                    v-model="form.level"
                    type="radio"
                    name="level"
                    label="Level"
                    :options="levelOptions"
                    :errors="err('level')"
                />
            </FormFieldset>

            <FormFieldset legend="Screens">
                <ScreenTargetFields :target="form" :screens="screens" :errors="errors" />
            </FormFieldset>

            <div class="calendar-source-form__actions">
                <AppButton type="submit" :disabled="form.processing">{{ form.processing ? 'Reading…' : submitLabel }}</AppButton>
                <ButtonLink href="/interruptions" variant="secondary">Cancel</ButtonLink>
            </div>
        </div>
    </FormKit>
</template>

<style scoped>
.calendar-source-form {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-lg);
    max-inline-size: var(--layout-form-width);
}

.calendar-source-form__actions {
    display: flex;
    flex-wrap: wrap;
    gap: var(--spacing-xs);
}
</style>
