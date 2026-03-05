<template>
                <a-form layout="vertical" :model="form" ref="formRef">

                    <a-row :gutter="24">
                        <a-col :span="24" :lg="12">
                   <a-typography-title :level="4">
                        ព័ត៌មានការសិក្សា
                    </a-typography-title>


                            <a-form-item label="ជ្រើសរើសវេនសិក្សា (Shift)" name="shift_id">
                                <a-select v-model:value="form.shift_id"  placeholder="ជ្រើសរើសវេនសិក្សា (បើចង់ប្ដូរពីកម្មវិធី)" allow-clear
                                    style="width: 100%">
                                    <a-select-option v-for="shift in shifts" :key="shift.id" :value="shift.id">
                                        {{ shift.name }}
                                    </a-select-option>
                                </a-select>
                            </a-form-item>



                            <!-- <pre>{{ curriculums }}</pre> -->

                      <a-form-item label="ជ្រើសរើសកម្មវិធីសិក្សា (Curriculum)" required>
                        <a-select v-model:value="form.curriculum_id" show-search  allowClear :loading="loadingCurriculums"
                        placeholder="ស្វែងរកតាម កម្មវិធីសិក្សា / ជំនាញ..." @change="onSelectCurriculum"
                        option-filter-prop="label" class="curriculum-select" :listHeight="350">
                        
                        <a-select-option v-for="c in curriculums" :key="c.id" :value="c.id"
                            :label="`${c.academic_year?.name} - ${c.name} - ${c.major_degree_level?.major?.name}`">
                            <a-row :gutter="[8, 4]" align="middle">

                                <a-col :span="24">
                                    <a-space>
                                        
                           ជំនាញ: {{ c.major_degree_level?.major?.name }}
                           កម្រិត: {{ c.major_degree_level?.degree_level?.name }}
                        វេនសិក្សា:    {{ c.study_shift?.name }}
                           
                           


                                  
                                    </a-space>
                                </a-col>

                                <a-col :span="24">
                                    <a-space direction="vertical" :size="0">
                                        <a-typography-text type="secondary">
                                            ឆ្នាំសិក្សា: {{ c.academic_year?.name  || '......'}}
                                            ឆមាស: {{ c.semester?.name || '......'}}
                                            ឆ្នាំទី: {{ 
   
      c.year_level || '......'
    }}
                                            ជំនាន:  {{c.generation?.name || '......'}}
                                        </a-typography-text>
                                    </a-space>
                                </a-col>

                                <a-col :span="24" style="margin-top: 4px;">
                                    <a-space align="center">
                                        <a-typography-text type="success" strong>
                                            {{ formatCurrency(c.price) }}
                                        </a-typography-text>
                                    </a-space>
                                </a-col>

                            </a-row>
                        </a-select-option>
                    </a-select>
                </a-form-item>

                            <transition name="fade">
                                <a-card v-if="selectedCurriculum" size="small"
                                    class="bg-blue-50 border-blue-100 mt-4 rounded-lg">
                                    <template #title>
                                        <span class="text-blue-700"><i
                                                class="bi bi-info-circle me-2"></i>ព័ត៌មានលម្អិត</span>
                                    </template>

                                    <a-descriptions :column="1" size="small">
                 
                                        <a-descriptions-item label="ជំនាញ">
                                        {{ selectedCurriculum.major_degree_level?.major?.name || '......' }}
                                        </a-descriptions-item>
                                        <a-descriptions-item label="កម្រិត">
                                            <a-tag
                                                :color="getDegreeColor(selectedCurriculum.major_degree_level?.degree_level?.name)">
                                                {{ selectedCurriculum.major_degree_level?.degree_level?.name || '......' }}
                                            </a-tag>
                                        </a-descriptions-item>
                                        <a-descriptions-item label="ជំនាន">
                                            {{ selectedCurriculum.generation?.name || '......' }}
                                        </a-descriptions-item>

                                        <a-descriptions-item label="តម្លៃ">
                                            {{ formatCurrency(selectedCurriculum.price) }}
                                        </a-descriptions-item>
                                        <a-descriptions-item label="ក្រុម">
                                            {{ selectedCurriculum.group || '......' }}
                                        </a-descriptions-item>
                                        <a-descriptions-item label="ឆ្នាំទឹកប្រាក់">
                                            {{ selectedCurriculum.year_level || '......' }}
                                            
                                     {{ 
                                        selectedCurriculum.year_level === 1 ? 'I' :
                                        selectedCurriculum.year_level === 2 ? 'II' :
                                        selectedCurriculum.year_level === 3 ? 'III' :
                                        selectedCurriculum.year_level === 4 ? 'IV' :
                                        selectedCurriculum.year_level || '......'
                                        }}

                                        </a-descriptions-item>




                                        <a-descriptions-item label="វេនសិក្សា">
                                            <span v-if="form.shift_id" class="font-bold text-purple-600">
                                                {{shifts.find(s => s.id === form.shift_id)?.name}}
                                            </span>
                                            <span v-else-if="selectedCurriculum.study_shift" class="font-bold text-purple-600">
                                                {{selectedCurriculum.study_shift?.name}} (មកពីកម្មវិធី)
                                            </span>
                                            <span v-else class="text-gray-400 text-xs">-</span>
                                        </a-descriptions-item>
                                    </a-descriptions>
                                </a-card>
                            </transition>
                        </a-col>

              <a-col :span="24" :lg="12" class="mt-6 lg:mt-0">
                   <a-typography-title :level="4">
                        ព័ត៌មានការសិក្សា
                    </a-typography-title>
                    <a-card>
                        <a-flex gap="middle" vertical>

                          <a-typography-text>
                                តម្លៃសិក្សា:
                                {{ formatCurrency(selectedCurriculum?.price) }}

                          </a-typography-text>


    
                    <a-divider style="margin: 12px 0" />

                          <a-typography-text>
                                ប្រាក់ត្រូវបង់សរុប:
                                {{ formatCurrency(calculatedGrandTotal) }}
                           </a-typography-text>
                            <a-typography-text :class="remainingAmount > 0 ? 'text-red-500' : 'text-green-500'">
                                ប្រាក់នៅសល់:
                                {{ formatCurrency(remainingAmount) }}
                           </a-typography-text>
                        </a-flex>
                    </a-card>
                   <br>
                    <a-button type="primary" size="large" block :loading="loading" @click="submitAll">
                                 
                                  ចុះឈ្មោះ
                   </a-button>
                        </a-col>
                    </a-row>
                </a-form>


        <a-modal v-model:open="showResultModal" :footer="null" :closable="true" centered width="600px">
            <a-result status="success" title="ការចុះឈ្មោះជោគជ័យ!">
           <template #subTitle>
                </template>

                <template #extra>

                    <pre>{{ result }}</pre>

         


                </template>
            </a-result>
        </a-modal>
 
</template>

<script setup>
    import { ref, computed, onMounted } from 'vue';
    import axios from 'axios';
    import { message } from 'ant-design-vue';
    import { CalendarOutlined, CheckCircleOutlined } from '@ant-design/icons-vue';
    import dayjs from 'dayjs';

    const props = defineProps({
        id: { type: [String, Number], required: true }
    });

    // --- State ---
    const studentId = ref(props.id);
    const curriculums = ref([]);
    const shifts = ref([]);
    const selectedCurriculum = ref(null);
    const loading = ref(false);
    const loadingCurriculums = ref(false);
    const result = ref(null);
    const showResultModal = ref(false);

    const form = ref({
        student_id: studentId.value,
        curriculum_id: null,
        shift_id: null,
        amount_due: 0,
        amount_paid: 0,
        payment_method_id: null,
    });

    // --- Helpers ---
    const formatDate = (dateString) => {
        if (!dateString) return 'N/A';
        return dayjs(dateString).format('DD MMM YYYY');
    };

    const formatCurrency = (val) => {
        return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(Number(val || 0));
    };

    const getDegreeColor = (name) => {
        const colors = { 'Associate': 'cyan', 'Bachelor': 'blue', 'Master': 'purple', 'Doctorate': 'gold' };
        return colors[name] || 'default';
    };

    const calculateFinalPrice = (curriculum) => {
        if (!curriculum) return 0;
        return Number(curriculum.price || 0);
    };

    // --- Computed ---

    const calculatedGrandTotal = computed(() => {
        if (!selectedCurriculum.value) return 0;
        return calculateFinalPrice(selectedCurriculum.value);
    });

    const remainingAmount = computed(() => {
        const paid = Number(form.value.amount_paid || 0);
        return Math.max(0, calculatedGrandTotal.value - paid);
    });

    // --- Actions ---
    async function loadCurriculums() {
        loadingCurriculums.value = true;
        try {
            const { data } = await axios.get('/educational/curriculums/json');
            // Filter only active
            curriculums.value = data.curriculums.filter(c => c.is_active) || [];
            shifts.value = data.shifts || [];
        } catch (e) {
            console.error(e);
            message.error('មិនអាចទាញទិន្នន័យកម្មវិធីសិក្សាបានទេ');
        } finally {
            loadingCurriculums.value = false;
        }
    }

    function onSelectCurriculum(id) {
        const curriculum = curriculums.value.find(p => p.id === id);
        selectedCurriculum.value = curriculum;

        if (curriculum) {
            form.value.curriculum_id = curriculum.id;
            // auto select shift if the curriculum has one
            if (curriculum.shift_id) {
                form.value.shift_id = curriculum.shift_id;
            }

            // Auto Calculate Amount Due
            form.value.amount_due = calculateFinalPrice(curriculum);
            form.value.amount_paid = 0;
        }
    }

    async function submitAll() {
        if (!form.value.student_id) return message.warning('សូមបញ្ចូលលេខសម្គាល់សិស្ស');
        if (!form.value.curriculum_id) return message.warning('សូមជ្រើសរើសកម្មវិធីសិក្សា');

        loading.value = true;
        try {
            const payload = {
                ...form.value,
                payment_status: remainingAmount.value <= 0 ? 'paid' : 'partial',
            };

            const res = await axios.post('/students/enrollWithPayment', payload);
            result.value = res.data.data;
            showResultModal.value = true;
            message.success('ការចុះឈ្មោះបានជោគជ័យ ✅');
        } catch (e) {
            const errorMsg = e.response?.data?.message || 'មានបញ្ហាក្នុងការចុះឈ្មោះ';
            message.error(errorMsg);
        } finally {
            loading.value = false;
        }
    }

    function resetForm() {
        showResultModal.value = false;
        result.value = null;
        selectedCurriculum.value = null;
        form.value = {
            student_id: studentId.value,
            curriculum_id: null,
            shift_id: null,
            amount_due: 0,
            amount_paid: 0,
            payment_method_id: null,
        };
    }

    onMounted(() => loadCurriculums());
</script>

<style scoped>

    /* ធ្វើឲ្យ Select Dropdown ខ្ពស់ ដើម្បីដាក់ Card បានស្អាត */
    :deep(.curriculum-select .ant-select-selector) {
        height: auto !important;
        height: 24px;
      
    }

</style>