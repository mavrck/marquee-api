<script lang="ts">
import { defineComponent, type PropType } from 'vue';
import PlaceSearch from '@/Components/Molecules/PlaceSearch.vue';
import type { Location, Place } from '@/Types/models';
import { errorsFor } from '@/Utils/forms';

const NAME_LENGTH = 12;

/**
 * Where the weather is for, and the units to show it in. Shared by the weather
 * templates. Edits `location` and `units` in place on the parent form's settings.
 * A place search fills in the name and coordinates, which can still be edited.
 */
export default defineComponent({
    name: 'LocationFields',
    components: { PlaceSearch },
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
        choose(place: Place): void {
            this.settings.location.name = this.displayName(place.name);
            this.settings.location.latitude = place.latitude;
            this.settings.location.longitude = place.longitude;
        },
        /** The display only has printable ASCII, and room for 12 characters. */
        displayName(name: string): string {
            return name
                .normalize('NFD')
                .replace(/[^\x20-\x7E]/g, '')
                .toUpperCase()
                .slice(0, NAME_LENGTH)
                .trim();
        },
    },
});
</script>

<template>
    <div class="location-fields">
        <PlaceSearch help="Search by city, town or ZIP code to fill in the name and coordinates." @choose="choose" />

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
