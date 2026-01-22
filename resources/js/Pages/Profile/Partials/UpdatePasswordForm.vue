<script setup>
    import { ref } from 'vue';
    import { useForm } from '@inertiajs/vue3';
    import { message } from 'ant-design-vue';

    const passwordInput = ref(null);
    const currentPasswordInput = ref(null);

    const form = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const updatePassword = () => {
        form.put(route('password.update'), {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                message.success('Password updated successfully');
            },
            onError: () => {
                if (form.errors.password) {
                    form.reset('password', 'password_confirmation');
                    passwordInput.value.focus();
                }
                if (form.errors.current_password) {
                    form.reset('current_password');
                    currentPasswordInput.value.focus();
                }
            },
        });
    };
</script>

<template>
        <div class="card-header">
       <a-typography-title :level="3">
            Update Password
        </a-typography-title>

        <a-typography-text type="secondary">
            Ensure your account is using a long, random password to stay secure.
        </a-typography-text>
        </div>


        <a-form layout="vertical" @submit.prevent="updatePassword" class="mt-4">

            <!-- Current Password -->
            <a-form-item label="Current Password" :validate-status="form.errors.current_password ? 'error' : ''"
                :help="form.errors.current_password">
                <a-input-password ref="currentPasswordInput" v-model:value="form.current_password"
placeholder="••••••••"
                size="large" />
            </a-form-item>

            <!-- New Password -->
            <a-form-item label="New Password" :validate-status="form.errors.password ? 'error' : ''"
                :help="form.errors.password">
                <a-input-password ref="passwordInput" v-model:value="form.password" placeholder="••••••••"
size="large" />
            </a-form-item>

            <!-- Confirm Password -->
            <a-form-item label="Confirm Password" :validate-status="form.errors.password_confirmation ? 'error' : ''"
                :help="form.errors.password_confirmation">
           <a-input-password v-model:value="form.password_confirmation" placeholder="••••••••"
                    size="large" />
            </a-form-item>

            <!-- Submit Button -->
            <div class="flex items-center gap-4">
           <a-button type="primary" html-type="submit" :loading="form.processing" size="large">
                    Update Password
                </a-button>

                <transition name="fade">
                    <span v-if="form.recentlySuccessful" class="text-sm text-gray-500">Saved.</span>
                </transition>
            </div>

  </a-form>
</template>

<style scoped>

  /* Reuse the same glass-card styles for consistency */




    .fade-enter-active,
    .fade-leave-active {
        transition: opacity 0.5s ease;
    }

    .fade-enter-from,
    .fade-leave-to {
        opacity: 0;
    }
</style>