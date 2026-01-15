<script setup>
    import { computed, ref } from 'vue'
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
        student: Object,
        latestEnrollment: Object,
        currentEnrollment: Object,
        timetables: Array,    // ទាញពី Controller
        announcements: Array, // ទាញពី Controller


    })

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
</script>

<template>
   <AuthenticatedLayout>



        <a-flex vertical gap="middle">

            <a-alert message="ការចុះឈ្មោះមិនទាន់រួចរាល់" v-if="latestEnrollment?.payments?.length === 0"
                description="សូមបង់ប្រាក់ថ្លៃសិក្សាដើម្បីបញ្ចប់ការចុះឈ្មោះសម្រាប់ឆមាសថ្មី។" type="warning" show-icon>
                <template #icon>
                    <ExclamationCircleOutlined />
                </template>
                <template #action>
                    <Link href="/my_register" style="color: #fa541c; text-decoration: underline; font-weight: bold;">
                        ទៅកាន់ការបង់ប្រាក់
                    </Link>
                </template>
            </a-alert>

          <a-card style="background: linear-gradient(135deg, #8400FFAD 0%, #B3009ECA 100%);  ">

              <a-flex justify="space-between" align="start">
                    <a-flex vertical>
                        <a-typography-text>ឈ្មោះសិស្ស</a-typography-text>

                      <a-typography-title :level="3" style=" font-family: 'Moul', serif;">
                            {{ student.user_information.full_name }}
                        </a-typography-title>

                      <a-typography-text>
                            {{ student.code }}
                        </a-typography-text>
                    </a-flex>
                    <a-avatar shape="square" size="large" style="background-color: rgba(255,255,255,0.2);">
                        <template #icon>
                            <BookOutlined style="color: white;" />
                        </template>
                    </a-avatar>
                </a-flex>
                <a-divider />
                <a-row :gutter="16">
                    <a-col :span="12">
                        <a-flex vertical style="background: rgba(255,255,255,0.15); padding: 10px; border-radius: 8px;">
                            <span style="font-size: 12px; opacity: 0.8;">GPA សរុប</span>
                            <span style="font-size: 18px; font-weight: bold;">{{ gpa }}</span>
                        </a-flex>
                    </a-col>
                   <a-col :span="12">
                        <a-flex vertical style="background: rgba(255,255,255,0.15); padding: 10px; border-radius: 8px;">
                            <span style="font-size: 12px; opacity: 0.8;">ថ្នាក់រៀន</span>
                            <span style="font-size: 18px; font-weight: bold;">{{ latestEnrollment.major.name }}</span>
                            <span style="font-size: 18px; font-weight: bold;">{{ latestEnrollment.academic_year.name
                                }}</span>

                      </a-flex>
                    </a-col>
               </a-row>
            </a-card>

          <a-row :gutter="16">

              <a-col :span="12">
                    <a-card>
                        <a-flex vertical align="center" gap="small">
                            <a-avatar :size="48" style="background-color: #f6ffed; color: #52c41a;">
                                <template #icon>
                                    <FileTextOutlined />
                                </template>
                            </a-avatar>
                            <a-typography-text strong>មើលពិន្ទុ</a-typography-text>
                        </a-flex>
                    </a-card>
                </a-col>

                <a-col :span="12">
                    <a-card>
                        <a-flex vertical align="center" gap="small">
                            <a-avatar :size="48" style="background-color: #f9f0ff; color: #722ed1;">
                                <template #icon>
                                    <CreditCardOutlined />
                                </template>
                            </a-avatar>
                            <a-typography-text strong>បង់ប្រាក់</a-typography-text>
                        </a-flex>
                    </a-card>
                </a-col>
           </a-row>

          <a-card title="កាលវិភាគថ្ងៃនេះ" :bordered="true">


                <a-flex vertical gap="small">
                    <a-card v-for="(item, index) in timetables" :key="index" :bordered="false"
                        :body-style="{ padding: '16px' }" style="border-radius: 12px;">
                        <a-flex align="center" gap="middle">
                            <a-avatar shape="square"
                                style="background-color: #e6f7ff; color: #1677ff; font-weight: bold;">
                                {{ index + 1 }}
                            </a-avatar>
                            <a-flex vertical>
                                <a-typography-text strong>{{ item.subject }}</a-typography-text>
                                <a-typography-text type="secondary" style="font-size: 12px;">
                                    {{ item.time }} • {{ item.room }}
                                </a-typography-text>
                            </a-flex>
                        </a-flex>
                    </a-card>
                </a-flex>
            </a-card>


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
                    <div class="mt-6 flex justify-end">
                        <a-button type="primary" ghost @click="detailVisible = false">យល់ព្រម</a-button>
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