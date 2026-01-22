<template>
    <a-modal v-model:open="isOpen" :title="form.id ? 'Edit Teacher' : 'Add New Teacher'" width="700px"
        @ok="handleSubmit" :confirmLoading="form.processing" @cancel="handleCancel">
        <a-form layout="vertical">
            <a-row :gutter="16">
                <!-- <a-col :span="12">
                    <a-form-item label="First Name" v-bind="validate('first_name')">
                        <a-input v-model:value="form.first_name" />
                    </a-form-item>
                </a-col>
                <a-col :span="12">
                    <a-form-item label="Last Name" v-bind="validate('last_name')">
                        <a-input v-model:value="form.last_name" />
                    </a-form-item>
                </a-col> -->
                <!-- <a-col :span="12">
                    <a-form-item label="Gender" v-bind="validate('gender')">
                        <a-select v-model:value="form.gender">
                            <a-select-option value="male">Male</a-select-option>
                            <a-select-option value="female">Female</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col> -->
                <!-- <a-col :span="12">
                    <a-form-item label="Date of Birth">
                        <a-date-picker v-model:value="form.dob" style="width: 100%" value-format="YYYY-MM-DD" />
                    </a-form-item>
                </a-col> -->
                <!-- <a-col :span="12">
                    <a-form-item label="Phone">
                        <a-input v-model:value="form.phone" />
                    </a-form-item>
                </a-col> -->
               <a-col :span="12">
                    <a-form-item label="តួនាទី" required>
                        <a-select v-model:value="form.position" placeholder="ជ្រើសរើសតួនាទី">
                            <a-select-option value="teacher">គ្រូបង្រៀន</a-select-option>
                            <a-select-option value="principal">នាយកសាលា</a-select-option>
                            <a-select-option value="head_of_department">ប្រធានផ្នែក</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>
                
                <a-col :span="12">
                    <a-form-item label="Teacher Code" v-bind="validate('code')">
                        <a-input v-model:value="form.code" />
                    </a-form-item>
                </a-col>
            </a-row>
        </a-form>
    </a-modal>
</template>

<script setup>
    import { ref, watch } from 'vue';
    import { useForm } from '@inertiajs/vue3';
    import { message } from 'ant-design-vue';

    const props = defineProps({
        open: Boolean,
        teacherData: Object // បើមាន data មកជាមួយ គឺវាទៅជា Edit
    });

    const emit = defineEmits(['update:open', 'success']);

    const isOpen = ref(false);

    // Form State
    const form = useForm({
        id: null,
        first_name: '',
        last_name: '',
        gender: 'male',
        dob: null,
        phone: '',
        position: 'teacher',
        code: ''
    });

    // តាមដានការបើក Modal និងបំពេញ Data បើជាការ Edit
    watch(() => props.open, (val) => {
        isOpen.value = val;
        if (val && props.teacherData) {
            form.id = props.teacherData.id;
            form.first_name = props.teacherData.user_information?.first_name || '';
            form.last_name = props.teacherData.user_information?.last_name || '';
            form.gender = props.teacherData.user_information?.gender || 'male';
            form.dob = props.teacherData.user_information?.dob || null;
            form.phone = props.teacherData.user_information?.phone || '';
            form.position = props.teacherData.position || 'teacher';
            form.code = props.teacherData.code || '';
        } else if (val) {
            form.reset();
        }
    });

    watch(isOpen, (val) => emit('update:open', val));

    // Helper validation
    const validate = (field) => form.errors[field] ? { validateStatus: 'error', help: form.errors[field] } : {};

    const handleCancel = () => {
        form.clearErrors();
        isOpen.value = false;
    };

    const handleSubmit = () => {
        const url = form.id ? `/teachers/${form.id}` : '/teachers';
        const method = form.id ? 'put' : 'post';

        form[method](url, {
            onSuccess: () => {
                message.success(form.id ? 'Updated successfully' : 'Created successfully');
                isOpen.value = false;
                emit('success');
            },
        });
    };
</script>