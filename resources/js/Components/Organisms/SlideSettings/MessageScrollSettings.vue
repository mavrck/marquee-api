<script lang="ts">
import { defineComponent, type PropType } from 'vue';
import FormFieldset from '@/Components/Molecules/FormFieldset.vue';
import type { MessageScrollSettings } from '@/Types/models';
import { errorsFor } from '@/Utils/forms';

const TITLE_LENGTH = 24;
const TEXT_LENGTH = 500;

/** Settings for message.scroll. See docs/templates/message.scroll.md. */
export default defineComponent({
    name: 'MessageScrollSettings',
    components: { FormFieldset },
    props: {
        settings: {
            type: Object as PropType<MessageScrollSettings>,
            required: true,
        },
        errors: {
            type: Object as PropType<Partial<Record<string, string>>>,
            required: true,
        },
    },
    data() {
        return { titleLength: TITLE_LENGTH, textLength: TEXT_LENGTH };
    },
    computed: {
        speedLabel(): string {
            const seconds = Math.round(256 / Number(this.settings.speed_px_s));

            return `Scroll speed: ${this.settings.speed_px_s} pixels a second (about ${seconds} s across a 256-pixel display)`;
        },
        /** Characters the display can't draw: accents become plain letters, the rest are dropped. */
        hasSpecialCharacters(): boolean {
            return /[^\x20-\x7E]/.test(`${this.settings.title}${this.settings.text}`);
        },
    },
    methods: {
        err(key: string): string[] {
            return errorsFor(this.errors, `settings.${key}`);
        },
    },
});
</script>

<template>
    <FormFieldset legend="Message">
        <FormKit
            v-model="settings.title"
            type="text"
            name="title"
            label="Title"
            :maxlength="titleLength"
            :help="`Optional, shown above the scrolling text. Up to ${titleLength} characters.`"
            :validation="`length:0,${titleLength}`"
            :errors="err('title')"
        />
        <FormKit
            v-model="settings.text"
            type="textarea"
            name="text"
            label="Message"
            :maxlength="textLength"
            :help="`Scrolls across the display for as long as the slide is on, repeating. Up to ${textLength} characters.`"
            :validation="`required|length:1,${textLength}`"
            :errors="err('text')"
        />
        <p v-if="hasSpecialCharacters" class="message-scroll-settings__note">
            The display only has plain letters, digits and punctuation: accented letters are shown without accents, and other symbols are left out.
        </p>
    </FormFieldset>

    <FormFieldset legend="Look">
        <div class="message-scroll-settings__colors">
            <FormKit v-model="settings.text_color" type="color" name="text_color" label="Message color" :errors="err('text_color')" />
            <FormKit v-model="settings.title_color" type="color" name="title_color" label="Title color" :errors="err('title_color')" />
        </div>
        <FormKit
            v-model="settings.speed_px_s"
            type="range"
            number="integer"
            name="speed_px_s"
            :label="speedLabel"
            min="10"
            max="120"
            :errors="err('speed_px_s')"
        />
    </FormFieldset>
</template>

<style scoped>
.message-scroll-settings__note {
    color: var(--color-text-muted);
    font-size: var(--font-size-sm);
}

.message-scroll-settings__colors {
    display: flex;
    flex-wrap: wrap;
    gap: var(--spacing-lg);
}
</style>
