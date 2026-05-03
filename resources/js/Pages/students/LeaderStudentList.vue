<script setup>
import { reactive, watch, ref, computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { Head, router } from '@inertiajs/vue3'
import { theme } from 'ant-design-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue'
import LuckyDrawModal from '@/Pages/Educational/Student/components/tools/LuckyDrawModal.vue'
import GroupRandomizerModal from '@/Pages/Educational/Student/components/tools/GroupRandomizerModal.vue'
import { 
    UserOutlined,
    SearchOutlined,
    PhoneOutlined,
    MailOutlined,
    WomanOutlined,
    ManOutlined,
    CalendarOutlined,
    GiftOutlined,
    UsergroupAddOutlined
} from '@ant-design/icons-vue'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()

const props = defineProps({
    curriculum: Object,
    students: Array,
    filters: Object
})

const luckyDrawVisible = ref(false)
const groupRandomizerVisible = ref(false)
const selectedRowKeys = ref([])

const onSelectChange = (keys) => {
    selectedRowKeys.value = keys
}

const selectedStudentsObjects = computed(() => {
    return props.students.filter(s => selectedRowKeys.value.includes(s.id))
})

const rowSelection = {
    selectedRowKeys: selectedRowKeys,
    onChange: onSelectChange,
}

const filters = reactive({
    search: props.filters.search || ''
})

const handleSearch = () => {
    router.get(route('student.leader.students'), filters, {
        preserveState: true,
        preserveScroll: true,
        replace: true
    })
}

const columns = [
    { title: t('student'), key: 'student', width: 300 },
    { title: t('code'), dataIndex: 'code', key: 'code', width: 120 },
    { title: t('gender'), key: 'gender', width: 100, align: 'center' },
    { title: t('dob'), key: 'dob', width: 150 },
    { title: t('contact'), key: 'contact' }
]
</script>

<template>
    <Head :title="t('classmates_list') || 'បញ្ជីឈ្មោះមិត្តរួមថ្នាក់'" />
    <AuthenticatedLayout :header-title="t('classmates') || 'មិត្តរួមថ្នាក់'">
        <PageHeader 
            :title="t('classmates_list') || 'បញ្ជីឈ្មោះមិត្តរួមថ្នាក់'" 
            :sub-title="curriculum.name"
        >
            <template #title>
                <div class="d-flex align-items-center gap-3">
                    <div class="header-icon">
                        <UserOutlined />
                    </div>
                    <div>
                        <h2 class="m-0 font-bold text-heading">{{ t('classmates_list') || 'បញ្ជីឈ្មោះមិត្តរួមថ្នាក់' }}</h2>
                        <div class="text-xs text-muted">{{ curriculum.name }}</div>
                    </div>
                </div>
            </template>
        </PageHeader>

        <div class="p-4 p-md-5">
            <!-- Filters -->
            <a-card :bordered="false" class="filter-card mb-4">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <a-input-search
                            v-model:value="filters.search"
                            size="large"
                            :placeholder="t('search_student_placeholder') || 'ស្វែងរកឈ្មោះ ឬ អត្តលេខ...'"
                            @search="handleSearch"
                            allow-clear
                        />
                    </div>
                    <div class="col-12 col-md-6 text-md-end d-flex align-items-center justify-content-md-end gap-2">
                        <a-button 
                            type="dashed" 
                            size="large" 
                            @click="luckyDrawVisible = true" 
                            style="border-color: #ff9800; color: #ff9800;"
                            :disabled="selectedRowKeys.length === 0"
                        >
                            <template #icon><GiftOutlined /></template>
                            {{ t('lucky_draw') || 'ចាប់ឆ្នោត (Draw)' }}
                        </a-button>

                        <a-button 
                            type="dashed" 
                            size="large" 
                            @click="groupRandomizerVisible = true" 
                            style="border-color: #4f46e5; color: #4f46e5;"
                            :disabled="selectedRowKeys.length === 0"
                        >
                            <template #icon><UsergroupAddOutlined /></template>
                            {{ t('group_randomizer') || 'ចាប់ក្រុម (Groups)' }}
                        </a-button>

                        <div class="text-xs text-muted ml-2">
                            <span class="font-bold text-primary">{{ students.length }}</span> {{ t('total_students') || 'សិស្សសរុប' }}
                        </div>
                    </div>
                </div>
            </a-card>

            <!-- Table -->
            <a-card :bordered="false" class="table-card">
                <a-table 
                    :columns="columns" 
                    :data-source="students" 
                    :pagination="{ pageSize: 20 }"
                    :scroll="{ x: 800 }"
                    :row-selection="rowSelection"
                    row-key="id"
                    class="student-list-table"
                >
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'student'">
                            <div class="d-flex align-items-center gap-3">
                                <AvatarTable 
                                    :avatar="record.user_information?.avatar" 
                                    :firstName="record.user_information?.full_name"
                                    :size="40"
                                />
                                <div>
                                    <div class="font-bold text-base text-heading">{{ record.user_information?.first_name }} {{ record.user_information?.last_name }}</div>
                                    <div class="text-xs text-muted">{{ record.user_information?.latin_first_name }} {{ record.user_information?.latin_last_name }}</div>
                                </div>
                            </div>
                        </template>

                        <template v-if="column.key === 'gender'">
                            <a-tag :color="record.user_information?.gender === 'female' ? 'pink' : 'blue'">
                                <template #icon>
                                    <WomanOutlined v-if="record.user_information?.gender === 'female'" />
                                    <ManOutlined v-else />
                                </template>
                                {{ record.user_information?.gender?.toUpperCase() }}
                            </a-tag>
                        </template>

                        <template v-if="column.key === 'dob'">
                            <div class="text-xs">
                                <CalendarOutlined class="mr-1 opacity-50" />
                                {{ record.user_information?.dob || '-' }}
                            </div>
                        </template>

                        <template v-if="column.key === 'contact'">
                            <div class="contact-info">
                                <div v-if="record.user_information?.phone" class="text-xs">
                                    <PhoneOutlined class="mr-1 text-primary" /> {{ record.user_information?.phone }}
                                </div>
                                <div v-if="record.user_information?.email" class="text-xs opacity-75">
                                    <MailOutlined class="mr-1" /> {{ record.user_information?.email }}
                                </div>
                                <span v-if="!record.user_information?.phone && !record.user_information?.email" class="text-muted text-xs italic">-</span>
                            </div>
                        </template>
                    </template>
                </a-table>
            </a-card>
        </div>

        <!-- Modals -->
        <LuckyDrawModal 
            v-model:open="luckyDrawVisible" 
            :students="selectedStudentsObjects" 
        />
        <GroupRandomizerModal 
            v-model:open="groupRandomizerVisible" 
            :students="selectedStudentsObjects" 
        />
    </AuthenticatedLayout>
</template>

<style scoped>
.header-icon {
    width: 48px;
    height: 48px;
    background: linear-gradient(135deg, v-bind('token.colorPrimary'), v-bind('token.colorPrimaryActive'));
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 24px;
    box-shadow: 0 4px 12px v-bind('token.colorPrimary + "40"');
}

.filter-card, .table-card {
    border-radius: 20px;
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.04);
}

.student-list-table :deep(.ant-table-thead > tr > th) {
    background: v-bind('token.colorFillAlter');
    font-weight: 700;
}

.text-heading { color: v-bind('token.colorTextHeading'); }
.text-muted { color: v-bind('token.colorTextDescription'); }

.mr-1 { margin-right: 4px; }
</style>
