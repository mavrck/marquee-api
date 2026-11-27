<script lang="ts">
import { defineComponent, type PropType } from 'vue';
import type { FeedLookupResult } from '@/Types/models';
import { hostOf, timeAgo } from '@/Utils/formatting';

/** What a feed contains, shown after looking up its URL. */
export default defineComponent({
    name: 'FeedPreview',
    props: {
        feed: {
            type: Object as PropType<FeedLookupResult>,
            required: true,
        },
    },
    methods: {
        hostOf,
        timeAgo,
    },
});
</script>

<template>
    <section class="feed-preview" aria-labelledby="feed-preview-title">
        <header class="feed-preview__header">
            <p class="feed-preview__badge">{{ feed.format }} feed</p>
            <h2 id="feed-preview-title" class="feed-preview__title">{{ feed.title ?? hostOf(feed.feed_url) }}</h2>
            <p v-if="feed.description" class="feed-preview__description">{{ feed.description }}</p>
            <p class="feed-preview__url">
                <code>{{ feed.feed_url }}</code>
                <span v-if="feed.discovered" class="feed-preview__note"> (found on the page you entered)</span>
            </p>
        </header>

        <div class="feed-preview__items">
            <h3 class="feed-preview__subtitle">Latest headlines</h3>
            <p v-if="feed.items.length === 0" class="feed-preview__empty">The feed has no items right now.</p>
            <ol v-else class="feed-preview__list" role="list">
                <li v-for="(item, index) in feed.items" :key="index" class="feed-preview__item">
                    <span class="feed-preview__headline">{{ item.title }}</span>
                    <time v-if="item.published_at" class="feed-preview__time" :datetime="item.published_at">
                        {{ timeAgo(item.published_at) }}
                    </time>
                </li>
            </ol>
        </div>
    </section>
</template>

<style scoped>
.feed-preview {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-md);
    padding: var(--spacing-md);
    border: var(--border-width) solid var(--color-border);
    border-radius: var(--border-radius-lg);
    background-color: var(--color-surface-sunken);
}

.feed-preview__header {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-2xs);
    min-inline-size: 0;
}

.feed-preview__badge {
    align-self: start;
    padding: 0.125rem var(--spacing-xs);
    border-radius: var(--border-radius-pill);
    background-color: var(--color-success-surface);
    color: var(--color-success);
    font-size: var(--font-size-xs);
    font-weight: var(--font-weight-medium);
}

.feed-preview__title {
    font-size: var(--font-size-lg);
    font-weight: var(--font-weight-semibold);
}

.feed-preview__description,
.feed-preview__url,
.feed-preview__empty {
    color: var(--color-text-muted);
    font-size: var(--font-size-sm);
}

.feed-preview__url {
    overflow-wrap: anywhere;
}

.feed-preview__subtitle {
    margin-block-end: var(--spacing-xs);
    font-size: var(--font-size-sm);
    font-weight: var(--font-weight-semibold);
}

.feed-preview__list {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-xs);
}

.feed-preview__item {
    display: flex;
    flex-direction: column;
    gap: 0.125rem;
    font-size: var(--font-size-sm);
}

.feed-preview__time {
    color: var(--color-text-muted);
    font-size: var(--font-size-xs);
}

@media (min-width: 30rem) {
    .feed-preview {
        padding: var(--spacing-lg);
    }

    .feed-preview__item {
        flex-direction: row;
        justify-content: space-between;
        gap: var(--spacing-md);
    }

    .feed-preview__time {
        flex-shrink: 0;
    }
}
</style>
