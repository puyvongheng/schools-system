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
                    <a-form-item label="First Name" :validate-status="form.errors.first_name ? 'error' : ''"
                        :help="form.errors.first_name">
                        <a-input v-model:value="form.first_name" placeholder="នាមត្រកូល" />
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :md="12">
                    <a-form-item label="Last Name" :validate-status="form.errors.last_name ? 'error' : ''"
                        :help="form.errors.last_name">
                        <a-input v-model:value="form.last_name" placeholder="នាមខ្លួន" />
                    </a-form-item>
                </a-col>
            </a-row>

            <!-- LATIN NAMES -->
            <a-row :gutter="16">
                <a-col :xs="24" :md="12">
                    <a-form-item label="Latin First Name" :validate-status="form.errors.latin_first_name ? 'error' : ''"
                        :help="form.errors.latin_first_name">
                        <a-input v-model:value="form.latin_first_name" />
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :md="12">
                    <a-form-item label="Latin Last Name" :validate-status="form.errors.latin_last_name ? 'error' : ''"
                        :help="form.errors.latin_last_name">
                        <a-input v-model:value="form.latin_last_name" />
                    </a-form-item>
                </a-col>
            </a-row>

            <!-- PHONE -->
       

            <!-- GENDER / PROFESSION -->
            <a-row :gutter="16">
                <a-col :xs="24" :md="8">
                    <a-form-item label="Gender" :validate-status="form.errors.gender ? 'error' : ''"
                        :help="form.errors.gender">
                        <a-select v-model:value="form.gender" placeholder="ជ្រើសរើសភេទ">
                            <a-select-option value="male">Male</a-select-option>
                            <a-select-option value="female">Female</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :md="8 ">
                    <a-form-item label="ថ្ងៃកំណើត" :validate-status="form.errors.dob ? 'error' : ''"
                        :help="form.errors.dob">
                        <a-date-picker v-model:value="form.dob" format="YYYY-MM-DD" value-format="YYYY-MM-DD"
                            class="w-full" />
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :md="8">
                    <a-form-item label="Job" :validate-status="form.errors.profession ? 'error' : ''"
                        :help="form.errors.profession">
                        <a-input v-model:value="form.profession" placeholder="Profession" />
                    </a-form-item>
                </a-col>
            </a-row>

            
            <a-row>
                <a-col :span="24">
                    <a-form-item label="Phone" :validate-status="form.errors.phone ? 'error' : ''"
                        :help="form.errors.phone">
                        <a-input v-model:value="form.phone" placeholder="លេខទូរស័ព្ទ" />
                    </a-form-item>
                </a-col>
            </a-row>


            <!-- DATE OF BIRTH -->
        
            <!-- ACTIONS -->
            <div class="flex gap-2 justify-end pt-4 border-t">
                <a-button @click="$emit('cancel')">Cancel</a-button>
                <a-button type="primary" :loading="form.processing" @click="submit">
                    {{ mode === 'update' ? 'រក្សាទុកការកែប្រែ' : 'បង្កើតថ្មី' }}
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

    const props = defineProps({
        userInformationId: { type: Number, required: true },
        mode: { type: String, default: 'update' }
    })
    

    const emit = defineEmits(['saved', 'cancel', 'updatesuccess'])
    const avatarPreview = ref(null)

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
    
        _method: 'PUT',
    })

    const modeTitle = computed(() => props.mode === 'update' ? 'កែប្រែព័ត៌មានផ្ទាល់ខ្លួន' : 'បន្ថែមព័ត៌មាន')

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
            message.error('មានបញ្ហាក្នុងការទាញយកទិន្នន័យ!')
        }
    }

    onMounted(loadUserInformation)
    watch(() => props.userInformationId, loadUserInformation)

    // ៣. ផ្ញើទិន្នន័យទៅកាន់ Server
    function submit() {
        form.post(`/userinformation/${props.userInformationId}`, {
            forceFormData: true, // ចាំបាច់សម្រាប់ការ Upload File
            onSuccess: () => {
                message.success('ព័ត៌មានត្រូវបានកែប្រែដោយជោគជ័យ!');
                emit('saved');
                emit('updatesuccess');
            },
            onError: () => {
                message.error('សូមពិនិត្យមើលទិន្នន័យដែលបញ្ចូលម្តងទៀត!');
            }
        })
    }
</script>