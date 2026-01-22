<script setup>
    import { computed, ref, reactive } from 'vue'
    import { Link } from '@inertiajs/vue3'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import {
        BookOutlined,
        FileTextOutlined,
        CreditCardOutlined,
        RightOutlined,
        ExclamationCircleOutlined
    } from '@ant-design/icons-vue'
    import dayjs from 'dayjs'


    const props = defineProps({
        data: Object // ទទួលយក Object ធំតែម្តង
    })

    // បងអាចប្រើ Computed ដើម្បីស្រង់ទិន្នន័យចេញមកងាយស្រួលប្រើ
    const student = computed(() => props.data.student)
    const timetables = computed(() => props.data.timetables || [])
    const announcements = computed(() => props.data.announcements || [])
    const latestEnrollment = computed(() => props.data.latestEnrollment)
    const semesters = computed(() => props.data.semesters)

    const detailVisible = ref(false)
    const selectedAnnouncement = ref(null)

    const showDetail = (item) => {
        selectedAnnouncement.value = item
        detailVisible.value = true
    }


    const studentName = computed(() =>
        (props.student?.last_name && props.student?.first_name)
            ? `${props.student.last_name} ${props.student.first_name}`
            : 'សុខ វិបុល'
    )

    const studentId = computed(() => props.student?.code || 'STU-2025-001')
    const className = computed(() => props.currentEnrollment?.class_name || '11-A')
    const gpa = computed(() => props.student?.gpa || '3.8')


    const formatDate = (date) => {
        if (!date) return 'មិនទាន់កំណត់';

        const now = dayjs();
        const publishDate = dayjs(date);
        const diffDays = publishDate.diff(now, 'day');

        // បើថ្ងៃផុសនៅសល់ចន្លោះពី ០ ដល់ ៧ ថ្ងៃទៀត
        if (diffDays >= 0 && diffDays <= 7) {
            return {
                text: `ឆាប់ៗនេះ (${publishDate.format('DD/MM')})`,
                color: '#faad14', // ពណ៌លឿងទុំ
                isSoon: true
            };
        }

        // បើលើសពី ៧ ថ្ងៃ ឬកន្លងផុតហើយ បង្ហាញធម្មតា
        return {
            text: publishDate.format('DD MMM YYYY'),
            color: '#9ca3af', // ពណ៌ប្រផេះ gray-400
            isSoon: false
        };
    }








    // ១. រកឈ្មោះថ្ងៃបច្ចុប្បន្ន និង ថ្ងៃស្អែក (Format: Mon, Tue, Wed...)
    const now = new Date();
    const days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

    const todayStr = days[now.getDay()]; // ឧទាហរណ៍: Thu
    const tomorrowStr = days[(now.getDay() + 1) % 7]; // ឧទាហរណ៍: Fri

    // ២. Function សម្រាប់កំណត់ពណ៌ Background
    const getCardStyle = (sessionDay) => {
        if (sessionDay === todayStr) {
            return {
                border: '1px solid #b7eb8f'
            }
        }
        if (sessionDay === tomorrowStr) {
            return {
                border: '1px solid #ffe58f'
            };
        }
        return {}; // ពណ៌សធម្មតា
    };

    // ... (កូដចាស់ getCardStyle នៅខាងលើ)

    const showAll = ref(false); // State សម្រាប់បង្ហាញទិន្នន័យទាំងអស់

    const sortedTimetables = computed(() => {
        // បង្កើត Copy និងរៀបលំដាប់តាមថ្ងៃ (ថ្ងៃនេះ -> ថ្ងៃស្អែក -> ផ្សេងៗ)
        const list = props.data.timetables ? [...props.data.timetables] : [];

        const sorted = list.sort((a, b) => {
            const dayA = a.time_slot.session_day;
            const dayB = b.time_slot.session_day;

            const getPriority = (day) => {
                if (day === todayStr) return 0;      // ថ្ងៃនេះ
                if (day === tomorrowStr) return 1;   // ថ្ងៃស្អែក
                return 2;                            // ថ្ងៃផ្សេងៗ
            };

            const priorityA = getPriority(dayA);
            const priorityB = getPriority(dayB);

            if (priorityA !== priorityB) {
                return priorityA - priorityB;
            }
            return a.time_slot.session_time_start.localeCompare(b.time_slot.session_time_start);
        });

        // 🔥 លាក់ថ្ងៃផ្សេងទៀត បើ showAll === false
        if (!showAll.value) {
            return sorted.filter(item => {
                const day = item.time_slot.session_day;
                return day === todayStr || day === tomorrowStr;
            });
        }

        return sorted;
    });

    // ឆែកមើលថាតើមានថ្ងៃផ្សេងទៀតដែលត្រូវលាក់ដែរឬទេ (សម្រាប់បង្ហាញប៊ូតុង See More)
    const hasMore = computed(() => {
        if (!props.data.timetables) return false;
        return props.data.timetables.some(item => {
            const day = item.time_slot.session_day;
            return day !== todayStr && day !== tomorrowStr;
        });
    });

    const translateDay = (dayEn) => {
        const dayMap = {
            'Mon': 'ចន្ទ',
            'Tue': 'អង្គារ',
            'Wed': 'ពុធ',
            'Thu': 'ព្រហស្បតិ៍',
            'Fri': 'សុក្រ',
            'Sat': 'សៅរ៍',
            'Sun': 'អាទិត្យ'
        };
        return dayMap[dayEn] || dayEn;
    };


</script>

<template>
   <AuthenticatedLayout>


    <!-- <pre>
        {{ timetables }}
    </pre> -->

    
      <a-flex vertical gap="middle">
            <a-alert message="ការចុះឈ្មោះមិនទាន់រួចរាល់" v-if="latestEnrollment?.payments?.length === 0"
                description="សូមបង់ប្រាក់ថ្លៃសិក្សាដើម្បីបញ្ចប់ការចុះឈ្មោះសម្រាប់ឆមាសថ្មី។" type="warning" show-icon>
                <template #icon>
                    <ExclamationCircleOutlined />
                </template>
                <template #action>
                   <a-button type="primary">
                        <Link href="/my_register">
                        ទៅកាន់ការបង់ប្រាក់
                    </Link>
                   </a-button>
                </template>
            </a-alert>

        

            <a-row :gutter="[16,16]">


              <a-col :xs="{ span: 24, order: 1 }" :lg="{ span: 12, order: 1 }">
                    <a-card>

                        <a-flex justify="space-between" align="start">
                            <a-flex vertical>

                                <a-typography-title :level="3">
                                        ឈ្មោះសិស្ស : {{ student.user_information.full_name }}
                                    </a-typography-title>

                                <a-typography-text>
                                    កូដសិស្ស : {{ student.code }}
                                    </a-typography-text>
                                </a-flex>

                            </a-flex>
                            <a-divider />
                        <a-row :gutter="16">
                            <a-col :span="24">
                                <a-flex vertical>

                                    <a-typography-text type="secondary">ជំនាញ :
                                            <a-typography-text>

                                            {{ latestEnrollment?.major?.name || 'N/A' }}
                                            </a-typography-text>
                                        </a-typography-text>
                                        <a-typography-text type="secondary">ឆ្នាំសិក្សារ :
                                            <a-typography-text>
                                                {{ latestEnrollment?.academic_year?.name || 'N/A' }}
                                            </a-typography-text>
                                        </a-typography-text>
                                        <a-typography-text type="secondary">ជំនាន់សិក្សា :
                                            <a-typography-text>


                                                {{ latestEnrollment?.generation?.name || 'N/A' }}
                                            </a-typography-text>
                                        </a-typography-text>
                                        <a-typography-text type="secondary">ឆ្នាំទី :
                                            <a-typography-text>


                                                {{ latestEnrollment?.year_level || 'N/A' }}
                                            </a-typography-text>

                                        </a-typography-text>
                                        <a-typography-text type="secondary">វេនសិក្សា :
                                            <a-typography-text>
                                            {{ latestEnrollment?.shift?.name || 'N/A' }}
                                            </a-typography-text>
                                        </a-typography-text>
                                        <a-typography-text type="secondary">ឆមាសថ្មី :
                                            <a-typography-text>
                                                {{ semesters?.name || 'N/A' }}
                                            </a-typography-text>
                                        </a-typography-text>

                                </a-flex>
                                </a-col>
                        </a-row>
                        </a-card>

            </a-col>

            

              <a-col :xs="{ span: 24, order: 2 }" :lg="{ span: 12, order: 3 }">
                    <a-card title="កាលវិភាគថ្ងៃនេះ" :bordered="true" v>

                    <template #extra>
                            <a type="button" target="_blank"
                            
                                :href="`/timetables/pdf?major_degree_level_id=${latestEnrollment.major_degree_level_id}&academic_years_id=${latestEnrollment.academic_year_id}&generation_id=${latestEnrollment.generation_id}&shift_id=${latestEnrollment.shift_id}&semester_id=${semesters.id}&year_level=${latestEnrollment.year_level}`">
                                <a-button type="primary" size="small">
                                មើលកាលវិភាគពេញ
                                </a-button>
                            </a>
                        </template>

 
                        <a-flex vertical gap="small" v-if="sortedTimetables">
                            <a-card v-for="(item, index) in sortedTimetables" :key="index" :bordered="false"
                                :body-style="{ padding: '16px' }" style="border-radius: 12px; transition: all 0.3s;"
                                :style="getCardStyle(item.time_slot.session_day)">


                                <a-flex align="start" gap="middle">


                                    <a-flex vertical style="flex: 1;">
                                    <a-typography-text type="secondary" style="font-size: 12px;">
                                            ម៉ោងសិក្សា : {{ item.time_slot.session_time_start }} - {{
                                                item.time_slot.session_time_end }}

                                        </a-typography-text>
                                        <a-flex justify="space-between" align="start">
                                            <a-flex vertical>
                                            <a-typography-text strong>
                                                    មុខវិជ្ជា : {{ item.subject.name }}
                                                </a-typography-text>
                                                <a-typography-text type="secondary">
                                                គ្រូរបង្រៀន : {{ item.teacher.full_name }}
                                                </a-typography-text>

                                            </a-flex>

                                 


                                            <a-tag
                                                :color="item.time_slot.session_day === todayStr ? 'green' : (item.time_slot.session_day === tomorrowStr ? 'orange' : 'blue')">
                                           
                                                <span>{{ translateDay(item.time_slot.session_day) }}</span>


                                               ( <span v-if="item.time_slot.session_day === todayStr">ថ្ងៃនេះ</span>
                                                <span
                                                    v-else-if="item.time_slot.session_day === tomorrowStr">ថ្ងៃស្អែក</span>
                                                <span v-else></span>
                                                )
                                                
                                         


                                            </a-tag>
                                        </a-flex>



                                        <a-typography-text type="secondary" style="font-size: 12px;">
                                        បន្ទប់សិក្សា : {{ item.room.name }}
                                        </a-typography-text>



                                    </a-flex>
                                </a-flex>
                            </a-card>


                            <div v-if="hasMore" class="text-center mt-2">
                                <a-button type="link" @click="showAll = !showAll">
                                    <template v-if="!showAll">
                                        មើលបន្ថែម (See More)
                                        <DownOutlined />
                                    </template>
                                    <template v-else>
                                        លាក់វិញ (Show Less)
                                        <UpOutlined />
                                    </template>
                                </a-button>
                            </div>



                        </a-flex> 



                    </a-card>
            </a-col>

            <!-- <a-card title="កាលវិភាគថ្ងៃនេះ" :bordered="true">


                <template #extra>

                    <a type="button" target="_blank" :href="`/timetables/pdf?major_id=${latestEnrollment.major_id}&academic_years_id=${latestEnrollment.academic_year_id}&generation_id=${latestEnrollment.generation_id}&shift_id=${latestEnrollment.shift_id}&semester_id=${semesters.id}&year_level=${latestEnrollment.year_level}
                              ` ">

                        <a-button type="primary">
                            📄 Open timetable PDF
                        </a-button>

                </a>

            </template>
                <a-flex vertical gap="small">
                    <a-card v-for="(item, index) in timetables" :key="index" :bordered="false"
                        :body-style="{ padding: '16px' }" style="border-radius: 12px;">
                        <a-flex align="center" gap="middle">
                            <a-avatar shape="square"
                                style="background-color: #e6f7ff; color: #1677ff; font-weight: bold;">
                                {{ index + 1 }}
                            </a-avatar>
                            <a-flex vertical>
                         <a-typography-text strong>{{ item.subject.name }} </a-typography-text>
                                {{ item.teacher.full_name }}
                                <a-typography-text type="secondary" style="font-size: 12px;">
                             {{ item.time_slot.session_time_start }} {{ item.time_slot.session_time_end }} • {{
                                        item.room.name }}
                                </a-typography-text>

                                <a-typography-text type="secondary" style="font-size: 12px;">
                                    {{ item.time_slot.session_day }}
                                </a-typography-text>
                            </a-flex>
                        </a-flex>
                    </a-card>
                </a-flex>
      </a-card> -->

          <!-- <pre>{{ timetables }}</pre> -->

          
   <a-col :xs="{ span: 24, order: 3 }" :lg="{ span: 12, order: 2 }">
                            <a-card title="ដំណឹងថ្មីៗ" :bordered="true">
                            <a-list item-layout="horizontal" :data-source="announcements">
                                <template #renderItem="{ item }">
                                    <a-list-item style="padding: 12px 10px; cursor: pointer;"
                                        class="hover:bg-gray-50 transition-all rounded-lg" @click="showDetail(item)">
                                        <a-list-item-meta>
                                            <template #title>
                                                <a-space>
                                                    <a-badge :status="item.type === 'global' ? 'processing' : 'warning'" />
                                                    <span class="font-bold text-gray-700">{{ item.title }}</span>
                                                </a-space>
                                            </template>
                                            <template #description>
                                                ចេញផ្សាយ៖ {{ formatDate(item.publish_date).text }}
                                            </template>
                                        </a-list-item-meta>
                                        <RightOutlined class="text-gray-300" />
                                    </a-list-item>
                                </template>
                            </a-list>
                        </a-card>
                </a-col>
           </a-row>


            <a-modal v-model:visible="detailVisible" :title="selectedAnnouncement?.title" :footer="null" centered
                width="500px">
                <div v-if="selectedAnnouncement" class="py-2">

                  <div v-if="selectedAnnouncement.image" style="margin-bottom: 16px; text-align: center;">
                        <a-image :src="`/storage/${selectedAnnouncement.image}`" :alt="selectedAnnouncement.title"
                            style="
                            width: 100%;
                            max-height: 250px;
                            object-fit: cover;
                            border-radius: 8px;
                            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
                            border: 1px solid #f0f0f0;
                        " placeholder>
                            <template #placeholder>
                                <div
                                    style="background: #f5f5f5; height: 200px; display: flex; align-items: center; justify-content: center;">
                                    <a-spin />
                                </div>
                            </template>
                        </a-image>
                    </div>



                 <a-tag :color="selectedAnnouncement.type === 'global' ? 'blue' : 'orange'" class="mb-3">
                        {{ selectedAnnouncement.type === 'global' ? 'ដំណឹងទូទៅ' : 'ដំណឹងក្រុម' }}
                    </a-tag>
                    <div class="text-gray-400 text-xs mb-4">
                        <strong>កាលបរិច្ឆេទ៖</strong> {{ formatDate(selectedAnnouncement.publish_date).text }}
                    </div>
                    <div class="text-gray-700 leading-relaxed whitespace-pre-wrap text-base">
                        {{ selectedAnnouncement.content }}
                    </div>

                </div>
            </a-modal>
        </a-flex>

 
    </AuthenticatedLayout>
</template>

<style scoped>


    :deep(.ant-card-head) {
        border-bottom: none;
        padding: 10px 20px 1px 20px;
    }


    :deep(.ant-list-item) {
        padding: 8px 0;
    }

</style>