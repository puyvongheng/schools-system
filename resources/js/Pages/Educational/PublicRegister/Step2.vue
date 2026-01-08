<template>
    <a-card title="Step 2: Applicant Info">
        <a-form @finish="submit">
            <a-input v-model:value="form.full_name_kh" placeholder="Full Name KH" />
            <a-select v-model:value="form.gender">
                <a-select-option value="male">Male</a-select-option>
                <a-select-option value="female">Female</a-select-option>
            </a-select>

            <a-button type="primary" html-type="submit">Next</a-button>
        </a-form>
    </a-card>
</template>

<script setup>
    import { useForm } from '@inertiajs/vue3'
    const props = defineProps({ user: Object })

    const form = useForm({
        full_name_kh: '',
        gender: '',
        dob: '',
        major_degree_level_id: null,
        shift_id: null,
    })

    const submit = () => {
        form.post(`/public-register/step-2/${props.user.id}`)
    }
</script>
