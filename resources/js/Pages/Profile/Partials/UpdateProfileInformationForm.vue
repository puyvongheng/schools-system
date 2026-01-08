<script setup>
    import { ref } from 'vue';
    import { useForm, usePage, Link } from '@inertiajs/vue3';
    import { message } from 'ant-design-vue';

    defineProps({
        mustVerifyEmail: Boolean,
        status: String,
    });

    const user = usePage().props.auth.user;

    const form = useForm({
        name: user.name,
        email: user.email,
    });

    const submit = () => {
        form.patch(route('profile.update'), {
            onSuccess: () => {
                message.success('Profile updated successfully!');
            }
        });
    };
</script>

<template>
    <div class="glass-card">
        <div class="card-header">
            <h2 class="card-title">Profile Information</h2>
            <p class="card-subtitle">Update your account's profile information and email address.</p>
        </div>

        <a-form layout="vertical" @submit.prevent="submit" class="mt-4">

            <!-- Name -->
            <a-form-item label="Name" :validate-status="form.errors.name ? 'error' : ''" :help="form.errors.name">
                <a-input v-model:value="form.name" class="custom-input" size="large" />
            </a-form-item>

            <!-- Email -->
            <a-form-item label="Email" :validate-status="form.errors.email ? 'error' : ''" :help="form.errors.email">
                <a-input v-model:value="form.email" type="email" class="custom-input" size="large" />
            </a-form-item>

            <!-- Verification Alert -->
            <div v-if="mustVerifyEmail && !user.email_verified_at"
                class="mb-6 p-4 bg-orange-50 rounded-lg border border-orange-100">
                <p class="text-orange-700 text-sm mb-2">
                    Your email address is unverified.
                </p>
                <Link :href="route('verification.send')" method="post" as="button"
                    class="text-sm font-bold text-orange-600 hover:text-orange-800 underline">
                    Click here to re-send the verification email.
                </Link>
                <div v-if="status === 'verification-link-sent'" class="mt-2 text-green-600 text-sm font-medium">
                    A new verification link has been sent to your email address.
                </div>
            </div>

            <!-- Action -->
            <div class="flex items-center gap-4">
                <a-button type="primary" html-type="submit" :loading="form.processing" size="large" class="submit-btn">
                    Save Changes
                </a-button>

                <transition name="fade">
                    <span v-if="form.recentlySuccessful" class="text-sm text-gray-500">Saved.</span>
                </transition>
            </div>
        </a-form>
    </div>
</template>

<style scoped>

    /* Glass Card Style */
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
        color: #666;
        margin-bottom: 20px;
    }

    /* Custom Input */
    :deep(.ant-input) {
        border-radius: 8px;

    }

    :deep(.ant-input:focus) {
        background-color: #fff;
        border-color: #1677ff;
    }

    /* Button */
    .submit-btn {
        border-radius: 8px;
        font-weight: 600;
        padding-left: 24px;
        padding-right: 24px;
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