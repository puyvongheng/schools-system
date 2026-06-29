<template>
    <a-modal v-model:open="isOpen" :title="t('assign_teacher_subjects')" width="600px"
        @ok="handleSubmit" :confirmLoading="submitting" @cancel="handleCancel" destroy-on-close>
        
        
        <div class="mb-4">
            <a-input-search
                v-model:value="searchQuery"
                :placeholder="t('ph_search_subject')"
                @search="fetchSubjects(1)"
                allow-clear
            />
        </div>

        <a-list :data-source="subjects" :loading="loading" bordered size="small">
            <template #renderItem="{ item }">

           
                <a-list-item>
                    <template #actions>
                        <a-switch 
                            :checked="isAssigned(item.id)" 
                            @change="(checked) => toggleSubject(item.id, checked)"
                        />
                    </template>




                    <a-list-item-meta :title="item.name" :description="item.code" />
                </a-list-item>
            </template>
        </a-list>

        <div class="mt-4 flex justify-end">
            <a-pagination
                v-model:current="pagination.current"
                :total="pagination.total"
                :page-size="pagination.pageSize"
                size="small"
                @change="fetchSubjects"
                show-less-items
            />
        </div>
    </a-modal>
</template>

<script setup>
import { ref, watch } from 'vue'
import axios from 'axios'
import { message } from 'ant-design-vue'
import { useI18n } from 'vue-i18n'

const { t } = useI18n()

const props = defineProps({
    open: Boolean,
    teacherId: [Number, String]
})

const emit = defineEmits(['update:open', 'success'])

const isOpen = ref(false)
const loading = ref(false)
const submitting = ref(false)
const subjects = ref([])
const searchQuery = ref('')
const assignedSubjectIds = ref([])

const pagination = ref({
    current: 1,
    total: 0,
    pageSize: 10
})

watch(() => props.open, (val) => {
    isOpen.value = val
    if (val) {
        fetchSubjects(1)
    }
})

watch(isOpen, (val) => emit('update:open', val))

const fetchSubjects = async (page = 1) => {
    if (!props.teacherId) return
    loading.value = true
    try {
        const res = await axios.get(`/teachers-subjects-list/${props.teacherId}`, {
            headers: {
                'Accept': 'application/json'
            },
            params: {
                page,
                search: searchQuery.value,
                per_page: pagination.value.pageSize
            }
        })
        subjects.value = res.data.subjects.data
        pagination.value.current = res.data.subjects.current_page
        pagination.value.total = res.data.subjects.total
        
        // Sync all assigned IDs from server (first load only or always)
        if (page === 1 && !searchQuery.value) {
            assignedSubjectIds.value = res.data.assigned_ids || []
        }
    } catch (err) {
        message.error(t('msg_op_failed'))
    } finally {
        loading.value = false
    }
}

const isAssigned = (id) => assignedSubjectIds.value.includes(id)

const toggleSubject = (id, checked) => {
    if (checked) {
        if (!assignedSubjectIds.value.includes(id)) assignedSubjectIds.value.push(id)
    } else {
        assignedSubjectIds.value = assignedSubjectIds.value.filter(sid => sid !== id)
    }
}

const handleCancel = () => {
    isOpen.value = false
}

const handleSubmit = async () => {
    submitting.value = true
    try {
        await axios.post(`/teachers-subjects-assign/${props.teacherId}`, {
            subject_ids: assignedSubjectIds.value
        })
        message.success(t('msg_saved_success'))
        isOpen.value = false
        emit('success')
    } catch (err) {
        message.error(t('msg_op_failed'))
    } finally {
        submitting.value = false
    }
}
</script>






