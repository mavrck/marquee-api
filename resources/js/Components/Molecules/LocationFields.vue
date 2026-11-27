<script lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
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
    components: { AppButton },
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
    data() {
        return {
            search: useHttp<{ name: string }, { places: Place[] }>('post', '/weather/places', { name: '' }),
            places: null as Place[] | null,
        };
    },
    methods: {
        err(key: string): string[] {
            return errorsFor(this.errors, `settings.${key}`);
        },
        findOnEnter(event: KeyboardEvent): void {
            // FormKit debounces typing into the model, so a quick Enter can arrive first.
            if (event.target instanceof HTMLInputElement && event.target.name === 'place_query') {
                this.search.name = event.target.value;
            }

            void this.find();
        },
        async find(): Promise<void> {
            if (this.search.name.trim().length < 2 || this.search.processing) {
                return;
            }

            try {
                this.places = (await this.search.submit()).places;
            } catch {
                // Validation messages are on search.errors.
                this.places = null;
            }
        },
        choose(place: Place): void {
            this.settings.location.name = this.displayName(place.name);
            this.settings.location.latitude = place.latitude;
            this.settings.location.longitude = place.longitude;
            this.places = null;
            this.search.name = '';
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
        describe(place: Place): string {
            return [place.name, place.region, place.country].filter(Boolean).join(', ');
        },
    },
});
</script>

<template>
    <div class="location-fields">
        <!-- Enter searches instead of submitting the slide form this sits in. -->
        <div @keydown.enter.prevent="findOnEnter">
            <FormKit
                v-model="search.name"
                type="search"
                name="place_query"
                label="Find a place"
                help="Search by city or town to fill in the name and coordinates."
                placeholder="Cincinnati"
                autocomplete="off"
                :ignore="true"
                :errors="search.errors.name ? [search.errors.name] : []"
            >
                <template #suffix>
                    <AppButton
                        class="location-fields__search-button"
                        variant="secondary"
                        :disabled="search.processing || search.name.trim().length < 2"
                        @click="find"
                    >
                        {{ search.processing ? 'Searching…' : 'Search' }}
                    </AppButton>
                </template>
            </FormKit>
        </div>

        <div v-if="places" class="location-fields__results" role="status">
            <p v-if="places.length === 0" class="location-fields__empty">No places found. Try another spelling, or enter the coordinates.</p>
            <ul v-else class="location-fields__places">
                <li v-for="place in places" :key="`${place.latitude},${place.longitude}`">
                    <button type="button" class="location-fields__place" @click="choose(place)">
                        <span>{{ describe(place) }}</span>
                        <span class="location-fields__coords">{{ place.latitude }}, {{ place.longitude }}</span>
                    </button>
                </li>
            </ul>
        </div>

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

.location-fields__search-button {
    flex-shrink: 0;
    margin-inline-start: var(--spacing-xs);
}

.location-fields__places {
    display: flex;
    flex-direction: column;
    border: 1px solid var(--color-border);
    margin: 0;
    padding: 0;
    border-radius: var(--border-radius);
    overflow: hidden;
    list-style: none;
}

.location-fields__places > li + li {
    border-block-start: 1px solid var(--color-border);
}

.location-fields__place {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: var(--spacing-2xs) var(--spacing-sm);
    inline-size: 100%;
    min-block-size: var(--tap-target);
    padding: var(--spacing-xs) var(--spacing-sm);
    border: 0;
    background: none;
    color: inherit;
    font: inherit;
    text-align: start;
    cursor: pointer;

    &:hover,
    &:focus-visible {
        background: var(--color-surface-sunken);
    }
}

.location-fields__coords,
.location-fields__empty {
    color: var(--color-text-muted);
    font-size: var(--font-size-sm);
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
