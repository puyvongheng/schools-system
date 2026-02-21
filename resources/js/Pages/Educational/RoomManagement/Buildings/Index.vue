<template>
    <AuthenticatedLayout header-title="គ្រប់គ្រងអគារ និងបន្ទប់ (Building & Room Management)">

        <!-- Breadcrumb -->
        <a-breadcrumb class="mb-3">
            <a-breadcrumb-item>
                <a @click="router.visit('/dashboard')" style="cursor: pointer;">
                    <HomeOutlined /> ទំព័រដើម
                </a>
            </a-breadcrumb-item>
            <a-breadcrumb-item>Educational</a-breadcrumb-item>
            <a-breadcrumb-item>
                <a @click="router.visit('/educational/room-management/buildings')" style="cursor: pointer;">
                    Room Management
                </a>
            </a-breadcrumb-item>
            <a-breadcrumb-item>Buildings</a-breadcrumb-item>
        </a-breadcrumb>

        <!-- Page Header -->
        <a-page-header style="padding: 0 0 16px 0; border-bottom: 1px solid #f0f0f0;" class="mb-4">
            <template #title>
                <span class="font-moul" style="font-size: 22px; color: #1e3a8a;">បញ្ជីអគារសិក្សា</span>
            </template>
            <template #subTitle>
                <span style="color: #64748b;">គ្រប់គ្រងអគារ ជាន់ និងបន្ទប់សិក្សាក្នុងសាកលវិទ្យាល័យ</span>
            </template>
            <template #extra>
                <a-button type="primary" size="large" @click="openCreate">
                    <template #icon><PlusOutlined /></template>
                    បន្ថែមអគារថ្មី
                </a-button>
            </template>
        </a-page-header>

        <!-- Stats Row -->
        <a-row :gutter="[16, 16]" class="mb-4">
            <a-col :xs="24" :sm="8">
                <a-card :bordered="false" >
                    <a-statistic
                        title="Total Buildings"
                        :value="buildings.length"
                    >
                        <template #prefix><HomeOutlined style="margin-right: 6px;" /></template>
                    </a-statistic>
                </a-card>
            </a-col>
            <a-col :xs="24" :sm="8">
                <a-card :bordered="false">
                    <a-statistic
                        title="Total Floors"
                        :value="totalFloors"
                    >
                        <template #prefix><BuildOutlined style="margin-right: 6px;" /></template>
                    </a-statistic>
                </a-card>
            </a-col>
            <a-col :xs="24" :sm="8">
                <a-card :bordered="false">
                    <a-statistic
                        title="Total Rooms"
                        :value="totalRooms"
                    >
                        <template #prefix><AppstoreOutlined style="margin-right: 6px;" /></template>
                    </a-statistic>
                </a-card>
            </a-col>
        </a-row>

        <!-- Buildings Table -->
        <a-card :bordered="false" style="border-radius: 16px;">
            <a-table
                :data-source="buildings"
                :columns="columns"
                row-key="id"
                size="middle"
                bordered
                :scroll="{ x: 'max-content' }"
                :pagination="{ pageSize: 10, showSizeChanger: true, pageSizeOptions: ['10', '20', '50'] }"
            >
                <!-- Building Name + Address -->
                <template #bodyCell="{ column, record }">
                    <template v-if="column.key === 'name'">
                        <a-space align="center">
                            <a-avatar
                                shape="square"
                                :size="42"
                                style="background-color: #eff6ff; color: #2563eb; border-radius: 10px; font-size: 18px;"
                            >
                                <template #icon><BankOutlined /></template>
                            </a-avatar>
                            <div>
                                <a-typography-text strong style="font-size: 15px;">
                                    {{ record.name }}
                                </a-typography-text>
                                <div v-if="record.address" style="font-size: 12px; color: #94a3b8; margin-top: 2px;">
                                    <EnvironmentOutlined /> {{ record.address }}
                                </div>
                            </div>
                        </a-space>
                    </template>

                    <!-- Floors -->
                    <template v-else-if="column.key === 'floors_count'">
                        <a-tag color="purple">{{ record.floors_count ?? 0 }} ជាន់</a-tag>
                    </template>

                    <!-- Rooms -->
                    <template v-else-if="column.key === 'rooms_count'">
                        <a-tag color="green">{{ record.rooms_count ?? 0 }} បន្ទប់</a-tag>
                    </template>

                    <!-- Description -->
                    <template v-else-if="column.key === 'description'">
                        <a-typography-paragraph
                            v-if="record.description"
                            :ellipsis="{ rows: 2, tooltip: record.description }"
                            style="margin: 0; font-size: 13px; color: #64748b; max-width: 260px;"
                        >
                            {{ record.description }}
                        </a-typography-paragraph>
                        <span v-else style="color: #cbd5e1;">—</span>
                    </template>

                    <!-- Actions -->
                    <template v-else-if="column.key === 'actions'">
                        <a-space wrap size="small">
                            <a-tooltip title="មើលទិដ្ឋភាពទូទៅ">
                                <a-button type="primary" ghost size="small" @click="viewOverview(record.id)">
                                    <template #icon><EyeOutlined /></template>
                                </a-button>
                            </a-tooltip>

                            <a-tooltip title="គ្រប់គ្រងជាន់">
                                <a-button size="small" @click="viewFloors(record.id)">
                                    <template #icon><ApartmentOutlined /></template>
                                </a-button>
                            </a-tooltip>

                            <a-tooltip title="កែសម្រួល">
                                <a-button type="default" size="small" @click="openEdit(record)">
                                    <template #icon><EditOutlined /></template>
                                </a-button>
                            </a-tooltip>

                            <a-popconfirm
                                title="តើអ្នកពិតជាចង់លុបអគារនេះមែនទេ?"
                                content="រាល់ទិន្នន័យជាន់ និងបន្ទប់នឹងត្រូវបានប៉ះពាល់។"
                                ok-text="លុបចេញ"
                                ok-type="danger"
                                cancel-text="បោះបង់"
                                @confirm="deleteBuilding(record.id)"
                            >
                                <a-button type="primary" danger size="small">
                                    <template #icon><DeleteOutlined /></template>
                                </a-button>
                            </a-popconfirm>
                        </a-space>
                    </template>
                </template>

                <!-- Empty State -->
                <template #emptyText>
                    <a-empty description="មិនទាន់មានអគារនៅឡើយទេ">
                        <template #image>
                            <BankOutlined style="font-size: 64px; color: #cbd5e1;" />
                        </template>
                        <a-button type="primary" @click="openCreate">
                            <template #icon><PlusOutlined /></template>
                            បន្ថែមអគារថ្មី
                        </a-button>
                    </a-empty>
                </template>
            </a-table>
        </a-card>

        <!-- Create / Edit Modal -->
        <a-modal
            v-model:open="modalOpen"
            :title="isEdit ? 'កែសម្រួលអគារ' : 'បន្ថែមអគារថ្មី'"
            :confirm-loading="form.processing"
            ok-text="រក្សាទុក"
            cancel-text="បោះបង់"
            @ok="submit"
        >
            <a-form layout="vertical" class="mt-3">
                <a-form-item label="ឈ្មោះអគារ (Building Name)" required>
                    <a-input v-model:value="form.name" placeholder="ឧទាហរណ៍៖ អគារ A" allow-clear />
                </a-form-item>

                <a-row :gutter="16">
                    <a-col :span="12">
                        <a-form-item label="ចំនួនជាន់ (Floors)" required>
                            <a-input-number
                                v-model:value="form.floors"
                                :min="1"
                                :max="50"
                                style="width: 100%;"
                            />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item label="អាសយដ្ឋាន (Address)">
                            <a-input v-model:value="form.address" placeholder="ទីតាំងអគារ..." allow-clear />
                        </a-form-item>
                    </a-col>
                </a-row>

                <a-form-item label="ការពិពណ៌នា (Description)">
                    <a-textarea
                        v-model:value="form.description"
                        :rows="3"
                        placeholder="ព័ត៌មានបន្ថែមអំពីអគារ..."
                        show-count
                        :maxlength="500"
                    />
                </a-form-item>
            </a-form>
        </a-modal>

    </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { message } from 'ant-design-vue'
import {
    PlusOutlined,
    HomeOutlined,
    BuildOutlined,
    ArrowLeftOutlined,
    AppstoreOutlined,
    BankOutlined,
    EnvironmentOutlined,
    EditOutlined,
    DeleteOutlined,
    EyeOutlined,
    ApartmentOutlined
} from '@ant-design/icons-vue'

const props = defineProps({
    buildings: Array
})

const totalFloors = computed(() => props.buildings.reduce((acc, b) => acc + (b.floors_count || 0), 0))
const totalRooms  = computed(() => props.buildings.reduce((acc, b) => acc + (b.rooms_count  || 0), 0))

// Table columns definition
const columns = [
    {
        title: 'ឈ្មោះអគារ / អាសយដ្ឋាន',
        key: 'name',
        dataIndex: 'name',
        sorter: (a, b) => a.name.localeCompare(b.name),
        width: 260,
    },
    {
        title: 'ចំនួនជាន់',
        key: 'floors_count',
        dataIndex: 'floors_count',
        align: 'center',
        width: 120,
        sorter: (a, b) => (a.floors_count || 0) - (b.floors_count || 0),
    },
    {
        title: 'ចំនួនបន្ទប់',
        key: 'rooms_count',
        dataIndex: 'rooms_count',
        align: 'center',
        width: 120,
        sorter: (a, b) => (a.rooms_count || 0) - (b.rooms_count || 0),
    },
    {
        title: 'ការពិពណ៌នា',
        key: 'description',
        dataIndex: 'description',
        width: 300,
    },
    {
        title: 'សកម្មភាព',
        key: 'actions',
        align: 'center',
        width: 180,
        fixed: 'right',
    },
]

// Modal state
const modalOpen = ref(false)
const isEdit    = ref(false)
const editingId = ref(null)

const form = useForm({
    name: '',
    address: '',
    floors: 1,
    description: ''
})

const openCreate = () => {
    isEdit.value    = false
    editingId.value = null
    form.reset()
    modalOpen.value = true
}

const openEdit = (record) => {
    isEdit.value     = true
    editingId.value  = record.id
    form.name        = record.name
    form.address     = record.address
    form.floors      = record.floors
    form.description = record.description
    modalOpen.value  = true
}

const submit = () => {
    if (isEdit.value) {
        form.put(route('educational.room-management.buildings.update', editingId.value), {
            onSuccess: () => {
                modalOpen.value = false
                message.success('បានកែសម្រួលអគារដោយជោគជ័យ')
            }
        })
    } else {
        form.post(route('educational.room-management.buildings.store'), {
            onSuccess: () => {
                modalOpen.value = false
                message.success('បានបន្ថែមអគារថ្មីដោយជោគជ័យ')
            }
        })
    }
}

const deleteBuilding = (id) => {
    router.delete(route('educational.room-management.buildings.destroy', id), {
        onSuccess: () => message.success('បានលុបអគាររួចរាល់')
    })
}

const viewFloors   = (id) => router.visit(route('educational.room-management.buildings.floors.index', id))
const viewOverview = (id) => router.visit(route('educational.room-management.buildings.overview', id))

// Route polyfill
const route = (name, params) => {
    if (name === 'educational.room-management.buildings.store')        return '/educational/room-management/buildings'
    if (name === 'educational.room-management.buildings.update')       return `/educational/room-management/buildings/${params}`
    if (name === 'educational.room-management.buildings.destroy')      return `/educational/room-management/buildings/${params}`
    if (name === 'educational.room-management.buildings.floors.index') return `/educational/room-management/buildings/${params}/floors`
    if (name === 'educational.room-management.buildings.overview')     return `/educational/room-management/buildings/${params}/overview`
    return '#'
}
</script>

<style scoped>
.font-moul { font-family: 'Moul', 'Khmer OS Muol Light', serif; }
</style>
