<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import type { SlideSummary } from '@/Types/models';
import { listOf } from '@/Utils/formatting';

/** The user's slides as cards: one column on phones, more as the screen widens. */
export default defineComponent({
    name: 'SlideList',
    components: { AppButton, Link },
    props: {
        slides: {
            type: Array as PropType<SlideSummary[]>,
            required: true,
        },
    },
    emits: {
        delete: (slide: SlideSummary) => Boolean(slide),
    },
    methods: {
        listOf,
    },
});
</script>

<template>
    <ul class="slide-list" role="list">
        <li v-for="slide in slides" :key="slide.id">
            <article class="slide-list__card" :aria-labelledby="`${slide.id}-name`">
                <p class="slide-list__template">{{ slide.template_name }}</p>
                <h2 :id="`${slide.id}-name`" class="slide-list__name">
                    <Link :href="`/slides/${slide.id}/edit`" class="slide-list__link">{{ slide.name }}</Link>
                </h2>
                <p class="slide-list__summary">{{ slide.summary }}</p>
                <p class="slide-list__usage">
                    <template v-if="slide.used_in.length">In {{ listOf(slide.used_in) }}</template>
                    <template v-else>Not in any playlist</template>
                </p>
                <footer class="slide-list__actions">
                    <Link :href="`/slides/${slide.id}/edit`" class="slide-list__action">Edit</Link>
                    <AppButton variant="ghost" @click="$emit('delete', slide)">Delete</AppButton>
                </footer>
            </article>
        </li>
    </ul>
</template>

<style scoped>
.slide-list {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: var(--spacing-md);
}

.slide-list__card {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-2xs);
    block-size: 100%;
    padding: var(--spacing-md);
    border: var(--border-width) solid var(--color-border);
    border-radius: var(--border-radius-lg);
    background-color: var(--color-surface);
}

.slide-list__template {
    align-self: start;
    margin-block-end: var(--spacing-2xs);
    padding: 0.125rem var(--spacing-xs);
    border-radius: var(--border-radius-pill);
    background-color: var(--color-accent-surface);
    font-size: var(--font-size-xs);
    font-weight: var(--font-weight-medium);
}

.slide-list__name {
    font-size: var(--font-size-base);
    font-weight: var(--font-weight-semibold);
}

.slide-list__link {
    text-decoration: none;

    &:hover {
        text-decoration: underline;
    }
}

.slide-list__summary,
.slide-list__usage {
    color: var(--color-text-muted);
    font-size: var(--font-size-sm);
}

.slide-list__actions {
    display: flex;
    align-items: center;
    gap: var(--spacing-xs);
    margin-block-start: auto;
    padding-block-start: var(--spacing-xs);
}

.slide-list__action {
    display: inline-flex;
    align-items: center;
    min-block-size: var(--tap-target);
    padding-inline: var(--spacing-md);
    border-radius: var(--border-radius);
    font-size: var(--font-size-sm);
    font-weight: var(--font-weight-medium);
    text-decoration: none;

    &:hover {
        background-color: var(--color-surface-sunken);
    }
}

@media (min-width: 48rem) {
    .slide-list {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (min-width: 80rem) {
    .slide-list {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}
</style>
