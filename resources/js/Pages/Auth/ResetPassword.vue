<script setup>
    import { Head, useForm, Link } from '@inertiajs/vue3'
    import { Alert } from 'ant-design-vue'

    const props = defineProps({
        email: String,
        token: String,
        status: String, // Success message from Laravel session
    })

    const form = useForm({
        token: props.token,
        email: props.email,
        password: '',
        password_confirmation: '',
    })

    const submit = () => {
        // Ensure this route matches your Laravel route list (usually 'password.store')
        form.post(route('password.store'), {
            onFinish: () => form.reset('password', 'password_confirmation'),
        })
    }
</script>

<template>
    <div class="reset-container">

        <Head title="ប្តូរពាក្យសម្ងាត់ថ្មី (Reset Password)" />

        <div class="reset-card-wrapper">
            <div class="reset-card">

                <!-- Header / Icon -->
                <div class="header-section">
                    <div class="logo-placeholder">
                        <!-- Lock Icon -->
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"
                            class="app-logo">
                            <path fill-rule="evenodd"
                                d="M12 1.5a5.25 5.25 0 00-5.25 5.25v3a3 3 0 00-3 3v6.75a3 3 0 003 3h10.5a3 3 0 003-3v-6.75a3 3 0 00-3-3v-3c0-2.9-2.35-5.25-5.25-5.25zm3.75 8.25v-3a3.75 3.75 0 10-7.5 0v3h7.5z"
                                clip-rule="evenodd" />
                        </svg>
                    </div>
                    <h1 class="reset-title">ប្តូរពាក្យសម្ងាត់ថ្មី</h1>
                    <p class="reset-subtitle">សូមបង្កើតពាក្យសម្ងាត់ថ្មីសម្រាប់គណនីរបស់អ្នក</p>
                </div>

                <!-- Global Error / Success Messages -->
                <!-- Note: 'status' usually comes from the redirect after success, but displayed here if needed before redirect -->
                <Alert v-if="status" type="success" :message="status" class="mb-4 rounded-alert" show-icon />

                <!-- General Validation Error -->
                <Alert v-if="Object.keys(form.errors).length > 0 && !form.isDirty" type="error"
                    message="សូមពិនិត្យទិន្នន័យបញ្ចូល!" class="mb-4 rounded-alert" show-icon />

                <a-form layout="vertical" @submit.prevent="submit" class="custom-form">

                    <!-- Email (Read Only) -->
                    <a-form-item :validate-status="form.errors.email ? 'error' : ''" :help="form.errors.email">
                        <template #label><span class="input-label">អ៊ីមែល</span></template>
                        <a-input v-model:value="form.email" size="large" type="email" class="custom-input" readonly
                            disabled />
                    </a-form-item>

                    <!-- New Password -->
                    <a-form-item :validate-status="form.errors.password ? 'error' : ''" :help="form.errors.password">
                        <template #label><span class="input-label">ពាក្យសម្ងាត់ថ្មី</span></template>
                        <a-input-password v-model:value="form.password" size="large" class="custom-input"
                            placeholder="••••••••" autofocus />
                    </a-form-item>

                    <!-- Confirm Password -->
                    <a-form-item :validate-status="form.errors.password_confirmation ? 'error' : ''"
                        :help="form.errors.password_confirmation">
                        <template #label><span class="input-label">បញ្ជាក់ពាក្យសម្ងាត់</span></template>
                        <a-input-password v-model:value="form.password_confirmation" size="large" class="custom-input"
                            placeholder="••••••••" />
                    </a-form-item>

                    <!-- Submit Button -->
                    <a-form-item class="mt-4">
                        <a-button type="primary" html-type="submit" block :loading="form.processing" size="large"
                            class="submit-btn">
                            ផ្លាស់ប្ដូរពាក្យសម្ងាត់
                        </a-button>
                    </a-form-item>
                </a-form>

                <!-- Footer -->
                <div class="footer-section">
                    <span class="text-muted">ចាំពាក្យសម្ងាត់វិញទេ?</span>
                    <Link :href="route('login')" class="login-link">
                        ចូលប្រព័ន្ធ
                    </Link>
                </div>

            </div>
        </div>
    </div>
</template>

<style scoped>

    /* 1. Animated Gradient Background */
    .reset-container {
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
    .reset-card-wrapper {
        width: 100%;
        max-width: 400px;
        perspective: 1000px;
    }

    .reset-card {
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
        .reset-card:hover {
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
        width: 56px;
        height: 56px;
        background: linear-gradient(135deg, #1677ff 0%, #0050b3 100%);
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 16px;
        box-shadow: 0 4px 15px rgba(22, 119, 255, 0.3);
    }

    .app-logo {
        width: 28px;
        height: 28px;
        fill: white;
    }

    .reset-title {
        font-size: 24px;
        font-weight: 700;
        color: #1f1f1f;
        margin-bottom: 8px;
    }

    .reset-subtitle {
        color: #8c8c8c;
        font-size: 14px;
    }

    /* 4. App-Like Inputs */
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
        font-size: 15px;
        box-shadow: none !important;
           color: #000000FF !important;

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

    /* Disabled Input style */
    :deep(.ant-input[disabled]) {
        color: rgba(0, 0, 0, 0.45);
        background-color: #e6e6e6;
    }

    /* 5. Button */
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
        color: #1677ff;
        font-weight: 700;
        margin-left: 4px;
        text-decoration: none;
        transition: color 0.2s;
    }

    .rounded-alert {
        border-radius: 10px;
    }

    /* 7. Mobile Optimization */
    @media (max-width: 576px) {
        .reset-container {
            padding: 0;
            background: #fff;
        }

        .reset-card {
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

        .footer-section {
            margin-top: auto;
            padding-bottom: 20px;
        }
    }
</style>





