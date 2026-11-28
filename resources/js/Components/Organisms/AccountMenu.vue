<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent } from 'vue';

/**
 * The account dropdown at the right of the header. A disclosure (button plus
 * panel), not an ARIA menu: the items are ordinary links and one button.
 * Closes on outside click, Escape and navigation.
 */
export default defineComponent({
    name: 'AccountMenu',
    components: { Link },
    data() {
        return { open: false };
    },
    computed: {
        userName(): string {
            return this.$page.props.auth.user?.name ?? '';
        },
        userEmail(): string {
            return this.$page.props.auth.user?.email ?? '';
        },
        initials(): string {
            const parts = this.userName.trim().split(/\s+/).filter(Boolean);
            const letters = parts.length > 1 ? parts[0][0] + parts[parts.length - 1][0] : (parts[0] ?? '?').slice(0, 2);

            return letters.toUpperCase();
        },
    },
    watch: {
        '$page.url'(): void {
            this.open = false;
        },
        open(isOpen: boolean): void {
            if (isOpen) {
                document.addEventListener('pointerdown', this.closeIfOutside);
            } else {
                document.removeEventListener('pointerdown', this.closeIfOutside);
            }
        },
    },
    beforeUnmount(): void {
        document.removeEventListener('pointerdown', this.closeIfOutside);
    },
    methods: {
        isCurrent(prefix: string): 'page' | undefined {
            return this.$page.url.startsWith(prefix) ? 'page' : undefined;
        },
        closeIfOutside(event: PointerEvent): void {
            if (!(this.$el as HTMLElement).contains(event.target as Node)) {
                this.open = false;
            }
        },
        closeAndFocus(): void {
            if (this.open) {
                this.open = false;
                (this.$refs.trigger as HTMLButtonElement).focus();
            }
        },
        logout(): void {
            this.$inertia.post('/logout');
        },
    },
});
</script>

<template>
    <div class="account-menu" @keydown.escape="closeAndFocus">
        <button
            ref="trigger"
            type="button"
            class="account-menu__trigger"
            aria-controls="account-menu-panel"
            :aria-expanded="open"
            @click="open = !open"
        >
            <span class="account-menu__avatar" aria-hidden="true">{{ initials }}</span>
            <span class="account-menu__name">{{ userName }}</span>
            <span class="visually-hidden">account menu</span>
            <span class="account-menu__chevron" aria-hidden="true"></span>
        </button>

        <div v-show="open" id="account-menu-panel" class="account-menu__panel">
            <div class="account-menu__who">
                <strong class="account-menu__who-name">{{ userName }}</strong>
                <span class="account-menu__who-email">{{ userEmail }}</span>
            </div>
            <ul class="account-menu__items" role="list">
                <li>
                    <Link href="/settings/profile" class="account-menu__item" :aria-current="isCurrent('/settings')">
                        Account settings
                    </Link>
                </li>
                <li>
                    <Link href="/recently-deleted" class="account-menu__item" :aria-current="isCurrent('/recently-deleted')">
                        Recently deleted
                    </Link>
                </li>
                <li>
                    <a href="/docs" class="account-menu__item">API reference</a>
                </li>
            </ul>
            <div class="account-menu__footer">
                <button type="button" class="account-menu__item" @click="logout">Log out</button>
            </div>
        </div>
    </div>
</template>

<style scoped>
.account-menu {
    position: relative;
}

.account-menu__trigger {
    display: inline-flex;
    align-items: center;
    gap: var(--spacing-xs);
    min-block-size: var(--tap-target);
    padding-inline: var(--spacing-2xs) var(--spacing-xs);
    border: var(--border-width) solid transparent;
    border-radius: var(--border-radius);
    background: none;
    color: var(--color-text-muted);
    font-size: var(--font-size-sm);
    font-weight: var(--font-weight-medium);
    cursor: pointer;

    &:hover,
    &[aria-expanded='true'] {
        background-color: var(--color-surface-sunken);
        color: var(--color-text);
    }
}

.account-menu__avatar {
    display: grid;
    place-items: center;
    inline-size: 2rem;
    block-size: 2rem;
    border-radius: 50%;
    background-color: var(--color-accent-surface);
    color: var(--color-accent-text);
    font-size: var(--font-size-xs);
    font-weight: var(--font-weight-semibold);
}

/* Phones show just the avatar; the name is in the panel. */
.account-menu__name {
    display: none;
}

.account-menu__chevron {
    inline-size: 0.5rem;
    block-size: 0.5rem;
    margin-block-start: -0.25rem;
    border-block-end: 2px solid currentColor;
    border-inline-end: 2px solid currentColor;
    transform: rotate(45deg);
    transition: transform 150ms ease;

    [aria-expanded='true'] > & {
        margin-block-start: 0.25rem;
        transform: rotate(-135deg);
    }
}

.account-menu__panel {
    position: absolute;
    inset-block-start: calc(100% + var(--spacing-2xs));
    inset-inline-end: 0;
    z-index: 20;
    min-inline-size: 15rem;
    max-inline-size: calc(100vw - 2 * var(--spacing-gutter));
    padding: var(--spacing-2xs);
    border: var(--border-width) solid var(--color-border);
    border-radius: var(--border-radius);
    background-color: var(--color-surface);
    box-shadow: var(--shadow-md);
}

.account-menu__who {
    display: flex;
    flex-direction: column;
    padding: var(--spacing-xs) var(--spacing-sm);
    margin-block-end: var(--spacing-2xs);
    border-block-end: var(--border-width) solid var(--color-border);
}

.account-menu__who-name {
    font-size: var(--font-size-sm);
    font-weight: var(--font-weight-semibold);
}

.account-menu__who-email {
    overflow: hidden;
    color: var(--color-text-muted);
    font-size: var(--font-size-xs);
    text-overflow: ellipsis;
    white-space: nowrap;
}

.account-menu__footer {
    padding-block-start: var(--spacing-2xs);
    margin-block-start: var(--spacing-2xs);
    border-block-start: var(--border-width) solid var(--color-border);
}

.account-menu__item {
    display: flex;
    align-items: center;
    inline-size: 100%;
    min-block-size: var(--tap-target);
    padding-inline: var(--spacing-sm);
    border: 0;
    border-radius: var(--border-radius);
    background: none;
    color: var(--color-text);
    font: inherit;
    font-size: var(--font-size-sm);
    text-align: start;
    text-decoration: none;
    cursor: pointer;

    &:hover {
        background-color: var(--color-surface-sunken);
    }

    &[aria-current='page'] {
        background-color: var(--color-accent-surface);
        color: var(--color-accent-text);
    }
}

@media (min-width: 48rem) {
    .account-menu__name {
        display: inline;
    }
}
</style>
