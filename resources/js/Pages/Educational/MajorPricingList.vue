<template>
    <AuthenticatedLayout header-title="តម្លៃសិក្សា (Major Pricings)">
        <Programs />
       <div class="mb-3">
            <a-form layout="vertical">
                <a-row :gutter="[16, 16]" align="middle">

                    <a-col :xs="24" :sm="12" :md="8" :lg="6">
                        <a-form-item label="ឆ្នាំសិក្សា">
                            <a-select v-model:value="filterForm.academic_year_id" style="width: 100%"
                                @change="handleFilter" placeholder="ជ្រើសរើសឆ្នាំសិក្សា">
                                <a-select-option value="">ទាំងអស់</a-select-option>
                                <a-select-option v-for="year in academicYears" :key="year.id" :value="year.id">
                                    {{ year.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :sm="24" :md="8" :lg="6">
                        <div class="d-flex align-items-center gap-2 mt-2">
                            <a-button type="primary" :loading="isLoading" icon="reload" @click="handleFilter">
                                Refresh
                            </a-button>
                            <BtnCreate @click="openCreate" />
                        </div>
                    </a-col>
                </a-row>
            </a-form>
       </div>

        <a-table :data-source="pricings.data || pricings" :loading="isLoading" row-key="id" bordered
           :scroll="{ x: 'max-content' }" :pagination="false" @change="handleTableChange">

            <a-table-column title="#" key="id">
                <template #default="{ record }">{{ record.id }}</template>
            </a-table-column>

          <a-table-column title="ឆ្នាំសិក្សា" dataIndex="academic_year_id" key="academic_year_id" :sorter="true">
                <template #default="{ record }">
                    {{ record.academic_year?.name || '-' }}
                </template>
            </a-table-column>

            <a-table-column title="ជំនាញ" key="major">
                <template #default="{ record }">
                    <a-space direction="vertical" :size="0">
                       <a-typography-text strong>
                            {{ record.major_degree_level?.major?.name || '-' }}
                        </a-typography-text>

                        <a-typography-text type="secondary">
                            {{ record.major_degree_level?.major?.department?.name || '' }}
                        </a-typography-text>
                    </a-space>
                </template>
            </a-table-column>

            <a-table-column title="កម្រិត" key="degree" >
                <template #default="{ record }">
                    <a-tag :color="getDegreeColor(record.major_degree_level?.degree_level?.name)">
                        {{ record.major_degree_level?.degree_level?.name || '-' }}
                    </a-tag>
                </template>
            </a-table-column>

          <a-table-column title="ថ្លៃសិក្សា" key="tuition" dataIndex="tuition_fee" :sorter="true">
                <template #default="{ record }">
                    <span class="text-primary font-bold">${{ Number(record.tuition_fee || 0).toFixed(2) }}</span>
                </template>

            </a-table-column>

            <a-table-column title="បញ្ចុះតម្លៃ" key="discount">
                <template #default="{ record }">
                    <a-tag color="orange" v-if="record.discount_value > 0">
                        {{ record.discount_value }}
                        <span v-if="record.discount_type === 'fixed'">$</span>
                        <span v-else>%</span>
                    </a-tag>
                    <span v-else>-</span>
                </template>
            </a-table-column>

          <a-table-column title="សុពលភាព" key="effective_date" dataIndex="effective_date" :sorter="true">
                <template #default="{ record }">
                    <div style="font-size: 12px;">
                        <div>ចាប់ផ្តើម: {{ record.effective_date ? dayjs(record.effective_date).format('DD/MM/YYYY') :
                            '-' }}</div>
                        <div v-if="record.expiry_date">
                            ផុតកំណត់:
                            <span
                                :class="dayjs(record.expiry_date).isBefore(dayjs()) ? 'text-red-500' : 'text-green-500'">
                                {{ dayjs(record.expiry_date).format('DD/MM/YYYY') }}
                            </span>
                        </div>
                    </div>
                </template>
            </a-table-column>

          <a-table-column title="max_students" key="max_students" >
                <template #default="{ record }">
                   
                        <pre>{{ record.max_students }}</pre>
                </template>
            </a-table-column>


            <a-table-column title="ស្ថានភាព" key="status">
                <template #default="{ record }">
                    <a-switch :checked="record.is_active" checked-children="ប្រើ" un-checked-children="ផុត"
                        @change="(checked) => toggleStatus(record, checked)" />
                </template>
            </a-table-column>


          <a-table-column title="ប្រតិបត្តិការ" key="actions">
                <template #default="{ record }">
                    <a-space>
                        <BtnEdit @click="editPricing(record)" />
                        <BtnDelete @click="deletePricing(record.id)" />
                    </a-space>
                </template>
            </a-table-column>
        </a-table>

        <div class="flex justify-end mt-4" v-if="pricings.links">
        </div>

        <a-modal v-model:open="showModal" :title="isEdit ? 'កែប្រែតម្លៃសិក្សា' : 'បង្កើតតម្លៃសិក្សាថ្មី'"
            @ok="savePricing" ok-text="រក្សាទុក" cancel-text="បោះបង់" :confirm-loading="form.processing" width="700px">

            <a-form layout="vertical">
                <a-row :gutter="[16, 8]">
                    <a-col :xs="24" :sm="12" :lg="6">
                        <a-form-item label="ឆ្នាំសិក្សា" required v-bind="validateInfos.academic_year_id">
                            <a-select v-model:value="form.academic_year_id" placeholder="ជ្រើសរើសឆ្នាំសិក្សា">
                                <a-select-option v-for="year in academicYears" :key="year.id" :value="year.id">
                                    {{ year.name }}
                                </a-select-option>
                            </a-select>
                            <div v-if="form.errors.academic_year_id" class="text-red-500 text-xs">{{
                                form.errors.academic_year_id }}</div>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :sm="12" :lg="18">
                        <a-form-item label="ជំនាញ និងកម្រិតសញ្ញាប័ត្រ" required>
                            <a-select v-model:value="form.major_degree_level_id" placeholder="ជ្រើស Major + Degree">
                                <a-select-option v-for="mdl in majorDegreeLevels" :key="mdl.id" :value="mdl.id">
                                    {{ mdl.major?.name }} ({{ mdl.degree_level?.name }})
                                </a-select-option>
                            </a-select>
                            <div v-if="form.errors.major_degree_level_id" class="text-red-500 text-xs">{{
                                form.errors.major_degree_level_id }}</div>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :sm="12" :lg="6">
                        <a-form-item label="ថ្លៃសិក្សា" required>
                            <a-input-number v-model:value="form.tuition_fee" :min="0" style="width: 100%" prefix="$" />
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :sm="12" :lg="3">
                        <a-form-item label="ប្រភេទបញ្ចុះតម្លៃ">
                            <a-select v-model:value="form.discount_type">
                                <a-select-option value="percent">%</a-select-option>
                                <a-select-option value="fixed">$</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :sm="12" :lg="4">
                        <a-form-item label="ចំនួនបញ្ចុះតម្លៃ">
                            <a-input-number v-model:value="form.discount_value" :min="0" style="width: 100%" />
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :sm="12":lg="5">
                        <a-form-item label="ថ្ងៃចាប់ផ្តើមប្រើប្រាស់">
                            <a-date-picker v-model:value="form.effective_date" style="width: 100%"
                                value-format="YYYY-MM-DD" />
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :sm="12" :lg="5">
                        <a-form-item label="ថ្ងៃផុតកំណត់">
                            <a-date-picker v-model:value="form.expiry_date" style="width: 100%"
                                value-format="YYYY-MM-DD" />
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :sm="12":lg="6">
                        <a-form-item label="ចំនួនសិស្សអតិបរមា">
                            <a-input-number v-model:value="form.max_students" :min="0" style="width: 100%" />
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :sm="12" :lg="6">
                        <a-form-item label="ស្ថានភាព">
                            <a-switch v-model:checked="form.is_active" checked-children="ប្រើ"
                                un-checked-children="ផុត" />
                        </a-form-item>
                    </a-col>

                </a-row>
            </a-form>
        </a-modal>
    </AuthenticatedLayout>
</template>

<script setup>
    import Programs from '@/Pages/Educational/components/programs.vue'
    import { ref } from 'vue';
    import { router, useForm } from '@inertiajs/vue3';
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import dayjs from 'dayjs';
    import { message, Modal } from 'ant-design-vue';

    // Components
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';

    // 📥 Props from Controller (No more Axios needed!)
    const props = defineProps({
        pricings: Object,          // Paginator Object
        academicYears: Array,      // List for Select
        majorDegreeLevels: Array,  // List for Select
        filters: Object            // Current Filter State
    });

    // State
    const showModal = ref(false);
    const isEdit = ref(false);
    const selectedId = ref(null);
    const isLoading = ref(false);

    // 🔍 Filter Logic (Server-Side)
    const filterForm = ref({
        academic_year_id: props.filters?.academic_year_id || '',
    });

    const handleFilter = () => {
        isLoading.value = true;
        router.get(route(route().current()), filterForm.value, {
            preserveState: true,
            replace: true,
            onFinish: () => isLoading.value = false
        });
    };

    const toggleStatus = (record, checked) => {
        router.patch(
            route('major-pricings.update-status', record.id),
            {
                is_active: checked,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    message.success('ប្តូរស្ថានភាពជោគជ័យ ✅');
                },
                onError: () => {
                    message.error('បរាជ័យក្នុងការប្តូរស្ថានភាព ❌');
                },
            }
        );
    };


    const handleTableChange = (pagination, tableFilters, sorter) => {
        isLoading.value = true;

        router.get(
            route(route().current()),
            {
                academic_year_id: filterForm.value.academic_year_id || null,
                sort_field: sorter.field,
                sort_order: sorter.order,
            },
            {
                preserveState: true,
                replace: true,
                onFinish: () => (isLoading.value = false),
            }
        );
    };


    // 📝 Form Logic (Using Inertia useForm)
    const form = useForm({
        academic_year_id: null,
        major_degree_level_id: null,
        tuition_fee: 0,
        discount_type: 'percent',
        discount_value: 0,
        effective_date: null,
        expiry_date: null,
        max_students: 0,
        is_active: true
    });

    // Error handling helper for Ant Design
    const validateInfos = ref({});

    // 🎨 Actions
    const openCreate = () => {
        isEdit.value = false;
        form.reset();
        form.clearErrors();
        showModal.value = true;
    };

    const editPricing = (record) => {
        isEdit.value = true;
        selectedId.value = record.id;
        form.clearErrors();

        // Assign values
        form.academic_year_id = record.academic_year_id;
        form.major_degree_level_id = record.major_degree_level_id;
        form.tuition_fee = record.tuition_fee;
        form.discount_type = record.discount_type;
        form.discount_value = record.discount_value;
        // Note: If using value-format="YYYY-MM-DD", just pass string. If object needed, use dayjs(date).
        form.effective_date = record.effective_date;
        form.expiry_date = record.expiry_date;
        form.max_students = record.max_students;
        form.is_active = !!record.is_active;

        showModal.value = true;
    };

    const savePricing = () => {
        const options = {
            onSuccess: () => {
                message.success(isEdit.value ? 'កែប្រែជោគជ័យ ✅' : 'បង្កើតជោគជ័យ ✅');
                showModal.value = false;
                form.reset();
            },
            onError: () => {
                message.error('សូមពិនិត្យមើលទិន្នន័យម្តងទៀត ❌');
            }
        };

        if (isEdit.value) {
            form.put(`/major-pricings/${selectedId.value}`, options);
        } else {
            form.post('/major-pricings', options);
        }
    };

    const deletePricing = (id) => {
        Modal.confirm({
            title: 'តើអ្នកពិតជាចង់លុបតម្លៃសិក្សានេះមែនទេ?',
            okText: 'បាទ/ចាស',
            cancelText: 'បោះបង់',
            okType: 'danger',
            onOk: () => {
                router.delete(`/major-pricings/${id}`, {
                    onSuccess: () => message.success('លុបជោគជ័យ ✅'),
                    onError: () => message.error('បរាជ័យក្នុងការលុប ❌')
                });
            }
        });
    };

    // Utilities
    const getDegreeColor = (name) => {
        if (!name) return 'default';
        const colors = ['blue', 'cyan', 'green', 'purple', 'geekblue', 'magenta'];
        let hash = 0;
        for (let i = 0; i < name.length; i++) hash = name.charCodeAt(i) + ((hash << 5) - hash);
        return colors[Math.abs(hash) % colors.length];
    };
</script>

<style scoped>
    .mb-4 {
        margin-bottom: 16px;
    }

    .text-muted {
        color: #8c8c8c;
    }

    .font-bold {
        font-weight: 600;
    }
</style>