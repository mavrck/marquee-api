<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import type { ScreenSummary } from '@/Types/models';

/** The user's screens as cards: one column on phones, more as the screen widens. */
export default defineComponent({
    name: 'ScreenList',
    components: { Link },
    props: {
        screens: {
            type: Array as PropType<ScreenSummary[]>,
            required: true,
        },
    },
    methods: {
        devices(count: number): string {
            return count === 1 ? '1 device' : `${count} devices`;
        },
    },
});
</script>

<template>
    <p v-if="screens.length === 0" class="screen-list__empty">
        No screens yet. Add one for each display, or each group of displays that should show the same thing.
    </p>
    <ul v-else class="screen-list" role="list">
        <li v-for="screen in screens" :key="screen.id">
            <article class="screen-list__card" :aria-labelledby="`${screen.id}-name`">
                <h2 :id="`${screen.id}-name`" class="screen-list__name">
                    <Link :href="`/screens/${screen.id}/edit`" class="screen-list__link">{{ screen.name }}</Link>
                </h2>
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
            </article>
        </li>
    </ul>
</template>

<style scoped>
.screen-list {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: var(--spacing-md);
}

.screen-list__empty {
    padding: var(--spacing-lg);
    border: var(--border-width) dashed var(--color-border-strong);
    border-radius: var(--border-radius-lg);
    color: var(--color-text-muted);
    text-align: center;
    overflow-wrap: anywhere;
}

.screen-list__card {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-sm);
    padding: var(--spacing-md);
    border: var(--border-width) solid var(--color-border);
    border-radius: var(--border-radius-lg);
    background-color: var(--color-surface);
}

.screen-list__name {
    font-size: var(--font-size-base);
    font-weight: var(--font-weight-semibold);
}

.screen-list__link {
    text-decoration: none;

    &:hover {
        text-decoration: underline;
    }
}

.screen-list__details {
    display: grid;
    gap: var(--spacing-2xs);
    font-size: var(--font-size-sm);
}

.screen-list__detail {
    display: flex;
    justify-content: space-between;
    gap: var(--spacing-sm);

    & dt {
        color: var(--color-text-muted);
    }

    & dd {
        margin: 0;
        text-align: end;
    }
}

.screen-list__mono {
    font-family: var(--font-family-mono);
}

.screen-list__muted {
    color: var(--color-text-muted);
}

@media (min-width: 48rem) {
    .screen-list {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (min-width: 80rem) {
    .screen-list {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}
</style>
