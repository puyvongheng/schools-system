<template>
    <a-modal
        v-model:open="addSubjectModal.visible"
        :title="addSubjectModal.curriculum ? `${t('add_subject_to')} ➡ ${addSubjectModal.curriculum.name}` : t('add_subject')"
        width="900px"
        :ok-text="t('add_n_subjects', { count: addSubjectModal.selected.length })"
        :cancel-text="t('cancel')"
        :confirm-loading="addSubjectModal.loading"
        :ok-button-props="{ disabled: addSubjectModal.selected.length === 0 }"
        @ok="handleAddSubjectSubmit"
        @cancel="addSubjectModal.visible = false"
    >



    

        <a-row :gutter="16">
            <!-- LEFT: Subject picker -->
            <a-col :span="15">
                <div style="display:flex; justify-content:space-between; margin-bottom: 12px; gap: 8px; align-items: center;">
                    <a-select
                        v-model:value="selectedFacultyId"
                        :placeholder="t('faculty')"
                        allow-clear
                        style="width: 160px;"
                        @change="currentPage = 1"
                    >
                        <a-select-option v-for="f in faculties" :key="f.id" :value="f.id">{{ f.name }}</a-select-option>
                    </a-select>

                     <a-input
                        v-model:value="addSubjectModal.search"
                        :placeholder="t('ph_search_subject')"
                        allow-clear style="flex: 1;"
                        @change="currentPage = 1"
                    >
                        <template #prefix><SearchOutlined /></template>
                    </a-input>

                    <a-checkbox v-model:checked="showOnlyWithTeachers" @change="currentPage = 1" class="whitespace-nowrap">
                        <a-typography-text class="!text-[11px]">{{ t('has_teacher') }}</a-typography-text>
                    </a-checkbox>

                    <a-button type="primary" ghost @click="toggleAllFiltered">
                        {{ isAllFilteredSelected ? t('deselect_all') : t('select_all') }}
                    </a-button>
                </div>

                <a-alert
                    v-if="addSubjectModal.curriculum?.subjects?.length"
                    type="warning" show-icon class="mb-3"
                    :message="t('msg_subjects_already_in_block', { count: addSubjectModal.curriculum.subjects.length })"
                />

                <div style="max-height:380px; overflow-y:auto; padding-right:4px;">
                    <div
                        v-for="sub in paginatedSubjects" :key="sub.id"
                        style="display:flex; align-items:center; padding:8px; margin-bottom:4px; "
                    >
                        <a-checkbox
                            :checked="isChecked(sub.id)"
                            :disabled="isAlreadyInCurriculum(sub.id)"
                            @change="toggleSubject(sub)"
                            style="flex:1"
                        >
                            <span style="font-weight:600; color: #1890ff;">{{ sub.name }}</span>
                            <a-typography-text type="secondary" style="font-size:11px; margin-left:6px">
                                {{ sub.code }} • {{ sub.credit }} CR
                            </a-typography-text>
                            <a-tag style="margin-left:8px; font-size:10px" color="purple">{{ sub.major?.name ?? t('others') }}</a-tag>
                            
                            <a-tag v-if="isAlreadyInCurriculum(sub.id)" color="green" style="margin-left:6px; font-size:10px">{{ t('already_exists') }}</a-tag>
                            <a-tag v-if="isSubInTimetable(sub.id)" color="blue" style="margin-left:6px; font-size:10px">In Timetable</a-tag>
                        </a-checkbox>
                    </div>

                    <a-empty v-if="flatFilteredSubjects.length === 0" :description="t('msg_no_subjects_found')" />
                </div>
                
                <div class="mt-3 flex justify-end">
                    <a-pagination
                        v-model:current="currentPage"
                        v-model:pageSize="pageSize"
                        :total="flatFilteredSubjects.length"
                        :showSizeChanger="true"
                        size="small"
                        :pageSizeOptions="['10', '20', '50', '100']"
                    />
                </div>
            </a-col>




            <!-- RIGHT: Selected summary -->
            <a-col :span="9">
                <a-card size="small" style="height:100%; min-height:200px;">
                    <template #title>
                        <a-space>
                            <CheckCircleOutlined style="color:#52c41a" />
                            <span>{{ t('selected') }} ({{ addSubjectModal.selected.length }})</span>
                        </a-space>
                    </template>
                    <template #extra>
                        <a-button
                            v-if="addSubjectModal.selected.length > 0"
                            type="link" danger size="small"
                            @click="addSubjectModal.selected = []"
                        >{{ t('clear_all') }}</a-button>
                    </template>

                    <div style="max-height:450px; overflow-y:auto; padding-right: 8px;">
                        <a-card size="small"
                            v-for="sel in addSubjectModal.selected" :key="sel.id"
                            class="mb-2"
                        >

                            <div style="display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 8px;">
                                <div style="flex: 1;">
                                    <div style="font-size: 13px; font-weight: 600; color: #1890ff;">{{ sel.name }}</div>
                                    <div style="font-size: 11px; color: #8c8c8c;">{{ sel.code }}</div>
                                </div>
                                <a-button type="text" danger size="small" @click="toggleSubject(sel)" style="margin-top: -4px;">✕</a-button>
                            </div>

                                     


                            
                            <a-row :gutter="[8, 8]">
                                <a-col :span="8">
                                    <div style="font-size: 10px; color: #8c8c8c; margin-bottom: 2px;">{{ t('credits') }}</div>
                                    <a-input-number v-model:value="sel.credit" size="small" style="width: 100%;" :min="0" />
                                </a-col>
                                <a-col :span="8">
                                    <div style="font-size: 10px; color: #8c8c8c; margin-bottom: 2px;">{{ t('hours') }}</div>
                                    <a-input-number v-model:value="sel.hours" size="small" style="width: 100%;" :min="0" />
                                </a-col>
                                <a-col :span="8">
                                    <div style="font-size: 10px; color: #8c8c8c; margin-bottom: 2px;">{{ t('sessions') }}</div>
                                    <a-input-number v-model:value="sel.sessions" size="small" style="width: 100%;" :min="0" />
                                </a-col>
                                <a-col :span="24">
                                    <div style="font-size: 10px; color: #8c8c8c; margin-bottom: 2px; display:flex; align-items:center; gap:4px;">
                                        {{ t('teacher') }}
                                        <a-tag v-if="assignedTeachersFor(sel.id).length === 0" color="orange" style="font-size:9px; padding:0 4px; line-height:16px;">No Assigned Teacher</a-tag>
                                    </div>


                                    <a-select
                                        v-model:value="sel.teacher_id"
                                        show-search
                                        option-filter-prop="label"
                                        allow-clear
                                        class="custom-teacher-select"
                                        :placeholder="assignedTeachersFor(sel.id).length === 0 ? 'Select any teacher…' : t('select_teacher')"
                                        style="width: 100%;"
                                    >

                            
                                    
                                        <!-- Teachers who have this subject assigned (shown first) -->
                                        <a-select-opt-group v-if="assignedTeachersFor(sel.id).length > 0" label="Assigned Teachers">
                                            <a-select-option
                                                v-for="tchr in assignedTeachersFor(sel.id)"
                                                :key="tchr.id"
                                                :value="tchr.id"
                                                :label="(tchr.user_information?.first_name ?? '') + ' ' + (tchr.user_information?.last_name ?? '')"
                                            >

                                          

                                                <div class="flex items-center gap-4 " >

                                                        <AvatarTable 
                                                        :avatar="tchr.user_information?.avatar" 
                                                        :name="tchr.user_information?.first_name + ' ' + tchr.user_information?.last_name"
                                                        :size="30"
                                                    
                                                    />
                                                        
                                                        

                                                    <span>{{ tchr.user_information?.first_name }} {{ tchr.user_information?.last_name }} <span style="color:#8c8c8c; font-size:10px;">({{ tchr.code }})</span></span>
                                                    <a-tag v-if="isTeacherInTimetableForSub(sel.id, tchr.id)" color="blue" style="font-size:9px; padding:0 4px;">Scheduled</a-tag>
                                                </div>
                                            </a-select-option>
                                        </a-select-opt-group>




                                        <!-- All other teachers — fallback when subject has none assigned, or custom override -->
                                        <a-select-opt-group :label="assignedTeachersFor(sel.id).length > 0 ? 'Other Teachers' : 'All Teachers'">
                                            <a-select-option
                                                v-for="tchr in otherTeachersFor(sel.id)"
                                                :key="tchr.id"
                                                :value="tchr.id"
                                                :label="(tchr.user_information?.first_name ?? '') + ' ' + (tchr.user_information?.last_name ?? '')"
                                            >

                                       



                                                <div  class="flex items-center gap-4">
                    
                                                                     <AvatarTable 
                                                        :avatar="tchr.user_information?.avatar" 
                                                        :name="tchr.user_information?.first_name + ' ' + tchr.user_information?.last_name"
                                                        :size="30"
                                                    
                                                    />
                                                        
                                                        

                                                    <!-- why code in bot in buttom of name  -->

                                                    <span class="flex flex-col items-start gap-2  ">

                                                      


                                                        {{ tchr.user_information?.first_name }} {{ tchr.user_information?.last_name }}
                                                    
                                                        <span class="text-muted text-small">
                                                            ({{ tchr.code }})
                                                        </span></span>

                                                


                                                    <a-tag v-if="isTeacherInTimetableForSub(sel.id, tchr.id)" color="blue" style="font-size:9px; padding:0 4px;">Scheduled</a-tag>
                                              



                                                 

                                              
                                                </div>
                                            </a-select-option>
                                        </a-select-opt-group>

                                        
                                    </a-select>
                                </a-col>

                            </a-row>

                        </a-card>
                        <a-empty v-if="addSubjectModal.selected.length === 0" :description="t('msg_not_selected_yet')" style="padding:16px 0" />
                    </div>
                </a-card>
            </a-col>
        </a-row>
    </a-modal>


</template>

<style scoped>

/* ១. បង្ខំឱ្យប្រអប់ Selector ធំ លាតតាម Content និងរៀបឱ្យចំកណ្ដាល */
.custom-teacher-select:deep(.ant-select-selector) {
    height: auto !important;
    min-height: 40px !important; /* បងអាចដំឡើង ឬបន្ថយតាមចិត្ត */
    display: flex !important;
    align-items: center !important; 
    padding-top: 4px !important;
    padding-bottom: 4px !important;
}

/* ២. កែប្រអប់បង្ហាញ Content (ពណ៌បៃតងរបស់បង) ឱ្យរត់មកកណ្ដាលដែរ */
.custom-teacher-select:deep(.ant-select-selection-item) {
    display: flex !important;
    align-items: center !important;
    line-height: normal !important; /* ដក line-height ចាស់ចេញ */
    position: static !important;    /* ដក absolute ចេញដើម្បីឱ្យវា Fit តាម Flexbox */
}

/* ៣. ការពារកុំឱ្យប្រអប់ Search រុញ Layout ឱ្យខូច */
.custom-teacher-select:deep(.ant-select-selection-search) {
    position: absolute !important;
    top: 50% !important;
    transform: translateY(-50%) !important;

}


</style>



<script setup>
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { SearchOutlined, CheckCircleOutlined } from '@ant-design/icons-vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue'

const { t } = useI18n()
import {
    addSubjectModal, handleAddSubjectSubmit,
    isChecked, isAlreadyInCurriculum, getSelected,
    toggleSubject, toggleRequired,
} from '../composables/useCurriculum.js'

const props = defineProps({ 
    subjects: Array,
    teachers: { type: Array, default: () => [] },
    timetableEntries: { type: Array, default: () => [] },
    faculties: { type: Array, default: () => [] },
})


import { ref } from 'vue';

const currentPage = ref(1);
const pageSize = ref(20);
const selectedFacultyId = ref(null);
const showOnlyWithTeachers = ref(false);

const flatFilteredSubjects = computed(() => {
    const q = addSubjectModal.search.trim().toLowerCase();
    let list = props.subjects || [];
    
    // Filter by Faculty
    if (selectedFacultyId.value) {
        list = list.filter(s => s.faculty_id === selectedFacultyId.value);
    }

    // Filter by Teacher Presence
    if (showOnlyWithTeachers.value) {
        list = list.filter(sub => {
            return props.teachers.some(t => 
                t.subjects?.some(s => s.id === sub.id)
            );
        });
    }

    if (q) {
        list = list.filter(s => 
            s.name.toLowerCase().includes(q) || 
            (s.code ?? '').toLowerCase().includes(q) ||
            (s.major?.name ?? '').toLowerCase().includes(q) ||
            (s.faculty?.name ?? '').toLowerCase().includes(q)
        );
    }
    return list;
});

const paginatedSubjects = computed(() => {
    const start = (currentPage.value - 1) * pageSize.value;
    const end = start + pageSize.value;
    return flatFilteredSubjects.value.slice(start, end);
});

const isAllFilteredSelected = computed(() => {
    const validSubjects = flatFilteredSubjects.value.filter(s => !isAlreadyInCurriculum(s.id));
    if (validSubjects.length === 0) return false;
    return validSubjects.every(s => isChecked(s.id));
});

const toggleAllFiltered = () => {
    const validSubjects = flatFilteredSubjects.value.filter(s => !isAlreadyInCurriculum(s.id));
    const allChecked = isAllFilteredSelected.value;
    
    validSubjects.forEach(s => {
        if (allChecked) {
            // Deselect
            if (isChecked(s.id)) toggleSubject(s);
        } else {
            // Select
            if (!isChecked(s.id)) toggleSubject(s);
        }
    });
};
/** Teachers who have this subject in their 'taught subjects' list */
const assignedTeachersFor = (subjectId) => {
    if (!subjectId) return []
    return props.teachers.filter(t =>
        t.subjects?.some(s => s.id === subjectId)
    )
}

/** All other teachers (not in assignedTeachersFor) — used for custom override */
const otherTeachersFor = (subjectId) => {
    if (!subjectId) return props.teachers
    const assignedIds = new Set(assignedTeachersFor(subjectId).map(t => t.id))
    return props.teachers.filter(t => !assignedIds.has(t.id))
}

const isSubInTimetable = (subjectId) => {
    const cur = addSubjectModal.curriculum;
    if (!cur) return false;
    return props.timetableEntries.some(t => 
        t.academic_year_id === cur.academic_year_id &&
        t.semester_id === cur.semester_id &&
        t.shift_id === cur.shift_id &&
        t.major_degree_level_id === cur.major_degree_level_id &&
        t.year_level === cur.year_level &&
        t.subject_id === subjectId
    );
};

const isTeacherInTimetableForSub = (subjectId, teacherId) => {
    const cur = addSubjectModal.curriculum;
    if (!cur || !teacherId) return false;
    return props.timetableEntries.some(t => 
        t.academic_year_id === cur.academic_year_id &&
        t.semester_id === cur.semester_id &&
        t.shift_id === cur.shift_id &&
        t.major_degree_level_id === cur.major_degree_level_id &&
        t.year_level === cur.year_level &&
        t.subject_id === subjectId &&
        t.teacher_id === teacherId
    );
};

</script>






