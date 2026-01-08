<script setup>
    import { Head, useForm, Link } from '@inertiajs/vue3'
    import { Alert } from 'ant-design-vue'

    defineProps({
        status: String, // Catches the session('status') from Laravel
    })

    const form = useForm({
        email: '',
    })

    const submit = () => {
        form.post('/forgot-password')
    }
</script>

<template>
    <div class="forgot-container">

        <Head title="ភ្លេចពាក្យសម្ងាត់ (Forgot Password)" />

        <div class="forgot-card-wrapper">
            <div class="forgot-card">

                <!-- Header / Icon -->
                <div class="header-section">
                    <div class="logo-placeholder">
                        <!-- Key/Lock Icon -->
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"
                            class="app-logo">
                            <path fill-rule="evenodd"
                                d="M15.75 1.5a6.75 6.75 0 00-6.651 7.906c.067.39-.032.717-.221.906l-6.5 6.499a3 3 0 00-.878 2.121v2.818c0 .414.336.75.75.75H6a.75.75 0 00.75-.75v-1.5h1.5a.75.75 0 00.75-.75v-1.5h1.5a.75.75 0 00.75-.75V14.5h1.5a.75.75 0 00.75-.75v-1.5a.75.75 0 00.186-.507 6.75 6.75 0 102.015-10.243zM14.25 12a1.5 1.5 0 113 0 1.5 1.5 0 01-3 0z"
                                clip-rule="evenodd" />
                        </svg>
                    </div>
                    <h1 class="forgot-title">ភ្លេចពាក្យសម្ងាត់?</h1>
                    <p class="forgot-subtitle">
                        បញ្ចូលអ៊ីមែលរបស់អ្នក ដើម្បីទទួលតំណប្តូរពាក្យសម្ងាត់ថ្មី
                    </p>
                </div>

                <!-- Success Status Message -->
                <Alert v-if="status" type="success" :message="status" class="mb-4 rounded-alert" show-icon />

                <!-- Form -->
                <a-form layout="vertical" @submit.prevent="submit" class="custom-form">

                    <!-- Email Input -->
                    <a-form-item :validate-status="form.errors.email ? 'error' : ''" :help="form.errors.email">
                        <template #label>
                            <span class="input-label">អ៊ីមែល</span>
                        </template>
                        <a-input v-model:value="form.email" size="large" type="email" placeholder="example@email.com"
                            class="custom-input" autofocus>
                            <template #prefix>
                                <span class="icon-muted">@</span>
                            </template>
                        </a-input>
                    </a-form-item>

                    <!-- Submit Button -->
                    <a-form-item class="mt-4">
                        <a-button type="primary" html-type="submit" block :loading="form.processing" size="large"
                            class="submit-btn">
                            ផ្ញើសំណើ
                        </a-button>
                    </a-form-item>
                </a-form>

                <!-- Footer / Back to Login -->
                <div class="footer-section">
                    <span class="text-muted">ចាំពាក្យសម្ងាត់វិញហើយ?</span>
                    <Link :href="route('login')" class="login-link">
                        ត្រឡប់ទៅចូលប្រព័ន្ធ
                    </Link>
                </div>

            </div>
        </div>
    </div>
</template>

<style scoped>

    /* 1. Animated Gradient Background */
    .forgot-container {
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 100vh;
        padding: 20px;
        background: linear-gradient(-45deg, #1677ff, #00b96b, #722ed1, #faad14);
        background-size: 400% 400%;
        animation: gradientBG 15s ease infinite;
        font-family: 'Inter', system-ui, sans-serif;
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

    /* 2. Glass Card */
    .forgot-card-wrapper {
        width: 100%;
        max-width: 400px;
        perspective: 1000px;
    }

    .forgot-card {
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
        .forgot-card:hover {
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
        background: linear-gradient(135deg, #faad14 0%, #d48806 100%);
        /* Orange/Gold for Warning/Key */
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 16px;
        box-shadow: 0 4px 15px rgba(250, 173, 20, 0.3);
    }

    .app-logo {
        width: 32px;
        height: 32px;
        fill: white;
    }

    .forgot-title {
        font-size: 24px;
        font-weight: 800;
        color: #1f1f1f;
        margin-bottom: 8px;
    }

    .forgot-subtitle {
        color: #8c8c8c;
        font-size: 14px;
        line-height: 1.5;
    }

    /* 4. Inputs */
    .input-label {
        font-weight: 600;
        color: #444;
        font-size: 13px;
    }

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
    }

    :deep(.ant-input-affix-wrapper:hover),
    :deep(.ant-input:hover) {
        background-color: #fff;
        border-color: #faad14;
        /* Match logo color */
    }

    :deep(.ant-input-affix-wrapper:focus),
    :deep(.ant-input-affix-wrapper-focused),
    :deep(.ant-input:focus) {
        background-color: #fff;
        border-color: #faad14;
        box-shadow: 0 0 0 4px rgba(250, 173, 20, 0.1) !important;
    }

    .icon-muted {
        color: #bfbfbf;
        font-weight: bold;
    }

    /* 5. Button */
    .submit-btn {
        height: 48px;
        border-radius: 12px;
        font-size: 16px;
        font-weight: 600;
        background: linear-gradient(90deg, #faad14 0%, #d48806 100%);
        /* Gold Gradient */
        border: none;
        box-shadow: 0 4px 15px rgba(250, 173, 20, 0.35);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .submit-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 20px rgba(250, 173, 20, 0.45);
        background: linear-gradient(90deg, #faad14 0%, #d48806 100%);
    }

    .submit-btn:active {
        transform: scale(0.98);
    }

    /* 6. Footer */
    .footer-section {
        text-align: center;
        margin-top: 24px;
        font-size: 14px;
        color: #666;
    }

    .login-link {
        color: #faad14;
        font-weight: 700;
        margin-left: 4px;
        text-decoration: none;
        cursor: pointer;
    }

    .rounded-alert {
        border-radius: 10px;
    }

    /* 7. Mobile Optimization */
    @media (max-width: 576px) {
        .forgot-container {
            padding: 0;
            background: #fff;
        }

        .forgot-card {
            width: 100%;
            height: 100vh;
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

        .footer-section {
            margin-top: auto;
            padding-bottom: 20px;
        }
    }
</style>