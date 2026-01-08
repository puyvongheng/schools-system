<template>
    <div class="employee-manager">
        <a-card title="👥 បញ្ជីបុគ្គលិក (Shop Employees)" bordered>
            <!-- ✅ Invite New Employee -->
            <div class="invite-section">
                <a-form layout="inline" @submit.prevent="inviteEmployee">
                    <a-form-item>
                        <a-input v-model:value="inviteForm.email" placeholder="អ៊ីមែលអ្នកប្រើ (ឧ. user@gmail.com)"
                            style="width: 280px" />
                    </a-form-item>

                    <a-form-item>
                        <a-select v-model:value="inviteForm.role" placeholder="ជ្រើសតួនាទី" style="width: 150px">
                            <a-select-option value="manager">👑 Manager</a-select-option>
                            <a-select-option value="editor">✏️ Editor</a-select-option>
                            <a-select-option value="staff">👷‍♂️ Staff</a-select-option>
                        </a-select>
                    </a-form-item>

                    <a-form-item>
                        <a-button type="primary" :loading="loadingInvite" html-type="submit" icon="<SendOutlined />">
                            អញ្ជើញ
                        </a-button>
                    </a-form-item>
                </a-form>
            </div>

            <a-divider />

            <!-- 🧾 Employee Table -->
            <a-table :columns="columns" :data-source="employees" row-key="id" bordered size="small"
                :loading="loadingList">
                <template #bodyCell="{ column, record }">
                    <template v-if="column.key === 'status'">
                        <a-tag v-if="record.invite_status === 'pending'" color="orange">កំពុងរង់ចាំ</a-tag>

                        <a-tag v-else-if="record.invite_status === 'accepted'" color="green">បានទទួល</a-tag>

                        <a-tag v-else color="red">បានបដិសេធ</a-tag>
                    </template>

                    <template v-if="column.key === 'actions'">
                        <a-space>
                            <a-button v-if="record.invite_status === 'pending'" size="small" type="dashed"
                                @click="cancelInvite(record.id)">
                                បោះបង់
                            </a-button>

                            <a-popconfirm title="លុបបុគ្គលិកនេះ?" ok-text="លុប" cancel-text="បោះបង់"
                                @confirm="removeEmployee(record.id)">
                                <a-button size="small" danger>លុប</a-button>
                            </a-popconfirm>
                        </a-space>
                    </template>
                </template>
            </a-table>
        </a-card>
    </div>
</template>

<script setup>
    import { ref, onMounted } from "vue";
    import { message } from "ant-design-vue";
    import { SendOutlined } from "@ant-design/icons-vue";
    import axios from "axios";

    const employees = ref([]);
    const loadingList = ref(false);
    const loadingInvite = ref(false);

    const inviteForm = ref({
        email: "",
        role: "",
    });

    const columns = [
        { title: "👤 អ្នកប្រើ", dataIndex: "user_name", key: "user_name" },
        { title: "📧 អ៊ីមែល", dataIndex: "user_email", key: "user_email" },
        { title: "🎭 តួនាទី", dataIndex: "role", key: "role" },
        { title: "📌 ស្ថានភាព", key: "status" },
        { title: "⚙️ សកម្មភាព", key: "actions" },
    ];

    // 🧩 Fetch Employees
    const fetchEmployees = async () => {
        loadingList.value = true;
        try {
            const res = await axios.get("/employees");
            employees.value = res.data.employees || [];
        } catch (e) {
            message.error("មិនអាចទាញបុគ្គលិកបានទេ");
        } finally {
            loadingList.value = false;
        }
    };

    // 📩 Invite Employee
    const inviteEmployee = async () => {
        if (!inviteForm.value.email || !inviteForm.value.role) {
            return message.warning("សូមបញ្ចូលអ៊ីមែល និងជ្រើសតួនាទី");
        }

        loadingInvite.value = true;
        try {
            const res = await axios.post("/employees/invite", inviteForm.value);
            message.success(res.data.message || "បានអញ្ជើញជោគជ័យ!");
            inviteForm.value.email = "";
            inviteForm.value.role = "";
            await fetchEmployees();
        } catch (e) {
            message.error(e.response?.data?.error || "បរាជ័យក្នុងការផ្ញើអញ្ជើញ!");
        } finally {
            loadingInvite.value = false;
        }
    };

    // ❌ Cancel invite (optional)
    const cancelInvite = async (id) => {
        try {
            await axios.delete(`/employees/${id}/cancel`);
            message.info("បានបោះបង់ការអញ្ជើញ");
            await fetchEmployees();
        } catch {
            message.error("បោះបង់បរាជ័យ");
        }
    };

    // 🗑 Remove Employee
    const removeEmployee = async (id) => {
        try {
            await axios.delete(`/employees/${id}`);
            message.success("បានលុបជោគជ័យ");
            await fetchEmployees();
        } catch {
            message.error("លុបបរាជ័យ");
        }
    };

    onMounted(fetchEmployees);
</script>

<style scoped>
    .employee-manager {
        padding: 16px;
    }

    .invite-section {
        margin-bottom: 12px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    a-table {
        margin-top: 16px;
    }
</style>
