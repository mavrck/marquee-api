<script lang="ts">
import { reset as resetFormKit } from '@formkit/vue';
import { router, useForm, useHttp } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import AppDialog from '@/Components/Organisms/AppDialog.vue';
import ConfirmDialog from '@/Components/Organisms/ConfirmDialog.vue';
import TokenDialog from '@/Components/Organisms/TokenDialog.vue';
import type { DeviceSummary, IssuedToken } from '@/Types/models';
import { errorsFor } from '@/Utils/forms';

/**
 * A screen's physical displays: add (shows the new token once), rename, rotate the
 * token, and remove. Tokens come back as JSON and are never stored in the session.
 */
export default defineComponent({
    name: 'DeviceManager',
    components: { AppButton, AppDialog, ConfirmDialog, TokenDialog },
    props: {
        screenId: {
            type: String,
            required: true,
        },
        screenName: {
            type: String,
            required: true,
        },
        devices: {
            type: Array as PropType<DeviceSummary[]>,
            required: true,
        },
    },
    data() {
        return {
            addFormId: `add-device-${this.screenId}`,
            addForm: useHttp<{ name: string }, IssuedToken>('post', `/screens/${this.screenId}/devices`, { name: '' }),
            issued: null as IssuedToken | null,
            renaming: null as DeviceSummary | null,
            renameForm: useForm({ name: '' }),
            rotating: null as DeviceSummary | null,
            rotateForm: useHttp<Record<string, never>, IssuedToken>('post', '', {}),
            removing: null as DeviceSummary | null,
            removeForm: useForm({}),
        };
    },
    methods: {
        errorsFor,
        issuedOn(iso: string | null): string {
            return iso ? `Token issued ${new Date(iso).toLocaleDateString(undefined, { dateStyle: 'medium' })}` : 'No token';
        },
        refresh(): void {
            router.reload({ only: ['devices'] });
        },
        async add(): Promise<void> {
            try {
                this.issued = await this.addForm.submit();
                // Ready for the next one. (A successful request makes the submitted
                // values the defaults, so reset() alone would keep the old name.) FormKit's
                // reset also clears its "submitted, so show errors" state.
                this.addForm.defaults({ name: '' });
                this.addForm.name = '';
                resetFormKit(this.addFormId);
                this.refresh();
            } catch {
                // Validation messages are on addForm.errors.
            }
        },
        startRename(device: DeviceSummary): void {
            this.renameForm.name = device.name;
            this.renameForm.clearErrors();
            this.renaming = device;
        },
        rename(): void {
            if (!this.renaming) {
                return;
            }

            this.renameForm.patch(`/screens/${this.screenId}/devices/${this.renaming.id}`, {
                preserveScroll: true,
                onSuccess: () => {
                    this.renaming = null;
                },
            });
        },
        async rotate(): Promise<void> {
            if (!this.rotating) {
                return;
            }

            try {
                this.issued = await this.rotateForm.post(`/screens/${this.screenId}/devices/${this.rotating.id}/token`);
                this.rotating = null;
                this.refresh();
            } catch {
                this.rotating = null;
            }
        },
        remove(): void {
            if (!this.removing) {
                return;
            }

            this.removeForm.delete(`/screens/${this.screenId}/devices/${this.removing.id}`, {
                preserveScroll: true,
                onSuccess: () => {
                    this.removing = null;
                },
            });
        },
    },
});
</script>

<template>
    <div class="device-manager">
        <p v-if="devices.length === 0" class="device-manager__empty">
            No devices yet. Add the Matrix Portal that shows {{ screenName }} to get its API token.
        </p>
        <ul v-else class="device-manager__list" role="list">
            <li v-for="device in devices" :key="device.id" class="device-manager__item">
                <div class="device-manager__info">
                    <p class="device-manager__name">{{ device.name }}</p>
                    <p class="device-manager__meta">
                        <code>{{ device.id }}</code> · {{ issuedOn(device.token_issued_at) }}
                    </p>
                </div>
                <div class="device-manager__actions">
                    <AppButton variant="ghost" @click="startRename(device)">Rename</AppButton>
                    <AppButton variant="ghost" @click="rotating = device">Rotate token</AppButton>
                    <AppButton variant="ghost" @click="removing = device">Remove</AppButton>
                </div>
            </li>
        </ul>

        <FormKit :id="addFormId" type="form" :actions="false" :incomplete-message="false" @submit="add">
            <div class="device-manager__add">
                <FormKit
                    v-model="addForm.name"
                    type="text"
                    name="name"
                    label="Add a device"
                    placeholder="Office wall"
                    help="A name for the physical display. You'll get its API token next."
                    validation="required|length:1,255"
                    :errors="errorsFor(addForm.errors, 'name')"
                />
                <AppButton type="submit" variant="secondary" :disabled="addForm.processing">Add device</AppButton>
            </div>
        </FormKit>

        <TokenDialog :issued="issued" @close="issued = null" />

        <AppDialog :open="renaming !== null" title="Rename device" @close="renaming = null">
            <FormKit type="form" :actions="false" :incomplete-message="false" @submit="rename">
                <FormKit
                    v-model="renameForm.name"
                    type="text"
                    name="device_name"
                    label="Name"
                    validation="required|length:1,255"
                    :errors="errorsFor(renameForm.errors, 'name')"
                />
                <div class="device-manager__dialog-actions">
                    <AppButton variant="secondary" @click="renaming = null">Cancel</AppButton>
                    <AppButton type="submit" :disabled="renameForm.processing">Save</AppButton>
                </div>
            </FormKit>
        </AppDialog>

        <ConfirmDialog
            :open="rotating !== null"
            :title="`Rotate ${rotating?.name ?? 'the'} token?`"
            confirm-label="Rotate token"
            :processing="rotateForm.processing"
            @confirm="rotate"
            @close="rotating = null"
        >
            <p>The current token stops working right away. The device needs the new one before it can show anything.</p>
        </ConfirmDialog>

        <ConfirmDialog
            :open="removing !== null"
            :title="`Remove ${removing?.name ?? 'device'}?`"
            confirm-label="Remove device"
            :processing="removeForm.processing"
            @confirm="remove"
            @close="removing = null"
        >
            <p>Its token stops working right away. This can't be undone.</p>
        </ConfirmDialog>
    </div>
</template>

<style scoped>
/*
 * Laid out by the space this component gets (a container query), not the window:
 * on the screen page it sits in a narrow column even on wide screens.
 */
.device-manager {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-md);
    container-type: inline-size;
}

.device-manager__empty {
    color: var(--color-text-muted);
    font-size: var(--font-size-sm);
}

.device-manager__list {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-xs);
}

.device-manager__item {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-xs);
    padding: var(--spacing-sm);
    border: var(--border-width) solid var(--color-border);
    border-radius: var(--border-radius);
}

.device-manager__info {
    min-inline-size: 0;
}

.device-manager__name {
    font-weight: var(--font-weight-medium);
    overflow-wrap: anywhere;
}

.device-manager__meta {
    color: var(--color-text-muted);
    font-size: var(--font-size-xs);
}

.device-manager__actions {
    display: flex;
    flex-wrap: wrap;
    gap: var(--spacing-2xs);
    margin-inline-start: calc(-1 * var(--spacing-sm));
}

.device-manager__add {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-xs);
}

.device-manager__dialog-actions {
    display: flex;
    flex-wrap: wrap-reverse;
    justify-content: flex-end;
    gap: var(--spacing-xs);
}

@container (min-width: 36rem) {
    .device-manager__item {
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
    }

    .device-manager__actions {
        flex-shrink: 0;
        margin-inline-start: 0;
    }

    .device-manager__add {
        flex-direction: row;
        align-items: start;

        & :deep(.formkit-outer) {
            flex: 1;
        }

        & > :last-child {
            margin-block-start: 1.6rem;
        }
    }
}
</style>
