<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import type { PlaylistSummary } from '@/Types/models';
import { clockDuration, listOf, spokenDuration } from '@/Utils/formatting';

/** The user's playlists as cards: one column on phones, more as the screen widens. */
export default defineComponent({
    name: 'PlaylistList',
    components: { AppButton, Link },
    props: {
        playlists: {
            type: Array as PropType<PlaylistSummary[]>,
            required: true,
        },
    },
    emits: {
        delete: (playlist: PlaylistSummary) => Boolean(playlist),
    },
    methods: {
        clockDuration,
        listOf,
        spokenDuration,
        slides(count: number): string {
            return count === 1 ? '1 slide' : `${count} slides`;
        },
    },
});
</script>

<template>
    <ul class="playlist-list" role="list">
        <li v-for="playlist in playlists" :key="playlist.id">
            <article class="playlist-list__card" :aria-labelledby="`${playlist.id}-name`">
                <h2 :id="`${playlist.id}-name`" class="playlist-list__name">
                    <Link :href="`/playlists/${playlist.id}/edit`" class="playlist-list__link">{{ playlist.name }}</Link>
                </h2>
                <p class="playlist-list__meta">
                    {{ slides(playlist.item_count) }} ·
                    <time :datetime="`PT${playlist.total_duration_s}S`" :title="spokenDuration(playlist.total_duration_s)">
                        {{ clockDuration(playlist.total_duration_s) }}
                    </time>
                    per loop
                </p>
                <p class="playlist-list__meta">
                    <template v-if="playlist.screens.length">On {{ listOf(playlist.screens) }}</template>
                    <template v-else>Not on any screen</template>
                </p>
                <footer class="playlist-list__actions">
                    <Link :href="`/playlists/${playlist.id}/edit`" class="playlist-list__action">Edit</Link>
                    <AppButton variant="ghost" @click="$emit('delete', playlist)">Delete</AppButton>
                </footer>
            </article>
        </li>
    </ul>
</template>

<style scoped>
.playlist-list {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: var(--spacing-md);
}

.playlist-list__card {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-2xs);
    block-size: 100%;
    padding: var(--spacing-md);
    border: var(--border-width) solid var(--color-border);
    border-radius: var(--border-radius-lg);
    background-color: var(--color-surface);
}

.playlist-list__name {
    font-size: var(--font-size-base);
    font-weight: var(--font-weight-semibold);
}

.playlist-list__link {
    text-decoration: none;

    &:hover {
        text-decoration: underline;
    }
}

.playlist-list__meta {
    color: var(--color-text-muted);
    font-size: var(--font-size-sm);
}

.playlist-list__actions {
    display: flex;
    align-items: center;
    gap: var(--spacing-xs);
    margin-block-start: auto;
    padding-block-start: var(--spacing-xs);
}

.playlist-list__action {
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
    .playlist-list {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (min-width: 80rem) {
    .playlist-list {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}
</style>
