<template>
    <AuthenticatedLayout :header-title="t('manage_floors_of', { name: building.name })">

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
                    {{ t('room_management') }}
                </a>
            </a-breadcrumb-item>
            <a-breadcrumb-item>
                <a @click="router.visit('/educational/room-management/buildings')" style="cursor: pointer;">
                    {{ t('buildings') }}
                </a>
            </a-breadcrumb-item>
            <a-breadcrumb-item>{{ building.name }}</a-breadcrumb-item>
            <a-breadcrumb-item>{{ t('floors') }}</a-breadcrumb-item>
        </a-breadcrumb>

        <!-- Page Header -->
        <a-page-header style="padding: 0 0 16px 0; border-bottom: 1px solid #f0f0f0;" class="mb-4">
            <template #title>
                <span class="font-moul" style="font-size: 20px; color: #1e3a8a;">{{ t('floor_list') }}</span>
            </template>
            <template #subTitle>
                <span style="color: #64748b;">
                    {{ t('building') }}៖ <strong>{{ building.name }}</strong> | {{ t('id') }}៖ #{{ building.id }}
                </span>
            </template>
            <template #extra>
                <a-space>
                    <a-button @click="() => router.visit('/educational/room-management/buildings')">
                        <template #icon><ArrowLeftOutlined /></template>
                        {{ t('back') }}
                    </a-button>
                    <a-button type="primary" @click="openCreate">
                        <template #icon><PlusOutlined /></template>
                        {{ t('add_floor') }}
                    </a-button>
                </a-space>
            </template>
        </a-page-header>

   
        <!-- Floors Table -->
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
        <a-tooltip :title="t('manage_rooms')" color="blue">
            <a-button 
                type="primary" 
                size="small" 
                @click="viewRooms(record.id)"
                class="flex items-center justify-center"
            >
                <template #icon><AppstoreOutlined /></template>
                <span class="ml-1 text-[11px] hidden sm:inline">{{ t('manage_rooms_btn') }}</span>
            </a-button>
        </a-tooltip>

        <a-tooltip :title="t('edit')" color="orange">
            <a-button 
                size="small" 
                @click="openEdit(record)"
                class="flex items-center justify-center border-orange-400 text-orange-500 hover:text-orange-600 hover:border-orange-600"
            >
                <template #icon><EditOutlined /></template>
            </a-button>
        </a-tooltip>

        <a-popconfirm
            :title="t('msg_confirm_delete_floor')"
            :ok-text="t('delete')"
            ok-type="danger"
            :cancel-text="t('cancel')"
            @confirm="destroy(record.id)"
        >
            <a-tooltip :title="t('delete')" color="red">
                <a-button type="primary" danger size="small" class="flex items-center justify-center">
                    <template #icon><DeleteOutlined /></template>
                </a-button>
            </a-tooltip>
        </a-popconfirm>
    </a-space>
</template>
                </template>

                <template #emptyText>
                    <a-empty :description="t('no_floors_yet')">
                        <template #image>
                            <BuildOutlined style="font-size: 64px; color: #cbd5e1;" />
                        </template>
                        <a-button type="primary" @click="openCreate">
                            <template #icon><PlusOutlined /></template>
                            {{ t('create_first_floor') }}
                        </a-button>
                    </a-empty>
                </template>
            </a-table>

        <!-- Create / Edit Modal -->
        <a-modal
            v-model:open="modalOpen"
            :title="isEdit ? t('edit_floor') : t('add_floor')"
            :ok-text="t('save')"
            :cancel-text="t('cancel')"
            :confirm-loading="form.processing"
            @ok="submit"
        >
            <a-form layout="vertical" class="mt-3">
                <a-row :gutter="16">
                    <a-col :span="16">
                        <a-form-item :label="t('floor_name_label')" required>
                            <a-input
                                v-model:value="form.name"
                                :placeholder="t('ph_floor_name')"
                                allow-clear
                            />
                        </a-form-item>
                    </a-col>
                    <a-col :span="8">
                        <a-form-item :label="t('floor_number_label')" required>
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
                        <a-form-item :label="t('grid_width_label')" required>
                            <a-input-number
                                v-model:value="form.width"
                                :min="2"
                                :max="50"
                                style="width: 100%;"
                            />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item :label="t('grid_height_label')" required>
                            <a-input-number
                                v-model:value="form.height"
                                :min="2"
                                :max="50"
                                style="width: 100%;"
                            />
                        </a-form-item>
                    </a-col>
                </a-row>

                <a-form-item :label="t('description')">
                    <a-textarea
                        v-model:value="form.description"
                        :rows="3"
                        :placeholder="t('ph_floor_desc')"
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
import { useI18n } from 'vue-i18n'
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

const { t } = useI18n()

// Sorted: highest floor number first
const sortedFloors = computed(() => [...props.floors].sort((a, b) => b.floor_number - a.floor_number))

const totalRooms = computed(() => props.floors.reduce((acc, f) => acc + (f.rooms_count || 0), 0))
const maxGrid    = computed(() => {
    if (!props.floors.length) return '—'
    const f = props.floors.reduce((max, cur) => (cur.width * cur.height > max.width * max.height ? cur : max), props.floors[0])
    return `${f.width} × ${f.height}`
})

// Table columns
const columns = computed(() => [
    {
        title: t('floor_name_label'),
        key: 'name',
        dataIndex: 'name',
        sorter: (a, b) => a.name.localeCompare(b.name),
    },
    {
        title: t('floor_number_label'),
        key: 'floor_number',
        dataIndex: 'floor_number',
        sorter: (a, b) => a.floor_number - b.floor_number,
        defaultSortOrder: 'descend',
    },
    {
        title: t('grid') + ' (Grid)',
        key: 'grid',
    },
    {
        title: t('rooms_desc'),
        key: 'rooms_count',
        dataIndex: 'rooms_count',
        sorter: (a, b) => (a.rooms_count || 0) - (b.rooms_count || 0),
    },
    {
        title: t('description'),
        key: 'description',
        dataIndex: 'description',
    },
    {
        title: t('actions'),
        key: 'actions',
        align: 'center',
    },
])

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
                message.success(t('msg_floor_updated'))
            }
        })
    } else {
        form.post(`/educational/room-management/floors`, {
            onSuccess: () => {
                modalOpen.value = false
                message.success(t('msg_floor_added'))
            }
        })
    }
}

const destroy = (id) => {
    router.delete(`/educational/room-management/floors/${id}`, {
        onSuccess: () => message.success(t('msg_floor_deleted'))
    })
}

const viewRooms = (floorId) => {
    router.visit(`/educational/room-management/floors/${floorId}/rooms`)
}
</script>
