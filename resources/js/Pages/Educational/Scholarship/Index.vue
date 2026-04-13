<template>
    <AuthenticatedLayout header-title="កំណត់ប្រភេទអាហារូបករណ៍ (Scholarship Settings)">
        <div class="p-4 bg-white rounded-lg shadow-sm">
            <div class="mb-4 flex justify-between">
                <h3 class="text-lg font-bold">តារាងឈ្មោះអាហារូបករណ៍</h3>
                <a-button type="primary" @click="openCreate">
                    <template #icon><PlusOutlined /></template>
                    បន្ថែមប្រភេទថ្មី
                </a-button>
            </div>

            <a-table :data-source="scholarships" row-key="id" bordered>
                <a-table-column title="ឈ្មោះអាហារូបករណ៍" dataIndex="name" key="name" />
                <a-table-column title="ភាគរយបញ្ចុះតម្លៃ" key="discount">
                    <template #default="{ record }">
                        <span class="font-bold text-blue-600">{{ record.discount_percent }}%</span>
                    </template>
                </a-table-column>
                <a-table-column title="ចំនួនឆមាស" dataIndex="valid_semesters" key="semesters" />
                <a-table-column title="លក្ខខណ្ឌ GPA" key="gpa">
                    <template #default="{ record }">
                        {{ record.min_gpa_required || 'មិនមាន' }}
                    </template>
                </a-table-column>
                <a-table-column title="ស្ថានភាព" key="status">
                    <template #default="{ record }">
                        <a-tag :color="record.is_active ? 'green' : 'red'">
                            {{ record.is_active ? 'សកម្ម' : 'មិនសកម្ម' }}
                        </a-tag>
                    </template>
                </a-table-column>
                <a-table-column title="សកម្មភាព" key="actions">
                    <template #default="{ record }">
                        <a-space>
                            <a-button type="link" size="small" @click="editScholarship(record)">កែប្រែ</a-button>
                            <a-popconfirm title="លុបអាហារូបករណ៍នេះ?" on-confirm="deleteScholarship(record.id)">
                                <a-button type="link" danger size="small">លុប</a-button>
                            </a-popconfirm>
                        </a-space>
                    </template>
                </a-table-column>
            </a-table>
        </div>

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
                <a-form-item label="ពិន្ទុ GPA អប្បបរមា (លក្ខខណ្ឌរក្សា)">
                    <a-input-number v-model:value="form.min_gpa_required" :min="0" :max="4" step="0.1" style="width: 100%" />
                </a-form-item>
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
import { PlusOutlined } from '@ant-design/icons-vue';
import { message } from 'ant-design-vue';

const props = defineProps({ scholarships: Array });
const showModal = ref(false);
const isEdit = ref(false);
const editId = ref(null);

const form = useForm({
    name: '',
    discount_percent: 100,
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
