<template>
    <Head :title="t('contact.page_title')" />
    <Master>
        <div class="contact-root" :style="{ background: token.colorBgLayout }">

            <!-- ░░ Ambient ░░ -->
            <div class="bg-orb orb-a" :class="{ dark: isDarkMode }"></div>
            <div class="bg-orb orb-b" :class="{ dark: isDarkMode }"></div>
            <div class="bg-grid" :class="{ dark: isDarkMode }"></div>

            <!-- ════════════════════════════
                 HERO HEADER
            ════════════════════════════ -->
            <section class="hero-section">
                <div class="hero-inner">
                    <div class="hero-label" :style="{ color: token.colorPrimary }">
                        <span class="label-dot" :style="{ background: token.colorPrimary }"></span>
                        {{ t('contact.hero_label') }}
                        <span class="label-dot" :style="{ background: token.colorPrimary }"></span>
                    </div>
                    <h1 class="hero-title">
                        {{ t('contact.hero_title') }}
                        <em class="title-em" :style="{ color: token.colorPrimary }">{{ t('contact.hero_title_em') }}</em>
                    </h1>
                    <p class="hero-sub" :style="{ color: token.colorTextDescription }">
                        {{ t('contact.hero_sub_1') }}<br />
                        {{ t('contact.hero_sub_2') }}
                    </p>

                    <!-- Quick stat pills -->
                    <div class="hero-pills">
                        <div class="stat-pill" :style="{ background: token.colorFillSecondary }">
                            <ClockCircleOutlined :style="{ color: token.colorPrimary }" />
                            <span :style="{ color: token.colorTextHeading }">{{ t('contact.pill_1') }}</span>
                        </div>
                        <div class="stat-pill" :style="{ background: token.colorFillSecondary }">
                            <CheckCircleOutlined :style="{ color: '#16a34a' }" />
                            <span :style="{ color: token.colorTextHeading }">{{ t('contact.pill_2') }}</span>
                        </div>
                        <div class="stat-pill" :style="{ background: token.colorFillSecondary }">
                            <TeamOutlined :style="{ color: '#d97706' }" />
                            <span :style="{ color: token.colorTextHeading }">{{ t('contact.pill_3') }}</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ════════════════════════════
                 CARDS + FORM
            ════════════════════════════ -->
            <section class="body-section">
                <div class="content-limit">
                    <div class="body-grid">

                        <!-- ── Info column ── -->
                        <div class="info-col">

                            <!-- contact cards -->
                            <div
                                v-for="(card, i) in infoCards"
                                :key="i"
                                class="info-card"
                                :style="{
                                    background: isDarkMode
                                        ? 'rgba(15,23,42,0.65)'
                                        : 'rgba(255,255,255,0.92)',
                                    borderColor: token.colorBorderSecondary,
                                    '--delay': `${i * 80}ms`
                                }"
                            >
                                <div class="card-icon-ring"
                                    :style="{ background: card.color + '18' }">
                                    <component
                                        :is="card.icon"
                                        class="card-icon"
                                        :style="{ color: card.color }"
                                    />
                                    <div class="icon-ping"
                                        :style="{ background: card.color + '30' }"></div>
                                </div>
                                <div class="card-body-text">
                                    <div class="card-label"
                                        :style="{ color: token.colorTextDescription }">
                                        {{ card.label }}
                                    </div>
                                    <div
                                        v-for="(line, li) in card.lines"
                                        :key="li"
                                        class="card-value"
                                        :style="{ color: token.colorTextHeading }"
                                    >{{ line }}</div>
                                    <div v-if="card.note" class="card-note"
                                        :style="{ color: token.colorTextDescription }">
                                        {{ card.note }}
                                    </div>
                                </div>
                                <!-- Hover accent bar -->
                                <div class="card-bar" :style="{ background: card.color }"></div>
                            </div>

                            <!-- Social block -->
                            <div
                                class="social-block"
                                :style="{
                                    background: isDarkMode
                                        ? 'rgba(15,23,42,0.65)'
                                        : 'rgba(255,255,255,0.92)',
                                    borderColor: token.colorBorderSecondary
                                }"
                            >
                                <div class="social-label"
                                    :style="{ color: token.colorTextDescription }">
                                    {{ t('contact.social_title') }}
                                </div>
                                <div class="social-row">
                                    <a
                                        v-for="s in socials"
                                        :key="s.name"
                                        :href="s.href"
                                        class="social-btn"
                                        :style="{ background: s.color + '15', color: s.color }"
                                        target="_blank"
                                    >
                                        <component :is="s.icon" />
                                        <span>{{ s.name }}</span>
                                    </a>
                                </div>
                            </div>

                            <!-- Hours block -->
                            <div
                                class="hours-block"
                                :style="{
                                    background: `linear-gradient(135deg, ${token.colorPrimary}14, ${token.colorPrimary}06)`,
                                    borderColor: token.colorPrimary + '28'
                                }"
                            >
                                <div class="hours-icon" :style="{ color: token.colorPrimary }">
                                    <ClockCircleOutlined style="font-size:28px" />
                                </div>
                                <div class="hours-text">
                                    <div class="hours-title"
                                        :style="{ color: token.colorTextHeading }">
                                        {{ t('contact.hours_title') }}
                                    </div>
                                    <div class="hours-line"
                                        :style="{ color: token.colorTextDescription }">
                                        {{ t('contact.hours_days') }}
                                    </div>
                                    <div class="hours-time"
                                        :style="{ color: token.colorPrimary }">
                                        {{ t('contact.hours_time') }}
                                    </div>
                                </div>
                            </div>

                        </div>

                        <!-- ── Form card ── -->
                        <div
                            class="form-card"
                            :style="{
                                background: isDarkMode
                                    ? 'rgba(15,23,42,0.7)'
                                    : 'rgba(255,255,255,0.96)',
                                borderColor: token.colorBorderSecondary
                            }"
                        >
                            <!-- Form header -->
                            <div class="form-header">
                                <div class="form-header-icon"
                                    :style="{ background: token.colorPrimary }">
                                    <SendOutlined />
                                </div>
                                <div>
                                    <h2 class="form-title"
                                        :style="{ color: token.colorTextHeading }">
                                        {{ t('contact.form_title') }}
                                    </h2>
                                    <p class="form-sub"
                                        :style="{ color: token.colorTextDescription }">
                                        {{ t('contact.form_sub') }}
                                    </p>
                                </div>
                            </div>

                            <!-- Name + Phone -->
                            <div class="row-2">
                                <div class="f-group">
                                    <label class="f-label"
                                        :style="{ color: token.colorTextDescription }">
                                        {{ t('contact.form_label_name') }}
                                        <span class="req" :style="{ color: token.colorPrimary }">*</span>
                                    </label>
                                    <div class="f-input-wrap"
                                        :class="{ focused: focus.name }"
                                        :style="{ borderColor: focus.name ? token.colorPrimary : token.colorBorderSecondary }">
                                        <UserOutlined class="f-icon"
                                            :style="{ color: focus.name ? token.colorPrimary : token.colorTextDescription }" />
                                        <input
                                            v-model="form.name"
                                            class="f-input"
                                            :placeholder="t('contact.form_ph_name')"
                                            :style="{ color: token.colorTextHeading }"
                                            @focus="focus.name = true"
                                            @blur="focus.name = false"
                                        />
                                    </div>
                                </div>
                                <div class="f-group">
                                    <label class="f-label"
                                        :style="{ color: token.colorTextDescription }">
                                        {{ t('contact.form_label_phone') }}
                                    </label>
                                    <div class="f-input-wrap"
                                        :class="{ focused: focus.phone }"
                                        :style="{ borderColor: focus.phone ? token.colorPrimary : token.colorBorderSecondary }">
                                        <PhoneOutlined class="f-icon"
                                            :style="{ color: focus.phone ? token.colorPrimary : token.colorTextDescription }" />
                                        <input
                                            v-model="form.phone"
                                            class="f-input"
                                            :placeholder="t('contact.form_ph_phone')"
                                            :style="{ color: token.colorTextHeading }"
                                            @focus="focus.phone = true"
                                            @blur="focus.phone = false"
                                        />
                                    </div>
                                </div>
                            </div>

                            <!-- Email -->
                            <div class="f-group">
                                <label class="f-label"
                                    :style="{ color: token.colorTextDescription }">
                                    {{ t('contact.form_label_email') }}
                                </label>
                                <div class="f-input-wrap"
                                    :class="{ focused: focus.email }"
                                    :style="{ borderColor: focus.email ? token.colorPrimary : token.colorBorderSecondary }">
                                    <MailOutlined class="f-icon"
                                        :style="{ color: focus.email ? token.colorPrimary : token.colorTextDescription }" />
                                    <input
                                        v-model="form.email"
                                        type="email"
                                        class="f-input"
                                        :placeholder="t('contact.form_ph_email')"
                                        :style="{ color: token.colorTextHeading }"
                                        @focus="focus.email = true"
                                        @blur="focus.email = false"
                                    />
                                </div>
                            </div>

                            <!-- Topic select -->
                            <div class="f-group">
                                <label class="f-label"
                                    :style="{ color: token.colorTextDescription }">
                                    {{ t('contact.form_label_topic') }}
                                    <span class="req" :style="{ color: token.colorPrimary }">*</span>
                                </label>
                                <div class="f-select-wrap"
                                    :style="{ borderColor: token.colorBorderSecondary }">
                                    <AppstoreOutlined class="f-icon"
                                        :style="{ color: token.colorTextDescription }" />
                                    <a-select
                                        v-model:value="form.topic"
                                        :placeholder="t('contact.form_ph_topic')"
                                        :bordered="false"
                                        size="large"
                                        class="topic-select"
                                        :style="{ color: token.colorTextHeading }"
                                    >
                                        <a-select-option value="info">
                                            {{ t('contact.topic_info') }}
                                        </a-select-option>
                                        <a-select-option value="register">
                                            {{ t('contact.topic_register') }}
                                        </a-select-option>
                                        <a-select-option value="tech">
                                            {{ t('contact.topic_tech') }}
                                        </a-select-option>
                                        <a-select-option value="other">
                                            {{ t('contact.topic_other') }}
                                        </a-select-option>
                                    </a-select>
                                </div>
                            </div>

                            <!-- Message -->
                            <div class="f-group">
                                <label class="f-label"
                                    :style="{ color: token.colorTextDescription }">
                                    {{ t('contact.form_label_msg') }}
                                    <span class="req" :style="{ color: token.colorPrimary }">*</span>
                                </label>
                                <div class="f-input-wrap f-textarea-wrap"
                                    :class="{ focused: focus.message }"
                                    :style="{ borderColor: focus.message ? token.colorPrimary : token.colorBorderSecondary }">
                                    <MessageOutlined class="f-icon f-icon-top"
                                        :style="{ color: focus.message ? token.colorPrimary : token.colorTextDescription }" />
                                    <textarea
                                        v-model="form.message"
                                        class="f-input f-textarea"
                                        :placeholder="t('contact.form_ph_msg')"
                                        rows="5"
                                        :style="{ color: token.colorTextHeading }"
                                        @focus="focus.message = true"
                                        @blur="focus.message = false"
                                    ></textarea>
                                </div>
                                <div class="char-count"
                                    :style="{ color: token.colorTextDescription }">
                                    {{ form.message.length }} / 500
                                </div>
                            </div>

                            <!-- Submit -->
                            <button
                                class="submit-btn"
                                :style="{ background: token.colorPrimary }"
                                :disabled="sending"
                                @click="handleSubmit"
                            >
                                <LoadingOutlined v-if="sending" class="spin-icon" />
                                <SendOutlined v-else />
                                <span>{{ sending ? t('contact.btn_sending') : t('contact.btn_send') }}</span>
                            </button>

                            <!-- Success -->
                            <transition name="fade-rise">
                                <div v-if="sent" class="success-banner">
                                    <CheckCircleFilled style="color:#16a34a; font-size:20px" />
                                    <div>
                                        <div class="success-title">{{ t('contact.success_title') }}</div>
                                        <div class="success-sub">
                                            {{ t('contact.success_sub') }}
                                        </div>
                                    </div>
                                </div>
                            </transition>
                        </div>

                    </div>
                </div>
            </section>

            <!-- ════════════════════════════
                 MAP SECTION
            ════════════════════════════ -->
            <section class="map-section">
                <div class="content-limit">
                    <div class="map-header">
                        <div class="map-eyebrow"
                            :style="{ color: token.colorPrimary }">
                            <EnvironmentOutlined /> {{ t('contact.map_eyebrow') }}
                        </div>
                        <h2 class="map-title"
                            :style="{ color: token.colorTextHeading }">
                            {{ t('contact.map_title') }}
                        </h2>
                        <p class="map-sub"
                            :style="{ color: token.colorTextDescription }">
                            {{ t('contact.map_sub') }}
                        </p>
                    </div>

                    <div
                        class="map-frame"
                        :style="{
                            borderColor: token.colorBorderSecondary,
                            background: isDarkMode ? 'rgba(15,23,42,0.6)' : '#f1f5f9'
                        }"
                    >
                        <iframe
                            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d1263.3023596065823!2d102.92760612856866!3d13.579720295196866!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x311ae76384bcac2d%3A0x6ae37e3dcb70f17f!2z4Z6f4Z624Z6A4Z6b4Z6c4Z634Z6R4Z-S4Z6Z4Z624Z6b4Z-Q4Z6Z4Z6H4Z624Z6P4Z634Z6Y4Z624Z6T4Z6H4Z-Q4Z6Z!5e1!3m2!1skm!2skh!4v1773809192550!5m2!1skm!2skh"
                            class="map-iframe"
                            allowfullscreen=""
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                        ></iframe>

                        <!-- Map overlay card -->
                        <div
                            class="map-overlay-card"
                            :style="{
                                background: isDarkMode ? 'rgba(15,23,42,0.9)' : 'rgba(255,255,255,0.96)',
                                borderColor: token.colorBorderSecondary
                            }"
                        >
                            <div class="map-card-icon"
                                :style="{ background: token.colorPrimary }">
                                <EnvironmentFilled />
                            </div>
                            <div>
                                <div class="map-card-title"
                                    :style="{ color: token.colorTextHeading }">
                                    {{ t('contact.map_card_title') }}
                                </div>
                                <div class="map-card-addr"
                                    :style="{ color: token.colorTextDescription }">
                                    {{ t('contact.map_sub') }}
                                </div>
                                
                                <a
                                    href="https://maps.app.goo.gl/BGvbynbx6nbxb6W79"
                                    target="_blank"
                                    class="map-card-link"
                                >
                                    {{ t('contact.map_card_link') }}
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

        </div>
        <Footer />
    </Master>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { Head } from '@inertiajs/vue3'
import Master from '@/Layouts/Public/Master.vue'
import Footer from '@/Layouts/Footer.vue'
import {
    PhoneOutlined, MailOutlined, EnvironmentOutlined,
    EnvironmentFilled, FacebookFilled, SendOutlined,
    YoutubeFilled, UserOutlined, AppstoreOutlined,
    MessageOutlined, LoadingOutlined, CheckCircleFilled,
    CheckCircleOutlined, ClockCircleOutlined, TeamOutlined
} from '@ant-design/icons-vue'
import { theme, message } from 'ant-design-vue'
import { isDarkMode } from '@/theme/store/theme'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'

const { useToken } = theme
const { token }    = useToken()
const { t } = useI18n()

// ── Info cards data ──────────────────────────
const infoCards = computed(() => [
    {
        icon:  PhoneOutlined,
        color: '#2563eb',
        label: t('contact.info_phone'),
        lines: ['+៨៥៥ ៥៤ ៩៦៧ ១៦៨', '+៨៥៥ ១២ ៣៤៥ ៦៧៨'],
        note:  null,
    },
    {
        icon:  MailOutlined,
        color: '#7c3aed',
        label: t('contact.info_email'),
        lines: ['info@nmu.edu.kh', 'academic@nmu.edu.kh'],
        note:  t('contact.info_email_note'),
    },
    {
        icon:  EnvironmentOutlined,
        color: '#d97706',
        label: t('contact.info_location'),
        lines: [t('contact.info_loc_1')],
        note:  t('contact.info_loc_2'),
    },
])

const socials = [
    { name: 'Facebook', icon: FacebookFilled, color: '#1877f2', href: '#' },
    { name: 'Telegram', icon: SendOutlined,   color: '#0088cc', href: '#' },
    { name: 'YouTube',  icon: YoutubeFilled,  color: '#ef4444', href: '#' },
]

// ── Form ─────────────────────────────────────
const form = reactive({
    name: '', phone: '', email: '', topic: undefined, message: ''
})
const focus   = reactive({ name: false, phone: false, email: false, message: false })
const sending = ref(false)
const sent    = ref(false)

const handleSubmit = async () => {
    if (!form.name || !form.topic || !form.message) {
        message.error(t('contact.err_req'))
        return
    }
    sending.value = true
    await new Promise(r => setTimeout(r, 1500))
    sending.value = false
    sent.value    = true
    Object.assign(form, { name: '', phone: '', email: '', topic: undefined, message: '' })
    setTimeout(() => sent.value = false, 6000)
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
    position: relative;
    overflow-x: hidden;
}

.content-limit {
    max-width: 1360px;
    margin: 0 auto;
    padding: 0 40px;
}

/* ── Ambient ── */
.bg-orb {
    position: absolute; border-radius: 50%;
    filter: blur(120px); pointer-events: none; z-index: 0;
}
.orb-a {
    width: 800px; height: 800px; top: -200px; right: -200px;
    background: rgba(59, 130, 246, 0.1);
}
.orb-a.dark { background: rgba(59, 130, 246, 0.05); }
.orb-b {
    width: 600px; height: 600px; bottom: 10%; left: -180px;
    background: rgba(16, 185, 129, 0.08);
}
.orb-b.dark { background: rgba(16, 185, 129, 0.04); }
.bg-grid {
    position: absolute; inset: 0; z-index: 0; pointer-events: none;
    background-image:
        linear-gradient(rgba(99,102,241,0.035) 1px, transparent 1px),
        linear-gradient(90deg, rgba(99,102,241,0.035) 1px, transparent 1px);
    background-size: 52px 52px;
}
.bg-grid.dark {
    background-image:
        linear-gradient(rgba(99,102,241,0.06) 1px, transparent 1px),
        linear-gradient(90deg, rgba(99,102,241,0.06) 1px, transparent 1px);
}

/* ════════════════════════════════════
   HERO
════════════════════════════════════ */
.hero-section {
    position: relative; z-index: 1;
    padding: 130px 0 90px;
    text-align: center;
}
.hero-inner { max-width: 700px; margin: 0 auto; padding: 0 32px; }

.hero-label {
    display: inline-flex; align-items: center; gap: 12px;
    font-size: 11px; font-weight: 800;
    text-transform: uppercase; letter-spacing: 3px;
    margin-bottom: 22px;
}
.label-dot {
    width: 6px; height: 6px; border-radius: 50%;
    animation: pulse 2s ease infinite;
}
@keyframes pulse {
    0%,100% { opacity:1; transform:scale(1); }
    50%      { opacity:.4; transform:scale(.75); }
}

.hero-title {
    font-family: 'Playfair Display', 'Kantumruy Pro', serif;
    font-size: clamp(42px, 5.5vw, 68px);
    font-weight: 800; line-height: 1.2; margin: 0 0 20px;
    color: v-bind('token.colorTextHeading');
}
.title-em { font-style: italic; margin-left: 12px; }

.hero-sub {
    font-size: 17px; line-height: 1.9; margin: 0 0 36px;
}

.hero-pills {
    display: flex; justify-content: center; flex-wrap: wrap; gap: 12px;
}
.stat-pill {
    display: flex; align-items: center; gap: 8px;
    padding: 10px 20px; border-radius: 30px;
    font-size: 13px; font-weight: 600;
    backdrop-filter: blur(8px);
}

/* ════════════════════════════════════
   BODY SECTION
════════════════════════════════════ */
.body-section {
    position: relative; z-index: 1;
    padding-bottom: 80px;
}

.body-grid {
    display: grid;
    grid-template-columns: 380px 1fr;
    gap: 36px;
    align-items: start;
}

/* ════════════════════════════════════
   INFO COLUMN
════════════════════════════════════ */
.info-col {
    display: flex; flex-direction: column; gap: 16px;
    position: sticky; top: 110px;
}

/* Info card */
.info-card {
    position: relative;
    display: flex; align-items: flex-start; gap: 18px;
    padding: 24px 26px;
    border-radius: 22px; border: 1px solid;
    backdrop-filter: blur(18px); overflow: hidden;
    transition: transform 0.35s cubic-bezier(0.175,.885,.32,1.275),
                box-shadow 0.35s ease;
    animation: slideIn 0.5s ease both;
    animation-delay: var(--delay, 0ms);
}
@keyframes slideIn {
    from { opacity:0; transform:translateX(-20px); }
    to   { opacity:1; transform:translateX(0); }
}
.info-card:hover {
    transform: translateX(8px);
    box-shadow: 0 16px 40px -8px rgba(0,0,0,0.12);
}

/* accent bar */
.card-bar {
    position: absolute; left:0; top:0; bottom:0;
    width: 3px; border-radius: 0 3px 3px 0;
    transform: scaleY(0); transform-origin: bottom;
    transition: transform 0.35s ease;
}
.info-card:hover .card-bar { transform: scaleY(1); }

.card-icon-ring {
    position: relative;
    width: 56px; height: 56px; flex-shrink: 0;
    border-radius: 18px;
    display: flex; align-items: center; justify-content: center;
    transition: transform 0.3s ease;
}
.info-card:hover .card-icon-ring { transform: scale(1.1) rotate(-6deg); }
.card-icon { font-size: 24px; }

.icon-ping {
    position: absolute; inset: -5px;
    border-radius: 22px;
    animation: ping 2.8s ease infinite;
}
@keyframes ping {
    0%   { transform:scale(.9); opacity:.7; }
    100% { transform:scale(1.35); opacity:0; }
}

.card-body-text { flex:1; min-width:0; }
.card-label {
    font-size: 10px; font-weight: 800;
    text-transform: uppercase; letter-spacing: 1.2px;
    margin-bottom: 6px;
}
.card-value { font-size: 15px; font-weight: 700; line-height: 1.5; }
.card-note  { font-size: 12px; margin-top: 4px; }

/* Social block */
.social-block {
    padding: 22px 26px;
    border-radius: 22px; border: 1px solid;
    backdrop-filter: blur(18px);
    animation: slideIn 0.5s ease both;
    animation-delay: 240ms;
}
.social-label {
    font-size: 11px; font-weight: 800;
    text-transform: uppercase; letter-spacing: 1px;
    margin-bottom: 14px;
}
.social-row { display: flex; flex-direction: column; gap: 10px; }
.social-btn {
    display: flex; align-items: center; gap: 12px;
    padding: 10px 16px; border-radius: 14px;
    font-size: 14px; font-weight: 700;
    text-decoration: none;
    transition: transform 0.25s ease, opacity 0.2s ease;
}
.social-btn:hover { transform: translateX(6px); opacity: 0.85; }

/* Hours block */
.hours-block {
    display: flex; align-items: center; gap: 18px;
    padding: 22px 26px;
    border-radius: 22px; border: 1px solid;
    animation: slideIn 0.5s ease both;
    animation-delay: 320ms;
}
.hours-title { font-size: 15px; font-weight: 800; margin-bottom: 4px; }
.hours-line  { font-size: 13px; margin-bottom: 2px; }
.hours-time  { font-size: 14px; font-weight: 800; }

/* ════════════════════════════════════
   FORM CARD
════════════════════════════════════ */
.form-card {
    border: 1px solid; border-radius: 30px;
    padding: 52px 52px 44px;
    backdrop-filter: blur(22px);
    box-shadow: 0 28px 64px -20px rgba(0,0,0,0.1);
    animation: formIn 0.6s ease both;
    animation-delay: 120ms;
}
@keyframes formIn {
    from { opacity:0; transform:translateY(28px); }
    to   { opacity:1; transform:translateY(0); }
}

/* Form header */
.form-header {
    display: flex; align-items: center; gap: 18px;
    margin-bottom: 40px; padding-bottom: 32px;
    border-bottom: 1px solid rgba(128,128,128,0.12);
}
.form-header-icon {
    width: 56px; height: 56px; flex-shrink: 0;
    border-radius: 18px;
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-size: 24px;
}
.form-title { font-size: 24px; font-weight: 800; margin: 0 0 5px; }
.form-sub   { font-size: 13px; margin: 0; }

/* 2-col row */
.row-2 {
    display: grid; grid-template-columns: 1fr 1fr;
    gap: 20px; margin-bottom: 20px;
}

/* Form group */
.f-group { margin-bottom: 20px; }
.f-label {
    display: block; font-size: 11px; font-weight: 800;
    text-transform: uppercase; letter-spacing: 0.6px;
    margin-bottom: 8px;
}
.req { margin-left: 3px; }

/* Input wrap */
.f-input-wrap {
    display: flex; align-items: center; gap: 12px;
    border: 1.5px solid; border-radius: 14px;
    padding: 0 16px;
    background: rgba(128,128,128,0.04);
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
}
.f-input-wrap.focused {
    box-shadow: 0 0 0 3px v-bind('token.colorPrimary + "22"');
}
.f-textarea-wrap { align-items: flex-start; padding-top: 14px; }

.f-icon     { font-size: 16px; flex-shrink: 0; transition: color 0.2s; }
.f-icon-top { margin-top: 2px; }

.f-input {
    flex:1; border:none; outline:none; background:transparent;
    padding: 14px 0; font-size: 15px;
    font-family: 'Kantumruy Pro', sans-serif;
    font-weight: 500; width: 100%;
}
.f-input::placeholder { opacity: .4; }

.f-textarea {
    resize: vertical; min-height: 110px;
    padding: 0 0 14px; line-height: 1.75;
}

/* Select wrap */
.f-select-wrap {
    display: flex; align-items: center; gap: 12px;
    border: 1.5px solid; border-radius: 14px;
    padding: 0 0 0 16px;
    background: rgba(128,128,128,0.04);
}
.topic-select { flex:1; }
.topic-select :deep(.ant-select-selector) {
    border: none !important; box-shadow: none !important;
    background: transparent !important; padding-left: 0 !important;
    font-family: 'Kantumruy Pro', sans-serif; font-size: 15px;
    height: 50px !important;
}
.topic-select :deep(.ant-select-selection-item),
.topic-select :deep(.ant-select-selection-placeholder) {
    line-height: 50px !important;
}

/* Char count */
.char-count {
    text-align: right; font-size: 11px;
    margin-top: 6px; font-weight: 600;
}

/* Submit */
.submit-btn {
    width: 100%; height: 58px;
    border: none; border-radius: 18px;
    color: #fff; font-size: 16px; font-weight: 800;
    font-family: 'Kantumruy Pro', sans-serif;
    cursor: pointer; display: flex; align-items: center;
    justify-content: center; gap: 12px;
    transition: opacity .2s, transform .25s ease, box-shadow .25s ease;
    margin-top: 8px;
}
.submit-btn:hover:not(:disabled) {
    opacity: .88; transform: translateY(-3px);
    box-shadow: 0 16px 32px -8px v-bind('token.colorPrimary + "55"');
}
.submit-btn:active:not(:disabled) { transform: translateY(-1px); }
.submit-btn:disabled { opacity: .6; cursor: not-allowed; }

.spin-icon { animation: spin .8s linear infinite; }
@keyframes spin { to { transform:rotate(360deg); } }

/* Success */
.success-banner {
    display: flex; align-items: flex-start; gap: 14px;
    margin-top: 18px; padding: 18px 20px;
    background: #f0fdf4; border: 1px solid #bbf7d0;
    border-radius: 16px;
}
.success-title { font-size: 15px; font-weight: 800; color: #15803d; }
.success-sub   { font-size: 13px; color: #16a34a; margin-top: 2px; }

.fade-rise-enter-active { transition: all .4s ease; }
.fade-rise-leave-active { transition: all .3s ease; }
.fade-rise-enter-from   { opacity:0; transform:translateY(10px); }
.fade-rise-leave-to     { opacity:0; transform:translateY(-6px); }

/* ════════════════════════════════════
   MAP SECTION
════════════════════════════════════ */
.map-section {
    position: relative; z-index:1;
    padding: 60px 0 100px;
}
.map-header {
    text-align: center; margin-bottom: 48px;
}
.map-eyebrow {
    display: inline-flex; align-items: center; gap: 8px;
    font-size: 12px; font-weight: 800;
    text-transform: uppercase; letter-spacing: 2px;
    margin-bottom: 14px;
}
.map-title {
    font-family: 'Playfair Display', serif;
    font-size: clamp(28px, 3.5vw, 42px); font-weight: 800;
    margin: 0 0 12px;
}
.map-sub { font-size: 15px; margin: 0; }

.map-frame {
    position: relative; border-radius: 28px;
    overflow: hidden; height: 480px;
    border: 1px solid;
    box-shadow: 0 24px 60px -16px rgba(0,0,0,0.12);
}
.map-iframe {
    width: 100%; height: 100%; border: none; display: block;
    filter: v-bind('isDarkMode ? "invert(0.9) hue-rotate(180deg)" : "none"');
    transition: filter 0.4s ease;
}

/* Map overlay card */
.map-overlay-card {
    position: absolute; bottom: 24px; left: 24px;
    display: flex; align-items: flex-start; gap: 14px;
    padding: 20px 24px; border-radius: 20px;
    border: 1px solid;
    backdrop-filter: blur(20px);
    box-shadow: 0 8px 32px rgba(0,0,0,0.12);
    max-width: 320px;
}
.map-card-icon {
    width: 44px; height: 44px; flex-shrink: 0;
    border-radius: 14px;
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-size: 20px;
}
.map-card-title { font-size: 15px; font-weight: 800; margin-bottom: 4px; }
.map-card-addr  { font-size: 12px; line-height: 1.6; margin-bottom: 10px; }
.map-card-link  {
    font-size: 13px; font-weight: 700; text-decoration: none;
    transition: opacity .2s;
}
.map-card-link:hover { opacity: .75; }

/* ════════════════════════════════════
   RESPONSIVE
════════════════════════════════════ */
@media (max-width: 1100px) {
    .body-grid { grid-template-columns: 1fr; }
    .info-col  { position: static; display: grid; grid-template-columns: repeat(2,1fr); }
    .hours-block { grid-column: span 2; }
}

@media (max-width: 768px) {
    .content-limit  { padding: 0 20px; }
    .hero-section   { padding: 100px 0 64px; }
    .info-col       { grid-template-columns: 1fr; }
    .hours-block    { grid-column: auto; }
    .form-card      { padding: 30px 22px; }
    .row-2          { grid-template-columns: 1fr; }
    .map-frame      { height: 360px; }
    .map-overlay-card { display: none; }
}
</style>