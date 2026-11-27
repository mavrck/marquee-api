<script lang="ts">
import { defineComponent, type PropType } from 'vue';
import FormFieldset from '@/Components/Molecules/FormFieldset.vue';
import LocationFields from '@/Components/Molecules/LocationFields.vue';
import type { WeatherTodaySettings } from '@/Types/models';
import { errorsFor } from '@/Utils/forms';

/** Settings for weather.today. See docs/templates/weather.today.md. */
export default defineComponent({
    name: 'WeatherTodaySettings',
    components: { FormFieldset, LocationFields },
    props: {
        settings: {
            type: Object as PropType<WeatherTodaySettings>,
            required: true,
        },
        errors: {
            type: Object as PropType<Partial<Record<string, string>>>,
            required: true,
        },
    },
    data() {
        return {
            detailOptions: [
                { value: 'feels_like', label: 'Feels like' },
                { value: 'humidity', label: 'Humidity' },
                { value: 'precip_chance', label: 'Chance of rain' },
                { value: 'uv_index', label: 'UV index' },
                { value: 'wind_gust', label: 'Wind gusts' },
            ],
        };
    },
    methods: {
        err(key: string, nested = false): string[] {
            return errorsFor(this.errors, `settings.${key}`, nested);
        },
    },
});
</script>

<template>
    <FormFieldset legend="Location">
        <LocationFields :settings="settings" :errors="errors" />
    </FormFieldset>

    <FormFieldset legend="Details" description="One line on the display rotates through these.">
        <FormKit
            v-model="settings.details"
            type="checkbox"
            name="details"
            label="Rotating details"
            :options="detailOptions"
            validation="required|min:1"
            :errors="err('details', true)"
        />
        <FormKit
            v-model="settings.detail_cycle_s"
            type="number"
            number="integer"
            name="detail_cycle_s"
            label="Seconds per detail"
            min="1"
            max="60"
            validation="required|between:1,60"
            :errors="err('detail_cycle_s')"
        />
    </FormFieldset>

    <FormFieldset legend="Look" description="The accent color is used for the location name and sunrise or sunset.">
        <div class="weather-today-settings__colors">
            <FormKit
                v-model="settings.accent_day"
                type="color"
                name="accent_day"
                label="Daytime accent"
                :errors="err('accent_day')"
            />
            <FormKit
                v-model="settings.accent_night"
                type="color"
                name="accent_night"
                label="Nighttime accent"
                :errors="err('accent_night')"
            />
        </div>
        <FormKit v-model="settings.show_clock" type="checkbox" name="show_clock" label="Show the clock" />
        <FormKit v-model="settings.animate_icon" type="checkbox" name="animate_icon" label="Animate the weather icon" />
    </FormFieldset>
</template>

<style scoped>
.weather-today-settings__colors {
    display: flex;
    flex-wrap: wrap;
    gap: var(--spacing-lg);
}
</style>
