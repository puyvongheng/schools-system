<template>
  <a-card>
    <div class="flex items-center">
      <AvatarTable :avatar="teacher.avatar" :name="teacher.name" :size="72" shape="circle" class="mr-6" />
      <div class="flex-1">
        <div class="flex items-center gap-3 mb-1">
          <a-typography-title :level="2">{{ teacher.name }}</a-typography-title>
          <a-typography-text v-if="teacher.gender">
            {{ teacher.gender }}
          </a-typography-text>
        </div>
        <a-typography-title v-if="teacher.subject_name" :level="5">
          {{ teacher.subject_name }}
        </a-typography-title>
      </div>
    </div>

    <!-- See More Subjects Button -->
    <div v-if="type!=='student'" class="mt-3 pt-3 border-t border-slate-100 dark:border-white/10">
      <a-button
        type="link"
        size="small"
        :loading="loading"
        @click="openSubjectDetails"
        class="!px-0 !text-xs"
      >
        <template #icon><EyeOutlined /></template>
        មើលមុខវិជ្ជាទាំងអស់ (See All Subjects)
      </a-button>
    </div>
  </a-card>

  <!-- Subject Details Modal -->
  <a-modal
    v-model:open="modalVisible"
    :title="`${teacher.name} — មុខវិជ្ជា និងថ្នាក់`"
    :footer="null"
    width="600px"
    centered
  >

  <!-- <pre>{{ subjects }}</pre> -->
    <a-spin :spinning="loading">
      <a-empty
        v-if="!loading && subjects.length === 0"
        description="មិនមានទិន្នន័យ"
      />

      <a-list
        v-else
        :data-source="subjects"
        item-layout="horizontal"
        size="small"
      >
        <template #renderItem="{ item }">
          <a-list-item>
            <a-list-item-meta>
              <template #avatar>
                <a-avatar style="background: #1677ff">
                  <template #icon><BookOutlined /></template>
                </a-avatar>
              </template>
              <template #title>
                <a-typography-text strong>{{ item.subject_name }}</a-typography-text>
              </template>
              <template #description>
                <a-space wrap size="small">
                  <a-tag color="blue">{{ item.major_name }}</a-tag>
                  <a-tag color="purple">ឆ្នាំទី {{ item.year_level }}</a-tag>
                  <a-tag color="green" v-if="item.shift_name && item.shift_name !== 'N/A'">{{ item.shift_name }}</a-tag>
                  <a-tag>{{ item.academic_year_name }} — ឆមាស {{ item.semester_name }}</a-tag>
                </a-space>
              </template>
            </a-list-item-meta>
          </a-list-item>
        </template>
      </a-list>
    </a-spin>
  </a-modal>
</template>

<script setup>
import { ref } from 'vue';
import axios from 'axios';
import { BookOutlined, EyeOutlined } from '@ant-design/icons-vue';
import AvatarTable from '@/Pages/components/AvatarTable.vue';

const props = defineProps({
  teacher: Object,
  type: String,
  academic_year_id: Number,
  semester_id: Number,

  
});

const modalVisible = ref(false);
const loading = ref(false);
const subjects = ref([]);
const loaded = ref(false);

const openSubjectDetails = async () => {
  modalVisible.value = true;
  if (loaded.value) return; // Already fetched, don't re-fetch

  loading.value = true;
  try {
    const res = await axios.get(route('evaluation.teacher.subjects', { teacher: props.teacher.id,
      academic_year_id: props.academic_year_id,
                semester_id: props.semester_id,
          
     }));
    subjects.value = res.data;
    loaded.value = true;
  } catch (e) {
    console.error(e);
  } finally {
    loading.value = false;
  }
};
</script>
