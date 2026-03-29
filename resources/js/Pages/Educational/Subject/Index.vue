<style scoped>
.activity-tag-created  { background: #f6ffed; color: #52c41a; border-color: #b7eb8f; }
.activity-tag-updated  { background: #e6f4ff; color: #1677ff; border-color: #91caff; }
.activity-tag-deleted  { background: #fff2f0; color: #ff4d4f; border-color: #ffccc7; }
.activity-tag-restored { background: #fff7e6; color: #fa8c16; border-color: #ffd591; }
.activity-tag-default  { background: #f5f5f5; color: #595959; border-color: #d9d9d9; }
</style>

<template>
   <AuthenticatedLayout header-title="Subjects">
        <Programs />

 

                                      <a-page-header
        style="padding: 0 0 24px 0;"
      >
        <template #title>
             Subjects
        </template>
        <template #subTitle>
             {{ currentFacultyName ? `Subjects in ${currentFacultyName}` : '' }}
             {{ currentDepartmentName ? ` - ${currentDepartmentName}` : '' }}
             {{ currentMajorName ? ` - ${currentMajorName}` : '' }}
             {{ currentTeacherName ? ` - Taught by ${currentTeacherName}` : '' }}
             {{ !currentFacultyName && !currentDepartmentName && !currentMajorName && !currentTeacherName ? 'All Subjects' : '' }}
        </template>

        <template #breadcrumb>
          <a-breadcrumb>
            <a-breadcrumb-item>
              <Link :href="route('faculties.index')">Faculties</Link>
            </a-breadcrumb-item>
            <a-breadcrumb-item>
              <Link :href="route('departments.index')">Departments</Link>
            </a-breadcrumb-item>
            <a-breadcrumb-item>
              <Link :href="route('majors.index')">Majors</Link>
            </a-breadcrumb-item>
            <a-breadcrumb-item v-if="currentMajorName">
                 {{ currentMajorName }}
            </a-breadcrumb-item>
            <a-breadcrumb-item>Subjects</a-breadcrumb-item>
          </a-breadcrumb>
        </template>
        <template #extra>
          <a-space>
                <BtnCreate @click="openCreate" />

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
                <a-row :gutter="[16, 0]">
                    <a-col :lg="6" :md="12">
                        <a-form-item label="Faculty">
                            <a-select v-model:value="selectedFaculty" placeholder="Filter by Faculty" allow-clear
                                style="width: 100%" @change="handleFacultyChange">
                                <a-select-option v-for="f in faculties" :key="f.id" :value="f.id">
                                    {{ f.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :lg="6" :md="12">
                        <a-form-item label="Department">
                            <a-select v-model:value="selectedDepartment" placeholder="Filter by Department" allow-clear
                                style="width: 100%" @change="handleDepartmentChange">
                                <a-select-option v-for="d in filteredDepartments" :key="d.id" :value="d.id">
                                    {{ d.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :lg="6" :md="12">
                        <a-form-item label="Major">
                            <a-select v-model:value="selectedMajor" placeholder="Filter by Major" allow-clear style="width: 100%"
                                @change="handleFilter">
                                <a-select-option v-for="m in filteredMajors" :key="m.id" :value="m.id">
                                    {{ m.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :lg="6" :md="12">
                        <a-form-item label="Degree Level">
                            <a-select v-model:value="selectedDegreeLevel" placeholder="Degree Level" allow-clear style="width: 100%"
                                @change="handleFilter">
                                <a-select-option v-for="d in degreeLevels" :key="d.id" :value="d.id">
                                    {{ d.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :lg="6" :md="12">
                        <a-form-item label="Teacher">
                            <a-select v-model:value="selectedTeacher" placeholder="Filter by Teacher" allow-clear show-search
                                style="width: 100%" @change="handleFilter" option-filter-prop="label">
                                <a-select-option v-for="t in teachers" :key="t.id" :value="t.id" :label="`${t.user_information?.first_name} ${t.user_information?.last_name}`">
                                    {{ t.user_information?.first_name }} {{ t.user_information?.last_name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-form>





      <!-- Table -->
        <a-table :data-source="subjects.data" row-key="id" bordered :pagination="false" @change="handleTableChange">
            <!-- Index -->
            <a-table-column title="#" width="60">
                <template #default="{ index }">
                    {{ (subjects.current_page - 1) * subjects.per_page + index + 1 }}
                </template>
            </a-table-column>

          <!-- Name -->
            <a-table-column title="Name" dataIndex="name" key="name" :sorter="true"
                :sortOrder="filters?.sort_field === 'name' ? filters.sort_order : null" />

          <!-- Code -->
            <a-table-column title="Code" dataIndex="code" key="code" :sorter="true"
                :sortOrder="filters?.sort_field === 'code' ? filters.sort_order : null" />
          <!-- Major -->
            <a-table-column title="Major">
                <template #default="{ record }">
                    {{ record.major?.name || '-' }}
                </template>
           </a-table-column>

          <!-- Teachers -->
            <a-table-column title="Teachers">
                <template #default="{ record }">
                    <Link v-for="t in record.teachers" :key="t.id" :href="`/teachers/${t.id}`">
                        <a-tag color="blue" class="cursor-pointer mb-1">
                            {{ t.user_information?.first_name }} {{ t.user_information?.last_name }}
                        </a-tag>
                    </Link>
                    <span v-if="!record.teachers?.length">-</span>
                </template>
            </a-table-column>

          <!-- Actions -->
            <a-table-column title="Actions" width="140">
                <template #default="{ record }">
                    <a-space>
                        <a-tooltip title="Assign Teachers">
                            <a-button type="primary" size="small" @click="openAssign(record)">
                                <template #icon><UserAddOutlined /></template>
                            </a-button>
                        </a-tooltip>
                        <BtnEdit @click="openEdit(record)" />
                       <a-popconfirm title="Are you sure you want to delete?" ok-text="Yes" cancel-text="No"
                            @confirm="destroy(record.id)">
                           <BtnDelete />
                        </a-popconfirm>
                    </a-space>
                </template>
            </a-table-column>
        </a-table>

      <!-- Pagination -->
        <div class="flex justify-end mt-4" v-if="subjects.links.length > 3">
            <a-pagination v-model:current="subjects.current_page" :total="subjects.total" :pageSize="subjects.per_page"
                show-less-items @change="handlePageChange" />
        </div>

        <!-- Modal -->
        <a-modal v-model:open="modalOpen" :title="isEdit ? 'Edit Subject' : 'Create Subject'" @ok="submit"
           :confirmLoading="form.processing">
            <a-form layout="vertical">
                <a-row :gutter="16">
                                     <a-col :lg="12">
          <a-form-item label="Code" required :validate-status="form.errors.code ? 'error' : ''" :help="form.errors.code">
                    <a-input v-model:value="form.code" placeholder="Code e.g. MATH101" />
                </a-form-item>
       
                                                         </a-col>

                <a-col :lg="12">
                    <a-form-item label="Name" required :validate-status="form.errors.name ? 'error' : ''" :help="form.errors.name">
                        <a-input v-model:value="form.name" placeholder="Subject Name" />
                    </a-form-item>
                </a-col>

                     <a-col :lg="12">


              <a-form-item label="Major" :validate-status="form.errors.major_id ? 'error' : ''" :help="form.errors.major_id">
                   <a-select v-model:value="form.major_id" allow-clear>
                        <a-select-option v-for="m in majors" :key="m.id" :value="m.id">
                            {{ m.name }}
                        </a-select-option>
                    </a-select>
                </a-form-item>
                                </a-col>

                             
                </a-row>
            </a-form>
        </a-modal>

        <!-- Teacher Assignment Modal -->
        <a-modal v-model:open="assignModalOpen" title="Assign Teachers" @ok="submitAssign"
           :confirmLoading="assignForm.processing">
            <a-form layout="vertical">
                <a-form-item label="Select Teachers" :validate-status="assignForm.errors.teacher_ids ? 'error' : ''" :help="assignForm.errors.teacher_ids">
                    <a-select v-model:value="assignForm.teacher_ids" mode="multiple" placeholder="Select teachers"
                        style="width: 100%" option-filter-prop="label" allow-clear>
                        <a-select-option v-for="t in teachers" :key="t.id" :value="t.id"
                            :label="`${t.user_information?.first_name} ${t.user_information?.last_name}`">
                            {{ t.user_information?.first_name }} {{ t.user_information?.last_name }} ({{ t.code }})
                        </a-select-option>
                    </a-select>
                </a-form-item>
            </a-form>
        </a-modal>

        <!-- ── DRAWER: Activity Log ── -->
        <a-drawer
            title="Activity Log — Subjects"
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
    import { useForm, router, Link } from '@inertiajs/vue3'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import {
        HistoryOutlined,
        PlusCircleOutlined,
        EditOutlined,
        DeleteOutlined,
        RollbackOutlined,
        SwapOutlined,
        UserAddOutlined,
    } from '@ant-design/icons-vue'
    import { message } from 'ant-design-vue'

    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue'
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'

    const props = defineProps({
        subjects: Object, // paginator
        majors: Array,
        departments: Array,
        faculties: Array,
        degreeLevels: Array,
        teachers: Array,
        filters: Object,
        activities: { type: Array, default: () => [] }
    })

    // Filter state
    const selectedFaculty = ref(props.filters?.faculty_id || null)
    const selectedDepartment = ref(props.filters?.department_id || null)
    const selectedMajor = ref(props.filters?.major_id || null)
    const selectedDegreeLevel = ref(props.filters?.degree_level_id || null)
    const selectedTeacher = ref(props.filters?.teacher_id || null)

    const filteredDepartments = computed(() => {
        if (!selectedFaculty.value || !props.departments) return props.departments || []
        return props.departments.filter(d => d.faculty_id == selectedFaculty.value)
    })

    const filteredMajors = computed(() => {
        let list = props.majors || []
        if (selectedDepartment.value) {
            list = list.filter(m => m.department_id == selectedDepartment.value)
        } else if (selectedFaculty.value) {
            const depIds = (filteredDepartments.value || []).map(d => d.id)
            list = list.filter(m => depIds.includes(m.department_id))
        }
        return list
    })

    const currentTeacherName = computed(() => {
        if (!selectedTeacher.value || !props.teachers) return null
        const t = props.teachers.find(item => item.id == selectedTeacher.value)
        return t ? `${t.user_information?.first_name} ${t.user_information?.last_name}` : null
    })

    const currentFacultyName = computed(() => {
        if (!selectedFaculty.value || !props.faculties) return null
        const f = props.faculties.find(item => item.id == selectedFaculty.value)
        return f ? f.name : null
    })

    const currentDepartmentName = computed(() => {
        if (!selectedDepartment.value || !props.departments) return null
        const d = props.departments.find(item => item.id == selectedDepartment.value)
        return d ? d.name : null
    })

    const currentMajorName = computed(() => {
        if (!selectedMajor.value || !props.majors) return null
        const m = props.majors.find(item => item.id == selectedMajor.value)
        return m ? m.name : null
    })

    // Modal state
    const modalOpen = ref(false)
    const isEdit = ref(false)
    const editingId = ref(null)
    const activityDrawer  = ref(false)

    // Assign Modal state
    const assignModalOpen = ref(false)
    const selectedSubjectId = ref(null)

    // Form
    const form = useForm({
        name: '',
        code: '',
        major_id: null,
    })

    const assignForm = useForm({
        teacher_ids: [],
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

    // ---------------- Table handlers ----------------

    // ---------------- Table handlers ----------------

    const handleTableChange = (pagination, tableFilters, sorter) => {
        router.get(
            route('subjects.index'),
            {
                faculty_id: selectedFaculty.value,
                department_id: selectedDepartment.value,
                major_id: selectedMajor.value,
                degree_level_id: selectedDegreeLevel.value,
                teacher_id: selectedTeacher.value,
                sort_field: sorter.field,
                sort_order: sorter.order,
            },
            { preserveState: true, preserveScroll: true }
        )
    }

    const handleFacultyChange = () => {
        selectedDepartment.value = null
        selectedMajor.value = null
        handleFilter()
    }

    const handleDepartmentChange = () => {
        selectedMajor.value = null
        handleFilter()
    }

    const handleFilter = () => {
        router.get(
            route('subjects.index'),
            {
                faculty_id: selectedFaculty.value,
                department_id: selectedDepartment.value,
                major_id: selectedMajor.value,
                degree_level_id: selectedDegreeLevel.value,
                teacher_id: selectedTeacher.value,
                sort_field: props.filters?.sort_field,
                sort_order: props.filters?.sort_order,
            },
            { preserveState: true, preserveScroll: true }
        )
    }

    const handlePageChange = (page) => {
        router.get(
            route('subjects.index'),
            {
                page,
                faculty_id: selectedFaculty.value,
                department_id: selectedDepartment.value,
                major_id: selectedMajor.value,
                degree_level_id: selectedDegreeLevel.value,
                teacher_id: selectedTeacher.value,
                sort_field: props.filters?.sort_field,
                sort_order: props.filters?.sort_order,
            },
            { preserveState: true, preserveScroll: true }
        )
    }

    // ---------------- Modal & CRUD ----------------

    function openCreate() {
        isEdit.value = false
        editingId.value = null
        form.reset()
        form.clearErrors()
        modalOpen.value = true
    }

    function openEdit(record) {
        isEdit.value = true
        editingId.value = record.id
        form.clearErrors()
        form.name = record.name
        form.code = record.code
        form.major_id = record.major_id
        modalOpen.value = true
    }

    function submit() {
        if (isEdit.value) {
            form.put(`/educational/subjects/${editingId.value}`, {
                onSuccess: () => {
                    message.success('Subject updated successfully')
                    modalOpen.value = false
                    router.reload({ preserveScroll: true })
                },
                onError: (errors) => {
                    console.error('Update Error:', errors)
                    message.error('Failed to update subject')
                }
            })
        } else {
            form.post('/educational/subjects', {
                onSuccess: () => {
                    message.success('Subject created successfully')
                    modalOpen.value = false
                    router.reload({ preserveScroll: true })
                },
                onError: (errors) => {
                    console.error('Create Error:', errors)
                    message.error('Failed to create subject')
                }
            })
        }
    }

    function destroy(id) {
        router.delete(`/educational/subjects/${id}`, {
            onSuccess: () => {
                message.success('Subject deleted successfully')
                router.reload({ preserveScroll: true })
            },
            onError: (errors) => {
                console.error('Delete Error:', errors)
                message.error('Failed to delete subject')
            }
        })
    }

    // ---------------- Teacher Assignment ----------------

    function openAssign(record) {
        selectedSubjectId.value = record.id
        assignForm.clearErrors()
        assignForm.teacher_ids = record.teachers.map(t => t.id)
        assignModalOpen.value = true
    }

    function submitAssign() {
        assignForm.post(route('subjects.assign-teachers', selectedSubjectId.value), {
            onSuccess: () => {
                message.success('Teachers assigned successfully')
                assignModalOpen.value = false
                router.reload({ preserveScroll: true })
            },
            onError: (errors) => {
                console.error('Assign Error:', errors)
                message.error('Failed to assign teachers')
            }
        })
    }
</script>
