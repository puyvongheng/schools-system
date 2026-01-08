<script setup>
    import { computed } from 'vue';
    import { Head, Link, useForm } from '@inertiajs/vue3';
    import { Alert } from 'ant-design-vue';

    const props = defineProps({
        status: {
            type: String,
        },
    });

    const form = useForm({});

    const submit = () => {
        form.post(route('verification.send'));
    };

    const verificationLinkSent = computed(
        () => props.status === 'verification-link-sent',
    );
</script>

<template>
    <div class="verify-container">

        <Head title="Email Verification" />

        <div class="verify-card-wrapper">
            <div class="verify-card">

                <!-- Header / Icon -->
                <div class="header-section">
                    <div class="logo-placeholder">
                        <!-- Envelope / Mail Icon -->
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"
                            class="app-logo">
                            <path
                                d="M1.5 8.67v8.58a3 3 0 003 3h15a3 3 0 003-3V8.67l-8.928 5.493a3 3 0 01-3.144 0L1.5 8.67z" />
                            <path
                                d="M22.5 6.908V6.75a3 3 0 00-3-3h-15a3 3 0 00-3 3v.158l9.714 5.978a1.5 1.5 0 001.572 0L22.5 6.908z" />
                        </svg>
                    </div>
                    <h1 class="verify-title">Verify Email</h1>
                    <p class="verify-subtitle">
                        Thanks for signing up! Before getting started, could you verify your email address by clicking
                        on the link we just emailed to you?
                    </p>
                </div>

                <!-- Success Status -->
                <Alert v-if="verificationLinkSent" type="success"
                    message="A new verification link has been sent to the email address you provided during registration."
                    class="mb-6 rounded-alert" show-icon />

                <!-- Actions -->
                <div class="actions-section">
                    <a-button type="primary" block size="large" class="submit-btn" :loading="form.processing"
                        @click="submit">
                        Resend Verification Email
                    </a-button>
                </div>

                <!-- Footer / Logout -->
                <div class="footer-section">
                    <Link :href="route('logout')" method="post" as="button" class="logout-link">
                        Log Out
                    </Link>
                </div>

            </div>
        </div>
    </div>
</template>

<style scoped>

    /* 1. Animated Gradient Background */
    .verify-container {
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
    .verify-card-wrapper {
        width: 100%;
        max-width: 420px;
        perspective: 1000px;
    }

    .verify-card {
        background: rgba(255, 255, 255, 0.9);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border-radius: 24px;
        padding: 40px 32px;
        box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.15);
        border: 1px solid rgba(255, 255, 255, 0.18);
        transition: transform 0.3s ease;
        text-align: center;
    }

    @media (min-width: 768px) {
        .verify-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px 0 rgba(31, 38, 135, 0.25);
        }
    }

    /* 3. Header & Icon */
    .header-section {
        margin-bottom: 24px;
    }

    .logo-placeholder {
        width: 64px;
        height: 64px;
        background: linear-gradient(135deg, #00b96b 0%, #006d75 100%);
        /* Green/Teal for "Safe/Verify" */
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 20px;
        box-shadow: 0 4px 15px rgba(0, 185, 107, 0.3);
    }

    .app-logo {
        width: 32px;
        height: 32px;
        fill: white;
    }

    .verify-title {
        font-size: 24px;
        font-weight: 800;
        color: #1f1f1f;
        margin-bottom: 12px;
    }

    .verify-subtitle {
        color: #666;
        font-size: 14px;
        line-height: 1.6;
    }

    /* 4. Button */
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

    /* 5. Footer / Logout */
    .footer-section {
        margin-top: 24px;
    }

    .logout-link {
        background: none;
        border: none;
        color: #666;
        text-decoration: underline;
        cursor: pointer;
        font-size: 14px;
        font-weight: 500;
        transition: color 0.2s;
    }

    .logout-link:hover {
        color: #1f1f1f;
    }

    .rounded-alert {
        border-radius: 10px;
        text-align: left;
    }

    /* 6. Mobile Optimization */
    @media (max-width: 576px) {
        .verify-container {
            padding: 0;
            background: #fff;
        }

        .verify-card {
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