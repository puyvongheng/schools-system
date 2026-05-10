<template>
    <a-modal 
        :open="open" 
        :title="t('lucky_draw_title') || 'ការចាប់ឆ្នោតផ្សងសំណាង (Lucky Draw)'" 
        @cancel="$emit('update:open', false)" 
        :footer="null" 
        width="500px"
        class="lucky-draw-modal"
    >
        <div class="text-center py-4">
            <div class="mb-4">
                <div class="gift-icon-container mx-auto animate-bounce">
                    <GiftOutlined />
                </div>
                <h2 class="mt-3 fw-bold text-heading" :style="{ color: token.colorTextHeading }">Lucky Draw Game</h2>
                <p class="text-muted small">ចាប់ឆ្នោតពីក្នុងចំណោមសិស្ស {{ students.length }} នាក់</p>
            </div>

            <div v-if="winner" class="winner-card p-4 rounded-4 animate-in zoom-in" :style="{ background: token.colorSuccessBg, borderColor: token.colorSuccessBorder }">
                <div class="text-xs fw-bold uppercase mb-2" :style="{ color: token.colorSuccess }">អ្នកឈ្នះគឺ (The Winner is)</div>
                <div class="winner-avatar-container mx-auto mb-3 shadow-sm" :style="{ borderColor: token.colorBgContainer, background: token.colorBgContainer }">
                    <img v-if="winner.user_information?.avatar" :src="`/storage/${winner.user_information.avatar}`" class="w-100 h-100 object-fit-cover">
                    <div v-else class="w-100 h-100 d-flex align-items-center justify-center text-muted fs-2 fw-black">
                        {{ winner.user_information?.first_name?.charAt(0) }}
                    </div>
                </div>
                <h3 class="fs-4 fw-black mb-1" :style="{ color: token.colorTextHeading }">
                    {{ winner.user_information?.first_name }} {{ winner.user_information?.last_name }}
                </h3>
                <p class="fw-bold mb-0 text-muted">ID: {{ winner.code }}</p>
            </div>

            <div v-else-if="spinning" class="spinning-display h-32 d-flex align-items-center justify-center fs-2 fw-black text-primary italic">
                {{ spinningName }}
            </div>

            <div v-else class="h-32 d-flex align-items-center justify-center">
                <div class="px-4 py-2 rounded-3 border fw-bold text-muted" :style="{ background: token.colorFillAlter, borderColor: token.colorBorderSecondary }">
                    ត្រៀមខ្លួនរួចរាល់!
                </div>
            </div>

            <div class="mt-4">
                <a-button 
                    v-if="!winner" 
                    type="primary" 
                    size="large" 
                    @click="startDraw" 
                    :loading="spinning" 
                    block 
                    class="draw-btn"
                >
                    {{ spinning ? 'កំពុងចាប់ឆ្នោត...' : 'ចាប់ផ្តើមចាប់ឆ្នោត (Start Draw)' }}
                </a-button>
                <a-button v-else @click="resetDraw" block size="large" class="rounded-pill fw-bold mt-2">
                    ចាប់ម្តងទៀត (Draw Again)
                </a-button>
            </div>
        </div>
    </a-modal>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { theme } from 'ant-design-vue';
import { useI18n } from 'vue-i18n';
import { GiftOutlined } from '@ant-design/icons-vue';

const { useToken } = theme;
const { token } = useToken();
const { t } = useI18n();

const props = defineProps({
    open: Boolean,
    students: { type: Array, default: () => [] }
});

const emit = defineEmits(['update:open']);

const spinning = ref(false);
const winner = ref(null);
const spinningName = ref('');
let spinInterval = null;

const startDraw = () => {
    if (props.students.length === 0) return;
    spinning.value = true;
    winner.value = null;

    let iterations = 0;
    const maxIterations = 30;

    spinInterval = setInterval(() => {
        const randomIndex = Math.floor(Math.random() * props.students.length);
        const randomStudent = props.students[randomIndex];
        spinningName.value = `${randomStudent.user_information?.first_name} ${randomStudent.user_information?.last_name}`;
        
        iterations++;
        if (iterations > maxIterations) {
            clearInterval(spinInterval);
            winner.value = randomStudent;
            spinning.value = false;
        }
    }, 100);
};

const resetDraw = () => {
    winner.value = null;
    spinningName.value = '';
};
</script>

<style scoped>
.gift-icon-container {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: linear-gradient(135deg, #ff9800, #ff5722);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 36px;
    box-shadow: 0 10px 20px rgba(255, 152, 0, 0.3);
}

.winner-card {
    border: 2px solid;
    transition: all 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}

.winner-avatar-container {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    border: 4px solid;
    overflow: hidden;
}

.draw-btn {
    height: 56px;
    border-radius: 16px;
    font-size: 18px;
    font-weight: 900;
    box-shadow: 0 4px 15px v-bind('token.colorPrimary + "40"');
}

.spinning-display {
    text-shadow: 0 4px 10px v-bind('token.colorPrimary + "20"');
    animation: pulse 0.5s infinite;
}

@keyframes pulse {
    0%, 100% { transform: scale(1); opacity: 1; }
    50% { transform: scale(1.05); opacity: 0.8; }
}

.animate-in {
    animation: zoomIn 0.5s forwards;
}

@keyframes zoomIn {
    from { opacity: 0; transform: scale(0.5); }
    to { opacity: 1; transform: scale(1); }
}
</style>






