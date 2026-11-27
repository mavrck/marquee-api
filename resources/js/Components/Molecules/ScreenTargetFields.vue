<script lang="ts">
import { defineComponent, type PropType } from 'vue';
import type { InterruptionScreenOption } from '@/Types/models';
import { errorsFor } from '@/Utils/forms';

/**
 * "All screens" or "Only these screens" with a checklist. Edits `all_screens` and
 * `screen_ids` in place on the parent form.
 */
export default defineComponent({
    name: 'ScreenTargetFields',
    props: {
        target: {
            type: Object as PropType<{ all_screens: boolean; screen_ids: string[] }>,
            required: true,
        },
        screens: {
            type: Array as PropType<InterruptionScreenOption[]>,
            required: true,
        },
        errors: {
            type: Object as PropType<Partial<Record<string, string>>>,
            required: true,
        },
    },
    computed: {
        targetOptions(): Array<{ value: boolean; label: string }> {
            return [
                { value: true, label: 'All screens' },
                { value: false, label: 'Only these screens' },
            ];
        },
        screenOptions(): Array<{ value: string; label: string }> {
            return this.screens.map((screen) => ({
                value: screen.id,
                label: screen.allow_interruptions ? screen.name : `${screen.name} (doesn't allow interruptions)`,
            }));
        },
    },
    methods: {
        err(key: string, nested = false): string[] {
            return errorsFor(this.errors, key, nested);
        },
    },
});
</script>

<template>
    <div class="screen-target-fields">
        <FormKit
            v-model="target.all_screens"
            type="radio"
            name="all_screens"
            label="Show on"
            help="All screens includes ones you add later."
            :options="targetOptions"
            :errors="err('all_screens')"
        />
        <FormKit
            v-if="!target.all_screens"
            v-model="target.screen_ids"
            type="checkbox"
            name="screen_ids"
            label="Screens"
            :options="screenOptions"
            validation="required|min:1"
            :errors="err('screen_ids', true)"
        />
    </div>
</template>

<style scoped>
.screen-target-fields {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-md);
}
</style>
