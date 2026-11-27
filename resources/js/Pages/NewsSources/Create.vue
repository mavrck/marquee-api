<script lang="ts">
import { Head, useForm, useHttp } from '@inertiajs/vue3';
import { defineComponent } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import ButtonLink from '@/Components/Atoms/ButtonLink.vue';
import PageHeader from '@/Components/Molecules/PageHeader.vue';
import FeedPreview from '@/Components/Organisms/FeedPreview.vue';
import type { FeedLookupResult } from '@/Types/models';

/**
 * Adding a feed is two steps: look the URL up (the server fetches it, finds the feed,
 * and returns a preview), then name it and pick its color.
 */
export default defineComponent({
    name: 'NewsSourcesCreatePage',
    components: { AppButton, ButtonLink, FeedPreview, Head, PageHeader },
    props: {
        defaultAccentColor: {
            type: String,
            required: true,
        },
    },
    data() {
        return {
            lookup: useHttp<{ url: string }, FeedLookupResult>('post', '/news-sources/lookup', { url: '' }),
            feed: null as FeedLookupResult | null,
            form: useForm({
                feed_url: '',
                name: '',
                accent_color: this.defaultAccentColor,
            }),
        };
    },
    watch: {
        'lookup.url'(): void {
            // A different URL needs looking up again before it can be saved.
            this.feed = null;
        },
    },
    methods: {
        errors(message: string | undefined): string[] {
            return message ? [message] : [];
        },
        async lookUp(): Promise<void> {
            const url = this.lookup.url.trim();

            // Accept "example.com/feed" without a scheme.
            this.lookup.url = /^[a-z][a-z0-9+.-]*:\/\//i.test(url) ? url : `https://${url}`;

            try {
                const feed = await this.lookup.submit();

                this.feed = feed;
                this.form.feed_url = feed.feed_url;
                this.form.name = feed.title ?? '';
                this.form.clearErrors();
            } catch {
                // Validation messages are already on lookup.errors.
            }
        },
        save(): void {
            this.form.post('/news-sources');
        },
    },
});
</script>

<template>
    <Head title="Add News Source" />

    <PageHeader title="Add News Source" description="Paste a feed's URL, or a site's homepage and Marquee will look for its feed." />

    <div class="news-source-create-page">
        <FormKit type="form" :actions="false" :incomplete-message="false" @submit="lookUp">
            <FormKit
                v-model="lookup.url"
                type="text"
                name="url"
                label="Feed or website URL"
                inputmode="url"
                autocomplete="url"
                placeholder="https://example.com/feed"
                validation="required"
                :errors="errors(lookup.errors.url)"
            />
            <div class="news-source-create-page__actions">
                <AppButton type="submit" :variant="feed ? 'secondary' : 'primary'" :disabled="lookup.processing">
                    {{ lookup.processing ? 'Looking up…' : 'Look up feed' }}
                </AppButton>
            </div>
        </FormKit>

        <template v-if="feed">
            <FeedPreview :feed="feed" />

            <FormKit type="form" :actions="false" :incomplete-message="false" @submit="save">
                <FormKit
                    v-model="form.name"
                    type="text"
                    name="name"
                    label="Name"
                    help="Shown in the web UI. Defaults to the feed's title."
                    validation="required|length:1,255"
                    :errors="errors(form.errors.name)"
                />
                <FormKit
                    v-model="form.accent_color"
                    type="color"
                    name="accent_color"
                    label="Accent color"
                    help="Used for this source's timer bar and labels on the display."
                    :errors="errors(form.errors.accent_color)"
                />
                <p v-if="form.errors.feed_url" class="news-source-create-page__error" role="alert">
                    {{ form.errors.feed_url }}
                </p>
                <div class="news-source-create-page__actions">
                    <AppButton type="submit" :disabled="form.processing">Save News Source</AppButton>
                    <ButtonLink href="/news-sources" variant="secondary">Cancel</ButtonLink>
                </div>
            </FormKit>
        </template>
    </div>
</template>

<style scoped>
.news-source-create-page {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-lg);
    max-inline-size: var(--layout-form-width);
}

.news-source-create-page__actions {
    display: flex;
    flex-wrap: wrap;
    gap: var(--spacing-xs);
}

.news-source-create-page__error {
    color: var(--color-error);
    font-size: var(--font-size-sm);
}
</style>
