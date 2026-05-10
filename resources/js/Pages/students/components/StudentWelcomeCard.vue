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
    }
})


</script>

<template>
    <a-card class="student-card mb-6" :bordered="false">
        
        <div class="card-bg"></div>

        <div class="content">
            
            <!-- Avatar -->
            <div class="avatar">
                <a-avatar 
                    :size="96"
                    :src="$page.props.auth?.user?.avatar 
                        || 'https://ui-avatars.com/api/?name=' + ($page.props.auth?.user?.name || 'User')"
                >
                    <template #icon><UserOutlined /></template>
                </a-avatar>
            </div>

            <!-- Info -->
            <div class="info">

                <h1 class="title">
                    {{ $t('hello') }} {{ student?.user_information?.full_name }}
                </h1>

                <p class="subtitle">
                    {{ $t('welcome_to_nmu_lms') }}
                </p>

                <!-- Meta chips -->
                <div class="chips">

                    <span class="chip">
                        <SolutionOutlined />
                        {{ student?.code }}
                    </span>

                    <span class="chip">
                        <BankOutlined />
                        {{ latestEnrollment?.curriculum?.major_degree_level?.major?.name }}
                    </span>

                    <span v-if="ranking" class="chip chip-highlight">
                        <TrophyOutlined />
                        {{ ranking.rank }}/{{ ranking.total }}
                    </span>

                    <span v-if="ranking" class="chip">
                        {{ ranking.average_score }} ({{ ranking.grade }})
                    </span>

                </div>

            </div>

        </div>

    </a-card>
</template>

<style scoped>

.student-card {
    position: relative;
    overflow: hidden;
    border-radius: 18px;
    background: linear-gradient(135deg, #fbbf24, #f59e0b);
    box-shadow: 0 10px 30px rgba(0,0,0,0.08);
}

/* subtle noise only */
.card-bg {
    position: absolute;
    inset: 0;
    background: url('https://www.transparenttextures.com/patterns/cubes.png');
    opacity: 0.08;
}

.content {
    position: relative;
    display: flex;
    align-items: center;
    gap: 24px;
    padding: 26px;
}

/* Avatar */
.avatar {
    flex-shrink: 0;
}

.avatar :deep(.ant-avatar) {
    border: 3px solid rgba(255,255,255,0.8);
    box-shadow: 0 6px 18px rgba(0,0,0,0.15);
}

/* Text */
.title {
    font-size: 1.8rem;
    font-weight: 800;
    margin: 0;
    color: #1f2937;
}

.subtitle {
    margin-top: 4px;
    font-size: 0.95rem;
    color: rgba(31,41,55,0.75);
}

/* Chips (modern badges) */
.chips {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 14px;
}

.chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 600;

    background: rgba(255,255,255,0.55);
    color: #111827;
    backdrop-filter: blur(8px);
}

/* highlight chip */
.chip-highlight {
    background: rgba(255,255,255,0.85);
    color: #b45309;
}

/* Responsive */
@media (max-width: 768px) {
    .content {
        flex-direction: column;
        text-align: center;
    }

    .chips {
        justify-content: center;
    }

    .title {
        font-size: 1.5rem;
    }
}
</style>






