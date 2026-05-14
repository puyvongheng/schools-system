
<template>
    <div>
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
             <a-typography-text strong><ReadOutlined /> {{ t('subject') }} ({{ subjects?.length || 0 }})</a-typography-text>
    
            <BtnCreate v-if="canEdit" :text="t('add_subject')" @click="$emit('addSubject')" />
                
         
        </div>

        <a-table 
            :data-source="subjects" 
            :columns="columns" 
            :pagination="false"
            size="middle"
            :scroll="{ x: 'max-content' }"
        >
            <template #bodyCell="{ column, record }">
                <template v-if="column.key === 'credit'">
                    {{ record.pivot?.credit || 0 }}
                </template>
                <template v-if="column.key === 'hours'">
                    {{ record.pivot?.hours || 0 }}
                </template>
                <template v-if="column.key === 'sessions'">
                    {{ record.pivot?.sessions || 0 }}
                </template>
                <template v-if="column.key === 'attendance'">
                    <div style="display: flex; flex-direction: column; align-items: center; gap: 4px;">
                         <a-typography-text class="!text-[11px]">
                            {{ record.attendance_count || 0 }} / {{ record.pivot?.sessions || 0 }} sessions
                        </a-typography-text>
                         <a-tag v-if="record.attendance_count >= record.pivot?.sessions" color="success" class="!m-0">
                            <a-typography-text class="!text-[10px] !text-green-600">គ្រប់ហើយ (Complete)</a-typography-text>
                        </a-tag>
                        <a-progress 
                            v-else
                            :percent="record.pivot?.sessions > 0 ? Math.min(100, Math.round((record.attendance_count / record.pivot.sessions) * 100)) : 0" 
                            size="small" 
                            :show-info="false" 
                            style="width: 80px; margin: 0;"
                            :status="record.attendance_count >= record.pivot?.sessions ? 'success' : 'active'"
                        />
                        <Link :href="`/educational/attendance?${commonFilters}&subject_id=${record.id}`">
                             <a-typography-text type="secondary" class="!text-[10px] !hover:text-primary !transition-colors">បង្ហាញវត្តមាន</a-typography-text>
                        </Link>
                    </div>
                </template>
                <template v-if="column.key === 'score'">
                     <div style="display: flex; flex-direction: column; align-items: center; gap: 4px;">
                        <a-tag :color="record.score_count > 0 ? 'processing' : 'default'" class="!m-0">
                            <a-typography-text class="!text-[10px]" :type="record.score_count > 0 ? 'primary' : 'secondary'">{{ record.score_count || 0 }} {{ t('student') }}</a-typography-text>
                        </a-tag>
                        <Link :href="`/educational/scores?${commonFilters}&subject_id=${record.id}`">
                             <a-typography-text type="secondary" class="!text-[10px] !hover:text-primary !transition-colors">បង្ហាញពិន្ទុ</a-typography-text>
                        </Link>
                    </div>
                </template>
                <template v-if="column.key === 'teacher'">
                    <div v-if="record.pivot?.teacher" style="display: flex; align-items: center; gap: 8px;">
                        <AvatarTable 
                            :avatar="record.pivot.teacher.user_information?.avatar" 
                            :first-name="record.pivot.teacher.user_information?.first_name"
                            fallback-char="T"
                        />
                        
                         <Link :href="`/teachers/${record.pivot.teacher.id}`">
                            <a-typography-text class="!text-blue-500">
                                {{ record.pivot.teacher.user_information?.first_name }} {{ record.pivot.teacher.user_information?.last_name }}
                            </a-typography-text>
                        </Link>
                    </div>
                     <a-typography-text type="secondary" italic class="!text-xs">{{ t('not_assigned') }}</a-typography-text>
                </template>
                <template v-if="column.key === 'type'">
                    <a-tag :color="record.pivot?.is_required ? 'blue' : 'orange'">
                        {{ record.pivot?.is_required ? t('required') : t('optional') }}
                    </a-tag>
                </template>
                <template v-if="column.key === 'timetable'">
                     <Link :href="`/timetables?${commonFilters}&subject_id=${record.id}`">
                        <a-tag :color="record.has_timetable ? 'success' : 'warning'" class="!cursor-pointer">
                            <a-typography-text class="!text-[10px]" :type="record.has_timetable ? 'success' : 'warning'">{{ record.has_timetable ? 'មានកាវិភាគហើយ' : 'មិនទាន់មានកាវិភាគ' }}</a-typography-text>
                        </a-tag>
                    </Link>
                </template>
                <template v-if="column.key === 'action' && canEdit">
                    <a-space>
                 
                        <BtnEdit  @click="$emit('editSubject', record)"/>
                        <a-popconfirm :title="t('confirm_delete')" @confirm="$emit('removeSubject', record)">
                  
                            <BtnDelete/>
                        </a-popconfirm>
                    </a-space>
                </template>
            </template>
        </a-table>
    </div>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import { Link } from '@inertiajs/vue3'
import {
    ReadOutlined, PlusOutlined, UserOutlined, EditOutlined, DeleteOutlined
} from '@ant-design/icons-vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue'
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'

const { t } = useI18n()
defineProps({
    subjects: { type: Array, default: () => [] },
    commonFilters: { type: String, default: '' },
    canEdit: { type: Boolean, default: false }
})

const columns = [
    { title: t('code'), dataIndex: 'code', key: 'code', width: 100 },
    { title: t('name'), dataIndex: 'name', key: 'name' },
    { title: t('credits'), key: 'credit', width: 60, align: 'center' },
    { title: t('hours'), key: 'hours', width: 60, align: 'center' },
    { title: t('sessions'), key: 'sessions', width: 60, align: 'center' },
    { title: 'វត្តមាន (Attendance)', key: 'attendance', width: 140, align: 'center' },
    { title: 'ពិន្ទុ (Score)', key: 'score', width: 100, align: 'center' },
    { title: t('teacher'), key: 'teacher' },
    { title: t('type'), key: 'type', width: 100 },
    { title: 'កាវិភាគ (Schedule)', key: 'timetable', width: 120, align: 'center' },
    { title: '', key: 'action', width: 80, align: 'center' },
]

defineEmits(['addSubject', 'editSubject', 'removeSubject'])
</script>






