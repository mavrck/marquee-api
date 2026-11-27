<script lang="ts">
import { reset as resetFormKit } from '@formkit/vue';
import { Head, useForm } from '@inertiajs/vue3';
import { defineComponent } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import StatusMessage from '@/Components/Atoms/StatusMessage.vue';
import TextLink from '@/Components/Atoms/TextLink.vue';
import { errorsFor } from '@/Utils/forms';

export default defineComponent({
    name: 'LoginPage',
    components: { AppButton, Head, StatusMessage, TextLink },
    props: {
        canResetPassword: {
            type: Boolean,
            default: false,
        },
    },
    data() {
        return {
            form: useForm({
                email: '',
                password: '',
                remember: false,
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
            this.form.post('/login', {
                onFinish: () => this.form.reset('password'),
                // Clear the emptied field's "submitted, so show errors" state too, or it
                // says "Password is required" next to the server's message.
                onError: () => resetFormKit('login-password'),
            });
        },
    },
});
</script>

<template>
    <Head title="Log in" />

    <h1 class="login-page__title">Log in</h1>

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
        <FormKit
            id="login-password"
            v-model="form.password"
            type="password"
            name="password"
            label="Password"
            autocomplete="current-password"
            validation="required"
            :errors="err('password')"
        />

        <div class="login-page__options">
            <FormKit v-model="form.remember" type="checkbox" name="remember" label="Remember me" />
            <TextLink v-if="canResetPassword" href="/forgot-password">Forgot your password?</TextLink>
        </div>

        <AppButton type="submit" block :disabled="form.processing">Log in</AppButton>
    </FormKit>
</template>

<style scoped>
.login-page__title {
    font-size: var(--font-size-xl);
    font-weight: var(--font-weight-semibold);
}

.login-page__options {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: var(--spacing-sm);
}
</style>
