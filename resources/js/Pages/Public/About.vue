<template>
    <Head :title="t('about.page_title')" />
    <Master>
        <div class="about-root">

            <!-- ░░ Ambient ░░ -->
            <div class="bg-orb orb-a" :class="{ dark: isDarkMode }"></div>
            <div class="bg-orb orb-b" :class="{ dark: isDarkMode }"></div>
            <div class="bg-orb orb-c" :class="{ dark: isDarkMode }"></div>
            <div class="bg-grid" :class="{ dark: isDarkMode }"></div>

            <!-- ════════════════════════════
                 HERO
            ════════════════════════════ -->
            <section class="hero-section">
                <div class="hero-media">
                    <img
                        src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQEan2MdKi7N57D2ZeaZ7Y3iUauNq99Tdopcw&s"
                        alt="NMU Campus"
                        class="hero-img"
                    />
                    <div class="hero-gradient"></div>
                    <!-- Floating decorative shapes -->
                    <div class="hero-shape shape-1"></div>
                    <div class="hero-shape shape-2"></div>
                </div>

                <div class="hero-body">
                    <div class="hero-limit">
                        <div class="hero-badge">
                            <span class="badge-dot"></span>
                            {{ t('about.hero_badge') }}
                        </div>
                        <h1 class="hero-title">
                            <span v-html="t('about.hero_title')"></span>
                            <em class="title-em">{{ t('about.hero_title_em') }}</em><br />
                            <span class="title-sub-line">{{ t('about.hero_title_sub') }}</span>
                        </h1>
                        <p class="hero-desc">
                            {{ t('about.hero_desc') }}
                        </p>
                        <div class="hero-cta-row">
                            <a href="#about-story" class="cta-primary"
                                :style="{ background: token.colorPrimary }">
                                {{ t('about.learn_more') }}
                                <ArrowDownOutlined />
                            </a>
                            <a href="/contact" class="cta-ghost"
                                :style="{
                                    borderColor: 'rgba(255,255,255,0.4)',
                                    color: '#fff'
                                }">
                                {{ t('about.contact_us') }}
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Scroll indicator -->
                <div class="scroll-indicator">
                    <div class="scroll-dot"></div>
                </div>
            </section>

            <!-- ════════════════════════════
                 STATS BAR
            ════════════════════════════ -->
            <div class="stats-bar-wrap">
                <div class="stats-bar"
                    :style="{
                        background: isDarkMode ? 'rgba(15,23,42,0.85)' : 'rgba(255,255,255,0.95)',
                        borderColor: token.colorBorderSecondary
                    }">
                    <div
                        v-for="(stat, i) in stats"
                        :key="i"
                        class="stat-cell"
                        :style="{
                            borderRightColor: i < stats.length - 1 ? token.colorBorderSecondary : 'transparent'
                        }"
                    >
                        <div class="stat-icon" :style="{ color: stat.color }">
                            <component :is="stat.icon" />
                        </div>
                        <div class="stat-num" :style="{ color: token.colorPrimary }">
                            {{ stat.num }}
                        </div>
                        <div class="stat-label" :style="{ color: token.colorTextDescription }">
                            {{ stat.label }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- ════════════════════════════
                 STORY SECTION
            ════════════════════════════ -->
            <section id="about-story" class="story-section">
                <div class="content-limit">
                    <div class="story-grid">

                        <!-- Image stack -->
                        <div class="story-visual">
                            <div class="img-main"
                                :style="{ borderColor: token.colorBorderSecondary }">
                                <img
                                    src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQEan2MdKi7N57D2ZeaZ7Y3iUauNq99Tdopcw&s"
                                    alt="University"
                                />
                                <div class="img-overlay"></div>
                            </div>
                            <!-- Floating year badge -->
                            <div class="year-badge"
                                :style="{
                                    background: token.colorPrimary,
                                    boxShadow: `0 16px 40px ${token.colorPrimary}50`
                                }">
                                <div class="year-num">2007</div>
                                <div class="year-label">{{ t('about.est_year_label') }}</div>
                            </div>
                            <!-- Decorative accent -->
                            <div class="img-accent"
                                :style="{ background: token.colorPrimary + '18' }"></div>
                            <div class="img-dots" :class="{ dark: isDarkMode }"></div>
                        </div>

                        <!-- Text block -->
                        <div class="story-text">
                            <div class="section-eyebrow"
                                :style="{ color: token.colorPrimary }">
                                <span class="eyebrow-line"
                                    :style="{ background: token.colorPrimary }"></span>
                                {{ t('about.story_eyebrow') }}
                            </div>
                            <h2 class="section-title"
                                :style="{ color: token.colorTextHeading }">
                                {{ t('about.story_title') }} <em class="title-em-sm"
                                    :style="{ color: token.colorPrimary }">{{ t('about.story_title_em') }}</em>
                            </h2>

                            <p class="story-para" :style="{ color: token.colorTextDescription }">
                                {{ t('about.story_p1') }}
                            </p>
                            <p class="story-para" :style="{ color: token.colorTextDescription }">
                                {{ t('about.story_p2') }}
                            </p>

                            <!-- Core values -->
                            <div class="values-grid">
                                <div
                                    v-for="v in values"
                                    :key="v.label"
                                    class="value-pill"
                                    :style="{
                                        background: isDarkMode ? v.color + '18' : v.bg,
                                        borderColor: v.color + '30'
                                    }"
                                >
                                    <component :is="v.icon"
                                        :style="{ color: v.color, fontSize: '20px' }" />
                                    <span class="value-label"
                                        :style="{ color: token.colorTextHeading }">
                                        {{ v.label }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ════════════════════════════
                 MISSION / VISION
            ════════════════════════════ -->
            <section class="mv-section">
                <div class="content-limit">
                    <div class="mv-header">
                        <div class="section-eyebrow"
                            :style="{ color: token.colorPrimary }">
                            <span class="eyebrow-line"
                                :style="{ background: token.colorPrimary }"></span>
                            {{ t('about.mv_eyebrow') }}
                        </div>
                        <h2 class="section-title"
                            :style="{ color: token.colorTextHeading }">
                            {{ t('about.mv_title') }} <em class="title-em-sm"
                                :style="{ color: token.colorPrimary }">{{ t('about.mv_title_em') }}</em>
                        </h2>
                    </div>

                    <div class="mv-grid">
                        <!-- Vision -->
                        <div
                            class="mv-card mv-vision"
                            :style="{
                                background: isDarkMode ? 'rgba(15,23,42,0.7)' : 'rgba(255,255,255,0.95)',
                                borderColor: token.colorBorderSecondary
                            }"
                        >
                            <div class="mv-top-bar"
                                :style="{ background: token.colorPrimary }"></div>
                            <div class="mv-icon-wrap"
                                :style="{ background: token.colorPrimary + '18' }">
                                <EyeOutlined :style="{ color: token.colorPrimary, fontSize: '28px' }" />
                            </div>
                            <h3 class="mv-title" :style="{ color: token.colorTextHeading }">
                                {{ t('about.vision_title') }}
                            </h3>
                            <p class="mv-body" :style="{ color: token.colorTextDescription }">
                                {{ t('about.vision_desc') }}
                            </p>
                            <ul class="mv-list">
                                <li v-for="pt in visionPoints" :key="pt"
                                    :style="{ color: token.colorTextDescription }">
                                    <span class="list-dot"
                                        :style="{ background: token.colorPrimary }"></span>
                                    {{ pt }}
                                </li>
                            </ul>
                        </div>

                        <!-- Center divider -->
                        <div class="mv-divider">
                            <div class="divider-circle"
                                :style="{
                                    background: token.colorPrimary,
                                    boxShadow: `0 0 0 12px ${token.colorPrimary}20`
                                }">
                                <StarOutlined style="color:#fff; font-size:20px" />
                            </div>
                        </div>

                        <!-- Mission -->
                        <div
                            class="mv-card mv-mission"
                            :style="{
                                background: isDarkMode ? 'rgba(15,23,42,0.7)' : 'rgba(255,255,255,0.95)',
                                borderColor: token.colorBorderSecondary
                            }"
                        >
                            <div class="mv-top-bar"
                                :style="{ background: '#7c3aed' }"></div>
                            <div class="mv-icon-wrap"
                                :style="{ background: '#7c3aed18' }">
                                <AimOutlined style="color:#7c3aed; font-size:28px" />
                            </div>
                            <h3 class="mv-title" :style="{ color: token.colorTextHeading }">
                                {{ t('about.mission_title') }}
                            </h3>
                            <p class="mv-body" :style="{ color: token.colorTextDescription }">
                                {{ t('about.mission_desc') }}
                            </p>
                            <ul class="mv-list">
                                <li v-for="pt in missionPoints" :key="pt"
                                    :style="{ color: token.colorTextDescription }">
                                    <span class="list-dot"
                                        style="background:#7c3aed"></span>
                                    {{ pt }}
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ════════════════════════════
                 FACULTIES
            ════════════════════════════ -->
            <section class="faculties-section">
                <div class="content-limit">
                    <div class="mv-header">
                        <div class="section-eyebrow"
                            :style="{ color: token.colorPrimary }">
                            <span class="eyebrow-line"
                                :style="{ background: token.colorPrimary }"></span>
                            {{ t('about.fac_eyebrow') }}
                        </div>
                        <h2 class="section-title"
                            :style="{ color: token.colorTextHeading }">
                            {{ t('about.fac_title') }} <em class="title-em-sm"
                                :style="{ color: token.colorPrimary }">{{ t('about.fac_title_em') }}</em>
                        </h2>
                    </div>

                    <div class="faculties-grid">
                        <div
                            v-for="(fac, i) in faculties"
                            :key="i"
                            class="fac-card"
                            :style="{
                                background: isDarkMode ? 'rgba(15,23,42,0.6)' : 'rgba(255,255,255,0.9)',
                                borderColor: token.colorBorderSecondary,
                                '--delay': `${i * 70}ms`
                            }"
                        >
                            <div class="fac-top-bar"
                                :style="{ background: fac.color }"></div>
                            <div class="fac-icon"
                                :style="{
                                    background: isDarkMode ? fac.color + '20' : fac.bg,
                                    color: fac.color
                                }">
                                <component :is="fac.icon" />
                            </div>
                            <h4 class="fac-title"
                                :style="{ color: token.colorTextHeading }">
                                {{ fac.name }}
                            </h4>
                            <div class="fac-count"
                                :style="{ color: fac.color }">
                                {{ fac.majors }} {{ t('about.fac_majors') }}
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ════════════════════════════
                 ACCREDITATION STRIP
            ════════════════════════════ -->
            <section class="accredit-section"
                :style="{
                    background: isDarkMode
                        ? `linear-gradient(135deg, ${token.colorPrimary}18, rgba(124,58,237,0.12))`
                        : `linear-gradient(135deg, ${token.colorPrimary}0d, rgba(124,58,237,0.06))`
                }">
                <div class="content-limit">
                    <div class="accredit-inner">
                        <div class="accredit-text">
                            <h2 class="accredit-title"
                                :style="{ color: token.colorTextHeading }">
                                <span v-html="t('about.acc_title')"></span>
                                <em :style="{ color: token.colorPrimary }">{{ t('about.acc_title_em') }}</em>
                            </h2>
                            <p :style="{ color: token.colorTextDescription }">
                                {{ t('about.acc_desc') }}
                            </p>
                        </div>
                        <div class="accredit-badges">
                            <div
                                v-for="b in badges"
                                :key="b.text"
                                class="accredit-badge"
                                :style="{
                                    background: isDarkMode ? 'rgba(15,23,42,0.7)' : 'rgba(255,255,255,0.9)',
                                    borderColor: token.colorBorderSecondary
                                }"
                            >
                                <div class="badge-icon"
                                    :style="{ background: b.color + '18', color: b.color }">
                                    <component :is="b.icon" />
                                </div>
                                <span :style="{ color: token.colorTextHeading }">
                                    {{ b.text }}
                                </span>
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
import { Head } from '@inertiajs/vue3'
import Master from '@/Layouts/Public/Master.vue'
import Footer from '@/Layouts/Partials/Footer.vue'
import {
    ThunderboltOutlined, BulbOutlined, GlobalOutlined,
    EyeOutlined, AimOutlined, ArrowDownOutlined,
    StarOutlined, BookOutlined, TeamOutlined,
    SafetyCertificateOutlined, ExperimentOutlined,
    LaptopOutlined, BankOutlined, TrophyOutlined,
    CheckCircleOutlined, HeartOutlined
} from '@ant-design/icons-vue'
import { theme } from 'ant-design-vue'
import { isDarkMode } from '@/theme/store/theme'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'

const { useToken } = theme
const { token }    = useToken()
const { t } = useI18n()

// ── Stats ────────────────────────────────────
const stats = computed(() => [
    { icon: BankOutlined,   color: '#2563eb', num: '២០០៧', label: t('about.stat_est')    },
    { icon: TeamOutlined,   color: '#16a34a', num: '៥០០០+', label: t('about.stat_students')   },
    { icon: BookOutlined,   color: '#d97706', num: '៥',     label: t('about.stat_faculties')  },
    { icon: TrophyOutlined, color: '#7c3aed', num: '២០+',   label: t('about.stat_majors')   },
])

// ── Values ───────────────────────────────────
const values = computed(() => [
    { icon: ThunderboltOutlined, color: '#2563eb', bg: '#eff6ff', label: t('about.val_quality')        },
    { icon: BulbOutlined,        color: '#d97706', bg: '#fffbeb', label: t('about.val_innovation')  },
    { icon: GlobalOutlined,      color: '#16a34a', bg: '#f0fdf4', label: t('about.val_ethics')    },
    { icon: HeartOutlined,       color: '#dc2626', bg: '#fef2f2', label: t('about.val_care') },
])

// ── Vision / Mission points ──────────────────
const visionPoints = computed(() => [
    t('about.v_pt1'),
    t('about.v_pt2'),
    t('about.v_pt3'),
])
const missionPoints = computed(() => [
    t('about.m_pt1'),
    t('about.m_pt2'),
    t('about.m_pt3'),
])

// ── Faculties ────────────────────────────────
const faculties = computed(() => [
    { icon: BookOutlined,           color: '#2563eb', bg: '#eff6ff', name: t('about.fac_1'),        majors: 4 },
    { icon: LaptopOutlined,         color: '#0891b2', bg: '#ecfeff', name: t('about.fac_2'),          majors: 5 },
    { icon: ExperimentOutlined,     color: '#7c3aed', bg: '#f5f3ff', name: t('about.fac_3'),      majors: 4 },
    { icon: GlobalOutlined,         color: '#16a34a', bg: '#f0fdf4', name: t('about.fac_4'),        majors: 4 },
    { icon: BankOutlined,           color: '#d97706', bg: '#fffbeb', name: t('about.fac_5'), majors: 5 },
])

// ── Accreditation badges ─────────────────────
const badges = computed(() => [
    { icon: SafetyCertificateOutlined, color: '#2563eb', text: t('about.badge_1')     },
    { icon: CheckCircleOutlined,       color: '#16a34a', text: t('about.badge_2')      },
    { icon: TrophyOutlined,            color: '#d97706', text: t('about.badge_3')    },
    { icon: StarOutlined,              color: '#7c3aed', text: t('about.badge_4') },
])
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,700;0,800;1,700;1,800&display=swap');

/* ════════════════════════════════════
   ROOT
════════════════════════════════════ */
.about-root {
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
    transition: background 0.4s ease;
}
.orb-a { width: 700px; height: 700px; top: 30%; right: -200px; background: rgba(59,130,246,0.09); }
.orb-b { width: 500px; height: 500px; top: 60%; left: -150px;  background: rgba(124,58,237,0.07); }
.orb-c { width: 400px; height: 400px; bottom: 5%; right: 10%;  background: rgba(16,185,129,0.06); }
.orb-a.dark { background: rgba(59,130,246,0.05); }
.orb-b.dark { background: rgba(124,58,237,0.04); }
.orb-c.dark { background: rgba(16,185,129,0.03); }

.bg-grid {
    position: absolute; inset: 0; pointer-events: none; z-index: 0;
    background-image:
        linear-gradient(rgba(99,102,241,0.03) 1px, transparent 1px),
        linear-gradient(90deg, rgba(99,102,241,0.03) 1px, transparent 1px);
    background-size: 56px 56px;
}
.bg-grid.dark {
    background-image:
        linear-gradient(rgba(99,102,241,0.055) 1px, transparent 1px),
        linear-gradient(90deg, rgba(99,102,241,0.055) 1px, transparent 1px);
}

/* ════════════════════════════════════
   HERO
════════════════════════════════════ */
.hero-section {
    position: relative; height: 100vh; min-height: 640px;
    display: flex; align-items: center; overflow: hidden;
}

.hero-media {
    position: absolute; inset: 0; z-index: 0;
}
.hero-img {
    width: 100%; height: 100%; object-fit: cover;
    transform: scale(1.04);
    animation: heroZoom 20s ease infinite alternate;
}
@keyframes heroZoom {
    from { transform: scale(1.04); }
    to   { transform: scale(1.12); }
}
.hero-gradient {
    position: absolute; inset: 0;
    background: linear-gradient(
        120deg,
        rgba(10,15,30,0.88) 0%,
        rgba(10,15,30,0.65) 55%,
        rgba(10,15,30,0.45) 100%
    );
}
.hero-shape {
    position: absolute; border-radius: 50%;
    pointer-events: none;
}
.shape-1 {
    width: 500px; height: 500px;
    top: -100px; right: -80px;
    background: rgba(59,130,246,0.12);
    filter: blur(80px);
}
.shape-2 {
    width: 300px; height: 300px;
    bottom: -80px; left: 30%;
    background: rgba(124,58,237,0.1);
    filter: blur(70px);
}

.hero-body {
    position: relative; z-index: 2;
    width: 100%; padding-top: 90px;
}
.hero-limit {
    max-width: 1360px; margin: 0 auto; padding: 0 40px;
}

.hero-badge {
    display: inline-flex; align-items: center; gap: 10px;
    background: rgba(255,255,255,0.12);
    backdrop-filter: blur(12px);
    border: 1px solid rgba(255,255,255,0.2);
    color: rgba(255,255,255,0.9);
    padding: 8px 20px; border-radius: 30px;
    font-size: 12px; font-weight: 700;
    letter-spacing: 1px; text-transform: uppercase;
    margin-bottom: 28px;
}
.badge-dot {
    width: 7px; height: 7px; border-radius: 50%;
    background: #3b82f6;
    animation: pulse 2s ease infinite;
}
@keyframes pulse {
    0%,100% { opacity:1; transform:scale(1); }
    50%      { opacity:.4; transform:scale(.75); }
}

.hero-title {
    font-family: 'Playfair Display', 'Kantumruy Pro', serif;
    font-size: clamp(48px, 6.5vw, 88px);
    font-weight: 800; line-height: 1.1; color: #fff;
    margin: 0 0 28px;
}
.title-em {
    font-style: italic;
    background: linear-gradient(90deg, #60a5fa, #a78bfa);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}
.title-sub-line { color: rgba(255,255,255,0.7); }

.hero-desc {
    font-size: 18px; line-height: 1.9;
    color: rgba(255,255,255,0.75);
    max-width: 600px; margin: 0 0 40px;
}

.hero-cta-row { display: flex; gap: 16px; flex-wrap: wrap; }
.cta-primary {
    display: inline-flex; align-items: center; gap: 10px;
    padding: 16px 36px; border-radius: 18px;
    color: #fff; font-size: 15px; font-weight: 800;
    text-decoration: none;
    transition: opacity .2s ease, transform .25s ease, box-shadow .25s ease;
}
.cta-primary:hover {
    opacity: .88; transform: translateY(-3px);
    box-shadow: 0 16px 32px rgba(59,130,246,0.4);
}
.cta-ghost {
    display: inline-flex; align-items: center; gap: 10px;
    padding: 16px 36px; border-radius: 18px;
    border: 1.5px solid; background: rgba(255,255,255,0.08);
    backdrop-filter: blur(10px);
    font-size: 15px; font-weight: 700; text-decoration: none;
    transition: background .2s ease, transform .25s ease;
}
.cta-ghost:hover { background: rgba(255,255,255,0.15); transform: translateY(-3px); }

/* Scroll indicator */
.scroll-indicator {
    position: absolute; bottom: 36px; left: 50%;
    transform: translateX(-50%);
    z-index: 2;
}
.scroll-dot {
    width: 28px; height: 44px;
    border: 2px solid rgba(255,255,255,0.4);
    border-radius: 14px;
    position: relative;
}
.scroll-dot::after {
    content: ''; position: absolute;
    width: 6px; height: 6px; border-radius: 50%;
    background: #fff; left: 50%; top: 8px;
    transform: translateX(-50%);
    animation: scrollBounce 1.6s ease infinite;
}
@keyframes scrollBounce {
    0%,100% { top: 8px; opacity:1; }
    80%      { top: 24px; opacity:.3; }
}

/* ════════════════════════════════════
   STATS BAR
════════════════════════════════════ */
.stats-bar-wrap {
    position: relative; z-index: 10;
    padding: 0 40px;
    margin-top: -56px;
    max-width: 1360px; margin-left: auto; margin-right: auto;
    padding: 0 40px;
}
.stats-bar {
    border-radius: 28px; border: 1px solid;
    display: grid; grid-template-columns: repeat(4, 1fr);
    backdrop-filter: blur(20px);
    box-shadow: 0 24px 60px -12px rgba(0,0,0,0.15);
    overflow: hidden;
    margin-top: -56px;
}
.stat-cell {
    padding: 32px 24px; text-align: center;
    border-right: 1px solid;
    transition: background 0.25s ease;
}
.stat-cell:hover { background: rgba(128,128,128,0.04); }
.stat-icon { font-size: 22px; margin-bottom: 8px; }
.stat-num  { font-size: 32px; font-weight: 900; line-height: 1; margin-bottom: 6px; }
.stat-label {
    font-size: 12px; font-weight: 700;
    text-transform: uppercase; letter-spacing: 1px;
}

/* ════════════════════════════════════
   SHARED SECTION ELEMENTS
════════════════════════════════════ */
.section-eyebrow {
    display: flex; align-items: center; gap: 12px;
    font-size: 11px; font-weight: 800;
    text-transform: uppercase; letter-spacing: 2.5px;
    margin-bottom: 14px;
}
.eyebrow-line {
    width: 36px; height: 2px; border-radius: 2px; opacity: .5;
}
.section-title {
    font-family: 'Playfair Display', 'Kantumruy Pro', serif;
    font-size: clamp(30px, 3.5vw, 44px);
    font-weight: 800; line-height: 1.25; margin: 0;
}
.title-em-sm { font-style: italic; margin-left: 8px; }

/* ════════════════════════════════════
   STORY SECTION
════════════════════════════════════ */
.story-section {
    position: relative; z-index: 1;
    padding: 120px 0 100px;
}
.story-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 80px; align-items: center;
}

/* Visual */
.story-visual { position: relative; }
.img-main {
    border-radius: 28px; overflow: hidden;
    border: 1px solid; position: relative; z-index: 2;
    box-shadow: 0 32px 80px -20px rgba(0,0,0,0.18);
}
.img-main img { width: 100%; display: block; }
.img-overlay {
    position: absolute; inset: 0;
    background: linear-gradient(to top, rgba(0,0,0,0.18), transparent 50%);
}
.year-badge {
    position: absolute; bottom: -28px; right: -24px;
    padding: 20px 28px; border-radius: 22px;
    text-align: center; z-index: 3; color: #fff;
}
.year-num   { font-size: 32px; font-weight: 900; line-height: 1; }
.year-label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; margin-top: 4px; opacity: .85; }
.img-accent {
    position: absolute; bottom: -40px; left: -32px;
    width: 220px; height: 220px; border-radius: 28px;
    z-index: 1;
}
.img-dots {
    position: absolute; top: -20px; left: -20px;
    width: 120px; height: 120px; z-index: 0;
    background-image: radial-gradient(circle, rgba(59,130,246,0.25) 1.5px, transparent 1.5px);
    background-size: 16px 16px;
}
.img-dots.dark {
    background-image: radial-gradient(circle, rgba(59,130,246,0.15) 1.5px, transparent 1.5px);
}

/* Text */
.story-text { padding-left: 20px; }
.story-para {
    font-size: 16px; line-height: 1.9; margin-bottom: 22px;
}
.values-grid {
    display: grid; grid-template-columns: repeat(2, 1fr);
    gap: 12px; margin-top: 36px;
}
.value-pill {
    display: flex; align-items: center; gap: 12px;
    padding: 14px 18px; border-radius: 16px; border: 1px solid;
    transition: transform 0.25s ease;
}
.value-pill:hover { transform: translateY(-3px); }
.value-label { font-size: 14px; font-weight: 700; }

/* ════════════════════════════════════
   MISSION / VISION
════════════════════════════════════ */
.mv-section {
    position: relative; z-index: 1;
    padding: 0 0 100px;
}
.mv-header { margin-bottom: 56px; }

.mv-grid {
    display: grid;
    grid-template-columns: 1fr 60px 1fr;
    gap: 0; align-items: start;
}
.mv-card {
    border: 1px solid; border-radius: 28px;
    overflow: hidden; padding: 44px 40px;
    backdrop-filter: blur(18px);
    transition: transform 0.35s cubic-bezier(0.175,.885,.32,1.275),
                box-shadow 0.35s ease;
}
.mv-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 28px 64px -16px rgba(0,0,0,0.13);
}
.mv-top-bar {
    height: 3px; border-radius: 3px;
    margin: -44px -40px 36px; /* bleed to edges */
}
.mv-icon-wrap {
    width: 64px; height: 64px; border-radius: 20px;
    display: flex; align-items: center; justify-content: center;
    margin-bottom: 24px;
}
.mv-title { font-size: 22px; font-weight: 800; margin: 0 0 16px; }
.mv-body  { font-size: 15px; line-height: 1.85; margin: 0 0 24px; }
.mv-list  { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 10px; }
.mv-list li {
    display: flex; align-items: center; gap: 10px;
    font-size: 14px; font-weight: 600;
}
.list-dot {
    width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0;
}

/* Divider */
.mv-divider {
    display: flex; align-items: center; justify-content: center;
    padding-top: 80px;
}
.divider-circle {
    width: 48px; height: 48px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
}

/* ════════════════════════════════════
   FACULTIES
════════════════════════════════════ */
.faculties-section {
    position: relative; z-index: 1; padding: 0 0 100px;
}
.faculties-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 20px;
}
.fac-card {
    border: 1px solid; border-radius: 24px;
    overflow: hidden; padding: 32px 24px;
    text-align: center;
    backdrop-filter: blur(16px);
    transition: transform 0.35s cubic-bezier(0.175,.885,.32,1.275),
                box-shadow 0.35s ease, border-color 0.3s ease;
    animation: cardUp 0.5s ease both;
    animation-delay: var(--delay, 0ms);
    cursor: default;
}
@keyframes cardUp {
    from { opacity:0; transform:translateY(20px); }
    to   { opacity:1; transform:translateY(0); }
}
.fac-card:hover {
    transform: translateY(-8px) scale(1.02);
    box-shadow: 0 24px 48px -12px rgba(0,0,0,0.12);
}
.fac-top-bar { height: 3px; margin: -32px -24px 28px; }
.fac-icon {
    width: 60px; height: 60px; border-radius: 18px;
    display: flex; align-items: center; justify-content: center;
    font-size: 26px; margin: 0 auto 18px;
    transition: transform 0.3s ease;
}
.fac-card:hover .fac-icon { transform: scale(1.12) rotate(-6deg); }
.fac-title {
    font-size: 14px; font-weight: 800; line-height: 1.4; margin: 0 0 10px;
}
.fac-count { font-size: 12px; font-weight: 700; }

/* ════════════════════════════════════
   ACCREDITATION
════════════════════════════════════ */
.accredit-section {
    position: relative; z-index: 1; padding: 80px 0 100px;
}
.accredit-inner {
    display: grid; grid-template-columns: 1fr 1fr;
    gap: 64px; align-items: center;
}
.accredit-title {
    font-family: 'Playfair Display', serif;
    font-size: clamp(28px, 3vw, 40px);
    font-weight: 800; line-height: 1.3; margin: 0 0 16px;
}
.accredit-title em { font-style: italic; }
.accredit-section p { font-size: 16px; line-height: 1.8; margin: 0; }
.accredit-badges {
    display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px;
}
.accredit-badge {
    display: flex; align-items: center; gap: 14px;
    padding: 18px 20px; border-radius: 18px; border: 1px solid;
    backdrop-filter: blur(12px);
    transition: transform 0.25s ease;
}
.accredit-badge:hover { transform: translateY(-4px); }
.badge-icon {
    width: 44px; height: 44px; border-radius: 14px; flex-shrink: 0;
    display: flex; align-items: center; justify-content: center;
    font-size: 20px;
}
.accredit-badge span { font-size: 13px; font-weight: 700; }

/* ════════════════════════════════════
   RESPONSIVE
════════════════════════════════════ */
@media (max-width: 1200px) {
    .faculties-grid { grid-template-columns: repeat(3, 1fr); }
}
@media (max-width: 1024px) {
    .story-grid { grid-template-columns: 1fr; gap: 60px; }
    .story-text { padding-left: 0; }
    .mv-grid { grid-template-columns: 1fr; gap: 24px; }
    .mv-divider { display: none; }
    .accredit-inner { grid-template-columns: 1fr; gap: 40px; }
    .faculties-grid { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 768px) {
    .content-limit { padding: 0 20px; }
    .stats-bar { grid-template-columns: repeat(2, 1fr); }
    .stat-cell:nth-child(2) { border-right-color: transparent; }
    .hero-title { font-size: clamp(38px, 10vw, 56px); }
    .story-section { padding: 80px 0; }
    .values-grid { grid-template-columns: 1fr; }
    .faculties-grid { grid-template-columns: repeat(2, 1fr); }
    .accredit-badges { grid-template-columns: 1fr; }
    .stats-bar-wrap { padding: 0 20px; }
}
@media (max-width: 480px) {
    .faculties-grid { grid-template-columns: 1fr; }
    .hero-cta-row { flex-direction: column; }
    .cta-primary, .cta-ghost { justify-content: center; text-align: center; }
}
</style>
