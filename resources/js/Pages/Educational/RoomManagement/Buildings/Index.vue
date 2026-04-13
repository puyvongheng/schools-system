<template>
    <AuthenticatedLayout :header-title="t('building_room_mgmt')">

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
            <a-breadcrumb-item>{{ t('buildings') }}</a-breadcrumb-item>
        </a-breadcrumb>

        <!-- Page Header -->
        <a-page-header style="padding: 0 0 16px 0; border-bottom: 1px solid #f0f0f0;" class="mb-4">
            <template #title>
                <span class="font-moul" style="font-size: 22px; color: #1e3a8a;">{{ t('building_list') }}</span>
            </template>
            <template #subTitle>
                <span style="color: #64748b;">{{ t('manage_buildings_desc') }}</span>
            </template>
            <template #extra>
                <a-button type="primary" size="large" @click="openCreate">
                    <template #icon><PlusOutlined /></template>
                    {{ t('add_building') }}
                </a-button>
            </template>
        </a-page-header>


        <!-- Buildings Table -->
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
                        <a-tag color="purple">{{ t('n_floors', { count: record.floors_count ?? 0 }) }}</a-tag>
                    </template>

                    <!-- Rooms -->
                    <template v-else-if="column.key === 'rooms_count'">
                        <a-tag color="green">{{ t('n_rooms', { count: record.rooms_count ?? 0 }) }}</a-tag>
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
  <a-row justify="center">
    <a-col :xs="24" :md="0">
      <a-dropdown :trigger="['click']">
        <a-button type="text">
          <template #icon><MoreOutlined /></template>
        </a-button>
        <template #overlay>
          <a-menu>
            <a-menu-item key="view" @click="viewOverview(record.id)">
              <EyeOutlined /> {{ t('view_overview') }}
            </a-menu-item>
            <a-menu-item key="floors" @click="viewFloors(record.id)">
              <ApartmentOutlined /> {{ t('manage_floors') }}
            </a-menu-item>
            <a-menu-item key="edit" @click="openEdit(record)">
              <EditOutlined /> {{ t('edit') }}
            </a-menu-item>
            <a-menu-divider />
            <a-menu-item key="delete" danger>
              <a-popconfirm
                :title="t('msg_confirm_delete_building')"
                :ok-text="t('delete')"
                :cancel-text="t('cancel')"
                @confirm="deleteBuilding(record.id)"
              >
                <div style="color: #ff4d4f;">
                  <DeleteOutlined /> {{ t('delete_building') }}
                </div>
              </a-popconfirm>
            </a-menu-item>
          </a-menu>
        </template>
      </a-dropdown>
    </a-col>

    <a-col :xs="0" :md="24">
      <a-space wrap size="small">
        <a-tooltip :title="t('view_overview')">
          <a-button type="primary" ghost size="small" @click="viewOverview(record.id)">
            <template #icon><EyeOutlined /></template>
          </a-button>
        </a-tooltip>

        <a-tooltip :title="t('manage_floors')">
          <a-button size="small" @click="viewFloors(record.id)">
            <template #icon><ApartmentOutlined /></template>
          </a-button>
        </a-tooltip>

        <a-tooltip :title="t('edit')">
          <a-button size="small" @click="openEdit(record)">
            <template #icon><EditOutlined /></template>
          </a-button>
        </a-tooltip>

        <a-popconfirm
          :title="t('msg_confirm_delete_building')"
          :ok-text="t('delete')"
          ok-type="danger"
          :cancel-text="t('cancel')"
          @confirm="deleteBuilding(record.id)"
        >
          <a-button type="primary" danger size="small">
            <template #icon><DeleteOutlined /></template>
          </a-button>
        </a-popconfirm>
      </a-space>
    </a-col>
  </a-row>
</template>


                </template>

                <!-- Empty State -->
                <template #emptyText>
                    <a-empty :description="t('no_buildings_yet')">
                        <template #image>
                            <BankOutlined style="font-size: 64px; color: #cbd5e1;" />
                        </template>
                        <a-button type="primary" @click="openCreate">
                            <template #icon><PlusOutlined /></template>
                            {{ t('add_building') }}
                        </a-button>
                    </a-empty>
                </template>
            </a-table>

        <!-- Create / Edit Modal -->
        <a-modal
            v-model:open="modalOpen"
            :title="isEdit ? t('edit_building') : t('add_building')"
            :confirm-loading="form.processing"
            :ok-text="t('save')"
            :cancel-text="t('cancel')"
            @ok="submit"
        >
            <a-form layout="vertical" class="mt-3">
                <a-form-item :label="t('building_name_label')" required>
                    <a-input v-model:value="form.name" :placeholder="t('ph_enter_building_name')" allow-clear />
                </a-form-item>

                <a-row :gutter="16">
                    <a-col :span="12">
                        <a-form-item :label="t('floors_label')" required>
                            <a-input-number
                                v-model:value="form.floors"
                                :min="1"
                                :max="50"
                                style="width: 100%;"
                            />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item :label="t('address')">
                            <a-input v-model:value="form.address" :placeholder="t('address')" allow-clear />
                        </a-form-item>
                    </a-col>
                </a-row>

                <a-form-item :label="t('description')">
                    <a-textarea
                        v-model:value="form.description"
                        :rows="3"
                        :placeholder="t('ph_building_desc')"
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

const { t } = useI18n()

const totalFloors = computed(() => props.buildings.reduce((acc, b) => acc + (b.floors_count || 0), 0))
const totalRooms  = computed(() => props.buildings.reduce((acc, b) => acc + (b.rooms_count  || 0), 0))

// Table columns definition
const columns = computed(() => [
    {
        title: t('building_name_label') + ' / ' + t('address'),
        key: 'name',
        dataIndex: 'name',
        sorter: (a, b) => a.name.localeCompare(b.name),
    },
    {
        title: t('floors_label'),
        key: 'floors_count',
        dataIndex: 'floors_count',
        sorter: (a, b) => (a.floors_count || 0) - (b.floors_count || 0),
    },
    {
        title: t('rooms_desc'),
        key: 'rooms_count',
        dataIndex: 'rooms_count',
        align: 'center',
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
                message.success(t('msg_building_updated'))
            }
        })
    } else {
        form.post(route('educational.room-management.buildings.store'), {
            onSuccess: () => {
                modalOpen.value = false
                message.success(t('msg_building_added'))
            }
        })
    }
}

const deleteBuilding = (id) => {
    router.delete(route('educational.room-management.buildings.destroy', id), {
        onSuccess: () => message.success(t('msg_building_deleted'))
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
