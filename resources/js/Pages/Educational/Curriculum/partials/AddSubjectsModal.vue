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
                <a-input
                    v-model:value="addSubjectModal.search"
                    :placeholder="t('ph_search_subject')"
                    allow-clear class="mb-3"
                >
                    <template #prefix><SearchOutlined /></template>
                </a-input>

                <a-alert
                    v-if="addSubjectModal.curriculum?.subjects?.length"
                    type="warning" show-icon class="mb-3"
                    :message="t('msg_subjects_already_in_block', { count: addSubjectModal.curriculum.subjects.length })"
                />

                <div style="max-height:420px; overflow-y:auto; padding-right:4px;">
                    <div v-for="group in filteredSubjectGroups" :key="group.label" class="mb-3">
                        <!-- Group header -->
                        <div style="display:flex; align-items:center; justify-content:space-between; padding:4px 8px;  border-radius:6px; margin-bottom:6px;">
                            <a-typography-text strong style="font-size:13px">
                                📚 {{ group.label }}
                                <a-badge :count="group.subjects.filter(s => isChecked(s.id)).length" :overflow-count="999" style="margin-left:6px" />
                            </a-typography-text>
                            <a-button type="link" size="small" @click="toggleGroup(group)">
                                {{ isGroupAllSelected(group) ? t('deselect_all') : t('select_all') }}
                            </a-button>
                        </div>

                        <!-- Subject rows -->
                        <div
                            v-for="sub in group.subjects" :key="sub.id"
                            style="display:flex; align-items:center; padding:6px 8px; border-radius:6px; margin-bottom:3px;"
                            :style="{ background: isChecked(sub.id) ? '#e6f7ff' : 'transparent' }"
                        >
                            <a-checkbox
                                :checked="isChecked(sub.id)"
                                :disabled="isAlreadyInCurriculum(sub.id)"
                                @change="toggleSubject(sub)"
                                style="flex:1"
                            >
                                <span style="font-weight:500">{{ sub.name }}</span>
                                <a-typography-text type="secondary" style="font-size:11px; margin-left:6px">
                                    {{ sub.code }} • {{ sub.credit }} CR
                                </a-typography-text>
                                <a-tag v-if="isAlreadyInCurriculum(sub.id)" color="green" style="margin-left:6px; font-size:10px">{{ t('already_exists') }}</a-tag>
                            </a-checkbox>

                            <a-tag
                                v-if="isChecked(sub.id)"
                                :color="getSelected(sub.id)?.is_required ? 'blue' : 'default'"
                                style="cursor:pointer; font-size:11px"
                                @click="toggleRequired(sub.id)"
                            >
                                {{ getSelected(sub.id)?.is_required ? t('required') : t('optional') }}
                            </a-tag>
                        </div>
                    </div>

                    <a-empty v-if="filteredSubjectGroups.length === 0" :description="t('msg_no_subjects_found')" />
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

                    <div style="max-height:380px; overflow-y:auto;">
                        <div
                            v-for="sel in addSubjectModal.selected" :key="sel.id"
                            style="display:flex; align-items:center; justify-content:space-between; padding:4px 0; border-bottom:1px solid #f0f0f0"
                        >
                            <div>
                                <div style="font-size:12px; font-weight:500">{{ sel.name }}</div>
                                <a-tag :color="sel.is_required ? 'blue' : 'default'" style="font-size:10px; cursor:pointer" @click="toggleRequired(sel.id)">
                                    {{ sel.is_required ? t('required') : t('optional') }}
                                </a-tag>
                            </div>
                            <a-button type="text" danger size="small" @click="toggleSubject(sel)">✕</a-button>
                        </div>
                        <a-empty v-if="addSubjectModal.selected.length === 0" :description="t('msg_not_selected_yet')" style="padding:16px 0" />
                    </div>
                </a-card>
            </a-col>
        </a-row>
    </a-modal>
</template>

<script setup>
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { SearchOutlined, CheckCircleOutlined } from '@ant-design/icons-vue'

const { t } = useI18n()
import {
    addSubjectModal, handleAddSubjectSubmit,
    isChecked, isAlreadyInCurriculum, getSelected,
    toggleSubject, toggleRequired, toggleGroup, isGroupAllSelected,
} from '../composables/useCurriculum.js'

const props = defineProps({ subjects: Array })

const subjectGroups = computed(() => {
    const map = {}
    for (const sub of (props.subjects || [])) {
        const label = sub.major?.name ?? t('others')
        if (!map[label]) map[label] = []
        map[label].push(sub)
    }
    return Object.entries(map).map(([label, subjects]) => ({ label, subjects }))
})

const filteredSubjectGroups = computed(() => {
    const q = addSubjectModal.search.trim().toLowerCase()
    if (!q) return subjectGroups.value
    return subjectGroups.value
        .map(g => ({ ...g, subjects: g.subjects.filter(s =>
            s.name.toLowerCase().includes(q) || (s.code ?? '').toLowerCase().includes(q)
        )}))
        .filter(g => g.subjects.length > 0)
})
</script>
