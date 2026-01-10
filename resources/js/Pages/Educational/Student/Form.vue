<template>
    <a-card :title="modeTitle" bordered>
        <a-form layout="vertical" @submit.prevent="submit">

            <!-- ================= BASIC INFO ================= -->
            <a-row :gutter="[16, 16]">

                <a-col :span="8">
                    <a-form-item label="Code">
                        <a-input v-model:value="form.code" />
                    </a-form-item>
                </a-col>

                <a-col :span="8">
                    <a-form-item label="First Name">
                        <a-input v-model:value="form.first_name" />
                    </a-form-item>
                </a-col>

                <a-col :span="8">
                    <a-form-item label="Last Name">
                        <a-input v-model:value="form.last_name" />
                    </a-form-item>
                </a-col>

            </a-row>

            <a-row :gutter="[16, 16]">
                <a-col :span="8">
                    <a-form-item label="Gender">
                        <a-select v-model:value="form.gender">
                            <a-select-option value="male">Male</a-select-option>
                            <a-select-option value="female">Female</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>

                <a-col :span="8">
                    <a-form-item label="Phone">
                        <a-input v-model:value="form.phone" />
                    </a-form-item>
                </a-col>
            </a-row>

            <!-- ================= PARENTS ================= -->
            <a-divider>Parents</a-divider>

            <a-card size="small" title="Mother">
                <a-row :gutter="8">
                    <a-col :span="8">
                        <a-input v-model:value="form.parents.mom.first_name" placeholder="First Name" />
                    </a-col>
                    <a-col :span="8">
                        <a-input v-model:value="form.parents.mom.last_name" placeholder="Last Name" />
                    </a-col>
                    <a-col :span="8">
                        <a-input v-model:value="form.parents.mom.phone" placeholder="Phone" />
                    </a-col>
                </a-row>
            </a-card>

            <a-card size="small" title="Father" class="mt-3">
                <a-row :gutter="8">
                    <a-col :span="8">
                        <a-input v-model:value="form.parents.dad.first_name" placeholder="First Name" />
                    </a-col>
                    <a-col :span="8">
                        <a-input v-model:value="form.parents.dad.last_name" placeholder="Last Name" />
                    </a-col>
                    <a-col :span="8">
                        <a-input v-model:value="form.parents.dad.phone" placeholder="Phone" />
                    </a-col>
                </a-row>
            </a-card>

            <!-- ================= ACTION ================= -->
            <a-button type="primary" html-type="submit" class="mt-4">
                Update Student
            </a-button>

        </a-form>
    </a-card>
</template>

<script setup>
    import { reactive, computed, watch } from 'vue'
    import { router } from '@inertiajs/vue3'
    import { message } from 'ant-design-vue'

    /* ================= PROPS ================= */
    const props = defineProps({
        student: Object,
        mode: String
    })

    /* ================= FORM ================= */
    const form = reactive({
        code: '',
        first_name: '',
        last_name: '',
        gender: 'male',
        phone: '',

        parents: {
            mom: { first_name: '', last_name: '', phone: '' },
            dad: { first_name: '', last_name: '', phone: '' }
        }
    })

    /* ================= HYDRATE ================= */
    watch(
        () => props.student,
        s => {
            if (!s) return

            form.code = s.code
            form.first_name = s.user_information.first_name
            form.last_name = s.user_information.last_name
            form.gender = s.user_information.gender
            form.phone = s.user_information.phone

            form.parents.mom.first_name = s.mom?.user_information?.first_name ?? ''
            form.parents.mom.last_name = s.mom?.user_information?.last_name ?? ''
            form.parents.mom.phone = s.mom?.user_information?.phone ?? ''

            form.parents.dad.first_name = s.dad?.user_information?.first_name ?? ''
            form.parents.dad.last_name = s.dad?.user_information?.last_name ?? ''
            form.parents.dad.phone = s.dad?.user_information?.phone ?? ''
        },
        { immediate: true }
    )

    /* ================= SUBMIT ================= */
    const submit = () => {
        router.put(
            `/students/${props.student.id}`,
            form,
            {
                onSuccess: () => message.success('Student updated')
            }
        )
    }

    /* ================= TITLE ================= */
    const modeTitle = computed(() =>
        props.mode === 'edit' ? 'Edit Student' : 'Create Student'
    )
</script>
