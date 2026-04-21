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
               

                                    <BtnCreate @click="openCreate" v-if="hasPermission('create_scholarships')"/>

                </a-space>
            </template>
        </PageHeader>

            <a-table :data-source="scholarships" row-key="id" bordered :scroll="{ x: 'max-content' }">
                <a-table-column v-if="selectedColumns.includes('name')" title="ឈ្មោះអាហារូបករណ៍" dataIndex="name" key="name" />
                <a-table-column v-if="selectedColumns.includes('discount')" title="ភាគរយបញ្ចុះតម្លៃ" key="discount">
                    <template #default="{ record }">
                        <span class="font-bold text-blue-600">{{ record.discount_percent }}%</span>
                    </template>
                </a-table-column>
                <a-table-column v-if="selectedColumns.includes('semesters')" title="ចំនួនឆមាស" dataIndex="valid_semesters" key="semesters" />
                <a-table-column v-if="selectedColumns.includes('admin_fee')" title="ថ្លៃរដ្ឋបាល" key="admin_fee">
                    <template #default="{ record }">
                        <span class="text-orange-600 font-medium">${{ record.admin_fee || 0 }}</span>
                    </template>
                </a-table-column>
                <a-table-column v-if="selectedColumns.includes('gpa')" title="លក្ខខណ្ឌ GPA" key="gpa">
                    <template #default="{ record }">
                        {{ record.min_gpa_required || 'មិនមាន' }}
                    </template>
                </a-table-column>
                <a-table-column v-if="selectedColumns.includes('description')" title="ពណ៌នា" dataIndex="description" key="description">
                    <template #default="{ record }">
                        <span style="white-space: pre-wrap; max-width: 300px; display: inline-block;">{{ record.description || 'មិនមាន' }}</span>
                    </template>
                </a-table-column>
                <a-table-column v-if="selectedColumns.includes('status')" title="ស្ថានភាព" key="status">
                    <template #default="{ record }">
                        <a-tag :color="record.is_active ? 'green' : 'red'">
                            {{ record.is_active ? 'សកម្ម' : 'មិនសកម្ម' }}
                        </a-tag>
                    </template>
                </a-table-column>
                <a-table-column v-if="selectedColumns.includes('actions') && hasPermission(['view_scholarships', 'edit_scholarships', 'delete_scholarships'])" title="សកម្មភាព" key="actions">
                    <template #default="{ record }">
                        <a-space>
                                <BtnEdit v-if="hasPermission('edit_scholarships')" @click="editScholarship(record)"/>
                            <a-popconfirm v-if="hasPermission('delete_scholarships')" title="លុបអាហារូបករណ៍នេះ?" @confirm="deleteScholarship(record.id)">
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
import { ref } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import { PlusOutlined, SettingOutlined } from '@ant-design/icons-vue';
import { message } from 'ant-design-vue';
import { usePermission } from '@/Pages/Permissions/usePermission';

const { hasPermission } = usePermission();

const props = defineProps({ scholarships: Array });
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

const deleteScholarship = (id) => {
    router.delete(route('educational.scholarships.settings.destroy', id), {
        onSuccess: () => message.success('លុបជោគជ័យ ✅')
    });
};
</script>

