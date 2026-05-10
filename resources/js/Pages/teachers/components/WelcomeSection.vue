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
    <div class="col-12">
        <transition name="fade-slide" appear>
            <a-card class="modern-card mb-4" :bordered="false">
                
                <div class="card-content">
                    
                    <!-- LEFT: Avatar -->
                    <div class="avatar-section">
                        <a-avatar 
                            :size="88"
                            :src="teacher?.user_information?.avatar 
                                ? `/storage/${teacher.user_information.avatar}` 
                                : null"
                            class="avatar-modern"
                        >
                            <template #icon><UserOutlined /></template>
                        </a-avatar>
                        <span class="status-dot"></span>
                    </div>

                    <!-- RIGHT: Info -->
                    <div class="info-section">
                        <h2 class="title">
                            {{ $t('hello') }}, 
                            <span>{{ teacher?.user_information?.full_name }}</span>
                        </h2>

                        <p class="subtitle">
                            {{ $t('welcome_to_nmu_lms') }}
                        </p>

                        <div class="meta">
                            <span class="chip">
                                <BookOutlined />
                                {{ teacher?.position || $t('teacher') }}
                            </span>

                            <span class="chip">
                                <UserOutlined />
                                {{ $t('id') }}: {{ teacher?.code }}
                            </span>
                        </div>
                    </div>

                </div>

            </a-card>
        </transition>
    </div>
</template>

<style scoped>.modern-card {
    border-radius: 20px;
    background: linear-gradient(135deg, v-bind('token.colorPrimary'), #0f172a);
    box-shadow: 0 8px 30px rgba(0,0,0,0.08);
    overflow: hidden;
}

/* Layout */
.card-content {
    display: flex;
    align-items: center;
    gap: 24px;
    padding: 28px;
    flex-wrap: wrap;
}

/* Avatar */
.avatar-section {
    position: relative;
}

.avatar-modern {
    border: 3px solid rgba(255,255,255,0.3);
    box-shadow: 0 6px 20px rgba(0,0,0,0.2);
}

.status-dot {
    position: absolute;
    bottom: 6px;
    right: 6px;
    width: 14px;
    height: 14px;
    background: #22c55e;
    border-radius: 50%;
    border: 2px solid white;
}

/* Text */
.title {
    font-size: 1.8rem;
    font-weight: 700;
    color: #fff;
}

.title span {
    opacity: 0.9;
}

.subtitle {
    margin-top: 4px;
    color: rgba(255,255,255,0.7);
    font-size: 0.95rem;
}

/* Chips */
.meta {
    margin-top: 14px;
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 12px;
    background: rgba(255,255,255,0.15);
    color: #fff;
    backdrop-filter: blur(6px);
}

/* Animation */
.fade-slide-enter-active {
    transition: all 0.5s ease;
}

.fade-slide-enter-from {
    opacity: 0;
    transform: translateY(-10px);
}

/* Responsive */
@media (max-width: 768px) {
    .card-content {
        flex-direction: column;
        text-align: center;
    }

    .meta {
        justify-content: center;
    }
}
</style>






