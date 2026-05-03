<script setup>
import { Head, useForm } from '@inertiajs/vue3'
import { message, theme } from 'ant-design-vue'
import { useI18n } from 'vue-i18n'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    email: String,
    remember: Boolean,
})

const form = useForm({
    email: props.email,
    code: '',
    remember: props.remember,
})

const submit = () => {
    form.post(route('two-factor.verify'), {
        onFinish: () => form.reset('code'),
        onError: () => {
            if (form.errors.code) {
                message.error(form.errors.code)
            }
        }
    })
}
</script>

<template>
    <div class="verify-wrapper">
        <Head title="2FA Verification" />

        <div class="verify-container">
            <div class="glass-card">
                <div class="form-content">
                    <div class="icon-header">
                        <div class="icon-circle">
                            <span style="font-size: 32px;">🛡️</span>
                        </div>
                        <h1 class="title">ផ្ទៀងផ្ទាត់សុវត្ថិភាព</h1>
                        <p class="subtitle">យើងបានផ្ញើលេខកូដ ៦ ខ្ទង់ទៅកាន់អ៊ីមែលរបស់អ្នក៖ <br><strong>{{ email }}</strong></p>
                    </div>

                    <a-form layout="vertical" @submit.prevent="submit" class="modern-form">
                        <a-form-item :validate-status="form.errors.code ? 'error' : ''" :help="form.errors.code">
                            <label class="custom-label">លេខកូដផ្ទៀងផ្ទាត់ (Verification Code)</label>
                            <a-input 
                                v-model:value="form.code" 
                                size="large" 
                                class="otp-input" 
                                placeholder="000000"
                                maxlength="6"
                                autofocus
                            />
                        </a-form-item>

                        <a-button type="primary" html-type="submit" block :loading="form.processing" size="large" class="submit-btn">
                            បញ្ជាក់ (Verify)
                        </a-button>

                        <div class="footer-links">
                            <p>មិនបានទទួលលេខកូដ? <a href="#" @click.prevent="submit" class="link-text">ផ្ញើម្តងទៀត</a></p>
                        </div>
                    </a-form>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.verify-wrapper {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background-color: v-bind('token.colorBgContainer');
    background-image: 
        radial-gradient(at 0% 0%, rgba(22, 119, 255, 0.1) 0px, transparent 50%),
        radial-gradient(at 100% 100%, rgba(114, 46, 209, 0.1) 0px, transparent 50%);
}

.glass-card {
    width: 100%;
    max-width: 450px;
    background: v-bind('token.colorBgElevated');
    border-radius: 24px;
    padding: 40px;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.1);
    border: 1px solid v-bind('token.colorBorderSecondary');
    backdrop-filter: blur(10px);
}

.icon-header {
    text-align: center;
    margin-bottom: 32px;
}

.icon-circle {
    width: 80px;
    height: 80px;
    background: v-bind('token.colorPrimaryBg');
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 20px;
}

.title {
    font-size: 24px;
    font-weight: 700;
    color: v-bind('token.colorTextHeading');
    margin-bottom: 8px;
}

.subtitle {
    color: v-bind('token.colorTextDescription');
    font-size: 14px;
}

.custom-label {
    font-weight: 600;
    margin-bottom: 8px;
    display: block;
    color: v-bind('token.colorTextHeading');
}

.otp-input {
    text-align: center;
    font-size: 24px;
    letter-spacing: 10px;
    font-weight: 700;
    border-radius: 12px !important;
    height: 60px;
}

.submit-btn {
    height: 50px;
    border-radius: 12px;
    font-weight: 600;
    font-size: 16px;
    margin-top: 12px;
}

.footer-links {
    margin-top: 24px;
    text-align: center;
    font-size: 14px;
}

.link-text {
    font-weight: 600;
    color: v-bind('token.colorPrimary');
}
</style>
