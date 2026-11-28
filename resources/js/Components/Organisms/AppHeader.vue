<script lang="ts">
import logoUrl from '../../../images/brand/marquee-icon-simple-light.svg';
import logoDarkUrl from '../../../images/brand/marquee-icon-simple-transparent-white.svg';
import { Link } from '@inertiajs/vue3';
import { defineComponent } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';

interface NavItem {
    label: string;
    href: string;
    /** URL prefixes that count as being in this section. */
    match: string[];
}

/**
 * The signed-in header. On phones the navigation is a disclosure behind a Menu
 * button; from 48rem up it's a single row.
 */
export default defineComponent({
    name: 'AppHeader',
    components: { AppButton, Link },
    data() {
        return {
            logoUrl,
            logoDarkUrl,
            menuOpen: false,
            navItems: [
                { label: 'Screens', href: '/screens', match: ['/screens'] },
                { label: 'Playlists', href: '/playlists', match: ['/playlists'] },
                { label: 'Slides', href: '/slides', match: ['/slides'] },
                { label: 'Interruptions', href: '/interruptions', match: ['/interruptions'] },
                { label: 'News Sources', href: '/news-sources', match: ['/news-sources'] },
            ] as NavItem[],
        };
    },
    computed: {
        appName(): string {
            return this.$page.props.name;
        },
        userName(): string {
            return this.$page.props.auth.user?.name ?? '';
        },
    },
    watch: {
        '$page.url'(): void {
            this.menuOpen = false;
        },
    },
    methods: {
        isCurrent(item: NavItem): boolean {
            return item.match.some((prefix) => this.$page.url.startsWith(prefix));
        },
        logout(): void {
            this.$inertia.post('/logout');
        },
    },
});
</script>

<template>
    <header class="app-header">
        <div class="app-header__inner">
            <Link href="/screens" class="app-header__brand">
                <picture>
                    <source :srcset="logoDarkUrl" media="(prefers-color-scheme: dark)" />
                    <img :src="logoUrl" class="app-header__logo" alt="" width="32" height="32" />
                </picture>
                {{ appName }}
            </Link>

            <button
                type="button"
                class="app-header__menu-button"
                aria-controls="app-header-menu"
                :aria-expanded="menuOpen"
                @click="menuOpen = !menuOpen"
            >
                <span class="app-header__menu-icon" aria-hidden="true"></span>
                Menu
            </button>

            <div id="app-header-menu" class="app-header__menu" :class="{ 'app-header__menu--open': menuOpen }">
                <nav class="app-header__nav" aria-label="Main">
                    <ul class="app-header__links" role="list">
                        <li v-for="item in navItems" :key="item.href">
                            <Link
                                :href="item.href"
                                class="app-header__link"
                                :aria-current="isCurrent(item) ? 'page' : undefined"
                            >
                                {{ item.label }}
                            </Link>
                        </li>
                    </ul>
                </nav>

                <div class="app-header__account">
                    <Link
                        href="/recently-deleted"
                        class="app-header__link"
                        :aria-current="$page.url.startsWith('/recently-deleted') ? 'page' : undefined"
                    >
                        Recently deleted
                    </Link>
                    <Link
                        href="/settings/profile"
                        class="app-header__link"
                        :aria-current="$page.url.startsWith('/settings') ? 'page' : undefined"
                    >
                        {{ userName }}
                    </Link>
                    <AppButton variant="ghost" @click="logout">Log out</AppButton>
                </div>
            </div>
        </div>
    </header>
</template>

<style scoped>
.app-header {
    position: sticky;
    inset-block-start: 0;
    z-index: 10;
    border-block-end: var(--border-width) solid var(--color-border);
    background-color: color-mix(in oklch, var(--color-surface), transparent 8%);
    backdrop-filter: blur(8px);
}

.app-header__inner {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: var(--spacing-xs);
    max-inline-size: var(--layout-max-width);
    margin-inline: auto;
    padding: var(--spacing-xs) var(--spacing-gutter);
}

.app-header__brand {
    display: inline-flex;
    align-items: center;
    gap: var(--spacing-xs);
    min-block-size: var(--tap-target);
    font-weight: var(--font-weight-semibold);
    text-decoration: none;
}

.app-header__logo {
    display: block;
    inline-size: 2rem;
    block-size: 2rem;
}

.app-header__menu-button {
    display: inline-flex;
    align-items: center;
    gap: var(--spacing-xs);
    min-block-size: var(--tap-target);
    padding-inline: var(--spacing-sm);
    border: var(--border-width) solid var(--color-border-strong);
    border-radius: var(--border-radius);
    background: var(--color-surface);
    font-size: var(--font-size-sm);
    font-weight: var(--font-weight-medium);
    cursor: pointer;
}

/* Three-line icon drawn with borders. */
.app-header__menu-icon {
    inline-size: 1rem;
    block-size: 0.75rem;
    border-block: 2px solid currentColor;
    background: linear-gradient(currentColor, currentColor) center / 100% 2px no-repeat;
}

.app-header__menu {
    display: none;
    flex-basis: 100%;
    flex-direction: column;
    gap: var(--spacing-xs);
    padding-block: var(--spacing-xs);
}

.app-header__menu--open {
    display: flex;
}

.app-header__links {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-2xs);
}

.app-header__link {
    display: flex;
    align-items: center;
    min-block-size: var(--tap-target);
    padding-inline: var(--spacing-sm);
    border-radius: var(--border-radius);
    color: var(--color-text-muted);
    font-size: var(--font-size-sm);
    font-weight: var(--font-weight-medium);
    text-decoration: none;

    &:hover {
        background-color: var(--color-surface-sunken);
        color: var(--color-text);
    }

    &[aria-current='page'] {
        background-color: var(--color-accent-surface);
        color: var(--color-accent-text);
    }
}

.app-header__account {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: var(--spacing-xs);
    padding-block-start: var(--spacing-xs);
    border-block-start: var(--border-width) solid var(--color-border);
}

@media (min-width: 48rem) {
    .app-header__inner {
        flex-wrap: nowrap;
        gap: var(--spacing-lg);
    }

    .app-header__menu-button {
        display: none;
    }

    .app-header__menu {
        display: flex;
        flex: 1;
        flex-basis: auto;
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
        padding-block: 0;
    }

    .app-header__links {
        flex-direction: row;
    }

    .app-header__account {
        padding-block-start: 0;
        border-block-start: 0;
    }
}
</style>
