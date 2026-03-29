<style scoped>
.activity-tag-created  { background: #f6ffed; color: #52c41a; border-color: #b7eb8f; }
.activity-tag-updated  { background: #e6f4ff; color: #1677ff; border-color: #91caff; }
.activity-tag-deleted  { background: #fff2f0; color: #ff4d4f; border-color: #ffccc7; }
.activity-tag-restored { background: #fff7e6; color: #fa8c16; border-color: #ffd591; }
.activity-tag-default  { background: #f5f5f5; color: #595959; border-color: #d9d9d9; }
</style>

<template>
    <AuthenticatedLayout header-title="Majors">
        <Programs />

      <!-- Toolbar -->
 





       

                                             <a-page-header
        style="padding: 0 0 24px 0;"
      >
        <template #title>
             Majors
        </template>
        <template #subTitle>
             {{ currentFacultyName ? `Majors in ${currentFacultyName}` : '' }}
             {{ currentDepartmentName ? ` - ${currentDepartmentName}` : '' }}
             {{ !currentFacultyName && !currentDepartmentName ? 'All Majors' : '' }}
        </template>
        
        <template #breadcrumb>
          <a-breadcrumb>
            <a-breadcrumb-item>
              <Link :href="route('faculties.index')">Faculties</Link>
            </a-breadcrumb-item>
            <a-breadcrumb-item>
              <Link :href="route('departments.index')">Departments</Link>
            </a-breadcrumb-item>
            <a-breadcrumb-item v-if="currentDepartmentName">
              {{ currentDepartmentName }}
            </a-breadcrumb-item>
            <a-breadcrumb-item>Majors</a-breadcrumb-item>
          </a-breadcrumb>
        </template>

        <template #extra>
          <a-space>
            <BtnCreate @click="openModal" />
            
            <!-- Activity Log button -->
            <a-tooltip title="Activity Log">
                <a-button type="default" @click="activityDrawer = true">
                    <template #icon><HistoryOutlined /></template>
                    Activity
                </a-button>
            </a-tooltip>
          </a-space>
        </template>
        </a-page-header>

            <a-form layout="vertical">
                <a-row :gutter="[16, 16]">
                    <a-col :lg="12">
                        <a-form-item label="Faculty">
                            <a-select v-model:value="selectedFaculty" placeholder="Filter by Faculty" allow-clear
                                style="width: 100%" @change="handleFacultyChange">
                                <a-select-option v-for="f in faculties" :key="f.id" :value="f.id">
                                    {{ f.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :lg="12">
                        <a-form-item label="Department">
                            <a-select v-model:value="selectedDepartment" placeholder="Filter by Department" allow-clear
                                style="width: 100%" @change="handleFilter">
                                <a-select-option v-for="dep in filteredDepartments" :key="dep.id" :value="dep.id">
                                    {{ dep.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-form>


                 







      <!-- Table -->
       <a-table :data-source="majors.data" row-key="id" bordered :pagination="false" @change="handleTableChange">
            <!-- Index -->
            <a-table-column title="#" key="index">
               <template #default="{ index }">
                    {{ (majors.current_page - 1) * majors.per_page + index + 1 }}
                </template>
            </a-table-column>



            <!-- Name -->
            <a-table-column title="Name" dataIndex="name" key="name" :sorter="true"
                :sortOrder="filters?.sort_field === 'name' ? filters.sort_order : null">
                <template #default="{ record }">

                    {{ record.name }}
                </template>
            </a-table-column>

            
             <a-table-column title="code" dataIndex="code" key="code" :sorter="true"
                :sortOrder="filters?.sort_field === 'code' ? filters.sort_order : null">
                <template #default="{ record }">

                    {{ record.code }}
              
                </template>

            </a-table-column>

          <!-- Department -->
            <a-table-column title="Department">
                <template #default="{ record }">
                    {{ record.department?.name || '-' }}
                </template>
            </a-table-column>
           <!-- Duration -->

          <!-- Actions -->
            <a-table-column title="Actions">
                <template #default="{ record }">
                    <a-space>
                       <BtnEdit @click="editMajor(record)" />
                        <BtnDelete @click="destroy(record.id)" />
                    </a-space>
                </template>
            </a-table-column>
        </a-table>

      <!-- Pagination -->
        <div class="flex justify-end mt-4" v-if="majors.links.length > 3">
            <a-pagination v-model:current="majors.current_page" :total="majors.total" :pageSize="majors.per_page"
                show-less-items @change="handlePageChange" />
        </div>

        <!-- Modal -->
        <a-modal :title="form.id ? 'Edit Major' : 'Add Major'" :open="isModalVisible" @ok="submitForm"
            @cancel="closeModal" :confirmLoading="form.processing" okText="Save">
            <a-form layout="vertical">
               <a-form-item label="Name" required :validate-status="form.errors.name ? 'error' : ''" :help="form.errors.name">
                    <a-input v-model:value="form.name" placeholder="Enter major name" />
                </a-form-item>

              <a-form-item label="Department" required :validate-status="form.errors.department_id ? 'error' : ''" :help="form.errors.department_id">
                    <a-select v-model:value="form.department_id" placeholder="Select department" show-search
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
            title="Activity Log — Majors"
            placement="right"
            :width="480"
            v-model:open="activityDrawer"
        >
            <a-empty v-if="!activities || activities.length === 0" description="No activity recorded yet." />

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
                                by <strong>{{ act.causer_name }}</strong>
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
    import { router, useForm, Link } from '@inertiajs/vue3'
    import { Modal, message } from 'ant-design-vue'
    import {
        HistoryOutlined,
        PlusCircleOutlined,
        EditOutlined,
        DeleteOutlined,
        RollbackOutlined,
        SwapOutlined,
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

    // -------------------- Table handlers --------------------

    const handleTableChange = (pagination, tableFilters, sorter) => {
        router.get(
            route('majors.index'),
            {
                faculty_id: selectedFaculty.value,
                department_id: selectedDepartment.value,
                sort_field: sorter.field,
                sort_order: sorter.order,
            },
            { preserveState: true, preserveScroll: true }
        )
    }

    const handleFacultyChange = () => {
        selectedDepartment.value = null // Clear department when faculty changes
        handleFilter()
    }

    const handleFilter = () => {
        router.get(
            route('majors.index'),
            {
                faculty_id: selectedFaculty.value,
                department_id: selectedDepartment.value,
                sort_field: props.filters?.sort_field,
                sort_order: props.filters?.sort_order,
            },
            { preserveState: true, preserveScroll: true }
        )
    }

    const handlePageChange = (page) => {
        router.get(
            route('majors.index'),
            {
                page,
                faculty_id: selectedFaculty.value,
                department_id: selectedDepartment.value,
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
                    message.success('Major updated successfully')
                    closeModal()
                },
                onError: (errors) => {
                    console.error('Update Error:', errors)
                    message.error('Failed to update major')
                }
            })
        } else {
            form.post(route('majors.store'), {
                onSuccess: () => {
                    message.success('Major created successfully')
                    closeModal()
                },
                onError: (errors) => {
                    console.error('Store Error:', errors)
                    message.error('Failed to create major')
                }
            })
        }
    }

    function destroy(id) {
        Modal.confirm({
            title: 'Are you sure you want to delete this major?',
            okType: 'danger',
            onOk: () => {
                router.delete(route('majors.destroy', id), {
                    onSuccess: () => {
                        message.success('Major deleted successfully')
                    },
                    onError: (errors) => {
                        console.error('Delete Error:', errors)
                        message.error('Failed to delete major')
                    }
                })
            },
        })
    }
</script>
