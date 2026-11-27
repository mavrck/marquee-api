<script lang="ts">
import { defineComponent, type PropType } from 'vue';
import FormFieldset from '@/Components/Molecules/FormFieldset.vue';
import LocationFields from '@/Components/Molecules/LocationFields.vue';
import type { WeatherForecastSettings } from '@/Types/models';
import { errorsFor } from '@/Utils/forms';

/** Settings for weather.forecast. See docs/templates/weather.forecast.md. */
export default defineComponent({
    name: 'WeatherForecastSettings',
    components: { FormFieldset, LocationFields },
    props: {
        settings: {
            type: Object as PropType<WeatherForecastSettings>,
            required: true,
        },
        errors: {
            type: Object as PropType<Partial<Record<string, string>>>,
            required: true,
        },
    },
    methods: {
        err(key: string): string[] {
            return errorsFor(this.errors, `settings.${key}`);
        },
    },
});
</script>

<template>
    <FormFieldset legend="Location">
        <LocationFields :settings="settings" :errors="errors" />
    </FormFieldset>

    <FormFieldset legend="Forecast">
        <FormKit
            v-model="settings.days"
            type="radio"
            name="days"
            label="Days"
            :options="[
                { value: 5, label: '5 days (wider columns)' },
                { value: 7, label: '7 days' },
            ]"
            :errors="err('days')"
        />
        <FormKit
            v-model="settings.include_today"
            type="checkbox"
            name="include_today"
            label="Start with today"
            help="Otherwise the forecast starts with tomorrow."
        />
        <template v-if="settings.include_today">
            <FormKit
                v-model="settings.today_label"
                type="text"
                name="today_label"
                label="Label for today"
                help="Up to 5 characters. Leave blank to show the weekday instead."
                maxlength="5"
                :errors="err('today_label')"
            />
            <FormKit v-model="settings.highlight_today" type="checkbox" name="highlight_today" label="Highlight today's column" />
        </template>
        <FormKit
            v-model="settings.precip_min_pct"
            type="number"
            number="integer"
            name="precip_min_pct"
            label="Show the chance of rain from"
            help="Percent. Lower chances are left off to keep the columns clean."
            min="0"
            max="100"
            validation="required|between:0,100"
            :errors="err('precip_min_pct')"
        />
    </FormFieldset>
</template>
