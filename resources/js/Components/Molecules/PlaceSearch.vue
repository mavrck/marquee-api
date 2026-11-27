<script lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { defineComponent } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import type { Place } from '@/Types/models';

/**
 * Find a place by city, town or ZIP code (Open-Meteo geocoding, through the server) and
 * emit the one chosen. Safe inside another form: Enter searches instead of submitting.
 */
export default defineComponent({
    name: 'PlaceSearch',
    components: { AppButton },
    props: {
        help: {
            type: String,
            default: 'Search by city, town or ZIP code to fill in the coordinates.',
        },
    },
    emits: {
        choose: (place: Place) => Boolean(place),
    },
    data() {
        return {
            search: useHttp<{ name: string }, { places: Place[] }>('post', '/weather/places', { name: '' }),
            places: null as Place[] | null,
        };
    },
    methods: {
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
            this.$emit('choose', place);
            this.places = null;
            this.search.name = '';
        },
        describe(place: Place): string {
            return [place.name, place.region, place.country].filter(Boolean).join(', ');
        },
    },
});
</script>

<template>
    <div class="place-search">
        <div @keydown.enter.prevent="findOnEnter">
            <FormKit
                v-model="search.name"
                type="search"
                name="place_query"
                label="Find a place"
                :help="help"
                placeholder="Cincinnati"
                autocomplete="off"
                :ignore="true"
                :errors="search.errors.name ? [search.errors.name] : []"
            >
                <template #suffix>
                    <AppButton
                        class="place-search__button"
                        variant="secondary"
                        :disabled="search.processing || search.name.trim().length < 2"
                        @click="find"
                    >
                        {{ search.processing ? 'Searching…' : 'Search' }}
                    </AppButton>
                </template>
            </FormKit>
        </div>

        <div v-if="places" role="status">
            <p v-if="places.length === 0" class="place-search__empty">No places found. Try another spelling, or enter the coordinates.</p>
            <ul v-else class="place-search__places">
                <li v-for="place in places" :key="`${place.latitude},${place.longitude}`">
                    <button type="button" class="place-search__place" @click="choose(place)">
                        <span>{{ describe(place) }}</span>
                        <span class="place-search__coords">{{ place.latitude }}, {{ place.longitude }}</span>
                    </button>
                </li>
            </ul>
        </div>
    </div>
</template>

<style scoped>
.place-search {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-md);
}

.place-search__button {
    flex-shrink: 0;
    margin-inline-start: var(--spacing-xs);
}

.place-search__places {
    display: flex;
    flex-direction: column;
    margin: 0;
    padding: 0;
    border: 1px solid var(--color-border);
    border-radius: var(--border-radius);
    overflow: hidden;
    list-style: none;
}

.place-search__places > li + li {
    border-block-start: 1px solid var(--color-border);
}

.place-search__place {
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

.place-search__coords,
.place-search__empty {
    color: var(--color-text-muted);
    font-size: var(--font-size-sm);
}
</style>
