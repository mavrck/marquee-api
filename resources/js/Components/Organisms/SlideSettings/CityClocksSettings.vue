<script lang="ts">
import { defineComponent, type PropType } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import CityClockRow from '@/Components/Molecules/CityClockRow.vue';
import FormFieldset from '@/Components/Molecules/FormFieldset.vue';
import PlaceSearch from '@/Components/Molecules/PlaceSearch.vue';
import type { CityClocksSettings, Place, TimezoneGroup } from '@/Types/models';
import { errorsFor } from '@/Utils/forms';

const MAX_CITIES = 4;
const NAME_LENGTH = 12;
const FALLBACK_TIMEZONE = 'UTC';

/** Settings for clock.cities. See docs/templates/clock.cities.md. */
export default defineComponent({
    name: 'CityClocksSettings',
    components: { AppButton, CityClockRow, FormFieldset, PlaceSearch },
    props: {
        settings: {
            type: Object as PropType<CityClocksSettings>,
            required: true,
        },
        errors: {
            type: Object as PropType<Partial<Record<string, string>>>,
            required: true,
        },
        timezones: {
            type: Array as PropType<TimezoneGroup[]>,
            required: true,
        },
    },
    data() {
        return {
            maxCities: MAX_CITIES,
            styleOptions: [
                { value: 'digital', label: 'Digital (in the screen\'s 12- or 24-hour format)' },
                { value: 'analog', label: 'Analog (a clock face with hands)' },
            ],
        };
    },
    computed: {
        full(): boolean {
            return this.settings.cities.length >= MAX_CITIES;
        },
    },
    methods: {
        err(key: string): string[] {
            return errorsFor(this.errors, `settings.${key}`);
        },
        known(zone: string | null): boolean {
            return zone !== null && this.timezones.some((group) => group.options.some((option) => option.value === zone));
        },
        /** A city from the place search: its name (up to 12 characters) and time zone. */
        choose(place: Place): void {
            if (this.full) {
                return;
            }

            this.settings.cities.push({
                name: place.name.slice(0, NAME_LENGTH).trim(),
                timezone: this.known(place.timezone) ? (place.timezone as string) : FALLBACK_TIMEZONE,
            });
        },
        addEmpty(): void {
            if (!this.full) {
                const browser = Intl.DateTimeFormat().resolvedOptions().timeZone;
                this.settings.cities.push({ name: '', timezone: this.known(browser) ? browser : FALLBACK_TIMEZONE });
            }
        },
        remove(index: number): void {
            this.settings.cities.splice(index, 1);
        },
    },
});
</script>

<template>
    <FormFieldset legend="Cities" :description="`One to ${maxCities}. The clocks keep time on the display itself.`">
        <PlaceSearch v-if="!full" help="Search for a city to add it with its time zone." @choose="choose" />
        <p v-if="settings.cities.length === 0" class="city-clocks-settings__empty">No cities yet. Search for one above.</p>
        <ol v-else class="city-clocks-settings__cities" role="list">
            <li v-for="(city, position) in settings.cities" :key="position">
                <CityClockRow
                    :city="city"
                    :position="position"
                    :timezones="timezones"
                    :name-errors="err(`cities.${position}.name`)"
                    :timezone-errors="err(`cities.${position}.timezone`)"
                    :removable="true"
                    @remove="remove(position)"
                />
            </li>
        </ol>
        <p v-if="err('cities').length" class="city-clocks-settings__error" role="alert">{{ err('cities')[0] }}</p>
        <div v-if="!full">
            <AppButton variant="ghost" @click="addEmpty">Add a city without searching</AppButton>
        </div>
    </FormFieldset>

    <FormFieldset legend="Look">
        <FormKit v-model="settings.style" type="radio" name="style" label="Clock style" :options="styleOptions" :errors="err('style')" />
    </FormFieldset>
</template>

<style scoped>
.city-clocks-settings__cities {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-sm);
}

.city-clocks-settings__empty {
    color: var(--color-text-muted);
    font-size: var(--font-size-sm);
}

.city-clocks-settings__error {
    color: var(--color-danger);
    font-size: var(--font-size-sm);
}
</style>
