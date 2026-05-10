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
import Btn from '@/Pages/components/buttons/Btn.vue'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()

const props = defineProps({
    curriculum: Object,
    students: Array,
    leadershipPositions: Array,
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
    search: props.filters.search || '',
    curriculum_id: props.filters.curriculum_id ? Number(props.filters.curriculum_id) : props.curriculum.id
})

const academicYears = computed(() => {
    const years = props.leadershipPositions.map(p => p.curriculum.academic_year)
    return Array.from(new Map(years.map(y => [y.id, y])).values())
})

const availableSemesters = computed(() => {
    const currentYearId = props.leadershipPositions.find(p => p.curriculum_id === filters.curriculum_id)?.curriculum?.academic_year_id
    return props.leadershipPositions
        .filter(p => p.curriculum.academic_year_id === currentYearId)
        .map(p => ({
            id: p.curriculum.id,
            name: p.curriculum.semester.name
        }))
})

const handleSearch = () => {
    router.get(route('student.leader.students'), filters, {
        preserveState: true,
        preserveScroll: true,
        replace: true
    })
}

watch(() => filters.curriculum_id, handleSearch)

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
                <a-space size="middle" align="center">
                    <div class="header-icon">
                        <UserOutlined />
                    </div>
                    <div>
                        <a-typography-title :level="2" class="m-0 font-bold text-heading" style="margin: 0;">
                            {{ t('classmates_list') || 'បញ្ជីឈ្មោះមិត្តរួមថ្នាក់' }}
                        </a-typography-title>
                        <div class="text-xs text-muted">{{ curriculum.name }}</div>
                    </div>
                </a-space>
            </template>
        </PageHeader>

            <!-- Filters -->
            <a-row :gutter="[24, 24]" class="mb-4" align="middle" style="padding: 24px 40px 0 40px;">
                <a-col :xs="24" :md="6">
                    <div class="filter-item">
                        <label class="filter-label"><CalendarOutlined /> {{ t('academic_year') || 'ឆ្នាំសិក្សា' }}</label>
                        <a-select
                            v-model:value="filters.curriculum_id"
                            class="w-100"
                            size="large"
                            :placeholder="t('select_academic_year') || 'ជ្រើសរើសឆ្នាំសិក្សា'"
                        >
                            <a-select-option v-for="year in academicYears" :key="year.id" :value="props.leadershipPositions.find(p => p.curriculum.academic_year_id === year.id)?.curriculum_id">
                                {{ year.name }}
                            </a-select-option>
                        </a-select>
                    </div>
                </a-col>
                <a-col :xs="24" :md="6">
                    <div class="filter-item">
                        <label class="filter-label"><CalendarOutlined /> {{ t('semester') || 'ឆមាស' }}</label>
                        <a-select
                            v-model:value="filters.curriculum_id"
                            class="w-100"
                            size="large"
                            :placeholder="t('select_semester') || 'ជ្រើសរើសឆមាស'"
                        >
                            <a-select-option v-for="sem in availableSemesters" :key="sem.id" :value="sem.id">
                                {{ sem.name }}
                            </a-select-option>
                        </a-select>
                    </div>
                </a-col>
                <a-col :xs="24" :md="12">
                    <div class="filter-item">
                        <label class="filter-label"><SearchOutlined /> {{ t('search_student') || 'ស្វែងរកសិស្ស' }}</label>
                        <a-input-search
                            v-model:value="filters.search"
                            size="large"
                            :placeholder="t('search_student_placeholder') || 'ស្វែងរកឈ្មោះ ឬ អត្តលេខ...'"
                            @search="handleSearch"
                            allow-clear
                            class="premium-search"
                        >
                            <template #prefix><SearchOutlined class="text-primary" /></template>
                        </a-input-search>
                    </div>
                </a-col>
            </a-row>

            <div style="padding: 0 40px 24px 40px;">
                <a-row :gutter="[24, 24]" align="middle" class="mb-4">
                    <a-col :xs="24" :md="24">
                        <a-space style="width: 100%; justify-content: flex-end;" :size="12">
                            <Btn 
                                @click="luckyDrawVisible = true" 
                                class="!border-[#ff9800] !text-[#ff9800] !rounded-[10px] !bg-transparent hover:!bg-[#ff980010]"
                                :disabled="selectedRowKeys.length === 0"
                                :icon-name="GiftOutlined"
                                :text="t('lucky_draw') || 'ចាប់ឆ្នោត (Draw)'"
                            />

                            <Btn 
                                @click="groupRandomizerVisible = true" 
                                class="!border-[#4f46e5] !text-[#4f46e5] !rounded-[10px] !bg-transparent hover:!bg-[#4f46e510]"
                                :disabled="selectedRowKeys.length === 0"
                                :icon-name="UsergroupAddOutlined"
                                :text="t('group_randomizer') || 'ចាប់ក្រុម (Groups)'"
                            />

                            <div class="text-xs text-muted" style="margin-left: 8px;">
                                <span class="font-bold text-primary">{{ students.length }}</span> {{ t('total_students') || 'សិស្សសរុប' }}
                            </div>
                        </a-space>
                    </a-col>
                </a-row>

            <!-- Table -->
            <a-table 
                :columns="columns" 
                :data-source="students" 
                :pagination="{ pageSize: 20 }"
                :scroll="{ x: 800 }"
                :row-selection="rowSelection"
                row-key="id"
                class="portal-table shadow-sm rounded-4 overflow-hidden"
            >
                <template #bodyCell="{ column, record }">
                    <template v-if="column.key === 'student'">
                        <div style="display: flex; align-items: center; gap: 12px; padding: 8px 16px;">
                            <AvatarTable 
                                :avatar="record.user_information?.avatar" 
                                :firstName="record.user_information?.full_name"
                                :size="40"
                            />
                            <div>
                                <div class="font-bold text-heading" style="font-size: 14px;">{{ record.user_information?.full_name }}</div>
                                <div class="text-muted text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;">{{ record.user_information?.latin_full_name }}</div>
                            </div>
                        </div>
                    </template>

                    <template v-if="column.key === 'gender'">
                        <a-tag :color="record.user_information?.gender === 'female' ? 'pink' : 'blue'" class="rounded-pill px-3 border-0" style="font-size: 11px;">
                            <template #icon>
                                <WomanOutlined v-if="record.user_information?.gender === 'female'" />
                                <ManOutlined v-else />
                            </template>
                            {{ record.user_information?.gender?.toUpperCase() }}
                        </a-tag>
                    </template>

                    <template v-if="column.key === 'dob'">
                        <a-space style="font-size: 12px;">
                            <CalendarOutlined class="text-muted" />
                            <span>{{ record.user_information?.dob || '-' }}</span>
                        </a-space>
                    </template>

                    <template v-if="column.key === 'contact'">
                        <div style="display: flex; flex-direction: column; gap: 4px;">
                            <div v-if="record.user_information?.phone" style="display: flex; align-items: center; gap: 8px; font-size: 12px;">
                                <PhoneOutlined style="color: v-bind('token.colorPrimary');" />
                                <span>{{ record.user_information?.phone }}</span>
                            </div>
                            <div v-if="record.user_information?.email" style="display: flex; align-items: center; gap: 8px; font-size: 12px;">
                                <MailOutlined class="text-muted" />
                                <span class="text-muted">{{ record.user_information?.email }}</span>
                            </div>
                            <span v-if="!record.user_information?.phone && !record.user_information?.email" class="text-muted text-xs italic">-</span>
                        </div>
                    </template>
                </template>
            </a-table>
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

.portal-table :deep(.ant-table-thead > tr > th) {
    background: v-bind('token.colorFillAlter');
    font-weight: 700;
}

.filter-label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 8px;
    color: v-bind('token.colorTextDescription');
}

.portal-table :deep(.ant-table-tbody > tr > td) {
    padding: 12px 16px;
}

.premium-search :deep(.ant-input-affix-wrapper) {
    border-radius: 12px;
    padding-left: 16px;
}

.text-heading { color: v-bind('token.colorTextHeading'); }
.text-muted { color: v-bind('token.colorTextDescription'); }
</style>






