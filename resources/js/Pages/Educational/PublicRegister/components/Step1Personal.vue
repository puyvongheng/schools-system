<template>
    <div class="s1-root">

        <!-- Section header -->
        <div class="s1-header">
            <div class="s1-icon">
                <SolutionOutlined />
            </div>
            <div>
                <h3 class="s1-title">ព័ត៌មានផ្ទាល់ខ្លួន</h3>
                <p class="s1-sub">បំពេញព័ត៌មានដែលត្រឹមត្រូវ ដូចក្នុងអត្តសញ្ញាណប័ណ្ណ</p>
            </div>
        </div>

        <a-row :gutter="[24, 4]">

            <!-- ── Photo column ── -->
            <a-col :xs="24" :lg="6">
                <div class="photo-section">
                    <div class="photo-label">
                        <CameraOutlined />
                        រូបថត 4×6
                        <span class="req">*</span>
                    </div>
                    <div class="photo-frame">
                        <a-form-item name="photo" :rules="[{ required: true, message: 'សូមបញ្ចូលរូបថត' }]">
                            <ImageUploader
                                v-model="form.photo"
                                label="Photo"
                                name-prefix="avatar"
                                :max-width="800"
                                :quality="0.8"
                                :preview="avatarPreview"
                                @optimized="(file) => (form.photo = file)"
                            />
                        </a-form-item>
                    </div>
                    <p class="photo-hint">JPG/PNG · យ៉ាងតិច 300×400px</p>

                    <!-- Quick info card -->
                    <div class="photo-tips">
                        <div class="tip-row">
                            <span class="tip-dot" style="background:#16a34a"></span>
                            <span>ផ្ទៃខ្នងស/ពណ៌ស</span>
                        </div>
                        <div class="tip-row">
                            <span class="tip-dot" style="background:#2563eb"></span>
                            <span>មុខមើលឃើញច្បាស់</span>
                        </div>
                        <div class="tip-row">
                            <span class="tip-dot" style="background:#d97706"></span>
                            <span>ថតថ្មីៗ (ក្នុងរយៈ ៣ ខែ)</span>
                        </div>
                    </div>
                </div>
            </a-col>

            <!-- ── Fields column ── -->
            <a-col :xs="24" :lg="18">

                <!-- ①  Khmer name -->
                <div class="sub-section">
                    <div class="sub-label">
                        <span class="sub-dot" style="background:#3b82f6"></span>
                        ①  ឈ្មោះជាភាសាខ្មែរ
                    </div>
                    <a-row :gutter="16">
                        <a-col :span="12">
                            <a-form-item label="នាមត្រកូល" name="last_name"
                                :rules="[
                                    { required: true, message: 'សូមបញ្ចូលនាមត្រកូល' },
                                    { pattern: /^[\u1780-\u17D3\s]+$/, message: 'អក្សរខ្មែរប៉ុណ្ណោះ' }
                                ]">
                                <a-input v-model:value="form.last_name" size="large" placeholder="ឧ. ចាន់" />
                            </a-form-item>
                        </a-col>
                        <a-col :span="12">
                            <a-form-item label="នាមខ្លួន" name="first_name"
                                :rules="[
                                    { required: true, message: 'សូមបញ្ចូលនាមខ្លួន' },
                                    { pattern: /^[\u1780-\u17D3\s]+$/, message: 'អក្សរខ្មែរប៉ុណ្ណោះ' }
                                ]">
                                <a-input v-model:value="form.first_name" size="large" placeholder="ឧ. សំណាង" />
                            </a-form-item>
                        </a-col>
                    </a-row>
                </div>

                <!-- ②  Latin name -->
                <div class="sub-section">
                    <div class="sub-label">
                        <span class="sub-dot" style="background:#7c3aed"></span>
                        ②  ឈ្មោះជាអក្សរឡាតាំង (Capital Letters)
                    </div>
                    <a-row :gutter="16">
                        <a-col :span="12">
                            <a-form-item label="LAST NAME" name="latin_last_name"
                                :rules="[
                                    { required: true, message: 'Please enter last name' },
                                    { pattern: /^[A-Z\s]+$/, message: 'CAPITAL LETTERS only' }
                                ]">
                                <a-input
                                    v-model:value="form.latin_last_name"
                                    size="large"
                                    placeholder="CHAN"
                                    @input="toUppercaseEN('latin_last_name')"
                                />
                            </a-form-item>
                        </a-col>
                        <a-col :span="12">
                            <a-form-item label="FIRST NAME" name="latin_first_name"
                                :rules="[
                                    { required: true, message: 'Please enter first name' },
                                    { pattern: /^[A-Z\s]+$/, message: 'CAPITAL LETTERS only' }
                                ]">
                                <a-input
                                    v-model:value="form.latin_first_name"
                                    size="large"
                                    placeholder="SAMNANG"
                                    @input="toUppercaseEN('latin_first_name')"
                                />
                            </a-form-item>
                        </a-col>
                    </a-row>
                </div>

                <!-- ③  General info -->
                <div class="sub-section">
                    <div class="sub-label">
                        <span class="sub-dot" style="background:#d97706"></span>
                        ③  ព័ត៌មានទូទៅ
                    </div>
                    <a-row :gutter="16">
                        <!-- Job -->
                        <a-col :span="12">
                            <a-form-item label="មុខរបរ (Job)" name="job">
                                <a-select
                                    v-model:value="form.job"
                                    size="large"
                                    placeholder="ជ្រើសរើស..."
                                    show-search allow-clear
                                >
                                    <a-select-option value="student">🎓 សិស្ស/និស្សិត</a-select-option>
                                    <a-select-option value="private_sector">💼 បុគ្គលិកឯកជន</a-select-option>
                                    <a-select-option value="government_officer">🏛️ មន្ត្រីរាជការ</a-select-option>
                                    <a-select-option value="self_employed">🏪 អាជីវករ</a-select-option>
                                    <a-select-option value="unemployed">🏠 នៅផ្ទះ</a-select-option>
                                    <a-select-option value="other">📌 ផ្សេងៗ</a-select-option>
                                </a-select>
                            </a-form-item>
                        </a-col>

                        <!-- Phone -->
                        <a-col :span="12">
                            <a-form-item label="ទូរស័ព្ទ (Phone)" name="phone"
                                :rules="[
                                    { required: true, message: 'សូមបញ្ចូលលេខទូរស័ព្ទ' },
                                    { min: 7, message: 'យ៉ាងតិច ៧ ខ្ទង់' },
                                    { max: 10, message: 'មិនអាចលើស ១០ ខ្ទង់' },
                                    { pattern: /^[1-9][0-9]*$/, message: 'មិនចាំបាច់ 0 ខាងមុខ' }
                                ]">
                                <a-input
                                    v-model:value="form.phone"
                                    size="large"
                                    prefix="+855"
                                    placeholder="69717070"
                                    allow-clear
                                    @input="form.phone = form.phone.replace(/[^0-9]/g,'').replace(/^0+/,'')"
                                />
                            </a-form-item>
                        </a-col>

                        <!-- Gender -->
                        <a-col :span="12">
                            <a-form-item label="ភេទ (Gender)" name="gender"
                                :rules="[{ required: true, message: 'សូមជ្រើសរើស' }]">
                                <div class="gender-toggle">
                                    <button type="button"
                                        class="g-btn"
                                        :class="{ active: form.gender === 'male' }"
                                        @click="form.gender = 'male'">
                                        👨 ប្រុស
                                    </button>
                                    <button type="button"
                                        class="g-btn"
                                        :class="{ active: form.gender === 'female' }"
                                        @click="form.gender = 'female'">
                                        👩 ស្រី
                                    </button>
                                </div>
                            </a-form-item>
                        </a-col>

                        <!-- DOB -->
                        <a-col :span="12">
                            <a-form-item label="ថ្ងៃខែឆ្នាំកំណើត (DOB)" name="dob"
                                :rules="[{ required: true, message: 'សូមជ្រើស' }]">
                                <a-date-picker
                                    v-model:value="form.dob"
                                    value-format="YYYY-MM-DD"
                                    style="width:100%"
                                    size="large"
                                    :disabled-date="d => d && d > dayjs().subtract(17, 'year')"
                                    placeholder="YYYY-MM-DD"
                                />
                                <div v-if="form.dob" class="age-pill">
                                    🎂 អាយុ {{ dayjs().diff(dayjs(form.dob), 'year') }} ឆ្នាំ
                                    &nbsp;·&nbsp; (១៧ ឆ្នាំឡើងទៅ)
                                </div>
                            </a-form-item>
                        </a-col>
                    </a-row>
                </div>

            </a-col>
        </a-row>
    </div>
</template>

<script setup>
import ImageUploader from '@/Pages/ImageUploader.vue'
import dayjs from 'dayjs'
import { CameraOutlined, SolutionOutlined } from '@ant-design/icons-vue'

const props = defineProps({
    form:          { type: Object, required: true },
    avatarPreview: { type: String, default: null  }
})

const toUppercaseEN = (field) => {
    if (props.form[field])
        props.form[field] = props.form[field].toUpperCase().replace(/[^A-Z\s]/g, '')
}
</script>

<style scoped>
.s1-root { padding: 4px 0 8px; }

/* ── Header ── */
.s1-header {
    display: flex; align-items: center; gap: 16px;
    margin-bottom: 28px; padding-bottom: 22px;
    border-bottom: 1px solid rgba(128,128,128,0.1);
}
.s1-icon {
    width: 52px; height: 52px; border-radius: 16px;
    background: linear-gradient(135deg, #8b5cf6, #3b82f6);
    color: #fff; font-size: 22px; flex-shrink: 0;
    display: flex; align-items: center; justify-content: center;
    box-shadow: 0 8px 20px rgba(139,92,246,0.28);
}
.s1-title { font-size: 20px; font-weight: 800; margin: 0 0 4px; }
.s1-sub   { font-size: 13px; margin: 0; opacity: .65; }

/* ── Photo ── */
.photo-section {
    display: flex; flex-direction: column;
    align-items: center; gap: 10px;
}
.photo-label {
    display: flex; align-items: center; gap: 7px;
    font-size: 11px; font-weight: 800;
    text-transform: uppercase; letter-spacing: 0.8px; opacity: .7;
}
.req { color: #ef4444; margin-left: 2px; font-size: 14px; }
.photo-frame { width: 160px; border-radius: 18px; overflow: hidden; }
.photo-hint  { font-size: 11px; opacity: .45; text-align: center; margin: 0; }

.photo-tips {
    display: flex; flex-direction: column; gap: 7px;
    padding: 14px 16px; border-radius: 14px;
    background: rgba(128,128,128,0.05);
    border: 1px solid rgba(128,128,128,0.1);
    width: 100%; max-width: 180px;
    margin-top: 4px;
}
.tip-row {
    display: flex; align-items: center; gap: 8px;
    font-size: 12px; font-weight: 600; opacity: .75;
}
.tip-dot { width: 6px; height: 6px; border-radius: 50%; flex-shrink: 0; }

/* ── Sub-sections ── */
.sub-section { margin-bottom: 16px; }
.sub-label {
    display: flex; align-items: center; gap: 8px;
    font-size: 11px; font-weight: 800;
    text-transform: uppercase; letter-spacing: 1px;
    opacity: .6; margin-bottom: 12px;
}
.sub-dot { width: 6px; height: 6px; border-radius: 50%; flex-shrink: 0; }

/* ── Gender toggle ── */
.gender-toggle { display: flex; gap: 10px; }
.g-btn {
    flex: 1; padding: 10px 0; border-radius: 12px;
    border: 1.5px solid rgba(128,128,128,0.2);
    background: transparent; cursor: pointer;
    font-size: 14px; font-weight: 700;
    font-family: inherit;
    transition: all .2s ease; color: inherit;
}
.g-btn:hover   { border-color: #3b82f6; color: #3b82f6; }
.g-btn.active  {
    background: #3b82f6; border-color: #3b82f6; color: #fff;
    box-shadow: 0 4px 12px rgba(59,130,246,0.3);
}

/* ── Age pill ── */
.age-pill {
    display: inline-block; margin-top: 5px;
    background: #eff6ff; color: #2563eb;
    font-size: 11px; font-weight: 700;
    padding: 3px 12px; border-radius: 20px;
}
</style>