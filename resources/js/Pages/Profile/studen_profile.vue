<template>


    <a-form layout="vertical">
        <a-row :gutter="16">
            <a-col :xs="24" :sm="12" :lg="8">
                <a-form-item :label="t('code') || 'កូដ'">
                    <a-input :value="teacher?.code || student?.code || 'N/A'" readonly />
                </a-form-item>
            </a-col>

            <a-col :xs="24" :sm="12" :lg="8">
                <a-form-item :label="t('your_email') || 'អ៊ីម៉ែល'">
                    <a-input :value="user?.email || 'N/A'" readonly />
                </a-form-item>
            </a-col>

            <a-col :xs="24" :sm="12" :lg="8">
                <a-form-item :label="t('phone_number') || 'លេខទូរស័ព្ទ'">
                    <a-input :value="userInfo?.phone || 'N/A'" readonly />
                </a-form-item>
            </a-col>

            <a-col :xs="24" :sm="12" :lg="8">
                <a-form-item :label="t('gender') || 'ភេទ'">
                    <a-input
                        :value="userInfo?.gender === 'female' ? 'ស្រី' : (userInfo?.gender === 'male' ? 'ប្រុស' : userInfo?.gender || 'N/A')"
                        readonly />
                </a-form-item>
            </a-col>

            <a-col :xs="24" :sm="12" :lg="8">
                <a-form-item :label="t('name') || 'ឈ្មោះ'">
                    <a-input :value="userInfo?.full_name_kh || 'N/A'" readonly />
                </a-form-item>
            </a-col>

            <a-col :xs="24" :sm="12" :lg="8">
                <a-form-item :label="t('latin_name') || 'ឈ្មោះឡាតាំង'">
                    <a-input :value="userInfo?.full_latin_name || 'N/A'" readonly />
                </a-form-item>
            </a-col>

            <a-col :xs="24" :sm="12" :lg="8">
                <a-form-item :label="t('dob') || 'ថ្ងៃខែឆ្នាំកំណើត'">
                    <a-input :value="formatDate(userInfo?.dob)" readonly />
                </a-form-item>
            </a-col>

            <a-col :xs="24" :sm="12" :lg="8">
                <a-form-item label="Profession">
                    <a-input :value="teacher ? 'Teacher' : (student ? 'Student' : userInfo?.profession) || 'N/A'"
                        readonly />
                </a-form-item>
            </a-col>

            <a-col v-if="teacher" :xs="24" :sm="12" :lg="8">
                <a-form-item :label="t('position') || 'តួនាទី'">
                    <a-input :value="teacher?.position" readonly />
                </a-form-item>
            </a-col>

            <a-col v-if="student" :xs="24" :sm="12" :lg="8">
                <a-form-item :label="t('registered_year') || 'ឆ្នាំចុះឈ្មោះ'">
                    <a-input :value="student?.academic_year?.name" readonly />
                </a-form-item>
            </a-col>

            <a-col v-if="student" :xs="24" :sm="12" :lg="8">
                <a-form-item :label="t('generation') || 'ជំនាន់'">
                    <a-input :value="student?.academic_year.generations" readonly />
                </a-form-item>
            </a-col>
        </a-row>


sssssssswwwwwwwwwwwwwwwwwwwwwwwwwww
        <pre>
                    {{ student }}

        </pre>
        <a-row :gutter="16">
            <a-col v-if="userInfo?.birth_address" :span="24">
                <a-form-item label="Birth Address">
                    <a-textarea :value="userInfo.birth_address.address_line1" readonly auto-size />
                </a-form-item>
            </a-col>

            <a-col v-if="userInfo?.current_address" :span="24">
                <a-form-item :label="t('current_residence') || 'ទីលំនៅបច្ចុប្បន្ន'">
                    <a-textarea :value="userInfo.current_address.address_line1" readonly auto-size />
                </a-form-item>
            </a-col>
        </a-row>
    </a-form>
</template>

<script setup>
    import { computed } from 'vue';
    import { usePage } from '@inertiajs/vue3';
    import { useI18n } from 'vue-i18n';
    import dayjs from 'dayjs';

    const props = defineProps({ record: Object });
    const { t } = useI18n();
    const page = usePage();

    const user = computed(() => props.record || page.props.auth.user);
    const userInfo = computed(() => user.value?.user_information);
    const student = computed(() => user.value?.student);
    const teacher = computed(() => user.value?.teacher);

    const formatDate = (date) => (date ? dayjs(date).format('DD MMM YYYY') : '................');
</script>