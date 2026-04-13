<template>
    <section class="features-section">
        <div class="content-limit">
            <!-- Section Header -->
            <div class="features-header">
                <div class="header-eyebrow" :style="{ color: token.colorPrimary }">
                    {{ t('welcome.discover_potential') }}
                </div>
                <h2 class="features-heading" :style="{ color: token.colorTextHeading }">{{ t('welcome.why_choose_nmu') }}</h2>
                <div class="header-accent" :style="{ background: token.colorPrimary }"></div>
            </div>

            <!-- Features Grid -->
            <a-row :gutter="[32, 32]">
                <a-col v-for="(feat, idx) in features" :key="idx" :xs="24" :sm="12" :lg="8">
                    <FeatureCard
                        :title="feat.title"
                        :desc="feat.desc"
                        :color="feat.color"
                        :style="{ animationDelay: `${idx * 100}ms` }"
                        class="feature-entrance"
                    >
                        <template #icon>
                            <component :is="feat.icon" />
                        </template>
                    </FeatureCard>
                </a-col>
            </a-row>
        </div>
    </section>
</template>

<script setup>
import { 
    BookOutlined, 
    BulbOutlined, 
    TeamOutlined, 
    LaptopOutlined, 
    RocketOutlined, 
    RiseOutlined 
} from '@ant-design/icons-vue'
import FeatureCard from './FeatureCard.vue'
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
}

.content-limit {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 32px;
}

.features-header {
    text-align: center;
    margin-bottom: 60px;
    display: flex;
    flex-direction: column;
    align-items: center;
}

.header-eyebrow {
    font-size: 14px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 2px;
    margin-bottom: 12px;
}

.features-heading {
    font-size: 36px;
    font-weight: 800;
    margin-bottom: 20px;
}

.header-accent {
    width: 60px;
    height: 4px;
    border-radius: 4px;
}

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
    .features-heading { font-size: 28px; }
}
</style>
