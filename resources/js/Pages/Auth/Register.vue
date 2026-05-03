<script setup lang="ts">
import { useForm, Head, Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { Alert, theme } from 'ant-design-vue';
import Theme from '@/Layouts/Common/Theme.vue'; // Assuming you want the theme switcher here too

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
    <div class="register-wrapper">
        <Head :title="t('register')" />

        <!-- Top Actions (Theme Switcher) -->
        <div class="top-actions">
            <Theme />
        </div>

        <div class="register-container">
            <div class="glass-card">
                <a-row :gutter="[0, 0]" class="full-height">
                    
                    <!-- Left Side: Branding/Visuals -->
                    <a-col :xs="0" :md="10" class="branding-section">
                        <div class="branding-content">
                            <div class="logo-wrapper">
                                <a-avatar :size="70" :src="'/img/logo/logo.png'" alt="Logo" class="main-logo" />
                            </div>
                            <div class="branding-text">
                                <h1 class="welcome-text">{{ t('create_account') }}</h1>
                                <p class="sub-text">Join our community and start managing your workflow like a pro.</p>
                            </div>
                        </div>
                    </a-col>

                    <!-- Right Side: Form -->
                    <a-col :xs="24" :md="14" class="form-section">
                        <div class="form-content">
                            <!-- Mobile Header (Only visible on small screens) -->
                            <div class="mobile-header">
                                <a-avatar :size="50" :src="'/img/logo/logo.png'" class="mb-4" />
                                <h2 class="mobile-title">{{ t('register') }}</h2>
                            </div>

                            <a-form layout="vertical" @submit.prevent="submit" class="modern-form">
                                <!-- Global Error -->
                                <Alert v-if="form.errors.name && form.errors.name.includes('generic')" 
                                    type="error" :message="form.errors.name" class="mb-4" show-icon />

                                <a-row :gutter="16">
                                    <!-- Name -->
                                    <a-col :span="24">
                                        <a-form-item :validate-status="form.errors.name ? 'error' : ''" :help="form.errors.name">
                                            <label class="custom-label">{{ t('name') }}</label>
                                            <a-input v-model:value="form.name" size="large" class="modern-input" placeholder="Full Name" />
                                        </a-form-item>
                                    </a-col>

                                    <!-- Email -->
                                    <a-col :span="24">
                                        <a-form-item :validate-status="form.errors.email ? 'error' : ''" :help="form.errors.email">
                                            <label class="custom-label">{{ t('email') }}</label>
                                            <a-input v-model:value="form.email" type="email" size="large" class="modern-input" placeholder="email@example.com" />
                                        </a-form-item>
                                    </a-col>

                                    <!-- Password -->
                                    <a-col :xs="24" :sm="12">
                                        <a-form-item :validate-status="form.errors.password ? 'error' : ''" :help="form.errors.password">
                                            <label class="custom-label">{{ t('password') }}</label>
                                            <a-input-password v-model:value="form.password" size="large" class="modern-input" placeholder="••••••••" />
                                        </a-form-item>
                                    </a-col>

                                    <!-- Confirm Password -->
                                    <a-col :xs="24" :sm="12">
                                        <a-form-item :validate-status="form.errors.password_confirmation ? 'error' : ''" :help="form.errors.password_confirmation">
                                            <label class="custom-label">{{ t('confirm_password') }}</label>
                                            <a-input-password v-model:value="form.password_confirmation" size="large" class="modern-input" placeholder="••••••••" />
                                        </a-form-item>
                                    </a-col>
                                </a-row>

                                <a-button type="primary" html-type="submit" block :loading="form.processing" size="large" class="submit-btn mt-2">
                                    {{ t('register') }}
                                </a-button>

                                <div class="footer-links">
                                    <p>{{ t('already_registered') }} <Link :href="route('login')" class="link-text">{{ t('login') }}</Link></p>
                                    <Link :href="'/'" class="back-link">
                                        ← {{ t('back') }}
                                    </Link>
                                </div>
                            </a-form>
                        </div>
                    </a-col>
                </a-row>
            </div>
        </div>
    </div>
</template>

<style scoped>
/* 1. Base Layout & Mesh Gradient */
.register-wrapper {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background-color: v-bind('token.colorBgContainer');
    background-image: 
        radial-gradient(at 0% 0%, rgba(22, 119, 255, 0.1) 0px, transparent 50%),
        radial-gradient(at 100% 0%, rgba(0, 185, 107, 0.1) 0px, transparent 50%),
        radial-gradient(at 100% 100%, rgba(114, 46, 209, 0.1) 0px, transparent 50%),
        radial-gradient(at 0% 100%, rgba(250, 173, 20, 0.1) 0px, transparent 50%);
    position: relative;
    overflow-x: hidden;
}

.top-actions {
    position: absolute;
    top: 24px;
    right: 24px;
    z-index: 10;
}

/* 2. Glassmorphism Card */
.glass-card {
    width: 100%;
    max-width: 900px;
    background: v-bind('token.colorBgElevated');
    border-radius: 24px;
    overflow: hidden;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.15);
    border: 1px solid v-bind('token.colorBorderSecondary');
    backdrop-filter: blur(10px);
}

.full-height {
    min-height: 100%;
}

/* 3. Left Branding Panel */
.branding-section {
    background: linear-gradient(135deg, v-bind('token.colorPrimary') 0%, v-bind('token.colorPrimaryHover') 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 40px;
    color: white;
    position: relative;
}

.branding-section::after {
    content: '';
    position: absolute;
    top: 0; left: 0; width: 100%; height: 100%;
    background: url("https://www.transparenttextures.com/patterns/carbon-fibre.png");
    opacity: 0.05;
}

.branding-content { text-align: center; z-index: 1; }

.logo-wrapper {
    background: white;
    width: 90px;
    height: 90px;
    border-radius: 22px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 24px;
    box-shadow: 0 10px 20px rgba(0,0,0,0.15);
}

.welcome-text { color: white; font-size: 1.8rem; font-weight: 700; margin-bottom: 12px; }
.sub-text { opacity: 0.85; font-size: 0.95rem; max-width: 260px; margin: 0 auto; line-height: 1.6; }

/* 4. Form Section */
.form-section {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 40px;
}

.form-content { width: 100%; max-width: 450px; }

.mobile-header { display: none; text-align: center; margin-bottom: 30px; }

.custom-label {
    font-weight: 600;
    margin-bottom: 6px;
    display: block;
    color: v-bind('token.colorTextHeading');
    font-size: 13px;
}

.modern-input {
    border-radius: 10px !important;
    padding: 10px 14px;
    border-color: v-bind('token.colorBorderSecondary');
}

.modern-input:hover, .modern-input:focus {
    border-color: v-bind('token.colorPrimary');
    box-shadow: 0 0 0 2px v-bind('token.colorPrimaryBg');
}

/* 5. Buttons & Links */
.submit-btn {
    height: 48px;
    border-radius: 12px;
    font-weight: 600;
    font-size: 16px;
    box-shadow: 0 4px 12px v-bind('token.colorPrimaryBg');
}

.footer-links { margin-top: 24px; text-align: center; font-size: 14px; }
.link-text { font-weight: 600; color: v-bind('token.colorPrimary'); }
.back-link { display: block; margin-top: 16px; color: v-bind('token.colorTextDescription'); }

/* 6. Mobile Responsiveness */
@media (max-width: 768px) {
    .register-wrapper { padding: 0; }
    .glass-card { border-radius: 0; height: 100vh; overflow-y: auto; }
    .mobile-header { display: block; }
    .branding-section { display: none; }
    .form-section { padding: 40px 24px; align-items: flex-start; }
}

/* Prevent zoom on mobile inputs */
:deep(.ant-input), :deep(.ant-input-password input) {
    font-size: 16px !important;
}
</style>