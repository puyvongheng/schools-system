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
    <AuthenticatedLayout :header-title="t('majors')">
        <Programs />
        <Head :title="t('majors')" />

      <!-- Toolbar -->
 





       

                                             <a-page-header
        class="responsive-header"
        style="padding: 0 0 24px 0;"
      >
        <template #title>
             {{ t('majors') }}
        </template>
        <template #subTitle>
             {{ currentFacultyName ? t('majors_in') + ' ' + currentFacultyName : '' }}
             {{ currentDepartmentName ? ` - ${currentDepartmentName}` : '' }}
             {{ !currentFacultyName && !currentDepartmentName ? t('all_majors') : '' }}
        </template>
        
        <template #breadcrumb>
          <a-breadcrumb>
            <a-breadcrumb-item>
              <Link :href="route('faculties.index')">{{ t('faculties') }}</Link>
            </a-breadcrumb-item>
            <a-breadcrumb-item>
              <Link :href="route('departments.index')">{{ t('departments') }}</Link>
            </a-breadcrumb-item>
            <a-breadcrumb-item v-if="currentDepartmentName">
              {{ currentDepartmentName }}
            </a-breadcrumb-item>
            <a-breadcrumb-item>{{ t('majors') }}</a-breadcrumb-item>
          </a-breadcrumb>
        </template>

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

        <!-- External Filter Form removed as requested -->


                 







        <!-- Table -->
       <a-table :data-source="majors.data" :columns="columns" row-key="id" bordered :pagination="false" @change="handleTableChange">
            <template #headerCell="{ column }">
                <span v-if="(column.key === 'name' || column.key === 'code') && filters.search" style="color: #1890ff">
                    {{ column.title }}
                </span>
            </template>

            <template #customFilterDropdown="{ setSelectedKeys, selectedKeys, confirm, clearFilters, column }">
                <div style="padding: 8px">
                    <!-- Name & Code Search -->
                    <template v-if="column.key === 'name' || column.key === 'code'">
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
                    </template>

                    <!-- Faculty Filter (Custom Dropdown) -->
                    <template v-if="column.key === 'faculty_name'">
                        <a-select
                            :value="selectedKeys[0]"
                            :placeholder="t('filter_faculty')"
                            allow-clear
                            style="width: 200px; margin-bottom: 8px; display: block"
                            @change="val => setSelectedKeys(val ? [val] : [])"
                        >
                            <a-select-option v-for="f in faculties" :key="f.id" :value="f.id">
                                {{ f.name }}
                            </a-select-option>
                        </a-select>
                        <a-button
                            type="primary"
                            size="small"
                            style="width: 90px; margin-right: 8px"
                            @click="handleFacultyChangeCustom(selectedKeys, confirm)"
                        >
                            OK
                        </a-button>
                        <a-button size="small" style="width: 90px" @click="handleResetFaculty(clearFilters, confirm)">
                            {{ t('show_all') }}
                        </a-button>
                    </template>

                    <!-- Department Filter (Custom Dropdown) -->
                    <template v-if="column.key === 'department_id'">
                        <a-select
                            :value="selectedKeys[0]"
                            :placeholder="t('filter_department')"
                            allow-clear
                            style="width: 200px; margin-bottom: 8px; display: block"
                            @change="val => setSelectedKeys(val ? [val] : [])"
                        >
                            <a-select-option v-for="dep in filteredDepartments" :key="dep.id" :value="dep.id">
                                {{ dep.name }}
                            </a-select-option>
                        </a-select>
                        <a-button
                            type="primary"
                            size="small"
                            style="width: 90px; margin-right: 8px"
                            @click="confirm()"
                        >
                            OK
                        </a-button>
                        <a-button size="small" style="width: 90px" @click="handleResetDepartment(clearFilters, confirm)">
                            {{ t('show_all') }}
                        </a-button>
                    </template>
                </div>
            </template>

            <template #customFilterIcon="{ filtered, column }">
                <search-outlined v-if="column.key === 'name' || column.key === 'code'" :style="{ color: filtered ? '#108ee9' : undefined }" />
                <filter-outlined v-else :style="{ color: filtered ? '#108ee9' : undefined }" />
            </template>

            <template #bodyCell="{ text, record, column, index }">
                <template v-if="column.key === 'index'">
                    {{ (majors.current_page - 1) * majors.per_page + index + 1 }}
                </template>

                <template v-if="column.key === 'name' || column.key === 'code'">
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

                <template v-if="column.key === 'faculty_name'">
                    {{ record.department?.faculty?.name || '-' }}
                </template>

                <template v-if="column.key === 'department_id'">
                    {{ record.department?.name || '-' }}
                </template>

                <template v-if="column.key === 'actions'">
                    <a-space>
                        <BtnEdit @click="editMajor(record)" />
                        <BtnDelete @click="destroy(record.id)" />
                    </a-space>
                </template>
            </template>
        </a-table>

      <!-- Pagination -->
        <div class="flex justify-end mt-4" v-if="majors.links.length > 3">
            <a-pagination v-model:current="majors.current_page" :total="majors.total" :pageSize="majors.per_page"
                show-less-items @change="handlePageChange" />
        </div>

        <!-- Modal -->
        <a-modal :title="form.id ? t('edit_major') : t('add_major')" :open="isModalVisible" @ok="submitForm"
            @cancel="closeModal" :confirmLoading="form.processing" :okText="t('save')">
            <a-form layout="vertical">
               <a-form-item :label="t('name')" required :validate-status="form.errors.name ? 'error' : ''" :help="form.errors.name">
                    <a-input v-model:value="form.name" :placeholder="t('ph_major_name')" />
                </a-form-item>

              <a-form-item :label="t('department')" required :validate-status="form.errors.department_id ? 'error' : ''" :help="form.errors.department_id">
                    <a-select v-model:value="form.department_id" :placeholder="t('ph_select_department')" show-search
                        :filter-option="(input, option) => option.label.toLowerCase().indexOf(input.toLowerCase()) >= 0">
                        <a-select-option v-for="dep in departments" :key="dep.id" :value="dep.id" :label="dep.name">
                            {{ dep.name }}
                        </a-select-option>
                    </a-select>
                </a-form-item>
           </a-form>
        </a-modal>

        <!-- ── DRAWER: Activity Log ── -->
        <a-drawer
            :title="t('majors_activity_log_title')"
            placement="right"
            :width="480"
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
    import { ref, computed } from 'vue'
    import { router, useForm, Link, Head } from '@inertiajs/vue3'
    import { Modal, message } from 'ant-design-vue'
    import { useI18n } from 'vue-i18n'
    import {
        HistoryOutlined,
        PlusCircleOutlined,
        EditOutlined,
        DeleteOutlined,
        RollbackOutlined,
        SwapOutlined,
        SearchOutlined,
        FilterOutlined,
    } from '@ant-design/icons-vue'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue'
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'

    const props = defineProps({
        majors: Object,       // paginator
        departments: Array,
        faculties: Array,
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
            title: t('code'),
            dataIndex: 'code',
            key: 'code',
            sorter: true,
            sortOrder: props.filters?.sort_field === 'code' ? props.filters.sort_order : null,
            customFilterDropdown: true,
        },
        {
            title: t('faculty'),
            key: 'faculty_name',
            customFilterDropdown: true,
            filteredValue: props.filters?.faculty_id ? [parseInt(props.filters.faculty_id)] : [],
        },
        {
            title: t('department'),
            dataIndex: 'department_id',
            key: 'department_id',
            customFilterDropdown: true,
            filteredValue: props.filters?.department_id ? [parseInt(props.filters.department_id)] : [],
        },
        {
            title: t('actions'),
            key: 'actions',
        },
    ])

    // Filter state
    const selectedFaculty = ref(props.filters?.faculty_id || null)
    const selectedDepartment = ref(props.filters?.department_id || null)

    const filteredDepartments = computed(() => {
        if (!selectedFaculty.value || !props.departments) return props.departments || []
        return props.departments.filter(d => d.faculty_id == selectedFaculty.value)
    })

    const currentDepartmentName = computed(() => {
        if (!selectedDepartment.value || !props.departments) return null
        const d = props.departments.find(item => item.id == selectedDepartment.value)
        return d ? d.name : null
    })

    const currentFacultyName = computed(() => {
        if (!selectedFaculty.value || !props.faculties) return null
        const f = props.faculties.find(item => item.id == selectedFaculty.value)
        return f ? f.name : null
    })

    // Modal state
    const isModalVisible = ref(false)
    const activityDrawer  = ref(false)

    const form = useForm({
        id: null,
        name: '',
        department_id: null,
    })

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
            route('majors.index'),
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
            route('majors.index'),
            {
                ...props.filters,
                search: null,
            },
            { preserveState: true, preserveScroll: true }
        );
    };

    const handleResetFaculty = (clearFilters, confirm) => {
        clearFilters();
        confirm();
        router.get(
            route('majors.index'),
            {
                ...props.filters,
                faculty_id: null,
                department_id: null,
            },
            { preserveState: true, preserveScroll: true }
        );
    };

    const handleResetDepartment = (clearFilters, confirm) => {
        clearFilters();
        confirm();
        router.get(
            route('majors.index'),
            {
                ...props.filters,
                department_id: null,
            },
            { preserveState: true, preserveScroll: true }
        );
    };

    const handleFacultyChangeCustom = (selectedKeys, confirm) => {
        confirm();
        router.get(
            route('majors.index'),
            {
                ...props.filters,
                faculty_id: selectedKeys[0],
                department_id: null, // Reset department when faculty changes
            },
            { preserveState: true, preserveScroll: true }
        );
    };

    // -------------------- Table handlers --------------------

    const handleTableChange = (pagination, tableFilters, sorter) => {
        router.get(
            route('majors.index'),
            {
                faculty_id: tableFilters.faculty_name ? tableFilters.faculty_name[0] : props.filters?.faculty_id,
                department_id: tableFilters.department_id ? tableFilters.department_id[0] : props.filters?.department_id,
                search: props.filters?.search,
                sort_field: sorter.field,
                sort_order: sorter.order,
            },
            { preserveState: true, preserveScroll: true }
        )
    }

    const handlePageChange = (page) => {
        router.get(
            route('majors.index'),
            {
                page,
                faculty_id: props.filters?.faculty_id,
                department_id: props.filters?.department_id,
                search: props.filters?.search,
                sort_field: props.filters?.sort_field,
                sort_order: props.filters?.sort_order,
            },
            { preserveState: true, preserveScroll: true }
        )
    }

    // -------------------- Modal logic --------------------

    function openModal() {
        form.reset()
        form.clearErrors()
        isModalVisible.value = true
    }

    function editMajor(record) {
        form.clearErrors()
        form.id = record.id
        form.name = record.name
        form.department_id = record.department_id
        isModalVisible.value = true
    }

    function closeModal() {
        isModalVisible.value = false
        form.reset()
        form.clearErrors()
    }

    // -------------------- CRUD --------------------

    function submitForm() {
        if (form.id) {
            form.put(route('majors.update', form.id), {
                onSuccess: () => {
                    message.success(t('msg_major_updated'))
                    closeModal()
                },
                onError: (errors) => {
                    console.error('Update Error:', errors)
                    message.error(t('msg_op_failed'))
                }
            })
        } else {
            form.post(route('majors.store'), {
                onSuccess: () => {
                    message.success(t('msg_major_added'))
                    closeModal()
                },
                onError: (errors) => {
                    console.error('Store Error:', errors)
                    message.error(t('msg_op_failed'))
                }
            })
        }
    }

    function destroy(id) {
        Modal.confirm({
            title: t('delete_major_msg'),
            okType: 'danger',
            onOk: () => {
                router.delete(route('majors.destroy', id), {
                    onSuccess: () => {
                        message.success(t('msg_major_deleted'))
                    },
                    onError: (errors) => {
                        console.error('Delete Error:', errors)
                        message.error(t('msg_op_failed'))
                    }
                })
            },
        })
    }
</script>
