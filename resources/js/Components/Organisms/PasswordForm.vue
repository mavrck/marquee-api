<script lang="ts">
import { reset as resetFormKit } from '@formkit/vue';
import { useForm } from '@inertiajs/vue3';
import { defineComponent } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import { errorsFor } from '@/Utils/forms';

const FORM_ID = 'password-form';

/** Change the password. Other signed-in sessions are signed out afterwards. */
export default defineComponent({
    name: 'PasswordForm',
    components: { AppButton },
    data() {
        return {
            formId: FORM_ID,
            form: useForm({
                current_password: '',
                password: '',
                password_confirmation: '',
            }),
        };
    },
    methods: {
        err(key: string): string[] {
            return errorsFor(this.form.errors, key);
        },
        submit(): void {
            this.form.put('/user/password', {
                errorBag: 'updatePassword',
                preserveScroll: true,
                onSuccess: () => {
                    this.form.reset();
                    // Also clears FormKit's "submitted, so show errors" state on the now-empty fields.
                    resetFormKit(this.formId);
                },
                onError: () => {
                    if (this.form.errors.current_password) {
                        this.form.reset('current_password');
                        resetFormKit(`${this.formId}-current`);
                    }

                    this.form.reset('password', 'password_confirmation');
                    resetFormKit(`${this.formId}-new`);
                    resetFormKit(`${this.formId}-confirmation`);
                },
            });
        },
    },
});
</script>

<template>
    <FormKit :id="formId" type="form" :actions="false" :incomplete-message="false" @submit="submit">
        <FormKit
            :id="`${formId}-current`"
            v-model="form.current_password"
            type="password"
            name="current_password"
            label="Current password"
            autocomplete="current-password"
            validation="required"
            :errors="err('current_password')"
        />
        <FormKit
            :id="`${formId}-new`"
            v-model="form.password"
            type="password"
            name="password"
            label="New password"
            autocomplete="new-password"
            validation="required"
            :errors="err('password')"
        />
        <FormKit
            :id="`${formId}-confirmation`"
            v-model="form.password_confirmation"
            type="password"
            name="password_confirmation"
            label="Confirm new password"
            autocomplete="new-password"
            validation="required|confirm:password"
            validation-label="Confirmation"
            :errors="err('password_confirmation')"
        />

        <div class="password-form__actions">
            <AppButton type="submit" :disabled="form.processing">Update password</AppButton>
            <p v-if="form.recentlySuccessful" class="password-form__saved" role="status">
                Password updated. Other sessions have been signed out.
            </p>
        </div>
    </FormKit>
</template>

<style scoped>
.password-form__actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--spacing-sm);
}

.password-form__saved {
    color: var(--color-success);
    font-size: var(--font-size-sm);
}
</style>
