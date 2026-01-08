<script setup>
    import { Head, useForm } from '@inertiajs/vue3';
    import { theme } from 'ant-design-vue';

    const form = useForm({
        password: '',
    });

    const submit = () => {
        form.post(route('password.confirm'), {
            onFinish: () => form.reset(),
        });
    };
</script>

<template>
    <div class="confirm-container">

        <Head title="Confirm Password" />

        <div class="confirm-card-wrapper">
            <div class="confirm-card">

                <!-- Header / Icon -->
                <div class="header-section">
                    <div class="logo-placeholder">
                        <!-- Shield/Lock Icon -->
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"
                            class="app-logo">
                            <path fill-rule="evenodd"
                                d="M12.516 2.17a.75.75 0 00-1.032 0 11.209 11.209 0 01-7.877 3.08.75.75 0 00-.722.515A12.74 12.74 0 002.25 9.75c0 5.942 4.064 10.933 9.563 12.348a.749.749 0 00.374 0c5.499-1.415 9.563-6.406 9.563-12.348 0-1.352-.272-2.636-.759-3.801a.75.75 0 00-.722-.516l-.143.001c-2.996 0-5.717-1.07-7.877-3.08zM12 13.25a.75.75 0 00.75-.75v-2.25a.75.75 0 00-1.5 0v2.25a.75.75 0 00.75.75zm0-4.5a1 1 0 100-2 1 1 0 000 2z"
                                clip-rule="evenodd" />
                        </svg>
                    </div>
                    <h1 class="confirm-title">Secure Area</h1>
                    <p class="confirm-subtitle">
                        This is a secure area of the application. Please confirm your password before continuing.
                    </p>
                </div>

                <a-form layout="vertical" @submit.prevent="submit" class="custom-form">

                    <!-- Password Input -->
                    <a-form-item :validate-status="form.errors.password ? 'error' : ''" :help="form.errors.password">
                        <template #label><span class="input-label">Password</span></template>
                        <a-input-password v-model:value="form.password" size="large" class="custom-input"
                            placeholder="••••••••" autofocus />
                    </a-form-item>

                    <!-- Submit Button -->
                    <a-form-item class="mt-4">
                        <a-button type="primary" html-type="submit" block :loading="form.processing" size="large"
                            class="submit-btn">
                            Confirm
                        </a-button>
                    </a-form-item>
                </a-form>

            </div>
        </div>
    </div>
</template>

<style scoped>

    /* 1. Animated Gradient Background */
    .confirm-container {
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
    .confirm-card-wrapper {
        width: 100%;
        max-width: 400px;
        perspective: 1000px;
    }

    .confirm-card {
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
        .confirm-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px 0 rgba(31, 38, 135, 0.25);
        }
    }

    /* 3. Header & Icon */
    .header-section {
        text-align: center;
        margin-bottom: 24px;
    }

    .logo-placeholder {
        width: 60px;
        height: 60px;
        background: linear-gradient(135deg, #722ed1 0%, #eb2f96 100%);
        /* Purple/Pink for Security */
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 16px;
        box-shadow: 0 4px 15px rgba(114, 46, 209, 0.3);
    }

    .app-logo {
        width: 32px;
        height: 32px;
        fill: white;
    }

    .confirm-title {
        font-size: 24px;
        font-weight: 700;
        color: #1f1f1f;
        margin-bottom: 8px;
    }

    .confirm-subtitle {
        color: #666;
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
        font-size: 15px;
        box-shadow: none !important;
    }

    :deep(.ant-input-affix-wrapper:hover),
    :deep(.ant-input:hover) {
        background-color: #fff;
        border-color: #722ed1;
        /* Match logo color */
    }

    :deep(.ant-input-affix-wrapper:focus),
    :deep(.ant-input-affix-wrapper-focused),
    :deep(.ant-input:focus) {
        background-color: #fff;
        border-color: #722ed1;
        box-shadow: 0 0 0 4px rgba(114, 46, 209, 0.1) !important;
    }

    /* 5. Button */
    .submit-btn {
        height: 48px;
        border-radius: 12px;
        font-size: 16px;
        font-weight: 600;
        background: linear-gradient(90deg, #722ed1 0%, #eb2f96 100%);
        border: none;
        box-shadow: 0 4px 15px rgba(114, 46, 209, 0.35);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .submit-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 20px rgba(114, 46, 209, 0.45);
    }

    .submit-btn:active {
        transform: scale(0.98);
    }

    /* 6. Mobile Optimization */
    @media (max-width: 576px) {
        .confirm-container {
            padding: 0;
            background: #fff;
        }

        .confirm-card {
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
    }
</style>