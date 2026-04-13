<template>
    <a-modal v-model:open="isOpen" :title="form.id ? t('edit_teacher') : t('add_new_teacher')" width="950px"
        @ok="handleSubmit" :confirmLoading="form.processing" @cancel="handleCancel" destroy-on-close>
        
        <a-tabs v-model:activeKey="activeTab" type="card">
            <!-- ─────── Tab: Personal ─────── -->
            <a-tab-pane key="personal">
                <template #tab>
                    <span><i class="fa-solid fa-user me-1" />{{ t('personal_info') }}</span>
                </template>

                <a-form layout="vertical">
                    <a-row :gutter="[24, 0]">
                        <!-- Avatar & Cover section (similar to StudentForm) -->
                        <a-col :xs="24" :md="6" class="flex flex-col items-center">
                            <ImageUploader
                                v-model="form.avatar"
                                label="Photo"
                                :preview="storage(form.avatar_url)"
                                @optimized="f => form.avatar = f"
                                style="width: 150px; height: 150px;"
                            />
                            <p class="mt-2 text-gray-400 text-xs text-center">{{ t('teacher_photo') }}</p>
                        </a-col>

                        <a-col :xs="24" :md="18">
                            <a-row :gutter="[12, 0]">
                                <a-col :xs="24" :sm="12" :md="8">
                                    <a-form-item :label="t('position')" required v-bind="validate('position')">
                                        <a-select v-model:value="form.position">
                                            <a-select-option value="teacher">{{ t('teacher') }}</a-select-option>
                                            <a-select-option value="principal">{{ t('principal') }}</a-select-option>
                                            <a-select-option value="head_of_department">{{ t('head_of_department') }}</a-select-option>
                                            <a-select-option value="vice_principal">{{ t('vice_principal') }}</a-select-option>
                                        </a-select>
                                    </a-form-item>
                                </a-col>

                                <a-col :xs="24" :sm="12" :md="8">
                                    <a-form-item :label="t('teacher_code')" required v-bind="validate('code')">
                                        <a-input v-model:value="form.code" />
                                    </a-form-item>
                                </a-col>

                                <a-col :xs="24" :sm="12" :md="8">
                                    <a-form-item :label="t('gender')" required v-bind="validate('gender')">
                                        <a-select v-model:value="form.gender">
                                            <a-select-option value="male">{{ t('male') }}</a-select-option>
                                            <a-select-option value="female">{{ t('female') }}</a-select-option>
                                        </a-select>
                                    </a-form-item>
                                </a-col>

                                <!-- Names -->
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
                                    <a-form-item :label="t('latin_last_name') + ' (EN)'" v-bind="validate('latin_last_name')">
                                        <a-input v-model:value="form.latin_last_name" style="text-transform: uppercase" />
                                    </a-form-item>
                                </a-col>
                                <a-col :xs="12" :md="12">
                                    <a-form-item :label="t('latin_first_name') + ' (EN)'" v-bind="validate('latin_first_name')">
                                        <a-input v-model:value="form.latin_first_name" style="text-transform: uppercase" />
                                    </a-form-item>
                                </a-col>

                                <a-col :xs="24" :sm="12" :md="8">
                                    <a-form-item :label="t('dob')" v-bind="validate('dob')">
                                        <a-date-picker v-model:value="form.dob" style="width: 100%" value-format="YYYY-MM-DD" />
                                    </a-form-item>
                                </a-col>

                                <a-col :xs="24" :sm="12" :md="8">
                                    <a-form-item :label="t('phone')" v-bind="validate('phone')">
                                        <a-input v-model:value="form.phone" />
                                    </a-form-item>
                                </a-col>

                                <a-col :xs="24" :sm="12" :md="8">
                                    <a-form-item :label="t('profession')" v-bind="validate('profession')">
                                        <a-input v-model:value="form.profession" />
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
                    <span><i class="fa-solid fa-location-dot me-1" />{{ t('address') }}</span>
                </template>

                <a-divider orientation="left">
                    <i class="fa-solid fa-house me-1 text-blue-500" />{{ t('current_address') }}
                </a-divider>
                <LocationSelector
                    :province="form.current_province" :district="form.current_district"
                    :commune="form.current_commune"   :village="form.current_village"
                    :detail="form.current_address"
                    @data="d => handleLocationUpdate('current', d)"
                />
                <a-form-item>
                    <template #label><i class="fa-solid fa-map-pin me-1 text-blue-400" />{{ t('current_address_detail') }}</template>
                    <a-textarea v-model:value="form.current_address" :rows="2" />
                </a-form-item>

                <a-divider orientation="left">
                    <i class="fa-solid fa-baby me-1 text-purple-500" />{{ t('birth_place') }}
                </a-divider>
                <LocationSelector
                    :province="form.birth_province" :district="form.birth_district"
                    :commune="form.birth_commune"   :village="form.birth_village"
                    :detail="form.birth_address"
                    @data="d => handleLocationUpdate('birth', d)"
                />
                <a-form-item>
                    <template #label><i class="fa-solid fa-map-pin me-1 text-purple-400" />{{ t('birth_address_detail') }}</template>
                    <a-textarea v-model:value="form.birth_address" :rows="2" />
                </a-form-item>
            </a-tab-pane>

            <!-- ─────── Tab: Profile Media ─────── -->
            <a-tab-pane key="media">
                <template #tab>
                    <span><i class="fa-solid fa-image me-1" />{{ t('media') }}</span>
                </template>

                <a-form layout="vertical">
                    <a-row :gutter="[24, 24]">
                        <a-col :xs="24" :md="24">
                            <a-form-item :label="t('cover_photo')">
                                <ImageUploader
                                    v-model="form.cover"
                                    name-prefix="cover"
                                    :preview="storage(form.cover_url)"
                                    @optimized="f => form.cover = f"
                                    style="width: 100%; height: 200px;"
                                />
                            </a-form-item>
                        </a-col>
                    </a-row>
                </a-form>
            </a-tab-pane>
        </a-tabs>

        <template #footer>
            <a-button @click="handleCancel">{{ t('cancel') }}</a-button>
            <a-button type="primary" :loading="form.processing" @click="handleSubmit">
                {{ form.id ? t('update') : t('save') }}
            </a-button>
        </template>
    </a-modal>
</template>

<script setup>
import { ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { message } from 'ant-design-vue';
import { useI18n } from 'vue-i18n';
import ImageUploader from '@/Pages/ImageUploader.vue'
import LocationSelector from '@/Pages/components/LocationSelector.vue'

const { t } = useI18n();

const props = defineProps({
    open: Boolean,
    teacherData: Object
});

const emit = defineEmits(['update:open', 'success']);

const isOpen   = ref(false);
const activeTab = ref('personal');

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
    
    // Addresses
    birth_address:    '',
    birth_province:   '', birth_district: '', birth_commune: '', birth_village: '',
    current_address:  '',
    current_province: '', current_district: '', current_commune: '', current_village: '',

    // Media
    avatar: null, avatar_url: null,
    cover:  null, cover_url:  null,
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
        form.avatar_url = ui.avatar || null;
        form.cover_url  = ui.cover || null;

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
const validate = (field) => form.errors[field] ? { validateStatus: 'error', help: form.errors[field] } : {};

const handleCancel = () => {
    form.clearErrors();
    isOpen.value = false;
};

const handleSubmit = () => {
    const url = form.id ? `/teachers/${form.id}` : '/teachers';
    
    if (form.id) {
        // Use method spoofing for updates with files
        form.transform((data) => ({
            ...data,
            _method: 'PUT'
        })).post(url, {
            forceFormData: true,
            onSuccess: () => {
                message.success(t('msg_op_success'));
                isOpen.value = false;
                emit('success');
            },
            onError: () => message.error(t('msg_op_failed'))
        });
    } else {
        form.post(url, {
            onSuccess: () => {
                message.success(t('msg_op_success'));
                isOpen.value = false;
                emit('success');
            },
            onError: () => message.error(t('msg_op_failed'))
        });
    }
};
</script>