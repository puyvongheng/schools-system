<template>
    <a-modal :open="open" title="ចុះឈ្មោះចូលរៀនតាមថ្នាក់ (Assign to Class)" @ok="handleOk" @cancel="$emit('update:open', false)" :confirm-loading="submitting" width="680px">
        <!-- Context header -->
        <div v-if="registration" class="mb-4 p-4 bg-blue-50 rounded-xl border border-blue-100 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-blue-600 flex items-center justify-center text-white">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>
                <div>
                    <h4 class="m-0 font-black text-gray-800">{{ registration.academic_year?.name }}</h4>
                    <p class="m-0 text-xs text-gray-400 font-bold uppercase">ជំនាញសំខាន់: {{ registration.major?.name || 'General' }}</p>
                </div>
            </div>
            <div class="text-right">
                <p class="m-0 text-[10px] text-gray-400 font-black uppercase">Balance</p>
                <p class="m-0 text-sm font-black text-red-600">${{ registration.final_fee }}</p>
            </div>
        </div>

        <!-- Info alert: cross-major enrollment -->
        <a-alert
            type="info"
            show-icon
            class="!rounded-lg mb-4"
        >
            <template #message>
                <span class="font-semibold">ចំណាំ:</span> និស្សិតអាចចុះឈ្មោះរៀនជំនាញផ្សេងទៀតបាន
                <strong>លុះត្រាតែវេនសិក្សា (Shift) ខុសគ្នា</strong> ដើម្បីជៀសវាងការជួបពេលវេលា។
                ឧទាហរណ៍: ជំនាញសំខាន់ (ព្រឹក) អាចបន្ថែមជំនាញ (រសៀល/ល្ងាច) បាន។
            </template>
        </a-alert>

        <a-form layout="vertical">
            <a-form-item label="ជ្រើសរើស ឆ្នាំ/ឆមាស/វេន/ជំនាញ (Select Class Offering)" required>
                <a-select
                    v-model:value="form.curriculum_id"
                    placeholder="ជ្រើសរើសថ្នាក់..."
                    :loading="loadingCurriculums"
                    show-search
                    option-filter-prop="label"
                    size="large"
                    @change="onCurriculumChange"
                >
                    <a-select-option
                        v-for="c in curriculums"
                        :key="c.id"
                        :value="c.id"
                        :label="getCurriculumLabel(c)"
                        :disabled="isShiftConflict(c)"
                    >
                        <div class="py-1.5 flex items-center justify-between gap-2">
                            <div class="flex flex-col min-w-0">
                                <!-- Major name (highlighted if different) -->
                                <div class="flex items-center gap-2">
                                    <a-tag
                                        size="small"
                                        :color="isSameMajor(c) ? 'blue' : 'purple'"
                                        class="!text-[9px] !m-0 !px-1.5 !py-0 !border-none font-black"
                                    >
                                        {{ c.majorDegreeLevel?.major?.name || 'N/A' }}
                                    </a-tag>
                                    <a-tag
                                        size="small"
                                        :color="isShiftConflict(c) ? 'red' : 'green'"
                                        class="!text-[9px] !m-0 !px-1.5 !py-0 !border-none font-bold"
                                    >
                                        {{ c.shift?.name || c.studyShift?.name || '?' }}
                                    </a-tag>
                                </div>
                                <span class="text-xs text-gray-600 mt-0.5">
                                    ឆ្នាំ{{ c.year_level }} · ឆមាស{{ c.semester?.name }} · Gen{{ c.generation?.name }}
                                </span>
                            </div>
                            <a-tag v-if="isShiftConflict(c)" color="red" class="!text-[9px] !border-none font-bold shrink-0">
                                វេនជួបគ្នា ⛔
                            </a-tag>
                            <a-tag v-else-if="!isSameMajor(c)" color="purple" class="!text-[9px] !border-none font-bold shrink-0">
                                ជំនាញផ្សេង ✅
                            </a-tag>
                        </div>
                    </a-select-option>
                </a-select>
            </a-form-item>

            <!-- Selected curriculum detail preview -->
            <div v-if="selectedCurriculum" class="mt-1 p-3 rounded-xl border" :class="isShiftConflict(selectedCurriculum) ? 'bg-red-50 border-red-200' : 'bg-green-50 border-green-200'">
                <a-alert
                    v-if="isShiftConflict(selectedCurriculum)"
                    type="error"
                    show-icon
                    :message="`វេន '${selectedCurriculum.shift?.name || selectedCurriculum.studyShift?.name}' ជួបគ្នានឹងវេនបច្ចុប្បន្ន! មិនអាចចុះឈ្មោះបាន។`"
                    class="!rounded-lg"
                />
                <a-alert
                    v-else-if="!isSameMajor(selectedCurriculum)"
                    type="success"
                    show-icon
                    :message="`ជំនាញ '${selectedCurriculum.majorDegreeLevel?.major?.name}' — វេន '${selectedCurriculum.shift?.name || selectedCurriculum.studyShift?.name}' ខុសគ្នា អាចចុះឈ្មោះបាន ✅`"
                    class="!rounded-lg"
                />
                <a-alert
                    v-else
                    type="info"
                    show-icon
                    :message="`ជំនាញដូចគ្នា — ឆមាស${selectedCurriculum.semester?.name} · វេន '${selectedCurriculum.shift?.name || selectedCurriculum.studyShift?.name}'`"
                    class="!rounded-lg"
                />
            </div>
        </a-form>
    </a-modal>
</template>

<script setup>
import { ref, reactive, watch, computed } from 'vue';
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
const selectedCurriculum = ref(null);

const form = reactive({
    curriculum_id: null
});

// Get the shift IDs already used by the student's other enrollments in this registration
const existingShiftIds = computed(() => {
    if (!props.registration?.enrollments?.length) return [];
    return props.registration.enrollments
        .map(e => e.curriculum?.shift_id || e.curriculum?.studyShift?.id)
        .filter(Boolean);
});

const isSameMajor = (c) => {
    if (!props.registration) return true;
    const mdlMajorId = c.majorDegreeLevel?.major?.id;
    return mdlMajorId === props.registration.major_id;
};

const isShiftConflict = (c) => {
    const shiftId = c.shift_id || c.studyShift?.id;
    if (!shiftId) return false;
    return existingShiftIds.value.includes(shiftId);
};

const fetchCurriculums = async () => {
    if (!props.registration) return;
    loadingCurriculums.value = true;
    try {
        // Fetch ALL curriculums for this academic year (no major_id filter)
        const res = await axios.get('/educational/curriculums/json', {
            params: {
                academic_year_id: props.registration.academic_year_id,
                // Intentionally NOT passing major_id to allow cross-major enrollment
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

const getCurriculumLabel = (c) => {
    const major = c.majorDegreeLevel?.major?.name || 'N/A';
    const shift = c.shift?.name || c.studyShift?.name || '?';
    const sem = c.semester?.name || '?';
    const gen = c.generation?.name || '?';
    return `${major} — ឆ្នាំ${c.year_level} ឆមាស${sem} (${shift}) Gen${gen}`;
};

const onCurriculumChange = (val) => {
    selectedCurriculum.value = curriculums.value.find(c => c.id === val) || null;
};

watch(() => props.open, (newVal) => {
    if (newVal) {
        form.curriculum_id = null;
        selectedCurriculum.value = null;
        fetchCurriculums();
    }
});

const handleOk = async () => {
    if (!form.curriculum_id) return message.warning('សូមជ្រើសរើសថ្នាក់សិក្សាជាមុនសិន!');

    if (selectedCurriculum.value && isShiftConflict(selectedCurriculum.value)) {
        return message.error('វេនសិក្សានេះជួបគ្នា! សូមជ្រើសរើសវេនផ្សេង។');
    }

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
