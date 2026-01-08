<template>
    <AuthenticatedLayout>
        <div class="address-container">
            <!-- Header Section -->
            <div class="page-header">
                <div>
                    <a-typography-title :level="2">
                        <environment-outlined /> Shipping Addresses
                    </a-typography-title>
                    <a-typography-text type="secondary">
                        Manage your delivery locations for a faster checkout experience.
                    </a-typography-text>
                </div>
                <a-button type="primary" size="large" @click="openAddModal">
                    <template #icon><plus-outlined /></template>
                    Add New Address
                </a-button>
            </div>

            <!-- Empty State -->
            <a-card v-if="addresses.length === 0" class="empty-card">
                <a-empty image="https://gw.alipayobjects.com/zos/antfincdn/ZHrcdLPrvN/empty.svg"
                    :image-style="{ height: '120px' }" description="No addresses found">
                    <a-button type="primary" @click="openAddModal">Create your first address</a-button>
                </a-empty>
            </a-card>

            <!-- Address Grid -->
            <a-row :gutter="[24, 24]" v-else>
                <a-col :xs="24" :sm="24" :md="12" :xl="8" v-for="address in addresses" :key="address.id">
                    <a-card hoverable class="address-card" :class="{ 'default-border': address.is_default }">
                        <!-- Card Title & Badge -->
                        <template #title>
                            <span class="address-name">{{ address.name }}</span>
                            <a-tag v-if="address.is_default" color="blue" style="margin-left: 8px;">
                                Default
                            </a-tag>
                        </template>

                        <!-- Action Buttons in Top Right -->
                        <template #extra>
                            <a-space>
                                <a-tooltip title="Edit">
                                    <a-button type="text" @click="editAddress(address)">
                                        <template #icon><edit-outlined /></template>
                                    </a-button>
                                </a-tooltip>
                                <a-popconfirm title="Delete this address?" @confirm="deleteAddress(address.id)">
                                    <a-button type="text" danger>
                                        <template #icon><delete-outlined /></template>
                                    </a-button>
                                </a-popconfirm>
                            </a-space>
                        </template>

                        <!-- Address Details -->
                        <div class="address-body">
                            <div class="detail-item">
                                <phone-outlined />
                                <a-typography-text>{{ address.phone }}</a-typography-text>
                            </div>
                            <div class="detail-item mt-2">
                                <environment-outlined />
                                <div>
                                    <a-typography-text block>{{ address.address_line1 }}</a-typography-text>
                                    <a-typography-text v-if="address.address_line2" block type="secondary">
                                        {{ address.address_line2 }}
                                    </a-typography-text>
                                    <a-typography-text block>
                                        {{ address.city }}, {{ address.state }} {{ address.postal_code }}
                                    </a-typography-text>
                                    <a-typography-text strong>{{ address.country }}</a-typography-text>
                                </div>
                            </div>
                        </div>

                        <!-- Card Footer Action -->
                        <template #actions v-if="!address.is_default">
                            <div @click="setDefault(address.id)" class="set-default-btn">
                                Set as Default
                            </div>
                        </template>
                    </a-card>
                </a-col>
            </a-row>

            <!-- Add/Edit Modal -->
            <a-modal v-model:open="modalOpen" :title="modalMode === 'add' ? 'Add New Address' : 'Update Address'"
                @ok="submitForm" :confirm-loading="saving" width="600px" ok-text="Save Address">
                <a-form layout="vertical" class="mt-4">
                    <a-row :gutter="16">
                        <a-col :span="12">
                            <a-form-item label="Full Name" required>
                                <a-input v-model:value="form.name" placeholder="John Doe" />
                            </a-form-item>
                        </a-col>
                        <a-col :span="12">
                            <a-form-item label="Phone Number" required>
                                <a-input v-model:value="form.phone" placeholder="+1..." />
                            </a-form-item>
                        </a-col>
                    </a-row>

                    <a-form-item label="Address Line 1" required>
                        <a-input v-model:value="form.address_line1" placeholder="Street name, P.O. box" />
                    </a-form-item>

                    <a-form-item label="Address Line 2 (Optional)">
                        <a-input v-model:value="form.address_line2" placeholder="Apartment, suite, unit, etc." />
                    </a-form-item>

                    <a-row :gutter="16">
                        <a-col :span="12">
                            <a-form-item label="City" required>
                                <a-input v-model:value="form.city" />
                            </a-form-item>
                        </a-col>
                        <a-col :span="12">
                            <a-form-item label="State / Province">
                                <a-input v-model:value="form.state" />
                            </a-form-item>
                        </a-col>
                    </a-row>

                    <a-row :gutter="16">
                        <a-col :span="12">
                            <a-form-item label="Postal Code">
                                <a-input v-model:value="form.postal_code" />
                            </a-form-item>
                        </a-col>
                        <a-col :span="12">
                            <a-form-item label="Country">
                                <a-input v-model:value="form.country" />
                            </a-form-item>
                        </a-col>
                    </a-row>

                    <a-form-item>
                        <a-checkbox v-model:checked="form.is_default">
                            Make this my default shipping address
                        </a-checkbox>
                    </a-form-item>
                </a-form>
            </a-modal>
        </div>
    </AuthenticatedLayout>
</template>
<style scoped>
    .address-container {
        padding: 24px;
        max-width: 1200px;
        margin: 0 auto;
    }

    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 32px;
    }

    .address-card {
        height: 100%;
        border-radius: 8px;
        transition: all 0.3s;
    }

    .address-card:hover {
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }

    .default-border {
        border-color: #1890ff;
    }

    .address-name {
        font-weight: 600;
        font-size: 16px;
    }

    .address-body {
        min-height: 110px;
    }

    .detail-item {
        display: flex;
        gap: 10px;
        align-items: flex-start;
    }

    .detail-item .anticon {
        margin-top: 4px;
        color: #8c8c8c;
    }

    .set-default-btn {
        color: #1890ff;
        cursor: pointer;
        font-weight: 500;
        transition: color 0.3s;
    }

    .set-default-btn:hover {
        color: #40a9ff;
    }

    .mt-2 {
        margin-top: 8px;
    }

    .mt-4 {
        margin-top: 16px;
    }

    .empty-card {
        text-align: center;
        padding: 60px 0;
        border-radius: 12px;
    }
</style>


<script setup>
    import {
        PlusOutlined,
        EditOutlined,
        DeleteOutlined,
        EnvironmentOutlined,
        PhoneOutlined
    } from '@ant-design/icons-vue';
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

    import { ref, reactive } from "vue";
    import axios from "axios";

    const addresses = ref([]);

    /* ========================
       LOAD ADDRESSES
    ======================== */
    const loadAddresses = () => {
        axios.get('/user/addresses').then(res => {
            if (res.data.success) {
                addresses.value = res.data.data;
            }
        });
    };

    loadAddresses();


    /* ========================
       FORM STATE
    ======================== */
    const modalOpen = ref(false);
    const modalMode = ref("add"); // add | edit
    const saving = ref(false);

    const form = reactive({
        id: null,
        name: "",
        phone: "",
        address_line1: "",
        address_line2: "",
        city: "",
        state: "",
        postal_code: "",
        country: "Cambodia",
        is_default: false
    });


    /* ========================
       OPEN ADD
    ======================== */
    const openAddModal = () => {
        modalMode.value = "add";
        Object.assign(form, {
            id: null,
            name: "",
            phone: "",
            address_line1: "",
            address_line2: "",
            city: "",
            state: "",
            postal_code: "",
            country: "Cambodia",
            is_default: false
        });
        modalOpen.value = true;
    };


    /* ========================
       EDIT ADDRESS
    ======================== */
    const editAddress = (address) => {
        modalMode.value = "edit";
        Object.assign(form, address);
        modalOpen.value = true;
    };


    /* ========================
       SUBMIT FORM
    ======================== */
    const submitForm = () => {
        saving.value = true;

        const payload = { ...form };

        if (modalMode.value === "add") {
            axios.post("/user/address", payload)
                .then(() => {
                    modalOpen.value = false;
                    loadAddresses();
                })
                .finally(() => saving.value = false);
        }

        if (modalMode.value === "edit") {
            axios.put(`/user/address/${form.id}`, payload)
                .then(() => {
                    modalOpen.value = false;
                    loadAddresses();
                })
                .finally(() => saving.value = false);
        }
    };


    /* ========================
       DELETE ADDRESS
    ======================== */
    const deleteAddress = (id) => {
        axios.delete(`/user/address/${id}`).then(() => {
            loadAddresses();
        });
    };


    /* ========================
       SET DEFAULT
    ======================== */
    const setDefault = (id) => {
        axios.post(`/user/address/${id}/default`).then(() => {
            loadAddresses();
        });
    };
</script>

