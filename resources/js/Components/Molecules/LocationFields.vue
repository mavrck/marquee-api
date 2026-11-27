<script lang="ts">
import { defineComponent, type PropType } from 'vue';
import type { Location } from '@/Types/models';
import { errorsFor } from '@/Utils/forms';

/**
 * Where the weather is for, and the units to show it in. Shared by the weather
 * templates. Edits `location` and `units` in place on the parent form's settings.
 */
export default defineComponent({
    name: 'LocationFields',
    props: {
        settings: {
            type: Object as PropType<{ location: Location; units: 'imperial' | 'metric' }>,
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
    <div class="location-fields">
        <FormKit
            v-model="settings.location.name"
            type="text"
            name="location_name"
            label="Location name"
            help="Shown on the display, so keep it short: up to 12 characters."
            maxlength="12"
            validation="required|length:1,12"
            :errors="err('location.name')"
        />
        <div class="location-fields__coordinates">
            <FormKit
                v-model="settings.location.latitude"
                type="number"
                number="float"
                step="any"
                name="latitude"
                label="Latitude"
                placeholder="39.1015"
                validation="required|between:-90,90"
                :errors="err('location.latitude')"
            />
            <FormKit
                v-model="settings.location.longitude"
                type="number"
                number="float"
                step="any"
                name="longitude"
                label="Longitude"
                placeholder="-84.5125"
                validation="required|between:-180,180"
                :errors="err('location.longitude')"
            />
        </div>
        <FormKit
            v-model="settings.units"
            type="radio"
            name="units"
            label="Units"
            :options="{ imperial: 'Fahrenheit and mph', metric: 'Celsius and km/h' }"
            :errors="err('units')"
        />
    </div>
</template>

<style scoped>
.location-fields {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-md);
}

.location-fields__coordinates {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: var(--spacing-md);
}

@media (min-width: 30rem) {
    .location-fields__coordinates {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
</style>
