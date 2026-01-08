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
    <div class="glass-card">
        <div class="card-header">
            <h2 class="card-title">Update Password</h2>
            <p class="card-subtitle">Ensure your account is using a long, random password to stay secure.</p>
        </div>

        <a-form layout="vertical" @submit.prevent="updatePassword" class="mt-4">

            <!-- Current Password -->
            <a-form-item label="Current Password" :validate-status="form.errors.current_password ? 'error' : ''"
                :help="form.errors.current_password">
                <a-input-password ref="currentPasswordInput" v-model:value="form.current_password"
                    placeholder="••••••••" class="custom-input" size="large" />
            </a-form-item>

            <!-- New Password -->
            <a-form-item label="New Password" :validate-status="form.errors.password ? 'error' : ''"
                :help="form.errors.password">
                <a-input-password ref="passwordInput" v-model:value="form.password" placeholder="••••••••"
                    class="custom-input" size="large" />
            </a-form-item>

            <!-- Confirm Password -->
            <a-form-item label="Confirm Password" :validate-status="form.errors.password_confirmation ? 'error' : ''"
                :help="form.errors.password_confirmation">
                <a-input-password v-model:value="form.password_confirmation" placeholder="••••••••" class="custom-input"
                    size="large" />
            </a-form-item>

            <!-- Submit Button -->
            <div class="flex items-center gap-4">
                <a-button type="primary" html-type="submit" :loading="form.processing" size="large" class="submit-btn">
                    Update Password
                </a-button>

                <transition name="fade">
                    <span v-if="form.recentlySuccessful" class="text-sm text-gray-500">Saved.</span>
                </transition>
            </div>

        </a-form>
    </div>
</template>

<style scoped>

    /* Reuse the same glass-card styles for consistency */
    .glass-card {
        backdrop-filter: blur(12px);
        border-radius: 16px;
        padding: 32px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        border: 1px solid rgba(255, 255, 255, 0.4);
        margin-bottom: 24px;
    }

    .card-title {
        font-size: 20px;
        font-weight: 700;
        color: #1f1f1f;
        margin-bottom: 4px;
    }

    .card-subtitle {
        font-size: 14px;
        margin-bottom: 20px;
    }

    :deep(.ant-input-affix-wrapper) {
        border-radius: 8px;

        padding-top: 8px;
        padding-bottom: 8px;
    }

    :deep(.ant-input-affix-wrapper:focus),
    :deep(.ant-input-affix-wrapper-focused) {
        border-color: #1677ff;
    }

    .submit-btn {
        border-radius: 8px;
        font-weight: 600;
    }

    .fade-enter-active,
    .fade-leave-active {
        transition: opacity 0.5s ease;
    }

    .fade-enter-from,
    .fade-leave-to {
        opacity: 0;
    }
</style>