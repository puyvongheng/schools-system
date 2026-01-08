<template>
    <a-card class="p-4">

        <a-form layout="vertical">

            <a-row :gutter="16">

                <!-- 1️⃣ Academic Year -->
                <a-col :xs="24" :md="12" :lg="3">
                    <a-form-item label="Academic Year">
                        <a-select v-model:value="form.academic_year_id" placeholder="Select Academic Year"
                            @change="loadFaculties" :loading="loading.academicYears" allowClear show-search>
                            <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">
                                {{ y.name }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>

                <!-- 2️⃣ Faculty -->
                <a-col :xs="24" :md="12" :lg="5">
                    <a-form-item label="Faculty">
                        <a-select v-model:value="form.faculty_id" placeholder="Select Faculty" @change="loadDepartments"
                            :disabled="!form.academic_year_id" :loading="loading.faculties" allowClear show-search>
                            <a-select-option v-for="f in faculties" :key="f.id" :value="f.id">
                                {{ f.name }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>

                <!-- 3️⃣ Department -->
                <a-col :xs="24" :md="12" :lg="5">
                    <a-form-item label="Department">
                        <a-select v-model:value="form.department_id" placeholder="Select Department"
                            @change="loadMajors" :disabled="!form.faculty_id" :loading="loading.departments" allowClear
                            show-search>
                            <a-select-option v-for="d in departments" :key="d.id" :value="d.id">
                                {{ d.name }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>

                <!-- 4️⃣ Major -->
                <a-col :xs="24" :md="12" :lg="4">
                    <a-form-item label="Major">
                        <a-select v-model:value="form.major_id" placeholder="Select Major"
                            @change="loadMajorDegreeLevels" :disabled="!form.department_id" :loading="loading.majors"
                            allowClear show-search>
                            <a-select-option v-for="m in majors" :key="m.id" :value="m.id">
                                {{ m.name }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>


                <!-- 5️⃣ Major Degree Level -->
                <a-col :xs="24" :md="12" :lg="3">
                    <a-form-item label="Degree Level for Major">
                        <a-select v-model:value="form.major_degree_level_id" placeholder="Select Degree Level"
                            allowClear show-search :disabled="!form.major_id" :loading="loading.majorDegreeLevels">
                            <a-select-option v-for="mdl in majorDegreeLevels" :key="mdl.id" :value="mdl.id">
                                {{ mdl.degree_level.name }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>

                <!-- 6️⃣ Student Type -->
                <a-col :xs="24" :md="12" :lg="4">
                    <a-form-item label="Student Type">
                        <a-select v-model:value="form.student_type" placeholder="Select Type" @change="loadPricing"
                            allowClear>
                            <a-select-option value="normal">Normal</a-select-option>
                            <a-select-option value="scholarship">Scholarship</a-select-option>
                            <a-select-option value="exchange">Exchange</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-col>

            </a-row>

        </a-form>

        <!-- Button -->
        <a-button type="primary" block class="mt-4" @click="loadPricing" :loading="loading.pricing">
            Load Pricing
        </a-button>

        <!-- ❌ Error Message -->
        <a-alert v-if="errorMessage" type="error" :message="errorMessage" show-icon class="mt-3" />

        <!-- Pricing -->
        <a-card v-if="majorPricing" class="mt-4">







            <h3 class="font-bold mb-2">Major Pricing Details</h3>



            <a-breadcrumb>
                <a-breadcrumb-item> {{ majorPricing.major_degree_level?.degree_level?.name }}
                </a-breadcrumb-item>
                <a-breadcrumb-item> {{ majorPricing.major_degree_level?.major?.department?.faculty?.name }}
                </a-breadcrumb-item>
                <a-breadcrumb-item> {{ majorPricing.major_degree_level?.major?.department?.faculty?.name }}
                </a-breadcrumb-item>
                <a-breadcrumb-item> {{ majorPricing.major_degree_level?.major?.department?.name }}
                </a-breadcrumb-item>
                <a-breadcrumb-item> {{ majorPricing.major_degree_level?.major?.name }}</a-breadcrumb-item>
            </a-breadcrumb>


            <a-descriptions bordered column="1" size="small">


                <a-descriptions-item label="id">
                    {{ majorPricing.id }}
                </a-descriptions-item>

                <!-- Major Info -->
                <a-descriptions-item label="Faculty">
                    {{ majorPricing.major_degree_level?.major?.department?.faculty?.name }}
                </a-descriptions-item>

                <a-descriptions-item label="Department">
                    {{ majorPricing.major_degree_level?.major?.department?.name }}
                </a-descriptions-item>

                <a-descriptions-item label="Major">
                    {{ majorPricing.major_degree_level?.major?.name }}
                </a-descriptions-item>

                <a-descriptions-item label="Degree Level">
                    {{ majorPricing.major_degree_level?.degree_level?.name }}
                </a-descriptions-item>

                <a-descriptions-item label="Study Duration">
                    {{ majorPricing.major_degree_level?.duration_years }} years
                </a-descriptions-item>

                <!-- Fees -->
                <a-descriptions-item label="Tuition Fee">
                    ${{ majorPricing.tuition_fee }}
                </a-descriptions-item>

                <a-descriptions-item label="Registration Fee">
                    ${{ majorPricing.registration_fee }}
                </a-descriptions-item>

                <a-descriptions-item label="Other Fees">
                    ${{ majorPricing.other_fees ?? 0 }}
                </a-descriptions-item>

                <!-- Discount -->
                <a-descriptions-item label="Discount">
                    <span v-if="majorPricing.discount_type === 'percent'">
                        {{ majorPricing.discount_value }}%
                    </span>
                    <span v-else-if="majorPricing.discount_type === 'fixed'">
                        ${{ majorPricing.discount_value }} fixed
                    </span>
                    <span v-else>
                        No discount
                    </span>
                </a-descriptions-item>

                <a-descriptions-item label="Final Fee">
                    <b>${{ majorPricing.final_fee }}</b>
                </a-descriptions-item>

                <!-- Effective Dates -->
                <a-descriptions-item label="Effective Date">
                    {{ majorPricing.effective_date }}
                </a-descriptions-item>

                <a-descriptions-item label="Expiry Date">
                    {{ majorPricing.expiry_date }}
                </a-descriptions-item>

                <!-- Max Students -->
                <a-descriptions-item label="Max Students">
                    {{ majorPricing.max_students ?? 'Unlimited' }}
                </a-descriptions-item>

            </a-descriptions>

        </a-card>



    </a-card>
</template>

<script setup>
    import { ref, onMounted } from "vue";
    import axios from "axios";

    const schoolId = 1;

    const academicYears = ref([]);
    const faculties = ref([]);
    const departments = ref([]);
    const majors = ref([]);
    const majorDegreeLevels = ref([]);
    const majorPricing = ref(null);

    const errorMessage = ref(null); // ⭐ Error message state

    const loading = ref({
        academicYears: false,
        faculties: false,
        departments: false,
        majors: false,
        majorDegreeLevels: false,
        pricing: false,
    });

    // Auto clear error after 5 seconds
    const showError = (msg) => {
        errorMessage.value = msg;
        setTimeout(() => (errorMessage.value = null), 5000);
    };

    const form = ref({
        academic_year_id: "",
        faculty_id: "",
        department_id: "",
        major_id: "",
        major_degree_level_id: "",
        student_type: "",
    });

    // 1. academic years
    onMounted(async () => {
        try {
            loading.value.academicYears = true;
            const res = await axios.get(`/filters/academic-years/${schoolId}`);
            academicYears.value = res.data;
        } catch (e) {
            showError("Failed to load academic years");
        } finally {
            loading.value.academicYears = false;
        }
    });

    // 2. faculties
    const loadFaculties = async () => {
        try {
            loading.value.faculties = true;
            const res = await axios.get(`/filters/faculties/${schoolId}`);
            faculties.value = res.data;
        } catch (e) {
            showError("Failed to load faculties");
        } finally {
            loading.value.faculties = false;
        }
    };

    // 3. departments
    const loadDepartments = async () => {
        try {
            loading.value.departments = true;
            const res = await axios.get(`/filters/departments/${form.value.faculty_id}`);
            departments.value = res.data;
        } catch (e) {
            showError("Failed to load departments");
        } finally {
            loading.value.departments = false;
        }
    };

    // 4. majors
    const loadMajors = async () => {
        try {
            loading.value.majors = true;
            const res = await axios.get(`/filters/majors/${form.value.department_id}`);
            majors.value = res.data;
        } catch (e) {
            showError("Failed to load majors");
        } finally {
            loading.value.majors = false;
        }
    };

    // 5. major degree levels
    const loadMajorDegreeLevels = async () => {
        try {
            loading.value.majorDegreeLevels = true;
            const res = await axios.get(`/filters/major-degree-levels/${form.value.major_id}`);
            majorDegreeLevels.value = res.data;
        } catch (e) {
            showError("Failed to load degree levels");
        } finally {
            loading.value.majorDegreeLevels = false;
        }
    };

    // 6. pricing
    const loadPricing = async () => {
        if (
            !form.value.academic_year_id ||
            !form.value.major_degree_level_id ||
            !form.value.student_type
        ) {
            return showError("Please select all required fields");
        }

        loading.value.pricing = true;

        try {
            const res = await axios.get('/filters/major-pricing', {
                params: {
                    academic_year_id: form.value.academic_year_id,
                    major_degree_level_id: form.value.major_degree_level_id,
                    student_type: form.value.student_type
                }
            });

            if (!res.data || !res.data.data) {
                showError("No pricing data returned.");
                return;
            }

            majorPricing.value = res.data.data;

        } catch (e) {
            if (e.response?.data?.message) {
                showError(e.response.data.message);
            } else {
                showError("Failed to load pricing");
            }
        } finally {
            loading.value.pricing = false;
        }
    };

</script>

<style scoped>
    .mt-4 {
        margin-top: 1rem;
    }
</style>
