<template>
    <Head title="ជំនាញសិក្សា | Our Majors" />
    <Master>
        <div class="majors-root" :style="{ background: token.colorBgLayout }">

            <!-- ░░ Ambient ░░ -->
            <div class="bg-orb orb-a" :class="{ dark: isDarkMode }"></div>
            <div class="bg-orb orb-b" :class="{ dark: isDarkMode }"></div>
            <div class="bg-grid" :class="{ dark: isDarkMode }"></div>

            <!-- ════════════════════════════
                 HERO
            ════════════════════════════ -->
            <section class="hero-section">
                <div class="hero-limit">
                    <div class="hero-badge" :style="{ background: token.colorPrimary + '18', borderColor: token.colorPrimary + '30', color: token.colorPrimary }">
                        <span class="badge-pulse" :style="{ background: token.colorPrimary }"></span>
                        សាកលវិទ្យាល័យជាតិមានជ័យ
                    </div>

                    <h1 class="hero-title" :style="{ color: token.colorTextHeading }">
                        ជំនាញសិក្សា
                        <em class="title-em" :style="{ color: token.colorPrimary }">និងមហាវិទ្យាល័យ</em>
                    </h1>

                    <p class="hero-sub" :style="{ color: token.colorTextDescription }">
                        ស្វែងរកអាជីព និងអនាគតរបស់អ្នកតាមរយៈ
                        <br />កម្មវិធីសិក្សាដ៏សម្បូរបែប និងទំនើបកម្ម។
                    </p>

                    <!-- Quick stats -->
                    <div class="hero-stats">
                        <div class="h-stat" :style="{ background: token.colorFillSecondary }">
                            <span class="h-stat-num" :style="{ color: token.colorPrimary }">{{ faculties?.length ?? 5 }}</span>
                            <span :style="{ color: token.colorTextDescription }">មហាវិទ្យាល័យ</span>
                        </div>
                        <div class="h-stat" :style="{ background: token.colorFillSecondary }">
                            <span class="h-stat-num" :style="{ color: token.colorPrimary }">{{ totalMajors }}+</span>
                            <span :style="{ color: token.colorTextDescription }">ជំនាញសិក្សា</span>
                        </div>
                        <div class="h-stat" :style="{ background: token.colorFillSecondary }">
                            <span class="h-stat-num" :style="{ color: token.colorPrimary }">៤</span>
                            <span :style="{ color: token.colorTextDescription }">ឆ្នាំរៀន</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ════════════════════════════
                 FACULTY TABS
            ════════════════════════════ -->
            <div class="tabs-wrap">
                <div class="tabs-limit">
                    <div class="faculty-tabs">
                        <button
                            v-for="(fac, i) in faculties"
                            :key="fac.id"
                            class="fac-tab"
                            :class="{ active: selectedFaculty?.id === fac.id }"
                            :style="selectedFaculty?.id === fac.id
                                ? { background: token.colorPrimary, color: '#fff', borderColor: token.colorPrimary, boxShadow: `0 8px 24px ${token.colorPrimary}40` }
                                : { background: isDarkMode ? 'rgba(15,23,42,0.6)' : 'rgba(255,255,255,0.9)', color: token.colorTextSecondary, borderColor: token.colorBorderSecondary }"
                            @click="selectFaculty(fac)"
                        >
                            <component :is="facIcons[i % facIcons.length]"
                                class="tab-icon"
                                :style="{ color: selectedFaculty?.id === fac.id ? '#fff' : token.colorPrimary }"
                            />
                            <span>{{ fac.name }}</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- ════════════════════════════
                 FACULTY DETAIL
            ════════════════════════════ -->
            <div class="content-limit detail-area">

                <!-- Faculty selected -->
                <transition name="fade-slide" mode="out-in">
                    <div v-if="selectedFaculty" :key="selectedFaculty.id">

                        <!-- Faculty header -->
                        <div class="faculty-header">
                            <div class="fac-hdr-icon"
                                :style="{ background: token.colorPrimary }">
                                <BankOutlined style="font-size:26px; color:#fff" />
                            </div>
                            <div>
                                <div class="fac-hdr-label"
                                    :style="{ color: token.colorTextDescription }">
                                    មហាវិទ្យាល័យ
                                </div>
                                <h2 class="fac-hdr-title"
                                    :style="{ color: token.colorTextHeading }">
                                    {{ selectedFaculty.name }}
                                </h2>
                            </div>
                            <div class="fac-hdr-count"
                                :style="{ background: token.colorPrimary + '15', color: token.colorPrimary }">
                                {{ countMajorsInFaculty(selectedFaculty) }} ជំនាញ
                            </div>
                        </div>

                        <!-- Departments -->
                        <div
                            v-for="dept in selectedFaculty.departments"
                            :key="dept.id"
                            class="dept-block"
                        >
                            <!-- Dept label -->
                            <div class="dept-label-row">
                                <div class="dept-accent"
                                    :style="{ background: token.colorPrimary }"></div>
                                <h3 class="dept-name"
                                    :style="{ color: token.colorTextHeading }">
                                    {{ dept.name }}
                                </h3>
                                <div class="dept-count-pill"
                                    :style="{ background: token.colorFillSecondary, color: token.colorTextDescription }">
                                    {{ dept.majors?.length ?? 0 }} ជំនាញ
                                </div>
                            </div>

                            <!-- Majors grid -->
                            <div v-if="dept.majors?.length" class="majors-grid">
                                <div
                                    v-for="(major, mi) in dept.majors"
                                    :key="major.id"
                                    class="major-card"
                                    :style="{
                                        background: isDarkMode ? 'rgba(15,23,42,0.6)' : 'rgba(255,255,255,0.95)',
                                        borderColor: token.colorBorderSecondary,
                                        '--delay': `${mi * 60}ms`
                                    }"
                                >
                                    <!-- Top accent bar -->
                                    <div class="card-top-bar"
                                        :style="{ background: token.colorPrimary }"></div>

                                    <!-- Glow -->
                                    <div class="card-glow"
                                        :style="{ background: token.colorPrimary + '0a' }"></div>

                                    <!-- Icon -->
                                    <div class="major-icon-wrap"
                                        :style="{ background: token.colorPrimary + '15' }">
                                        <ReadOutlined :style="{ color: token.colorPrimary, fontSize: '22px' }" />
                                    </div>

                                    <!-- Name -->
                                    <h4 class="major-name"
                                        :style="{ color: token.colorTextHeading }">
                                        {{ major.name }}
                                    </h4>

                                    <!-- Meta badges -->
                                    <div class="major-meta">
                                        <span class="meta-badge"
                                            :style="{ background: '#2563eb18', color: '#2563eb' }">
                                            <CalendarOutlined />
                                            {{ major.duration_years || 4 }} ឆ្នាំ
                                        </span>
                                        <span v-if="major.degree_type" class="meta-badge"
                                            :style="{ background: '#7c3aed18', color: '#7c3aed' }">
                                            <SafetyCertificateOutlined />
                                            {{ major.degree_type }}
                                        </span>
                                    </div>

                                    <!-- Desc -->
                                    <p class="major-desc"
                                        :style="{ color: token.colorTextDescription }">
                                        {{ major.description || 'កម្មវិធីសិក្សាដែលផ្ដោតលើគុណភាព និងជំនាញបច្ចេកទេសពិតប្រាកដ។' }}
                                    </p>

                                    <!-- CTA -->
                                    <button
                                        class="major-cta"
                                        :style="{
                                            borderColor: token.colorPrimary + '50',
                                            color: token.colorPrimary
                                        }"
                                    >
                                        <span>ព័ត៌មានលម្អិត</span>
                                        <ArrowRightOutlined class="cta-arrow" />
                                    </button>
                                </div>
                            </div>

                            <!-- Empty dept -->
                            <div v-else class="empty-dept"
                                :style="{ background: token.colorFillSecondary, borderColor: token.colorBorderSecondary }">
                                <InboxOutlined style="font-size:40px; color:#94a3b8; margin-bottom:12px" />
                                <p :style="{ color: token.colorTextDescription }">
                                    មិនទាន់មានជំនាញក្នុងដេប៉ាតឺម៉ង់នេះ
                                </p>
                            </div>
                        </div>

                    </div>

                    <!-- No selection -->
                    <div v-else class="empty-select"
                        :style="{ background: token.colorFillSecondary, borderColor: token.colorBorderSecondary }">
                        <div class="empty-icon" :style="{ color: token.colorPrimary }">
                            <CompassOutlined style="font-size:56px" />
                        </div>
                        <h3 :style="{ color: token.colorTextHeading }">
                            ជ្រើសរើសមហាវិទ្យាល័យ
                        </h3>
                        <p :style="{ color: token.colorTextDescription }">
                            ចុចលើប្រភេទមហាវិទ្យាល័យខាងលើ ដើម្បីមើលជំនាញសិក្សា
                        </p>
                    </div>
                </transition>

            </div>

        </div>
        <Footer />
    </Master>
</template>

<script setup>
import { ref, computed } from 'vue'
import { Head } from '@inertiajs/vue3'
import Master    from '@/Layouts/Public/Master.vue'
import Footer    from '@/Layouts/Footer.vue'
import {
    BankOutlined, ReadOutlined, CalendarOutlined,
    SafetyCertificateOutlined, CompassOutlined,
    ArrowRightOutlined, InboxOutlined,
    BookOutlined, LaptopOutlined, ExperimentOutlined,
    GlobalOutlined, TeamOutlined
} from '@ant-design/icons-vue'
import { theme } from 'ant-design-vue'
import { isDarkMode } from '@/theme/store/theme'

const { useToken } = theme
const { token }    = useToken()

const props = defineProps({ faculties: Array })

const selectedFaculty = ref(props.faculties?.[0] ?? null)

// Cycle through icons per faculty tab
const facIcons = [ BookOutlined, LaptopOutlined, ExperimentOutlined, GlobalOutlined, TeamOutlined ]

const selectFaculty = (fac) => { selectedFaculty.value = fac }

const countMajorsInFaculty = (fac) =>
    (fac?.departments ?? []).reduce((acc, d) => acc + (d.majors?.length ?? 0), 0)

const totalMajors = computed(() =>
    (props.faculties ?? []).reduce((acc, f) => acc + countMajorsInFaculty(f), 0)
)
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,700;0,800;1,700&display=swap');

/* ════════════════════════════════════
   ROOT
════════════════════════════════════ */
.majors-root {
    min-height: 100vh;
    font-family: 'Kantumruy Pro', sans-serif;
    position: relative;
    overflow-x: hidden;
    padding-bottom: 100px;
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
.orb-a { width: 700px; height: 700px; top: -100px; right: -150px; background: rgba(59,130,246,0.1); }
.orb-b { width: 500px; height: 500px; bottom: 20%; left: -130px; background: rgba(124,58,237,0.07); }
.orb-a.dark { background: rgba(59,130,246,0.05); }
.orb-b.dark { background: rgba(124,58,237,0.04); }
.bg-grid {
    position: absolute; inset: 0; z-index: 0; pointer-events: none;
    background-image:
        linear-gradient(rgba(99,102,241,0.03) 1px, transparent 1px),
        linear-gradient(90deg, rgba(99,102,241,0.03) 1px, transparent 1px);
    background-size: 54px 54px;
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
    position: relative; z-index: 1;
    padding: 130px 0 100px;
    text-align: center;
}
.hero-limit {
    max-width: 760px; margin: 0 auto; padding: 0 32px;
}

.hero-badge {
    display: inline-flex; align-items: center; gap: 10px;
    font-size: 12px; font-weight: 800;
    text-transform: uppercase; letter-spacing: 2px;
    padding: 8px 20px; border-radius: 30px; border: 1px solid;
    margin-bottom: 24px;
}
.badge-pulse {
    width: 7px; height: 7px; border-radius: 50%;
    animation: pulse 2s ease infinite;
}
@keyframes pulse {
    0%,100% { opacity:1; transform:scale(1); }
    50%      { opacity:.4; transform:scale(.75); }
}

.hero-title {
    font-family: 'Playfair Display', 'Kantumruy Pro', serif;
    font-size: clamp(38px, 5vw, 62px);
    font-weight: 800; line-height: 1.2; margin: 0 0 20px;
}
.title-em { font-style: italic; display: block; }

.hero-sub {
    font-size: 17px; line-height: 1.9; margin: 0 0 36px;
}

.hero-stats {
    display: flex; justify-content: center; gap: 14px; flex-wrap: wrap;
}
.h-stat {
    display: flex; align-items: center; gap: 10px;
    padding: 10px 22px; border-radius: 30px;
    font-size: 14px; font-weight: 600;
    backdrop-filter: blur(8px);
}
.h-stat-num { font-size: 20px; font-weight: 900; }

/* ════════════════════════════════════
   FACULTY TABS
════════════════════════════════════ */
.tabs-wrap {
    position: relative; z-index: 10;
    padding: 0 0 16px;
}
.tabs-limit {
    max-width: 1360px; margin: 0 auto; padding: 0 40px;
}
.faculty-tabs {
    display: flex; flex-wrap: wrap;
    justify-content: center; gap: 12px;
}

.fac-tab {
    display: inline-flex; align-items: center; gap: 10px;
    padding: 14px 26px; border-radius: 20px;
    border: 1.5px solid;
    font-size: 14px; font-weight: 700;
    font-family: 'Kantumruy Pro', sans-serif;
    cursor: pointer;
    backdrop-filter: blur(14px);
    transition: transform 0.3s cubic-bezier(0.175,.885,.32,1.275),
                box-shadow 0.3s ease, background 0.2s ease;
}
.fac-tab:hover { transform: translateY(-4px); }
.fac-tab.active { transform: translateY(-4px); }
.tab-icon { font-size: 18px; }

/* ════════════════════════════════════
   DETAIL AREA
════════════════════════════════════ */
.detail-area {
    position: relative; z-index: 1;
    padding-top: 48px;
}

/* Faculty header */
.faculty-header {
    display: flex; align-items: center; gap: 20px;
    margin-bottom: 48px; flex-wrap: wrap;
}
.fac-hdr-icon {
    width: 60px; height: 60px; border-radius: 18px; flex-shrink: 0;
    display: flex; align-items: center; justify-content: center;
}
.fac-hdr-label {
    font-size: 11px; font-weight: 800;
    text-transform: uppercase; letter-spacing: 1.2px;
    margin-bottom: 4px;
}
.fac-hdr-title {
    font-family: 'Playfair Display', serif;
    font-size: clamp(22px, 2.5vw, 32px);
    font-weight: 800; margin: 0;
}
.fac-hdr-count {
    margin-left: auto;
    padding: 8px 20px; border-radius: 30px;
    font-size: 13px; font-weight: 800;
}

/* Dept block */
.dept-block { margin-bottom: 64px; }

.dept-label-row {
    display: flex; align-items: center; gap: 14px;
    margin-bottom: 28px; flex-wrap: wrap;
}
.dept-accent {
    width: 4px; height: 28px; border-radius: 3px; flex-shrink: 0;
}
.dept-name {
    font-size: 20px; font-weight: 800; margin: 0;
}
.dept-count-pill {
    padding: 4px 14px; border-radius: 20px;
    font-size: 12px; font-weight: 700;
}

/* ════════════════════════════════════
   MAJORS GRID
════════════════════════════════════ */
.majors-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 24px;
}

/* Major card */
.major-card {
    position: relative;
    border: 1px solid; border-radius: 24px;
    overflow: hidden; padding: 32px;
    display: flex; flex-direction: column; gap: 14px;
    backdrop-filter: blur(16px);
    transition: transform 0.38s cubic-bezier(0.175,.885,.32,1.275),
                box-shadow 0.38s ease, border-color 0.3s ease;
    animation: cardFadeUp 0.5s ease both;
    animation-delay: var(--delay, 0ms);
    cursor: default;
}
@keyframes cardFadeUp {
    from { opacity:0; transform:translateY(22px); }
    to   { opacity:1; transform:translateY(0); }
}
.major-card:hover {
    transform: translateY(-10px) scale(1.01);
    box-shadow: 0 28px 56px -14px rgba(0,0,0,0.13);
    border-color: v-bind('token.colorPrimary + "60"') !important;
}

/* Top accent bar */
.card-top-bar {
    position: absolute; top:0; left:0; right:0; height:3px;
    transform: scaleX(0); transform-origin: left;
    transition: transform 0.38s ease;
}
.major-card:hover .card-top-bar { transform: scaleX(1); }

/* Glow */
.card-glow {
    position: absolute; inset:0; border-radius: inherit;
    opacity:0; pointer-events:none;
    transition: opacity 0.3s ease;
}
.major-card:hover .card-glow { opacity:1; }

/* Icon */
.major-icon-wrap {
    width: 54px; height: 54px; border-radius: 16px; flex-shrink: 0;
    display: flex; align-items: center; justify-content: center;
    transition: transform 0.3s ease;
}
.major-card:hover .major-icon-wrap { transform: scale(1.1) rotate(-6deg); }

/* Name */
.major-name {
    font-size: 18px; font-weight: 800; line-height: 1.4; margin: 0;
}

/* Meta badges */
.major-meta { display: flex; gap: 8px; flex-wrap: wrap; }
.meta-badge {
    display: inline-flex; align-items: center; gap: 5px;
    font-size: 11px; font-weight: 700;
    padding: 4px 12px; border-radius: 20px;
}

/* Desc */
.major-desc {
    font-size: 14px; line-height: 1.8; margin: 0; flex: 1;
}

/* CTA */
.major-cta {
    display: inline-flex; align-items: center; gap: 8px;
    background: transparent; border: 1.5px solid;
    border-radius: 14px; padding: 11px 20px;
    font-size: 13px; font-weight: 800;
    font-family: 'Kantumruy Pro', sans-serif;
    cursor: pointer; margin-top: auto;
    transition: background 0.2s ease, gap 0.2s ease;
    width: 100%; justify-content: center;
}
.major-cta:hover { background: v-bind('token.colorPrimary + "0e"'); gap: 14px; }
.cta-arrow { transition: transform 0.2s ease; }
.major-cta:hover .cta-arrow { transform: translateX(4px); }

/* Empty dept */
.empty-dept {
    border: 2px dashed; border-radius: 20px;
    padding: 48px; text-align: center;
    display: flex; flex-direction: column; align-items: center;
}
.empty-dept p { font-size: 14px; margin: 0; }

/* Empty select */
.empty-select {
    border: 2px dashed; border-radius: 28px;
    padding: 100px 40px; text-align: center;
    display: flex; flex-direction: column; align-items: center; gap: 16px;
}
.empty-icon { animation: breathe 3s ease infinite; }
@keyframes breathe {
    0%,100% { transform:scale(1); opacity:.6; }
    50%      { transform:scale(1.08); opacity:1; }
}
.empty-select h3 { font-size: 22px; font-weight: 800; margin: 0; }
.empty-select p  { font-size: 15px; margin: 0; max-width: 400px; }

/* ── Transition ── */
.fade-slide-enter-active { transition: all 0.4s ease; }
.fade-slide-leave-active { transition: all 0.25s ease; }
.fade-slide-enter-from   { opacity:0; transform:translateY(16px); }
.fade-slide-leave-to     { opacity:0; transform:translateY(-10px); }

/* ════════════════════════════════════
   RESPONSIVE
════════════════════════════════════ */
@media (max-width: 1100px) {
    .majors-grid { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 768px) {
    .content-limit, .tabs-limit { padding: 0 20px; }
    .hero-section { padding: 100px 0 72px; }
    .majors-grid  { grid-template-columns: 1fr; }
    .fac-tab      { padding: 10px 18px; font-size: 13px; }
    .fac-hdr-count { margin-left: 0; }
    .faculty-header { gap: 14px; }
}
</style>