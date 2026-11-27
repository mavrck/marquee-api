<script lang="ts">
import { defineComponent, type PropType } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import AppDialog from '@/Components/Organisms/AppDialog.vue';
import type { IssuedToken } from '@/Types/models';

/** Shows a device's new API token once, with a Copy button. */
export default defineComponent({
    name: 'TokenDialog',
    components: { AppButton, AppDialog },
    props: {
        issued: {
            type: Object as PropType<IssuedToken | null>,
            default: null,
        },
    },
    emits: {
        close: () => true,
    },
    data() {
        return {
            copied: false,
        };
    },
    watch: {
        issued(): void {
            this.copied = false;
        },
    },
    methods: {
        async copy(): Promise<void> {
            if (!this.issued) {
                return;
            }

            try {
                await navigator.clipboard.writeText(this.issued.token);
                this.copied = true;
            } catch {
                // Clipboard access can be refused (e.g. plain http on another host):
                // select the text so it can be copied by hand.
                (this.$refs.token as HTMLInputElement).select();
            }
        },
    },
});
</script>

<template>
    <AppDialog :open="issued !== null" :title="`API token for ${issued?.device.name ?? 'device'}`" @close="$emit('close')">
        <div v-if="issued" class="token-dialog">
            <p>
                Put this token in the device's <code>secrets.h</code>. It's shown only now: if it's lost,
                rotate the token to get a new one.
            </p>
            <label class="token-dialog__label" for="issued-token">Token</label>
            <input
                id="issued-token"
                ref="token"
                class="token-dialog__token"
                :value="issued.token"
                readonly
                spellcheck="false"
                @focus="($event.target as HTMLInputElement).select()"
            />
            <p class="token-dialog__status" role="status">{{ copied ? 'Copied to the clipboard.' : '' }}</p>
        </div>
        <template #actions>
            <AppButton variant="secondary" @click="copy">{{ copied ? 'Copied' : 'Copy token' }}</AppButton>
            <AppButton @click="$emit('close')">Done</AppButton>
        </template>
    </AppDialog>
</template>

<style scoped>
.token-dialog {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-xs);
}

.token-dialog__label {
    margin-block-start: var(--spacing-xs);
    color: var(--color-text);
    font-weight: var(--font-weight-medium);
}

.token-dialog__token {
    inline-size: 100%;
    min-block-size: var(--tap-target);
    padding-inline: var(--spacing-sm);
    border: var(--border-width) solid var(--color-border-strong);
    border-radius: var(--border-radius);
    background-color: var(--color-surface-sunken);
    color: var(--color-text);
    font-family: var(--font-family-mono);
    font-size: var(--font-size-sm);
}

.token-dialog__status {
    min-block-size: 1.25em;
    color: var(--color-success);
}
</style>
