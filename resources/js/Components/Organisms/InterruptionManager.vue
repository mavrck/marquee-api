<script lang="ts">
import { useForm } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import ColorSwatch from '@/Components/Atoms/ColorSwatch.vue';
import AppDialog from '@/Components/Organisms/AppDialog.vue';
import ConfirmDialog from '@/Components/Organisms/ConfirmDialog.vue';
import type { InterruptionFormData, InterruptionSummary } from '@/Types/models';
import { errorsFor } from '@/Utils/forms';

const SOURCE_LABELS: Record<InterruptionSummary['source'], string> = {
    manual: 'Message',
    weather: 'Weather alert',
    calendar: 'Calendar',
};

/**
 * What's cutting into the screen's playlist right now, and sending a message to it.
 * Devices show an interruption straight away, then again every so often until it expires.
 */
export default defineComponent({
    name: 'InterruptionManager',
    components: { AppButton, AppDialog, ColorSwatch, ConfirmDialog },
    props: {
        screenId: {
            type: String,
            required: true,
        },
        interruptions: {
            type: Array as PropType<InterruptionSummary[]>,
            required: true,
        },
    },
    data() {
        return {
            sending: false,
            form: useForm<InterruptionFormData>(this.blankMessage()),
            clearing: null as InterruptionSummary | null,
            clearForm: useForm({}),
            repeatOptions: [
                { value: 120, label: 'Every 2 minutes' },
                { value: 300, label: 'Every 5 minutes' },
                { value: 600, label: 'Every 10 minutes' },
                { value: 900, label: 'Every 15 minutes' },
                { value: 1800, label: 'Every 30 minutes' },
                { value: 3600, label: 'Every hour' },
            ],
            expiryOptions: [
                { value: 15, label: '15 minutes' },
                { value: 30, label: '30 minutes' },
                { value: 60, label: '1 hour' },
                { value: 120, label: '2 hours' },
                { value: 240, label: '4 hours' },
                { value: 480, label: '8 hours' },
                { value: 1440, label: '1 day' },
                { value: 10080, label: '1 week' },
            ],
        };
    },
    methods: {
        errorsFor,
        blankMessage(): InterruptionFormData {
            return { title: '', message: '', color: '#FF3B30', duration_s: 20, repeat_every_s: 300, expires_in_minutes: 60 };
        },
        startSend(): void {
            this.form.defaults(this.blankMessage());
            this.form.reset();
            this.form.clearErrors();
            this.sending = true;
        },
        send(): void {
            this.form.post(`/screens/${this.screenId}/interruptions`, {
                preserveScroll: true,
                onSuccess: () => {
                    this.sending = false;
                },
            });
        },
        clear(): void {
            if (!this.clearing) {
                return;
            }

            this.clearForm.delete(`/screens/${this.screenId}/interruptions/${this.clearing.id}`, {
                preserveScroll: true,
                onSuccess: () => {
                    this.clearing = null;
                },
            });
        },
        sourceLabel(interruption: InterruptionSummary): string {
            return SOURCE_LABELS[interruption.source];
        },
        until(iso: string): string {
            return new Date(iso).toLocaleString(undefined, { weekday: 'short', hour: 'numeric', minute: '2-digit' });
        },
    },
});
</script>

<template>
    <div class="interruption-manager">
        <p v-if="interruptions.length === 0" class="interruption-manager__empty">Nothing is interrupting the playlist.</p>
        <ul v-else class="interruption-manager__list" role="list">
            <li v-for="interruption in interruptions" :key="interruption.id" class="interruption-manager__item">
                <ColorSwatch :color="interruption.color" />
                <div class="interruption-manager__info">
                    <p class="interruption-manager__title">{{ interruption.title }}</p>
                    <p v-if="interruption.message" class="interruption-manager__message">{{ interruption.message }}</p>
                    <p class="interruption-manager__meta">{{ sourceLabel(interruption) }} · until {{ until(interruption.expires_at) }}</p>
                </div>
                <AppButton variant="ghost" @click="clearing = interruption">Clear</AppButton>
            </li>
        </ul>

        <div>
            <AppButton variant="secondary" @click="startSend">Send a message</AppButton>
        </div>

        <AppDialog :open="sending" title="Send a message" @close="sending = false">
            <FormKit type="form" :actions="false" :incomplete-message="false" @submit="send">
                <FormKit
                    v-model="form.title"
                    type="text"
                    name="title"
                    label="Title"
                    maxlength="32"
                    help="Shown large, so keep it short."
                    validation="required|length:1,32"
                    :errors="errorsFor(form.errors, 'title')"
                />
                <FormKit
                    v-model="form.message"
                    type="textarea"
                    name="message"
                    label="Message"
                    maxlength="200"
                    help="Optional. Scrolls if it doesn't fit."
                    validation="length:0,200"
                    :errors="errorsFor(form.errors, 'message')"
                />
                <FormKit v-model="form.color" type="color" name="color" label="Color" :errors="errorsFor(form.errors, 'color')" />
                <div class="interruption-manager__timing">
                    <FormKit
                        v-model="form.duration_s"
                        type="number"
                        number="integer"
                        name="duration_s"
                        label="Seconds on screen"
                        min="5"
                        max="120"
                        validation="required|between:5,120"
                        :errors="errorsFor(form.errors, 'duration_s')"
                    />
                    <FormKit
                        v-model="form.repeat_every_s"
                        type="select"
                        name="repeat_every_s"
                        label="Show again"
                        :options="repeatOptions"
                        :errors="errorsFor(form.errors, 'repeat_every_s')"
                    />
                </div>
                <FormKit
                    v-model="form.expires_in_minutes"
                    type="select"
                    name="expires_in_minutes"
                    label="Stop after"
                    :options="expiryOptions"
                    :errors="errorsFor(form.errors, 'expires_in_minutes')"
                />
                <div class="interruption-manager__dialog-actions">
                    <AppButton variant="secondary" @click="sending = false">Cancel</AppButton>
                    <AppButton type="submit" :disabled="form.processing">Send</AppButton>
                </div>
            </FormKit>
        </AppDialog>

        <ConfirmDialog
            :open="clearing !== null"
            :title="`Clear ${clearing?.title ?? 'this'}?`"
            confirm-label="Clear"
            :processing="clearForm.processing"
            @confirm="clear"
            @close="clearing = null"
        >
            <p>Devices stop showing it the next time they check, within about 30 seconds.</p>
        </ConfirmDialog>
    </div>
</template>

<style scoped>
.interruption-manager {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-md);
}

.interruption-manager__empty {
    color: var(--color-text-muted);
    font-size: var(--font-size-sm);
}

.interruption-manager__list {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-xs);
}

.interruption-manager__item {
    display: flex;
    align-items: start;
    gap: var(--spacing-sm);
    padding: var(--spacing-sm);
    border: var(--border-width) solid var(--color-border);
    border-radius: var(--border-radius);
}

.interruption-manager__info {
    flex: 1;
    min-inline-size: 0;
}

.interruption-manager__title {
    font-weight: var(--font-weight-medium);
    overflow-wrap: anywhere;
}

.interruption-manager__message {
    font-size: var(--font-size-sm);
    overflow-wrap: anywhere;
}

.interruption-manager__meta {
    color: var(--color-text-muted);
    font-size: var(--font-size-xs);
}

.interruption-manager__timing {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: var(--spacing-md);
}

.interruption-manager__dialog-actions {
    display: flex;
    flex-wrap: wrap-reverse;
    justify-content: flex-end;
    gap: var(--spacing-xs);
}
</style>
