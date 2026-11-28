<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent } from 'vue';

export default defineComponent({
    name: 'TextLink',
    components: { Link },
    props: {
        href: {
            type: String,
            required: true,
        },
    },
});
</script>

<template>
    <Link :href="href" class="text-link">
        <slot />
    </Link>
</template>

<style scoped>
.text-link {
    color: var(--color-accent-text);
    font-size: var(--font-size-sm);
    text-decoration: underline;
    text-underline-offset: 0.2em;
}

.text-link:hover {
    text-decoration-thickness: 2px;
}
</style>
