<template>
    <a-modal :open="open" title="ការបែងចែកក្រុមដោយចៃដន្យ (Random Grouping)" @cancel="$emit('update:open', false)" :footer="null" width="800px">
        <div class="py-4">
            <div class="text-center mb-8">
                <div class="w-16 h-16 rounded-2xl bg-indigo-600 mx-auto flex items-center justify-center text-white text-3xl shadow-lg mb-4">
                    <i class="fa-solid fa-people-group"></i>
                </div>
                <h2 class="font-black text-gray-800 text-xl m-0">Group Randomizer</h2>
                <p class="text-gray-400 text-sm">បែងចែកសិស្ស {{ students.length }} នាក់ ទៅជាក្រុម</p>
            </div>

            <div v-if="!groups.length && !isGenerating" class="max-w-md mx-auto p-6 bg-gray-50 rounded-2xl border border-gray-100">
                <a-form layout="vertical">
                    <a-form-item label="ចំនួនក្រុមដែលចង់បាន (Number of Groups)">
                        <a-input-number v-model:value="config.numGroups" :min="2" :max="students.length" class="w-full" size="large" />
                    </a-form-item>
                    <a-button type="primary" size="large" block @click="generateGroups" :disabled="students.length < 2" class="h-12 rounded-xl font-black">
                        បែងចែកក្រុមឥឡូវនេះ (Generate Groups)
                    </a-button>
                </a-form>
            </div>

            <div v-else-if="isGenerating" class="flex flex-col items-center justify-center py-12">
                <div class="relative w-32 h-32 mb-8">
                    <div class="absolute inset-0 border-4 border-indigo-100 rounded-full"></div>
                    <div class="absolute inset-0 border-4 border-indigo-600 rounded-full border-t-transparent animate-spin"></div>
                    <div class="absolute inset-0 flex items-center justify-center text-4xl text-indigo-600 animate-pulse">
                        <i class="fa-solid fa-shuffle"></i>
                    </div>
                </div>
                <div class="text-2xl font-black text-indigo-600 italic animate-bounce">
                    {{ spinningName }}
                </div>
                <p class="mt-4 text-gray-400 font-bold uppercase tracking-widest text-xs">កំពុងរៀបចំក្រុម (Assigning Teams...)</p>
            </div>

            <div v-else class="groups-container grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <div v-for="(group, idx) in groups" :key="idx" class="group-card bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden animate-in fade-in slide-in-from-bottom-4 duration-500" :style="{ animationDelay: `${idx * 100}ms` }">
                    <div class="p-3 bg-indigo-50 border-b border-indigo-100 flex items-center justify-between">
                        <span class="font-black text-indigo-600">GROUP {{ idx + 1 }}</span>
                        <a-badge :count="group.length" :number-style="{ backgroundColor: '#4f46e5' }" />
                    </div>
                    <div class="p-4 space-y-3 max-h-64 overflow-y-auto">
                        <div v-for="s in group" :key="s.id" class="flex items-center gap-3">
                            <a-avatar :size="32" :src="s.user_information?.avatar ? `/storage/${s.user_information.avatar}` : null">
                                {{ s.user_information?.first_name?.charAt(0) }}
                            </a-avatar>
                            <div>
                                <div class="text-xs font-bold text-gray-800">{{ s.user_information?.first_name }} {{ s.user_information?.last_name }}</div>
                                <div class="text-[10px] text-gray-400">ID: {{ s.code }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div v-if="groups.length" class="mt-8 flex justify-center gap-4">
                <a-button @click="reset" size="large" class="rounded-xl px-8">រៀបរាប់ជាថ្មី (Reset)</a-button>
                <a-button type="primary" size="large" @click="generateGroups" class="rounded-xl px-8 font-black">ប្តូរក្រុមម្តងទៀត (Re-Shuffle)</a-button>
            </div>
        </div>
    </a-modal>
</template>

<script setup>
import { ref, reactive } from 'vue';

const props = defineProps({
    open: Boolean,
    students: { type: Array, default: () => [] }
});

const emit = defineEmits(['update:open']);

const config = reactive({
    numGroups: 2
});

const groups = ref([]);
const isGenerating = ref(false);
const spinningName = ref('');

const generateGroups = async () => {
    isGenerating.value = true;
    groups.value = [];

    // Animation phase
    let iterations = 0;
    const maxIterations = 15;
    const interval = setInterval(() => {
        const randomIndex = Math.floor(Math.random() * props.students.length);
        const s = props.students[randomIndex];
        spinningName.value = `${s.user_information?.first_name} ${s.user_information?.last_name}`;
        iterations++;
        
        if (iterations >= maxIterations) {
            clearInterval(interval);
            finishGeneration();
        }
    }, 100);
};

const finishGeneration = () => {
    const shuffled = [...props.students].sort(() => Math.random() - 0.5);
    const result = Array.from({ length: config.numGroups }, () => []);
    
    shuffled.forEach((student, index) => {
        result[index % config.numGroups].push(student);
    });

    groups.value = result;
    isGenerating.value = false;
};

const reset = () => {
    groups.value = [];
};
</script>

<style scoped>
.group-card {
    transition: transform 0.2s;
}
.group-card:hover {
    transform: translateY(-4px);
}
</style>
