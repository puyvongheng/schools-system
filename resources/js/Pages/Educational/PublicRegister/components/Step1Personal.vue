<template>
    <a-row :gutter="[24, 24]">
        <!-- 🖼️ LEFT COLUMN: AVATAR CARD -->
        <a-col :xs="24" :lg="8" align="center">
            <div style="max-width: 250px; width: 100%; ">
                <a-form-item label="រូបភាព (Photo) 4*6" required name="photo" :rules="[{ required: true }]">
                    <ImageUploader v-model="form.photo" :label="'Photo'" name-prefix="avatar" :max-width="800"
                        :quality="0.8" :preview="avatarPreview" @optimized="(file) => (form.photo = file)" />
                </a-form-item>
            </div>
        </a-col>

        <a-col :xs="24" :lg="16">
            <!-- name  -->
            <a-row :gutter="16">
                <a-col :span="12">
                    <a-form-item label="first_name" name="first_name" :rules="[
                        { required: true, message: 'សូមបញ្ចូលឈ្មោះជាភាសាខ្មែរ' },
                        {
                            pattern: /^[\u1780-\u17D3\s]+$/,
                            message: 'អនុញ្ញាតតែអក្សរខ្មែរ ប៉ុណ្ណោះ (គ្មានលេខ)'
                        }
                    ]">
                        <a-input v-model:value="form.first_name" size="large" />
                    </a-form-item>
                </a-col>

                <a-col :span="12">
                    <a-form-item label="last_name" name="last_name" :rules="[
                        { required: true, message: 'សូមបញ្ចូលឈ្មោះជាភាសាខ្មែរ' },
                        {
                            pattern: /^[\u1780-\u17D3\s]+$/,
                            message: 'អនុញ្ញាតតែអក្សរខ្មែរ ប៉ុណ្ណោះ (គ្មានលេខ)'
                        }
                    ]">
                        <a-input v-model:value="form.last_name" size="large" />
                    </a-form-item>
                </a-col>

                <a-col :span="12">
                    <a-form-item label="latin_first_name" name="latin_first_name" :rules="[
                        { required: true, message: 'Please enter full name in English' },
                        {
                            pattern: /^[A-Z\s]+$/,
                            message: 'Use ENGLISH CAPITAL LETTERS only (A–Z)'
                        }
                    ]">
                        <a-input v-model:value="form.latin_first_name" size="large" @input="toUppercaseEN('latin_first_name')"
                            placeholder="FULL NAME IN ENGLISH" />
                    </a-form-item>
                </a-col>

                <a-col :span="12">
                    <a-form-item label="latin_last_name" name="latin_last_name" :rules="[
                        { required: true, message: 'Please enter full name in English' },
                        {
                            pattern: /^[A-Z\s]+$/,
                            message: 'Use ENGLISH CAPITAL LETTERS only (A–Z)'
                        }
                    ]">
                        <a-input v-model:value="form.latin_last_name" size="large" @input="toUppercaseEN('latin_last_name')"
                            placeholder="FULL NAME IN ENGLISH" />
                    </a-form-item>
                </a-col>

                <a-col :span="12">
                    <a-form-item label="មុខរបរ (Job)" required name="job">
                        <a-select v-model:value="form.job" size="large" placeholder="ជ្រើសរើសមុខរបរ" show-search allow-clear>
                            <a-select-option value="student">សិស្ស/និស្សិត (Student)</a-select-option>
                            <a-select-option value="private_sector">បុគ្គលិកឯកជន (Private Sector)</a-select-option>
                            <a-select-option value="government_officer">មន្ត្រីរាជការ (Government Officer)</a-select-option>
                            <a-select-option value="self_employed">អាជីវករ/ម្ចាស់អាជីវកម្ម (Self-Employed)</a-select-option>
                            <a-select-option value="unemployed">នៅផ្ទះ/មិនទាន់មានការងារ (Unemployed)</a-select-option>
                            <a-select-option value="other">ផ្សេងៗ (Other)</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>

                <a-col :span="6">
                    <a-form-item label="Gender" required name="gender"
                        :rules="[{ required: true, message: 'សូមជ្រើសរើសភេទ' }]">
                        <a-radio-group v-model:value="form.gender" size="large" class="w-100">
                            <a-radio value="male">Male</a-radio>
                            <a-radio value="female">Female</a-radio>
                        </a-radio-group>
                    </a-form-item>
                </a-col>

                <a-col :span="6">
                    <a-form-item label="Date of Birth" name="dob"
                        :rules="[{ required: true, message: 'សូមជ្រើសរើសថ្ងៃកំណើត' }]">
                        <a-date-picker v-model:value="form.dob" value-format="YYYY-MM-DD" class="w-100"
                            :disabled-date="d => d && d > dayjs().subtract(17, 'year')" />
                        <template #extra>
                            <span class="text-gray-500">
                                (១៧ ឆ្នាំឡើងទៅ)
                                <span v-if="form.dob !== null">
                                    អាយុ៖ {{ dayjs().diff(dayjs(form.dob), 'year') }} ឆ្នាំ
                                </span>
                            </span>
                        </template>
                    </a-form-item>
                </a-col>

                <a-col :span="12">
                    <a-form-item label="Phone" required name="phone" :rules="[
                        { required: true, message: 'សូមបញ្ចូលលេខទូរសព្ទ!' },
                        { min: 7, message: 'លេខទូរសព្ទយ៉ាងតិច ៧ ខ្ទង់!' },
                        { max: 10, message: 'លេខទូរសព្ទមិនអាចលើស ១០ ខ្ទង់!' },
                        {
                            pattern: /^[1-9][0-9]*$/,
                            message: 'មិនបាច់បញ្ចូលលេខ 0 នៅខាងមុខទេ!'
                        }
                    ]">
                        <a-input v-model:value="form.phone" size="large" prefix="+855" placeholder="69717070" allow-clear
                            @input="form.phone = form.phone.replace(/[^0-9]/g, '').replace(/^0+/, '')" />
                    </a-form-item>
                </a-col>
            </a-row>
        </a-col>
    </a-row>
</template>

<script setup>
import ImageUploader from '@/Pages/ImageUploader.vue'
import dayjs from 'dayjs'

const props = defineProps({
    form: {
        type: Object,
        required: true
    },
    avatarPreview: {
        type: String,
        default: null
    }
})

const toUppercaseEN = (field) => {
    if (props.form[field]) {
        props.form[field] = props.form[field].toUpperCase()
            .replace(/[^A-Z\s]/g, '');
    }
}
</script>
