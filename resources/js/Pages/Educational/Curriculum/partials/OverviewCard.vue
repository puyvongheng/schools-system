<script setup>
import { useI18n } from 'vue-i18n'
import { theme } from 'ant-design-vue'
import {
    BookOutlined, BankOutlined, TrophyOutlined, CalendarOutlined,
    ClockCircleOutlined, AppstoreOutlined, AimOutlined, IdcardOutlined,
    UsergroupAddOutlined, CheckCircleOutlined, CloseCircleOutlined
} from '@ant-design/icons-vue'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()

defineProps({
    curriculum: { type: Object, required: true },
    studentsCount: { type: Number, default: 0 }
})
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

        <!-- INFO GRID -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Major -->
             <div class="bg-slate-50 dark:bg-antdark/50 p-4 rounded-2xl border border-transparent hover:border-primary/20 hover:bg-white dark:hover:bg-slate-800 transition-all duration-300 group">
                <div class="flex items-center gap-2 mb-1">
                    <BankOutlined :style="{ color: token.colorPrimary }" />
                    <a-typography-text type="secondary" class="!text-[10px]">{{ t('major') }}</a-typography-text>
                </div>
                <a-typography-text class="!text-sm truncate group-hover:!text-primary transition-colors">
                    {{ curriculum.major_degree_level?.major?.name || 'N/A' }}
                </a-typography-text>
            </div>

            <!-- Degree Level -->
             <div class="bg-slate-50 dark:bg-antdark/50 p-4 rounded-2xl border border-transparent hover:border-primary/20 hover:bg-white dark:hover:bg-slate-800 transition-all duration-300 group">
                <div class="flex items-center gap-2 mb-1">
                    <TrophyOutlined :style="{ color: token.colorPrimary }" />
                    <a-typography-text type="secondary" class="!text-[10px]">{{ t('degree_level') }}</a-typography-text>
                </div>
                <a-tag color="processing" class="!m-0 !rounded-full !border-none !px-3 !text-[10px]">
                    {{ curriculum.major_degree_level?.degree_level?.name || 'N/A' }}
                </a-tag>
            </div>

            <!-- Academic Year -->
             <div class="bg-slate-50 dark:bg-antdark/50 p-4 rounded-2xl border border-transparent hover:border-primary/20 hover:bg-white dark:hover:bg-slate-800 transition-all duration-300 group">
                <div class="flex items-center gap-2 mb-1">
                    <CalendarOutlined :style="{ color: token.colorPrimary }" />
                    <a-typography-text type="secondary" class="!text-[10px]">{{ t('academic_year') }}</a-typography-text>
                </div>
                <a-typography-text class="!text-sm">
                    {{ curriculum.academic_year?.name || 'N/A' }}
                </a-typography-text>
            </div>

            <!-- Semester -->
             <div class="bg-slate-50 dark:bg-antdark/50 p-4 rounded-2xl border border-transparent hover:border-primary/20 hover:bg-white dark:hover:bg-slate-800 transition-all duration-300 group">
                <div class="flex items-center gap-2 mb-1">
                    <ClockCircleOutlined :style="{ color: token.colorPrimary }" />
                    <a-typography-text type="secondary" class="!text-[10px]">{{ t('semester') }}</a-typography-text>
                </div>
                <a-typography-text class="!text-sm">
                    {{ curriculum.semester?.name || 'N/A' }}
                </a-typography-text>
            </div>

            <!-- Year Level -->
             <div class="bg-slate-50 dark:bg-antdark/50 p-4 rounded-2xl border border-transparent hover:border-primary/20 hover:bg-white dark:hover:bg-slate-800 transition-all duration-300 group">
                <div class="flex items-center gap-2 mb-1">
                    <AppstoreOutlined :style="{ color: token.colorPrimary }" />
                    <a-typography-text type="secondary" class="!text-[10px]">{{ t('year_level') }}</a-typography-text>
                </div>
                <a-tag color="warning" class="!m-0 !rounded-full !border-none !px-3 !text-[10px]">
                    {{ t('year') }} {{ curriculum.year_level }}
                </a-tag>
            </div>

            <!-- Study Shift -->
             <div class="bg-slate-50 dark:bg-antdark/50 p-4 rounded-2xl border border-transparent hover:border-primary/20 hover:bg-white dark:hover:bg-slate-800 transition-all duration-300 group">
                <div class="flex items-center gap-2 mb-1">
                    <AimOutlined :style="{ color: token.colorPrimary }" />
                    <a-typography-text type="secondary" class="!text-[10px]">{{ t('study_shift') }}</a-typography-text>
                </div>
                <a-typography-text class="!text-sm">
                    {{ curriculum.study_shift?.name || 'N/A' }}
                </a-typography-text>
            </div>

            <!-- Group -->
             <div class="bg-slate-50 dark:bg-antdark/50 p-4 rounded-2xl border border-transparent hover:border-primary/20 hover:bg-white dark:hover:bg-slate-800 transition-all duration-300 group">
                <div class="flex items-center gap-2 mb-1">
                    <IdcardOutlined :style="{ color: token.colorPrimary }" />
                    <a-typography-text type="secondary" class="!text-[10px]">{{ t('group') }}</a-typography-text>
                </div>
                <a-typography-text class="!text-sm">
                    {{ curriculum.group || 'N/A' }}
                </a-typography-text>
            </div>

            <!-- Capacity Progress -->
            <div class="bg-primary/5 p-4 rounded-2xl border border-primary/10 transition-all duration-300 col-span-1 md:col-span-2">
                 <div class="flex items-center justify-between mb-2">
                    <div class="flex items-center gap-2">
                        <UsergroupAddOutlined :style="{ color: token.colorPrimary }" />
                        <a-typography-text type="primary" class="!text-[10px]">{{ t('capacity') }}</a-typography-text>
                    </div>
                    <a-typography-text type="primary" class="!text-[10px] bg-white dark:bg-slate-800 px-2 py-0.5 rounded-full shadow-sm">
                        {{ Math.min(100, Math.round((studentsCount / (curriculum.max_students || 1)) * 100)) }}%
                    </a-typography-text>
                </div>
                
                <div class="flex flex-col gap-1">
                    <a-progress 
                        :percent="studentsCount > 0 ? Math.min(100, Math.round((studentsCount / (curriculum.max_students || 1)) * 100)) : 0" 
                        size="small" 
                        :show-info="false"
                        :stroke-color="{ '0%': token.colorPrimary, '100%': token.colorSuccess }"
                        class="!m-0"
                    />
                     <div class="flex justify-between items-center px-1">
                        <a-typography-text type="secondary" class="!text-[9px]">{{ studentsCount }} Enrolled</a-typography-text>
                        <a-typography-text type="secondary" class="!text-[9px]">Limit: {{ curriculum.max_students || '∞' }}</a-typography-text>
                    </div>
                </div>
            </div>
        </div>
    </a-card>
</template>






