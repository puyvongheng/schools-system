<script setup>
    import { useForm } from '@inertiajs/vue3'
    import { message } from 'ant-design-vue'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

    // Props
    defineProps({
        school_id: Number,
    })

    // Inertia form with full UserInformation fields
    const form = useForm({
        code: '',
        position: 'student', // optional if you want positions

        // UserInformation fields
        first_name: '',
        last_name: '',
        latin_first_name: '',
        latin_last_name: '',
        gender: 'male',
        dob: null, // YYYY-MM-DD
        avatar: null,
        cover: null,
    })

    // File upload handlers
    const onAvatarChange = (file) => { form.avatar = file }
    const onCoverChange = (file) => { form.cover = file }

    // Submit handler
    // Submit handler
    const submitForm = () => {
        // Convert dob to YYYY-MM-DD string if it's a Moment/dayjs object
        let payload = { ...form }
        if (payload.dob && payload.dob.format) {
            payload.dob = payload.dob.format('YYYY-MM-DD')
        }

        form.post(route('students.store'), {
            data: payload,
            onSuccess: () => message.success('Student created successfully.'),
            onError: () => message.error('Please check your inputs'),
        })
    }
    
</script>

<template>
    <AuthenticatedLayout :header-title="'/students/create'">


        ddddddddd
        <div class="p-6 max-w-3xl mx-auto  shadow rounded-lg">

            <a-form layout="vertical" @submit.prevent="submitForm">
                <!-- Student Code -->
                <a-form-item label="Student Code" :help="form.errors.code">
                    <a-input v-model:value="form.code" placeholder="Enter student code" />
                </a-form-item>

                <hr class="my-4" />

                <!-- User Information -->
                <a-form-item label="First Name" :help="form.errors.first_name">
                    <a-input v-model:value="form.first_name" placeholder="First name" />
                </a-form-item>

                <a-form-item label="Last Name" :help="form.errors.last_name">
                    <a-input v-model:value="form.last_name" placeholder="Last name" />
                </a-form-item>

                <a-form-item label="Latin First Name" :help="form.errors.latin_first_name">
                    <a-input v-model:value="form.latin_first_name" placeholder="Latin first name" />
                </a-form-item>

                <a-form-item label="Latin Last Name" :help="form.errors.latin_last_name">
                    <a-input v-model:value="form.latin_last_name" placeholder="Latin last name" />
                </a-form-item>

                <a-form-item label="Gender" :help="form.errors.gender">
                    <a-select v-model:value="form.gender" style="width: 100%">
                        <a-select-option value="male">Male</a-select-option>
                        <a-select-option value="female">Female</a-select-option>
                        <a-select-option value="other">Other</a-select-option>
                    </a-select>
                </a-form-item>

                <a-form-item label="Date of Birth" :help="form.errors.dob">
                    <a-date-picker v-model:value="form.dob" style="width: 100%" format="YYYY-MM-DD"
                        value-format="YYYY-MM-DD"/>
                </a-form-item>



                <a-form-item label="Avatar" :help="form.errors.avatar">
                    <a-upload :before-upload="(file) => { onAvatarChange(file); return false }"
                        :show-upload-list="false">
                        <a-button>Select Avatar</a-button>
                    </a-upload>
                    <div v-if="form.avatar">{{ form.avatar.name }}</div>
                </a-form-item>

                <a-form-item label="Cover" :help="form.errors.cover">
                    <a-upload :before-upload="(file) => { onCoverChange(file); return false }"
                        :show-upload-list="false">
                        <a-button>Select Cover</a-button>
                    </a-upload>
                    <div v-if="form.cover">{{ form.cover.name }}</div>
                </a-form-item>

                <div class="flex justify-end space-x-2 mt-4">
                    <a-button @click="$inertia.visit(route('students.index'))">Cancel</a-button>
                    <a-button type="primary" @click="submitForm" :loading="form.processing">Save</a-button>
                </div>
            </a-form>
        </div>

        <pre>
            {{ form }}
        </pre>
    </AuthenticatedLayout>
</template>
