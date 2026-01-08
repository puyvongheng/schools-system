<template>
    <a-modal :open="open" title="Assign Subjects" @ok="submit" @cancel="close" :confirm-loading="form.processing"
        destroy-on-close>
        <div v-if="teacher" class="mb-3">
            Assigning to:
            <b>{{ teacher.last_name }} {{ teacher.name }}</b>
        </div>

        <a-form layout="vertical">
            <a-form-item label="Select Subjects">
                <a-select v-model:value="form.subject_ids" mode="multiple" placeholder="Select subjects..."
                    style="width: 100%" :options="subjectOptions" :filter-option="filterOption" :loading="loading" />
            </a-form-item>
        </a-form>
    </a-modal>
</template>

<script setup>
    import { ref, computed, watch } from 'vue'
    import { useForm } from '@inertiajs/vue3'
    import axios from 'axios'
    import { message } from 'ant-design-vue'

    const props = defineProps({
        open: Boolean,
        teacherId: Number
    })

    const emit = defineEmits(['close', 'success'])

    const form = useForm({
        teacher_id: null,
        subject_ids: []
    })

    const teacher = ref(null)
    const subjects = ref([])
    const loading = ref(false)

    const subjectOptions = computed(() =>
        subjects.value.map(s => ({
            label: `${s.name} (${s.code})`,
            value: s.id
        }))
    )

    const filterOption = (input, option) =>
        option.label.toLowerCase().includes(input.toLowerCase())

    // Watch teacherId or modal open to fetch subjects
    watch(
        () => [props.open, props.teacherId],
        async ([open, teacherId]) => {
            if (open && teacherId) {
                loading.value = true
                try {
                    const { data } = await axios.get(`/teachers/${teacherId}/subjects`)
                    teacher.value = data.teacher
                    subjects.value = data.subjects
                    form.teacher_id = teacherId
                    form.subject_ids = data.subjects.filter(s => s.assigned).map(s => s.id)
                } catch (e) {
                    message.error('Failed to fetch subjects')
                } finally {
                    loading.value = false
                }
            }
        },
        { immediate: true }
    )

const submit = async () => {
    if (!form.teacher_id) {
        message.error('No teacher selected')
        return
    }

    try {
        const response = await form.post(`/teachers/${form.teacher_id}/assign-subjects`, {
            preserveScroll: true,
            onSuccess: (page) => {
                message.success(page.props?.flash?.success || 'Subjects assigned successfully')
                emit('success') // notify parent
                emit('close')   // close modal
            },
            onError: (errors) => {
                message.error('Failed to assign subjects')
                console.error(errors)
            }
        })
    } catch (error) {
        console.error(error)
        message.error('An unexpected error occurred')
    }
}



    const close = () => emit('close')
</script>
