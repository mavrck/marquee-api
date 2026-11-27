<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import ColorSwatch from '@/Components/Atoms/ColorSwatch.vue';
import LedLogo from '@/Components/Atoms/LedLogo.vue';
import type { NewsSource } from '@/Types/models';
import { hostOf, listOf, timeAgo } from '@/Utils/formatting';

/** The user's feeds as cards: one column on phones, more as the screen widens. */
export default defineComponent({
    name: 'NewsSourceList',
    components: { AppButton, ColorSwatch, LedLogo, Link },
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
    <ul class="news-source-list" role="list">
        <li v-for="source in sources" :key="source.id" class="news-source-list__item">
            <article class="news-source-list__card" :aria-labelledby="`${source.id}-name`">
                <header class="news-source-list__header">
                    <LedLogo v-if="source.logo_url" :src="source.logo_url" :alt="`${source.name} logo`" />
                    <ColorSwatch :color="source.accent_color" />
                    <h2 :id="`${source.id}-name`" class="news-source-list__name">
                        <Link :href="`/news-sources/${source.id}/edit`" class="news-source-list__link">
                            {{ source.name }}
                        </Link>
                    </h2>
                </header>

                <p class="news-source-list__feed"><code>{{ hostOf(source.feed_url) }}</code></p>
                <p v-if="source.status.last_error" class="news-source-list__status news-source-list__status--failing">
                    Couldn't update<template v-if="source.status.failing_since"> since {{ timeAgo(source.status.failing_since) }}</template>:
                    {{ source.status.last_error }}
                </p>
                <p v-else-if="source.status.last_succeeded_at" class="news-source-list__status">
                    Updated {{ timeAgo(source.status.last_succeeded_at) }}
                </p>
                <p class="news-source-list__usage">
                    <template v-if="source.used_by.length">Used by {{ listOf(source.used_by) }}</template>
                    <template v-else>Not used by any slides</template>
                </p>

                <footer class="news-source-list__actions">
                    <Link :href="`/news-sources/${source.id}/edit`" class="news-source-list__action">Edit</Link>
                    <AppButton
                        variant="ghost"
                        :disabled="source.used_by.length > 0"
                        :title="source.used_by.length ? 'Remove it from its slides before deleting' : undefined"
                        @click="$emit('delete', source)"
                    >
                        Delete
                    </AppButton>
                </footer>
            </article>
        </li>
    </ul>
</template>

<style scoped>
.news-source-list {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: var(--spacing-md);
}

.news-source-list__card {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-xs);
    block-size: 100%;
    padding: var(--spacing-md);
    border: var(--border-width) solid var(--color-border);
    border-radius: var(--border-radius-lg);
    background-color: var(--color-surface);
}

.news-source-list__header {
    display: flex;
    align-items: center;
    gap: var(--spacing-xs);
    min-inline-size: 0;
}

.news-source-list__name {
    min-inline-size: 0;
    font-size: var(--font-size-base);
    font-weight: var(--font-weight-semibold);
}

.news-source-list__link {
    text-decoration: none;

    &:hover {
        text-decoration: underline;
    }
}

.news-source-list__status {
    color: var(--color-text-muted);
    font-size: var(--font-size-sm);
}

.news-source-list__status--failing {
    color: var(--color-error);
}

.news-source-list__feed,
.news-source-list__usage {
    overflow-wrap: anywhere;
    color: var(--color-text-muted);
    font-size: var(--font-size-sm);
}

.news-source-list__actions {
    display: flex;
    align-items: center;
    gap: var(--spacing-xs);
    margin-block-start: auto;
    padding-block-start: var(--spacing-xs);
}

.news-source-list__action {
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
    .news-source-list {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (min-width: 80rem) {
    .news-source-list {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}
</style>
