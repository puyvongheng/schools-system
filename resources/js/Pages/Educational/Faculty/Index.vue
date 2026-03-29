<style scoped>
.activity-tag-created  { background: #f6ffed; color: #52c41a; border-color: #b7eb8f; }
.activity-tag-updated  { background: #e6f4ff; color: #1677ff; border-color: #91caff; }
.activity-tag-deleted  { background: #fff2f0; color: #ff4d4f; border-color: #ffccc7; }
.activity-tag-restored { background: #fff7e6; color: #fa8c16; border-color: #ffd591; }
.activity-tag-default  { background: #f5f5f5; color: #595959; border-color: #d9d9d9; }
</style>

<template>
    <AuthenticatedLayout header-title="Faculties">
        <Programs />

  
<a-page-header
    title=" Faculties "
    :sub-title="'Faculties'"
    style="padding: 0 0 24px 0;"
>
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




            <!-- Table -->
       <a-table :dataSource="faculties.data" rowKey="id" :pagination="false" @change="handleTableChange">

            <a-table-column title="#" key="index" dataIndex="id" :sorter="true">
                    <template #default="{ index }">{{ index + 1 }}</template>
                </a-table-column>
           <a-table-column title="Name" dataIndex="name" key="name" :sorter="true"
                :sortOrder="filters?.sort_field === 'name' ? filters.sort_order : null" />

                <a-table-column title="Actions" key="actions">
                    <template #default="{ record }">
                   <a-space>
                            <BtnEdit @click="editFaculty(record)" />
                            <BtnDelete @click="destroy(record.id)" />
                        </a-space>
                    </template>
                </a-table-column>
            </a-table>

            <!-- Add/Edit Modal -->
            <a-modal :title="form.id ? 'Edit Faculty' : 'Add Faculty'" :visible="isModalVisible" @ok="submitForm"
                @cancel="closeModal" :confirmLoading="loading" okText="Save">
                <a-form layout="vertical">
                    <a-form-item label="Name" required :validate-status="errors.name ? 'error' : ''"
                        :help="errors.name">
                        <a-input v-model:value="form.name" placeholder="Enter faculty name" />
                    </a-form-item>
                </a-form>
            </a-modal>

        <!-- ── DRAWER: Activity Log ── -->
        <a-drawer
            title="Activity Log — Faculties"
            placement="right"
            :width="480"
            v-model:visible="activityDrawer"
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

    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnView from '@/Pages/components/buttons/BtnView.vue';
    import BtnSave from '@/Pages/components/buttons/BtnSave.vue';
    import BtnCancel from '@/Pages/components/buttons/BtnCancel.vue';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';

    
    import { reactive, ref } from 'vue'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import { router } from '@inertiajs/vue3'
    import { message, Modal } from 'ant-design-vue'
    import {
        HistoryOutlined,
        PlusCircleOutlined,
        EditOutlined,
        DeleteOutlined,
        RollbackOutlined,
        SwapOutlined,
    } from '@ant-design/icons-vue'

    const props = defineProps({
        faculties: Object,
        filters: Object,
        activities: { type: Array, default: () => [] }

    })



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

    const handleTableChange = (pagination, tableFilters, sorter) => {
        router.get(
            route('faculties.index'),
            {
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
                    message.success('Faculty updated successfully')
                    closeModal()
                },
                onError: (err) => Object.assign(errors, err),
                onFinish: () => (loading.value = false)
            })
        } else {
            router.post('/faculties', payload, {
                onSuccess: (page) => {
                    message.success('Faculty added successfully')
                    closeModal()
                },
                onError: (err) => Object.assign(errors, err),
                onFinish: () => (loading.value = false)
            })
        }
    }

    const destroy = (id) => {
        Modal.confirm({
            title: 'Are you sure you want to delete this faculty?',
            onOk() {
                router.delete(`/faculties/${id}`, {
                    onSuccess: (page) => {
                        message.success('Faculty deleted successfully')
                    }
                })
            }
        })
    }
</script>

