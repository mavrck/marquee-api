<script lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { defineComponent } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import StatusMessage from '@/Components/Atoms/StatusMessage.vue';
import TextLink from '@/Components/Atoms/TextLink.vue';
import { errorsFor } from '@/Utils/forms';

export default defineComponent({
    name: 'ForgotPasswordPage',
    components: { AppButton, Head, StatusMessage, TextLink },
    data() {
        return {
            form: useForm({
                email: '',
            }),
        };
    },
    computed: {
        status(): string | null {
            return this.$page.props.flash.status;
        },
    },
    methods: {
        err(key: string): string[] {
            return errorsFor(this.form.errors, key);
        },
        submit(): void {
            this.form.post('/forgot-password');
        },
    },
});
</script>

<template>
    <Head title="Forgot password" />

    <div class="forgot-password-page__intro">
        <h1 class="forgot-password-page__title">Forgot your password?</h1>
        <p class="forgot-password-page__text">Enter your email and we'll send you a link to choose a new one.</p>
    </div>

    <StatusMessage v-if="status">{{ status }}</StatusMessage>

    <FormKit type="form" :actions="false" :incomplete-message="false" @submit="submit">
        <FormKit
            v-model="form.email"
            type="email"
            name="email"
            label="Email"
            autocomplete="username"
            autofocus
            validation="required|email"
            :errors="err('email')"
        />

        <AppButton type="submit" block :disabled="form.processing">Email reset link</AppButton>
    </FormKit>

    <TextLink href="/login">Back to log in</TextLink>
</template>

<style scoped>
.forgot-password-page__intro {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-xs);
}

.forgot-password-page__title {
    font-size: var(--font-size-xl);
    font-weight: var(--font-weight-semibold);
}

.forgot-password-page__text {
    color: var(--color-text-muted);
    font-size: var(--font-size-sm);
}
</style>
