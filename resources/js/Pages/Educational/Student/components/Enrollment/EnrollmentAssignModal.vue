<template>
    <a-modal :open="open" title="ចុះឈ្មោះចូលរៀនតាមថ្នាក់ (Assign to Class)" @ok="handleOk" @cancel="$emit('update:open', false)" :confirm-loading="submitting" width="600px">
        <div v-if="registration" class="mb-6 p-4 bg-blue-50 rounded-xl border border-blue-100 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-blue-600 flex items-center justify-center text-white">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>
                <div>
                    <h4 class="m-0 font-black text-gray-800">{{ registration.academic_year?.name }}</h4>
                    <p class="m-0 text-xs text-gray-400 font-bold uppercase">{{ registration.major?.name || 'General' }}</p>
                </div>
            </div>
            <div class="text-right">
                <p class="m-0 text-[10px] text-gray-400 font-black uppercase">Balance</p>
                <p class="m-0 text-sm font-black text-red-600">${{ registration.final_fee }}</p>
            </div>
        </div>

        <a-form layout="vertical">
            <a-form-item label="ជ្រើសរើស ឆមាស/វេន/ក្រុមសិក្សា (Select Class offering)" required>
                <a-select v-model:value="form.curriculum_id" placeholder="Choose a curriculum..." :loading="loadingCurriculums" show-search option-filter-prop="label">
                    <a-select-option v-for="c in curriculums" :key="c.id" :value="c.id" :label="getCurriculumLabel(c)">
                        <div class="py-1">
                            <span class="font-black text-blue-600">Semester {{ c.semester?.name }}</span>
                            <span class="mx-2 text-gray-300">|</span>
                            <span class="font-bold text-gray-800">{{ c.shift?.name }}</span>
                            <span class="mx-2 text-gray-300">|</span>
                            <span class="text-xs text-gray-400">Gen {{ c.generation?.name }} / Group {{ c.group?.name }}</span>
                        </div>
                    </a-select-option>
                </a-select>
            </a-form-item>
        </a-form>
    </a-modal>
</template>

<script setup>
import { ref, reactive, watch } from 'vue';
import axios from 'axios';
import { message } from 'ant-design-vue';

const props = defineProps({
    open: Boolean,
    registration: Object,
    studentId: [Number, String]
});

const emit = defineEmits(['update:open', 'success']);

const submitting = ref(false);
const loadingCurriculums = ref(false);
const curriculums = ref([]);

const form = reactive({
    curriculum_id: null
});

const fetchCurriculums = async () => {
    if (!props.registration) return;
    loadingCurriculums.value = true;
    try {
        // Fetch only curriculums that match the registration's major and academic year
        const res = await axios.get('/educational/curriculums/json', {
            params: {
                academic_year_id: props.registration.academic_year_id,
                major_id: props.registration.major_id
            }
        });
        curriculums.value = res.data.curriculums;
    } catch (err) {
        message.error('មិនអាចទាញយកទិន្នន័យថ្នាក់សិក្សាបានទេ ❌');
        console.error(err);
    } finally {
        loadingCurriculums.value = false;
    }
};

const getCurriculumLabel = (c) => `Semester ${c.semester?.name} - ${c.shift?.name} (${c.group?.name})`;

watch(() => props.open, (newVal) => {
    if (newVal) {
        form.curriculum_id = null;
        fetchCurriculums();
    }
});

const handleOk = async () => {
    if (!form.curriculum_id) return message.warning('សូមជ្រើសរើសថ្នាក់សិក្សាជាមុនសិន!');
    
    submitting.value = true;
    try {
        await axios.post('/students/enroll', {
            student_id: props.studentId,
            curriculum_id: form.curriculum_id
        });
        message.success('ចុះឈ្មោះចូលរៀនបានជោគជ័យ ✅');
        emit('success');
        emit('update:open', false);
    } catch (err) {
        message.error(err.response?.data?.message || 'មានបញ្ហាក្នុងការចុះឈ្មោះ ❌');
    } finally {
        submitting.value = false;
    }
};
</script>






