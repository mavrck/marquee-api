<script lang="ts">
import type { InertiaForm } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import ButtonLink from '@/Components/Atoms/ButtonLink.vue';
import FormFieldset from '@/Components/Molecules/FormFieldset.vue';
import PlaceSearch from '@/Components/Molecules/PlaceSearch.vue';
import ScreenTargetFields from '@/Components/Molecules/ScreenTargetFields.vue';
import type { InterruptionScreenOption, Place, WeatherAlertSourceFormData } from '@/Types/models';
import { errorsFor } from '@/Utils/forms';

/** A weather alert source's place, alert level and screens. The page owns the form. */
export default defineComponent({
    name: 'WeatherAlertSourceForm',
    components: { AppButton, ButtonLink, FormFieldset, PlaceSearch, ScreenTargetFields },
    props: {
        form: {
            type: Object as PropType<InertiaForm<WeatherAlertSourceFormData>>,
            required: true,
        },
        screens: {
            type: Array as PropType<InterruptionScreenOption[]>,
            required: true,
        },
        alertLevels: {
            type: Array as PropType<Array<{ value: string; label: string }>>,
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
    },
    methods: {
        err(key: string): string[] {
            return errorsFor(this.errors, key);
        },
        choose(place: Place): void {
            this.form.location_name = [place.name, place.region, place.country].filter(Boolean).join(', ');
            this.form.latitude = place.latitude;
            this.form.longitude = place.longitude;

            if (this.form.name.trim() === '') {
                this.form.name = place.name;
            }
        },
    },
});
</script>

<template>
    <FormKit type="form" :actions="false" :incomplete-message="false" @submit="$emit('submit')">
        <div class="weather-alert-source-form">
            <FormFieldset legend="Place" description="US locations only: alerts come from the National Weather Service.">
                <PlaceSearch @choose="choose" />
                <FormKit
                    v-model="form.location_name"
                    type="text"
                    name="location_name"
                    label="Place"
                    help="Filled in by the search, or type your own description."
                    validation="required|length:1,120"
                    :errors="err('location_name')"
                />
                <div class="weather-alert-source-form__coordinates">
                    <FormKit
                        v-model="form.latitude"
                        type="number"
                        number="float"
                        step="any"
                        name="latitude"
                        label="Latitude"
                        placeholder="39.1015"
                        validation="required|between:-90,90"
                        :errors="err('latitude')"
                    />
                    <FormKit
                        v-model="form.longitude"
                        type="number"
                        number="float"
                        step="any"
                        name="longitude"
                        label="Longitude"
                        placeholder="-84.5125"
                        validation="required|between:-180,180"
                        :errors="err('longitude')"
                    />
                </div>
                <FormKit
                    v-model="form.name"
                    type="text"
                    name="name"
                    label="Name"
                    help="For you, in the web UI."
                    validation="required|length:1,255"
                    :errors="err('name')"
                />
            </FormFieldset>

            <FormFieldset legend="Alerts">
                <FormKit
                    v-model="form.alert_level"
                    type="radio"
                    name="alert_level"
                    label="Which alerts"
                    help="Extreme and severe alerts show as danger, watches as warnings, advisories as info."
                    :options="alertLevels"
                    :errors="err('alert_level')"
                />
            </FormFieldset>

            <FormFieldset legend="Screens">
                <ScreenTargetFields :target="form" :screens="screens" :errors="errors" />
            </FormFieldset>

            <div class="weather-alert-source-form__actions">
                <AppButton type="submit" :disabled="form.processing">{{ form.processing ? 'Checking…' : submitLabel }}</AppButton>
                <ButtonLink href="/interruptions" variant="secondary">Cancel</ButtonLink>
            </div>
        </div>
    </FormKit>
</template>

<style scoped>
.weather-alert-source-form {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-lg);
    max-inline-size: var(--layout-form-width);
}

.weather-alert-source-form__coordinates {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: var(--spacing-md);
}

.weather-alert-source-form__actions {
    display: flex;
    flex-wrap: wrap;
    gap: var(--spacing-xs);
}

@media (min-width: 30rem) {
    .weather-alert-source-form__coordinates {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
</style>
