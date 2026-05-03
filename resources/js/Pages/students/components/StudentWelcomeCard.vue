<script setup>
import { computed } from 'vue'
import { UserOutlined, SolutionOutlined, BankOutlined, FilterOutlined, TrophyOutlined } from '@ant-design/icons-vue'
import { theme } from 'ant-design-vue'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    student: {
        type: Object,
        default: null
    },
    latestEnrollment: {
        type: Object,
        default: null
    },
    ranking: {
        type: Object,
        default: null
    },
    options: {
        type: Object,
        default: () => ({ history: [] })
    },
    selectedPeriodKey: {
        type: String,
        default: ''
    }
})

const emit = defineEmits(['update:selectedPeriodKey', 'periodChange'])

const internalPeriodKey = computed({
    get: () => props.selectedPeriodKey,
    set: (val) => emit('update:selectedPeriodKey', val)
})

const handlePeriodChange = (val) => {
    emit('periodChange', val)
}
</script>

<template>
    <a-card :bordered="true" class="welcome-glass-card mb-6">
        <div class="welcome-gradient-overlay"></div>
        <div class="welcome-content">
            <div class="welcome-inner-layout">
                <div class="avatar-wrapper">
                    <a-avatar 
                        :size="100" 
                        :src="$page.props.auth?.user?.avatar || 'https://ui-avatars.com/api/?name=' + ($page.props.auth?.user?.name || 'User')"
                        alt="User Avatar" 
                        class="premium-avatar"
                    >
                        <template #icon><UserOutlined /></template>
                    </a-avatar>
                </div>
                <div class="welcome-text-group">
                    <h1 class="greeting text-white">
                        {{ $t('hello') }} {{ student?.user_information?.full_name }}
                    </h1>
                    <p class="subtitle">{{ $t('welcome_to_nmu_lms') }}</p>
                    <div class="badge-row mt-3">
                        <div class="glass-badge">
                            <SolutionOutlined /> {{ $t('id') }}: {{ student?.code }}
                        </div>
                        <div class="glass-badge">
                            <BankOutlined /> {{ latestEnrollment?.curriculum?.major_degree_level?.major?.name }}
                        </div>
                        <div class="glass-badge badge-year p-0">
                            <a-select 
                                v-model:value="internalPeriodKey" 
                                class="badge-select" 
                                :bordered="false"
                                @change="handlePeriodChange"
                            >
                                <template #prefix><FilterOutlined class="mr-1" /></template>
                                <a-select-option v-for="h in options.history" :key="`${h.academic_year_id}-${h.semester_id}-${h.year_level}`" :value="`${h.academic_year_id}-${h.semester_id}-${h.year_level}`">
                                    {{ h.academic_year_name }} | {{ h.semester_name }} | ឆ្នាំទី {{ h.year_level }}
                                </a-select-option>
                            </a-select>
                        </div>
                        <div v-if="ranking" class="glass-badge badge-semester">
                            <TrophyOutlined class="gold mr-2" /> {{ $t('ranking') }}: {{ ranking.rank }}/{{ ranking.total }}
                        </div>
                        <div v-if="ranking" class="glass-badge badge-grade">
                            {{ $t('average_grade') }}: {{ ranking.average_score }} ({{ ranking.grade }})
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </a-card>
</template>

<style scoped>
.welcome-glass-card {
    position: relative;
    overflow: hidden;
    border-radius: 24px;
    background: linear-gradient(135deg, #FBBF24 0%, #D97706 100%);
    box-shadow: 0 15px 40px rgba(217, 119, 6, 0.25);
    border: 1px solid rgba(255, 255, 255, 0.4);
}

.welcome-gradient-overlay {
    position: absolute;
    inset: 0;
    background: url('https://www.transparenttextures.com/patterns/cubes.png');
    opacity: 0.15; /* Lower opacity for dark pattern on yellow */
    mix-blend-mode: overlay;
}

.welcome-content {
    position: relative;
    z-index: 1;
    padding: 30px 24px;
}

.welcome-inner-layout {
    display: flex;
    align-items: center;
    gap: 32px;
}

.avatar-wrapper {
    position: relative;
    flex-shrink: 0;
}

.premium-avatar {
    border: 4px solid #ffffff;
    box-shadow: 0 8px 25px rgba(217, 119, 6, 0.4);
    background-color: #fff;
}

.avatar-status-dot {
    position: absolute;
    bottom: 5px;
    right: 5px;
    width: 22px;
    height: 22px;
    background: #10B981; /* Emerald green for active */
    border: 4px solid #FBBF24; /* Match yellow bg */
    border-radius: 50%;
}

.greeting {
    font-family: 'Inter', sans-serif;
    font-size: clamp(1.6rem, 4vw, 2.4rem);
    font-weight: 800;
    margin: 0;
    letter-spacing: -0.5px;
    color: #1E293B !important; /* Slate-800 for high contrast */
    text-shadow: 0 1px 2px rgba(255,255,255,0.3);
}

.subtitle {
    font-size: 1.1rem;
    font-weight: 500;
    color: #334155; /* Slate-700 */
    margin-top: 6px;
    letter-spacing: 0.2px;
}

.badge-row {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 16px;
}

.glass-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 6px 16px;
    background: rgba(255, 255, 255, 0.6);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border: 1px solid rgba(255, 255, 255, 0.8);
    border-radius: 30px;
    color: #0F172A; /* Very dark slate */
    font-weight: 600;
    font-size: 13px;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.04);
    transition: transform 0.2s ease, background 0.2s ease;
}

.glass-badge:hover {
    transform: translateY(-2px);
    background: rgba(255, 255, 255, 0.85);
}

.badge-year     { background: rgba(255, 255, 255, 0.7); }
.badge-semester { background: rgba(255, 255, 255, 0.8); }
.badge-grade    { background: rgba(255, 255, 255, 0.9); }

.badge-select {
    color: #0F172A !important;
    min-width: 150px;
}

:deep(.badge-select .ant-select-selection-item) {
    color: #0F172A !important;
    font-weight: 700;
}
:deep(.badge-select .ant-select-arrow) {
    color: rgba(15, 23, 42, 0.6) !important;
}

.p-0 { padding: 0 !important; }
.text-white { color: #1E293B !important; } /* Override text-white with dark for yellow bg */

.gold { color: #D97706; } /* Match icon color to the dark orange/yellow */

/* Responsive Layout */
@media (max-width: 768px) {
    .welcome-inner-layout {
        flex-direction: column;
        text-align: center;
        gap: 16px;
    }
    
    .badge-row {
        justify-content: center;
        margin-top: 12px;
    }
    
    .welcome-content {
        padding: 24px 16px;
    }

    .greeting {
        font-size: 1.5rem;
    }

    .glass-badge {
        font-size: 12px;
        padding: 5px 12px;
    }
}
</style>
