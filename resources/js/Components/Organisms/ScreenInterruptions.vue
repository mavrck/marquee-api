<script lang="ts">
import { defineComponent, type PropType } from 'vue';
import ButtonLink from '@/Components/Atoms/ButtonLink.vue';
import ColorSwatch from '@/Components/Atoms/ColorSwatch.vue';
import TextLink from '@/Components/Atoms/TextLink.vue';
import type { InterruptionSummary } from '@/Types/models';
import { shortDateTime } from '@/Utils/formatting';

/** What's interrupting one screen now, with links to the Interruptions page. */
export default defineComponent({
    name: 'ScreenInterruptions',
    components: { ButtonLink, ColorSwatch, TextLink },
    props: {
        screenId: {
            type: String,
            required: true,
        },
        interruptions: {
            type: Array as PropType<InterruptionSummary[]>,
            required: true,
        },
        allowed: {
            type: Boolean,
            required: true,
        },
    },
    methods: {
        shortDateTime,
    },
});
</script>

<template>
    <div class="screen-interruptions">
        <p v-if="!allowed" class="screen-interruptions__note">
            This screen doesn't allow interruptions, so it shows its playlist only. Turn them on under Display below.
        </p>
        <p v-if="interruptions.length === 0" class="screen-interruptions__note">Nothing is interrupting this screen.</p>
        <ul v-else class="screen-interruptions__list" role="list">
            <li v-for="interruption in interruptions" :key="interruption.id" class="screen-interruptions__item">
                <ColorSwatch :color="interruption.color" />
                <span class="screen-interruptions__title">{{ interruption.title }}</span>
                <span class="screen-interruptions__until">until {{ shortDateTime(interruption.expires_at) }}</span>
            </li>
        </ul>
        <div class="screen-interruptions__actions">
            <ButtonLink :href="`/interruptions/create?screen=${screenId}`" variant="secondary">Send a message</ButtonLink>
            <TextLink href="/interruptions" class="screen-interruptions__all">All interruptions</TextLink>
        </div>
    </div>
</template>

<style scoped>
.screen-interruptions {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-sm);
}

.screen-interruptions__note {
    color: var(--color-text-muted);
    font-size: var(--font-size-sm);
}

.screen-interruptions__list {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-2xs);
}

.screen-interruptions__item {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--spacing-xs);
}

.screen-interruptions__title {
    font-weight: var(--font-weight-medium);
}

.screen-interruptions__until {
    color: var(--color-text-muted);
    font-size: var(--font-size-sm);
}

.screen-interruptions__actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--spacing-md);
}
</style>
