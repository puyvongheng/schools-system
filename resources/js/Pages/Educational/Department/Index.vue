<style scoped>
.activity-tag-created  { background: #f6ffed; color: #52c41a; border-color: #b7eb8f; }
.activity-tag-updated  { background: #e6f4ff; color: #1677ff; border-color: #91caff; }
.activity-tag-deleted  { background: #fff2f0; color: #ff4d4f; border-color: #ffccc7; }
.activity-tag-restored { background: #fff7e6; color: #fa8c16; border-color: #ffd591; }
.activity-tag-default  { background: #f5f5f5; color: #595959; border-color: #d9d9d9; }
</style>

<template>
    <AuthenticatedLayout header-title="Departments">
        <Programs />




       
                                             <a-page-header
        style="padding: 0 0 24px 0;"
      >
        <template #title>
             Departments
        </template>
        <template #subTitle>
             {{ currentFacultyName ? `Departments in ${currentFacultyName}` : 'All Departments' }}
        </template>
        
        <template #breadcrumb>
          <a-breadcrumb>
            <a-breadcrumb-item>
              <Link :href="route('faculties.index')">Faculties</Link>
            </a-breadcrumb-item>
            <a-breadcrumb-item v-if="currentFacultyName">
              {{ currentFacultyName }}
            </a-breadcrumb-item>
            <a-breadcrumb-item>Departments</a-breadcrumb-item>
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
              <a-form-item label="faculty">

                       <a-select v-model:value="selectedFaculty" placeholder="Filter by faculty" allow-clear style="width: 220px"
                @change="handleFilter">
                <a-select-option v-for="faculty in faculties" :key="faculty.id" :value="faculty.id">
                    {{ faculty.name }}
                </a-select-option>
            </a-select>
            </a-form-item>
            
                                </a-col>

                                </a-row>
                 </a-form>






        <!-- Table -->
       <a-table :data-source="departments.data" row-key="id" bordered :pagination="false" @change="handleTableChange">
            <!-- Index -->
            <a-table-column title="#" key="index">
                <template #default="{ index }">
                   {{ (departments.current_page - 1) * departments.per_page + index + 1 }}
                </template>
            </a-table-column>

          <!-- Name (sortable) -->
            <a-table-column title="Name" dataIndex="name" key="name" :sorter="true"
                :sortOrder="filters?.sort_field === 'name' ? filters.sort_order : null" />

            <!-- Faculty (display only) -->
            <a-table-column title="Faculty">
                <template #default="{ record }">
                   {{ record.faculty?.name || '-' }}
                </template>
            </a-table-column>

          <!-- Actions -->
            <a-table-column title="Actions">
                <template #default="{ record }">
                   <a-space>
                       <BtnEdit @click="editDepartment(record)" />
                       <BtnDelete @click="deleteDepartment(record.id)" />
                    </a-space>
                </template>
            </a-table-column>
        </a-table>

      <!-- Pagination -->
        <div class="flex justify-end mt-4" v-if="departments.links.length > 3">
            <a-pagination v-model:current="departments.current_page" :total="departments.total"
                :pageSize="departments.per_page" show-less-items @change="handlePageChange" />
        </div>
        <!-- Modal -->
        <a-modal :title="form.id ? 'Edit Department' : 'Add Department'" :open="isModalVisible" @ok="submitForm"
            @cancel="closeModal" :confirmLoading="form.processing" okText="Save">
            <a-form layout="vertical">
                <a-form-item label="Name" :validate-status="form.errors.name ? 'error' : ''" :help="form.errors.name">
                    <a-input v-model:value="form.name" placeholder="Department name" />
                </a-form-item>

                <a-form-item label="Faculty" :validate-status="form.errors.faculty_id ? 'error' : ''" :help="form.errors.faculty_id">
                    <a-select v-model:value="form.faculty_id" placeholder="Select faculty" show-search
                        :filter-option="(input, option) => option.label.toLowerCase().indexOf(input.toLowerCase()) >= 0">
                        <a-select-option v-for="faculty in faculties" :key="faculty.id" :value="faculty.id" :label="faculty.name">
                            {{ faculty.name }}
                        </a-select-option>
                    </a-select>
                </a-form-item>
            </a-form>
        </a-modal>

        <!-- ── DRAWER: Activity Log ── -->
        <a-drawer
            title="Activity Log — Departments"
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
    import { message, Modal } from 'ant-design-vue'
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
        departments: Object, // paginator
        faculties: Array,
        filters: Object,
        activities: { type: Array, default: () => [] }
    })

    // Filter state
    const selectedFaculty = ref(props.filters?.faculty_id || null)

    const currentFacultyName = computed(() => {
        if (!selectedFaculty.value) return null
        const f = props.faculties.find(item => item.id == selectedFaculty.value)
        return f ? f.name : null
    })

    // Modal state
    const isModalVisible = ref(false)
    const activityDrawer  = ref(false)

    const form = useForm({
        id: null,
        name: '',
        faculty_id: null,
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
            route('departments.index'),
            {
                faculty_id: selectedFaculty.value,
                sort_field: sorter.field,
                sort_order: sorter.order,
            },
            {
                preserveState: true,
                preserveScroll: true,
            }
        )
    }

    const handleFilter = () => {
        router.get(
            route('departments.index'),
            {
                faculty_id: selectedFaculty.value,
                sort_field: props.filters?.sort_field,
                sort_order: props.filters?.sort_order,
            },
            {
                preserveState: true,
                preserveScroll: true,
            }
        )
    }

    const handlePageChange = (page) => {
        router.get(
            route('departments.index'),
            {
                page,
                faculty_id: selectedFaculty.value,
                sort_field: props.filters?.sort_field,
                sort_order: props.filters?.sort_order,
            },
            {
                preserveState: true,
                preserveScroll: true,
            }
        )
    }

    // -------------------- Modal logic --------------------

    function openModal() {
        form.reset()
        form.clearErrors()
        isModalVisible.value = true
    }

    function editDepartment(record) {
        form.clearErrors()
        form.id = record.id
        form.name = record.name
        form.faculty_id = record.faculty_id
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
            form.put(route('departments.update', form.id), {
                onSuccess: () => {
                    message.success('Department updated successfully')
                    closeModal()
                },
                onError: (errors) => {
                    console.error('Update Error:', errors)
                    message.error('Failed to update department')
                }
            })
        } else {
            form.post(route('departments.store'), {
                onSuccess: () => {
                    message.success('Department created successfully')
                    closeModal()
                },
                onError: (errors) => {
                    console.error('Store Error:', errors)
                    message.error('Failed to create department')
                }
            })
        }
    }

    function deleteDepartment(id) {
        Modal.confirm({
            title: 'Are you sure you want to delete this department?',
            okType: 'danger',
            onOk: () => {
                router.delete(route('departments.destroy', id), {
                    onSuccess: () => {
                        message.success('Department deleted successfully')
                    },
                    onError: (errors) => {
                        console.error('Delete Error:', errors)
                        message.error('Failed to delete department')
                    }
                })
            },
        })
    }
</script>

