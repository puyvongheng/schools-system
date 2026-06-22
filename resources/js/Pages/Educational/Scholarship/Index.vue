<template>
    <AuthenticatedLayout :header-title="t('scholarship_settings')">
        <PageHeader
            :title="t('scholarship_settings')"
            sub-title="Scholarship Settings"
        >
            <template #title>
                កំណត់ប្រភេទអាហារូបករណ៍
            </template>
            <template #extra>
                <a-space wrap>
                    <a-popover placement="bottomRight" trigger="click">
                        <template #content>
                            <a-checkbox-group v-model:value="selectedColumns" style="display: flex; flex-direction: column; gap: 8px;">
                                <a-checkbox v-for="col in columnOptions" :key="col.value" :value="col.value">
                                    {{ col.label }}
                                </a-checkbox>
                            </a-checkbox-group>
                        </template>
                        <a-button>
                            <template #icon><SettingOutlined /></template>
                            បង្ហាញជួរឈរ
                        </a-button>
                    </a-popover>
               

                                    <PdfExporter :pdfUrl="exportPdfUrl">
                                        <template #button-label><span>{{ $t('pdf') }}</span></template>
                                    </PdfExporter>
                                    <BtnCreate @click="openCreate" v-if="hasPermission('academic.scholarships.create')"/>

                </a-space>
            </template>
        </PageHeader>

            <a-table :data-source="scholarships" row-key="id" bordered :scroll="{ x: 'max-content' }" @change="handleTableChange">
                <a-table-column v-if="selectedColumns.includes('name')" :title="t('name')" dataIndex="name" key="name" sorter="true" :sortOrder="filters.sort_field === 'name' ? filters.sort_order : null">
                    <template #headerCell="{ column }">
                        <span v-if="filters.search" style="color: #1890ff">{{ t('name') }}</span>
                    </template>
                    <template #customFilterDropdown="{ setSelectedKeys, selectedKeys, confirm, clearFilters, column }">
                        <div style="padding: 8px">
                            <a-input
                                :placeholder="`Search ${column.title}`"
                                :value="selectedKeys[0]"
                                style="width: 188px; margin-bottom: 8px; display: block"
                                @change="e => setSelectedKeys(e.target.value ? [e.target.value] : [])"
                                @pressEnter="handleSearch(selectedKeys, confirm, column.dataIndex)"
                            />
                            <a-button
                                type="primary"
                                size="small"
                                style="width: 90px; margin-right: 8px"
                                @click="handleSearch(selectedKeys, confirm, column.dataIndex)"
                            >
                                <template #icon><SearchOutlined /></template>
                                Search
                            </a-button>
                            <a-button size="small" style="width: 90px" @click="handleReset(clearFilters, confirm)">
                                Reset
                            </a-button>
                        </div>
                    </template>
                    <template #customFilterIcon="{ filtered }">
                        <search-outlined :style="{ color: filtered ? '#108ee9' : undefined }" />
                    </template>
                    <template #default="{ text }">
                        <span v-if="filters.search">
                            <template v-for="(fragment, i) in text.toString().split(new RegExp(`(?<=${filters.search})|(?=${filters.search})`, 'i'))">
                                <mark v-if="fragment.toLowerCase() === filters.search.toLowerCase()" :key="i" style="background-color: #ffc069; padding: 0px">{{ fragment }}</mark>
                                <template v-else>{{ fragment }}</template>
                            </template>
                        </span>
                        <template v-else>{{ text }}</template>
                    </template>
                </a-table-column>
                <a-table-column v-if="selectedColumns.includes('discount')" :title="t('discount_percent')" key="discount" sorter="true" :sortOrder="filters.sort_field === 'discount_percent' ? filters.sort_order : null">
                    <template #default="{ record }">
                        <span class="font-bold text-blue-600">{{ record.discount_percent }}%</span>
                    </template>
                </a-table-column>
                <a-table-column v-if="selectedColumns.includes('semesters')" :title="t('valid_semesters')" dataIndex="valid_semesters" key="semesters" sorter="true" :sortOrder="filters.sort_field === 'valid_semesters' ? filters.sort_order : null" />
                <a-table-column v-if="selectedColumns.includes('admin_fee')" :title="t('admin_fee')" key="admin_fee">
                    <template #default="{ record }">
                        <span class="text-orange-600 font-medium">${{ record.admin_fee || 0 }}</span>
                    </template>
                </a-table-column>
                <a-table-column v-if="selectedColumns.includes('gpa')" :title="t('min_gpa_required')" key="gpa">
                    <template #default="{ record }">
                        {{ record.min_gpa_required || t('none') }}
                    </template>
                </a-table-column>
                <a-table-column v-if="selectedColumns.includes('description')" :title="t('description')" dataIndex="description" key="description">
                    <template #default="{ record }">
                        <span style="white-space: pre-wrap; max-width: 300px; display: inline-block;">{{ record.description || t('none') }}</span>
                    </template>
                </a-table-column>
                <a-table-column v-if="selectedColumns.includes('status')" :title="t('status')" key="status">
                    <template #default="{ record }">
                        <a-tag :color="record.is_active ? 'green' : 'red'">
                            {{ record.is_active ? t('active') : t('inactive') }}
                        </a-tag>
                    </template>
                </a-table-column>
                <a-table-column v-if="selectedColumns.includes('actions') && hasPermission(['academic.scholarships.view', 'academic.scholarships.edit', 'academic.scholarships.delete'])" :title="t('actions')" key="actions">
                    <template #default="{ record }">
                        <a-space>
                                <BtnEdit v-if="hasPermission('academic.scholarships.edit')" @click="editScholarship(record)"/>
                            <a-popconfirm v-if="hasPermission('academic.scholarships.delete')" :title="t('delete_scholarship_msg')" @confirm="deleteScholarship(record.id)">
                                <BtnDelete/>
                            </a-popconfirm>
                        </a-space>
                    </template>
                </a-table-column>
            </a-table>

        <a-modal v-model:open="showModal" :title="isEdit ? 'កែប្រែអាហារូបករណ៍' : 'បន្ថែមអាហារូបករណ៍ថ្មី'" @ok="submitForm">
            <a-form layout="vertical">
                <a-form-item label="ឈ្មោះអាហារូបករណ៍" required>
                    <a-input v-model:value="form.name" placeholder="ឧ. អាហារូបករណ៍និស្សិតឆ្នើម" />
                </a-form-item>
                <div class="grid grid-cols-2 gap-4">
                    <a-form-item label="ភាគរយបញ្ចុះតម្លៃ (%)" required>
                        <a-input-number v-model:value="form.discount_percent" :min="0" :max="100" style="width: 100%" />
                    </a-form-item>
                    <a-form-item label="ចំនួនឆមាសផ្តល់ជូន" required>
                        <a-input-number v-model:value="form.valid_semesters" :min="1" style="width: 100%" />
                    </a-form-item>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <a-form-item label="ពិន្ទុ GPA អប្បបរមា (លក្ខខណ្ឌរក្សា)">
                        <a-input-number v-model:value="form.min_gpa_required" :min="0" :max="4" step="0.1" style="width: 100%" />
                    </a-form-item>
                    <a-form-item label="ថ្លៃរដ្ឋបាល ($)">
                        <a-input-number v-model:value="form.admin_fee" :min="0" style="width: 100%" />
                    </a-form-item>
                </div>
                <a-form-item label="ពណ៌នា">
                    <a-textarea v-model:value="form.description" />
                </a-form-item>
                <a-form-item v-if="isEdit">
                    <a-checkbox v-model:checked="form.is_active">បើកដំណើរការ (Active)</a-checkbox>
                </a-form-item>
            </a-form>
        </a-modal>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import { PlusOutlined, SettingOutlined, SearchOutlined } from '@ant-design/icons-vue';
import { message } from 'ant-design-vue';
import { usePermission } from '@/Pages/Permissions/usePermission';
import { useI18n } from 'vue-i18n';
import PdfExporter from '@/Pages/components/PdfExporter.vue';
import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
import A_log from '@/Pages/components/drawerActivity_log.vue'

const { hasPermission } = usePermission();
const { t } = useI18n();

const props = defineProps({ 
    scholarships: Array,
    filters: Object,
});
const showModal = ref(false);
const isEdit = ref(false);
const editId = ref(null);

const columnOptions = [
    { label: 'ឈ្មោះអាហារូបករណ៍', value: 'name' },
    { label: 'ភាគរយបញ្ចុះតម្លៃ', value: 'discount' },
    { label: 'ចំនួនឆមាស', value: 'semesters' },
    { label: 'ថ្លៃរដ្ឋបាល', value: 'admin_fee' },
    { label: 'លក្ខខណ្ឌ GPA', value: 'gpa' },
    { label: 'ពណ៌នា', value: 'description' },
    { label: 'ស្ថានភាព', value: 'status' },
    { label: 'សកម្មភាព', value: 'actions' },
];

const selectedColumns = ref(['name', 'discount', 'semesters', 'admin_fee', 'gpa', 'status', 'actions']);

const exportPdfUrl = computed(() => {
    const params = new URLSearchParams();
    if (props.filters?.search) params.append('search', props.filters.search);
    if (props.filters?.sort_field) params.append('sort_field', props.filters.sort_field);
    if (props.filters?.sort_order) params.append('sort_order', props.filters.sort_order);
    return `/educational/scholarships/settings/export-pdf?${params.toString()}`;
});

const form = useForm({
    name: '',
    discount_percent: 100,
    admin_fee: 0,
    valid_semesters: 8,
    min_gpa_required: null,
    description: '',
    is_active: true,
});

const openCreate = () => {
    isEdit.value = false;
    form.reset();
    showModal.value = true;
};

const editScholarship = (s) => {
    isEdit.value = true;
    editId.value = s.id;
    form.name = s.name;
    form.discount_percent = s.discount_percent;
    form.admin_fee = s.admin_fee;
    form.valid_semesters = s.valid_semesters;
    form.min_gpa_required = s.min_gpa_required;
    form.description = s.description;
    form.is_active = !!s.is_active;
    showModal.value = true;
};

const submitForm = () => {
    if (isEdit.value) {
        form.put(route('educational.scholarships.settings.update', editId.value), {
            onSuccess: () => { showModal.value = false; message.success('រួចរាល់ ✅'); }
        });
    } else {
        form.post(route('educational.scholarships.settings.store'), {
            onSuccess: () => { showModal.value = false; message.success('រួចរាល់ ✅'); }
        });
    }
};

const handleSearch = (selectedKeys, confirm, dataIndex) => {
    confirm();
    router.get(
        route('educational.scholarships.settings.index'),
        {
            ...props.filters,
            search: selectedKeys[0],
        },
        { preserveState: true, preserveScroll: true }
    );
};

const handleReset = (clearFilters, confirm) => {
    clearFilters();
    confirm();
    router.get(
        route('educational.scholarships.settings.index'),
        {
            ...props.filters,
            search: null,
        },
        { preserveState: true, preserveScroll: true }
    );
};

const handleTableChange = (pagination, tableFilters, sorter) => {
    router.get(
        route('educational.scholarships.settings.index'),
        {
            ...props.filters,
            sort_field: sorter.field,
            sort_order: sorter.order,
        },
        { preserveState: true, preserveScroll: true }
    );
};

const deleteScholarship = (id) => {
    router.delete(route('educational.scholarships.settings.destroy', id), {
        onSuccess: () => message.success(t('msg_deleted'))
    });
};
</script>







