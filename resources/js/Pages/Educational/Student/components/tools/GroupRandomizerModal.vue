<template>
    <a-modal 
        :open="open" 
        :title="t('group_randomizer_title') || 'ការបែងចែកក្រុមដោយចៃដន្យ (Random Grouping)'" 
        @cancel="$emit('update:open', false)" 
        :footer="null" 
        width="800px"
        class="group-randomizer-modal"
    >
        <div class="py-4">
            <div class="text-center mb-5">
                <div class="group-icon-container mx-auto shadow-lg mb-3" :style="{ background: token.colorPrimary }">
                    <UsergroupAddOutlined />
                </div>
                <h2 class="fw-black text-heading fs-4 m-0" :style="{ color: token.colorTextHeading }">Group Randomizer</h2>
                <p class="text-muted small">បែងចែកសិស្ស {{ students.length }} នាក់ ទៅជាក្រុម</p>
            </div>

            <div v-if="!groups.length && !isGenerating" class="mx-auto p-4 rounded-4 border" :style="{ background: token.colorFillAlter, borderColor: token.colorBorderSecondary, maxWidth: '400px' }">
                <a-form layout="vertical">
                    <a-form-item :label="t('number_of_groups') || 'ចំនួនក្រុមដែលចង់បាន (Number of Groups)'">
                        <a-input-number v-model:value="config.numGroups" :min="2" :max="students.length" class="w-100" size="large" />
                    </a-form-item>
                    <a-button 
                        type="primary" 
                        size="large" 
                        block 
                        @click="generateGroups" 
                        :disabled="students.length < 2" 
                        class="generate-btn"
                    >
                        បែងចែកក្រុមឥឡូវនេះ (Generate Groups)
                    </a-button>
                </a-form>
            </div>

            <div v-else-if="isGenerating" class="d-flex flex-column align-items-center justify-content-center py-5">
                <div class="spinner-container mb-4">
                    <div class="spinner-outer" :style="{ borderColor: token.colorPrimary + '20' }"></div>
                    <div class="spinner-inner" :style="{ borderTopColor: token.colorPrimary }"></div>
                    <div class="spinner-icon" :style="{ color: token.colorPrimary }">
                        <SyncOutlined spin />
                    </div>
                </div>
                <div class="fs-2 fw-black text-primary italic animate-bounce">
                    {{ spinningName }}
                </div>
                <p class="mt-3 text-muted fw-bold text-uppercase small tracking-widest">កំពុងរៀបចំក្រុម (Assigning Teams...)</p>
            </div>

            <div v-else class="row g-3">
                <div v-for="(group, idx) in groups" :key="idx" class="col-12 col-md-6 col-lg-4">
                    <div class="group-card h-100 border rounded-4 shadow-sm overflow-hidden" :style="{ background: token.colorBgContainer, borderColor: token.colorBorderSecondary }">
                        <div class="p-2 px-3 d-flex align-items-center justify-content-between" :style="{ background: token.colorFillSecondary }">
                            <span class="fw-black text-primary">GROUP {{ idx + 1 }}</span>
                            <a-badge :count="group.length" :number-style="{ backgroundColor: token.colorPrimary }" />
                        </div>
                        <div class="p-3 space-y-2 group-member-list">
                            <div v-for="s in group" :key="s.id" class="d-flex align-items-center gap-3 mb-2">
                                <a-avatar :size="32" :src="s.user_information?.avatar ? `/storage/${s.user_information.avatar}` : null">
                                    {{ s.user_information?.first_name?.charAt(0) }}
                                </a-avatar>
                                <div>
                                    <div class="text-xs fw-bold" :style="{ color: token.colorText }">{{ s.user_information?.first_name }} {{ s.user_information?.last_name }}</div>
                                    <div class="text-muted" style="font-size: 10px;">ID: {{ s.code }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div v-if="groups.length" class="mt-4 d-flex justify-content-center gap-3">
                <a-button @click="reset" size="large" class="rounded-pill px-4">រៀបរាប់ជាថ្មី (Reset)</a-button>
                <a-button type="primary" size="large" @click="generateGroups" class="rounded-pill px-4 fw-black">ប្តូរក្រុមម្តងទៀត (Re-Shuffle)</a-button>
            </div>
        </div>
    </a-modal>
</template>

<script setup>
import { ref, reactive } from 'vue';
import { theme } from 'ant-design-vue';
import { useI18n } from 'vue-i18n';
import { UsergroupAddOutlined, SyncOutlined } from '@ant-design/icons-vue';

const { useToken } = theme;
const { token } = useToken();
const { t } = useI18n();

const props = defineProps({
    open: Boolean,
    students: { type: Array, default: () => [] }
});

const emit = defineEmits(['update:open']);

const config = reactive({
    numGroups: 2
});

const groups = ref([]);
const isGenerating = ref(false);
const spinningName = ref('');

const generateGroups = async () => {
    isGenerating.value = true;
    groups.value = [];

    // Animation phase
    let iterations = 0;
    const maxIterations = 15;
    const interval = setInterval(() => {
        const randomIndex = Math.floor(Math.random() * props.students.length);
        const s = props.students[randomIndex];
        spinningName.value = `${s.user_information?.first_name} ${s.user_information?.last_name}`;
        iterations++;
        
        if (iterations >= maxIterations) {
            clearInterval(interval);
            finishGeneration();
        }
    }, 100);
};

const finishGeneration = () => {
    const shuffled = [...props.students].sort(() => Math.random() - 0.5);
    const result = Array.from({ length: config.numGroups }, () => []);
    
    shuffled.forEach((student, index) => {
        result[index % config.numGroups].push(student);
    });

    groups.value = result;
    isGenerating.value = false;
};

const reset = () => {
    groups.value = [];
};
</script>

<style scoped>
.group-icon-container {
    width: 64px;
    height: 64px;
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 28px;
}

.generate-btn {
    height: 48px;
    border-radius: 12px;
    font-weight: 900;
}

.spinner-container {
    position: relative;
    width: 120px;
    height: 120px;
}

.spinner-outer {
    position: absolute;
    inset: 0;
    border: 4px solid;
    border-radius: 50%;
}

.spinner-inner {
    position: absolute;
    inset: 0;
    border: 4px solid transparent;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

.spinner-icon {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 32px;
}

@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

.group-card {
    transition: all 0.3s ease;
}

.group-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0, 0, 0, 0.05);
}

.group-member-list {
    max-height: 250px;
    overflow-y: auto;
}

@keyframes bounce {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-10px); }
}

.animate-bounce {
    animation: bounce 0.6s infinite;
}
</style>






