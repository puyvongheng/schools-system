<template>
    <a-modal :open="open" title="ការចាប់ឆ្នោតផ្សងសំណាង (Lucky Draw)" @cancel="$emit('update:open', false)" :footer="null" width="500px">
        <div class="text-center py-8">
            <div class="mb-6">
                <div class="w-24 h-24 rounded-full bg-gradient-to-tr from-yellow-400 to-orange-500 mx-auto flex items-center justify-center text-white text-4xl shadow-lg animate-bounce">
                    <i class="fa-solid fa-gift"></i>
                </div>
                <h2 class="mt-4 font-black text-gray-800 text-xl">Lucky Draw Game</h2>
                <p class="text-gray-400 text-sm">ចាប់ឆ្នោតពីក្នុងចំណោមសិស្ស {{ students.length }} នាក់</p>
            </div>

            <div v-if="winner" class="winner-card p-6 rounded-2xl bg-green-50 border-2 border-green-200 shadow-sm animate-in fade-in zoom-in duration-500">
                <div class="text-xs text-green-500 font-bold uppercase mb-2">អ្នកឈ្នះគឺ (The Winner is)</div>
                <div class="w-20 h-20 rounded-full mx-auto mb-3 border-2 border-white shadow-md overflow-hidden bg-white">
                    <img v-if="winner.user_information?.avatar" :src="`/storage/${winner.user_information.avatar}`" class="w-full h-full object-cover">
                    <div v-else class="w-full h-full flex items-center justify-center bg-gray-100 text-gray-400 text-2xl font-black">
                        {{ winner.user_information?.first_name?.charAt(0) }}
                    </div>
                </div>
                <h3 class="text-2xl font-black text-gray-800 mb-1">
                    {{ winner.user_information?.first_name }} {{ winner.user_information?.last_name }}
                </h3>
                <p class="text-gray-500 font-bold mb-0">ID: {{ winner.code }}</p>
            </div>

            <div v-else-if="spinning" class="spinning-display h-32 flex items-center justify-center text-3xl font-black text-blue-600 italic">
                {{ spinningName }}
            </div>

            <div v-else class="h-32 flex items-center justify-center">
                <div class="px-6 py-3 bg-gray-50 rounded-xl border border-gray-100 text-gray-400 font-bold">
                    ត្រៀមខ្លួនរួចរាល់!
                </div>
            </div>

            <div class="mt-8">
                <a-button v-if="!winner" type="primary" size="large" @click="startDraw" :loading="spinning" block class="h-14 rounded-xl text-lg font-black shadow-md">
                    {{ spinning ? 'កំពុងចាប់ឆ្នោត...' : 'ចាប់ផ្តើមចាប់ឆ្នោត (Start Draw)' }}
                </a-button>
                <a-button v-else @click="resetDraw" block class="h-12 rounded-xl font-bold">
                    ចាប់ម្តងទៀត (Draw Again)
                </a-button>
            </div>
        </div>
    </a-modal>
</template>

<script setup>
import { ref, onMounted } from 'vue';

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
.winner-card {
    background-image: radial-gradient(circle at top right, rgba(34, 197, 94, 0.05), transparent);
}
.spinning-display {
    text-shadow: 0 4px 6px rgba(37, 99, 235, 0.1);
    animation: pulse 0.5s infinite;
}
@keyframes pulse {
    0%, 100% { transform: scale(1); opacity: 1; }
    50% { transform: scale(1.05); opacity: 0.8; }
}
</style>
