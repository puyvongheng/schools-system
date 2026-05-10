<template>
    <div class="s0-root">
        <div class="s0-header">
            <div class="s0-icon">
                <UserOutlined />
            </div>
            <div>
                <h3 class="s0-title">{{ isTelegramMiniApp ? 'ភ្ជាប់ជាមួយ Telegram រួចរាល់' : 'បង្កើតគណនី' }}</h3>
                <p class="s0-sub">{{ isTelegramMiniApp ? 'អ្នកអាចបន្តទៅវគ្គបន្ទាប់បានភ្លាមៗ!' : 'បំពេញអ៊ីមែល និងពាក្យសម្ងាត់ដើម្បីចូលប្រើប្រព័ន្ធ' }}</p>
            </div>
        </div>

        <!-- Telegram Info -->
        <div v-if="isTelegramMiniApp" class="tg-info-box">
            <div class="tg-glass-overlay"></div>
            <div class="tg-content">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="#24a1de">
                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm4.64 6.8c-.15 1.58-.8 5.42-1.13 7.19-.14.75-.42 1-.68 1.03-.58.05-1.02-.38-1.58-.75-.88-.58-1.38-.94-2.23-1.5-.99-.65-.35-1.01.22-1.59.15-.15 2.71-2.48 2.76-2.69a.2.2 0 00-.05-.18c-.06-.05-.14-.03-.21-.02-.09.02-1.49.95-4.22 2.79-.4.27-.76.41-1.08.4-.36-.01-1.04-.2-1.55-.37-.63-.21-1.12-.33-1.08-.7.02-.19.27-.39.75-.59 2.95-1.28 4.92-2.13 5.9-2.54 2.81-1.18 3.39-1.38 3.77-1.39.08 0 .27.02.39.12.1.08.13.19.14.27-.01.06-.01.22-.03.32z"/>
                </svg>
                <div class="tg-text">
                    <strong>Telegram Mini App Active</strong>
                    <p>គណនីរបស់អ្នកនឹងត្រូវបានបង្កើតដោយស្វ័យប្រវត្តិតាមរយៈ Telegram ID របស់អ្នក។ អ្នកមិនចាំបាច់បំពេញអ៊ីមែល ឬ CAPTCHA ទេ!</p>
                </div>
            </div>
        </div>
 
        <div v-if="!isTelegramMiniApp" class="s0-fields">
            <!-- Email -->
            <div class="field-group">
                <label class="field-label">
                    <MailOutlined class="label-icon" />
                    អ៊ីមែល
                    <span class="req">*</span>
                </label>
                <a-form-item name="email" :rules="[{ required: !isTelegramMiniApp, type: 'email', message: 'សូមបញ្ចូលអ៊ីមែលត្រឹមត្រូវ' }]">
                    <a-input
                        v-model:value="form.email"
                        size="large"
                        placeholder="example@email.com"
                        class="styled-input"
                    >
                        <template #prefix>
                            <MailOutlined class="input-icon" />
                        </template>
                    </a-input>
                </a-form-item>
            </div>
 
            <!-- Password -->
            <div class="field-group">
                <label class="field-label">
                    <LockOutlined class="label-icon" />
                    ពាក្យសម្ងាត់
                    <span v-if="!form.user_id && !isTelegramMiniApp" class="req">*</span>
                    <span v-else-if="form.user_id" class="optional">(ទុកទំនេរដើម្បីរក្សាដដែល)</span>
                </label>
                <a-form-item name="password" :rules="[{ required: !form.user_id && !isTelegramMiniApp, min: 6, message: 'ពាក្យសម្ងាត់យ៉ាងតិច ៦ តួ' }]">
                    <a-input-password
                        v-model:value="form.password"
                        size="large"
                        placeholder="••••••••"
                        class="styled-input"
                    >
                        <template #prefix>
                            <LockOutlined class="input-icon" />
                        </template>
                    </a-input-password>
                </a-form-item>
 
                <!-- Password strength -->
                <div v-if="form.password" class="pw-strength">
                    <div class="pw-bars">
                        <div
                            v-for="i in 4" :key="i"
                            class="pw-bar"
                            :style="{
                                background: i <= pwStrength
                                    ? pwColors[pwStrength - 1]
                                    : 'rgba(128,128,128,0.15)'
                            }"
                        ></div>
                    </div>
                    <span class="pw-label" :style="{ color: pwColors[pwStrength - 1] }">
                        {{ pwLabels[pwStrength - 1] }}
                    </span>
                </div>
            </div>
        </div>
 
        <!-- Captcha -->
        <div v-if="!isTelegramMiniApp" class="captcha-wrap">
            <Captcha @verified="$emit('captcha-verified')" @failed="$emit('captcha-failed')" />
        </div>

        <!-- Info note -->
        <div class="info-note">
            <InfoCircleOutlined />
            <span>ព័ត៌មានរបស់អ្នកត្រូវបានការពារ និងគ្មានការចែករំលែកទៅភាគីទីបី</span>
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue'
import Captcha from '@/Pages/components/captcha/captcha.vue'
import {
    UserOutlined, MailOutlined,
    LockOutlined, InfoCircleOutlined
} from '@ant-design/icons-vue'

const props = defineProps({
    form: { type: Object, required: true },
    isTelegramMiniApp: { type: Boolean, default: false }
})

defineEmits(['captcha-verified', 'captcha-failed'])

// Password strength
const pwStrength = computed(() => {
    const p = props.form.password
    if (!p) return 0
    let s = 0
    if (p.length >= 6)  s++
    if (p.length >= 10) s++
    if (/[A-Z]/.test(p) && /[0-9]/.test(p)) s++
    if (/[^A-Za-z0-9]/.test(p)) s++
    return Math.max(1, s)
})

const pwColors = ['#ef4444', '#f97316', '#eab308', '#16a34a']
const pwLabels = ['ខ្សោយ', 'មធ្យម', 'ល្អ', 'រឹងមាំ']
</script>

<style scoped>
.s0-root {
    max-width: 520px;
    margin: 0 auto;
    padding: 8px 0 16px;
}

/* Header */
.s0-header {
    display: flex; align-items: center; gap: 16px;
    margin-bottom: 32px; padding-bottom: 24px;
    border-bottom: 1px solid rgba(128,128,128,0.1);
}
.s0-icon {
    width: 52px; height: 52px; border-radius: 16px;
    background: linear-gradient(135deg, #3b82f6, #6366f1);
    color: #fff; font-size: 22px;
    display: flex; align-items: center; justify-content: center;
    box-shadow: 0 8px 20px rgba(59,130,246,0.3);
    flex-shrink: 0;
}
.s0-title { font-size: 20px; font-weight: 800; margin: 0 0 4px; }
.s0-sub   { font-size: 13px; margin: 0; opacity: .7; }

/* Fields */
.s0-fields { display: flex; flex-direction: column; gap: 20px; }

.field-group { display: flex; flex-direction: column; gap: 8px; }
.field-label {
    display: flex; align-items: center; gap: 7px;
    font-size: 12px; font-weight: 800;
    text-transform: uppercase; letter-spacing: 0.6px;
    opacity: .75;
}
.label-icon { font-size: 13px; }
.req     { color: #ef4444; margin-left: 2px; font-size: 14px; }
.optional { font-size: 10px; font-weight: 600; opacity: .6; text-transform: none; letter-spacing: 0; }

/* Password strength */
.pw-strength { display: flex; align-items: center; gap: 10px; margin-top: -12px; }
.pw-bars { display: flex; gap: 5px; flex: 1; }
.pw-bar  {
    flex: 1; height: 4px; border-radius: 2px;
    transition: background 0.3s ease;
}
.pw-label { font-size: 11px; font-weight: 700; flex-shrink: 0; }

/* Captcha */
.captcha-wrap { margin: 28px 0 20px; }

/* Info note */
.info-note {
    display: flex; align-items: center; gap: 10px;
    font-size: 12px; opacity: .6;
}

/* TG Info Box */
.tg-info-box {
    position: relative;
    padding: 24px;
    border-radius: 20px;
    background: rgba(36, 161, 222, 0.08);
    border: 1px solid rgba(36, 161, 222, 0.2);
    overflow: hidden;
    margin-bottom: 24px;
}
.tg-content {
    position: relative;
    z-index: 1;
    display: flex;
    align-items: center;
    gap: 16px;
}
.tg-text strong {
    display: block;
    font-size: 16px;
    color: #24a1de;
    margin-bottom: 4px;
}
.tg-text p {
    margin: 0;
    font-size: 13px;
    opacity: 0.8;
    line-height: 1.5;
}

/* Override ant input */
:deep(.styled-input .ant-input-prefix) { margin-right: 10px; }
.input-icon { opacity: .4; }
</style>





