<script setup>
    import { useForm } from '@inertiajs/vue3';
    import { message } from 'ant-design-vue';
    import { UploadOutlined, SaveOutlined, SendOutlined } from '@ant-design/icons-vue';
    import dayjs from 'dayjs';

    const props = defineProps({
        majors: Array,
        shifts: Array,
        applicant: Object,
        auth_user: Object,
    });

    const form = useForm({
        id: props.applicant?.id || null,
        // Auth
        email: props.auth_user?.email || '',
        password: '',
        password_confirmation: '',
        // Personal
        full_name_kh: props.applicant?.full_name_kh || '',
        full_name_en: props.applicant?.full_name_en || '',
        gender: props.applicant?.gender || 'male',
        dob: props.applicant?.dob || null,
        major_degree_level_id: props.applicant?.major_degree_level_id || undefined,
        shift_id: props.applicant?.shift_id || undefined,
        // Contact
        emergency_phone: props.applicant?.details?.emergency_phone || '',
        father_name_kh: props.applicant?.details?.father_name_kh || '',
        current_province: props.applicant?.details?.current_province || '',
        // Files
        photo: null,
        high_school_diploma_image: null,
    });

    const currentPhotoUrl = props.applicant?.photo ? `/storage/${props.applicant.photo}` : null;

    // Handle File Select
    const handlePhotoChange = ({ file }) => { form.photo = file.originFileObj || file; };
    const handleDiplomaChange = ({ file }) => { form.high_school_diploma_image = file.originFileObj || file; };

    const submit = (isDraft) => {
        form.transform((data) => ({
            ...data,
            is_draft: isDraft ? 1 : 0,
            // Fix Date format
            dob: data.dob ? (typeof data.dob === 'string' ? data.dob : dayjs(data.dob).format('YYYY-MM-DD')) : null,
            // Handle undefined Selects
            major_degree_level_id: data.major_degree_level_id || null,
            shift_id: data.shift_id || null,
        })).post(route('educational.public-register.store'), {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: () => message.success(isDraft ? 'Draft Saved' : 'Submitted!'),
            onError: () => message.error('Validation failed. See details above.'),
        });
    };
</script>

<template>
    <div class="min-h-screen bg-gray-50 py-10 px-4">
        <div class="max-w-4xl mx-auto bg-white rounded-xl shadow-lg overflow-hidden">
            <div class="bg-blue-600 px-8 py-6 text-white font-bold text-2xl">
                Online Registration
            </div>

            <a-form layout="vertical" class="p-8">

                <!-- ERROR SUMMARY -->
                <div v-if="Object.keys(form.errors).length > 0" class="mb-6 bg-red-50 border-l-4 border-red-500 p-4">
                    <h3 class="text-red-800 font-bold">Please fix the following errors:</h3>
                    <ul class="list-disc pl-5 mt-2 text-red-700">
                        <li v-for="(error, key) in form.errors" :key="key">{{ error }}</li>
                    </ul>
                </div>

                <!-- 1. Account (Guest Only) -->
                <div v-if="!auth_user" class="bg-yellow-50 p-4 rounded mb-6 border border-yellow-200">
                    <h3 class="font-bold text-gray-700 mb-4">Create Account</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <a-form-item label="Email" :validate-status="form.errors.email ? 'error' : ''"
                            :help="form.errors.email">
                            <a-input v-model:value="form.email" />
                        </a-form-item>
                        <a-form-item label="Password" :validate-status="form.errors.password ? 'error' : ''"
                            :help="form.errors.password">
                            <a-input-password v-model:value="form.password" />
                        </a-form-item>
                        <a-form-item label="Confirm Password">
                            <a-input-password v-model:value="form.password_confirmation" />
                        </a-form-item>
                    </div>
                </div>

                <!-- 2. Personal Info -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="md:col-span-2">
                        <a-form-item label="Photo" :validate-status="form.errors.photo ? 'error' : ''"
                            :help="form.errors.photo">
                            <a-upload list-type="picture-card" :show-upload-list="false" :before-upload="() => false"
                                @change="handlePhotoChange">
                                <img v-if="form.photo" :src="URL.createObjectURL(form.photo)"
                                    class="w-full h-full object-cover" />
                                <img v-else-if="currentPhotoUrl" :src="currentPhotoUrl"
                                    class="w-full h-full object-cover" />
                                <div v-else><upload-outlined /> Upload</div>
                            </a-upload>
                        </a-form-item>
                    </div>

                    <a-form-item label="Full Name (Khmer)" required
                        :validate-status="form.errors.full_name_kh ? 'error' : ''" :help="form.errors.full_name_kh">
                        <a-input v-model:value="form.full_name_kh" />
                    </a-form-item>

                    <a-form-item label="Full Name (English)" required
                        :validate-status="form.errors.full_name_en ? 'error' : ''" :help="form.errors.full_name_en">
                        <a-input v-model:value="form.full_name_en" class="uppercase" />
                    </a-form-item>

                    <a-form-item label="Gender" required :validate-status="form.errors.gender ? 'error' : ''"
                        :help="form.errors.gender">
                        <a-select v-model:value="form.gender">
                            <a-select-option value="male">Male</a-select-option>
                            <a-select-option value="female">Female</a-select-option>
                        </a-select>
                    </a-form-item>

                    <a-form-item label="Date of Birth" required :validate-status="form.errors.dob ? 'error' : ''"
                        :help="form.errors.dob">
                        <a-date-picker v-model:value="form.dob" value-format="YYYY-MM-DD" format="DD-MM-YYYY"
                            style="width: 100%" />
                    </a-form-item>

                    <a-form-item label="Major" required
                        :validate-status="form.errors.major_degree_level_id ? 'error' : ''"
                        :help="form.errors.major_degree_level_id">
                        <a-select v-model:value="form.major_degree_level_id" placeholder="Select Major">
                            <a-select-option v-for="m in majors" :key="m.id" :value="m.id">{{ m.name_kh
                                }}</a-select-option>
                        </a-select>
                    </a-form-item>

                    <a-form-item label="Shift" required :validate-status="form.errors.shift_id ? 'error' : ''"
                        :help="form.errors.shift_id">
                        <a-select v-model:value="form.shift_id" placeholder="Select Shift">
                            <a-select-option v-for="s in shifts" :key="s.id" :value="s.id">{{ s.name_kh
                                }}</a-select-option>
                        </a-select>
                    </a-form-item>

                    <a-form-item label="Phone" required :validate-status="form.errors.emergency_phone ? 'error' : ''"
                        :help="form.errors.emergency_phone">
                        <a-input v-model:value="form.emergency_phone" />
                    </a-form-item>

                    <a-form-item label="Current Province" required
                        :validate-status="form.errors.current_province ? 'error' : ''"
                        :help="form.errors.current_province">
                        <a-input v-model:value="form.current_province" />
                    </a-form-item>
                </div>

                <div class="flex justify-end gap-4 mt-6 border-t pt-6">
                    <a-button @click="submit(true)" :loading="form.processing">Save Draft</a-button>
                    <a-button type="primary" @click="submit(false)" :loading="form.processing">Submit
                        Application</a-button>
                </div>

            </a-form>
        </div>
    </div>
</template>