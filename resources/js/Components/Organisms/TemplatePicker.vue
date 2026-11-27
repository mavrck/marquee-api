<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import type { TemplateSummary } from '@/Types/models';

/** The template catalog as cards; choosing one continues to its settings form. */
export default defineComponent({
    name: 'TemplatePicker',
    components: { Link },
    props: {
        templates: {
            type: Array as PropType<TemplateSummary[]>,
            required: true,
        },
    },
});
</script>

<template>
    <ul class="template-picker" role="list">
        <li v-for="template in templates" :key="template.key">
            <Link :href="`/slides/create?template=${encodeURIComponent(template.key)}`" class="template-picker__card">
                <span class="template-picker__name">{{ template.name }}</span>
                <span class="template-picker__description">{{ template.description }}</span>
                <span class="template-picker__meta">
                    <code>{{ template.key }}</code> · {{ template.sizes.join(', ') }}
                </span>
            </Link>
        </li>
    </ul>
</template>

<style scoped>
.template-picker {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: var(--spacing-md);
}

.template-picker__card {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-xs);
    block-size: 100%;
    padding: var(--spacing-md);
    border: var(--border-width) solid var(--color-border);
    border-radius: var(--border-radius-lg);
    background-color: var(--color-surface);
    text-decoration: none;
    transition: border-color var(--transition-fast), box-shadow var(--transition-fast);

    &:hover {
        border-color: var(--color-border-strong);
        box-shadow: var(--shadow-md);
    }
}

.template-picker__name {
    font-weight: var(--font-weight-semibold);
}

.template-picker__description {
    color: var(--color-text-muted);
    font-size: var(--font-size-sm);
}

.template-picker__meta {
    margin-block-start: auto;
    color: var(--color-text-muted);
    font-size: var(--font-size-xs);
}

@media (min-width: 48rem) {
    .template-picker {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (min-width: 80rem) {
    .template-picker {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}
</style>
