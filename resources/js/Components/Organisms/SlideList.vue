<script lang="ts">
import { defineComponent, type PropType } from 'vue';
import CardGrid from '@/Components/Molecules/CardGrid.vue';
import ResourceCard from '@/Components/Molecules/ResourceCard.vue';
import type { SlideSummary } from '@/Types/models';
import { listOf } from '@/Utils/formatting';

/** The user's slides as cards, each tagged with its template. */
export default defineComponent({
    name: 'SlideList',
    components: { CardGrid, ResourceCard },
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
    <CardGrid :empty="slides.length === 0" empty-text="No slides yet. Add one to start building a playlist.">
        <li v-for="slide in slides" :key="slide.id">
            <ResourceCard :id="slide.id" :title="slide.name" :href="`/slides/${slide.id}/edit`" @delete="$emit('delete', slide)">
                <template #badge>
                    <span class="slide-list__template">{{ slide.template_name }}</span>
                </template>
                <p>{{ slide.summary }}</p>
                <p>
                    <template v-if="slide.used_in.length">In {{ listOf(slide.used_in) }}</template>
                    <template v-else>Not in any playlist</template>
                </p>
            </ResourceCard>
        </li>
    </CardGrid>
</template>

<style scoped>
.slide-list__template {
    padding: 0.125rem var(--spacing-xs);
    border-radius: var(--border-radius-pill);
    background-color: var(--color-accent-surface);
    color: var(--color-text);
    font-size: var(--font-size-xs);
    font-weight: var(--font-weight-medium);
}
</style>
