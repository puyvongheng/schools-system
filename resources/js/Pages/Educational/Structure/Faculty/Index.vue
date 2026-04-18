<style scoped>
.activity-tag-created  { background: #f6ffed; color: #52c41a; border-color: #b7eb8f; }
.activity-tag-updated  { background: #e6f4ff; color: #1677ff; border-color: #91caff; }
.activity-tag-deleted  { background: #fff2f0; color: #ff4d4f; border-color: #ffccc7; }
.activity-tag-restored { background: #fff7e6; color: #fa8c16; border-color: #ffd591; }
.activity-tag-default  { background: #f5f5f5; color: #595959; border-color: #d9d9d9; }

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

<template>
    <AuthenticatedLayout :header-title="t('faculties')">
        <Programs />
        <Head :title="t('faculties')" />

  
<a-page-header
    :title="t('faculties')"
    :sub-title="t('faculties')"
    class="responsive-header"
    style="padding: 0 0 24px 0;"
>
    <template #extra>
        <a-space wrap>
            <BtnCreate @click="openModal" />
            
            <!-- Activity Log button -->
            <a-tooltip :title="t('activity_log')">
                <a-button type="default" @click="activityDrawer = true">
                    <template #icon><HistoryOutlined /></template>
                    {{ t('activity') }}
                </a-button>
            </a-tooltip>
        </a-space>
    </template>
</a-page-header>




        <!-- Table -->
       <a-table :dataSource="faculties.data" :columns="columns" rowKey="id" :pagination="false" @change="handleTableChange">
            <!-- Header Cell -->
            <template #headerCell="{ column }">
                <span v-if="column.key === 'name' && filters.search" style="color: #1890ff">{{ t('name') }}</span>
            </template>

            <!-- Custom Filter Dropdown -->
            <template #customFilterDropdown="{ setSelectedKeys, selectedKeys, confirm, clearFilters, column }">
                <div style="padding: 8px">
                    <a-input
                        ref="searchInput"
                        :placeholder="`Search ${column.dataIndex}`"
                        :value="selectedKeys[0]"
                        style="width: 188px; margin-bottom: 8px; display: block"
                        @change="e => setSelectedKeys(e.target.value ? [e.target.value] : [])"
                        @pressEnter="handleSearch(selectedKeys, confirm, column.dataIndex)"
                    />
                    <a-button
                        type="primary"
                        size="small"
                        style="width: 90px; margin-right: 8px"
                        @click="handleSearch(selectedKeys, confirm, column.dataIndex)"
                    >
                        <template #icon><SearchOutlined /></template>
                        Search
                    </a-button>
                    <a-button size="small" style="width: 90px" @click="handleReset(clearFilters, confirm)">
                        Reset
                    </a-button>
                </div>
            </template>

            <!-- Custom Filter Icon -->
            <template #customFilterIcon="{ filtered }">
                <search-outlined :style="{ color: filtered ? '#108ee9' : undefined }" />
            </template>

            <!-- Body Cell -->
            <template #bodyCell="{ text, record, column, index }">
                <template v-if="column.key === 'index'">
                    {{ index + 1 }}
                </template>

                <template v-if="column.key === 'name'">
                    <span v-if="filters.search">
                        <template
                            v-for="(fragment, i) in text
                                .toString()
                                .split(new RegExp(`(?<=${filters.search})|(?=${filters.search})`, 'i'))"
                        >
                            <mark
                                v-if="fragment.toLowerCase() === filters.search.toLowerCase()"
                                :key="i"
                                style="background-color: #ffc069; padding: 0px"
                            >
                                {{ fragment }}
                            </mark>
                            <template v-else>{{ fragment }}</template>
                        </template>
                    </span>
                    <template v-else>{{ text }}</template>
                </template>

                <template v-if="column.key === 'actions'">
                    <a-space>
                        <BtnEdit @click="editFaculty(record)" />
                        <BtnDelete @click="destroy(record.id)" />
                    </a-space>
                </template>
            </template>
        </a-table>

            <!-- Add/Edit Modal -->
            <a-modal :title="form.id ? t('edit_faculty') : t('add_faculty')" :visible="isModalVisible" @ok="submitForm"
                @cancel="closeModal" :confirmLoading="loading" :okText="t('save')">
                <a-form layout="vertical">
                    <a-form-item :label="t('name')" required :validate-status="errors.name ? 'error' : ''"
                        :help="errors.name">
                        <a-input v-model:value="form.name" :placeholder="t('ph_faculty_name')" />
                    </a-form-item>
                </a-form>
            </a-modal>

        <!-- ── DRAWER: Activity Log ── -->
        <a-drawer
            :title="t('faculties_activity_log_title')"
            placement="right"
 width="min(100vw, 900px)"            v-model:visible="activityDrawer"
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
                            <!-- Event badge -->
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

    import Programs from '@/Pages/Educational/components/programs.vue'

    
    import { reactive, ref } from 'vue'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import { Head, router } from '@inertiajs/vue3'
    import { message, Modal } from 'ant-design-vue'
    import { useI18n } from 'vue-i18n'
    import {
        HistoryOutlined,
        PlusCircleOutlined,
        EditOutlined,
        DeleteOutlined,
        RollbackOutlined,
        SwapOutlined,
        SearchOutlined,
    } from '@ant-design/icons-vue'
    import { computed } from 'vue'

    const props = defineProps({
        faculties: Object,
        filters: Object,
        activities: { type: Array, default: () => [] }

    })

    const { t } = useI18n()
    const searchInput = ref(null)

    const columns = computed(() => [
        {
            title: '#',
            key: 'index',
        },
        {
            title: t('name'),
            dataIndex: 'name',
            key: 'name',
            sorter: true,
            sortOrder: props.filters?.sort_field === 'name' ? props.filters.sort_order : null,
            customFilterDropdown: true,
        },
        {
            title: t('actions'),
            
            key: 'actions',
        },
    ])



    const isModalVisible = ref(false)
    const activityDrawer  = ref(false)
    const loading = ref(false)
    const errors = reactive({})

    const form = reactive({
        id: null,
        name: '',
    })

    const openModal = () => {
        resetForm()
        isModalVisible.value = true
    }

    const editFaculty = (record) => {
        form.id = record.id
        form.name = record.name
        isModalVisible.value = true
    }

    const closeModal = () => {
        isModalVisible.value = false
        resetForm()
    }

    const resetForm = () => {
        form.id = null
        form.name = ''
        Object.keys(errors).forEach(k => (errors[k] = ''))
    }

    // ── Activity Log helpers ───────────────────────────────────
    const timelineColor = (event) => {
        const map = { created: 'green', updated: 'blue', deleted: 'red', restored: 'orange' }
        return map[event] ?? 'gray'
    }

    const eventIcon = (event) => {
        const map = {
            created:  PlusCircleOutlined,
            updated:  EditOutlined,
            deleted:  DeleteOutlined,
            restored: RollbackOutlined,
        }
        return map[event] ?? SwapOutlined
    }

    const eventTagClass = (event) => {
        const map = {
            created:  'activity-tag-created',
            updated:  'activity-tag-updated',
            deleted:  'activity-tag-deleted',
            restored: 'activity-tag-restored',
        }
        return map[event] ?? 'activity-tag-default'
    }

    const handleSearch = (selectedKeys, confirm, dataIndex) => {
        confirm();
        router.get(
            route('faculties.index'),
            {
                ...props.filters,
                search: selectedKeys[0],
            },
            {
                preserveState: true,
                preserveScroll: true,
            }
        );
    };

    const handleReset = (clearFilters, confirm) => {
        clearFilters();
        confirm();
        router.get(
            route('faculties.index'),
            {
                ...props.filters,
                search: null,
            },
            {
                preserveState: true,
                preserveScroll: true,
            }
        );
    };

    const handleTableChange = (pagination, tableFilters, sorter) => {
        router.get(
            route('faculties.index'),
            {
                ...props.filters,
                sort_field: sorter.field,
                sort_order: sorter.order,
            },
            {
                preserveState: true,
                preserveScroll: true,
            }
        );
    };



    const submitForm = () => {
        loading.value = true
        const payload = {
            name: form.name,
        }

        if (form.id) {
            router.put(`/faculties/${form.id}`, payload, {
                onSuccess: (page) => {
                    message.success(t('msg_faculty_updated'))
                    closeModal()
                },
                onError: (err) => Object.assign(errors, err),
                onFinish: () => (loading.value = false)
            })
        } else {
            router.post('/faculties', payload, {
                onSuccess: (page) => {
                    message.success(t('msg_faculty_added'))
                    closeModal()
                },
                onError: (err) => Object.assign(errors, err),
                onFinish: () => (loading.value = false)
            })
        }
    }

    const destroy = (id) => {
        Modal.confirm({
            title: t('delete_faculty_msg'),
            onOk() {
                router.delete(`/faculties/${id}`, {
                    onSuccess: (page) => {
                        message.success(t('msg_faculty_deleted'))
                    }
                })
            }
        })
    }
</script>

