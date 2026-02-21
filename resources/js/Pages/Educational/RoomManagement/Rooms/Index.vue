<template>
    <AuthenticatedLayout :header-title="`គ្រប់គ្រងបន្ទប់សិក្សា៖ ${floor.name}`">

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
            <a-breadcrumb-item>
                <a @click="router.visit('/educational/room-management/buildings')" style="cursor: pointer;">
                    Buildings
                </a>
            </a-breadcrumb-item>
            <a-breadcrumb-item>
                <a @click="router.visit(`/educational/room-management/buildings/${floor.building_id}/floors`)" style="cursor: pointer;">
                    {{ floor.building?.name ?? `Building #${floor.building_id}` }}
                </a>
            </a-breadcrumb-item>
            <a-breadcrumb-item>
                <a @click="router.visit(`/educational/room-management/buildings/${floor.building_id}/floors`)" style="cursor: pointer;">
                    Floors
                </a>
            </a-breadcrumb-item>
            <a-breadcrumb-item>{{ floor.name }}</a-breadcrumb-item>
            <a-breadcrumb-item>Rooms</a-breadcrumb-item>
        </a-breadcrumb>

        <!-- Page Header -->
        <a-page-header style="padding: 0 0 16px 0; border-bottom: 1px solid #f0f0f0;" class="mb-4">
            <template #title>
                <span class="font-moul" style="font-size: 20px; color: #1e3a8a;">បញ្ជីបន្ទប់ (Room List)</span>
            </template>
            <template #subTitle>
                <span style="color: #64748b;">
                    ជាន់៖ <strong>{{ floor.name }}</strong> (លេខ {{ floor.floor_number }}) | ប្លង់៖ {{ floor.width }} × {{ floor.height }}
                </span>
            </template>
            <template #extra>
                <a-space>
                    <a-button @click="router.visit(`/educational/room-management/buildings/${floor.building_id}/floors`)">
                        <template #icon><ArrowLeftOutlined /></template>
                        ត្រឡប់ក្រោយ
                    </a-button>
                    <a-button type="primary" @click="openCreate">
                        <template #icon><PlusOutlined /></template>
                        បន្ថែមបន្ទប់ថ្មី
                    </a-button>
                </a-space>
            </template>
        </a-page-header>

        <!-- Stats Row -->
        <a-row :gutter="[16, 16]" class="mb-4">
            <a-col :xs="24" :sm="8">
                <a-card :bordered="false">
                    <a-statistic
                        title="Total Rooms"
                        :value="rooms.length"
                    >
                        <template #prefix><AppstoreOutlined style="margin-right: 6px;" /></template>
                    </a-statistic>
                </a-card>
            </a-col>
            <a-col :xs="24" :sm="8">
                <a-card :bordered="false">
                    <a-statistic
                        title="Grid Size"
                        :value="`${floor.width} × ${floor.height}`"
                    >
                        <template #prefix><TableOutlined style="margin-right: 6px;" /></template>
                    </a-statistic>
                </a-card>
            </a-col>
            <a-col :xs="24" :sm="8">
                <a-card :bordered="false">
                    <a-statistic
                        title="Floor #"
                        :value="floor.floor_number"
                    >
                        <template #prefix><BuildOutlined style="margin-right: 6px;" /></template>
                    </a-statistic>
                </a-card>
            </a-col>
        </a-row>

        <!-- Rooms Table -->
        <a-card :bordered="false" style="border-radius: 16px;">
            <a-table
                :data-source="rooms"
                :columns="columns"
                row-key="id"
                size="middle"
                bordered
                :scroll="{ x: 'max-content' }"
                :pagination="{ pageSize: 15, showSizeChanger: true, pageSizeOptions: ['10', '15', '25', '50'] }"
            >
                <template #bodyCell="{ column, record }">

                    <!-- Room Name -->
                    <template v-if="column.key === 'name'">
                        <a-space align="center">
                            <a-avatar
                                shape="square"
                                :size="40"
                                style="background-color: #eff6ff; color: #2563eb; border-radius: 10px; font-size: 16px;"
                            >
                                <template #icon><AppstoreOutlined /></template>
                            </a-avatar>
                            <a-typography-text strong style="font-size: 15px;">
                                {{ record.name }}
                            </a-typography-text>
                        </a-space>
                    </template>

                    <!-- Coordinates -->
                    <template v-else-if="column.key === 'coords'">
                        <a-tag color="blue">
                            <EnvironmentOutlined /> ({{ record.x }}, {{ record.y }})
                        </a-tag>
                    </template>

                    <!-- Dimensions -->
                    <template v-else-if="column.key === 'dimensions'">
                        <a-tag color="geekblue">
                            <ExpandOutlined /> {{ record.width }} × {{ record.height }}
                        </a-tag>
                    </template>

                    <!-- Actions -->
                    <template v-else-if="column.key === 'actions'">
                        <a-space wrap size="small">
                            <a-tooltip title="ប្លង់បន្ទប់ (Canvas)">
                                <a-button type="primary" ghost size="small" @click="openCanvas(record.id)">
                                    <template #icon><FormatPainterOutlined /></template>
                                </a-button>
                            </a-tooltip>

                            <a-tooltip title="កែសម្រួល">
                                <a-button size="small" @click="openEdit(record)">
                                    <template #icon><EditOutlined /></template>
                                </a-button>
                            </a-tooltip>

                            <a-popconfirm
                                title="តើអ្នកចង់លុបបន្ទប់នេះទេ?"
                                ok-text="លុបចេញ"
                                ok-type="danger"
                                cancel-text="បោះបង់"
                                @confirm="destroy(record.id)"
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
                    <a-empty description="មិនទាន់មានបន្ទប់សិក្សាក្នុងជាន់នេះទេ">
                        <template #image>
                            <AppstoreOutlined style="font-size: 64px; color: #cbd5e1;" />
                        </template>
                        <a-button type="primary" @click="openCreate">
                            <template #icon><PlusOutlined /></template>
                            បង្កើតបន្ទប់សិក្សា
                        </a-button>
                    </a-empty>
                </template>
            </a-table>
        </a-card>

        <!-- Create / Edit Modal -->
        <a-modal
            v-model:open="modalOpen"
            :title="isEdit ? 'កែសម្រួលបន្ទប់' : 'បង្កើតបន្ទប់ថ្មី'"
            ok-text="រក្សាទុក"
            cancel-text="បោះបង់"
            :confirm-loading="form.processing"
            @ok="submit"
        >
            <a-form layout="vertical" class="mt-3">
                <a-form-item label="ឈ្មោះបន្ទប់ (Room Name)" required>
                    <a-input v-model:value="form.name" placeholder="ឧទាហរណ៍៖ បន្ទប់ ២០១" allow-clear />
                </a-form-item>

                <a-divider orientation="left" style="font-size: 12px; color: #2563eb; font-weight: 700;">
                    ទីតាំងលើប្លង់ (Coordinates)
                </a-divider>
                <a-row :gutter="16">
                    <a-col :span="12">
                        <a-form-item label="អ័ក្ស X" required>
                            <a-input-number
                                v-model:value="form.x"
                                :min="0"
                                :max="floor.width - 1"
                                style="width: 100%;"
                            />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item label="អ័ក្ស Y" required>
                            <a-input-number
                                v-model:value="form.y"
                                :min="0"
                                :max="floor.height - 1"
                                style="width: 100%;"
                            />
                        </a-form-item>
                    </a-col>
                </a-row>

                <a-divider orientation="left" style="font-size: 12px; color: #2563eb; font-weight: 700;">
                    ទំហំបន្ទប់ (Dimensions)
                </a-divider>
                <a-row :gutter="16">
                    <a-col :span="12">
                        <a-form-item label="ទទឹង (Width)" required>
                            <a-input-number
                                v-model:value="form.width"
                                :min="1"
                                :max="floor.width"
                                style="width: 100%;"
                            />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item label="កម្ពស់ (Height)" required>
                            <a-input-number
                                v-model:value="form.height"
                                :min="1"
                                :max="floor.height"
                                style="width: 100%;"
                            />
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-form>
        </a-modal>

    </AuthenticatedLayout>
</template>

<script setup>
import { ref } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { message } from 'ant-design-vue'
import {
    PlusOutlined,
    HomeOutlined,
    ArrowLeftOutlined,
    BuildOutlined,
    AppstoreOutlined,
    ExpandOutlined,
    EnvironmentOutlined,
    EditOutlined,
    DeleteOutlined,
    FormatPainterOutlined,
    TableOutlined
} from '@ant-design/icons-vue'

const props = defineProps({
    floor: Object,
    rooms: Array
})

// Table columns
const columns = [
    {
        title: 'ឈ្មោះបន្ទប់',
        key: 'name',
        dataIndex: 'name',
        sorter: (a, b) => a.name.localeCompare(b.name),
        width: 220,
    },
    {
        title: 'ទីតាំង (X, Y)',
        key: 'coords',
        align: 'center',
        width: 140,
    },
    {
        title: 'ទំហំ (W × H)',
        key: 'dimensions',
        align: 'center',
        width: 140,
    },
    {
        title: 'សកម្មភាព',
        key: 'actions',
        align: 'center',
        width: 160,
        fixed: 'right',
    },
]

// Modal state
const modalOpen = ref(false)
const isEdit    = ref(false)
const editingId = ref(null)

const form = useForm({
    floor_id: props.floor.id,
    name:     '',
    x:        0,
    y:        0,
    width:    2,
    height:   2
})

const openCreate = () => {
    isEdit.value    = false
    editingId.value = null
    form.reset()
    form.floor_id   = props.floor.id
    modalOpen.value = true
}

const openEdit = (record) => {
    isEdit.value    = true
    editingId.value = record.id
    form.name       = record.name
    form.x          = record.x
    form.y          = record.y
    form.width      = record.width
    form.height     = record.height
    modalOpen.value = true
}

const submit = () => {
    if (isEdit.value) {
        form.put(`/educational/room-management/rooms/${editingId.value}`, {
            onSuccess: () => {
                modalOpen.value = false
                message.success('បានកែសម្រួលដោយជោគជ័យ')
            }
        })
    } else {
        form.post(`/educational/room-management/rooms`, {
            onSuccess: () => {
                modalOpen.value = false
                message.success('បានបង្កើតបន្ទប់ថ្មីដោយជោគជ័យ')
            }
        })
    }
}

const destroy = (id) => {
    router.delete(`/educational/room-management/rooms/${id}`, {
        onSuccess: () => message.success('បានលុបបន្ទប់រួចរាល់')
    })
}

const openCanvas = (roomId) => {
    router.visit(`/educational/room-management/rooms/${roomId}/canvas`)
}
</script>

<style scoped>
.font-moul { font-family: 'Moul', 'Khmer OS Muol Light', serif; }
</style>
