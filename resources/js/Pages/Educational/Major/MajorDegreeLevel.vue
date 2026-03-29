<style scoped>
.activity-tag-created  { background: #f6ffed; color: #52c41a; border-color: #b7eb8f; }
.activity-tag-updated  { background: #e6f4ff; color: #1677ff; border-color: #91caff; }
.activity-tag-deleted  { background: #fff2f0; color: #ff4d4f; border-color: #ffccc7; }
.activity-tag-restored { background: #fff7e6; color: #fa8c16; border-color: #ffd591; }
.activity-tag-default  { background: #f5f5f5; color: #595959; border-color: #d9d9d9; }
</style>

<template>
    <AuthenticatedLayout header-title="Major & Degree Levels">
        <Programs />



                                             <a-page-header
        style="padding: 0 0 24px 0;"
      >
        <template #title>
             Major Degree Levels
        </template>
        <template #subTitle>
             {{ currentFacultyName ? `Majors in ${currentFacultyName}` : '' }}
             {{ currentDepartmentName ? ` - ${currentDepartmentName}` : '' }}
             {{ currentMajorName ? ` - ${currentMajorName}` : '' }}
             {{ !currentFacultyName && !currentDepartmentName && !currentMajorName ? 'All Major Degree Levels' : '' }}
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
            <a-breadcrumb-item>Degree Levels</a-breadcrumb-item>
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
                    <a-col :lg="6">
                        <a-form-item label="Faculty">
                            <a-select v-model:value="selectedFaculty" placeholder="Filter by Faculty" allow-clear
                                style="width: 100%" @change="handleFacultyChange">
                                <a-select-option v-for="f in faculties" :key="f.id" :value="f.id">
                                    {{ f.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :lg="6">
                        <a-form-item label="Department">
                            <a-select v-model:value="selectedDepartment" placeholder="Filter by Department" allow-clear
                                style="width: 100%" @change="handleDepartmentChange">
                                <a-select-option v-for="d in filteredDepartments" :key="d.id" :value="d.id">
                                    {{ d.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :lg="6">
                        <a-form-item label="Major">
                            <a-select v-model:value="selectedMajor" placeholder="Filter by Major" allow-clear style="width: 100%"
                                @change="handleFilter">
                                <a-select-option v-for="m in filteredMajors" :key="m.id" :value="m.id">
                                    {{ m.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :lg="6">
                        <a-form-item label="Degree Level">
                            <a-select v-model:value="selectedDegreeLevel" placeholder="Degree Level" allow-clear style="width: 100%"
                                @change="handleFilter">
                                <a-select-option v-for="d in degreeLevels" :key="d.id" :value="d.id">
                                    {{ d.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-form>



        <!-- Table -->
       <a-table :data-source="data.data" row-key="id" bordered :pagination="false" @change="handleTableChange">
            <!-- Index -->
            <a-table-column title="#" width="60">
                <template #default="{ index }">
                   {{ (data.current_page - 1) * data.per_page + index + 1 }}
                </template>
            </a-table-column>

          <!-- Major -->
            <a-table-column title="Major" key="major_id" :sorter="true"
                :sortOrder="filters?.sort_field === 'major_id' ? filters.sort_order : null">
                <template #default="{ record }">
                   {{ record.major?.name || '-' }}
                </template>
            </a-table-column>

          <!-- Degree Level -->
            <a-table-column title="Degree Level" key="degree_level_id" :sorter="true"
                :sortOrder="filters?.sort_field === 'degree_level_id' ? filters.sort_order : null">
                <template #default="{ record }">
                   {{ record.degree_level?.name || '-' }}
                </template>
            </a-table-column>

          <!-- Actions -->
            <a-table-column title="Actions" width="140">
                <template #default="{ record }">
                    <a-space>
                       <BtnEdit @click="editRecord(record)" />
                        <a-popconfirm title="Delete this record?" ok-text="Yes" cancel-text="No"
                            @confirm="deleteRecord(record.id)">
                            <BtnDelete />
                        </a-popconfirm>
                    </a-space>
                </template>
            </a-table-column>
        </a-table>

      <!-- Pagination -->
        <div class="flex justify-end mt-4" v-if="data.links.length > 3">
            <a-pagination v-model:current="data.current_page" :total="data.total" :pageSize="data.per_page"
                show-less-items @change="handlePageChange" />
        </div>
        <!-- Modal -->
       <a-modal v-model:open="modalVisible" :title="form.id ? 'Edit Major–Degree Level' : 'Add Major–Degree Level'"
            @ok="submitForm" :confirmLoading="form.processing">
            <a-form layout="vertical">
                <!-- Create New Major Toggle (Only on Create) -->
                <div v-if="!form.id" class="mb-4">
                    <a-checkbox v-model:checked="form.create_new_major">Create New Major</a-checkbox>
                </div>

                <!-- Existing Major Selection -->
               <a-form-item v-if="!form.create_new_major" label="Major" required :validate-status="form.errors.major_id ? 'error' : ''"
                    :help="form.errors.major_id">
                    <a-select v-model:value="form.major_id" show-search
                        :filter-option="(input, option) => option.label.toLowerCase().indexOf(input.toLowerCase()) >= 0">
                        <a-select-option v-for="m in majors" :key="m.id" :value="m.id" :label="m.name">
                            {{ m.name }}
                        </a-select-option>
                    </a-select>
                </a-form-item>

                <!-- New Major Fields -->
                <template v-else>
                    <a-form-item label="New Major Name" required :validate-status="form.errors.major_name ? 'error' : ''" :help="form.errors.major_name">
                        <a-input v-model:value="form.major_name" placeholder="Enter new major name" />
                    </a-form-item>

                    <a-form-item label="Department" required :validate-status="form.errors.department_id ? 'error' : ''" :help="form.errors.department_id">
                        <a-select v-model:value="form.department_id" show-search
                            :filter-option="(input, option) => option.label.toLowerCase().indexOf(input.toLowerCase()) >= 0">
                            <a-select-option v-for="d in departments" :key="d.id" :value="d.id" :label="d.name">
                                {{ d.name }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>
                </template>

              <a-form-item label="Degree Level" required :validate-status="form.errors.degree_level_id ? 'error' : ''"
                    :help="form.errors.degree_level_id">
                    <a-select v-model:value="form.degree_level_id" show-search
                        :filter-option="(input, option) => option.label.toLowerCase().indexOf(input.toLowerCase()) >= 0">
                        <a-select-option v-for="d in degreeLevels" :key="d.id" :value="d.id" :label="d.name">
                            {{ d.name }}
                        </a-select-option>
                    </a-select>
                </a-form-item>
            </a-form>
        </a-modal>

        <!-- ── DRAWER: Activity Log ── -->
        <a-drawer
            title="Activity Log — Major Degree Levels"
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
    import { message } from 'ant-design-vue'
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
        data: Object,          // paginator
        majors: Array,
        departments: Array,
        faculties: Array,
        degreeLevels: Array,
        filters: Object,
        activities: { type: Array, default: () => [] }
    })

    const selectedFaculty = ref(props.filters?.faculty_id || null)
    const selectedDepartment = ref(props.filters?.department_id || null)
    const selectedMajor = ref(props.filters?.major_id || null)
    const selectedDegreeLevel = ref(props.filters?.degree_level_id || null)

    const filteredDepartments = computed(() => {
        if (!selectedFaculty.value) return props.departments
        return props.departments.filter(d => d.faculty_id == selectedFaculty.value)
    })

    const filteredMajors = computed(() => {
        let list = props.majors
        if (selectedDepartment.value) {
            list = list.filter(m => m.department_id == selectedDepartment.value)
        } else if (selectedFaculty.value) {
            const depIds = filteredDepartments.value.map(d => d.id)
            list = list.filter(m => depIds.includes(m.department_id))
        }
        return list
    })

    const currentFacultyName = computed(() => {
        if (!selectedFaculty.value) return null
        const f = props.faculties.find(item => item.id == selectedFaculty.value)
        return f ? f.name : null
    })

    const currentDepartmentName = computed(() => {
        if (!selectedDepartment.value) return null
        const d = props.departments.find(item => item.id == selectedDepartment.value)
        return d ? d.name : null
    })

    const currentMajorName = computed(() => {
        if (!selectedMajor.value) return null
        const m = props.majors.find(item => item.id == selectedMajor.value)
        return m ? m.name : null
    })

    const modalVisible = ref(false)
    const activityDrawer  = ref(false)

    const form = useForm({
        id: null,
        major_id: null,
        degree_level_id: null,
        // Fields for creating new major
        create_new_major: false,
        major_name: '',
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

    // ---------------- Table logic ----------------

    const handleTableChange = (pagination, tableFilters, sorter) => {
        router.get(
            route('major-degree-levels.index'),
            {
                faculty_id: selectedFaculty.value,
                department_id: selectedDepartment.value,
                major_id: selectedMajor.value,
                degree_level_id: selectedDegreeLevel.value,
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
            route('major-degree-levels.index'),
            {
                faculty_id: selectedFaculty.value,
                department_id: selectedDepartment.value,
                major_id: selectedMajor.value,
                degree_level_id: selectedDegreeLevel.value,
                sort_field: props.filters?.sort_field,
                sort_order: props.filters?.sort_order,
            },
            { preserveState: true, preserveScroll: true }
        )
    }

    const handlePageChange = (page) => {
        router.get(
            route('major-degree-levels.index'),
            {
                page,
                faculty_id: selectedFaculty.value,
                department_id: selectedDepartment.value,
                major_id: selectedMajor.value,
                degree_level_id: selectedDegreeLevel.value,
                sort_field: props.filters?.sort_field,
                sort_order: props.filters?.sort_order,
            },
            { preserveState: true, preserveScroll: true }
        )
    }

    // ---------------- Modal & CRUD ----------------

    const openModal = () => {
        form.reset()
        form.clearErrors()
        modalVisible.value = true
    }

    const editRecord = (record) => {
        form.clearErrors()
        form.reset() // Reset to defaults
        form.id = record.id
        form.major_id = record.major_id
        form.degree_level_id = record.degree_level_id
        modalVisible.value = true
    }

    const closeModal = () => {
        modalVisible.value = false
        form.reset()
        form.clearErrors()
    }

    const submitForm = () => {
        if (form.id) {
            form.put(route('major-degree-levels.update', form.id), {
                onSuccess: () => {
                    message.success('Updated successfully ✅')
                    closeModal()
                },
                onError: (errors) => {
                    console.error('Update Error:', errors)
                    message.error('Update failed ❌')
                }
            })
        } else {
            form.post(route('major-degree-levels.store'), {
                onSuccess: () => {
                    message.success('Created successfully ✅')
                    closeModal()
                },
                onError: (errors) => {
                    console.error('Store Error:', errors)
                    message.error('Save failed ❌')
                }
            })
        }
    }

    const deleteRecord = (id) => {
        router.delete(route('major-degree-levels.destroy', id), {
            onSuccess: () => {
                message.success('Deleted successfully 🗑️')
            },
            onError: (errors) => {
                console.error('Delete Error:', errors)
                message.error('Delete failed ❌')
            }
        })
    }
</script>

