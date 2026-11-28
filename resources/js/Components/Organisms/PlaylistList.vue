<script lang="ts">
import { defineComponent, type PropType } from 'vue';
import CardGrid from '@/Components/Molecules/CardGrid.vue';
import ResourceCard from '@/Components/Molecules/ResourceCard.vue';
import type { PlaylistSummary } from '@/Types/models';
import { clockDuration, listOf, spokenDuration } from '@/Utils/formatting';

/** The user's playlists as cards. */
export default defineComponent({
    name: 'PlaylistList',
    components: { CardGrid, ResourceCard },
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
    <CardGrid :empty="playlists.length === 0" empty-text="No playlists yet. Create one, then add slides to it.">
        <li v-for="playlist in playlists" :key="playlist.id">
            <ResourceCard
                :id="playlist.id"
                :title="playlist.name"
                :href="`/playlists/${playlist.id}/edit`"
                @delete="$emit('delete', playlist)"
            >
                <p>
                    {{ slides(playlist.item_count) }} ·
                    <time :datetime="`PT${playlist.total_duration_s}S`" :title="spokenDuration(playlist.total_duration_s)">
                        {{ clockDuration(playlist.total_duration_s) }}
                    </time>
                    per loop
                </p>
                <p>
                    <template v-if="playlist.screens.length">On {{ listOf(playlist.screens) }}</template>
                    <template v-else>Not on any screen</template>
                </p>
            </ResourceCard>
        </li>
    </CardGrid>
</template>
