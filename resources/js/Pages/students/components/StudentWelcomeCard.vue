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
    <div class="student-welcome-container mb-8 relative overflow-hidden rounded-[2.5rem] shadow-2xl transition-all duration-500 hover:shadow-primary/20">
        <!-- Premium Mesh Gradient Background -->
        <div class="absolute inset-0 bg-mesh opacity-90 transition-transform duration-1000 group-hover:scale-110"></div>
        <div class="absolute inset-0 bg-gradient-to-tr from-primary/20 via-transparent to-white/10"></div>
        
        <div class="relative z-10 p-8 md:p-12 flex flex-col md:flex-row items-center gap-8 md:gap-12">
            
            <!-- Avatar with Dynamic Ring -->
            <div class="relative shrink-0">
                <div class="absolute -inset-2 bg-white/30 backdrop-blur-xl rounded-[3rem] animate-pulse"></div>
                <div class="relative w-32 h-32 md:w-40 md:h-40 rounded-[2.8rem] border-4 border-white shadow-2xl overflow-hidden group">
                    <img 
                        :src="student?.user_information?.avatar 
                            ? (student.user_information.avatar.includes('storage') 
                                ? '/' + student.user_information.avatar.replace(/^\//, '') 
                                : '/storage/' + student.user_information.avatar)
                            : 'https://ui-avatars.com/api/?name=' + (student?.user_information?.full_name || 'User') + '&background=random&size=200'"
                        class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110"
                    />
                </div>
            </div>

            <!-- Info Section -->
            <div class="flex-1 text-center md:text-left">
                <div class="space-y-1 mb-6">
                    <h1 class="text-3xl md:text-5xl font-black text-slate-900 leading-tight m-0 tracking-tight">
                        {{ $t('hello') }}, <span class="text-primary" :style="{ color: token.colorPrimary }">{{ student?.user_information?.full_name || $page.props.auth?.user?.name }}</span>
                    </h1>
                    <p class="text-lg text-slate-600 font-medium m-0 opacity-80 italic">
                        {{ $t('welcome_to_nmu_lms') || 'Welcome to your academic portal' }}
                    </p>
                </div>

                <!-- Modern Glassmorphism Metrics -->
                <div class="flex flex-wrap justify-center md:justify-start gap-3">
                    <div class="glass-chip">
                        <SolutionOutlined class="text-primary" :style="{ color: token.colorPrimary }" />
                        <span>{{ student?.code || 'NO-CODE' }}</span>
                    </div>

                    <div class="glass-chip">
                        <BankOutlined class="text-indigo-600" />
                        <span class="max-w-[200px] truncate">{{ latestEnrollment?.curriculum?.major_degree_level?.major?.name || 'Academic Program' }}</span>
                    </div>

                    <div v-if="ranking" class="glass-chip highlight">
                        <TrophyOutlined class="text-amber-600" />
                        <span class="font-bold">{{ ranking.rank }} / {{ ranking.total }}</span>
                    </div>

                    <div v-if="ranking" class="glass-chip secondary">
                        <span class="text-xs font-bold">{{ ranking.average_score }}</span>
                        <a-tag color="processing" class="m-0 rounded-lg !border-none !text-[9px] font-black uppercase">{{ ranking.grade }}</a-tag>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.student-welcome-container {
    background: #fff;
}

.bg-mesh {
    background-color: #ffffff;
    background-image: 
        radial-gradient(at 0% 0%, hsla(253,16%,7%,1) 0, transparent 50%), 
        radial-gradient(at 50% 0%, hsla(225,39%,30%,1) 0, transparent 50%), 
        radial-gradient(at 100% 0%, hsla(339,49%,30%,1) 0, transparent 50%),
        radial-gradient(at 0% 100%, hsla(339,49%,30%,1) 0, transparent 50%),
        radial-gradient(at 100% 100%, hsla(253,16%,7%,1) 0, transparent 50%);
    filter: blur(80px) saturate(150%);
    opacity: 0.1;
}

.glass-chip {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 18px;
    background: rgba(255, 255, 255, 0.7);
    backdrop-filter: blur(12px);
    border: 1px solid rgba(255, 255, 255, 0.5);
    border-radius: 1.2rem;
    font-size: 0.85rem;
    font-weight: 700;
    color: #1e293b;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03);
    transition: all 0.3s ease;
}

.glass-chip:hover {
    transform: translateY(-2px);
    background: rgba(255, 255, 255, 0.9);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.05);
}

.glass-chip.highlight {
    background: rgba(255, 255, 255, 0.9);
    border-color: #fbbf24;
}

.glass-chip.secondary {
    background: rgba(15, 23, 42, 0.05);
    border-color: transparent;
}
</style>






