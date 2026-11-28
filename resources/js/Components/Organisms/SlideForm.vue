<script lang="ts">
import type { InertiaForm } from '@inertiajs/vue3';
import { defineComponent, type Component, type PropType } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import ButtonLink from '@/Components/Atoms/ButtonLink.vue';
import FormFieldset from '@/Components/Molecules/FormFieldset.vue';
import CityClocksSettings from '@/Components/Organisms/SlideSettings/CityClocksSettings.vue';
import MessageScrollSettings from '@/Components/Organisms/SlideSettings/MessageScrollSettings.vue';
import MonitorSiteSettings from '@/Components/Organisms/SlideSettings/MonitorSiteSettings.vue';
import NewsHeadlinesSettings from '@/Components/Organisms/SlideSettings/NewsHeadlinesSettings.vue';
import WeatherForecastSettings from '@/Components/Organisms/SlideSettings/WeatherForecastSettings.vue';
import WeatherTodaySettings from '@/Components/Organisms/SlideSettings/WeatherTodaySettings.vue';
import type { NewsSourceOption, SlideFormData, TemplateSummary, TimezoneGroup } from '@/Types/models';
import { errorsFor } from '@/Utils/forms';

/** The settings form for each template, by template key. */
const SETTINGS_FORMS: Record<string, Component> = {
    'weather.today': WeatherTodaySettings,
    'weather.forecast': WeatherForecastSettings,
    'news.headlines': NewsHeadlinesSettings,
    'message.scroll': MessageScrollSettings,
    'monitor.site': MonitorSiteSettings,
    'clock.cities': CityClocksSettings,
};

/**
 * A slide's name plus its template's settings form. Used for creating and editing;
 * the page owns the Inertia form and decides where it's submitted.
 */
export default defineComponent({
    name: 'SlideForm',
    components: { AppButton, ButtonLink, FormFieldset },
    props: {
        form: {
            type: Object as PropType<InertiaForm<SlideFormData>>,
            required: true,
        },
        template: {
            type: Object as PropType<TemplateSummary>,
            required: true,
        },
        newsSources: {
            type: Array as PropType<NewsSourceOption[]>,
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
        settingsForm(): Component | null {
            return SETTINGS_FORMS[this.template.key] ?? null;
        },
        errors(): Partial<Record<string, string>> {
            return this.form.errors as Partial<Record<string, string>>;
        },
        settingsErrorCount(): number {
            return Object.keys(this.errors).filter((key) => key.startsWith('settings.')).length;
        },
    },
    methods: {
        errorsFor,
    },
});
</script>

<template>
    <FormKit type="form" :actions="false" :incomplete-message="false" @submit="$emit('submit')">
        <div class="slide-form">
            <FormFieldset legend="Slide">
                <FormKit
                    v-model="form.name"
                    type="text"
                    name="name"
                    label="Name"
                    help="For you, in the web UI. It isn't shown on the display."
                    validation="required|length:1,255"
                    :errors="errorsFor(errors, 'name')"
                />
            </FormFieldset>

            <component
                :is="settingsForm"
                v-if="settingsForm"
                :settings="form.settings"
                :errors="errors"
                :news-sources="newsSources"
                :timezones="timezones"
            />

            <p v-if="settingsErrorCount > 0" class="slide-form__summary" role="alert">
                Some settings need fixing. They're marked above.
            </p>

            <div class="slide-form__actions">
                <AppButton type="submit" :disabled="form.processing">
                    {{ form.processing ? 'Saving…' : submitLabel }}
                </AppButton>
                <ButtonLink href="/slides" variant="secondary">Cancel</ButtonLink>
            </div>
        </div>
    </FormKit>
</template>

<style scoped>
.slide-form {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-lg);
    max-inline-size: var(--layout-form-width);
}

.slide-form__summary {
    color: var(--color-error);
    font-size: var(--font-size-sm);
}

.slide-form__actions {
    display: flex;
    flex-wrap: wrap;
    gap: var(--spacing-xs);
}
</style>
