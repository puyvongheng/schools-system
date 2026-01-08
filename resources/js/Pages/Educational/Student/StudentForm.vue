<template>
    <a-card :title="modeTitle" bordered>

        <!-- ================= LOADING SKELETON ================= -->
        <div v-if="loadingStudent" class="py-4">

            <!-- Steps Skeleton -->
            <a-skeleton-button active block style="height: 32px; margin-bottom: 24px;" />

            <a-row :gutter="[16, 16]">
                <!-- LEFT: Avatar Skeleton -->
                <a-col :xs="24" :md="6">
                    <a-space direction="vertical" size="large">
                        <!-- Mimic Avatar -->
                        <a-skeleton-image active style="width: 150px; height: 150px;" />
                        <!-- Mimic Cover (hidden in logic but good to keep space or just hide) -->
                    </a-space>
                </a-col>

                <!-- RIGHT: Inputs Grid Skeleton -->
                <a-col :xs="24" :md="18">
                    <a-row :gutter="[16, 16]">
                        <!-- Loop 8 times to simulate the input fields -->
                        <a-col :xs="12" :md="7" v-for="n in 8" :key="n">
                            <!-- Label placeholder -->
                            <a-skeleton active :title="false" :paragraph="{ rows: 1, width: '40%' }"
                                style="margin-bottom: 4px" />
                            <!-- Input placeholder -->
                            <a-skeleton-input active size="default" style="width: 100%;" />
                        </a-col>
                    </a-row>
                </a-col>
            </a-row>

            <!-- Address Skeleton -->
            <a-row :gutter="8" class="mt-4">
                <a-col :xs="24" :md="12">
                    <a-skeleton active :title="false" :paragraph="{ rows: 1, width: '30%' }" />
                    <a-skeleton-input active style="width: 100%" />
                </a-col>
                <a-col :xs="24" :md="12">
                    <a-skeleton active :title="false" :paragraph="{ rows: 1, width: '30%' }" />
                    <a-skeleton-input active style="width: 100%" />
                </a-col>
            </a-row>
        </div>

        <!-- ================= REAL FORM ================= -->
        <div v-else>

            <!-- ================= STEPS ================= -->
            <a-steps v-model:current="currentStep" class="mb-4">
                <a-step title="Student Info" />
                <a-step title="Parents Info" />
            </a-steps>

            <!-- ================= FORM ================= -->
            <a-form layout="vertical" @submit.prevent="submit">

                <!-- ================= STEP 1 — STUDENT INFO ================= -->
                <div v-show="currentStep === 0">

                    <a-row :gutter="[16, 16]" align="middle">

                        <!-- RIGHT (Avatar Section) -->
                        <a-col :xs="24" :md="6">
                            <ImageUploader v-model="form.avatar" style="width: 150px;" name-prefix="avatar"
                                :preview="storage(form.avatar_url)" :max-width="1000" :max-height="1000" :quality="0.7"
                                @optimized="f => form.avatar = f" />

                            <ImageUploader v-model="form.cover" style="width: 150px;" name-prefix="cover"
                                :preview="storage(form.cover_url)" :max-width="1000" :max-height="1000" :quality="0.7"
                                @optimized="f => form.cover = f" hidden />
                        </a-col>

                        <!-- LEFT (Inputs Section) -->
                        <a-col :xs="24" :md="18">
                            <a-row :gutter="[16, 16]">

                                <a-col :xs="12" :md="7">
                                    <a-form-item label="Code" :help="form.error.code?.[0]" :validate-status="v('code')">
                                        <a-input v-model:value="form.code" placeholder="STU-001" />
                                    </a-form-item>
                                </a-col>

                                <a-col :xs="12" :md="7">
                                    <a-form-item label="First Name" :help="form.error.first_name?.[0]"
                                        :validate-status="v('first_name')">
                                        <a-input v-model:value="form.first_name" />
                                    </a-form-item>
                                </a-col>

                                <a-col :xs="12" :md="7">
                                    <a-form-item label="Last Name" :help="form.error.last_name?.[0]"
                                        :validate-status="v('last_name')">
                                        <a-input v-model:value="form.last_name" />
                                    </a-form-item>
                                </a-col>

                                <a-col :xs="12" :md="7">
                                    <a-form-item label="Latin First Name" :help="form.error.latin_first_name?.[0]"
                                        :validate-status="v('latin_first_name')">
                                        <a-input v-model:value="form.latin_first_name" />
                                    </a-form-item>
                                </a-col>

                                <a-col :xs="12" :md="7">
                                    <a-form-item label="Latin Last Name" :help="form.error.latin_last_name?.[0]"
                                        :validate-status="v('latin_last_name')">
                                        <a-input v-model:value="form.latin_last_name" />
                                    </a-form-item>
                                </a-col>

                                <a-col :xs="12" :md="7">
                                    <a-form-item label="Gender" :help="form.error.gender?.[0]"
                                        :validate-status="v('gender')">
                                        <a-select v-model:value="form.gender">
                                            <a-select-option value="male">Male</a-select-option>
                                            <a-select-option value="female">Female</a-select-option>
                                            <a-select-option value="other">Other</a-select-option>
                                        </a-select>
                                    </a-form-item>
                                </a-col>

                                <a-col :xs="12" :md="7">
                                    <a-form-item label="Date Of Birth" :help="form.error.dob?.[0]"
                                        :validate-status="v('dob')">
                                        <a-date-picker v-model:value="dob" style="width:100%" format="YYYY-MM-DD" />
                                    </a-form-item>
                                </a-col>

                                <a-col :xs="12" :md="7">
                                    <a-form-item label="Phone" :help="form.error.phone?.[0]"
                                        :validate-status="v('phone')">
                                        <a-input v-model:value="form.phone" />
                                    </a-form-item>
                                </a-col>

                            </a-row>
                        </a-col>
                    </a-row>

                    <!-- Address -->
                    <a-row :gutter="8">
                        <a-col :xs="24" :md="12">
                            <LocationSelector @data="form.birth_address = $event.detail" />
                            <a-form-item label="Birth Address">
                                <a-input v-model:value="form.birth_address" />
                            </a-form-item>
                        </a-col>

                        <a-col :xs="24" :md="12">
                            <LocationSelector @data="form.current_address = $event.detail" />
                            <a-form-item label="Current Address">
                                <a-input v-model:value="form.current_address" />
                            </a-form-item>
                        </a-col>
                    </a-row>

                    <!-- NEXT BUTTON -->
                    <a-button type="primary" class="mt-3" @click="nextStep">
                        Next →
                    </a-button>

                </div>

                <!-- ================= STEP 2 — PARENTS INFO ================= -->
                <div v-show="currentStep === 1">

                    <a-divider>Parents</a-divider>

                    <a-card size="small" title="Mother Information" class="mb-3">
                        <a-row :gutter="8">
                            <a-col :span="8"><a-input v-model:value="form.parents.mom.first_name"
                                    placeholder="First Name" /></a-col>
                            <a-col :span="8"><a-input v-model:value="form.parents.mom.last_name"
                                    placeholder="Last Name" /></a-col>
                            <a-col :span="8"><a-input v-model:value="form.parents.mom.phone"
                                    placeholder="Phone" /></a-col>
                        </a-row>
                    </a-card>

                    <a-card size="small" title="Father Information">
                        <a-row :gutter="8">
                            <a-col :span="8"><a-input v-model:value="form.parents.dad.first_name"
                                    placeholder="First Name" /></a-col>
                            <a-col :span="8"><a-input v-model:value="form.parents.dad.last_name"
                                    placeholder="Last Name" /></a-col>
                            <a-col :span="8"><a-input v-model:value="form.parents.dad.phone"
                                    placeholder="Phone" /></a-col>
                        </a-row>
                    </a-card>

                    <!-- ACTION BUTTONS -->
                    <a-row class="mt-4" justify="space-between">
                        <a-button @click="prevStep">← Back</a-button>

                        <a-button type="primary" :loading="loading" html-type="submit">
                            {{ mode === "edit" ? "Update Student" : "Create Student" }}
                        </a-button>
                    </a-row>

                </div>

            </a-form>
        </div>
    </a-card>
</template>

<script setup>
    // ... script remains exactly the same as your original ...
    import ImageUploader from '@/Pages/ImageUploader.vue'
    import LocationSelector from '@/Pages/LocationSelector.vue'
    import { ref, reactive, watch, onMounted, computed } from "vue"
    import axios from "axios"
    import dayjs from "dayjs"
    import { message } from "ant-design-vue"

    const currentStep = ref(0)

    const nextStep = () => {
        currentStep.value = 1
    }

    const prevStep = () => {
        currentStep.value = 0
    }
    const props = defineProps({
        id: { type: Number, default: null },

        student: { type: Object, default: null },
        mode: { type: String, default: "create" }
    })

    const loadingStudent = ref(false)

    const studentId = computed(() => {
        return props.id ?? props.student?.id ?? null
    })

    const emit = defineEmits(["saved", "cancel", "createsuccess", "updatesuccess"])

    const form = reactive({
        code: "",
        first_name: "",
        last_name: "",
        latin_first_name: "",
        latin_last_name: "",
        gender: "male",
        dob: null,
        phone: "",

        birth_address: "",
        current_address: "",

        avatar: null,
        cover: null,
        avatar_url: null,
        cover_url: null,

        parents: {
            mom: { first_name: "", last_name: "", phone: "", gender: "female" },
            dad: { first_name: "", last_name: "", phone: "", gender: "male" }
        },

        error: {}
    })

    /* ================= LOAD STUDENT (Edit) ================= */
    const loadStudent = async () => {
        if (!studentId.value) return

        loadingStudent.value = true   // <--- START LOADING


        try {

            const res = await axios.get(`/students/${studentId.value}/json`)
            const s = res.data.data

            form.code = s.code
            form.first_name = s.user_information.first_name
            form.last_name = s.user_information.last_name
            form.latin_first_name = s.user_information.latin_first_name
            form.latin_last_name = s.user_information.latin_last_name
            form.gender = s.user_information.gender
            form.dob = s.user_information.dob
            form.phone = s.user_information.phone

            form.birth_address = s.user_information.birth_address?.address_line1 ?? ""
            form.current_address = s.user_information.current_address?.address_line1 ?? ""

            form.avatar_url = s.user_information.avatar
            form.cover_url = s.user_information.cover

            // MOM
            form.parents.mom.first_name = s.mom?.user_information?.first_name ?? ""
            form.parents.mom.last_name = s.mom?.user_information?.last_name ?? ""
            form.parents.mom.phone = s.mom?.user_information?.phone ?? ""

            // DAD
            form.parents.dad.first_name = s.dad?.user_information?.first_name ?? ""
            form.parents.dad.last_name = s.dad?.user_information?.last_name ?? ""
            form.parents.dad.phone = s.dad?.user_information?.phone ?? ""

        } catch (err) {
            console.error(err)
            message.error("Failed to load student data")
        }

        loadingStudent.value = false   // <--- DONE LOADING

    }

    onMounted(() => {
        if (props.mode === "edit" && studentId.value) {
            loadStudent()
        }
    })

    /* ================= DOB ================= */
    const dob = ref(null)
    watch(() => form.dob, v => dob.value = v ? dayjs(v) : null)
    watch(dob, d => form.dob = d ? d.format("YYYY-MM-DD") : "")

    /* ================= HELPERS ================= */
    const storage = p => p ? `/storage/${p}` : null

    const v = f => form.error[f] ? "error" : ""

    /* ================= FORMDATA ================= */
    const buildFormData = () => {
        const fd = new FormData()

        const plainFields = [
            "code", "first_name", "last_name", "latin_first_name", "latin_last_name",
            "gender", "dob", "phone", "birth_address", "current_address"
        ]

        plainFields.forEach(f => fd.append(f, form[f] ?? ""))

        if (form.avatar instanceof File) fd.append("avatar", form.avatar)
        if (form.cover instanceof File) fd.append("cover", form.cover)

        // MOM
        fd.append("parents[mom][first_name]", form.parents.mom.first_name)
        fd.append("parents[mom][last_name]", form.parents.mom.last_name)
        fd.append("parents[mom][phone]", form.parents.mom.phone)
        fd.append("parents[mom][gender]", "female")

        // DAD
        fd.append("parents[dad][first_name]", form.parents.dad.first_name)
        fd.append("parents[dad][last_name]", form.parents.dad.last_name)
        fd.append("parents[dad][phone]", form.parents.dad.phone)
        fd.append("parents[dad][gender]", "male")

        return fd
    }

    /* ================= SUBMIT ================= */
    const loading = ref(false)

    const submit = async () => {
        loading.value = true
        form.error = {}

        const fd = buildFormData()

        let url = "/students"


        if (props.mode === "edit") {
            url = `/students/${props.student.id}`
            fd.append("_method", "PUT")
        }


        try {
            const res = await axios.post(url, fd)
            loading.value = false
            message.success("Saved successfully")

            props.mode === "create" ? emit("createsuccess", res.data) : emit("updatesuccess", res.data)
            emit("saved", res.data)

        } catch (err) {
            loading.value = false

            if (err.response?.status === 422) {
                form.error = err.response.data.errors
                message.error("Please correct the errors")
            } else {
                message.error("Server error")
                console.error(err)
            }
        }
    }

    /* ================= CANCEL ================= */
    const cancel = () => emit("cancel")

    const modeTitle = computed(() => props.mode === "edit" ? "Edit Student" : "Create Student")
</script>