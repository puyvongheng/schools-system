<script setup>
    import { useI18n } from 'vue-i18n'
    import { Head, Link, useForm } from '@inertiajs/vue3'
    import { Alert, Space, theme } from 'ant-design-vue'

    const { useToken } = theme
    const { token } = useToken()
    const { t } = useI18n()

    defineProps({
        canResetPassword: Boolean,
        status: String,
    })

    const form = useForm({
        email: '',
        password: '',
        remember: false,
    })

    const submit = () => {
        form.post('/login', {
            onFinish: () => form.reset('password'),
        })
    }
</script>

<template>
    <!-- Background Container -->
    <div class="login-container">

        <Head :title="t('login')" />

        <!-- Glass Card -->
        <div class="login-card-wrapper">
            <div class="login-card">

                <!-- Header Section -->
                <div class="header-section">
                    <div class="logo-placeholder">
                        <!-- You can replace this icon with your <img> logo -->
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"
                            class="app-logo">
                            <path
                                d="M12 2L2 7l10 5 10-5-10-5zm0 9l2.5-1.25L12 8.5l-2.5 1.25L12 11zm0 2.5l-5-2.5-5 2.5L12 22l10-8.5-5-2.5-5 2.5z" />
                        </svg>
                    </div>
                    <h1 class="login-title">{{ t('welcome_back') || 'Welcome Back' }}</h1>
                    <p class="login-subtitle">{{ t('login_subtitle') || 'Please sign in to continue' }}</p>
                </div>

                <Alert v-if="status" type="success" :message="status" class="mb-4 rounded-alert" show-icon />

                <Alert v-if="Object.keys(form.errors).length > 0 && !form.isDirty" type="error"
                    :message="t('check_inputs') || 'Incorrect credentials.'" class="mb-4 rounded-alert" show-icon />

                <a-form layout="vertical" @submit.prevent="submit" class="custom-form">

                    <!-- Email -->
                    <a-form-item :validate-status="form.errors.email ? 'error' : ''" :help="form.errors.email">
                        <template #label>
                            <span class="input-label">{{ t('email') }}</span>
                        </template>
                        <a-input v-model:value="form.email" size="large" class="custom-input"
                            placeholder="user@example.com">
                            <template #prefix>
                                <span class="icon-muted">@</span>
                            </template>
                        </a-input>
                    </a-form-item>

                    <!-- Password -->
                    <a-form-item :validate-status="form.errors.password ? 'error' : ''" :help="form.errors.password">
                        <template #label>
                            <span class="input-label">{{ t('password') }}</span>
                        </template>
                        <a-input-password v-model:value="form.password" size="large" class="custom-input"
                            placeholder="••••••••" />
                    </a-form-item>

                    <!-- Actions -->
                    <div class="actions-row">
                        <a-checkbox v-model:checked="form.remember" class="custom-checkbox">
                            {{ t('remember_me') }}
                        </a-checkbox>
                        <Link v-if="canResetPassword" :href="route('password.request')" class="forgot-link">
                            {{ t('forgot_password') }}?
                        </Link>
                    </div>

                    <!-- Submit Button -->
                    <a-form-item class="mt-4">
                        <a-button type="primary" html-type="submit" block :loading="form.processing" size="large"
                            class="submit-btn">
                            {{ t('login') }}
                        </a-button>
                    </a-form-item>
                </a-form>

                <!-- Footer -->
                <div class="footer-section">
                    <span>{{ t('no_account') }}</span>
                    <Link :href="route('register')" class="register-link">
                        {{ t('create_account') || 'Create Account' }}
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>

    /* 1. Animated Background */
    .login-container {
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
    .login-card-wrapper {
        width: 100%;
        max-width: 420px;
        perspective: 1000px;
        /* For 3D feel */
    }

    .login-card {
        background: rgba(255, 255, 255, 0.9);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border-radius: 24px;
        padding: 40px 32px;
        box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.15);
        border: 1px solid rgba(255, 255, 255, 0.18);
        transition: transform 0.3s ease;
    }

    /* Hover effect on desktop */
    @media (min-width: 768px) {
        .login-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px 0 rgba(31, 38, 135, 0.25);
        }
    }

    /* 3. Typography & Header */
    .header-section {
        text-align: center;
        margin-bottom: 30px;
    }

    .logo-placeholder {
        width: 60px;
        height: 60px;
        background: linear-gradient(135deg, #1677ff 0%, #0050b3 100%);
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 16px;
        box-shadow: 0 4px 15px rgba(22, 119, 255, 0.3);
    }

    .app-logo {
        width: 32px;
        height: 32px;
        fill: white;
    }

    .login-title {
        font-size: 26px;
        font-weight: 800;
        color: #1f1f1f;
        margin-bottom: 4px;
        letter-spacing: -0.5px;
    }

    .login-subtitle {
        color: #8c8c8c;
        font-size: 14px;
    }

    /* 4. Inputs Customization (Making them feel like an App) */
    .input-label {
        font-weight: 600;
        color: #333;
        font-size: 13px;
    }

    /* Deep selector to override Ant Design defaults safely */
    :deep(.ant-input-affix-wrapper),
    :deep(.ant-input) {
        border-radius: 12px;
        padding-top: 8px;
        padding-bottom: 8px;
        border-color: #f0f0f0;
        background-color: #f7f9fc;
        color: #000000FF !important;

        font-size: 15px;
        box-shadow: none !important;
        /* Remove blue glow */
        transition: all 0.3s ease;
    }

    :deep(.ant-input-affix-wrapper:hover),
    :deep(.ant-input:hover) {
        background-color: #fff;
        border-color: #1677ff;
        color: #000000FF !important;

    }

    :deep(.ant-input-affix-wrapper:focus),
    :deep(.ant-input-affix-wrapper-focused),
    :deep(.ant-input:focus) {
        background-color: #fff;
        border-color: #1677ff;
        box-shadow: 0 0 0 4px rgba(22, 119, 255, 0.1) !important;
    }

    .icon-muted {
        color: #bfbfbf;
        font-weight: bold;
    }

    /* 5. Actions & Buttons */
    .actions-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 24px;
    }

    .custom-checkbox {
        font-size: 14px;
        color: #555;
    }

    .forgot-link {
        font-size: 14px;
        color: #1677ff;
        font-weight: 500;
        text-decoration: none;
        transition: color 0.2s;
    }

    .submit-btn {
        height: 48px;
        /* Taller button for mobile touch */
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
        /* Maintain gradient */
    }

    .submit-btn:active {
        transform: scale(0.98);
    }

    /* 6. Footer */
    .footer-section {
        text-align: center;
        margin-top: 16px;
        font-size: 14px;
        color: #666;
    }

    .register-link {
        color: #1677ff;
        font-weight: 700;
        margin-left: 4px;
        cursor: pointer;
    }

    .rounded-alert {
        border-radius: 10px;
    }

    /* 7. Mobile Specific Tweaks */
    @media (max-width: 576px) {
        .login-container {
            padding: 0;
            background: #fff;
            /* Optional: Solid background on mobile for performance or cleaner look */
        }

        .login-card {
            width: 100%;
            height: 100vh;
            /* Full screen on mobile */
            border-radius: 0;
            box-shadow: none;
            border: none;
            background: #fff;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 24px;
        }

        .header-section {
            margin-bottom: 40px;
        }

        .login-title {
            font-size: 28px;
        }

        /* Bring footer to bottom */
        .footer-section {
            margin-top: auto;
            padding-bottom: 20px;
        }
    }
</style>