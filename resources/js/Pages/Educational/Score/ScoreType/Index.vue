<template>
    <AuthenticatedLayout :header-title="$t('កំណត់ប្រភេទពិន្ទុ (Score Types)')">
        <a-layout style="background: transparent; padding: 24px;">
            <a-card :bordered="false" class="glass-card shadow-sm" data-aos="fade-up">
                <!-- Header Section -->
                <template #title>
                    <a-space direction="vertical" size="small">
                        <a-typography-title :level="2" class="font-moul m-0" :style="{ color: token.colorPrimary }">
                            កំណត់ប្រភេទពិន្ទុ
                        </a-typography-title>
                        <a-typography-text type="secondary">
                            គ្រប់គ្រងប្រភេទពិន្ទុសម្រាប់មុខវិជ្ជា និងការកំណត់ទម្ងន់ភាគរយ (%)
                        </a-typography-text>
                    </a-space>
                </template>

                <template #extra>
                    <a-button type="primary" shape="round" size="large" @click="openCreate">
                        <template #icon><PlusOutlined /></template>
                        បង្កើតថ្មី
                    </a-button>
                </template>

                <!-- Data Table -->
                <a-table 
                    :dataSource="score_types" 
                    :columns="columns" 
                    bordered 
                    rowKey="id"
                    class="premium-table mt-4"
                    :pagination="{ pageSize: 10 }"
                >
                    <template #headerCell="{ title }">
                        <span class="font-moul text-[11px]">{{ title }}</span>
                    </template>

                    <template #bodyCell="{ column, record }">
                        <!-- School Column -->
                        <template v-if="column.dataIndex === 'school'">
                            <a-tag color="blue">{{ record.school?.name ?? 'ទូទៅ' }}</a-tag>
                        </template>

                        <template v-if="column.dataIndex === 'weight'">
                            <a-progress :percent="record.weight" size="small" :stroke-color="token.colorPrimary" />
                        </template>

                        <!-- Action Buttons -->
                        <template v-if="column.dataIndex === 'actions'">
                           <a-space>
                                <a-button type="text" @click="openEdit(record)">
                                    <template #icon><EditOutlined :style="{ color: token.colorPrimary }" /></template>
                                </a-button>

                                <a-popconfirm title="តើអ្នកប្រាកដថាចង់លុបប្រភេទពិន្ទុនេះ?" ok-text="យល់ព្រម" cancel-text="បោះបង់"
                                    @confirm="destroy(record.id)">
                                    <a-button type="text" danger>
                                        <template #icon><DeleteOutlined /></template>
                                    </a-button>
                                </a-popconfirm>
                            </a-space>
                        </template>
                    </template>
                </a-table>
            </a-card>

            <!-- Modal -->
            <a-modal v-model:open="modalOpen" :title="isEdit ? 'កែប្រែប្រភេទពិន្ទុ' : 'បង្កើតប្រភេទពិន្ទុថ្មី'" @ok="submit"
                @cancel="closeModal" centered>
                <a-form layout="vertical" class="mt-4">
                    <a-form-item label="ឈ្មោះប្រភេទពិន្ទុ (Name)" required>
                        <a-input v-model:value="form.name" placeholder="ឧ. Midterm... " />
                    </a-form-item>
                    
                    <a-row :gutter="16">
                        <a-col :span="12">
                            <a-form-item label="ពិន្ទុអតិបរមា (Max Score)" required>
                                <a-input-number v-model:value="form.max_score" class="w-full" :min="0" />
                            </a-form-item>
                        </a-col>
                        <a-col :span="12">
                            <a-form-item label="ទម្ងន់ភាគរយ (Weight %)" required>
                                <a-input-number v-model:value="form.weight" class="w-full" :min="0" :max="100" />
                            </a-form-item>
                        </a-col>
                    </a-row>
                </a-form>
            </a-modal>
        </a-layout>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, onMounted } from "vue";
import { useForm, router } from "@inertiajs/vue3";
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { PlusOutlined, EditOutlined, DeleteOutlined } from '@ant-design/icons-vue'
import { theme } from 'ant-design-vue'
import AOS from 'aos'
import 'aos/dist/aos.css'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    score_types: Array,
    schools: Array,
});

onMounted(() => {
    AOS.init({ duration: 800, once: true })
})

// Table columns
const columns = [
    { title: "ឈ្មោះ (Name)", dataIndex: "name" },
    { title: "ពិន្ទុអតិបរមា", dataIndex: "max_score", align: 'center' },
    { title: "ទម្ងន់ (%)", dataIndex: "weight", width: 180 },
    { title: "សាលា", dataIndex: "school" },
    { title: "សកម្មភាព", dataIndex: "actions", align: 'right' },
];

// Modal states
const modalOpen = ref(false);
const isEdit = ref(false);
const editingId = ref(null);

// Form state
const form = useForm({
    name: "",
    max_score: 100,
    weight: 0,
    school_id: null,
});

function openCreate() {
    isEdit.value = false;
    editingId.value = null;
    form.reset();
    modalOpen.value = true;
}

function openEdit(record) {
    isEdit.value = true;
    editingId.value = record.id;
    form.name = record.name;
    form.max_score = record.max_score;
    form.weight = record.weight;
    form.school_id = record.school_id;
    modalOpen.value = true;
}

function closeModal() {
    modalOpen.value = false;
}

function submit() {
    if (isEdit.value) {
        form.put(`/educational/score/score-types/${editingId.value}`, {
            onSuccess: () => modalOpen.value = false,
        });
    } else {
        form.post(`/educational/score/score-types`, {
            onSuccess: () => modalOpen.value = false,
        });
    }
}

function destroy(id) {
    router.delete(`/educational/score/score-types/${id}`);
}
</script>

<style scoped>
.font-moul { font-family: 'Moul', serif; }
.w-full { width: 100%; }

.glass-card {
    background: rgba(255, 255, 255, 0.8) !important;
    backdrop-filter: blur(20px);
    border-radius: 20px;
}

.premium-table :deep(.ant-table-thead > tr > th) {
    background: v-bind('token.colorFillAlter') !important;
}
</style>
