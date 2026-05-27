<script setup>
import { useI18n } from 'vue-i18n'
import { theme } from 'ant-design-vue'
import {
    BookOutlined, BankOutlined, TrophyOutlined, CalendarOutlined,
    ClockCircleOutlined, AppstoreOutlined, AimOutlined, IdcardOutlined,
    UsergroupAddOutlined, CheckCircleOutlined, CloseCircleOutlined, MessageOutlined, EditOutlined
} from '@ant-design/icons-vue'
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import { message } from 'ant-design-vue'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()

const props = defineProps({
    curriculum: { type: Object, required: true },
    studentsCount: { type: Number, default: 0 }
})

const isTelegramEditVisible = ref(false)
const updatingTelegram = ref(false)
const telegramForm = ref({ telegram_group_id: '' })

const openTelegramEdit = () => {
    telegramForm.value.telegram_group_id = props.curriculum.telegram_chat?.chat_id || ''
    isTelegramEditVisible.value = true
}

const updateTelegram = () => {
    updatingTelegram.value = true
    router.put(route('educational.curriculums.update', props.curriculum.id), telegramForm.value, {
        preserveScroll: true,
        onSuccess: () => {
            isTelegramEditVisible.value = false
            updatingTelegram.value = false
            message.success(t('updated_successfully'))
        },
        onError: () => {
            updatingTelegram.value = false
            message.error(t('failed_to_update'))
        }
    })
}
</script>

<template>
    <a-card 
        class="!rounded-[32px] overflow-hidden border border-slate-100 dark:border-slate-800 shadow-xl shadow-slate-200/50 dark:shadow-none transition-all duration-500 hover:shadow-2xl"
        :bordered="false"
        :body-style="{ padding: '32px' }"
    >
        <!-- HEADER SECTION -->
        <div class="flex items-center gap-5 mb-8">
            <div class="w-16 h-16 rounded-2xl flex items-center justify-center text-white text-3xl shadow-lg shadow-primary/30 shrink-0"
                :style="{ background: `linear-gradient(135deg, ${token.colorPrimary}, ${token.colorPrimaryActive})` }">
                <BookOutlined />
            </div>
            <div class="flex flex-col gap-1 min-w-0">
                <a-typography-title :level="2" class="!m-0 !text-2xl !leading-tight truncate">
                    {{ curriculum.name }}
                </a-typography-title>
                 <a-tag :color="curriculum.is_active ? 'success' : 'error'" class="!rounded-full !border-none !px-3 !text-[10px] !w-fit">
                    <template #icon>
                        <CheckCircleOutlined v-if="curriculum.is_active" />
                        <CloseCircleOutlined v-else />
                    </template>
                    {{ curriculum.is_active ? t('active') : t('inactive') }}
                </a-tag>
            </div>
        </div>

        <div class="h-px bg-slate-100 dark:bg-slate-800 mb-8 opacity-50"></div>

        <!-- INFO TABLE -->
        <a-descriptions bordered :column="1" size="small" class="bg-white dark:bg-antdark rounded-2xl overflow-hidden [&_.ant-descriptions-item-label]:w-[160px] [&_.ant-descriptions-item-label]:bg-slate-50 [&_.ant-descriptions-item-label]:dark:bg-slate-800">
            <!-- Major -->
            <a-descriptions-item>
                <template #label>
                    <div class="flex items-center gap-2">
                        <BankOutlined :style="{ color: token.colorPrimary }" />
                        <span class="text-xs font-semibold">{{ t('major') }}</span>
                    </div>
                </template>
                <a-typography-text class="!text-sm hover:!text-primary transition-colors">
                    {{ curriculum.major_degree_level?.major?.name || 'N/A' }}
                </a-typography-text>
            </a-descriptions-item>

            <!-- Degree Level -->
            <a-descriptions-item>
                <template #label>
                    <div class="flex items-center gap-2">
                        <TrophyOutlined :style="{ color: token.colorPrimary }" />
                        <span class="text-xs font-semibold">{{ t('degree_level') }}</span>
                    </div>
                </template>
                <a-tag color="processing" class="!m-0 !rounded-full !border-none !px-3 !text-[10px]">
                    {{ curriculum.major_degree_level?.degree_level?.name || 'N/A' }}
                </a-tag>
            </a-descriptions-item>

            <!-- Academic Year -->
            <a-descriptions-item>
                <template #label>
                    <div class="flex items-center gap-2">
                        <CalendarOutlined :style="{ color: token.colorPrimary }" />
                        <span class="text-xs font-semibold">{{ t('academic_year') }}</span>
                    </div>
                </template>
                <a-typography-text class="!text-sm">
                    {{ curriculum.academic_year?.name || 'N/A' }}
                </a-typography-text>
            </a-descriptions-item>

            <!-- Semester -->
            <a-descriptions-item>
                <template #label>
                    <div class="flex items-center gap-2">
                        <ClockCircleOutlined :style="{ color: token.colorPrimary }" />
                        <span class="text-xs font-semibold">{{ t('semester') }}</span>
                    </div>
                </template>
                <a-typography-text class="!text-sm">
                    {{ curriculum.semester?.name || 'N/A' }}
                </a-typography-text>
            </a-descriptions-item>

            <!-- Year Level -->
            <a-descriptions-item>
                <template #label>
                    <div class="flex items-center gap-2">
                        <AppstoreOutlined :style="{ color: token.colorPrimary }" />
                        <span class="text-xs font-semibold">{{ t('year_level') }}</span>
                    </div>
                </template>
                <a-tag color="warning" class="!m-0 !rounded-full !border-none !px-3 !text-[10px]">
                    {{ t('year') }} {{ curriculum.year_level }}
                </a-tag>
            </a-descriptions-item>

            <!-- Study Shift -->
            <a-descriptions-item>
                <template #label>
                    <div class="flex items-center gap-2">
                        <AimOutlined :style="{ color: token.colorPrimary }" />
                        <span class="text-xs font-semibold">{{ t('study_shift') }}</span>
                    </div>
                </template>
                <a-typography-text class="!text-sm">
                    {{ curriculum.study_shift?.name || 'N/A' }}
                </a-typography-text>
            </a-descriptions-item>

            <!-- Group -->
            <a-descriptions-item>
                <template #label>
                    <div class="flex items-center gap-2">
                        <IdcardOutlined :style="{ color: token.colorPrimary }" />
                        <span class="text-xs font-semibold">{{ t('group') }}</span>
                    </div>
                </template>
                <a-typography-text class="!text-sm">
                    {{ curriculum.group || 'N/A' }}
                </a-typography-text>
            </a-descriptions-item>

            <!-- Telegram Group -->
            <a-descriptions-item>
                <template #label>
                    <div class="flex items-center gap-2">
                        <MessageOutlined :style="{ color: token.colorPrimary }" />
                        <span class="text-xs font-semibold">Telegram Chat ID</span>
                    </div>
                </template>
                <div class="flex items-center justify-between w-full">
                    <a-typography-text class="!text-sm">
                        {{ curriculum.telegram_chat?.chat_id || 'N/A' }}
                    </a-typography-text>
                    <a-button type="text" size="small" class="!p-0 !h-auto text-primary" @click="openTelegramEdit">
                        <EditOutlined />
                    </a-button>
                </div>
            </a-descriptions-item>

            <!-- Capacity Progress -->
            <a-descriptions-item>
                <template #label>
                    <div class="flex items-center gap-2">
                        <UsergroupAddOutlined :style="{ color: token.colorPrimary }" />
                        <span class="text-xs font-semibold">{{ t('capacity') }}</span>
                    </div>
                </template>
                <div class="flex flex-col gap-1 w-full pt-1">
                    <div class="flex justify-between items-center px-1">
                        <a-typography-text type="secondary" class="!text-[10px]">{{ studentsCount }} Enrolled</a-typography-text>
                        <a-typography-text type="secondary" class="!text-[10px]">Limit: {{ curriculum.max_students || '∞' }}</a-typography-text>
                    </div>
                    <a-progress 
                        :percent="studentsCount > 0 ? Math.min(100, Math.round((studentsCount / (curriculum.max_students || 1)) * 100)) : 0" 
                        size="small" 
                        :show-info="false"
                        :stroke-color="{ '0%': token.colorPrimary, '100%': token.colorSuccess }"
                        class="!m-0"
                    />
                </div>
            </a-descriptions-item>
        </a-descriptions>
    </a-card>

    <a-modal v-model:open="isTelegramEditVisible" title="Update Telegram Chat ID" @ok="updateTelegram" :confirmLoading="updatingTelegram">
        <a-form layout="vertical">
            <a-form-item label="Telegram Chat ID" help="Enter the group ID (e.g., -1001234567890)">
                <a-input v-model:value="telegramForm.telegram_group_id" placeholder="Enter Telegram Group ID" />
            </a-form-item>
        </a-form>
    </a-modal>
</template>






