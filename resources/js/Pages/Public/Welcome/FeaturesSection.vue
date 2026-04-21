<template>
        <a-layout-content class="content-limit">
            <!-- Section Header -->
            <a-flex vertical align="center" class="features-header">
                <a-typography-text 
                    class="header-eyebrow" 
                    :style="{ color: token.colorPrimary }"
                >
                    {{ t('welcome.discover_potential') }}
                </a-typography-text>
                <a-typography-title 
                    :level="2" 
                    class="features-heading"
                >
                    {{ t('welcome.why_choose_nmu') }}
                </a-typography-title>
                <div class="header-accent" :style="{ background: token.colorPrimary }"></div>
            </a-flex>

            <!-- Features Grid -->
            <a-row :gutter="[32, 32]">
                <a-col v-for="(feat, idx) in features" :key="idx" :xs="24" :sm="12" :lg="8">
                    <a-card 
                        hoverable 
                        class="feature-card feature-entrance"
                        :style="{ 
                            animationDelay: `${idx * 100}ms`,
                            background: token.colorBgContainer,
                            borderRadius: '24px'
                        }"
                    >
                        <!-- Top Accent Line -->
                        <div class="card-accent" :style="{ background: feat.color }"></div>
                        
                        <div class="card-body-content">
                            <!-- Icon Box -->
                            <a-flex align="center" justify="center" class="icon-wrapper" :style="{ background: `${feat.color}15`, color: feat.color }">
                                <component :is="feat.icon" />
                            </a-flex>

                            <!-- Text Content -->
                            <a-typography-title :level="4" class="feature-title">
                                {{ feat.title }}
                            </a-typography-title>
                            
                            <a-typography-paragraph 
                                class="feature-desc"
                                :style="{ color: token.colorTextDescription }"
                            >
                                {{ feat.desc }}
                            </a-typography-paragraph>

                            <!-- Action Footer -->
                            <a-flex align="center" gap="8" class="card-action">
                                <a-button type="link" :style="{ color: feat.color, padding: 0 }">
                                    <span class="action-text">ស្វែងយល់បន្ថែម</span>
                                    <ArrowRightOutlined class="action-arrow" />
                                </a-button>
                            </a-flex>
                        </div>
                    </a-card>
                </a-col>
            </a-row>
        </a-layout-content>
</template>

<script setup>
import { 
    BookOutlined, 
    BulbOutlined, 
    TeamOutlined, 
    LaptopOutlined, 
    RocketOutlined, 
    RiseOutlined,
    ArrowRightOutlined
} from '@ant-design/icons-vue'
import { theme } from 'ant-design-vue'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()

const features = computed(() => [
    {
        title: t('welcome.programs_title'),
        desc: t('welcome.programs_desc'),
        icon: BookOutlined,
        color: '#3b82f6'
    },
    {
        title: t('welcome.research_title'),
        desc: t('welcome.research_desc'),
        icon: BulbOutlined,
        color: '#f59e0b'
    },
    {
        title: t('welcome.student_life_title'),
        desc: t('welcome.student_life_desc'),
        icon: TeamOutlined,
        color: '#8b5cf6'
    },
    {
        title: t('welcome.digital_tech_title'),
        desc: t('welcome.digital_tech_desc'),
        icon: LaptopOutlined,
        color: '#10b981'
    },
    {
        title: t('welcome.scholarships_title'),
        desc: t('welcome.scholarships_desc'),
        icon: RocketOutlined,
        color: '#f43f5e'
    },
    {
        title: t('welcome.career_title'),
        desc: t('welcome.career_desc'),
        icon: RiseOutlined,
        color: '#0ea5e9'
    }
])
</script>

<style scoped>
.features-section {
    padding: 100px 0;
    background: transparent !important;
}

.content-limit {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 32px;
}

.features-header {
    margin-bottom: 60px;
}

.header-eyebrow {
    font-size: 14px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 2px;
    margin-bottom: 12px;
    display: block;
}

.features-heading {
    margin-bottom: 20px !important;
    font-weight: 800 !important;
}

.header-accent {
    width: 60px;
    height: 4px;
    border-radius: 4px;
}

/* Card Styling */
.feature-card {
    border: none;
    overflow: hidden;
    height: 100%;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275) !important;
    position: relative;
}

.feature-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08) !important;
}

.card-accent {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 4px;
    opacity: 0.6;
}

.card-body-content {
    padding: 16px 8px;
}

.icon-wrapper {
    width: 64px;
    height: 64px;
    border-radius: 18px;
    font-size: 28px;
    margin-bottom: 24px;
    transition: transform 0.4s ease;
}

.feature-card:hover .icon-wrapper {
    transform: scale(1.1) rotate(5deg);
}

.feature-title {
    margin-bottom: 16px !important;
    font-weight: 700 !important;
}

.feature-desc {
    font-size: 15px !important;
    line-height: 1.7 !important;
    margin-bottom: 24px !important;
}

.card-action {
    margin-top: auto;
}

.action-text {
    font-weight: 700;
}

.action-arrow {
    transition: transform 0.2s ease;
    margin-left: 4px;
}

.feature-card:hover .action-arrow {
    transform: translateX(4px);
}

/* Entrance Animation */
.feature-entrance {
    animation: slideUp 0.6s ease both;
}

@keyframes slideUp {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
}

@media (max-width: 768px) {
    .features-section { padding: 60px 0; }
    .content-limit { padding: 0 20px; }
}
</style>


