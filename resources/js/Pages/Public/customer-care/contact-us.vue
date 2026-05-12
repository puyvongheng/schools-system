<template>
    <div class="contact-root" :style="{ background: token.colorBgLayout }">

        <!-- ░░ Ambient background ░░ -->
        <div class="bg-orb orb-a" :class="{ dark: isDarkMode }"></div>
        <div class="bg-orb orb-b" :class="{ dark: isDarkMode }"></div>
        <div class="bg-grid" :class="{ dark: isDarkMode }"></div>

        <div class="content-limit">

            <!-- ════════════════════════
                 HERO
            ════════════════════════ -->
            <div class="hero-block">
                <div class="hero-label" :style="{ color: token.colorPrimary }">
                    <span class="label-dot" :style="{ background: token.colorPrimary }"></span>
                    GET IN TOUCH
                </div>
                <h1 class="hero-title" :style="{ color: token.colorTextHeading }">
                    យើងនៅទីនេះ<br />
                    <em class="title-em" :style="{ color: token.colorPrimary }">ដើម្បីជួយអ្នក</em>
                </h1>
                <p class="hero-sub" :style="{ color: token.colorTextDescription }">
                    មានសំណួរ ឬត្រូវការជំនួយ? ក្រុមការងាររបស់យើង
                    <br />រីករាយក្នុងការឆ្លើយតបរាល់ពេល។
                </p>
            </div>


            <!-- ════════════════════════
                 MAIN GRID
            ════════════════════════ -->
            <div class="main-grid">

                <!-- ── Info column ── -->
                <div class="info-column">

                    <!-- Contact cards -->
                    <div
                        v-for="(item, i) in contactItems"
                        :key="i"
                        class="info-card"
                        :style="{
                            background: isDarkMode ? 'rgba(15,23,42,0.6)' : 'rgba(255,255,255,0.9)',
                            borderColor: token.colorBorderSecondary,
                            animationDelay: `${i * 80}ms`
                        }"
                    >
                        <div class="info-icon-wrap" :style="{ background: item.color + '18' }">
                            <component :is="item.icon" class="info-icon" :style="{ color: item.color }" />
                        </div>
                        <div class="info-text">
                            <div class="info-label" :style="{ color: token.colorTextDescription }">
                                {{ item.label }}
                            </div>
                            <div class="info-value" :style="{ color: token.colorTextHeading }">
                                {{ item.value }}
                            </div>
                            <div v-if="item.sub" class="info-sub" :style="{ color: token.colorTextDescription }">
                                {{ item.sub }}
                            </div>
                        </div>
                    </div>

                    <!-- Office address card -->
                    <div
                        class="address-card"
                        :style="{
                            background: isDarkMode ? 'rgba(15,23,42,0.6)' : 'rgba(255,255,255,0.9)',
                            borderColor: token.colorBorderSecondary
                        }"
                    >
                        <div class="address-map-pin">
                            <div class="pin-icon" :style="{ background: token.colorPrimary }">
                                <EnvironmentOutlined />
                            </div>
                            <div class="pin-pulse" :style="{ background: token.colorPrimary + '30' }"></div>
                        </div>
                        <div class="address-content">
                            <div class="info-label" :style="{ color: token.colorTextDescription }">
                                ទីស្នាក់ការ
                            </div>
                            <div class="address-title" :style="{ color: token.colorTextHeading }">
                                សាកលវិទ្យាល័យជាតិមានជ័យ
                            </div>
                            <div class="address-line" :style="{ color: token.colorTextDescription }">
                                ផ្លូវ ១២៣, ភ្នំពេញ, កម្ពុជា
                            </div>
                        </div>
                    </div>

                    <!-- Social links -->
                    <div
                        class="social-card"
                        :style="{
                            background: isDarkMode ? 'rgba(15,23,42,0.6)' : 'rgba(255,255,255,0.9)',
                            borderColor: token.colorBorderSecondary
                        }"
                    >
                        <div class="social-label" :style="{ color: token.colorTextDescription }">
                            តាមដានយើង
                        </div>
                        <div class="social-row">
                            <a
                                v-for="s in socials"
                                :key="s.name"
                                :href="s.href"
                                class="social-btn"
                                :style="{ background: s.color + '18', color: s.color }"
                                target="_blank"
                            >
                                <component :is="s.icon" />
                            </a>
                        </div>
                    </div>

                </div>

                <!-- ── Form column ── -->
                <div
                    class="form-card"
                    :style="{
                        background: isDarkMode ? 'rgba(15,23,42,0.65)' : 'rgba(255,255,255,0.95)',
                        borderColor: token.colorBorderSecondary
                    }"
                >
                    <!-- Card header -->
                    <div class="form-card-header">
                        <div class="form-card-icon" :style="{ background: token.colorPrimary }">
                            <SendOutlined />
                        </div>
                        <div>
                            <h2 class="form-card-title" :style="{ color: token.colorTextHeading }">
                                ផ្ញើសាររបស់អ្នក
                            </h2>
                            <p class="form-card-sub" :style="{ color: token.colorTextDescription }">
                                យើងនឹងឆ្លើយតបក្នុងរយៈពេល ២៤ ម៉ោង
                            </p>
                        </div>
                    </div>

                    <!-- Name + Email row -->
                    <div class="form-row-2">
                        <div class="form-group">
                            <label class="form-label" :style="{ color: token.colorTextDescription }">
                                ឈ្មោះ <span class="req" :style="{ color: token.colorPrimary }">*</span>
                            </label>
                            <div class="input-wrap" :class="{ focused: focus.name }">
                                <UserOutlined class="input-icon" :style="{ color: focus.name ? token.colorPrimary : token.colorTextDescription }" />
                                <input
                                    v-model="form.name"
                                    class="field-input"
                                    placeholder="ឈ្មោះរបស់អ្នក"
                                    :style="{
                                        background: 'transparent',
                                        color: token.colorTextHeading
                                    }"
                                    @focus="focus.name = true"
                                    @blur="focus.name = false"
                                />
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" :style="{ color: token.colorTextDescription }">
                                អ៊ីមែល <span class="req" :style="{ color: token.colorPrimary }">*</span>
                            </label>
                            <div class="input-wrap" :class="{ focused: focus.email }">
                                <MailOutlined class="input-icon" :style="{ color: focus.email ? token.colorPrimary : token.colorTextDescription }" />
                                <input
                                    v-model="form.email"
                                    type="email"
                                    class="field-input"
                                    placeholder="your@email.com"
                                    :style="{
                                        background: 'transparent',
                                        color: token.colorTextHeading
                                    }"
                                    @focus="focus.email = true"
                                    @blur="focus.email = false"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Subject -->
                    <div class="form-group">
                        <label class="form-label" :style="{ color: token.colorTextDescription }">
                            ប្រធានបទ
                        </label>
                        <div class="input-wrap" :class="{ focused: focus.subject }">
                            <FileTextOutlined class="input-icon" :style="{ color: focus.subject ? token.colorPrimary : token.colorTextDescription }" />
                            <input
                                v-model="form.subject"
                                class="field-input"
                                placeholder="ប្រធានបទនៃសារ"
                                :style="{
                                    background: 'transparent',
                                    color: token.colorTextHeading
                                }"
                                @focus="focus.subject = true"
                                @blur="focus.subject = false"
                            />
                        </div>
                    </div>

                    <!-- Message -->
                    <div class="form-group">
                        <label class="form-label" :style="{ color: token.colorTextDescription }">
                            សារ <span class="req" :style="{ color: token.colorPrimary }">*</span>
                        </label>
                        <div class="input-wrap textarea-wrap" :class="{ focused: focus.message }">
                            <MessageOutlined class="input-icon textarea-icon" :style="{ color: focus.message ? token.colorPrimary : token.colorTextDescription }" />
                            <textarea
                                v-model="form.message"
                                class="field-input field-textarea"
                                placeholder="សរសេរសាររបស់អ្នកនៅទីនេះ..."
                                rows="5"
                                :style="{
                                    background: 'transparent',
                                    color: token.colorTextHeading
                                }"
                                @focus="focus.message = true"
                                @blur="focus.message = false"
                            ></textarea>
                        </div>
                    </div>

                    <!-- Submit -->
                    <button
                        class="submit-btn"
                        :class="{ sending }"
                        :style="{ background: token.colorPrimary }"
                        :disabled="sending"
                        @click="handleSubmit"
                    >
                        <LoadingOutlined v-if="sending" class="btn-spin" />
                        <SendOutlined v-else />
                        <span>{{ sending ? 'កំពុងផ្ញើ...' : 'ផ្ញើសារ' }}</span>
                    </button>

                    <!-- Success toast -->
                    <transition name="fade-up">
                        <div
                            v-if="sent"
                            class="success-toast"
                            :style="{ background: '#f0fdf4', borderColor: '#bbf7d0' }"
                        >
                            <CheckCircleFilled style="color:#16a34a; font-size:18px" />
                            <span style="color:#15803d; font-weight:700">
                                សារត្រូវបានផ្ញើដោយជោគជ័យ! យើងនឹងឆ្លើយតបឆាប់ៗ។
                            </span>
                        </div>
                    </transition>

                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { theme, message } from 'ant-design-vue'
import {
    MailOutlined, PhoneOutlined, ClockCircleOutlined,
    EnvironmentOutlined, SendOutlined, UserOutlined,
    FileTextOutlined, MessageOutlined, LoadingOutlined,
    CheckCircleFilled, FacebookFilled, YoutubeFilled,
    TwitterOutlined, LinkedinFilled
} from '@ant-design/icons-vue'
import { isDarkMode } from '@/theme/store/theme'

const { useToken } = theme
const { token }    = useToken()

// ── Contact items ────────────────────────────
const contactItems = [
    {
        icon:  MailOutlined,
        color: '#2d9bd9',
        label: 'អ៊ីមែល',
        value: 'support@nmu.edu.kh',
        sub:   'ឆ្លើយតបក្នុងរយៈពេល ២៤ ម៉ោង',
    },
    {
        icon:  PhoneOutlined,
        color: '#16a34a',
        label: 'លេខទូរស័ព្ទ',
        value: '+855 23 XXX XXX',
        sub:   null,
    },
    {
        icon:  ClockCircleOutlined,
        color: '#d97706',
        label: 'ម៉ោងធ្វើការ',
        value: 'ច័ន្ទ – អាទិត្យ',
        sub:   '8:00 ព្រឹក – 8:00 យប់',
    },
]

const socials = [
    { name: 'Facebook',  icon: FacebookFilled,  color: '#1877f2', href: '#' },
    { name: 'YouTube',   icon: YoutubeFilled,   color: '#ef4444', href: '#' },
    { name: 'Twitter',   icon: TwitterOutlined, color: '#253982', href: '#' },
    { name: 'LinkedIn',  icon: LinkedinFilled,  color: '#0a66c2', href: '#' },
]

// ── Form state ───────────────────────────────
const form = reactive({ name: '', email: '', subject: '', message: '' })
const focus   = reactive({ name: false, email: false, subject: false, message: false })
const sending = ref(false)
const sent    = ref(false)

const handleSubmit = async () => {
    if (!form.name || !form.email || !form.message) {
        message.error('សូមបំពេញព័ត៌មានដែលត្រូវការ')
        return
    }
    sending.value = true
    await new Promise(r => setTimeout(r, 1400))
    sending.value = false
    sent.value    = true
    Object.assign(form, { name: '', email: '', subject: '', message: '' })
    setTimeout(() => sent.value = false, 5000)
}
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,700;0,800;1,700&display=swap');

/* ════════════════════════════════════
   ROOT
════════════════════════════════════ */
.contact-root {
    min-height: 100vh;
    font-family: 'Kantumruy Pro', sans-serif;
    padding: 120px 0 100px;
    position: relative;
    overflow: hidden;
}

.content-limit {
    max-width: 1280px;
    margin: 0 auto;
    padding: 0 32px;
    position: relative;
    z-index: 1;
}

/* ── Ambient ── */
.bg-orb {
    position: absolute;
    border-radius: 50%;
    filter: blur(110px);
    pointer-events: none;
    z-index: 0;
}
.orb-a {
    width: 700px; height: 700px;
    top: -200px; right: -150px;
    background: rgba(59, 130, 246, 0.11);
}
.orb-a.dark { background: rgba(59, 130, 246, 0.05); }
.orb-b {
    width: 500px; height: 500px;
    bottom: 0; left: -120px;
    background: rgba(16, 185, 129, 0.08);
}
.orb-b.dark { background: rgba(16, 185, 129, 0.04); }

.bg-grid {
    position: absolute; inset: 0;
    background-image:
        linear-gradient(rgba(99, 102, 241, 0.03) 1px, transparent 1px),
        linear-gradient(90deg, rgba(99, 102, 241, 0.03) 1px, transparent 1px);
    background-size: 52px 52px;
    pointer-events: none; z-index: 0;
}
.bg-grid.dark {
    background-image:
        linear-gradient(rgba(99, 102, 241, 0.055) 1px, transparent 1px),
        linear-gradient(90deg, rgba(99, 102, 241, 0.055) 1px, transparent 1px);
}

/* ════════════════════════════════════
   HERO
════════════════════════════════════ */
.hero-block {
    text-align: center;
    max-width: 640px;
    margin: 0 auto 72px;
}

.hero-label {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 3px;
    margin-bottom: 20px;
}
.label-dot {
    width: 7px; height: 7px;
    border-radius: 50%;
    animation: pulse 2s ease infinite;
}
@keyframes pulse {
    0%, 100% { opacity: 1; transform: scale(1); }
    50%       { opacity: 0.45; transform: scale(0.75); }
}

.hero-title {
    font-family: 'Playfair Display', 'Kantumruy Pro', serif;
    font-size: clamp(38px, 5vw, 60px);
    font-weight: 800;
    line-height: 1.2;
    margin: 0 0 18px;
}
.title-em { font-style: italic; }

.hero-sub {
    font-size: 17px;
    line-height: 1.9;
    margin: 0;
}

/* ════════════════════════════════════
   GRID
════════════════════════════════════ */
.main-grid {
    display: grid;
    grid-template-columns: 420px 1fr;
    gap: 36px;
    align-items: start;
}

/* ════════════════════════════════════
   INFO COLUMN
════════════════════════════════════ */
.info-column {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

/* Info card */
.info-card {
    display: flex;
    align-items: flex-start;
    gap: 18px;
    padding: 22px 24px;
    border-radius: v-bind('token.borderRadiusLG + "px"');
    border: 1px solid;
    backdrop-filter: blur(16px);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    animation: cardIn 0.5s ease both;
}
@keyframes cardIn {
    from { opacity: 0; transform: translateY(20px); }
    to   { opacity: 1; transform: translateY(0); }
}
.info-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 16px 40px -8px rgba(0,0,0,0.1);
}

.info-icon-wrap {
    width: 52px; height: 52px; flex-shrink: 0;
    border-radius: v-bind('token.borderRadius + "px"');
    display: flex; align-items: center; justify-content: center;
    transition: transform 0.3s ease;
}
.info-card:hover .info-icon-wrap { transform: scale(1.1) rotate(-5deg); }
.info-icon { font-size: 22px; }

.info-text  { flex: 1; min-width: 0; }
.info-label { font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px; }
.info-value { font-size: 16px; font-weight: 700; margin-bottom: 2px; }
.info-sub   { font-size: 12px; }

/* Address card */
.address-card {
    display: flex;
    align-items: center;
    gap: 18px;
    padding: 22px 24px;
    border-radius: v-bind('token.borderRadiusLG + "px"');
    border: 1px solid;
    backdrop-filter: blur(16px);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    animation: cardIn 0.5s ease both;
    animation-delay: 240ms;
}
.address-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 16px 40px -8px rgba(0,0,0,0.1);
}
.address-map-pin {
    position: relative;
    width: 52px; height: 52px; flex-shrink: 0;
    display: flex; align-items: center; justify-content: center;
}
.pin-icon {
    width: 52px; height: 52px;
    border-radius: v-bind('token.borderRadius + "px"');
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-size: 22px;
    position: relative; z-index: 1;
}
.pin-pulse {
    position: absolute; inset: -6px;
    border-radius: 22px;
    animation: ripple 2.5s ease infinite;
}
@keyframes ripple {
    0%   { transform: scale(0.85); opacity: 0.6; }
    100% { transform: scale(1.3);  opacity: 0; }
}
.address-title { font-size: 15px; font-weight: 800; margin-bottom: 4px; }
.address-line  { font-size: 13px; }

/* Social */
.social-card {
    padding: 22px 24px;
    border-radius: v-bind('token.borderRadiusLG + "px"');
    border: 1px solid;
    backdrop-filter: blur(16px);
    animation: cardIn 0.5s ease both;
    animation-delay: 320ms;
}
.social-label {
    font-size: 11px; font-weight: 800;
    text-transform: uppercase; letter-spacing: 1px;
    margin-bottom: 14px;
}
.social-row { display: flex; gap: 12px; }
.social-btn {
    width: 44px; height: 44px;
    border-radius: v-bind('token.borderRadius + "px"');
    display: flex; align-items: center; justify-content: center;
    font-size: 20px;
    text-decoration: none;
    transition: transform 0.25s ease, opacity 0.2s ease;
}
.social-btn:hover { transform: translateY(-4px) scale(1.1); opacity: 0.85; }

/* ════════════════════════════════════
   FORM CARD
════════════════════════════════════ */
.form-card {
    border: 1px solid;
    border-radius: v-bind('token.borderRadiusLG * 3 + "px"');
    padding: 44px;
    backdrop-filter: blur(20px);
    box-shadow: 0 24px 60px -16px rgba(0,0,0,0.1);
    animation: formIn 0.6s ease both;
    animation-delay: 100ms;
}
@keyframes formIn {
    from { opacity: 0; transform: translateY(28px); }
    to   { opacity: 1; transform: translateY(0); }
}

/* Card header */
.form-card-header {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 36px;
    padding-bottom: 28px;
    border-bottom: 1px solid rgba(128,128,128,0.12);
}
.form-card-icon {
    width: 52px; height: 52px; flex-shrink: 0;
    border-radius: v-bind('token.borderRadius + "px"');
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-size: 22px;
}
.form-card-title {
    font-size: 22px; font-weight: 800;
    margin: 0 0 4px;
}
.form-card-sub { font-size: 13px; margin: 0; }

/* 2-col form row */
.form-row-2 {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 20px;
}

/* Form group */
.form-group { margin-bottom: 20px; }
.form-label {
    display: block;
    font-size: 12px; font-weight: 800;
    text-transform: uppercase; letter-spacing: 0.6px;
    margin-bottom: 8px;
}
.req { margin-left: 2px; }

/* Input wrap */
.input-wrap {
    display: flex;
    align-items: center;
    gap: 12px;
    border: 1.5px solid rgba(128,128,128,0.2);
    border-radius: v-bind('token.borderRadius + "px"');
    padding: 0 16px;
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
    background: rgba(128,128,128,0.04);
}
.input-wrap.focused {
    border-color: v-bind('token.colorPrimary');
    box-shadow: 0 0 0 3px v-bind('token.colorPrimary + "22"');
}
.input-icon { font-size: 16px; flex-shrink: 0; transition: color 0.2s ease; }

.field-input {
    flex: 1; border: none; outline: none;
    padding: 14px 0;
    font-size: 15px;
    font-family: 'Kantumruy Pro', sans-serif;
    font-weight: 500;
    width: 100%;
}
.field-input::placeholder { opacity: 0.4; }

.textarea-wrap { align-items: flex-start; padding-top: 14px; }
.textarea-icon { margin-top: 2px; }
.field-textarea {
    resize: vertical;
    min-height: 120px;
    padding: 0 0 14px;
    line-height: 1.7;
}

/* Submit */
.submit-btn {
    width: 100%;
    height: 56px;
    border: none; border-radius: v-bind('token.borderRadius + "px"');
    color: #fff;
    font-size: 16px; font-weight: 700;
    font-family: 'Kantumruy Pro', sans-serif;
    cursor: pointer;
    display: flex; align-items: center; justify-content: center; gap: 10px;
    transition: opacity 0.2s ease, transform 0.25s ease;
    margin-top: 4px;
}
.submit-btn:hover:not(:disabled) {
    opacity: 0.88;
    transform: translateY(-3px);
    box-shadow: 0 14px 28px -6px v-bind('token.colorPrimary + "60"');
}
.submit-btn:active:not(:disabled) { transform: translateY(-1px); }
.submit-btn:disabled { opacity: 0.65; cursor: not-allowed; }

.btn-spin { animation: spin 0.8s linear infinite; }
@keyframes spin {
    from { transform: rotate(0deg); }
    to   { transform: rotate(360deg); }
}

/* Success toast */
.success-toast {
    display: flex; align-items: center; gap: 12px;
    margin-top: 16px;
    padding: 14px 18px;
    border-radius: v-bind('token.borderRadius + "px"'); border: 1px solid;
    font-size: 14px;
}

/* Transition */
.fade-up-enter-active { transition: all 0.4s ease; }
.fade-up-leave-active { transition: all 0.3s ease; }
.fade-up-enter-from  { opacity: 0; transform: translateY(10px); }
.fade-up-leave-to    { opacity: 0; transform: translateY(-6px); }

/* ════════════════════════════════════
   RESPONSIVE
════════════════════════════════════ */
@media (max-width: 1024px) {
    .main-grid { grid-template-columns: 1fr; }
    .info-column {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
    }
    .social-card { grid-column: span 2; }
}

@media (max-width: 640px) {
    .contact-root   { padding: 100px 0 64px; }
    .content-limit  { padding: 0 20px; }
    .hero-title     { font-size: 38px; }
    .info-column    { grid-template-columns: 1fr; }
    .social-card    { grid-column: auto; }
    .form-card      { padding: 28px 22px; }
    .form-row-2     { grid-template-columns: 1fr; }
}
</style>







