<template>
    <a-row :gutter="[24, 24]">

        <!-- FAMILY INFORMATION -->
        <a-col :xs="24" :lg="12">
            <a-card>
                <a-divider style="border-color: #7cb305" dashed>ឳពុក</a-divider>
                <a-row :gutter="[16, 16]">
                    <a-col :span="12">
                        <a-form-item label="father_first_name" required name="father_first_name" :rules="[{ required: true }]">
                            <a-input v-model:value="form.father_first_name" size="large" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item label="father_last_name" required name="father_last_name" :rules="[{ required: true }]">
                            <a-input v-model:value="form.father_last_name" size="large" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item label="មុខរបរ" name="father_job" :rules="[{ required: true }]">
                            <a-input v-model:value="form.father_job" size="large" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item label="លេខទូរស័ព្ទ" name="father_phone" :rules="[{ required: true }]">
                            <a-input v-model:value="form.father_phone" size="large" prefix="+855" placeholder="69717070" allow-clear
                                @input="form.father_phone = form.father_phone.replace(/[^0-9]/g, '').replace(/^0+/, '')" />
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-card>
        </a-col>

        <a-col :xs="24" :lg="12">
            <a-card>
                <a-divider style="border-color: #7cb305" dashed>ម្តាយ</a-divider>
                <a-row :gutter="[16, 16]">
                    <a-col :span="12">
                        <a-form-item label="ឈ្មោះ" name="mother_first_name" :rules="[{ required: true }]">
                            <a-input v-model:value="form.mother_first_name" size="large" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item label="នាមត្រកូល" name="mother_last_name" :rules="[{ required: true }]">
                            <a-input v-model:value="form.mother_last_name" size="large" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item label="មុខរបរ" name="mother_job" :rules="[{ required: true }]">
                            <a-input v-model:value="form.mother_job" size="large" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item label="លេខទូរស័ព្ទ" name="mother_phone" :rules="[{ required: true }]">
                            <a-input v-model:value="form.mother_phone" size="large" prefix="+855" placeholder="69717070" allow-clear
                                @input="form.mother_phone = form.mother_phone.replace(/[^0-9]/g, '').replace(/^0+/, '')" />
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-card>
        </a-col>

        <!-- HIGH SCHOOL INFORMATION -->
        <a-col :xs="24" :lg="12">
            <a-card>
                <a-divider style="border-color: #7cb305" dashed>High School / វិទ្យាល័យ</a-divider>
                <a-row :gutter="[16, 16]">
                    <a-col :xs="24">
                        <a-form-item label="High School / ឈ្មោះវិទ្យាល័យ" name="high_school_name" :rules="[{ required: true }]">
                            <a-auto-complete v-model:value="form.high_school_name" size="large"
                                placeholder="វាយបញ្ចូល ឬជ្រើសរើសវិទ្យាល័យក្នុងខេត្តបន្ទាយមានជ័យ" :options="[
                                    { value: 'វិទ្យាល័យ សិរីសោភ័ណ' }, { value: 'វិទ្យាល័យ ម៉ុងរឺទ្ធី និមិត្ត' },
                                    { value: 'វិទ្យាល័យ ភ្នំស្រុក' }, { value: 'វិទ្យាល័យ ព្រះនេត្រព្រះ' },
                                    { value: 'វិទ្យាល័យ ទឹកជោរ' }, { value: 'វិទ្យាល័យ កូប' },
                                    { value: 'វិទ្យាល័យ ម៉ាឡៃ' }, { value: 'វិទ្យាល័យ អូរជម្រៅ' },
                                    { value: 'វិទ្យាល័យ និមិត្ត' }, { value: 'វិទ្យាល័យ បន្ទាយឆ្មារ' },
                                    { value: 'វិទ្យាល័យ ថ្មពួក' }
                                ]" filter-option />
                        </a-form-item>
                    </a-col>
                    <a-col :lg="12">
                        <a-form-item label="Graduation Year/ ឆ្នាំបញ្ចប់បាក់ឌុប" name="high_school_year" :rules="[{ required: true }]">
                            <a-date-picker v-model:value="form.high_school_year" picker="year" class="w-100" size="large" value-format="YYYY" placeholder="Select graduation year" />
                        </a-form-item>
                    </a-col>
                    <a-col :lg="12">
                        <a-form-item label="Diploma Grade/និទ្ទេស" name="diploma_grade" :rules="[{ required: true }]">
                            <a-select v-model:value="form.diploma_grade" size="large" placeholder="Select Grade">
                                <a-select-option value="A">A</a-select-option>
                                <a-select-option value="B">B</a-select-option>
                                <a-select-option value="C">C</a-select-option>
                                <a-select-option value="D">D</a-select-option>
                                <a-select-option value="E">E</a-select-option>
                                <a-select-option value="F">F</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-card>
        </a-col>

        <!-- DOCUMENTS -->
        <a-col :xs="24" :lg="12">
            <a-card>
                <a-divider style="border-color: #7cb305" dashed>ឯកសារ / Document</a-divider>
                <a-row align="middle" justify="center" :gutter="[16, 16]">
                    <a-col :xs="24" :lg="12">
                        <a-form-item label="អត្តសញ្ញាណប័ណ្ណ">
                            <ImageUploader v-model="form.identity_card_photo" :preview="previewIdentityCard" :label="'ID Card Photo'" name-prefix="id_card" :max-width="1200" :quality="0.8" @optimized="(file) => (form.identity_card_photo = file)" />
                        </a-form-item>
                    </a-col>
                    <a-col :xs="24" :lg="12">
                        <a-form-item label="សញ្ញាបត្រទុតិយភូមិ">
                            <ImageUploader v-model="form.high_school_diploma_image" :preview="previewHighSchoolDiploma" :label="'High School Diploma Photo'" name-prefix="diploma" :max-width="1200" :quality="0.8" @optimized="(file) => (form.high_school_diploma_image = file)" />
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-card>
        </a-col>

        <!-- ADDRESSES -->
        <a-col :span="24">
            <a-card>
                <a-divider style="border-color: #7cb305" dashed>ទីលំនៅបច្ចុប្បន្ន</a-divider>
                <a-form-item label="Current Address" name="current_address_detail" :rules="[{ required: true }]">
                    <LocationSelector @data="
                        form.current_province = $event.province,
                        form.current_district = $event.district,
                        form.current_commune = $event.commune,
                        form.current_village = $event.village,
                        form.current_address_detail = $event.detail"
                        :province="existingData?.current_province"
                        :district="existingData?.current_district"
                        :commune="existingData?.current_commune"
                        :village="existingData?.current_village"
                        :hide-detail="true"
                    />
                    <span v-if="form.current_address_detail">{{ form.current_address_detail }}</span>
                </a-form-item>

                <a-divider style="border-color: #7cb305" dashed>ទីកន្លែងកំណើត</a-divider>
                <a-form-item label="Place of Birth" name="pob_address_detail" :rules="[{ required: true }]">
                    <LocationSelector @data="
                        form.pob_province = $event.province,
                        form.pob_district = $event.district,
                        form.pob_commune = $event.commune,
                        form.pob_village = $event.village,
                        form.pob_address_detail = $event.detail"
                        :province="existingData?.pob_province"
                        :district="existingData?.pob_district"
                        :commune="existingData?.pob_commune"
                        :village="existingData?.pob_village"
                        :hide-detail="true"
                    />
                    <span v-if="form.pob_address_detail">{{ form.pob_address_detail }}</span>
                </a-form-item>
            </a-card>
        </a-col>
    </a-row>
</template>

<script setup>
import ImageUploader from '@/Pages/ImageUploader.vue'
import LocationSelector from '@/Pages/LocationSelector.vue'

const props = defineProps({
    form: {
        type: Object,
        required: true
    },
    existingData: {
        type: Object,
        default: () => ({})
    },
    previewIdentityCard: {
        type: String,
        default: null
    },
    previewHighSchoolDiploma: {
        type: String,
        default: null
    }
})
</script>
