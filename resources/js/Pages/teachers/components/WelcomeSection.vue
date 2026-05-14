<script setup>
import { 
    UserOutlined, 
    CalendarOutlined, 
    BookOutlined, 
    FileTextOutlined 
} from '@ant-design/icons-vue'
import { theme } from 'ant-design-vue'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    teacher: Object,
})
</script><template>
    <div class="teacher-welcome-container mb-8 relative overflow-hidden rounded-[2.8rem] shadow-2xl transition-all duration-500 hover:shadow-primary/20">
        <!-- Premium Mesh Gradient Background -->
        <div class="absolute inset-0 bg-mesh opacity-90 transition-transform duration-1000 group-hover:scale-110"></div>
        <div class="absolute inset-0 bg-gradient-to-tr from-slate-900/40 via-transparent to-white/10"></div>
        
        <div class="relative z-10 p-8 md:p-12 flex flex-col md:flex-row items-center gap-8 md:gap-12">
            
            <!-- Avatar with Interactive Ring -->
            <div class="relative shrink-0">
                <div class="absolute -inset-2 bg-primary/20 backdrop-blur-xl rounded-[3.2rem] animate-pulse" :style="{ backgroundColor: token.colorPrimary + '20' }"></div>
                <div class="relative w-32 h-32 md:w-40 md:h-40 rounded-[3rem] border-4 border-white/20 shadow-2xl overflow-hidden group">
                    <img 
                        :src="teacher?.user_information?.avatar 
                            ? `/storage/${teacher.user_information.avatar}`
                            : 'https://ui-avatars.com/api/?name=' + (teacher?.user_information?.full_name || 'Teacher') + '&background=random&size=200'"
                        class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110"
                    />
                    <div class="absolute bottom-2 right-2 w-5 h-5 bg-emerald-500 border-4 border-slate-900 rounded-full shadow-lg"></div>
                </div>
            </div>

            <!-- Info Section -->
            <div class="flex-1 text-center md:text-left">
                <div class="space-y-2 mb-8">
                    <h1 class="text-3xl md:text-5xl font-black text-white leading-tight m-0 tracking-tight">
                        {{ $t('hello') }}, <span class="text-primary" :style="{ color: token.colorPrimary }">{{ teacher?.user_information?.full_name }}</span>
                    </h1>
                    <p class="text-lg text-slate-300 font-medium m-0 opacity-80 italic">
                        {{ $t('welcome_to_nmu_lms') || 'Welcome to your academic teaching portal' }}
                    </p>
                </div>

                <!-- Modern Glassmorphism Metrics -->
                <div class="flex flex-wrap justify-center md:justify-start gap-3">
                    <div class="glass-chip-dark">
                        <BookOutlined class="text-primary" :style="{ color: token.colorPrimary }" />
                        <span>{{ teacher?.position || $t('teacher') }}</span>
                    </div>

                    <div class="glass-chip-dark">
                        <UserOutlined class="text-indigo-400" />
                        <span class="font-bold tracking-wider">{{ teacher?.code || 'NO-ID' }}</span>
                    </div>

                    <div class="glass-chip-dark highlight">
                        <div class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></div>
                        <span class="text-emerald-400 font-bold uppercase tracking-widest text-[10px]">Active Session</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.teacher-welcome-container {
    background: #0f172a;
}

.bg-mesh {
    background-color: #0f172a;
    background-image: 
        radial-gradient(at 0% 0%, hsla(253,16%,15%,1) 0, transparent 50%), 
        radial-gradient(at 50% 0%, hsla(225,39%,30%,1) 0, transparent 50%), 
        radial-gradient(at 100% 0%, hsla(339,49%,30%,1) 0, transparent 50%),
        radial-gradient(at 0% 100%, hsla(339,49%,30%,1) 0, transparent 50%),
        radial-gradient(at 100% 100%, hsla(253,16%,15%,1) 0, transparent 50%);
    filter: blur(60px) saturate(150%);
    opacity: 0.4;
}

.glass-chip-dark {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 18px;
    background: rgba(255, 255, 255, 0.05);
    backdrop-filter: blur(12px);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 1.2rem;
    font-size: 0.85rem;
    font-weight: 700;
    color: #cbd5e1;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    transition: all 0.3s ease;
}

.glass-chip-dark:hover {
    transform: translateY(-2px);
    background: rgba(255, 255, 255, 0.1);
    border-color: rgba(255, 255, 255, 0.2);
}

.glass-chip-dark.highlight {
    background: rgba(16, 185, 129, 0.05);
    border-color: rgba(16, 185, 129, 0.2);
}
</style>






