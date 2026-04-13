<template>
    <AuthenticatedLayout :header-title="t('room_management') + ': ' + floor.name">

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
            <a-breadcrumb-item>
                <a @click="router.visit(`/educational/room-management/buildings/${floor.building_id}/floors`)" style="cursor: pointer;">
                    {{ floor.building?.name ?? `Building #${floor.building_id}` }}
                </a>
            </a-breadcrumb-item>
            <a-breadcrumb-item>
                <a @click="router.visit(`/educational/room-management/buildings/${floor.building_id}/floors`)" style="cursor: pointer;">
                    {{ t('floors') }}
                </a>
            </a-breadcrumb-item>
            <a-breadcrumb-item>{{ floor.name }}</a-breadcrumb-item>
            <a-breadcrumb-item>{{ t('rooms_desc') }}</a-breadcrumb-item>
        </a-breadcrumb>

        <!-- Page Header -->
        <a-page-header style="padding: 0 0 16px 0; border-bottom: 1px solid #f0f0f0;" class="mb-4">
            <template #title>
                <span class="font-moul" style="font-size: 20px; color: #1e3a8a;">{{ t('room_list') }}</span>
            </template>
            <template #subTitle>
                <span style="color: #64748b;">
                    {{ t('floor_info_display', { name: floor.name, num: floor.floor_number, w: floor.width, h: floor.height }) }}
                </span>
            </template>
            <template #extra>
                <a-space>
                    <a-button @click="router.visit(`/educational/room-management/buildings/${floor.building_id}/floors`)">
                        <template #icon><ArrowLeftOutlined /></template>
                        {{ t('back') }}
                    </a-button>
                    <a-button type="default" @click="activityDrawer = true">
                        <template #icon><HistoryOutlined /></template>
                        {{ t('activity') }}
                    </a-button>
                    <a-button type="primary" @click="openCreate">
                        <template #icon><PlusOutlined /></template>
                        {{ t('add_room') }}
                    </a-button>
                </a-space>
            </template>
        </a-page-header>

    
        <!-- Rooms Table -->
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

                <template v-else-if="column.key === 'actions'">
    <a-space wrap size="small">
        <a-tooltip :title="t('canvas_layout')">
            <a-button 
                type="primary" 
                size="small" 
                @click="openCanvas(record.id)"
                style="background-color: #722ed1; border-color: #722ed1;"
                class="flex items-center justify-center"
            >
                <template #icon><FormatPainterOutlined /></template>
                <span class="ml-1 text-[11px] hidden lg:inline">{{ t('canvas_layout') }}</span>
            </a-button>
        </a-tooltip>

        <BtnEdit @click="openEdit(record)" />

        <a-popconfirm
            :title="t('msg_confirm_delete_room')"
            :ok-text="t('delete')"
            ok-type="danger"
            :cancel-text="t('cancel')"
            @confirm="destroy(record.id)"
        >
            <BtnDelete />
        </a-popconfirm>
    </a-space>
</template>
                </template>

                <!-- Empty State -->
                <template #emptyText>
                    <a-empty :description="t('no_rooms_in_floor')">
                        <template #image>
                            <AppstoreOutlined style="font-size: 64px; color: #cbd5e1;" />
                        </template>
                        <a-button type="primary" @click="openCreate">
                            <template #icon><PlusOutlined /></template>
                            {{ t('add_room') }}
                        </a-button>
                    </a-empty>
                </template>
            </a-table>

        <!-- Create / Edit Modal -->
        <a-modal
            v-model:open="modalOpen"
            :title="isEdit ? t('edit_room') : t('add_room')"
            :ok-text="t('save')"
            :cancel-text="t('cancel')"
            :confirm-loading="form.processing"
            @ok="submit"
        >
            <a-form layout="vertical" class="mt-3">
                <a-form-item :label="t('room_name')" required>
                    <a-input v-model:value="form.name" :placeholder="t('ph_enter_room_name')" allow-clear />
                </a-form-item>

                <a-divider orientation="left" style="font-size: 12px; color: #2563eb; font-weight: 700;">
                    {{ t('coords_label') }}
                </a-divider>
                <a-row :gutter="16">
                    <a-col :span="12">
                        <a-form-item :label="t('x_axis')" required>
                            <a-input-number
                                v-model:value="form.x"
                                :min="0"
                                :max="floor.width - 1"
                                style="width: 100%;"
                            />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item :label="t('y_axis')" required>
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
                    {{ t('dimensions_label') }}
                </a-divider>
                <a-row :gutter="16">
                    <a-col :span="12">
                        <a-form-item :label="t('width_label')" required>
                            <a-input-number
                                v-model:value="form.width"
                                :min="1"
                                :max="floor.width"
                                style="width: 100%;"
                            />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item :label="t('height_label')" required>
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

        <!-- ACTIVITY LOG DRAWER -->
        <a-drawer
            :title="t('activity_log')"
            placement="right"
            width="min(100vw, 600px)"
            v-model:open="activityDrawer"
        >
            <a-empty v-if="!activities || activities.length === 0" :description="t('no_activity')" />

            <a-timeline v-else>
                <a-timeline-item
                    v-for="act in activities"
                    :key="act.id"
                    :color="timelineColor(act.event)"
                >
                    <template #dot>
                        <component :is="eventIcon(act.event)" style="font-size: 14px;" />
                    </template>

                    <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                        <div>
                            <a-tag :class="eventTagClass(act.event)" style="border-radius:4px; margin-bottom:4px; text-transform:capitalize;">
                                {{ act.event || 'action' }}
                            </a-tag>
                            <p style="margin:0; font-size:13px;">{{ act.description }}</p>
                            <p style="margin:2px 0 0; font-size:11px; color:#8c8c8c;">
                                {{ t('by') }} <strong>{{ act.causer_name }}</strong>
                            </p>

                            <!-- Changed properties -->
                            <div v-if="act.properties?.attributes || act.properties?.old" style="margin-top:6px;">
                                <a-descriptions size="small" bordered :column="1" style="font-size:11px;">
                                    <a-descriptions-item
                                        v-for="(val, key) in act.properties?.attributes"
                                        :key="key"
                                        :label="key"
                                    >
                                        <span style="color:#ff4d4f; text-decoration:line-through; margin-right:4px;">
                                            {{ act.properties?.old?.[key] ?? '—' }}
                                        </span>
                                        <span style="color:#52c41a;">{{ val }}</span>
                                    </a-descriptions-item>
                                </a-descriptions>
                            </div>
                        </div>
                        <span style="font-size:11px; color:#8c8c8c; white-space:nowrap; margin-left:8px;">{{ act.created_at }}</span>
                    </div>
                </a-timeline-item>
            </a-timeline>
        </a-drawer>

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
    AppstoreOutlined,
    ExpandOutlined,
    EnvironmentOutlined,
    EditOutlined,
    DeleteOutlined,
    FormatPainterOutlined,
    TableOutlined,
    HistoryOutlined,
    PlusCircleOutlined,
    SwapOutlined,
} from '@ant-design/icons-vue'

import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'

const props = defineProps({
    floor: Object,
    rooms: Array,
    activities: { type: Array, default: () => [] },
})

const { t } = useI18n()

// Table columns
const columns = computed(() => [
    {
        title: t('room_name'),
        key: 'name',
        dataIndex: 'name',
        sorter: (a, b) => a.name.localeCompare(b.name),
    },
    {
        title: t('coords_label'),
        key: 'coords',
    },
    {
        title: t('dimensions_label'),
        key: 'dimensions',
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
const activityDrawer = ref(false)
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
                message.success(t('msg_room_updated'))
            }
        })
    } else {
        form.post(`/educational/room-management/rooms`, {
            onSuccess: () => {
                modalOpen.value = false
                message.success(t('msg_room_added'))
            }
        })
    }
}

const destroy = (id) => {
    router.delete(`/educational/room-management/rooms/${id}`, {
        onSuccess: () => message.success(t('msg_room_deleted'))
    })
}

const openCanvas = (roomId) => {
    router.visit(`/educational/room-management/rooms/${roomId}/canvas`)
}

// ── Activity Log helpers ───────────────────────────────────
const timelineColor = (event) => {
    const map = { created: 'green', updated: 'blue', deleted: 'red' }
    return map[event] ?? 'gray'
}

const eventIcon = (event) => {
    const map = {
        created: PlusCircleOutlined,
        updated: EditOutlined,
        deleted: DeleteOutlined,
    }
    return map[event] ?? SwapOutlined
}

const eventTagClass = (event) => {
    const map = {
        created: 'activity-tag-created',
        updated: 'activity-tag-updated',
        deleted: 'activity-tag-deleted',
    }
    return map[event] ?? 'activity-tag-default'
}
</script>

<style scoped>
.activity-tag-created  { background: #f6ffed; color: #52c41a; border-color: #b7eb8f; }
.activity-tag-updated  { background: #e6f4ff; color: #1677ff; border-color: #91caff; }
.activity-tag-deleted  { background: #fff2f0; color: #ff4d4f; border-color: #ffccc7; }
.activity-tag-default  { background: #f5f5f5; color: #595959; border-color: #d9d9d9; }
</style>
