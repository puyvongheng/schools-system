
<template>
    <AuthenticatedLayout :header-title="t('faculties')">
        <Programs />
        <PageHeader 
            :title="t('faculties')" 
            :subTitle="trashedFilter ? t('trash') : ''"  >
            <template #extra>
                <a-space>
                    <a-popconfirm
                        v-if="selectedRowKeys.length > 0 && hasPermission('academic.structures.delete')"
                        :title="t('delete_multiple_confirm')"
                        @confirm="deleteMultiple"
                    >
                        <a-button type="primary" danger>
                            <template #icon><DeleteOutlined /></template>
                            {{ t('delete_selected') }} ({{ selectedRowKeys.length }})
                        </a-button>
                    </a-popconfirm>

                    <BtnCreate @click="openModal" v-if="hasPermission('academic.structures.create')" />
                    
                    <!-- <a-button @click="isDisplayModal = true">
                        <template #icon><ControlOutlined /></template>
                    </a-button> -->

                    <BtnActivity v-if="hasPermission('system.activitylogs.view')" @click="activityDrawer = true" />
                </a-space>
            </template>
        </PageHeader>
        <!-- Table -->
       <a-table 
            :dataSource="faculties.data" 
            :columns="columns" 
            rowKey="id" 
            :pagination="false" 
            :row-selection="rowSelection"
            @change="handleTableChange"
        >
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

                <template v-if="column.key === 'expiry'">
                    <a-tag color="orange">
                        {{ 30 - dayjs().diff(dayjs(record.deleted_at), 'day') }} {{ t('days_left') }}
                    </a-tag>
                </template>

                <template v-if="column.key === 'actions'">
                    <a-space v-if="hasPermission(['academic.structures.edit', 'academic.structures.delete'])">
                        <template v-if="record.deleted_at">
                            <a-tooltip :title="t('restore')" v-if="hasPermission('academic.structures.delete')">
                                <a-button type="primary" size="small" @click="restore(record.id)" :loading="restoreLoadingId === record.id">
                                    <template #icon><UndoOutlined /></template>
                                </a-button>
                            </a-tooltip>
                            <a-popconfirm
                                v-if="hasPermission('academic.structures.delete')"
                                :title="t('delete_permanent_msg')"
                                @confirm="destroy(record.id)"
                            >
                                <BtnDelete />
                            </a-popconfirm>
                        </template>
                        <template v-else>
                            <BtnEdit @click="editFaculty(record)" v-if="hasPermission('academic.structures.edit')" />
                            <BtnDelete @click="destroy(record.id)" v-if="hasPermission('academic.structures.delete')" />
                        </template>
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

        <!-- ── MODAL: Display Settings ── -->
        <a-modal
            :title="t('settings')"
            v-model:visible="isDisplayModal"
            :footer="null"
        >
            <a-space direction="vertical" :size="16" style="width: 100%">
                <PdfExporter :pdfUrl="exportPdfUrl">
                    <template #button-label><span>{{ $t('pdf') }}</span></template>
                </PdfExporter>

                <a-switch
                    v-model:checked="trashedFilter"
                    :checked-children="t('trash')"
                    :un-checked-children="t('no_trash')"
                    @change="handleTrashToggle"
                />
            </a-space>
        </a-modal>
        <!-- ── DRAWER: Activity Log ── -->
        <a-drawer
            :title="t('faculties_activity_log_title')"
            placement="right" width="min(100vw, 900px)"   v-model:visible="activityDrawer"  >
            <Deferred data="activities">
                <template #fallback>
                    <a-skeleton active :paragraph="{ rows: 4 }" />
                </template>
                <ActivityTimeline :activities="activities" :empty-text="t('no_activity')" />
            </Deferred>
        </a-drawer>
    </AuthenticatedLayout>
</template>

<script setup>
    import Programs from '@/Pages/Educational/components/programs.vue'
    import PdfExporter from '@/Pages/components/PdfExporter.vue'
    import { reactive, ref } from 'vue'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import { router } from '@inertiajs/vue3'
import { message, Modal } from 'ant-design-vue'
    import { useI18n } from 'vue-i18n'
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue'
    import { Deferred } from '@inertiajs/vue3'
    import ActivityTimeline from '@/Pages/components/ActivityTimeline.vue'
    import { usePermission } from '@/Pages/Permissions/usePermission'

    const { hasPermission } = usePermission()
    import {
        SearchOutlined,
        ControlOutlined,
        UndoOutlined,
        DeleteOutlined,
    } from '@ant-design/icons-vue'
    import { computed } from 'vue'

    const props = defineProps({
        faculties: Object,
        filters: Object,
        activities: { type: Array, default: () => [] }

    })

    const { t } = useI18n()
    const searchInput = ref(null)

    const exportPdfUrl = computed(() => {
        const params = new URLSearchParams();
        if (props.filters?.search) params.append('search', props.filters.search);
        if (props.filters?.sort_field) params.append('sort_field', props.filters.sort_field);
        if (props.filters?.sort_order) params.append('sort_order', props.filters.sort_order);
        return `/educational/faculties-export-pdf?${params.toString()}`;
    });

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
        ...(trashedFilter.value ? [{
            title: t('expires_in'),
            key: 'expiry',
        }] : []),
        ...(hasPermission(['academic.structures.edit', 'academic.structures.delete']) ? [{
            title: t('actions'),
            key: 'actions',
        }] : []),
    ])



    const isModalVisible = ref(false)
    const isDisplayModal  = ref(false)
    const activityDrawer  = ref(false)
    const restoreLoadingId= ref(null)
    const trashedFilter   = ref(props.filters?.trashed === 'true')
    const loading = ref(false)
    const errors = reactive({})

    const handleTrashToggle = (checked) => {
        router.get(route('faculties.index'), {
            ...props.filters,
            trashed: checked
        }, {
            preserveState: true,
            preserveScroll: true
        })
    }

    const form = reactive({
        id: null,
        name: '',
    })

    // -------------------- Multi-Selection Logic --------------------
    const selectedRowKeys = ref([])
    const rowSelection = computed(() => ({
        selectedRowKeys: selectedRowKeys.value,
        onChange: (keys) => {
            selectedRowKeys.value = keys
        },
    }))

    const deleteMultiple = () => {
        router.post(route('faculties.batch-destroy'), {
            ids: selectedRowKeys.value
        }, {
            onSuccess: () => {
                message.success(t('msg_multi_deleted'))
                selectedRowKeys.value = []
            },
            onError: () => message.error(t('msg_op_failed'))
        })
    }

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

    const restore = (id) => {
        restoreLoadingId.value = id
        router.post(`/faculties/${id}/restore`, {}, {
            onSuccess: () => message.success(t('msg_restore_success')),
            onError:   () => message.error(t('msg_restore_failed')),
            onFinish:  () => restoreLoadingId.value = null
        })
    }
    
    import dayjs from 'dayjs'
</script>







