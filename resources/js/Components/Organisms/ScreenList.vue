<script lang="ts">
import { defineComponent, type PropType } from 'vue';
import CardGrid from '@/Components/Molecules/CardGrid.vue';
import ResourceCard from '@/Components/Molecules/ResourceCard.vue';
import type { ScreenSummary } from '@/Types/models';

/** The user's screens as cards. */
export default defineComponent({
    name: 'ScreenList',
    components: { CardGrid, ResourceCard },
    props: {
        screens: {
            type: Array as PropType<ScreenSummary[]>,
            required: true,
        },
    },
    emits: {
        delete: (screen: ScreenSummary) => Boolean(screen),
    },
    methods: {
        devices(count: number): string {
            return count === 1 ? '1 device' : `${count} devices`;
        },
    },
});
</script>

<template>
    <CardGrid
        :empty="screens.length === 0"
        empty-text="No screens yet. Add one for each display, or each group of displays that should show the same thing."
    >
        <li v-for="screen in screens" :key="screen.id">
            <ResourceCard :id="screen.id" :title="screen.name" :href="`/screens/${screen.id}/edit`" @delete="$emit('delete', screen)">
                <dl class="screen-list__details">
                    <div class="screen-list__detail">
                        <dt>Size</dt>
                        <dd class="screen-list__mono">{{ screen.width_px }} × {{ screen.height_px }}</dd>
                    </div>
                    <div class="screen-list__detail">
                        <dt>Playlist</dt>
                        <dd :class="{ 'screen-list__muted': !screen.playlist_name }">{{ screen.playlist_name ?? 'None' }}</dd>
                    </div>
                    <div class="screen-list__detail">
                        <dt>Devices</dt>
                        <dd :class="{ 'screen-list__muted': screen.device_count === 0 }">{{ devices(screen.device_count) }}</dd>
                    </div>
                </dl>
            </ResourceCard>
        </li>
    </CardGrid>
</template>

<style scoped>
.screen-list__details {
    display: grid;
    gap: var(--spacing-2xs);
}

.screen-list__detail {
    display: flex;
    justify-content: space-between;
    gap: var(--spacing-sm);

    & dd {
        margin: 0;
        color: var(--color-text);
        text-align: end;
    }
}

.screen-list__mono {
    font-family: var(--font-family-mono);
}

.screen-list__detail .screen-list__muted {
    color: var(--color-text-muted);
}
</style>
