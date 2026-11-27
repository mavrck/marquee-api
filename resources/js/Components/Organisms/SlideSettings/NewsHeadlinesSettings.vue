<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import FormFieldset from '@/Components/Molecules/FormFieldset.vue';
import type { NewsHeadlinesSettings, NewsSourceOption } from '@/Types/models';
import { errorsFor } from '@/Utils/forms';

/** Settings for news.headlines. See docs/templates/news.headlines.md. */
export default defineComponent({
    name: 'NewsHeadlinesSettings',
    components: { FormFieldset, Link },
    props: {
        settings: {
            type: Object as PropType<NewsHeadlinesSettings>,
            required: true,
        },
        errors: {
            type: Object as PropType<Partial<Record<string, string>>>,
            required: true,
        },
        newsSources: {
            type: Array as PropType<NewsSourceOption[]>,
            required: true,
        },
    },
    computed: {
        sourceOptions(): Array<{ value: string; label: string }> {
            return this.newsSources.map((source) => ({ value: source.id, label: source.name }));
        },
    },
    methods: {
        err(key: string, nested = false): string[] {
            return errorsFor(this.errors, `settings.${key}`, nested);
        },
    },
});
</script>

<template>
    <FormFieldset legend="Sources">
        <p v-if="newsSources.length === 0" class="news-headlines-settings__empty">
            You don't have any News Sources yet.
            <Link href="/news-sources/create">Add a News Source</Link> first, then come back.
        </p>
        <FormKit
            v-else
            v-model="settings.news_source_ids"
            type="checkbox"
            name="news_source_ids"
            label="Show headlines from"
            :options="sourceOptions"
            validation="required|min:1"
            :errors="err('news_source_ids', true)"
        />
        <FormKit
            v-model="settings.max_per_source"
            type="number"
            number="integer"
            name="max_per_source"
            label="Newest headlines per source"
            min="1"
            max="20"
            validation="required|between:1,20"
            :errors="err('max_per_source')"
        />
        <FormKit
            v-model="settings.max_age_h"
            type="number"
            number="integer"
            name="max_age_h"
            label="Leave out headlines older than (hours)"
            min="1"
            max="720"
            validation="required|between:1,720"
            :errors="err('max_age_h')"
        />
        <FormKit
            v-model="settings.order"
            type="radio"
            name="order"
            label="Order"
            :options="{ by_source: 'All of one source, then the next', interleave: 'Alternate between sources' }"
            :errors="err('order')"
        />
    </FormFieldset>

    <FormFieldset
        legend="Timing"
        description="Headlines are fitted into the time the playlist gives this slide."
    >
        <FormKit
            v-model="settings.timing.mode"
            type="radio"
            name="timing_mode"
            label="Time per headline"
            :options="{ reading: 'Based on length (longer headlines stay up longer)', fixed: 'The same for every headline' }"
            :errors="err('timing.mode')"
        />
        <FormKit
            v-if="settings.timing.mode === 'fixed'"
            v-model="settings.timing.seconds"
            type="number"
            number="integer"
            name="timing_seconds"
            label="Seconds per headline"
            min="3"
            max="120"
            validation="required|between:3,120"
            :errors="err('timing.seconds')"
        />
        <div v-else class="news-headlines-settings__grid">
            <FormKit
                v-model="settings.timing.words_per_minute"
                type="number"
                number="integer"
                name="timing_wpm"
                label="Reading speed (words/min)"
                min="60"
                max="600"
                validation="required|between:60,600"
                :errors="err('timing.words_per_minute')"
            />
            <FormKit
                v-model="settings.timing.base_s"
                type="number"
                number="integer"
                name="timing_base"
                label="Extra seconds each"
                min="0"
                max="30"
                validation="required|between:0,30"
                :errors="err('timing.base_s')"
            />
            <FormKit
                v-model="settings.timing.min_s"
                type="number"
                number="integer"
                name="timing_min"
                label="Shortest (seconds)"
                min="1"
                max="120"
                validation="required|between:1,120"
                :errors="err('timing.min_s')"
            />
            <FormKit
                v-model="settings.timing.max_s"
                type="number"
                number="integer"
                name="timing_max"
                label="Longest (seconds)"
                min="1"
                max="120"
                validation="required|between:1,120"
                :errors="err('timing.max_s')"
            />
        </div>
        <FormKit
            v-model="settings.rotation"
            type="radio"
            name="rotation"
            label="Each time the slide comes up"
            :options="{ continue: 'Continue where it left off', restart: 'Start again from the newest' }"
            :errors="err('rotation')"
        />
    </FormFieldset>

    <FormFieldset legend="Look">
        <FormKit
            v-model="settings.slide_ms"
            type="number"
            number="integer"
            name="slide_ms"
            label="Transition between headlines (milliseconds)"
            min="0"
            max="5000"
            validation="required|between:0,5000"
            :errors="err('slide_ms')"
        />
        <FormKit v-model="settings.show_position" type="checkbox" name="show_position" label="Show the position, such as 3/5" />
        <FormKit v-model="settings.show_age" type="checkbox" name="show_age" label="Show how old each headline is" />
        <FormKit v-model="settings.timer_bar" type="checkbox" name="timer_bar" label="Show a timer bar" />
    </FormFieldset>
</template>

<style scoped>
.news-headlines-settings__empty {
    color: var(--color-text-muted);
    font-size: var(--font-size-sm);
}

.news-headlines-settings__grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: var(--spacing-md);
}

@media (min-width: 30rem) {
    .news-headlines-settings__grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
</style>
