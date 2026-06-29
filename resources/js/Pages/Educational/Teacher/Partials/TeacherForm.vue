<template>
    <a-drawer v-model:open="isOpen" :title="form.id ? t('edit_teacher') : t('add_new_teacher')" width="min(100vw, 900px)"
        @ok="handleSubmit" :confirmLoading="form.processing" @cancel="handleCancel" destroy-on-close>
     
        
  <template #extra>
                    <a-space>
                        <Btn @click="handleCancel" :text="t('cancel')" />
                        <Btn 
                            type="primary" 
                            :loading="form.processing" 
                            @click="handleSubmit"
                            :text="form.id ? t('update') : t('save')"
                            :gradient="form.id ? 'primary' : 'success'"
                        />
                    </a-space>
                </template>
        
        
        <a-tabs v-model:activeKey="activeTab">
            <!-- ─────── Tab: Personal ─────── -->
            <a-tab-pane key="personal">
                <template #tab>
                    <span>{{ t('personal_info') }}</span>
                </template>

                <a-form layout="vertical">
                    <a-row :gutter="[24, 0]">
                        <!-- Avatar & Cover section (similar to StudentForm) -->
                        <a-col :xs="24" :md="6" class="flex flex-col items-center">
                            <a-form-item v-bind="validate('avatar')" :required="!canSkipValidation">
                                <ImageUploader
                                    v-model="form.avatar"
                                    label="Photo"
                                    :preview="storage(form.avatar_url)"
                                    @optimized="f => form.avatar = f"
                                    style="width: 150px; height: 150px;"
                                />
                            </a-form-item>
                            <p class="mt-2 text-gray-400 text-xs text-center">{{ t('teacher_photo') }}</p>
                        </a-col>

                        <a-col :xs="24" :md="18">
                            <a-row :gutter="[12, 0]">
                                <a-col :xs="24" :sm="12" :md="8">
                                    <a-form-item :label="t('position')" required v-bind="validate('position')">
                                        <a-select v-model:value="form.position">
                                            <a-select-option value="rector">{{ t('rector') || 'Rector' }}</a-select-option>
                                            <a-select-option value="vice_rector">{{ t('vice_rector') || 'Vice Rector' }}</a-select-option>
                                            <a-select-option value="dean">{{ t('dean') || 'Dean' }}</a-select-option>
                                            <a-select-option value="head_of_department">{{ t('head_of_department') }}</a-select-option>
                                            <a-select-option value="teacher">{{ t('teacher') }}</a-select-option>
                                        </a-select>
                                    </a-form-item>
                                </a-col>

                                <a-col :xs="24" :sm="12" :md="8">
                                    <a-form-item :label="t('teacher_code')" required v-bind="validate('code')">
                                        <a-input v-model:value="form.code" />
                                    </a-form-item>
                                </a-col>

                                <a-col :xs="24" :sm="12" :md="8">
                                    <a-form-item :label="t('department')" required v-bind="validate('departments_id')">
                                        <a-select v-model:value="form.departments_id" :placeholder="t('ph_select_department')">
                                            <a-select-option v-for="f in departments" :key="f.id" :value="f.id">
                                                {{ f.name }}
                                            </a-select-option>
                                        </a-select>
                                    </a-form-item>
                                </a-col>

                                <a-col :xs="12" :md="12">
                                    <a-form-item :label="t('last_name') + ' (ខ្មែរ)'" required v-bind="validate('last_name')">
                                        <a-input v-model:value="form.last_name" />
                                    </a-form-item>
                                </a-col>
                                <a-col :xs="12" :md="12">
                                    <a-form-item :label="t('first_name') + ' (ខ្មែរ)'" required v-bind="validate('first_name')">
                                        <a-input v-model:value="form.first_name" />
                                    </a-form-item>
                                </a-col>

                                <a-col :xs="12" :md="12">
                                    <a-form-item :label="t('latin_last_name') + ' (EN)'" required v-bind="validate('latin_last_name')">
                                        <a-input v-model:value="form.latin_last_name" style="text-transform: uppercase" />
                                    </a-form-item>
                                </a-col>
                                <a-col :xs="12" :md="12">
                                    <a-form-item :label="t('latin_first_name') + ' (EN)'" required v-bind="validate('latin_first_name')">
                                        <a-input v-model:value="form.latin_first_name" style="text-transform: uppercase" />
                                    </a-form-item>
                                </a-col>

                                <a-col :xs="12" :md="8">
                                    <a-form-item :label="t('gender')" v-bind="validate('gender')" :required="!canSkipValidation">
                                        <a-select v-model:value="form.gender">
                                            <a-select-option value="male">{{ t('male') }}</a-select-option>
                                            <a-select-option value="female">{{ t('female') }}</a-select-option>
                                        </a-select>
                                    </a-form-item>
                                </a-col>

                                <a-col :xs="12" :md="8">
                                    <a-form-item :label="t('dob')" v-bind="validate('dob')" :required="!canSkipValidation">
                                        <a-date-picker v-model:value="form.dob" style="width: 100%" value-format="YYYY-MM-DD" />
                                    </a-form-item>
                                </a-col>

                                <a-col :xs="12" :md="8">
                                    <a-form-item :label="t('phone')" v-bind="validate('phone')" :required="!canSkipValidation">
                                        <a-input v-model:value="form.phone" />
                                    </a-form-item>
                                </a-col>

                                <a-col :xs="24" :md="24">
                                    <a-form-item :label="t('profession')" v-bind="validate('profession')">
                                        <a-select
                                            v-model:value="professionValues"
                                            mode="tags"
                                            style="width: 100%"
                                            :token-separators="[',', '|']"
                                            :placeholder="t('profession') + ' (ជ្រើស ឬបញ្ចូលថ្មី)'"
                                            :options="professionOptions"
                                            :max-tag-count="1"
                                            @change="handleProfessionChange"
                                        />
                                    </a-form-item>
                                </a-col>
                            </a-row>
                        </a-col>
                    </a-row>
                </a-form>
            </a-tab-pane>

            <!-- ─────── Tab: Address ─────── -->
            <a-tab-pane key="address">
                <template #tab>
                    <span>{{ t('address') }}</span>
                </template>

                <a-divider orientation="left">
                    {{ t('current_address') }}
                </a-divider>
                <LocationSelector
                    :province="form.current_province" :district="form.current_district"
                    :commune="form.current_commune"   :village="form.current_village"
                    :detail="form.current_address"
                    @data="d => handleLocationUpdate('current', d)"
                />
                <a-form-item :label="t('current_address_detail')" v-bind="validate('current_address')" :required="!canSkipValidation">
                    <a-textarea v-model:value="form.current_address" :rows="2" />
                </a-form-item>

                <a-divider orientation="left">
                    {{ t('birth_place') }}
                </a-divider>
                <LocationSelector
                    :province="form.birth_province" :district="form.birth_district"
                    :commune="form.birth_commune"   :village="form.birth_village"
                    :detail="form.birth_address"
                    @data="d => handleLocationUpdate('birth', d)"
                />
                <a-form-item :label="t('birth_address_detail')" v-bind="validate('birth_address')" :required="!canSkipValidation">
                    <a-textarea v-model:value="form.birth_address" :rows="2" />
                </a-form-item>
            </a-tab-pane>
        </a-tabs>

  
    </a-drawer>
</template>

<script setup>
import { ref, watch, computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { message } from 'ant-design-vue';
import { useI18n } from 'vue-i18n';
import { usePermission } from '@/Pages/Permissions/usePermission.js'
import ImageUploader from '@/Pages/ImageUploader.vue'
import LocationSelector from '@/Pages/components/LocationSelector.vue'
import Btn from '@/Pages/components/buttons/Btn.vue'

const { t } = useI18n();
const { hasPermission } = usePermission()
const canSkipValidation = computed(() => hasPermission('academic.teachers.bypass_validation'))

const props = defineProps({
    open: Boolean,
    teacherData: Object,
    departments: Array
});

const emit = defineEmits(['update:open', 'success']);

const isOpen   = ref(false);
const activeTab = ref('personal');

// Profession options — predefined list + allow custom
const professionOptions = [
    { value: 'គ្រូបង្រៀន (Teacher)' },
    { value: 'សាស្ត្រាចារ្យ (Lecturer)' },
    { value: 'ប្រធានដេប៉ាតឺម៉ង់ (Head of Department)' },
    { value: 'នាយករង (Vice Principal)' },
    { value: 'នាយក (Principal)' },
    { value: 'អ្នកស្រាវជ្រាវ (Researcher)' },
    { value: 'វិស្វករ (Engineer)' },
    { value: 'គណនេយ្យករ (Accountant)' },
    { value: 'វេជ្ជបណ្ឌិត (Doctor)' },
    { value: 'មេធាវី (Lawyer)' },
];

// Bridge: form.profession is a single string; a-select mode="tags" uses array
const professionValues = computed({
    get() {
        return form.profession ? [form.profession] : [];
    },
    set(val) {
        // Take only the last entered value
        form.profession = val.length > 0 ? val[val.length - 1] : '';
    },
});

const handleProfessionChange = (val) => {
    // Keep only 1 value — the most recent
    if (val.length > 1) {
        professionValues.value = [val[val.length - 1]];
    }
};

const form = useForm({
    id: null,
    first_name: '',
    last_name: '',
    latin_first_name: '',
    latin_last_name: '',
    gender: 'male',
    dob: null,
    phone: '',
    profession: '',
    position: 'teacher',
    code: '',
    departments_id: null,
    
    // Addresses
    birth_address:    '',
    birth_province:   '', birth_district: '', birth_commune: '', birth_village: '',
    current_address:  '',
    current_province: '', current_district: '', current_commune: '', current_village: '',

    // Media
    avatar: null, avatar_url: null,
});

watch(() => props.open, (val) => {
    isOpen.value = val;
    if (val && props.teacherData) {
        const ui = props.teacherData.user_information || {};
        form.id = props.teacherData.id;
        form.first_name = ui.first_name || '';
        form.last_name = ui.last_name || '';
        form.latin_first_name = ui.latin_first_name || '';
        form.latin_last_name = ui.latin_last_name || '';
        form.gender = ui.gender || 'male';
        form.dob = ui.dob || null;
        form.phone = ui.phone || '';
        form.profession = ui.profession || '';
        form.position = props.teacherData.position || 'teacher';
        form.code = props.teacherData.code || '';
        form.departments_id = props.teacherData.departments_id || null;
        form.avatar_url = ui.avatar || null;

        // Addresses
        const ca = ui.current_address || {}
        form.current_address  = ca.address_line1 || ''
        form.current_province = ca.province || ''
        form.current_district = ca.district || ''
        form.current_commune  = ca.commune  || ''
        form.current_village  = ca.village  || ''

        const ba = ui.birth_address || {}
        form.birth_address  = ba.address_line1 || ''
        form.birth_province = ba.province || ''
        form.birth_district = ba.district || ''
        form.birth_commune  = ba.commune  || ''
        form.birth_village  = ba.village  || ''

    } else if (val) {
        form.reset();
        activeTab.value = 'personal';
    }
});

watch(isOpen, (val) => emit('update:open', val));

const handleLocationUpdate = (type, data) => {
    const pfx = type === 'current' ? 'current' : 'birth'
    form[`${pfx}_province`] = data.province
    form[`${pfx}_district`] = data.district
    form[`${pfx}_commune`]  = data.commune
    form[`${pfx}_village`]  = data.village
    form[`${pfx}_address`]  = data.detail
}

const storage = p => p ? `/storage/${p}` : null
const validate = (field) => form.errors[field] ? { validateStatus: 'error', help: Array.isArray(form.errors[field]) ? form.errors[field][0] : form.errors[field] } : {};

const validateBeforeSubmit = () => {
    form.clearErrors()
    const errors = {}
    const requiredMsg = t('msg_required')

    if (!form.position) errors.position = requiredMsg
    if (!form.code)     errors.code     = requiredMsg
    if (!form.departments_id) errors.departments_id = requiredMsg
    if (!form.first_name)        errors.first_name        = requiredMsg
    if (!form.last_name)         errors.last_name         = requiredMsg
    if (!form.latin_first_name)  errors.latin_first_name  = requiredMsg
    if (!form.latin_last_name)   errors.latin_last_name   = requiredMsg
    if (!canSkipValidation.value) {
        if (!form.gender)            errors.gender            = requiredMsg
        if (!form.dob)               errors.dob               = requiredMsg
        if (!form.phone)             errors.phone             = requiredMsg
        
        // Media
        if (!form.avatar && !form.avatar_url) errors.avatar = requiredMsg

        // Addresses
        if (!form.current_province) errors.current_province = requiredMsg
        if (!form.current_address)  errors.current_address  = requiredMsg
        if (!form.birth_province)   errors.birth_province   = requiredMsg
        if (!form.birth_address)    errors.birth_address    = requiredMsg
    }

    // Regex checks
    const khmerRegex = /^[\u1780-\u17FF\s]+$/
    const latinRegex = /^[A-Za-z\s]+$/

    if (form.first_name && !khmerRegex.test(form.first_name)) {
        errors.first_name = t('regex_khmer')
    }
    if (form.last_name && !khmerRegex.test(form.last_name)) {
        errors.last_name = t('regex_khmer')
    }
    if (form.latin_first_name && !latinRegex.test(form.latin_first_name)) {
        errors.latin_first_name = t('regex_latin')
    }
    if (form.latin_last_name && !latinRegex.test(form.latin_last_name)) {
        errors.latin_last_name = t('regex_latin')
    }

    if (Object.keys(errors).length > 0) {
        form.setError(errors)
        
        // Jump to tab
        if (errors.first_name || errors.last_name || errors.position || errors.code || errors.gender || errors.dob || errors.phone || errors.avatar) {
            activeTab.value = 'personal'
        } else if (errors.current_province || errors.current_address || errors.birth_province || errors.birth_address) {
            activeTab.value = 'address'
        }

        message.error(t('msg_correct_errors'))
        return false
    }
    return true
}

const handleCancel = () => {
    form.clearErrors();
    isOpen.value = false;
};

const handleSubmit = () => {
    if (!validateBeforeSubmit()) return
    const url = form.id ? `/teachers/${form.id}` : '/teachers';
    
    if (form.id) {
        // Use method spoofing for updates with files
        form.transform((data) => ({
            ...data,
            _method: 'PUT'
        })).post(url, {
            forceFormData: true,
            onSuccess: () => {
            
                isOpen.value = false;
                emit('success');
            },
            onError: () => message.error(t('msg_op_failed'))
        });
    } else {
        form.post(url, {
            onSuccess: () => {
                isOpen.value = false;
                emit('success');
            },
            onError: () => message.error(t('msg_op_failed'))
        });
    }
};
</script>





