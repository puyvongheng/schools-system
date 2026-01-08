<template>
    <div class="enroll-with-payment">
        <a-page-header title="ចុះឈ្មោះសិក្សា និងបង់ប្រាក់" />

        <a-card bordered>
            <!-- FILTER PANEL -->
            <a-form layout="vertical">
                <a-row :gutter="16">
                    <a-col :span="6">
                        <a-form-item label="សាលា / Faculty">
                            <a-select v-model:value="filters.faculty_id" placeholder="ជ្រើសរើសសាលា"
                                @change="loadDepartments">
                                <a-select-option v-for="f in faculties" :key="f.id" :value="f.id">
                                    {{ f.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :span="6">
                        <a-form-item label="នាយកដ្ឋាន / Department">
                            <a-select v-model:value="filters.department_id" placeholder="ជ្រើសរើសនាយកដ្ឋាន"
                                @change="loadMajors">
                                <a-select-option v-for="d in departments" :key="d.id" :value="d.id">
                                    {{ d.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :span="6">
                        <a-form-item label="កម្រិតសញ្ញាប័ត្រ / Degree Level">
                            <a-select v-model:value="filters.degree_level_id" placeholder="ជ្រើសកម្រិតសញ្ញាប័ត្រ">
                                <a-select-option v-for="l in degreeLevels" :key="l.id" :value="l.id">
                                    {{ l.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :span="6">
                        <a-form-item label="ប្រភេទសិស្ស / Student Type">
                            <a-select v-model:value="filters.student_type" placeholder="ជ្រើសប្រភេទសិស្ស">
                                <a-select-option value="normal">Normal</a-select-option>
                                <a-select-option value="scholarship">Scholarship</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                </a-row>

                <div class="text-end mb-3">
                    <a-button type="primary" @click="loadPricings" :loading="loadingPricings">
                        🔍 ស្វែងរកតម្លៃសិក្សា
                    </a-button>
                </div>
            </a-form>

            <!-- 🧾 DISPLAY RESULT -->
            <a-table v-if="pricings.length" :dataSource="pricings" :columns="columns" rowKey="id" bordered
                :pagination="false">
                <template #bodyCell="{ column, record }">
                    <template v-if="column.dataIndex === 'final_fee'">
                        <strong>{{ formatCurrency(record.final_fee) }}</strong>
                    </template>
                </template>
            </a-table>

            <a-empty v-else description="មិនមានតម្លៃសិក្សាត្រូវនឹង filter នេះទេ" />
        </a-card>
    </div>
</template>

<script setup>
    import { ref, onMounted } from 'vue'
    import axios from 'axios'
    import { message } from 'ant-design-vue'

    const faculties = ref([])
    const departments = ref([])
    const degreeLevels = ref([])
    const pricings = ref([])

    const filters = ref({
        faculty_id: null,
        department_id: null,
        degree_level_id: null,
        student_type: null
    })

    const loadingPricings = ref(false)

    const columns = [
        { title: 'ឆ្នាំសិក្សា', dataIndex: ['academic_year', 'name'] },
        { title: 'ជំនាញ', dataIndex: ['major_degree_level', 'major', 'name'] },
        { title: 'កម្រិតសញ្ញាប័ត្រ', dataIndex: ['major_degree_level', 'degree_level', 'name'] },
        { title: 'ប្រភេទសិស្ស', dataIndex: 'student_type' },
        { title: 'តម្លៃសិក្សា', dataIndex: 'tuition_fee' },
        { title: 'បញ្ចុះតម្លៃ', dataIndex: 'discount_value' },
        { title: 'តម្លៃចុងក្រោយ', dataIndex: 'final_fee' }
    ]

    function formatCurrency(value) {
        return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(Number(value || 0))
    }

    async function loadFaculties() {
        const res = await axios.get('/faculties')
        faculties.value = res.data.data
    }

    async function loadDepartments() {
        const res = await axios.get(`/departments?faculty_id=${filters.value.faculty_id}`)
        departments.value = res.data.data
    }

    async function loadDegreeLevels() {
        const res = await axios.get('/degree-levels')
        degreeLevels.value = res.data.data
    }

    async function loadPricings() {
        try {
            loadingPricings.value = true
            const res = await axios.get('/major-pricings/filter', { params: filters.value })
            pricings.value = res.data.data || []
            if (!pricings.value.length) message.warning('មិនមានតម្លៃសិក្សាត្រូវនឹង filter នេះទេ!')
        } catch (err) {
            console.error(err)
            message.error('មានបញ្ហាក្នុងការទាញទិន្នន័យ!')
        } finally {
            loadingPricings.value = false
        }
    }

    onMounted(() => {
        loadFaculties()
        loadDegreeLevels()
    })
</script>

<style scoped>
    .enroll-with-payment {
        padding: 16px;
    }

    .text-end {
        text-align: right;
    }

    .mb-3 {
        margin-bottom: 1rem;
    }
</style>
