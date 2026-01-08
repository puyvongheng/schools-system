<script setup lang="ts">
    import { useForm } from '@inertiajs/vue3';
    import { useI18n } from 'vue-i18n';
    import { Head, Link } from '@inertiajs/vue3';
    import { Alert, theme } from 'ant-design-vue';

    // Ant Design tokens (Optional usage for dynamic JS styles)
    const { useToken } = theme;
    const { token } = useToken();

    const { t } = useI18n();

    const form = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    const submit = () => {
        form.post(route('register'), {
            onFinish: () => form.reset('password', 'password_confirmation'),
        });
    };
</script>

<template>
    <div class="register-container">

        <Head :title="t('register')" />

        <div class="register-card-wrapper">
            <div class="register-card">

                <!-- Header / Logo -->
                <div class="header-section">
                    <div class="logo-placeholder">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"
                            class="app-logo">
                            <path
                                d="M12 2L2 7l10 5 10-5-10-5zm0 9l2.5-1.25L12 8.5l-2.5 1.25L12 11zm0 2.5l-5-2.5-5 2.5L12 22l10-8.5-5-2.5-5 2.5z" />
                        </svg>
                    </div>
                    <h1 class="register-title">{{ t('create_account') || 'Create Account' }}</h1>
                    <p class="register-subtitle">{{ t('register_subtitle') || 'Join us today!' }}</p>
                </div>

                <!-- Global Error Message -->
                <Alert v-if="form.errors.name && form.errors.name.includes('generic')" type="error"
                    :message="form.errors.name" class="mb-4 rounded-alert" show-icon />

                <a-form layout="vertical" @submit.prevent="submit" class="custom-form">

                    <!-- Name -->
                    <a-form-item :validate-status="form.errors.name ? 'error' : ''" :help="form.errors.name">
                        <template #label><span class="input-label">{{ t('name') }}</span></template>
                        <a-input v-model:value="form.name" size="large" placeholder="John Doe" class="custom-input"
                            autofocus />
                    </a-form-item>

                    <!-- Email -->
                    <a-form-item :validate-status="form.errors.email ? 'error' : ''" :help="form.errors.email">
                        <template #label><span class="input-label">{{ t('email') }}</span></template>
                        <a-input v-model:value="form.email" type="email" size="large" placeholder="example@email.com"
                            class="custom-input" />
                    </a-form-item>

                    <!-- Password -->
                    <a-form-item :validate-status="form.errors.password ? 'error' : ''" :help="form.errors.password">
                        <template #label><span class="input-label">{{ t('password') }}</span></template>
                        <a-input-password v-model:value="form.password" size="large" placeholder="••••••••"
                            class="custom-input" />
                    </a-form-item>

                    <!-- Confirm Password -->
                    <a-form-item :validate-status="form.errors.password_confirmation ? 'error' : ''"
                        :help="form.errors.password_confirmation">
                        <template #label><span class="input-label">{{ t('confirm_password') }}</span></template>
                        <a-input-password v-model:value="form.password_confirmation" size="large" placeholder="••••••••"
                            class="custom-input" />
                    </a-form-item>

                    <!-- Submit Button -->
                    <a-form-item class="mt-4">
                        <a-button type="primary" html-type="submit" block :loading="form.processing" size="large"
                            class="submit-btn">
                            {{ t('register') }}
                        </a-button>
                    </a-form-item>
                </a-form>

                <!-- Footer / Login Link -->
                <div class="footer-section">
                    <span class="text-muted">{{ t('already_registered') }}</span>
                    <Link :href="route('login')" class="login-link">
                        {{ t('login') }}
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>

    /* 1. Animated Gradient Background */
    .register-container {
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 100vh;
        padding: 20px;
        background: linear-gradient(-45deg, #1677ff, #00b96b, #722ed1, #faad14);
        background-size: 400% 400%;
        animation: gradientBG 15s ease infinite;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
    }

    @keyframes gradientBG {
        0% {
            background-position: 0% 50%;
        }

        50% {
            background-position: 100% 50%;
        }

        100% {
            background-position: 0% 50%;
        }
    }

    /* 2. Glassmorphism Card */
    .register-card-wrapper {
        width: 100%;
        max-width: 440px;
        /* Slightly wider than login to accommodate fields */
        perspective: 1000px;
    }

    .register-card {
        background: rgba(255, 255, 255, 0.9);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border-radius: 24px;
        padding: 40px 32px;
        box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.15);
        border: 1px solid rgba(255, 255, 255, 0.18);
        transition: transform 0.3s ease;
    }

    @media (min-width: 768px) {
        .register-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px 0 rgba(31, 38, 135, 0.25);
        }
    }

    /* 3. Header & Typography */
    .header-section {
        text-align: center;
        margin-bottom: 24px;
    }

    .logo-placeholder {
        width: 56px;
        height: 56px;
        background: linear-gradient(135deg, #1677ff 0%, #0050b3 100%);
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 12px;
        box-shadow: 0 4px 15px rgba(22, 119, 255, 0.3);
    }

    .app-logo {
        width: 28px;
        height: 28px;
        fill: white;
    }

    .register-title {
        font-size: 24px;
        font-weight: 800;
        color: #1f1f1f;
        margin-bottom: 4px;
        letter-spacing: -0.5px;
    }

    .register-subtitle {
        color: #8c8c8c;
        font-size: 14px;
    }

    /* 4. Custom App-Like Inputs */
    .input-label {
        font-weight: 600;
        color: #444;
        font-size: 13px;
    }

    :deep(.ant-input-affix-wrapper),
    :deep(.ant-input) {
        border-radius: 12px;
        color: #000000FF !important;

        padding-top: 8px;
        padding-bottom: 8px;
        border-color: #f0f0f0;
        background-color: #f7f9fc;
        font-size: 15px;
        box-shadow: none !important;
        transition: all 0.3s ease;
    }

    :deep(.ant-input-affix-wrapper:hover),
    :deep(.ant-input:hover) {
        background-color: #fff;
        border-color: #1677ff;
    }

    :deep(.ant-input-affix-wrapper:focus),
    :deep(.ant-input-affix-wrapper-focused),
    :deep(.ant-input:focus) {
        background-color: #fff;
        border-color: #1677ff;
        box-shadow: 0 0 0 4px rgba(22, 119, 255, 0.1) !important;
    }

    /* 5. Button & Footer */
    .submit-btn {
        height: 48px;
        border-radius: 12px;
        font-size: 16px;
        font-weight: 600;
        background: linear-gradient(90deg, #1677ff 0%, #4096ff 100%);
        border: none;
        box-shadow: 0 4px 15px rgba(22, 119, 255, 0.35);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .submit-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 20px rgba(22, 119, 255, 0.45);
        background: linear-gradient(90deg, #1677ff 0%, #4096ff 100%);
    }

    .submit-btn:active {
        transform: scale(0.98);
    }

    .footer-section {
        text-align: center;
        margin-top: 16px;
        font-size: 14px;
        color: #666;
    }

    .login-link {
        color: #1677ff;
        font-weight: 700;
        margin-left: 4px;
        cursor: pointer;
    }

    .rounded-alert {
        border-radius: 10px;
    }

    /* 6. Mobile Optimization */
    @media (max-width: 576px) {
        .register-container {
            padding: 0;
            background: #fff;
            align-items: flex-start;
            /* Allow scrolling from top */
        }

        .register-card-wrapper {
            max-width: 100%;
        }

        .register-card {
            width: 100%;
            min-height: 100vh;
            border-radius: 0;
            box-shadow: none;
            border: none;
            background: #fff;
            display: flex;
            flex-direction: column;
            padding: 24px 24px 40px 24px;
            /* Bottom padding for scroll */
        }

        .header-section {
            margin-top: 20px;
            margin-bottom: 30px;
        }

        .register-title {
            font-size: 26px;
        }

        .footer-section {
            margin-top: auto;
            padding-top: 20px;
        }
    }
</style>