<script lang="ts">
import { defineComponent, type PropType } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import type { TimezoneGroup } from '@/Types/models';

const NAME_LENGTH = 12;

/** One city on a city clocks slide: its name and time zone. Edits `city` in place. */
export default defineComponent({
    name: 'CityClockRow',
    components: { AppButton },
    props: {
        city: {
            type: Object as PropType<{ name: string; timezone: string }>,
            required: true,
        },
        /** For unique field names. */
        position: {
            type: Number,
            required: true,
        },
        timezones: {
            type: Array as PropType<TimezoneGroup[]>,
            required: true,
        },
        nameErrors: {
            type: Array as PropType<string[]>,
            required: true,
        },
        timezoneErrors: {
            type: Array as PropType<string[]>,
            required: true,
        },
        removable: {
            type: Boolean,
            required: true,
        },
    },
    emits: {
        remove: () => true,
    },
    data() {
        return {
            nameLength: NAME_LENGTH,
            nameValidation: `required|length:1,${NAME_LENGTH}`,
        };
    },
    computed: {
        removeLabel(): string {
            return `Remove ${this.city.name || 'this city'}`;
        },
    },
});
</script>

<template>
    <div class="city-clock-row">
        <div class="city-clock-row__fields">
            <FormKit
                v-model="city.name"
                type="text"
                :name="`city_name_${position}`"
                label="Name"
                :maxlength="nameLength"
                placeholder="London"
                :validation="nameValidation"
                :errors="nameErrors"
            />
            <FormKit
                v-model="city.timezone"
                type="select"
                :name="`city_timezone_${position}`"
                label="Time zone"
                :options="timezones"
                validation="required"
                :errors="timezoneErrors"
            />
            <div v-if="removable" class="city-clock-row__remove">
                <AppButton variant="ghost" :aria-label="removeLabel" @click="$emit('remove')">Remove</AppButton>
            </div>
        </div>
    </div>
</template>

<style scoped>
/* The wrapper is the container, so the fields lay out by the space the row gets. */
.city-clock-row {
    container-type: inline-size;
    padding: var(--spacing-sm);
    border: var(--border-width) solid var(--color-border);
    border-radius: var(--border-radius);
}

.city-clock-row__fields {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: var(--spacing-xs) var(--spacing-sm);
}

@container (min-width: 32rem) {
    .city-clock-row__fields {
        grid-template-columns: minmax(0, 1fr) minmax(0, 1.5fr) auto;
        align-items: start;
    }

    .city-clock-row__remove {
        margin-block-start: 1.6rem;
    }
}
</style>
