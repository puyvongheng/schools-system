<template>
    <AuthenticatedLayout :header-title="t('claims_verification')">
        <a-page-header
            class="responsive-header"
            style="padding: 0 0 24px 0;"
        >
            <template #title>
                គ្រប់គ្រងការស្នើសុំអាហារូបករណ៍
            </template>
            <template #subTitle>
                Claims & Verification
            </template>
            <template #extra>
                <a-space wrap>
                    <a-button type="primary" @click="showAddModal = true">
                        <template #icon><PlusOutlined /></template>
                        ចុះឈ្មោះអាហារូបករណ៍ឱ្យនិស្សិត
                    </a-button>
                </a-space>
            </template>
        </a-page-header>

        <!-- 🔍 Filter Section -->
        <div class="mb-4 flex flex-wrap gap-4 items-end">
            <div class="w-64">
                <label class="block mb-1 text-sm">ចម្រាញ់តាមស្ថានភាព</label>
                <a-select v-model:value="filterStatus" placeholder="ជ្រើសរើស status" style="width: 100%" allow-clear @change="handleFilter">
                    <a-select-option value="pending">Pending</a-select-option>
                    <a-select-option value="active">Active</a-select-option>
                    <a-select-option value="revoked">Revoked</a-select-option>
                </a-select>
            </div>
        </div>

            <a-table :data-source="claims.data" row-key="id" bordered :pagination="false">
                <a-table-column title="និស្សិត" key="student">
                    <template #default="{ record }">
                        <div class="font-bold">{{ record.student?.user_information?.first_name }} {{ record.student?.user_information?.last_name }}</div>
                        <div class="text-xs text-gray-500">កូដ៖ {{ record.student?.code }}</div>
                    </template>
                </a-table-column>
                <a-table-column title="ប្រភេទអាហារូបករណ៍" key="scholarship">
                    <template #default="{ record }">
                        <div class="font-bold">{{ record.scholarship?.name }}</div>
                        <div class="text-xs text-blue-600 font-bold">{{ record.scholarship?.discount_percent }}%</div>
                    </template>
                </a-table-column>
                <a-table-column title="ស្ថានភាព" key="status">
                    <template #default="{ record }">
                        <a-tag :color="getStatusColor(record.status)">{{ record.status.toUpperCase() }}</a-tag>
                    </template>
                </a-table-column>
                <a-table-column title="អ្នកបិទត្រា (Verified By)" key="verifier">
                    <template #default="{ record }">
                        <div v-if="record.verifier">{{ record.verifier.name }}</div>
                        <div class="text-xs text-gray-400" v-if="record.verified_at">{{ dayjs(record.verified_at).format('DD/MM/YYYY') }}</div>
                        <span v-else class="text-gray-300">-</span>
                    </template>
                </a-table-column>
                <a-table-column title="សកម្មភាព" key="actions">
                    <template #default="{ record }">
                        <a-space>
                            <a-button v-if="record.status === 'pending'" type="primary" size="small" @click="openVerify(record)">Verify Now</a-button>
                            <a-button v-if="record.status === 'active'" size="small" @click="openVerify(record)" danger>Revoke</a-button>
                            <a-popconfirm title="លុប?" on-confirm="deleteClaim(record.id)">
                                <a-button type="link" danger size="small">លុប</a-button>
                            </a-popconfirm>
                        </a-space>
                    </template>
                </a-table-column>
            </a-table>

            <div class="mt-4 flex justify-end">
                <a-pagination v-model:current="claims.current_page" :total="claims.total" :page-size="claims.per_page" @change="handlePageChange" />
            </div>

        <!-- 🧾 Verify Modal -->
        <a-modal v-model:open="showVerifyModal" title="Verify Scholarship Claim" @ok="submitVerify">
            <a-form layout="vertical">
                <a-form-item label="ស្ថានភាពថ្មី" required>
                    <a-select v-model:value="verifyForm.status" style="width: 100%">
                        <a-select-option value="active">Active (អនុម័ត)</a-select-option>
                        <a-select-option value="revoked">Revoked (ដកហូតវិញ)</a-select-option>
                        <a-select-option value="expired">Expired (អស់សុពលភាព)</a-select-option>
                    </a-select>
                </a-form-item>
                <a-form-item label="សម្គាល់ (Remark)">
                    <a-textarea v-model:value="verifyForm.remark" rows="3" placeholder="បញ្ជាក់ពីមូលហេតុ..." />
                </a-form-item>
            </a-form>
        </a-modal>

        <!-- ➕ Add Claim Modal -->
        <a-modal v-model:open="showAddModal" title="ចុះឈ្មោះអាហារូបករណ៍ឱ្យនិស្សិត" @ok="submitAdd">
            <a-form layout="vertical">
                <a-form-item label="ជ្រើសរើសសិស្ស" required>
                    <a-select v-model:value="addForm.student_id" show-search :filter-option="filterOption">
                        <a-select-option v-for="st in students" :key="st.id" :value="st.id">
                            [{{ st.code }}] {{ st.user_information?.first_name }} {{ st.user_information?.last_name }}
                        </a-select-option>
                    </a-select>
                </a-form-item>
                <a-form-item label="ប្រភេទអាហារូបករណ៍" required>
                    <a-select v-model:value="addForm.scholarship_id">
                        <a-select-option v-for="sch in scholarships" :key="sch.id" :value="sch.id">
                            {{ sch.name }} ({{ sch.discount_percent }}%)
                        </a-select-option>
                    </a-select>
                </a-form-item>
                <a-form-item label="សម្គាល់">
                    <a-textarea v-model:value="addForm.remark" rows="2" />
                </a-form-item>
            </a-form>
        </a-modal>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { PlusOutlined } from '@ant-design/icons-vue';
import { message } from 'ant-design-vue';
import dayjs from 'dayjs';

const props = defineProps({
    claims: Object,
    scholarships: Array,
    students: Array,
    filters: Object
});

const filterStatus = ref(props.filters.status || null);
const showVerifyModal = ref(false);
const showAddModal = ref(false);
const activeId = ref(null);

const verifyForm = useForm({
    status: 'active',
    remark: ''
});

const addForm = useForm({
    student_id: null,
    scholarship_id: null,
    remark: ''
});

const handleFilter = () => {
    router.get(route('educational.scholarships.claims.index'), { status: filterStatus.value }, { preserveState: true });
};

const handlePageChange = (p) => {
    router.get(route('educational.scholarships.claims.index'), { status: filterStatus.value, page: p }, { preserveState: true });
};

const openVerify = (claim) => {
    activeId.value = claim.id;
    verifyForm.status = claim.status === 'pending' ? 'active' : claim.status;
    verifyForm.remark = claim.remark;
    showVerifyModal.value = true;
};

const submitVerify = () => {
    verifyForm.post(route('educational.scholarships.verify', activeId.value), {
        onSuccess: () => { showVerifyModal.value = false; message.success('Updated! ✅'); }
    });
};

const submitAdd = () => {
    addForm.post(route('educational.scholarships.claims.store'), {
        onSuccess: () => { showAddModal.value = false; message.success('បានបន្ថែមជោគជ័យ ✅'); }
    });
};

const deleteClaim = (id) => {
    router.delete(route('educational.scholarships.claims.destroy', id), {
        onSuccess: () => message.success('លុបជោគជ័យ ✅')
    });
};

const getStatusColor = (s) => {
    const m = { 'pending': 'orange', 'active': 'green', 'revoked': 'red', 'expired': 'gray' };
    return m[s] || 'default';
};

const filterOption = (input, option) => {
    return option.children[0].toLowerCase().indexOf(input.toLowerCase()) >= 0;
};
</script>

<style scoped>
@media (max-width: 576px) {
  .responsive-header :deep(.ant-page-header-heading) {
    flex-direction: column;
    align-items: flex-start;
  }
  .responsive-header :deep(.ant-page-header-heading-extra) {
    margin-top: 16px;
    width: 100%;
  }
  .responsive-header :deep(.ant-page-header-heading-extra .ant-space) {
    width: 100%;
  }
}
</style>
