<script lang="ts">
import { defineComponent, type PropType } from 'vue';
import ColorSwatch from '@/Components/Atoms/ColorSwatch.vue';
import LedLogo from '@/Components/Atoms/LedLogo.vue';
import CardGrid from '@/Components/Molecules/CardGrid.vue';
import ResourceCard from '@/Components/Molecules/ResourceCard.vue';
import type { NewsSource } from '@/Types/models';
import { hostOf, listOf, timeAgo } from '@/Utils/formatting';

/** The user's feeds as cards, with their logo, accent and fetch status. */
export default defineComponent({
    name: 'NewsSourceList',
    components: { CardGrid, ColorSwatch, LedLogo, ResourceCard },
    props: {
        sources: {
            type: Array as PropType<NewsSource[]>,
            required: true,
        },
    },
    emits: {
        delete: (source: NewsSource) => Boolean(source),
    },
    methods: {
        hostOf,
        listOf,
        timeAgo,
    },
});
</script>

<template>
    <CardGrid
        :empty="sources.length === 0"
        empty-text="No News Sources yet. Add a feed by its URL, or paste a site's homepage and Marquee will find its feed."
    >
        <li v-for="source in sources" :key="source.id">
            <ResourceCard
                :id="source.id"
                :title="source.name"
                :href="`/news-sources/${source.id}/edit`"
                :delete-blocked-reason="source.used_by.length ? 'Remove it from its slides before deleting' : null"
                @delete="$emit('delete', source)"
            >
                <template #lead>
                    <LedLogo v-if="source.logo_url" :src="source.logo_url" :alt="`${source.name} logo`" />
                    <ColorSwatch :color="source.accent_color" />
                </template>
                <p class="news-source-list__feed"><code>{{ hostOf(source.feed_url) }}</code></p>
                <p v-if="source.status.last_error" class="news-source-list__failing">
                    Couldn't update<template v-if="source.status.failing_since"> since {{ timeAgo(source.status.failing_since) }}</template>:
                    {{ source.status.last_error }}
                </p>
                <p v-else-if="source.status.last_succeeded_at">Updated {{ timeAgo(source.status.last_succeeded_at) }}</p>
                <p>
                    <template v-if="source.used_by.length">Used by {{ listOf(source.used_by) }}</template>
                    <template v-else>Not used by any slides</template>
                </p>
            </ResourceCard>
        </li>
    </CardGrid>
</template>

<style scoped>
.news-source-list__feed {
    overflow-wrap: anywhere;
}

.news-source-list__failing {
    color: var(--color-error);
}
</style>
