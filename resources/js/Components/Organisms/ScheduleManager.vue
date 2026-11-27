<script lang="ts">
import { useForm } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import AppDialog from '@/Components/Organisms/AppDialog.vue';
import ConfirmDialog from '@/Components/Organisms/ConfirmDialog.vue';
import type { PlaylistOption, ScheduleBlock, ScheduleBlockFormData } from '@/Types/models';
import { errorsFor } from '@/Utils/forms';

const DAY_NAMES = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
const EVERY_DAY = [1, 2, 3, 4, 5, 6, 7];
const WEEKDAYS = [1, 2, 3, 4, 5];
const WEEKEND = [6, 7];
const DEFAULT_DIM = 10;

/**
 * A screen's schedule: time blocks that show another playlist, set another brightness
 * (0 turns the panels off), or both. Outside every block the screen's own settings apply.
 */
export default defineComponent({
    name: 'ScheduleManager',
    components: { AppButton, AppDialog, ConfirmDialog },
    props: {
        screenId: {
            type: String,
            required: true,
        },
        blocks: {
            type: Array as PropType<ScheduleBlock[]>,
            required: true,
        },
        playlists: {
            type: Array as PropType<PlaylistOption[]>,
            required: true,
        },
    },
    data() {
        return {
            /** The block being edited; null while adding a new one. */
            editing: null as ScheduleBlock | null,
            dialogOpen: false,
            changeBrightness: true,
            /** The slider's value; only sent when changeBrightness is on. */
            brightness: DEFAULT_DIM,
            form: useForm<ScheduleBlockFormData>(this.blankBlock()),
            removing: null as ScheduleBlock | null,
            removeForm: useForm({}),
            dayOptions: DAY_NAMES.map((label, index) => ({ value: index + 1, label })),
        };
    },
    computed: {
        playlistOptions(): Array<{ value: string; label: string }> {
            return [
                { value: '', label: 'Keep the screen\'s playlist' },
                ...this.playlists.map((playlist) => ({ value: playlist.id, label: playlist.name })),
            ];
        },
        brightnessLabel(): string {
            return `Brightness: ${this.percent(Number(this.brightness))}`;
        },
    },
    methods: {
        errorsFor,
        blankBlock(): ScheduleBlockFormData {
            return { days: [...EVERY_DAY], starts_at: '22:00', ends_at: '06:30', playlist_id: '', brightness: DEFAULT_DIM };
        },
        startAdd(): void {
            this.editing = null;
            this.fill(this.blankBlock());
            this.dialogOpen = true;
        },
        startEdit(block: ScheduleBlock): void {
            this.editing = block;
            this.fill({
                days: [...block.days],
                starts_at: block.starts_at,
                ends_at: block.ends_at,
                playlist_id: block.playlist_id ?? '',
                brightness: block.brightness,
            });
            this.dialogOpen = true;
        },
        fill(values: ScheduleBlockFormData): void {
            this.form.defaults(values);
            this.form.reset();
            this.form.clearErrors();
            this.changeBrightness = values.brightness !== null;
            this.brightness = values.brightness ?? DEFAULT_DIM;
        },
        save(): void {
            const url = this.editing ? `/screens/${this.screenId}/schedule/${this.editing.id}` : `/screens/${this.screenId}/schedule`;
            const options = {
                preserveScroll: true,
                onSuccess: () => {
                    this.dialogOpen = false;
                },
            };

            this.form
                .transform((data) => ({ ...data, brightness: this.changeBrightness ? this.brightness : null }))
                [this.editing ? 'put' : 'post'](url, options);
        },
        remove(): void {
            if (!this.removing) {
                return;
            }

            this.removeForm.delete(`/screens/${this.screenId}/schedule/${this.removing.id}`, {
                preserveScroll: true,
                onSuccess: () => {
                    this.removing = null;
                },
            });
        },
        percent(brightness: number): string {
            return brightness === 0 ? 'off' : `${Math.round((brightness / 255) * 100)}%`;
        },
        sameDays(days: number[], set: number[]): boolean {
            return days.length === set.length && set.every((day) => days.includes(day));
        },
        describeDays(days: number[]): string {
            if (this.sameDays(days, EVERY_DAY)) {
                return 'Every day';
            }

            if (this.sameDays(days, WEEKDAYS)) {
                return 'Weekdays';
            }

            if (this.sameDays(days, WEEKEND)) {
                return 'Weekends';
            }

            return [...days].sort().map((day) => DAY_NAMES[day - 1]).join(', ');
        },
        describeTimes(block: Pick<ScheduleBlock, 'starts_at' | 'ends_at'>): string {
            const overnight = block.ends_at <= block.starts_at;

            return `${block.starts_at}–${block.ends_at}${overnight ? ' (next day)' : ''}`;
        },
        describeChanges(block: ScheduleBlock): string {
            const changes = [];

            if (block.playlist_id !== null) {
                const playlist = this.playlists.find((option) => option.id === block.playlist_id);
                changes.push(`Shows ${playlist?.name ?? 'a playlist'}`);
            }

            if (block.brightness !== null) {
                changes.push(block.brightness === 0 ? 'Panels off' : `Brightness ${this.percent(block.brightness)}`);
            }

            return changes.join(' · ');
        },
    },
});
</script>

<template>
    <div class="schedule-manager">
        <p v-if="blocks.length === 0" class="schedule-manager__empty">
            No time blocks. The screen shows its own playlist at its own brightness all the time.
        </p>
        <ul v-else class="schedule-manager__list" role="list">
            <li v-for="block in blocks" :key="block.id" class="schedule-manager__item">
                <div class="schedule-manager__info">
                    <p class="schedule-manager__when">
                        {{ describeDays(block.days) }} · {{ describeTimes(block) }}
                        <span v-if="block.active" class="schedule-manager__now">Now</span>
                    </p>
                    <p class="schedule-manager__what">{{ describeChanges(block) }}</p>
                </div>
                <div class="schedule-manager__actions">
                    <AppButton variant="ghost" @click="startEdit(block)">Edit</AppButton>
                    <AppButton variant="ghost" @click="removing = block">Remove</AppButton>
                </div>
            </li>
        </ul>

        <div>
            <AppButton variant="secondary" @click="startAdd">Add time block</AppButton>
        </div>

        <AppDialog :open="dialogOpen" :title="editing ? 'Edit time block' : 'Add time block'" @close="dialogOpen = false">
            <FormKit type="form" :actions="false" :incomplete-message="false" @submit="save">
                <FormKit
                    v-model="form.days"
                    type="checkbox"
                    name="days"
                    label="Days"
                    help="The days the block starts on."
                    :options="dayOptions"
                    options-class="schedule-manager__days"
                    validation="required|min:1"
                    :errors="errorsFor(form.errors, 'days', true)"
                />
                <div class="schedule-manager__times">
                    <FormKit
                        v-model="form.starts_at"
                        type="time"
                        name="starts_at"
                        label="Starts"
                        validation="required"
                        :errors="errorsFor(form.errors, 'starts_at')"
                    />
                    <FormKit
                        v-model="form.ends_at"
                        type="time"
                        name="ends_at"
                        label="Ends"
                        help="Earlier than the start means the next day."
                        validation="required"
                        :errors="errorsFor(form.errors, 'ends_at')"
                    />
                </div>
                <FormKit
                    v-model="form.playlist_id"
                    type="select"
                    name="playlist_id"
                    label="Playlist"
                    :options="playlistOptions"
                    :errors="errorsFor(form.errors, 'playlist_id')"
                />
                <FormKit v-model="changeBrightness" type="checkbox" name="change_brightness" label="Change the brightness" :ignore="true" />
                <FormKit
                    v-if="changeBrightness"
                    v-model="brightness"
                    type="range"
                    number="integer"
                    name="brightness"
                    :label="brightnessLabel"
                    min="0"
                    max="255"
                    help="All the way down turns the panels off."
                    :errors="errorsFor(form.errors, 'brightness')"
                />
                <div class="schedule-manager__dialog-actions">
                    <AppButton variant="secondary" @click="dialogOpen = false">Cancel</AppButton>
                    <AppButton type="submit" :disabled="form.processing">{{ editing ? 'Save' : 'Add block' }}</AppButton>
                </div>
            </FormKit>
        </AppDialog>

        <ConfirmDialog
            :open="removing !== null"
            title="Remove this time block?"
            confirm-label="Remove block"
            :processing="removeForm.processing"
            @confirm="remove"
            @close="removing = null"
        >
            <p>The screen goes back to its own playlist and brightness for those times.</p>
        </ConfirmDialog>
    </div>
</template>

<style scoped>
/* Laid out by the space this component gets, like the device list next to it. */
.schedule-manager {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-md);
    container-type: inline-size;
}

.schedule-manager__empty {
    color: var(--color-text-muted);
    font-size: var(--font-size-sm);
}

.schedule-manager__list {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-xs);
}

.schedule-manager__item {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-xs);
    padding: var(--spacing-sm);
    border: var(--border-width) solid var(--color-border);
    border-radius: var(--border-radius);
}

.schedule-manager__info {
    min-inline-size: 0;
}

.schedule-manager__when {
    font-weight: var(--font-weight-medium);
}

.schedule-manager__now {
    margin-inline-start: var(--spacing-2xs);
    padding: 0 var(--spacing-2xs);
    border-radius: var(--border-radius-pill);
    background: var(--color-accent-surface);
    font-size: var(--font-size-xs);
    font-weight: var(--font-weight-medium);
}

.schedule-manager__what {
    color: var(--color-text-muted);
    font-size: var(--font-size-sm);
}

.schedule-manager__actions {
    display: flex;
    flex-wrap: wrap;
    gap: var(--spacing-2xs);
    margin-inline-start: calc(-1 * var(--spacing-sm));
}

.schedule-manager__times {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: var(--spacing-md);
}

/* The day checkboxes sit in a row and wrap on narrow screens. */
:deep(.schedule-manager__days) {
    flex-direction: row;
    flex-wrap: wrap;
    column-gap: var(--spacing-md);
}

.schedule-manager__dialog-actions {
    display: flex;
    flex-wrap: wrap-reverse;
    justify-content: flex-end;
    gap: var(--spacing-xs);
}

@container (min-width: 36rem) {
    .schedule-manager__item {
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
    }

    .schedule-manager__actions {
        flex-shrink: 0;
        margin-inline-start: 0;
    }
}
</style>
