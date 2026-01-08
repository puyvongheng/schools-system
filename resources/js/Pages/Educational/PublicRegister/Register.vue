<template>
<a-layout style="min-height: 100vh;      display: flex;
    justify-content: center;
    align-items: center;">


        <a-card :bordered="false" class="container border-0">
            <div class="text-center mb-8">
                <h2 class="text-2xl font-bold text-gray-800">Student Registration</h2>
                <p class="text-gray-500">Please fill in the information below</p>
            </div>

            <a-steps :current="current" class="mb-8">
                <a-step title="Account" />
                <a-step title="Personal Info" />
                <a-step title="Background" />
            </a-steps>

          <a-form layout="vertical" :model="form" @finish="handleNext">
                <div v-if="current === 0">
                    <a-row :gutter="16">
                        <a-col :span="24">
                            <a-form-item label="Email Address" required name="email"
                                :rules="[{ required: true, type: 'email' }]">
                                <a-input v-model:value="form.email" size="large" />
                            </a-form-item>
                        </a-col>
                        <a-col :span="24">
                            <a-form-item label="Password" name="password"
                                :rules="[{ required: !form.user_id, min: 6 }]">
                                <a-input-password v-model:value="form.password" size="large" placeholder="******" />
                                <span v-if="form.user_id" class="text-xs text-gray-400">Leave blank to keep current
                                    password</span>
                            </a-form-item>
                        </a-col>
                    </a-row>
                </div>

                <div v-if="current === 1">
                <a-row :gutter="[24, 24]">

                    <!-- 🖼️ LEFT COLUMN: AVATAR CARD -->
                    <a-col :xs="24" :lg="8" align="center">
                       <div style="max-width: 250px; width: 100%; ">
                               <a-form-item label="រូបភាព (Photo) 4*6" required name="photo"
                                    :rules="[{ required: true }]">
      
                            <ImageUploader v-model="form.photo" :label="'Photo'" name-prefix="avatar" :max-width="800"
                                :quality="0.8" :preview="avatarPreview" @optimized="(file) => (form.photo = file)" />
                            </a-form-item>

                        </div>
              
                    </a-col>

                        
                    <a-col :xs="24" :lg="16">


                            <!-- name  -->
                <a-row :gutter="16">

                                <!-- <a-col :span="12">
    
                                    <a-form-item label="Full Name (KH)" required name="full_name_kh"
                                        :rules="[{ required: true }]">
                                        <a-input v-model:value="form.full_name_kh" size="large" />
                                    </a-form-item>

                                        </a-col> -->

                               <a-col :span="12">
                                    <a-form-item label="នាមត្រកូល" name="full_name_kh" :rules="[
                                        { required: true, message: 'សូមបញ្ចូលឈ្មោះជាភាសាខ្មែរ' },
                                        {
                                            pattern: /^[\u1780-\u17D3\s]+$/,
                                            message: 'អនុញ្ញាតតែអក្សរខ្មែរ ប៉ុណ្ណោះ (គ្មានលេខ)'
                                        }
                                    ]">
                                        <a-input v-model:value="form.full_name_kh" size="large" />
                                    </a-form-item>
                                </a-col>



                            <a-col :span="12">
                                   <a-form-item label="នាម" name="full_name_kh" :rules="[
                                        { required: true, message: 'សូមបញ្ចូលឈ្មោះជាភាសាខ្មែរ' },
                                        {
                                            pattern: /^[\u1780-\u17D3\s]+$/,
                                            message: 'អនុញ្ញាតតែអក្សរខ្មែរ ប៉ុណ្ណោះ (គ្មានលេខ)'
                                        }
                                    ]">
                                        <a-input v-model:value="form.full_name_kh" size="large" />
                                    </a-form-item>
                            </a-col>


                            <a-col :span="12">
                                <a-form-item label="នាមត្រកូល (EN)" name="full_name_en" :rules="[
                                        { required: true, message: 'Please enter full name in English' },
                                        {
                                            pattern: /^[A-Z\s]+$/,
                                            message: 'Use ENGLISH CAPITAL LETTERS only (A–Z)'
                                        }
                                    ]">
                                        <a-input v-model:value="form.full_name_en" size="large" @input="toUppercaseEN"
                                            placeholder="FULL NAME IN ENGLISH" />
                                    </a-form-item>
                            </a-col>


   

                            <a-col :span="12">
                                <a-form-item label="នាម (EN)" name="full_name_en" :rules="[
                                        { required: true, message: 'Please enter full name in English' },
                                        {
                                            pattern: /^[A-Z\s]+$/,
                                            message: 'Use ENGLISH CAPITAL LETTERS only (A–Z)'
                                        }
                                    ]">
                                        <a-input v-model:value="form.full_name_en" size="large" @input="toUppercaseEN"
                                            placeholder="FULL NAME IN ENGLISH" />
                                    </a-form-item>
                            </a-col>



                           <a-col :span="12">
                                <a-form-item label="មុខរបរ (Job)" required name="job">
                                    <a-select v-model:value="form.job" size="large" placeholder="ជ្រើសរើសមុខរបរ"
                                        show-search allow-clear>
                                        <a-select-option value="student">សិស្ស/និស្សិត (Student)</a-select-option>
                                        <a-select-option value="private_sector">បុគ្គលិកឯកជន (Private
                                            Sector)</a-select-option>
                                        <a-select-option value="government_officer">មន្ត្រីរាជការ (Government
                                            Officer)</a-select-option>
                                        <a-select-option value="self_employed">អាជីវករ/ម្ចាស់អាជីវកម្ម
                                            (Self-Employed)</a-select-option>
                                        <a-select-option value="unemployed">នៅផ្ទះ/មិនទាន់មានការងារ
                                            (Unemployed)</a-select-option>
                                        <a-select-option value="other">ផ្សេងៗ (Other)</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>
              



                            <a-form-item label="Gender" required>
                                <a-radio-group v-model:value="form.gender" size="large">
                                    <a-radio value="male">Male</a-radio>
                                    <a-radio value="        female">Female</a-radio>
                                </a-radio-group>
                            </a-form-item>


                            <!-- <a-form-item label="Date of Birth" required name="dob" :rules="[{ required: true }]">
                                <a-date-picker v-model:value="form.dob" class="w-full" size="large"
                                    value-format="YYYY-MM-DD" />
                            </a-form-item>

                               <a-form-item label="Date of Birth" name="dob" :rules="[
                                    { required: true, message: 'សូមជ្រើសរើសថ្ងៃកំណើត' },
                                    { validator: validateAge17 }
                                ]">
                                    <a-date-picker v-model:value="form.dob" class="w-full" size="large"
                                        value-format="YYYY-MM-DD" />
                                </a-form-item> -->

                                 <a-form-item label="Date of Birth " name="dob" :rules="[
    { required: true, message: 'សូមជ្រើសរើសថ្ងៃកំណើត' },
                                        
                                  ]"
                                  
                                  >
                              <a-date-picker v-model:value="form.dob"  
                                    value-format="YYYY-MM-DD"
                                    :disabled-date="d => d && d > dayjs().subtract(17, 'year')" />
                               <!-- <p class="text-sm text-gray-500 mt-1" v-if="form.dob">
                                    អាយុ៖ {{ dayjs().diff(dayjs(form.dob), 'year') }} ឆ្នាំ
                                </p> -->

                                  <template #extra>
    <span class="text-gray-500">
      (១៧ ឆ្នាំឡើងទៅ)
      <span v-if="form.dob !== null">
                                               អាយុ៖ {{ dayjs().diff(dayjs(form.dob), 'year') }} ឆ្នាំ

                                    
      </span>
    </span>
  </template>

                            </a-form-item>





                          <a-form-item label="Phone" required name="phone" :rules="[
                                { required: true, message: 'សូមបញ្ចូលលេខទូរសព្ទ!' },
                                { min: 7, message: 'លេខទូរសព្ទយ៉ាងតិច ៧ ខ្ទង់!' },
                                { max: 10, message: 'លេខទូរសព្ទមិនអាចលើស ១០ ខ្ទង់!' },
                                {
                                    pattern: /^[1-9][0-9]*$/,
                                    message: 'មិនបាច់បញ្ចូលលេខ 0 នៅខាងមុខទេ!'
                                }
                            ]">
                                <a-input v-model:value="form.phone" size="large" prefix="+855" placeholder="69717070"
                                    allow-clear
                                    @input="form.phone = form.phone.replace(/[^0-9]/g, '').replace(/^0+/, '')" />
                            </a-form-item>


                            </a-row>


                        



               



                        </a-col>


                    </a-row>
                </div>

                <div v-if="current === 2">
                    <a-row :gutter="[24, 24]">


                        <a-col :span="12">
                            <a-card  >
                                <a-divider style="border-color: #7cb305" dashed>Father</a-divider>
                                    <a-col :span="24">
                                            <a-form-item label="Father Name" required
                                                name="father_name_kh" :rules="[{ required: true }]"
                                                >
                                                <a-input v-model:value="form.father_name_kh" size="large" />
                                            </a-form-item>
                                        </a-col>
                                        <a-col :span="24">
                                        <a-form-item label="Father Job"
                                            name="father_job" :rules="[{ required: true }]"
                                        >
                                            <a-input v-model:value="form.father_job" size="large" />
                                        </a-form-item>
                                        </a-col>
                                        <a-col :span="24">
                                        <a-form-item label="Father Phone"
                                            name="father_phone" :rules="[{ required: true }]"
                                        
                                        >  
                                            <a-input v-model:value="form.father_phone" size="large" prefix="+855" placeholder="69717070" allow-clear
                                                @input="form.father_phone = form.father_phone.replace(/[^0-9]/g, '').replace(/^0+/, '')" />
                                        </a-form-item>
                                        </a-col>

                            </a-card>
                        </a-col>

                        <a-col :span="12">
                            <a-card>
                            <a-divider style="border-color: #7cb305" dashed>Mother</a-divider>

                            <a-form-item label="Mother Name"
                                name="mother_name_kh" :rules="[{ required: true }]">
                                <a-input v-model:value="form.mother_name_kh" size="large" />
                            </a-form-item>


                            <a-form-item label="Mother Job"
                                name="mother_job" :rules="[{ required: true }]">
                                <a-input v-model:value="form.mother_job" size="large" />
                            </a-form-item>

                            <a-form-item label="Mother Phone"
                                name="mother_phone" :rules="[{ required: true }]"   >
                                <a-input v-model:value="form.mother_phone" size="large" prefix="+855" placeholder="69717070" allow-clear
                                    @input="form.mother_phone = form.mother_phone.replace(/[^0-9]/g, '').replace(/^0+/, '')" />
                            </a-form-item>


                            </a-card>

                        </a-col>
                    


                        <a-col :span="12">
                            <a-card>

                            <a-divider style="border-color: #7cb305" dashed>High School /វិទ្យាល័យ</a-divider>
                            

                            <a-form-item label="High School/ឈ្មោះ វិទ្យាល័យ "
                                name="high_school_name" :rules="[{ required: true }]">
                                <a-input v-model:value="form.high_school_name" size="large" />
                            </a-form-item>

                            <a-form-item label="High School / ឈ្មោះវិទ្យាល័យ"
                                name="high_school_name" :rules="[{ required: true }]">
                                <a-auto-complete v-model:value="form.high_school_name" size="large"
                                    placeholder="វាយបញ្ចូល ឬជ្រើសរើសវិទ្យាល័យក្នុងខេត្តបន្ទាយមានជ័យ" :options="[
                                        { value: 'វិទ្យាល័យ សិរីសោភ័ណ' },
                                        { value: 'វិទ្យាល័យ ម៉ុងរឺទ្ធី និមិត្ត' },
                                        { value: 'វិទ្យាល័យ ភ្នំស្រុក' },
                                        { value: 'វិទ្យាល័យ ព្រះនេត្រព្រះ' },
                                        { value: 'វិទ្យាល័យ ទឹកជោរ' },
                                        { value: 'វិទ្យាល័យ កូប' },
                                        { value: 'វិទ្យាល័យ ម៉ាឡៃ' },
                                        { value: 'វិទ្យាល័យ អូរជម្រៅ' },
                                        { value: 'វិទ្យាល័យ និមិត្ត' },
                                        { value: 'វិទ្យាល័យ បន្ទាយឆ្មារ' },
                                        { value: 'វិទ្យាល័យ ថ្មពួក' }
                                    ]" filter-option />
                            </a-form-item>

                           <a-form-item label="Graduation Year/​ ឆ្នាំបញ្ចប់បាក់ឌុប"
                                name="high_school_year" :rules="[{ required: true }]">
                                <a-date-picker v-model:value="form.high_school_year" picker="year"
                                    size="large" value-format="YYYY" placeholder="Select graduation year" />
                            </a-form-item>

                            <!-- make to option slect  -->

                            <a-form-item label="Diploma Grade/និទ្ទេស"
                                name="diploma_grade" :rules="[{ required: true }]">
                                <a-select v-model:value="form.diploma_grade" size="large" placeholder="Select Grade">
                                    <a-select-option value="A">A</a-select-option>
                                    <a-select-option value="B">B</a-select-option>
                                    <a-select-option value="C">C</a-select-option>
                                    <a-select-option value="D">D</a-select-option>
                                    <a-select-option value="F">F</a-select-option>
                                </a-select>
                            </a-form-item>
                          
                            <a-form-item label="Diploma No./លេខសញ្ញាបត្រ">
                                <a-input v-model:value="form.diploma_no" size="large" />
                            </a-form-item>



                            </a-card>

                        </a-col>

                        <a-col :span="12">


                        <a-card>

                            <a-divider style="border-color: #7cb305" dashed>document</a-divider>
                            
                            <a-row align="middle" justify="center">

                              <a-col :xs="24" :lg="12">
                                    <a-form-item label="ID Card Photo">
                                <ImageUploader v-model="form.identity_card_photo" :preview="previewIdentityCard" :label="'ID Card Photo'" name-prefix="id_card"
                                    :max-width="1200" :quality="0.8"
                                    @optimized="(file) => (form.identity_card_photo = file)" />
                            </a-form-item>
                      
          
                            <a-form-item label="High School Diploma Photo">
                                <ImageUploader v-model="form.high_school_diploma_image" :preview="previewHighSchoolDiploma"
                                    :label="'High School Diploma Photo'"
                                    name-prefix="diploma" :max-width="1200" :quality="0.8"
                                    @optimized="(file) => (form.high_school_diploma_image = file)" />
                            </a-form-item>
                                </a-col>

                            </a-row>





                            
                            </a-card>

                        </a-col>



                        <a-col :span="12">
                        <a-card>

                            <a-divider style="border-color: #7cb305" dashed>កំណើត</a-divider>

                            <a-form-item label="Current Address"
                                name="current_address_detail" :rules="[{ required: true }]">
                            <LocationSelector @data="
                                form.current_province = $event.province,
                                form.current_district = $event.district,
                                form.current_village = $event.village,
                                form.current_address_detail = $event.detail" 
                                class="mb-2 mt-1"  :hide-detail="true" />
                                <span v-if="form.current_address_detail">
                                    {{ form.current_address_detail }}
                                </span>
                            </a-form-item>
                          <a-divider style="border-color: #7cb305" dashed>បច្ខុបន្ន</a-divider>
                            <a-form-item label="Place of Birth"
                                name="pob_address_detail" :rules="[{ required: true }]">
                            <LocationSelector @data="
                                form.pob_province = $event.province,
                                form.pob_district = $event.district,
                                form.pob_village = $event.village,
                                form.pob_address_detail = $event.detail" class="mb-2 mt-1" />
                            </a-form-item>
                            <span v-if="form.pob_address_detail">
                                {{ form.pob_address_detail }}
                            </span>
    
                        </a-card>


                 </a-col>


                                <a-col :span="24">
                                            <a-card :bordered="false" class="shadow-sm">

                                                <a-divider style="border-color: #7cb305" dashed>ចងចុះឈ្មោញចូលរៀន</a-divider>
                                                
                                                <a-form-item label="ជ្រើសរើសវេន"
                                                    name="shift_id" :rules="[{ required: true }]">
                                                <a-select v-model:value="form.shift_id"  size="large" style="width: 100%"
                                                    placeholder="ជ្រើសរើសវេន">
                                                    <a-select-option v-for="item in dropdowns.shifts" :key="item.id" :value="item.id">
                                                        {{ item.name_kh }}
                                                    </a-select-option>
                                                </a-select>
                                                </a-form-item>


                                            <a-divider style="border-color: #7cb305" dashed>ជំនាញ និងតម្លៃសិក្សា</a-divider>


                                            <a-form-item label="ជំនាញ និងតម្លៃសិក្សា" required name="major_pricing_id"
                                              :rules="[{ required: true }]">
                                              
                                                <a-select v-model:value="form.major_pricing_id" label="ជំនាញ"  style="width: 100% ;" placeholder="--- ជ្រើសរើសជំនាញ ---" show-search option-filter-prop="label"
                                        class="major-select-custom"       
                                             >

                                                    <a-select-option v-for="item in dropdowns.major_pricing" :key="item.id"

                                                        :value="item.id" 
                                                        :label="item.major_degree_level?.major?.name"
                                                        style="padding: 20px;"
                                                        >
                                                    <div
                                                            style="display: flex; justify-content: space-between; align-items: center; width: 100%; ">

                                                            <div style="text-align: left;">
                                                                <div style="font-weight: bold; font-size: 15px;">
                                                                    {{ item.major_degree_level?.major?.name }}
                                                                </div>
                                                                <div style="font-size: 12px;">
                                                                    កម្រិត៖ <span style="color: #1890ff;">{{
                                                                        item.major_degree_level?.degree_level?.name }}</span>
                                                                </div>
                                                            </div>

                                                            <div style="text-align: right;">
                                                                <div :style="{
                                                                    fontSize: parseFloat(item.discount_value) > 0 ? '11px' : '15px',
                                                                    color: parseFloat(item.discount_value) > 0 ? '#8c8c8c' : '#52c41a',
                                                                    textDecoration: parseFloat(item.discount_value) > 0 ? 'line-through' : 'none',
                                                                    fontWeight: 'bold'
                                                                }">
                                                                    ${{ parseFloat(item.tuition_fee).toFixed(2) }}
                                                                </div>

                                                                <div v-if="parseFloat(item.discount_value) > 0"
                                                                    style="font-size: 11px; color: #f5222d;">
                                                                    ចុះ -{{ item.discount_value }}{{ item.discount_type === 'percent' ?
                                                                    '%' : '$' }}
                                                                </div>

                                                                <div v-if="parseFloat(item.discount_value) > 0"
                                                                    style="font-weight: bold; color: #52c41a; font-size: 15px;">
                                                                    ${{
                                                                        (item.discount_type === 'percent'
                                                                            ? (item.tuition_fee - (item.tuition_fee * item.discount_value /
                                                                    100))
                                                                    : (item.tuition_fee - item.discount_value)
                                                                    ).toFixed(2)
                                                                    }}
                                                                </div>
                                                            </div>
                                                        </div>


                                                    </a-select-option>
                                                </a-select>
                                            </a-form-item>


                                            


                                            <div v-if="form.major_pricing_id" class="mt-4 p-4 rounded-lg"
                                style="border: 1px solid #e1f0d1;">

                                <h4 style="color: #52c41a; font-weight: bold; margin-bottom: 10px;">📊
                                    សេចក្តីសង្ខេបនៃការចុះឈ្មោះ</h4>

                                <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                                    <span>តម្លៃសិក្សាដើម:</span>
                                    <span style="font-weight: bold;">${{ getSelectedPricing?.tuition_fee }}</span>
                                </div>

                                <div v-if="parseFloat(getSelectedPricing?.discount_value) > 0"
                                    style="display: flex; justify-content: space-between; margin-bottom: 5px; color: #f5222d;">
                                    <span>បញ្ចុះតម្លៃ ({{ getSelectedPricing?.discount_type === 'percent' ?
                                        getSelectedPricing?.discount_value + '%' : '$' +
                                        getSelectedPricing?.discount_value }}):</span>
                                    <span>-${{ calculateDiscountAmount }}</span>
                                </div>

                                <a-divider style="margin: 10px 0;" />

                                <div
                                    style="display: flex; justify-content: space-between; font-size: 16px; font-weight: bold; color: #1f2937;">
                                    <span>តម្លៃដែលត្រូវបង់សរុប:</span>
                                    <span style="color: #52c41a;">${{ calculateNetPrice }}</span>
                                </div>

                                <div class="mt-4 p-3 bg-blue-50 border border-blue-200 rounded"
                                    style=" border: 1px solid #91d5ff; color: #003a8c; font-size: 13px;">
                                    <p style="margin-bottom: 0;">
                                        <strong>💡 ចំណាំ៖</strong> បន្ទាប់ពីចុចចុះឈ្មោះ
                                        បងត្រូវបង់ថ្លៃសេវាចុះឈ្មោះជាមុនសិន។ បន្ទាប់មកសូមរង់ចាំរហូតដល់ Admin
                                        ធ្វើការពិនិត្យ (Verify) លើទិន្នន័យ និងការបង់ប្រាក់របស់បង
                                        ដើម្បីសម្រេចការចុះឈ្មោះជាផ្លូវការ។
                                    </p>
                                </div>
                            </div>



                                            </a-card>
                                        </a-col>



           
                        
                    </a-row>
                </div>

                <div class="flex justify-between mt-8 pt-4 border-t border-gray-100">

                    <a-button v-if="current > 0" @click="current--" size="large">
                        Back
                    </a-button>
                    <div v-else></div>

                    <a-space>
                        <a-button v-if="form.user_id && current < 2" type="dashed" size="large" @click="saveData(false)"
                            :loading="loading">
                            Sync Update
                        </a-button>

                        <a-button type="primary" html-type="submit" :loading="loading" size="large">
                            {{ current === 2 ? 'Finish Registration' : 'Next Step' }}
                        </a-button>
                    </a-space>
                </div>

            </a-form>
        </a-card>
   </a-layout>


</template>


<style scoped>

    /* ចាប់យកតែ Selector ណាដែលនៅក្នុង Class major-select-custom ប៉ុណ្ណោះ */
    :deep(.major-select-custom .ant-select-selector) {
        height: 105px !important;
  
    }


</style>

<script setup>
    import { ref, reactive, onMounted , computed } from 'vue'
    import axios from 'axios'
    import { message } from 'ant-design-vue'
    import ImageUploader from '@/Pages/ImageUploader.vue';
    import LocationSelector from '@/Pages/LocationSelector.vue';





    // ទាញយកទិន្នន័យ Pricing ដែល User បានរើស
    const getSelectedPricing = computed(() => {
        return props.dropdowns.major_pricing.find(item => item.id === form.major_pricing_id);
    });

    // គណនាចំនួនលុយដែលបានចុះ (Discount Amount)
    const calculateDiscountAmount = computed(() => {
        const item = getSelectedPricing.value;
        if (!item) return 0;
        if (item.discount_type === 'percent') {
            return (item.tuition_fee * item.discount_value / 100).toFixed(2);
        }
        return parseFloat(item.discount_value).toFixed(2);
    });

    // គណនាតម្លៃសុទ្ធ (Net Price)
    const calculateNetPrice = computed(() => {
        const item = getSelectedPricing.value;
        if (!item) return 0;
        const discount = calculateDiscountAmount.value;
        return (item.tuition_fee - discount).toFixed(2);
    });






    // 1. Props from Laravel Controller
    const props = defineProps({
        existingData: Object,
        initialStep: Number,
        dropdowns: Object,

    })

    import dayjs from 'dayjs'




    const validateAge17 = (_, value) => {
        if (!value) return Promise.reject('សូមជ្រើសរើសថ្ងៃកំណើត')

        const today = dayjs()
        const age = today.diff(dayjs(value), 'year')

        if (age < 17) {
            return Promise.reject('ត្រូវមានអាយុយ៉ាងតិច ១៧ ឆ្នាំ')
        }

        return Promise.resolve()
    }



    // 2. State
    const current = ref(0)
    const loading = ref(false)
    const avatarPreview = ref(null);
    const previewIdentityCard = ref(null);
    const previewHighSchoolDiploma = ref(null);





    const dropdowns = props.dropdowns || {}


    const form = reactive({
        // ID Fields
        user_id: null,
        applicant_id: null,

        // Step 0
        email: '',
        password: '',

        // Step 1 step personal info    
        photo: null,
        full_name_kh: '',
        gender: 'male',
        dob: '',
        major_degree_level_id: 1,
        shift_id: null,
        major_pricing_id: 1,

        // Step 2 setp background info
        // father
        father_name_kh: '',
        father_job: '',
        father_phone: '',
        // mother
        mother_name_kh: '',
        mother_job: '',
        mother_phone: '',


        // upladed files
        high_school_diploma_image: null,
        high_school_year: null,
        id_card_image: null,



        // pob
        pob_province: '',
        pob_district: '',
        pob_village: '',
        
        pob_address_detail: '',

        // current
        current_province: '',
        current_district: '',
        current_village: '',
        current_address_detail: '',


        // guardian 


        high_school_name: ''
    })

    // 3. Load Data
    onMounted(() => {
        if (props.existingData) {
            Object.assign(form, props.existingData)
            form.password = '' // Security: Clear password


            // 2. 🔥 FIX: ដោះស្រាយរឿង Preview រូបភាព
            if (props.existingData.photo) {
                // បង្កើត Full URL សម្រាប់ Preview (ត្រូវប្រាកដថាបាន run 'php artisan storage:link')
                avatarPreview.value = '/storage/' + props.existingData.photo;

        
            }
            if(props.existingData.identity_card_photo){
                previewIdentityCard.value = '/storage/' + props.existingData.identity_card_photo;
            }
            if(props.existingData.high_school_diploma_image){
                previewHighSchoolDiploma.value = '/storage/' + props.existingData.high_school_diploma_image;
            }
            
        }
        if (props.initialStep) {
            current.value = props.initialStep
        }
    })

    // 4. Main Function: Save Data
    // ក្នុង <script setup>

    const saveData = async (isNextStep = false) => {
        loading.value = true
        try {
            // 🔥 FIX: ប្រើ FormData ដើម្បីផ្ញើ File បាន
            const formData = new FormData()

            // Loop យកទិន្នន័យទាំងអស់ពី form ដាក់ចូល FormData
            for (const key in form) {
                // ពិនិត្យកុំឱ្យបញ្ជូនតម្លៃ null ឬ undefined
                if (form[key] !== null && form[key] !== undefined) {
                    // ប្រសិនបើជា File (រូបភាព) យើងដាក់ចូលផ្ទាល់
                    // ប្រសិនបើជាអក្សរធម្មតា យើងដាក់ចូលធម្មតា
                    formData.append(key, form[key])
                }
            }

            // បន្ថែម current_step ទៅក្នុង request
            formData.append('current_step', current.value)

            // ផ្ញើទៅ Backend (Axios នឹងស្គាល់ថាជា Multipart ដោយស្វ័យប្រវត្តិពេលឃើញ FormData)
            const res = await axios.post('/public-register/save', formData)

            // Update IDs to track updates
            if (res.data.user_id) form.user_id = res.data.user_id
            if (res.data.applicant_id) form.applicant_id = res.data.applicant_id

            if (!isNextStep) {
                message.success('Data synced successfully!')
            }

            return true
        } catch (err) {
            console.error(err)
            const msg = err.response?.data?.message || 'Something went wrong.'
            message.error(msg)
            return false
        } finally {
            loading.value = false
        }
    }

    // 5. Handle Next Button
    const handleNext = async () => {
        // Save data first
        const success = await saveData(true)

        if (success) {
            if (current.value < 2) {
                current.value++
            } else {
                message.success("Registration Completed! Status: Pending")
                // Optional: Redirect
                // window.location.href = '/dashboard';
            }
        }
    }
</script>