<template>
    <a-card :title="modeTitle" :bordered="false" class="w-full">
        <a-form layout="vertical">

            <!-- AVATAR -->
            <div class="flex flex-col items-center mb-6">
                <ImageUploader v-model="form.avatar" name-prefix="avatar" :preview="avatarPreview" style="width:120px"
                    @optimized="(file) => (form.avatar = file)" />
                <small v-if="form.errors.avatar" class="text-red-500 mt-1">
                    {{ form.errors.avatar }}
                </small>
            </div>

            <!-- FIRST / LAST NAME -->
            <a-row :gutter="16">
                <a-col :xs="24" :md="12">
                    <a-form-item :label="t('first_name')" :validate-status="form.errors.first_name ? 'error' : ''"
                        :help="form.errors.first_name">
                        <a-input v-model:value="form.first_name" :placeholder="t('first_name')" />
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :md="12">
                    <a-form-item :label="t('last_name')" :validate-status="form.errors.last_name ? 'error' : ''"
                        :help="form.errors.last_name">
                        <a-input v-model:value="form.last_name" :placeholder="t('last_name')" />
                    </a-form-item>
                </a-col>
            </a-row>

            <!-- LATIN NAMES -->
            <a-row :gutter="16">
                <a-col :xs="24" :md="12">
                    <a-form-item :label="t('latin_first_name')" :validate-status="form.errors.latin_first_name ? 'error' : ''"
                        :help="form.errors.latin_first_name">
                        <a-input v-model:value="form.latin_first_name" :placeholder="t('latin_first_name')" />
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :md="12">
                    <a-form-item :label="t('latin_last_name')" :validate-status="form.errors.latin_last_name ? 'error' : ''"
                        :help="form.errors.latin_last_name">
                        <a-input v-model:value="form.latin_last_name" :placeholder="t('latin_last_name')" />
                    </a-form-item>
                </a-col>
            </a-row>

            <!-- PHONE -->
       

            <!-- GENDER / PROFESSION -->
            <a-row :gutter="16">
                <a-col :xs="24" :md="8">
                    <a-form-item :label="t('gender')" :validate-status="form.errors.gender ? 'error' : ''"
                        :help="form.errors.gender">
                        <a-select v-model:value="form.gender" :placeholder="t('ph_select_gender')">
                            <a-select-option value="male">{{ t('male') }}</a-select-option>
                            <a-select-option value="female">{{ t('female') }}</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :md="8 ">
                    <a-form-item :label="t('dob')" :validate-status="form.errors.dob ? 'error' : ''"
                        :help="form.errors.dob">
                        <a-date-picker v-model:value="form.dob" format="YYYY-MM-DD" value-format="YYYY-MM-DD"
                            class="w-full" :placeholder="t('dob')" />
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :md="8">
                    <a-form-item :label="t('job')" :validate-status="form.errors.profession ? 'error' : ''"
                        :help="form.errors.profession">
                        <a-input v-model:value="form.profession" :placeholder="t('job')" />
                    </a-form-item>
                </a-col>
            </a-row>

            
            <a-row>
                <a-col :span="24">
                    <a-form-item :label="t('phone')" :validate-status="form.errors.phone ? 'error' : ''"
                        :help="form.errors.phone">
                        <a-input v-model:value="form.phone" :placeholder="t('phone')" />
                    </a-form-item>
                </a-col>
            </a-row>


            <!-- DATE OF BIRTH -->
        
            <!-- ACTIONS -->
            <div class="flex gap-2 justify-end pt-4 border-t">
                <a-button @click="$emit('cancel')">{{ t('cancel') }}</a-button>
                <a-button type="primary" :loading="form.processing" @click="submit">
                    {{ mode === 'update' ? t('save') : t('create_new') }}
                </a-button>
            </div>

        </a-form>
    </a-card>

</template>

<script setup>
    import { computed, onMounted, watch, ref } from 'vue'
    import { useForm } from '@inertiajs/vue3'
    import axios from 'axios'
    import ImageUploader from '@/Pages/ImageUploader.vue'
    import LocationForm from '@/Pages/Educational/UserInformation/LocationForm.vue'
    import { message } from 'ant-design-vue'
    import { useI18n } from 'vue-i18n'

    const props = defineProps({
        userInformationId: { type: Number, default: null },
        userId: { type: Number, default: null },
        mode: { type: String, default: 'update' }
    })
    

    const emit = defineEmits(['saved', 'cancel', 'updatesuccess'])
    const avatarPreview = ref(null)
    const { t } = useI18n()

    // ១. បង្កើត Form ជាមួយ Inertia useForm
    const form = useForm({
        first_name: '',
        last_name: '',
        latin_first_name: '',
        latin_last_name: '',
        phone: '',
        gender: null,
        profession: '',
        dob: null,
        avatar: null,
        user_id: props.userId,
        _method: props.mode === 'update' ? 'PUT' : 'POST',
    })

    const modeTitle = computed(() => props.mode === 'update' ? t('edit_personal_info') : t('add_personal_info'))

    const loadUserInformation = async () => {
        if (!props.userInformationId) return

        try {
            const { data } = await axios.get(`/userinformation/${props.userInformationId}`)
            const userData = data.data || data // ប្រែប្រួលតាម API response របស់បង
            // ដាក់ទិន្នន័យចូលក្នុង Form
            form.first_name = userData.first_name
            form.last_name = userData.last_name
 
            form.latin_first_name = userData.latin_first_name
            form.latin_last_name = userData.latin_last_name
            form.profession = userData.profession
            form.dob = userData.dob
            form.phone = userData.phone
            form.gender = userData.gender
     

            // បង្ហាញរូបភាពចាស់
            avatarPreview.value = userData.avatar ? `/storage/${userData.avatar}` : null
        } catch (err) {
            message.error(t('msg_data_load_error'))
        }
    }

    onMounted(loadUserInformation)
    watch(() => props.userInformationId, loadUserInformation)

    // ៣. ផ្ញើទិន្នន័យទៅកាន់ Server
    function submit() {
        const url = props.mode === 'update' 
            ? `/userinformation/${props.userInformationId}` 
            : `/userinformation`;
        
        form.post(url, {
            forceFormData: true,
            onSuccess: () => {
                message.success(props.mode === 'update' ? t('msg_personal_info_updated') : t('msg_personal_info_created'));
                emit('saved');
                emit('updatesuccess');
            },
            onError: () => {
                message.error(t('msg_op_failed'));
            }
        })
    }
</script>





