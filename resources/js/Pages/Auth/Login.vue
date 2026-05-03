<script setup>
import { useI18n } from 'vue-i18n'
import { onMounted, ref } from 'vue'
import axios from 'axios'
import { message } from 'ant-design-vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import { Alert, theme } from 'ant-design-vue'
import Theme from '@/Layouts/Common/Theme.vue'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

defineProps({
    canResetPassword: Boolean,
    status: String,
})

const isTelegramMiniApp = ref(false)
const telegramUser = ref(null)

const form = useForm({
    email: '',
    password: '',
    remember: false,
    telegram_id: '',
    telegram_username: '',
    telegram_first_name: '',
    telegram_last_name: ''
})

const handleAutoLogin = async () => {
    if (form.telegram_id) {
        try {
            const res = await axios.post('/public-register/telegram-login', { telegram_id: form.telegram_id })
            if (res.data.success) {
                message.loading({ content: 'ចូលគណនីដោយស្វ័យប្រវត្តិ...', key: 'tg_login' })
                setTimeout(() => window.location.href = '/', 1000)
            }
        } catch (e) {
            console.error('Telegram auto-login failed', e)
        }
    }
}


onMounted(() => {
    if (document.getElementById('telegram-web-app-js') === null) {
        const script = document.createElement('script')
        script.id = 'telegram-web-app-js'
        script.src = 'https://telegram.org/js/telegram-web-app.js'
        script.onload = () => {
            if (window.Telegram?.WebApp?.initDataUnsafe?.user) {
                isTelegramMiniApp.value = true
                telegramUser.value = window.Telegram.WebApp.initDataUnsafe.user
                form.telegram_id = telegramUser.value.id
                form.telegram_username = telegramUser.value.username || ''
                form.telegram_first_name = telegramUser.value.first_name || ''
                form.telegram_last_name = telegramUser.value.last_name || ''
                handleAutoLogin()
            }
        }
        document.head.appendChild(script)
    } else if (window.Telegram?.WebApp?.initDataUnsafe?.user) {
        isTelegramMiniApp.value = true
        telegramUser.value = window.Telegram.WebApp.initDataUnsafe.user
        form.telegram_id = telegramUser.value.id
        form.telegram_username = telegramUser.value.username || ''
        form.telegram_first_name = telegramUser.value.first_name || ''
        form.telegram_last_name = telegramUser.value.last_name || ''
        handleAutoLogin()
    }
})

const submit = () => {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    })
}
</script>

<template>
    <div class="login-wrapper">
        <Head :title="t('login')" />
        
        <!-- Top Actions (Theme Switcher) -->
        <div class="top-actions">
            <Theme />

        </div>

        <div class="login-container">
            <div class="glass-card">
                <a-row :gutter="[0, 0]" class="full-height">
                    <!-- Left Side: Visual/Branding -->
                    <a-col :xs="24" :md="10" class="branding-section">
                        <div class="branding-content">
                            <div class="logo-wrapper">
                                <img src="/img/logo/logo.png" alt="Logo" class="main-logo" />
                            </div>
                            <div class="branding-text">
                                <h1 class="welcome-text">{{ t('welcome_back') }}</h1>
                                <p class="sub-text">Access your dashboard and manage your projects effortlessly.</p>
                            </div>
                        </div>
                    </a-col>

                    <!-- Right Side: Form -->
                    <a-col :xs="24" :md="14" class="form-section">
                        <div class="form-content">
                         

                            <a-form layout="vertical" @submit.prevent="submit" class="modern-form">
                                <Alert v-if="status" type="success" :message="status" class="mb-6" show-icon />

                                <a-form-item :validate-status="form.errors.email ? 'error' : ''" :help="form.errors.email">
                                    <label class="custom-label">{{ t('email') }}</label>
                                    <a-input v-model:value="form.email" size="large" class="modern-input" placeholder="name@company.com">
                                        <template #prefix>
                                            <span class="icon-prefix">@</span>
                                        </template>
                                    </a-input>
                                </a-form-item>

                                <a-form-item :validate-status="form.errors.password ? 'error' : ''" :help="form.errors.password">
                                    <div class="label-row">
                                        <label class="custom-label">{{ t('password') }}</label>
                                        <Link v-if="canResetPassword" :href="route('password.request')" class="forgot-link">
                                            {{ t('forgot_password') }}?
                                        </Link>
                                    </div>
                                    <a-input-password v-model:value="form.password" size="large" class="modern-input" placeholder="••••••••" />
                                </a-form-item>

                                <div class="actions-row">
                                    <a-checkbox v-model:checked="form.remember">
                                        {{ t('remember_me') }}
                                    </a-checkbox>
                                </div>

                                <a-button type="primary" html-type="submit" block :loading="form.processing" size="large" class="submit-btn">
                                    {{ t('login') }}
                                </a-button>

                                <div class="footer-links">
                                    <p>{{ t('no_account') }} <Link :href="route('register')" class="link-text">{{ t('create_account') }}</Link></p>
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
/* 1. Modern Background & Container */
.login-wrapper {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background-color: v-bind('token.colorBgContainer');
    background-image: 
        radial-gradient(at 0% 0%, rgba(22, 119, 255, 0.15) 0px, transparent 50%),
        radial-gradient(at 100% 0%, rgba(0, 185, 107, 0.15) 0px, transparent 50%),
        radial-gradient(at 100% 100%, rgba(114, 46, 209, 0.15) 0px, transparent 50%),
        radial-gradient(at 0% 100%, rgba(250, 173, 20, 0.15) 0px, transparent 50%);
    position: relative;
    overflow: hidden;
}

.top-actions {
    position: absolute;
    top: 24px;
    right: 24px;
    z-index: 10;
}

/* 2. Glass Card Layout */
.glass-card {
    width: 100%;
    max-width: 1000px;
    background: v-bind('token.colorBgElevated');
    border-radius: 24px;
    overflow: hidden;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.1);
    border: 1px solid v-bind('token.colorBorderSecondary');
    backdrop-filter: blur(10px);
}

.full-height {
    min-height: 100%;
}

/* 3. Branding Section (Left) */
.branding-section {
    background: linear-gradient(135deg, v-bind('token.colorPrimary') 0%, v-bind('token.colorPrimaryHover') 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 40px;
    color: white;
    position: relative;
}

.branding-section::before {
    content: '';
    position: absolute;
    width: 100%;
    height: 100%;
    background: url("https://www.transparenttextures.com/patterns/cubes.png");
    opacity: 0.1;
}

.branding-content {
    text-align: center;
    z-index: 1;
}

.logo-wrapper {
    background: white;
    width: 100px;
    height: 100px;
    border-radius: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 24px;
    box-shadow: 0 10px 20px rgba(0,0,0,0.1);
}

.main-logo {
    width: 70px;
    height: 70px;
    object-fit: contain;
}

.welcome-text {
    color: white;
    font-size: 2rem;
    font-weight: 700;
    margin-bottom: 12px;
}

.sub-text {
    opacity: 0.9;
    font-size: 1rem;
    max-width: 250px;
    margin: 0 auto;
}

/* 4. Form Section (Right) */
.form-section {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 40px;
}

.form-content {
    width: 100%;
    max-width: 400px;
}

.custom-label {
    font-weight: 600;
    margin-bottom: 8px;
    display: block;
    color: v-bind('token.colorTextHeading');
}

.label-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modern-input {
    border-radius: 10px !important;
    padding: 10px 14px;
    border-color: v-bind('token.colorBorderSecondary');
    transition: all 0.3s;
}

.modern-input:hover, .modern-input:focus {
    border-color: v-bind('token.colorPrimary');
    box-shadow: 0 0 0 2px v-bind('token.colorPrimaryBg');
}

.icon-prefix {
    color: v-bind('token.colorTextDisabled');
    margin-right: 8px;
}

/* 5. Buttons & Links */
.submit-btn {
    height: 50px;
    border-radius: 12px;
    font-weight: 600;
    font-size: 16px;
    margin-top: 12px;
    box-shadow: 0 4px 12px v-bind('token.colorPrimaryBg');
}

.forgot-link {
    font-size: 13px;
    color: v-bind('token.colorPrimary');
}

.footer-links {
    margin-top: 32px;
    text-align: center;
}

.link-text {
    font-weight: 600;
    color: v-bind('token.colorPrimary');
}

.back-link {
    display: block;
    margin-top: 20px;
    color: v-bind('token.colorTextDescription');
    transition: color 0.3s;
}

.back-link:hover {
    color: v-bind('token.colorPrimary');
}

/* 6. Responsive Adjustments */
@media (max-width: 1024px) {
    .glass-card { max-width: 900px; }
    .branding-section { padding: 30px; }
    .form-section { padding: 40px 30px; }
}

@media (max-width: 850px) {
    .full-height { min-height: auto; }
    .branding-section { 
        padding: 40px 20px;
        border-radius: 0;
    }
    .branding-content {
        display: flex;
        align-items: center;
        gap: 20px;
        text-align: left;
    }
    .logo-wrapper { 
        width: 60px; height: 60px; 
        border-radius: 12px; margin: 0;
    }
    .main-logo { width: 40px; height: 40px; }
    .welcome-text { font-size: 1.4rem; margin-bottom: 4px; }
    .sub-text { font-size: 0.9rem; max-width: 100%; margin: 0; }
}

@media (max-width: 640px) {
    .login-wrapper { padding: 0; }
    .glass-card { 
        max-width: 100%; 
        min-height: 100vh; 
        border-radius: 0; 
        border: none;
        display: flex;
        flex-direction: column;
    }
    .full-height { flex: 1; display: flex; flex-direction: column; }
    .branding-section { 
        padding: 60px 24px 30px; 
    }
    .branding-content { flex-direction: column; text-align: center; gap: 16px; }
    .logo-wrapper { margin: 0 auto; }
    
    .form-section { 
        flex: 1;
        padding: 30px 24px 60px;
        align-items: flex-start;
    }
    .form-content { max-width: 100%; }
}

@media (max-height: 700px) and (min-width: 641px) {
    .glass-card { height: 95vh; overflow-y: auto; }
}

/* Fix for iOS zoom */
:deep(.ant-input) {
    font-size: 16px !important;
}
</style>