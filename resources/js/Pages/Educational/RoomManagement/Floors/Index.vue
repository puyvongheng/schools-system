<template>
    <AuthenticatedLayout :header-title="`គ្រប់គ្រងជាន់នៃអគារ៖ ${building.name}`">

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
            <a-breadcrumb-item>{{ building.name }}</a-breadcrumb-item>
            <a-breadcrumb-item>Floors</a-breadcrumb-item>
        </a-breadcrumb>

        <!-- Page Header -->
        <a-page-header style="padding: 0 0 16px 0; border-bottom: 1px solid #f0f0f0;" class="mb-4">
            <template #title>
                <span class="font-moul" style="font-size: 20px; color: #1e3a8a;">បញ្ជីជាន់ (Floor List)</span>
            </template>
            <template #subTitle>
                <span style="color: #64748b;">
                    អគារ៖ <strong>{{ building.name }}</strong> | លេខសម្គាល់៖ #{{ building.id }}
                </span>
            </template>
            <template #extra>
                <a-space>
                    <a-button @click="() => router.visit('/educational/room-management/buildings')">
                        <template #icon><ArrowLeftOutlined /></template>
                        ត្រឡប់ក្រោយ
                    </a-button>
                    <a-button type="primary" @click="openCreate">
                        <template #icon><PlusOutlined /></template>
                        បន្ថែមជាន់ថ្មី
                    </a-button>
                </a-space>
            </template>
        </a-page-header>

        <!-- Stats Row -->
        <a-row :gutter="[16, 16]" class="mb-4">
            <a-col :xs="24" :sm="8">
                <a-card :bordered="false">
                    <a-statistic
                        title="Total Floors"
                        :value="floors.length"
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
            <a-col :xs="24" :sm="8">
                <a-card :bordered="false">
                    <a-statistic
                        title="Max Grid Size"
                        :value="maxGrid"
                    >
                        <template #prefix><TableOutlined style="margin-right: 6px;" /></template>
                    </a-statistic>
                </a-card>
            </a-col>
        </a-row>

        <!-- Floors Table -->
        <a-card :bordered="false" style="border-radius: 16px;">
            <a-table
                :data-source="sortedFloors"
                :columns="columns"
                row-key="id"
                size="middle"
                bordered
                :scroll="{ x: 'max-content' }"
                :pagination="{ pageSize: 15, showSizeChanger: true, pageSizeOptions: ['10', '15', '25', '50'] }"
            >
                <template #bodyCell="{ column, record }">

                    <!-- Floor # Badge + Name -->
                    <template v-if="column.key === 'name'">
                        <a-space align="center">
                            <a-badge
                                :count="`F${record.floor_number}`"
                                :number-style="{ backgroundColor: '#2563eb', fontSize: '11px', fontWeight: 700 }"
                            />
                            <div>
                                <a-typography-text strong style="font-size: 15px;">
                                    {{ record.name }}
                                </a-typography-text>
                            </div>
                        </a-space>
                    </template>

                    <!-- Floor Number -->
                    <template v-else-if="column.key === 'floor_number'">
                        <a-tag color="blue">{{ record.floor_number }}</a-tag>
                    </template>

                    <!-- Grid Size -->
                    <template v-else-if="column.key === 'grid'">
                        <a-tag color="geekblue">
                            <TableOutlined /> {{ record.width }} × {{ record.height }}
                        </a-tag>
                    </template>

                    <!-- Rooms Count -->
                    <template v-else-if="column.key === 'rooms_count'">
                        <a-badge
                            :count="record.rooms_count ?? 0"
                            :number-style="{ backgroundColor: record.rooms_count > 0 ? '#52c41a' : '#d9d9d9', color: record.rooms_count > 0 ? '#fff' : '#666' }"
                            show-zero
                        />
                    </template>

                    <!-- Description -->
                    <template v-else-if="column.key === 'description'">
                        <a-typography-paragraph
                            v-if="record.description"
                            :ellipsis="{ rows: 2, tooltip: record.description }"
                            style="margin: 0; font-size: 13px; color: #64748b; max-width: 240px;"
                        >
                            {{ record.description }}
                        </a-typography-paragraph>
                        <span v-else style="color: #cbd5e1;">—</span>
                    </template>

                    <!-- Actions -->
                    <template v-else-if="column.key === 'actions'">
                        <a-space wrap size="small">
                            <a-tooltip title="គ្រប់គ្រងបន្ទប់">
                                <a-button type="primary" size="small" @click="viewRooms(record.id)">
                                    <template #icon><AppstoreOutlined /></template>
                                </a-button>
                            </a-tooltip>

                            <a-tooltip title="កែសម្រួល">
                                <a-button size="small" @click="openEdit(record)">
                                    <template #icon><EditOutlined /></template>
                                </a-button>
                            </a-tooltip>

                            <a-popconfirm
                                title="តើអ្នកពិតជាចង់លុបជាន់នេះមែនទេ?"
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
                    <a-empty description="មិនទាន់មានជាន់នៅឡើយទេ">
                        <template #image>
                            <BuildOutlined style="font-size: 64px; color: #cbd5e1;" />
                        </template>
                        <a-button type="primary" @click="openCreate">
                            <template #icon><PlusOutlined /></template>
                            បង្កើតជាន់ដំបូង
                        </a-button>
                    </a-empty>
                </template>
            </a-table>
        </a-card>

        <!-- Create / Edit Modal -->
        <a-modal
            v-model:open="modalOpen"
            :title="isEdit ? 'កែសម្រួលជាន់' : 'បន្ថែមជាន់ថ្មី'"
            ok-text="រក្សាទុក"
            cancel-text="បោះបង់"
            :confirm-loading="form.processing"
            @ok="submit"
        >
            <a-form layout="vertical" class="mt-3">
                <a-row :gutter="16">
                    <a-col :span="16">
                        <a-form-item label="ឈ្មោះជាន់ (Floor Name)" required>
                            <a-input
                                v-model:value="form.name"
                                placeholder="ឧទាហរណ៍៖ ជាន់ទី ១"
                                allow-clear
                            />
                        </a-form-item>
                    </a-col>
                    <a-col :span="8">
                        <a-form-item label="លេខជាន់ (Floor #)" required>
                            <a-input-number
                                v-model:value="form.floor_number"
                                style="width: 100%;"
                                :min="0"
                                :max="99"
                            />
                        </a-form-item>
                    </a-col>
                </a-row>

                <a-row :gutter="16">
                    <a-col :span="12">
                        <a-form-item label="ទទឹងក្រឡា (Grid Width)" required>
                            <a-input-number
                                v-model:value="form.width"
                                :min="2"
                                :max="50"
                                style="width: 100%;"
                            />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item label="កម្ពស់ក្រឡា (Grid Height)" required>
                            <a-input-number
                                v-model:value="form.height"
                                :min="2"
                                :max="50"
                                style="width: 100%;"
                            />
                        </a-form-item>
                    </a-col>
                </a-row>

                <a-form-item label="ការពិពណ៌នា (Description)">
                    <a-textarea
                        v-model:value="form.description"
                        :rows="3"
                        placeholder="ព័ត៌មានបន្ថែម..."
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
    ArrowLeftOutlined,
    BuildOutlined,
    EditOutlined,
    DeleteOutlined,
    AppstoreOutlined,
    TableOutlined
} from '@ant-design/icons-vue'

const props = defineProps({
    building: Object,
    floors: Array
})

// Sorted: highest floor number first
const sortedFloors = computed(() => [...props.floors].sort((a, b) => b.floor_number - a.floor_number))

const totalRooms = computed(() => props.floors.reduce((acc, f) => acc + (f.rooms_count || 0), 0))
const maxGrid    = computed(() => {
    if (!props.floors.length) return '—'
    const f = props.floors.reduce((max, cur) => (cur.width * cur.height > max.width * max.height ? cur : max), props.floors[0])
    return `${f.width} × ${f.height}`
})

// Table columns
const columns = [
    {
        title: 'ឈ្មោះជាន់',
        key: 'name',
        dataIndex: 'name',
        sorter: (a, b) => a.name.localeCompare(b.name),
        width: 220,
    },
    {
        title: 'លេខជាន់',
        key: 'floor_number',
        dataIndex: 'floor_number',
        align: 'center',
        width: 100,
        sorter: (a, b) => a.floor_number - b.floor_number,
        defaultSortOrder: 'descend',
    },
    {
        title: 'ទំហំក្រឡា (Grid)',
        key: 'grid',
        align: 'center',
        width: 140,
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
        width: 260,
    },
    {
        title: 'សកម្មភាព',
        key: 'actions',
        align: 'center',
        width: 150,
        fixed: 'right',
    },
]

// Modal state
const modalOpen = ref(false)
const isEdit    = ref(false)
const editingId = ref(null)

const form = useForm({
    building_id:  props.building.id,
    name:         '',
    floor_number: 1,
    width:        10,
    height:       10,
    description:  ''
})

const openCreate = () => {
    isEdit.value    = false
    editingId.value = null
    form.reset()
    form.building_id = props.building.id
    modalOpen.value  = true
}

const openEdit = (record) => {
    isEdit.value        = true
    editingId.value     = record.id
    form.name           = record.name
    form.floor_number   = record.floor_number
    form.width          = record.width
    form.height         = record.height
    form.description    = record.description
    modalOpen.value     = true
}

const submit = () => {
    if (isEdit.value) {
        form.put(`/educational/room-management/floors/${editingId.value}`, {
            onSuccess: () => {
                modalOpen.value = false
                message.success('បានកែសម្រួលដោយជោគជ័យ')
            }
        })
    } else {
        form.post(`/educational/room-management/floors`, {
            onSuccess: () => {
                modalOpen.value = false
                message.success('បានបន្ថែមជាន់ថ្មីដោយជោគជ័យ')
            }
        })
    }
}

const destroy = (id) => {
    router.delete(`/educational/room-management/floors/${id}`, {
        onSuccess: () => message.success('បានលុបជាន់រួចរាល់')
    })
}

const viewRooms = (floorId) => {
    router.visit(`/educational/room-management/floors/${floorId}/rooms`)
}
</script>

<style scoped>
.font-moul { font-family: 'Moul', 'Khmer OS Muol Light', serif; }
</style>
