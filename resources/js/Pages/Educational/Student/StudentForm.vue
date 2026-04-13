<template>
    <a-card :title="modeTitle">
        <template #extra>
            <Link v-if="mode === 'edit'" :href="`/students/${student?.id}/edit`">
                <a-tooltip title="Open full page">
                    <i class="fa-solid fa-up-right-from-square text-gray-400 hover:text-blue-500 transition-colors" />
                </a-tooltip>
            </Link>
            <Link v-else href="/students/create">
                <a-tooltip title="Open full page">
                    <i class="fa-solid fa-up-right-from-square text-gray-400 hover:text-blue-500 transition-colors" />
                </a-tooltip>
            </Link>
        </template>

        <!-- ===== LOADING SKELETON ===== -->
        <div v-if="loadingStudent">
            <a-skeleton-button active block style="height: 32px; margin-bottom: 24px;" />
            <a-row :gutter="[16, 16]">
                <a-col :xs="24" :md="6">
                    <a-skeleton-image active style="width: 150px; height: 150px;" />
                </a-col>
                <a-col :xs="24" :md="18">
                    <a-row :gutter="[16, 16]">
                        <a-col :xs="12" :md="8" v-for="n in 8" :key="n">
                            <a-skeleton active :title="false" :paragraph="{ rows: 1, width: '40%' }" style="margin-bottom: 4px" />
                            <a-skeleton-input active size="default" style="width: 100%;" />
                        </a-col>
                    </a-row>
                </a-col>
            </a-row>
        </div>

        <!-- ===== REAL FORM ===== -->
        <div v-else>
            <a-form layout="vertical" @submit.prevent="submit">
                <a-tabs v-model:activeKey="activeTab" type="card">

                    <!-- ─────── Tab: Personal ─────── -->
                    <a-tab-pane key="personal">
                        <template #tab>
                            <span><i class="fa-solid fa-user me-1" />{{ t('personal_info') }}</span>
                        </template>

                        <a-row :gutter="[16, 16]">
                            <!-- Avatar -->
                            <a-col :xs="24" :md="5" class="flex flex-col items-center">
                                <ImageUploader
                                    v-model="form.avatar"
                                    name-prefix="avatar"
                                    :preview="storage(form.avatar_url)"
                                    @optimized="f => form.avatar = f"
                                    style="width: 150px; height: 150px;"
                                />
                                <p class="mt-2 text-gray-400 text-xs">
                                    <i class="fa-solid fa-camera me-1" />{{ t('student_photo') }}
                                </p>
                            </a-col>

                            <!-- Fields -->
                            <a-col :xs="24" :md="19">
                                <a-row :gutter="[12, 0]">

                                    <!-- Code + Academic Year + Status -->
                                    <a-col :xs="24" :md="8">
                                        <a-form-item :validate-status="v('code')" :help="form.error.code?.[0]">
                                            <template #label><i class="fa-solid fa-hashtag me-1 text-blue-400" />{{ t('code') }}</template>
                                            <a-input v-model:value="form.code" :placeholder="t('automatic_ph')">
                                                <template #prefix><i class="fa-solid fa-hashtag text-gray-300" /></template>
                                            </a-input>
                                        </a-form-item>
                                    </a-col>

                                    <a-col :xs="24" :md="8">
                                        <a-form-item :validate-status="v('academic_year_id')">
                                            <template #label><i class="fa-solid fa-calendar-days me-1 text-blue-400" />{{ t('academic_year') }}</template>
                                            <a-select v-model:value="form.academic_year_id" style="width:100%" :options="academicYearOptions" allow-clear :placeholder="t('ph_select')" />
                                        </a-form-item>
                                    </a-col>

                                    <a-col :xs="12" :md="4">
                                        <a-form-item>
                                            <template #label><i class="fa-solid fa-circle-dot me-1 text-green-500" />{{ t('status') }}</template>
                                            <a-select v-model:value="form.status" style="width:100%">
                                                <a-select-option value="active"><a-badge status="success" />{{ t('active') }}</a-select-option>
                                                <a-select-option value="inactive"><a-badge status="default" />{{ t('inactive') }}</a-select-option>
                                                <a-select-option value="suspended"><a-badge status="warning" />{{ t('suspended') }}</a-select-option>
                                                <a-select-option value="graduated"><a-badge status="processing" />{{ t('graduated') }}</a-select-option>
                                                <a-select-option value="dropped"><a-badge status="error" />{{ t('dropped') }}</a-select-option>
                                            </a-select>
                                        </a-form-item>
                                    </a-col>

                                    <a-col :xs="12" :md="4">
                                        <a-form-item>
                                            <template #label><i class="fa-solid fa-shield-halved me-1 text-purple-500" />{{ t('verification_status') }}</template>
                                            <a-select v-model:value="form.verification_status" style="width:100%">
                                                <a-select-option value="pending"><a-badge status="warning" />{{ t('pending') }}</a-select-option>
                                                <a-select-option value="verified"><a-badge status="success" />{{ t('verified') }}</a-select-option>
                                                <a-select-option value="rejected"><a-badge status="error" />{{ t('rejected') }}</a-select-option>
                                            </a-select>
                                        </a-form-item>
                                    </a-col>

                                    <!-- Names -->
                                    <a-col :xs="12" :md="8">
                                        <a-form-item :validate-status="v('last_name')" :help="form.error.last_name?.[0]">
                                            <template #label><i class="fa-solid fa-font me-1 text-blue-400" />{{ t('last_name') }}</template>
                                            <a-input v-model:value="form.last_name">
                                                <template #prefix><i class="fa-solid fa-user text-gray-300" /></template>
                                            </a-input>
                                        </a-form-item>
                                    </a-col>

                                    <a-col :xs="12" :md="8">
                                        <a-form-item :validate-status="v('first_name')" :help="form.error.first_name?.[0]">
                                            <template #label><i class="fa-solid fa-font me-1 text-blue-400" />{{ t('first_name') }}</template>
                                            <a-input v-model:value="form.first_name">
                                                <template #prefix><i class="fa-solid fa-user text-gray-300" /></template>
                                            </a-input>
                                        </a-form-item>
                                    </a-col>

                                    <a-col :xs="12" :md="8">
                                        <a-form-item :validate-status="v('gender')">
                                            <template #label><i class="fa-solid fa-venus-mars me-1 text-pink-400" />{{ t('gender') }}</template>
                                            <a-select v-model:value="form.gender" style="width:100%">
                                                <a-select-option value="male"><i class="fa-solid fa-mars me-1 text-blue-500" />{{ t('male') }}</a-select-option>
                                                <a-select-option value="female"><i class="fa-solid fa-venus me-1 text-pink-500" />{{ t('female') }}</a-select-option>
                                                <a-select-option value="other"><i class="fa-solid fa-genderless me-1 text-gray-400" />{{ t('other') }}</a-select-option>
                                            </a-select>
                                        </a-form-item>
                                    </a-col>

                                    <a-col :xs="12" :md="8">
                                        <a-form-item :validate-status="v('latin_last_name')">
                                            <template #label><i class="fa-solid fa-a me-1 text-indigo-400" />{{ t('latin_last_name') }}</template>
                                            <a-input v-model:value="form.latin_last_name" placeholder="LAST NAME">
                                                <template #prefix><i class="fa-solid fa-a text-gray-300" /></template>
                                            </a-input>
                                        </a-form-item>
                                    </a-col>

                                    <a-col :xs="12" :md="8">
                                        <a-form-item :validate-status="v('latin_first_name')">
                                            <template #label><i class="fa-solid fa-a me-1 text-indigo-400" />{{ t('latin_first_name') }}</template>
                                            <a-input v-model:value="form.latin_first_name" placeholder="FIRST NAME">
                                                <template #prefix><i class="fa-solid fa-a text-gray-300" /></template>
                                            </a-input>
                                        </a-form-item>
                                    </a-col>

                                    <a-col :xs="12" :md="8">
                                        <a-form-item :validate-status="v('dob')">
                                            <template #label><i class="fa-solid fa-cake-candles me-1 text-orange-400" />{{ t('dob') }}</template>
                                            <a-date-picker v-model:value="dob" style="width:100%" value-format="YYYY-MM-DD" />
                                        </a-form-item>
                                    </a-col>

                                    <a-col :xs="12" :md="8">
                                        <a-form-item :validate-status="v('phone')">
                                            <template #label><i class="fa-solid fa-phone me-1 text-green-500" />{{ t('phone') }}</template>
                                            <a-input v-model:value="form.phone">
                                                <template #prefix><i class="fa-solid fa-phone text-gray-300" /></template>
                                            </a-input>
                                        </a-form-item>
                                    </a-col>

                                </a-row>
                            </a-col>
                        </a-row>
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

                    <!-- ─────── Tab: Parents ─────── -->
                    <a-tab-pane key="parents">
                        <template #tab>
                            <span><i class="fa-solid fa-people-group me-1" />{{ t('guardian') }}</span>
                        </template>

                        <a-row :gutter="16">
                            <a-col :xs="24" :md="12">
                                <a-card size="small">
                                    <template #title>
                                        <i class="fa-solid fa-person-dress me-1 text-pink-500" />{{ t('mother_info') }}
                                    </template>
                                    <a-row :gutter="8">
                                        <a-col :span="12">
                                            <a-form-item :label="t('last_name')">
                                                <a-input v-model:value="form.parents.mom.last_name">
                                                    <template #prefix><i class="fa-solid fa-user text-gray-300" /></template>
                                                </a-input>
                                            </a-form-item>
                                        </a-col>
                                        <a-col :span="12">
                                            <a-form-item :label="t('first_name')">
                                                <a-input v-model:value="form.parents.mom.first_name">
                                                    <template #prefix><i class="fa-solid fa-user text-gray-300" /></template>
                                                </a-input>
                                            </a-form-item>
                                        </a-col>
                                        <a-col :span="24">
                                            <a-form-item>
                                                <template #label><i class="fa-solid fa-phone me-1 text-green-500" />{{ t('phone') }}</template>
                                                <a-input v-model:value="form.parents.mom.phone">
                                                    <template #prefix><i class="fa-solid fa-phone text-gray-300" /></template>
                                                </a-input>
                                            </a-form-item>
                                        </a-col>
                                    </a-row>
                                </a-card>
                            </a-col>

                            <a-col :xs="24" :md="12">
                                <a-card size="small">
                                    <template #title>
                                        <i class="fa-solid fa-person me-1 text-blue-500" />{{ t('father_info') }}
                                    </template>
                                    <a-row :gutter="8">
                                        <a-col :span="12">
                                            <a-form-item :label="t('last_name')">
                                                <a-input v-model:value="form.parents.dad.last_name">
                                                    <template #prefix><i class="fa-solid fa-user text-gray-300" /></template>
                                                </a-input>
                                            </a-form-item>
                                        </a-col>
                                        <a-col :span="12">
                                            <a-form-item :label="t('first_name')">
                                                <a-input v-model:value="form.parents.dad.first_name">
                                                    <template #prefix><i class="fa-solid fa-user text-gray-300" /></template>
                                                </a-input>
                                            </a-form-item>
                                        </a-col>
                                        <a-col :span="24">
                                            <a-form-item>
                                                <template #label><i class="fa-solid fa-phone me-1 text-green-500" />{{ t('phone') }}</template>
                                                <a-input v-model:value="form.parents.dad.phone">
                                                    <template #prefix><i class="fa-solid fa-phone text-gray-300" /></template>
                                                </a-input>
                                            </a-form-item>
                                        </a-col>
                                    </a-row>
                                </a-card>
                            </a-col>
                        </a-row>
                    </a-tab-pane>

                    <!-- ─────── Tab: Education ─────── -->
                    <a-tab-pane key="education">
                        <template #tab>
                            <span><i class="fa-solid fa-graduation-cap me-1" />{{ t('education') }}</span>
                        </template>

                        <a-row :gutter="[12, 0]">
                            <a-col :xs="24" :md="12">
                                <a-form-item>
                                    <template #label><i class="fa-solid fa-school me-1 text-blue-400" />{{ t('high_school_name') }}</template>
                                    <a-input v-model:value="form.education.high_school_name">
                                        <template #prefix><i class="fa-solid fa-school text-gray-300" /></template>
                                    </a-input>
                                </a-form-item>
                            </a-col>
                            <a-col :xs="24" :md="6">
                                <a-form-item>
                                    <template #label><i class="fa-solid fa-calendar me-1 text-blue-400" />{{ t('graduation_year') }}</template>
                                    <a-input v-model:value="form.education.high_school_year" placeholder="e.g. 2020" maxlength="4">
                                        <template #prefix><i class="fa-solid fa-calendar-check text-gray-300" /></template>
                                    </a-input>
                                </a-form-item>
                            </a-col>
                            <a-col :xs="24" :md="6">
                                <a-form-item>
                                    <template #label><i class="fa-solid fa-star me-1 text-yellow-400" />{{ t('grade') }}</template>
                                    <a-input v-model:value="form.education.diploma_grade" placeholder="A / B / ...">
                                        <template #prefix><i class="fa-solid fa-award text-gray-300" /></template>
                                    </a-input>
                                </a-form-item>
                            </a-col>
                            <a-col :xs="24" :md="12">
                                <a-form-item>
                                    <template #label><i class="fa-solid fa-file-certificate me-1 text-green-500" />{{ t('diploma_no') }}</template>
                                    <a-input v-model:value="form.education.diploma_no" placeholder="Diploma No.">
                                        <template #prefix><i class="fa-solid fa-id-card text-gray-300" /></template>
                                    </a-input>
                                </a-form-item>
                            </a-col>
                        </a-row>
                    </a-tab-pane>

                    <!-- ─────── Tab: Documents ─────── -->
                    <a-tab-pane key="documents">
                        <template #tab>
                            <span><i class="fa-solid fa-folder-open me-1" />{{ t('documents') }}</span>
                        </template>

                        <a-row :gutter="[12, 0]">
                            <a-col :xs="24" :md="12">
                                <a-form-item>
                                    <template #label><i class="fa-solid fa-id-card me-1 text-blue-500" />{{ t('id_card_no') }}</template>
                                    <a-input v-model:value="form.document.identity_card_no" placeholder="Identity card No.">
                                        <template #prefix><i class="fa-solid fa-credit-card text-gray-300" /></template>
                                    </a-input>
                                </a-form-item>
                            </a-col>

                            <a-col :xs="24" :md="12">
                                <a-form-item>
                                    <template #label><i class="fa-solid fa-image me-1 text-blue-400" />{{ t('id_card_photo') }}</template>
                                    <a-upload
                                        :before-upload="f => { form.document.identity_card_photo = f; return false }"
                                        :show-upload-list="false"
                                        accept="image/*"
                                    >
                                        <a-button>
                                            <i class="fa-solid fa-upload me-1" />
                                            {{ form.document.identity_card_photo?.name ?? t('select_image') }}
                                        </a-button>
                                    </a-upload>
                                    <div v-if="form.document.identity_card_photo_url" class="mt-2">
                                        <img :src="`/storage/${form.document.identity_card_photo_url}`" class="h-20 rounded border object-cover" />
                                    </div>
                                </a-form-item>
                            </a-col>

                            <a-col :xs="24" :md="12">
                                <a-form-item>
                                    <template #label><i class="fa-solid fa-scroll me-1 text-green-500" />{{ t('diploma_image') }}</template>
                                    <a-upload
                                        :before-upload="f => { form.document.high_school_diploma_image = f; return false }"
                                        :show-upload-list="false"
                                        accept="image/*"
                                    >
                                        <a-button>
                                            <i class="fa-solid fa-upload me-1" />
                                            {{ form.document.high_school_diploma_image?.name ?? t('select_image') }}
                                        </a-button>
                                    </a-upload>
                                    <div v-if="form.document.high_school_diploma_image_url" class="mt-2">
                                        <img :src="`/storage/${form.document.high_school_diploma_image_url}`" class="h-20 rounded border object-cover" />
                                    </div>
                                </a-form-item>
                            </a-col>
                        </a-row>
                    </a-tab-pane>

                </a-tabs>

                <!-- ── Footer ── -->
                <div class="flex justify-end gap-3 mt-6 border-t pt-4">
                    <a-button @click="$emit('cancel')">
                        <i class="fa-solid fa-arrow-left me-1" />{{ t('back') }}
                    </a-button>
                    <a-button type="primary" :loading="loading" html-type="submit">
                        <i v-if="!loading" :class="mode === 'edit' ? 'fa-solid fa-pen-to-square' : 'fa-solid fa-floppy-disk'" class="me-1" />
                        {{ mode === 'edit' ? t('update_student') : t('add_student') }}
                    </a-button>
                </div>

            </a-form>
        </div>
    </a-card>
</template>

<script setup>
import ImageUploader from '@/Pages/ImageUploader.vue'
import LocationSelector from '@/Pages/components/LocationSelector.vue'
import { Link } from '@inertiajs/vue3'
import { ref, reactive, computed, onMounted } from 'vue'
import axios from 'axios'
import dayjs from 'dayjs'
import { message } from 'ant-design-vue'
import { useI18n } from 'vue-i18n'

const { t } = useI18n()

const props = defineProps({
    id:            { type: Number, default: null },
    student:       { type: Object, default: null },
    mode:          { type: String, default: 'create' },
    academicYears: { type: Array,  default: () => [] },
})

const emit = defineEmits(['saved', 'cancel', 'createsuccess', 'updatesuccess'])

const activeTab      = ref('personal')
const loadingStudent = ref(false)
const loading        = ref(false)
const dob            = ref(null)

// ─── form state ──────────────────────────────────────────────
const form = reactive({
    // Student
    code:                '',
    academic_year_id:    null,
    status:              'active',
    verification_status: 'pending',

    // UserInformation
    first_name: '', last_name: '',
    latin_first_name: '', latin_last_name: '',
    gender: 'male',
    dob:    null,
    phone:  '',

    // Addresses
    birth_address:    '',
    birth_province:   '', birth_district: '', birth_commune: '', birth_village: '',
    current_address:  '',
    current_province: '', current_district: '', current_commune: '', current_village: '',

    // Avatar
    avatar: null, avatar_url: null,
    cover:  null, cover_url:  null,

    // Parents
    parents: {
        mom: { first_name: '', last_name: '', phone: '', gender: 'female' },
        dad: { first_name: '', last_name: '', phone: '', gender: 'male'   },
    },

    // Education
    education: {
        high_school_name:  '',
        high_school_year:  '',
        diploma_no:        '',
        diploma_grade:     '',
    },

    // Documents
    document: {
        identity_card_no:               '',
        identity_card_photo:             null,
        identity_card_photo_url:         null,
        high_school_diploma_image:       null,
        high_school_diploma_image_url:   null,
    },

    error: {},
})

// ─── computed ────────────────────────────────────────────────
const studentId = computed(() => props.id ?? props.student?.id ?? null)
const modeTitle = computed(() => props.mode === 'edit' ? t('edit_student') : t('add_student'))

const academicYearOptions = computed(() =>
    props.academicYears.map(y => ({ value: y.id, label: y.name }))
)

// ─── helpers ─────────────────────────────────────────────────
const storage = p => p ? `/storage/${p}` : null
const v       = f => form.error[f] ? 'error' : ''

const handleLocationUpdate = (type, data) => {
    const pfx = type === 'current' ? 'current' : 'birth'
    form[`${pfx}_province`] = data.province
    form[`${pfx}_district`] = data.district
    form[`${pfx}_commune`]  = data.commune
    form[`${pfx}_village`]  = data.village
    form[`${pfx}_address`]  = data.detail
}

// ─── load student data ────────────────────────────────────────
const loadStudent = async () => {
    if (!studentId.value) return
    loadingStudent.value = true
    try {
        const res = await axios.get(`/students/${studentId.value}/json`)
        const s   = res.data.data

        // Student fields
        form.code                = s.code                || ''
        form.academic_year_id    = s.academic_year_id    ?? null
        form.status              = s.status              || 'active'
        form.verification_status = s.verification_status || 'pending'

        // UserInformation
        const ui = s.user_information || {}
        form.first_name       = ui.first_name       || ''
        form.last_name        = ui.last_name        || ''
        form.latin_first_name = ui.latin_first_name || ''
        form.latin_last_name  = ui.latin_last_name  || ''
        form.gender           = ui.gender           || 'male'
        form.dob              = ui.dob              || null
        dob.value             = form.dob ? dayjs(form.dob) : null
        form.phone            = ui.phone            || ''
        form.avatar_url       = ui.avatar           || null
        form.cover_url        = ui.cover            || null

        // Addresses
        const ba = ui.birth_address   || {}
        form.birth_province = ba.province      || ''
        form.birth_district = ba.district      || ''
        form.birth_commune  = ba.commune       || ''
        form.birth_village  = ba.village       || ''
        form.birth_address  = ba.address_line1 || ''

        const ca = ui.current_address || {}
        form.current_province = ca.province      || ''
        form.current_district = ca.district      || ''
        form.current_commune  = ca.commune       || ''
        form.current_village  = ca.village       || ''
        form.current_address  = ca.address_line1 || ''

        // Parents
        if (ui.mom) {
            form.parents.mom.first_name = ui.mom.first_name || ''
            form.parents.mom.last_name  = ui.mom.last_name  || ''
            form.parents.mom.phone      = ui.mom.phone      || ''
        }
        if (ui.dad) {
            form.parents.dad.first_name = ui.dad.first_name || ''
            form.parents.dad.last_name  = ui.dad.last_name  || ''
            form.parents.dad.phone      = ui.dad.phone      || ''
        }

        // Education
        const edu = s.education || {}
        form.education.high_school_name = edu.high_school_name || ''
        form.education.high_school_year = edu.high_school_year || ''
        form.education.diploma_no       = edu.diploma_no       || ''
        form.education.diploma_grade    = edu.diploma_grade    || ''

        // Documents
        const doc = s.document || {}
        form.document.identity_card_no             = doc.identity_card_no             || ''
        form.document.identity_card_photo_url      = doc.identity_card_photo          || null
        form.document.high_school_diploma_image_url= doc.high_school_diploma_image    || null

    } catch (err) {
        console.error(err)
        message.error(t('msg_op_failed'))
    } finally {
        loadingStudent.value = false
    }
}

onMounted(() => {
    if (props.mode === 'edit' || studentId.value) loadStudent()
})

// ─── build multipart payload ──────────────────────────────────
const buildFormData = () => {
    const fd = new FormData()

    // Student-level fields
    const studentFields = ['code', 'academic_year_id', 'status', 'verification_status']
    studentFields.forEach(f => fd.append(f, form[f] ?? ''))

    // UserInformation fields
    const uiFields = [
        'first_name', 'last_name', 'latin_first_name', 'latin_last_name',
        'gender', 'dob', 'phone',
        'birth_address',   'birth_province',   'birth_district',   'birth_commune',   'birth_village',
        'current_address', 'current_province', 'current_district', 'current_commune', 'current_village',
    ]
    uiFields.forEach(f => fd.append(f, form[f] ?? ''))

    if (form.avatar instanceof File) fd.append('avatar', form.avatar)
    if (form.cover  instanceof File) fd.append('cover',  form.cover)

    // Parents
    fd.append('parents[mom][first_name]', form.parents.mom.first_name)
    fd.append('parents[mom][last_name]',  form.parents.mom.last_name)
    fd.append('parents[mom][phone]',      form.parents.mom.phone)
    fd.append('parents[mom][gender]',     'female')
    fd.append('parents[dad][first_name]', form.parents.dad.first_name)
    fd.append('parents[dad][last_name]',  form.parents.dad.last_name)
    fd.append('parents[dad][phone]',      form.parents.dad.phone)
    fd.append('parents[dad][gender]',     'male')

    // Education
    fd.append('education[high_school_name]', form.education.high_school_name)
    fd.append('education[high_school_year]', form.education.high_school_year)
    fd.append('education[diploma_no]',       form.education.diploma_no)
    fd.append('education[diploma_grade]',    form.education.diploma_grade)

    // Documents
    fd.append('document[identity_card_no]', form.document.identity_card_no)
    if (form.document.identity_card_photo instanceof File)
        fd.append('document[identity_card_photo]', form.document.identity_card_photo)
    if (form.document.high_school_diploma_image instanceof File)
        fd.append('document[high_school_diploma_image]', form.document.high_school_diploma_image)

    return fd
}

// ─── submit ──────────────────────────────────────────────────
const submit = async () => {
    loading.value = true
    form.error    = {}
    const fd      = buildFormData()
    let url       = '/students'

    if (props.mode === 'edit') {
        url = `/students/${studentId.value}`
        fd.append('_method', 'PUT')
    }

    try {
        const res = await axios.post(url, fd)
        message.success(t('msg_saved_success'))
        emit('saved', res.data)
        props.mode === 'create'
            ? emit('createsuccess', res.data)
            : emit('updatesuccess', res.data)
    } catch (err) {
        if (err.response?.status === 422) {
            form.error = err.response.data.errors
            message.error(t('msg_correct_errors'))
            // Jump to the first tab that has an error
            if (form.error.first_name || form.error.last_name || form.error.code)
                activeTab.value = 'personal'
        } else {
            message.error(err.response?.data?.message || t('msg_op_failed'))
            console.error(err)
        }
    } finally {
        loading.value = false
    }
}
</script>
