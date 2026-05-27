<template>
    <AuthenticatedLayout :header-title="t('degree_levels')">
        <Programs />
        <PageHeader 
            :title="t('degree_levels')"
            :subTitle="trashedFilter ? t('trash') : t('all_academic_degree_levels')"
        >
            <template #breadcrumb>
                <a-breadcrumb>
                    <a-breadcrumb-item>
                        <Link :href="route('faculties.index')">{{ t('faculties') }}</Link>
                    </a-breadcrumb-item>
                    <a-breadcrumb-item>{{ t('degree_levels') }}</a-breadcrumb-item>
                </a-breadcrumb>
            </template>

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
                    
                    <a-button @click="isDisplayModal = true">
                        <template #icon><ControlOutlined /></template>
                    </a-button>

                    <BtnActivity v-if="hasPermission('system.activitylogs.view')" @click="activityVisible = true" />
                </a-space>
            </template>
        </PageHeader>

        <!-- Table -->
        <a-table 
            :dataSource="levels" 
            :columns="columns" 
            rowKey="id" 
            bordered 
            :row-selection="rowSelection"
            @change="handleTableChange"
        >
            <template #headerCell="{ column }">
                <span v-if="column.key === 'name' && filters.search" style="color: #1890ff">{{ t('name') }}</span>
            </template>

            <template #customFilterDropdown="{ setSelectedKeys, selectedKeys, confirm, clearFilters, column }">
                <div style="padding: 8px">
                    <a-input
                        ref="searchInput"
                        :placeholder="`Search ${column.title}`"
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

            <template #customFilterIcon="{ filtered }">
                <search-outlined :style="{ color: filtered ? '#108ee9' : undefined }" />
            </template>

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

                <template v-if="column.key === 'duration_years'">
                    {{ record.duration_years ?? '-' }}
                </template>

                <template v-if="column.key === 'actions'">
                    <a-space v-if="hasPermission(['academic.structures.edit', 'academic.structures.delete'])">
                        <BtnEdit @click="editLevel(record)" v-if="hasPermission('academic.structures.edit')" />
                        <BtnDelete @click="destroy(record.id)" v-if="hasPermission('academic.structures.delete')" />
                    </a-space>
                </template>
            </template>
        </a-table>

        <!-- Add / Edit Modal -->
        <a-modal v-model:open="isModalVisible" :title="form.id ? t('edit_degree_level') : t('add_degree_level')" @ok="submitForm"
            :confirmLoading="form.processing" :okText="t('save')">
            <a-form layout="vertical">
                <a-form-item :label="t('name')" required :validate-status="form.errors.name ? 'error' : ''" :help="form.errors.name">
                    <a-input v-model:value="form.name" :placeholder="t('ph_degree_level_name')" />
                </a-form-item>

                <a-form-item :label="t('duration_years')" :validate-status="form.errors.duration_years ? 'error' : ''"
                    :help="form.errors.duration_years">
                    <a-input-number v-model:value="form.duration_years" :min="1" :max="10" class="w-full" />
                </a-form-item>
            </a-form>
        </a-modal>

        <!-- Activity Log Drawer -->
        <a-drawer
            v-model:open="activityVisible"
            :title="t('activity_log')"
            placement="right"
            :width="750"
        >
            <Deferred data="activities">
                <template #fallback>
                    <a-skeleton active :paragraph="{ rows: 4 }" />
                </template>
                <ActivityTimeline :activities="activities" />
            </Deferred>
        </a-drawer>

        <!-- ── MODAL: Display Settings ── -->
        <a-modal
            :title="t('settings')"
            v-model:open="isDisplayModal"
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
    </AuthenticatedLayout>
</template>

<script setup>
    import { ref, computed } from 'vue'
    import { router, useForm, Link } from '@inertiajs/vue3'
    import { message, Modal } from 'ant-design-vue'
    import { usePermission } from '@/Pages/Permissions/usePermission'
    import Programs from '@/Pages/Educational/components/programs.vue'
    import PdfExporter from '@/Pages/components/PdfExporter.vue'
    import { useI18n } from 'vue-i18n'
    import { SearchOutlined, ControlOutlined, DeleteOutlined } from '@ant-design/icons-vue'

    const { hasPermission } = usePermission()
    const { t } = useI18n()

    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import PageHeader from '@/Pages/components/PageHeader.vue'

    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue'
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'
    import BtnActivity from '@/Pages/components/buttons/BtnActivity.vue'
    import { Deferred } from '@inertiajs/vue3'
    import ActivityTimeline from '@/Pages/components/ActivityTimeline.vue'

    const props = defineProps({
        levels: Array,
        filters: Object,
        activities: { type: Array, default: () => [] }
    })

    const searchInput = ref(null)
    const isModalVisible = ref(false)
    const isDisplayModal  = ref(false)
    const activityVisible = ref(false)
    const trashedFilter   = ref(props.filters?.trashed === 'true')

    const handleTrashToggle = (checked) => {
        router.get(route('degree-levels.index'), {
            ...props.filters,
            trashed: checked
        }, {
            preserveState: true,
            preserveScroll: true
        })
    }

    const columns = computed(() => [
        {
            title: '#',
            key: 'index',
            width: 80,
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
            title: t('duration_years'),
            dataIndex: 'duration_years',
            key: 'duration_years',
            sorter: true,
            sortOrder: props.filters?.sort_field === 'duration_years' ? props.filters.sort_order : null,
        },
        ...(hasPermission(['academic.structures.edit', 'academic.structures.delete']) ? [{
            title: t('actions'),
            key: 'actions',
            width: 140,
        }] : []),
    ])

    const exportPdfUrl = computed(() => {
        const params = new URLSearchParams();
        if (props.filters?.search) params.append('search', props.filters.search);
        if (props.filters?.sort_field) params.append('sort_field', props.filters.sort_field);
        if (props.filters?.sort_order) params.append('sort_order', props.filters.sort_order);
        return `/educational/degree-levels-export-pdf?${params.toString()}`;
    });

    const form = useForm({
        id: null,
        name: '',
        duration_years: null,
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
        router.post(route('degree-levels.batch-destroy'), {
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
        form.reset()
        form.clearErrors()
        isModalVisible.value = true
    }

    const editLevel = (record) => {
        form.clearErrors()
        form.id = record.id
        form.name = record.name
        form.duration_years = record.duration_years
        isModalVisible.value = true
    }

    const closeModal = () => {
        isModalVisible.value = false
        form.reset()
    }

    const handleSearch = (selectedKeys, confirm, dataIndex) => {
        confirm();
        router.get(
            route('degree-levels.index'),
            {
                ...props.filters,
                search: selectedKeys[0],
            },
            { preserveState: true, preserveScroll: true }
        );
    };

    const handleReset = (clearFilters, confirm) => {
        clearFilters();
        confirm();
        router.get(
            route('degree-levels.index'),
            {
                ...props.filters,
                search: null,
            },
            { preserveState: true, preserveScroll: true }
        );
    };

    const handleTableChange = (pagination, tableFilters, sorter) => {
        router.get(
            route('degree-levels.index'),
            {
                ...props.filters,
                sort_field: sorter.field,
                sort_order: sorter.order,
            },
            { preserveState: true, preserveScroll: true }
        );
    };

    const submitForm = () => {
        if (form.id) {
            form.put(`/degree-levels/${form.id}`, {
                onSuccess: () => {
                    message.success(t('msg_degree_level_updated'))
                    closeModal()
                },
                onError: (err) => {
                    console.error('Update Error:', err)
                    message.error(t('msg_op_failed'))
                }
            })
        } else {
            form.post('/degree-levels', {
                onSuccess: () => {
                    message.success(t('msg_degree_level_added'))
                    closeModal()
                },
                onError: (err) => {
                    console.error('Create Error:', err)
                    message.error(t('msg_op_failed'))
                }
            })
        }
    }

    const destroy = (id) => {
        Modal.confirm({
            title: t('delete_degree_level_msg'),
            okType: 'danger',
            onOk() {
                router.delete(`/degree-levels/${id}`, {
                    onSuccess: () => {
                        message.success(t('msg_degree_level_deleted'))
                    },
                    onError: (err) => {
                        console.error('Delete Error:', err)
                        message.error(t('msg_op_failed'))
                    }
                })
            }
        })
    }
</script>






