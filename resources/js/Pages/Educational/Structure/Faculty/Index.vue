
<template>
    <AuthenticatedLayout :header-title="t('faculties')">
        <Programs />
        <PageHeader 
            :title="t('faculties')" 
            :sub-title="t('faculties')"  >
            <template #extra>
                <BtnCreate @click="openModal" v-if="hasPermission('create_structure')" />
                <BtnActivity @click="activityDrawer = true" v-if="hasPermission('view_activitylog')" />
            </template>
        </PageHeader>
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
                    <a-space v-if="hasPermission(['edit_structure', 'delete_structure'])">
                        <BtnEdit @click="editFaculty(record)" v-if="hasPermission('edit_structure')" />
                        <BtnDelete @click="destroy(record.id)" v-if="hasPermission('delete_structure')" />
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
            placement="right" width="min(100vw, 900px)"   v-model:visible="activityDrawer"  >
            <ActivityTimeline :activities="activities" :empty-text="t('no_activity')" />
        </a-drawer>
    </AuthenticatedLayout>
</template>

<script setup>
    import Programs from '@/Pages/Educational/components/programs.vue'
    import { reactive, ref } from 'vue'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import { router } from '@inertiajs/vue3'
import { message, Modal } from 'ant-design-vue'
    import { useI18n } from 'vue-i18n'
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue'
    import ActivityTimeline from '@/Pages/components/ActivityTimeline.vue'
    import { usePermission } from '@/Pages/Permissions/usePermission'

    const { hasPermission } = usePermission()
    import {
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
        ...(hasPermission(['edit_structure', 'delete_structure']) ? [{
            title: t('actions'),
            key: 'actions',
        }] : []),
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

