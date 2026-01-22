<template>
    <AuthenticatedLayout :header-title="'ប្រវត្តិគ្រូ៖ ' + teacher.user_information?.full_name">
        <a-card title="ព័ត៌មានគ្រូបង្រៀន" :bordered="false">
            <template #extra>
                <BtnEdit @click="openEditUserInformation(teacher.user_information_id)" />
            </template>

            <a-row :gutter="24">

                <!-- AVATAR -->
                <a-col :xs="24" :md="6" class="text-center">
                    <template v-if="teacher.user_information?.avatar">
                        <a-image :src="`/storage/${teacher.user_information.avatar}`" :width="120"
                            style="border-radius: 8px" />
                    </template>
                    <template v-else>
                        <a-avatar :size="120">
                            {{ teacher.user_information?.first_name?.[0] ?? '?' }}
                        </a-avatar>
                    </template>
                </a-col>

                <!-- CONTENT -->
                <a-col :xs="24" :md="18">
                    <a-tabs default-active-key="info">

                        <!-- TAB: INFO -->
                        <a-tab-pane key="info" tab="ព័ត៌មានទូទៅ">
                            <a-typography>

                      
                                <a-typography-paragraph>
                                    <strong>កូដគ្រូ:</strong> {{ teacher.code }}
                                </a-typography-paragraph>

                                <a-typography-paragraph>
                                    <strong>តួនាទី:</strong>
                                    <a-tag color="blue">
                                        {{ getPositionLabel(teacher.position) }}
                                    </a-tag>
                                </a-typography-paragraph>

                                <br />
                               <a-typography-paragraph>
                                    <strong>ឈ្មោះពេញ (ខ្មែរ):</strong>
                                    {{ teacher.user_information?.full_name ?? '-' }}
                                </a-typography-paragraph>


                                <a-typography-paragraph>
                                    <strong>ឈ្មោះឡាតាំង:</strong>
                                    <span
                                        v-if="teacher.user_information?.latin_first_name || teacher.user_information?.latin_last_name">
                                        {{ teacher.user_information?.latin_first_name ?? '' }}
                                        {{ teacher.user_information?.latin_last_name ?? '' }}
                                    </span>
                                    <span v-else>-</span>
                                </a-typography-paragraph>




                                <a-typography-paragraph>
                                    <strong>ភេទ:</strong>
                                    {{ getGenderLabel(teacher.user_information?.gender) }}
                                </a-typography-paragraph>

                                <a-typography-paragraph>
                                    <strong>ថ្ងៃកំណើត:</strong>
                                    {{ teacher.user_information?.dob ?? '-' }}
                                </a-typography-paragraph>

                                <a-typography-paragraph>
                                    <strong>លេខទូរស័ព្ទ:</strong>
                                    {{ teacher.user_information?.phone ?? '-' }}
                                </a-typography-paragraph>

                            </a-typography>
                        </a-tab-pane>

                        <!-- TAB: SUBJECTS -->
                        <a-tab-pane key="subjects" tab="មុខវិជ្ជាបង្រៀន">
                            <div class="py-3">
                                <div v-if="teacher.subjects?.length" class="d-flex flex-wrap gap-2">
                                    <a-tag v-for="sub in teacher.subjects" :key="sub.id" color="cyan" class="px-3 py-1">
                                        {{ sub.name }}
                                    </a-tag>
                                </div>
                                <a-empty v-else description="មិនមានមុខវិជ្ជាបង្រៀន" />
                            </div>
                        </a-tab-pane>

                        <!-- TAB: SCHEDULE -->
                        <a-tab-pane key="schedule" tab="កាលវិភាគបង្រៀន">
                            <div class="py-3">
                                <a-table :data-source="teacher.time_slots" :columns="scheduleColumns" pagination="false"
                                    size="small" />
                                <a-empty v-if="!teacher.time_slots?.length" description="មិនមានកាលវិភាគ" />
                            </div>
                        </a-tab-pane>

                    </a-tabs>
                </a-col>

            </a-row>
        </a-card>

        <!-- DRAWER -->
        <a-drawer v-model:open="showUserInfoDrawer" width="520">
            <UserInformationForm v-if="selectedUserInfoId" :user-information-id="selectedUserInfoId" mode="update"
                @cancel="showUserInfoDrawer = false" @updatesuccess="updatesuccess" />
        </a-drawer>

        <pre>
            {{ page }}
        </pre>
    
    </AuthenticatedLayout>
</template>

<script setup>
    import { usePage } from '@inertiajs/vue3'

        const page = usePage()


    import { BookOutlined, CalendarOutlined } from '@ant-design/icons-vue';
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import { ref, computed } from 'vue'

    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnView from '@/Pages/components/buttons/BtnView.vue';

    import UserInformationForm from '@/Pages/Educational/UserInformation/Form.vue'
    const selectedUserInfoId = ref(null)
    const showUserInfoDrawer = ref(false)

    const openEditUserInformation = (id) => {
        selectedUserInfoId.value = id
        showUserInfoDrawer.value = true
    }
    const updatesuccess = () => {
        showUserInfoDrawer.value = false
        fetchTeachers()
    }


    const props = defineProps({ teacher: Object });

    const genderMap = {
        male: 'ប្រុស',
        female: 'ស្រី',
        other: 'ផ្សេងៗ',
    };

    const getGenderLabel = (gender) => {
        return genderMap[gender] ?? '-';
    };
    const positionMap = {
        teacher: 'គ្រូបង្រៀន',
        principal: 'នាយកសាលា',
        head_of_department: 'ប្រធានផ្នែក',
    };

    const getPositionLabel = (position) => {
        return positionMap[position] ?? '-';
    };

    const scheduleColumns = [
        { title: 'Day', dataIndex: 'day_of_week', key: 'day' },
        { title: 'Start Time', dataIndex: 'start_time', key: 'start' },
        { title: 'End Time', dataIndex: 'end_time', key: 'end' },
        { title: 'Note', dataIndex: ['pivot', 'note'], key: 'note' },
    ];
</script>