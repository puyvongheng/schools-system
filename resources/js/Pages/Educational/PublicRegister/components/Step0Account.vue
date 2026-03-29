<template>
    <div class="s0-root">
        <div class="s0-header">
            <div class="s0-icon">
                <UserOutlined />
            </div>
            <div>
                <h3 class="s0-title">បង្កើតគណនី</h3>
                <p class="s0-sub">បំពេញអ៊ីមែល និងពាក្យសម្ងាត់ដើម្បីចូលប្រើប្រព័ន្ធ</p>
            </div>
        </div>

        <div class="s0-fields">
            <!-- Email -->
            <div class="field-group">
                <label class="field-label">
                    <MailOutlined class="label-icon" />
                    អ៊ីមែល
                    <span class="req">*</span>
                </label>
                <a-form-item name="email" :rules="[{ required: true, type: 'email', message: 'សូមបញ្ចូលអ៊ីមែលត្រឹមត្រូវ' }]">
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
                    <span v-if="!form.user_id" class="req">*</span>
                    <span v-else class="optional">(ទុកទំនេរដើម្បីរក្សាដដែល)</span>
                </label>
                <a-form-item name="password" :rules="[{ required: !form.user_id, min: 6, message: 'ពាក្យសម្ងាត់យ៉ាងតិច ៦ តួ' }]">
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
        <div class="captcha-wrap">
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
    form: { type: Object, required: true }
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

/* Override ant input */
:deep(.styled-input .ant-input-prefix) { margin-right: 10px; }
.input-icon { opacity: .4; }
</style>