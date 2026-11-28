<script lang="ts">
import { defineComponent, type PropType } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';

const NAME_LENGTH = 20;

/** One site in a website monitor slide: its name and address. Edits `site` in place. */
export default defineComponent({
    name: 'MonitorSiteRow',
    components: { AppButton },
    props: {
        site: {
            type: Object as PropType<{ name: string; url: string }>,
            required: true,
        },
        /** For unique field names. */
        position: {
            type: Number,
            required: true,
        },
        nameErrors: {
            type: Array as PropType<string[]>,
            required: true,
        },
        urlErrors: {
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
            return `Remove ${this.site.name || 'this site'}`;
        },
    },
});
</script>

<template>
    <div class="monitor-site-row">
        <div class="monitor-site-row__fields">
            <FormKit
                v-model="site.name"
                type="text"
                :name="`site_name_${position}`"
                label="Name"
                :maxlength="nameLength"
                placeholder="Website"
                :validation="nameValidation"
                :errors="nameErrors"
            />
            <FormKit
                v-model="site.url"
                type="url"
                :name="`site_url_${position}`"
                label="Address"
                placeholder="https://example.com"
                validation="required|url"
                :errors="urlErrors"
            />
            <div v-if="removable" class="monitor-site-row__remove">
                <AppButton variant="ghost" :aria-label="removeLabel" @click="$emit('remove')">Remove</AppButton>
            </div>
        </div>
    </div>
</template>

<style scoped>
/* The wrapper is the container, so the fields lay out by the space the row gets. */
.monitor-site-row {
    container-type: inline-size;
    padding: var(--spacing-sm);
    border: var(--border-width) solid var(--color-border);
    border-radius: var(--border-radius);
}

.monitor-site-row__fields {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: var(--spacing-xs) var(--spacing-sm);
}

@container (min-width: 32rem) {
    .monitor-site-row__fields {
        grid-template-columns: minmax(0, 1fr) minmax(0, 2fr) auto;
        align-items: start;
    }

    .monitor-site-row__remove {
        margin-block-start: 1.6rem;
    }
}
</style>
