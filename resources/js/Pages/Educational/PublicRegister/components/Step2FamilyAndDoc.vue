<template>
    <a-col :span="24">
        <div class="s2-root">

            <!-- ════ Section header ════ -->
            <div class="s2-header">
                <div class="s2-icon">
                    <TeamOutlined />
                </div>
                <div>
                    <h3 class="s2-title">ព័ត៌មានគ្រួសារ និងឯកសារ</h3>
                    <p class="s2-sub">បំពេញព័ត៌មានឳពុកម្តាយ ឯកសារអប់រំ និងទីលំនៅ</p>
                </div>
            </div>

            <!-- ════ PARENTS ════ -->
            <div class="section-block">
                <div class="block-label">
                    <span class="block-dot" style="background:#2563eb"></span>
                    ① ព័ត៌មានឳពុកម្តាយ
                </div>

                <div class="parents-grid">

                    <!-- Father -->
                    <div class="parent-card father-card">
                        <div class="parent-card-head" style="background:linear-gradient(135deg,#1d4ed8,#3b82f6)">
                            <div class="parent-avatar">👨</div>
                            <div>
                                <div class="parent-role">ឳពុក</div>
                                <div class="parent-role-en">Father</div>
                            </div>
                        </div>
                        <div class="parent-fields">
                            <a-row :gutter="[16,4]">
                                <a-col :span="12">
                                    <a-form-item label="នាមត្រកូល" name="father_last_name"
                                        :rules="[{ required: true, message: 'សូមបញ្ចូល' }]">
                                        <a-input v-model:value="form.father_last_name" size="large" />
                                    </a-form-item>
                                </a-col>
                                <a-col :span="12">
                                    <a-form-item label="នាមខ្លួន" name="father_first_name"
                                        :rules="[{ required: true, message: 'សូមបញ្ចូល' }]">
                                        <a-input v-model:value="form.father_first_name" size="large" />
                                    </a-form-item>
                                </a-col>
                                <a-col :span="12">
                                    <a-form-item label="មុខរបរ" name="father_job"
                                        :rules="[{ required: true, message: 'សូមបញ្ចូល' }]">
                                        <a-input v-model:value="form.father_job" size="large" />
                                    </a-form-item>
                                </a-col>
                                <a-col :span="12">
                                    <a-form-item label="ទូរស័ព្ទ" name="father_phone"
                                        :rules="[{ required: true, message: 'សូមបញ្ចូល' }]">
                                        <a-input
                                            v-model:value="form.father_phone"
                                            size="large" prefix="+855"
                                            placeholder="69717070" allow-clear
                                            @input="form.father_phone = form.father_phone.replace(/[^0-9]/g,'').replace(/^0+/,'')"
                                        />
                                    </a-form-item>
                                </a-col>
                            </a-row>
                        </div>
                    </div>

                    <!-- Mother -->
                    <div class="parent-card mother-card">
                        <div class="parent-card-head" style="background:linear-gradient(135deg,#7c3aed,#a78bfa)">
                            <div class="parent-avatar">👩</div>
                            <div>
                                <div class="parent-role">ម្តាយ</div>
                                <div class="parent-role-en">Mother</div>
                            </div>
                        </div>
                        <div class="parent-fields">
                            <a-row :gutter="[16,4]">
                                <a-col :span="12">
                                    <a-form-item label="នាមត្រកូល" name="mother_last_name"
                                        :rules="[{ required: true, message: 'សូមបញ្ចូល' }]">
                                        <a-input v-model:value="form.mother_last_name" size="large" />
                                    </a-form-item>
                                </a-col>
                                <a-col :span="12">
                                    <a-form-item label="នាមខ្លួន" name="mother_first_name"
                                        :rules="[{ required: true, message: 'សូមបញ្ចូល' }]">
                                        <a-input v-model:value="form.mother_first_name" size="large" />
                                    </a-form-item>
                                </a-col>
                                <a-col :span="12">
                                    <a-form-item label="មុខរបរ" name="mother_job"
                                        :rules="[{ required: true, message: 'សូមបញ្ចូល' }]">
                                        <a-input v-model:value="form.mother_job" size="large" />
                                    </a-form-item>
                                </a-col>
                                <a-col :span="12">
                                    <a-form-item label="ទូរស័ព្ទ" name="mother_phone"
                                        :rules="[{ required: true, message: 'សូមបញ្ចូល' }]">
                                        <a-input
                                            v-model:value="form.mother_phone"
                                            size="large" prefix="+855"
                                            placeholder="69717070" allow-clear
                                            @input="form.mother_phone = form.mother_phone.replace(/[^0-9]/g,'').replace(/^0+/,'')"
                                        />
                                    </a-form-item>
                                </a-col>
                            </a-row>
                        </div>
                    </div>

                </div>
            </div>

            <!-- ════ HIGH SCHOOL + DOCUMENTS ════ -->
            <div class="section-block">
                <div class="block-label">
                    <span class="block-dot" style="background:#d97706"></span>
                    ② ព័ត៌មានវិទ្យាល័យ និងឯកសារ
                </div>

                <div class="hs-doc-grid">

                    <!-- High school info -->
                    <div class="info-panel">
                        <div class="panel-head">
                            <div class="panel-icon" style="background:#fef3c7; color:#d97706">
                                <BookOutlined />
                            </div>
                            <div class="panel-title">ព័ត៌មានវិទ្យាល័យ</div>
                        </div>

                        <a-form-item label="ឈ្មោះវិទ្យាល័យ" name="high_school_name"
                            :rules="[{ required: true, message: 'សូមបញ្ចូល' }]">
                            <a-auto-complete
                                v-model:value="form.high_school_name"
                                size="large"
                                placeholder="វាយបញ្ចូល ឬជ្រើស..."
                                :options="schoolOptions"
                                filter-option
                            />
                        </a-form-item>

                        <a-row :gutter="16">
                            <a-col :span="12">
                                <a-form-item label="ឆ្នាំបញ្ចប់" name="high_school_year"
                                    :rules="[{ required: true, message: 'សូមជ្រើស' }]">
                                    <a-date-picker
                                        v-model:value="form.high_school_year"
                                        picker="year" size="large"
                                        style="width:100%"
                                        value-format="YYYY"
                                        placeholder="ជ្រើសឆ្នាំ"
                                    />
                                </a-form-item>
                            </a-col>
                            <a-col :span="12">
                                <a-form-item label="និទ្ទេស (Grade)" name="diploma_grade"
                                    :rules="[{ required: true, message: 'សូមជ្រើស' }]">
                                    <a-select v-model:value="form.diploma_grade" size="large" placeholder="Grade">
                                        <a-select-option v-for="g in ['A','B','C','D','E','F']" :key="g" :value="g">
                                            <span class="grade-opt" :style="{ color: gradeColor(g) }">
                                                {{ g }}
                                            </span>
                                        </a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>
                        </a-row>
                    </div>

                    <!-- Documents -->
                    <div class="info-panel">
                        <div class="panel-head">
                            <div class="panel-icon" style="background:#ede9fe; color:#7c3aed">
                                <FileProtectOutlined />
                            </div>
                            <div class="panel-title">ឯកសារ (Documents)</div>
                        </div>

                        <div class="doc-uploaders">
                            <div class="doc-upload-item">
                                <div class="doc-label">
                                    <IdcardOutlined style="color:#2563eb" />
                                    អត្តសញ្ញាណប័ណ្ណ
                                </div>
                                <a-form-item>
                                    <ImageUploader
                                        v-model="form.identity_card_photo"
                                        :preview="previewIdentityCard"
                                        label="ID Card"
                                        name-prefix="id_card"
                                        :max-width="1200" :quality="0.8"
                                        @optimized="(f) => (form.identity_card_photo = f)"
                                    />
                                </a-form-item>
                            </div>

                            <div class="doc-upload-item">
                                <div class="doc-label">
                                    <FileDoneOutlined style="color:#7c3aed" />
                                    សញ្ញាបត្រទុតិយភូមិ
                                </div>
                                <a-form-item>
                                    <ImageUploader
                                        v-model="form.high_school_diploma_image"
                                        :preview="previewHighSchoolDiploma"
                                        label="Diploma"
                                        name-prefix="diploma"
                                        :max-width="1200" :quality="0.8"
                                        @optimized="(f) => (form.high_school_diploma_image = f)"
                                    />
                                </a-form-item>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- ════ ADDRESSES ════ -->
            <div class="section-block">
                <div class="block-label">
                    <span class="block-dot" style="background:#16a34a"></span>
                    ③ ទីលំនៅ / ទីកន្លែងកំណើត
                </div>

                <div class="address-grid">

                    <!-- Current address -->
                    <div class="address-panel">
                        <div class="panel-head">
                            <div class="panel-icon" style="background:#dcfce7; color:#16a34a">
                                <EnvironmentOutlined />
                            </div>
                            <div>
                                <div class="panel-title">ទីលំនៅបច្ចុប្បន្ន</div>
                                <div class="panel-hint">Current Address</div>
                            </div>
                        </div>
                        <a-form-item name="current_address_detail"
                            :rules="[{ required: true, message: 'សូមបំពេញ' }]">
                            <LocationSelector
                                @data="e => {
                                    form.current_province = e.province
                                    form.current_district = e.district
                                    form.current_commune  = e.commune
                                    form.current_village  = e.village
                                    form.current_address_detail = e.detail
                                }"
                                :province="existingData?.current_province"
                                :district="existingData?.current_district"
                                :commune="existingData?.current_commune"
                                :village="existingData?.current_village"
                                :hide-detail="true"
                            />
                            <div v-if="form.current_address_detail" class="addr-preview">
                                <EnvironmentFilled style="color:#16a34a" />
                                {{ form.current_address_detail }}
                            </div>
                        </a-form-item>
                    </div>

                    <!-- Place of birth -->
                    <div class="address-panel">
                        <div class="panel-head">
                            <div class="panel-icon" style="background:#fef9c3; color:#ca8a04">
                                <HomeOutlined />
                            </div>
                            <div>
                                <div class="panel-title">ទីកន្លែងកំណើត</div>
                                <div class="panel-hint">Place of Birth</div>
                            </div>
                        </div>
                        <a-form-item name="pob_address_detail"
                            :rules="[{ required: true, message: 'សូមបំពេញ' }]">
                            <LocationSelector
                                @data="e => {
                                    form.pob_province = e.province
                                    form.pob_district = e.district
                                    form.pob_commune  = e.commune
                                    form.pob_village  = e.village
                                    form.pob_address_detail = e.detail
                                }"
                                :province="existingData?.pob_province"
                                :district="existingData?.pob_district"
                                :commune="existingData?.pob_commune"
                                :village="existingData?.pob_village"
                                :hide-detail="true"
                            />
                            <div v-if="form.pob_address_detail" class="addr-preview">
                                <EnvironmentFilled style="color:#ca8a04" />
                                {{ form.pob_address_detail }}
                            </div>
                        </a-form-item>
                    </div>

                </div>
            </div>

        </div>
    </a-col>
</template>

<script setup>
import ImageUploader    from '@/Pages/ImageUploader.vue'
import LocationSelector from '@/Pages/components/LocationSelector.vue'
import {
    TeamOutlined, BookOutlined,
    FileProtectOutlined, IdcardOutlined, FileDoneOutlined,
    EnvironmentOutlined, EnvironmentFilled, HomeOutlined
} from '@ant-design/icons-vue'

const props = defineProps({
    form:                     { type: Object, required: true      },
    existingData:             { type: Object, default: () => ({}) },
    previewIdentityCard:      { type: String, default: null       },
    previewHighSchoolDiploma: { type: String, default: null       },
})

const schoolOptions = [
    'វិទ្យាល័យ សិរីសោភ័ណ','វិទ្យាល័យ ម៉ុងរឺទ្ធី និមិត្ត',
    'វិទ្យាល័យ ភ្នំស្រុក','វិទ្យាល័យ ព្រះនេត្រព្រះ',
    'វិទ្យាល័យ ទឹកជោរ','វិទ្យាល័យ កូប',
    'វិទ្យាល័យ ម៉ាឡៃ','វិទ្យាល័យ អូរជម្រៅ',
    'វិទ្យាល័យ និមិត្ត','វិទ្យាល័យ បន្ទាយឆ្មារ',
    'វិទ្យាល័យ ថ្មពួក',
].map(v => ({ value: v }))

const gradeColor = (g) => {
    const m = { A:'#16a34a', B:'#2563eb', C:'#d97706', D:'#ea580c', E:'#dc2626', F:'#9f1239' }
    return m[g] ?? '#64748b'
}
</script>

<style scoped>
.s2-root { padding: 4px 0 8px; }

/* ── Header ── */
.s2-header {
    display: flex; align-items: center; gap: 16px;
    margin-bottom: 28px; padding-bottom: 22px;
    border-bottom: 1px solid rgba(128,128,128,0.1);
}
.s2-icon {
    width: 52px; height: 52px; border-radius: 16px;
    background: linear-gradient(135deg, #2563eb, #06b6d4);
    color: #fff; font-size: 22px; flex-shrink: 0;
    display: flex; align-items: center; justify-content: center;
    box-shadow: 0 8px 20px rgba(37,99,235,0.28);
}
.s2-title { font-size: 20px; font-weight: 800; margin: 0 0 4px; }
.s2-sub   { font-size: 13px; margin: 0; opacity: .65; }

/* ── Section blocks ── */
.section-block { margin-bottom: 32px; }
.block-label {
    display: flex; align-items: center; gap: 8px;
    font-size: 11px; font-weight: 800;
    text-transform: uppercase; letter-spacing: 1.2px;
    opacity: .6; margin-bottom: 16px;
}
.block-dot { width: 6px; height: 6px; border-radius: 50%; flex-shrink: 0; }

/* ── Parents grid ── */
.parents-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.parent-card {
    border-radius: 20px; overflow: hidden;
    border: 1px solid rgba(128,128,128,0.12);
    box-shadow: 0 4px 16px rgba(0,0,0,0.05);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}
.parent-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 32px rgba(0,0,0,0.09);
}

.parent-card-head {
    display: flex; align-items: center; gap: 14px;
    padding: 16px 20px; color: #fff;
}
.parent-avatar { font-size: 28px; }
.parent-role   { font-size: 16px; font-weight: 800; }
.parent-role-en{ font-size: 11px; font-weight: 600; opacity: .8; }

.parent-fields { padding: 20px; }

/* ── HS + Docs grid ── */
.hs-doc-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

/* ── Info panels ── */
.info-panel {
    border-radius: 18px; overflow: hidden;
    border: 1px solid rgba(128,128,128,0.12);
    padding: 20px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.04);
}
.panel-head {
    display: flex; align-items: center; gap: 12px;
    margin-bottom: 18px;
}
.panel-icon {
    width: 40px; height: 40px; border-radius: 12px; flex-shrink: 0;
    display: flex; align-items: center; justify-content: center;
    font-size: 18px;
}
.panel-title { font-size: 14px; font-weight: 800; }
.panel-hint  { font-size: 11px; opacity: .55; margin-top: 2px; }

/* Grade option */
.grade-opt { font-weight: 800; font-size: 15px; }

/* Doc uploaders */
.doc-uploaders {
    display: grid; grid-template-columns: 1fr 1fr; gap: 16px;
}
.doc-upload-item {}
.doc-label {
    display: flex; align-items: center; gap: 7px;
    font-size: 12px; font-weight: 700; opacity: .7;
    margin-bottom: 8px;
}

/* ── Address grid ── */
.address-grid {
    display: grid; grid-template-columns: 1fr 1fr; gap: 20px;
}
.address-panel {
    border-radius: 18px; border: 1px solid rgba(128,128,128,0.12);
    padding: 20px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.04);
}

.addr-preview {
    display: flex; align-items: flex-start; gap: 8px;
    margin-top: 8px; padding: 10px 14px;
    background: rgba(128,128,128,0.05);
    border-radius: 10px; font-size: 13px;
    font-weight: 600; line-height: 1.5;
}

/* ── Responsive ── */
@media (max-width: 900px) {
    .parents-grid,
    .hs-doc-grid,
    .address-grid { grid-template-columns: 1fr; }
    .doc-uploaders { grid-template-columns: 1fr; }
}
</style>





