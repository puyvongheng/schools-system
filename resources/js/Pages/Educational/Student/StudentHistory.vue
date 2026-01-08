<template>
    <div class="page-container">
       <a-card :bordered="false" class="header-card">
            <a-space align="center" size="small" style="width: 100%; justify-content: space-between;">

                <!-- LEFT -->
                <a-space align="center" size="middle">
                    <a-avatar :size="24">
                        <template #icon>
                            <UserOutlined />
                        </template>
                    </a-avatar>

                    <a-typography>
                        <a-typography-text type="secondary">
                            Enrollments, Major & Payment Records
                        </a-typography-text>
                    </a-typography>
                </a-space>

                <!-- RIGHT -->
                <a-button type="primary" size="small" shape="round" :loading="loading" @click="fetchHistory">
                    <template #icon>
                        <ReloadOutlined />
                    </template>
                    Refresh Data
                </a-button>

            </a-space>
        </a-card>

        <a-spin :spinning="loading" tip="Loading data..." size="large">
            <div v-if="error" class="section-spacer"><a-alert type="error" show-icon :message="error" /></div>


            <template v-if="student?.enrollments?.length">
                <EnrollmentCard 
                    v-for="en in student.enrollments" 
                    :key="en.id" 
                    :enrollment="en"
                    @delete="deleteEnrollment"
                    @pay="openPayModal"
                    @refresh="fetchHistory"
                />
               
            </template>
            <div v-else class="empty-history-container">
                <a-empty description="No Student History Found" />
            </div>

        </a-spin>

        <PaymentModal 
            v-model:open="payModalVisible" 
            
            :register-id="selectedRegisterId" 
            @success="fetchHistory"
        />


    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'
import { message } from 'ant-design-vue'
import { UserOutlined, ReloadOutlined } from '@ant-design/icons-vue'
import EnrollmentCard from './components/EnrollmentCard.vue'
import PaymentModal from './components/PaymentModal.vue'

const props = defineProps({ id: [String, Number] })
const student = ref(null)
const loading = ref(false)
const error = ref(null)
const payModalVisible = ref(false)
const selectedRegisterId = ref(null)

    const fetchHistory = async () => {
        if (!props.id) {
            console.error("Missing Student ID");
            error.value = "Student ID not found";
            return;
        }

        loading.value = true
        try {
            console.log("Fetching history for ID:", props.id); // ដាក់ log មើល
            const res = await axios.get(`/students/${props.id}/history`)
            student.value = res.data.student
        } catch (err) {
            console.error(err); // មើល Error ក្នុង Console
            error.value = 'Failed to load data.'
        } finally {
            loading.value = false // ត្រូវតែដំណើរការរហូត ទោះបី Error ក៏ដោយ
        }
    }
    

const deleteEnrollment = async (id) => {
    try {
        await axios.delete(`/enrollments/${id}`)
        message.success('Enrollment removed')
        fetchHistory()
    } catch { message.error('Delete failed') }
}

const openPayModal = (regId) => {
    selectedRegisterId.value = regId
    payModalVisible.value = true
}

onMounted(fetchHistory)
</script>