<script lang="ts">
import { defineComponent, type PropType } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import FormFieldset from '@/Components/Molecules/FormFieldset.vue';
import MonitorSiteRow from '@/Components/Molecules/MonitorSiteRow.vue';
import type { MonitorSiteSettings } from '@/Types/models';
import { errorsFor } from '@/Utils/forms';

const MAX_SITES = 8;

/** Settings for monitor.site. See docs/templates/monitor.site.md. */
export default defineComponent({
    name: 'MonitorSiteSettings',
    components: { AppButton, FormFieldset, MonitorSiteRow },
    props: {
        settings: {
            type: Object as PropType<MonitorSiteSettings>,
            required: true,
        },
        errors: {
            type: Object as PropType<Partial<Record<string, string>>>,
            required: true,
        },
    },
    data() {
        return { maxSites: MAX_SITES };
    },
    created(): void {
        // A new slide starts with one empty row to fill in.
        if (this.settings.sites.length === 0) {
            this.add();
        }
    },
    methods: {
        err(key: string, nested = false): string[] {
            return errorsFor(this.errors, `settings.${key}`, nested);
        },
        add(): void {
            if (this.settings.sites.length < MAX_SITES) {
                this.settings.sites.push({ name: '', url: '' });
            }
        },
        remove(index: number): void {
            this.settings.sites.splice(index, 1);
        },
    },
});
</script>

<template>
    <FormFieldset legend="Sites" :description="`Up to ${maxSites}. Each is checked every five minutes: up if it answers without an error.`">
        <ol class="monitor-site-settings__sites" role="list">
            <li v-for="(site, position) in settings.sites" :key="position">
                <MonitorSiteRow
                    :site="site"
                    :position="position"
                    :name-errors="err(`sites.${position}.name`)"
                    :url-errors="err(`sites.${position}.url`)"
                    :removable="settings.sites.length > 1"
                    @remove="remove(position)"
                />
            </li>
        </ol>
        <p v-if="err('sites').length" class="monitor-site-settings__error" role="alert">{{ err('sites')[0] }}</p>
        <div>
            <AppButton v-if="settings.sites.length < maxSites" variant="secondary" @click="add">Add a site</AppButton>
        </div>
    </FormFieldset>

    <FormFieldset legend="Look">
        <FormKit
            v-model="settings.show_response_time"
            type="checkbox"
            name="show_response_time"
            label="Show response times"
            help="How long each site took to answer, next to its status."
        />
    </FormFieldset>
</template>

<style scoped>
.monitor-site-settings__sites {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-sm);
}

.monitor-site-settings__error {
    color: var(--color-danger);
    font-size: var(--font-size-sm);
}
</style>
