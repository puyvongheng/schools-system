<template>
    <AuthenticatedLayout :showBottomNav="true">
        <div class="page-container bg-light">
            <!-- Mobile-Style Top Header -->
            <div class="mobile-header sticky-top">
                <a-flex align="center" gap="small" class="px-3 py-2 bg-white border-bottom">
                    <a-button type="text" shape="circle" @click="$inertia.visit('/product')">
                        <template #icon><LeftOutlined style="font-size: 20px;" /></template>
                    </a-button>
                    <div class="header-title flex-1 text-center fw-bold" style="font-size: 18px;">
                        {{ t('shipping_addresses_label') }}
                    </div>
                    <a-button type="primary" danger shape="round" size="small" @click="openAddModal">
                        <template #icon><PlusOutlined /></template>
                        {{ t('add_label') }}
                    </a-button>
                </a-flex>
            </div>

            <div class="address-body px-3 py-3">
                <!-- Empty State -->
                <div v-if="addresses.length === 0" class="py-10 text-center bg-white rounded-3 shadow-sm">
                    <a-empty :description="t('no_addresses_found')">
                        <a-button type="primary" danger shape="round" @click="openAddModal">{{ t('create_first_address') }}</a-button>
                    </a-empty>
                </div>

                <!-- Address List -->
                <div v-else class="address-list">
                    <div 
                        v-for="address in addresses" 
                        :key="address.id"
                        class="address-card mb-3 bg-white rounded-3 p-3 shadow-sm border-start"
                        :style="{ borderLeft: address.is_default ? '4px solid #ff4d4f' : '4px solid transparent' }"
                    >
                        <div class="d-flex justify-content-between align-items-start border-bottom pb-2 mb-2">
                            <div class="d-flex align-items-center gap-2">
                                <span class="fw-bold fs-6">{{ address.name }}</span>
                                <a-tag v-if="address.is_default" color="error" class="rounded-pill" style="font-size: 10px;">{{ t('default_label') }}</a-tag>
                            </div>
                            <a-space>
                                <a-button type="text" size="small" @click="editAddress(address)">
                                    <template #icon><EditOutlined /></template>
                                </a-button>
                                <a-popconfirm :title="t('msg_confirm_delete')" @confirm="deleteAddress(address.id)">
                                    <a-button type="text" danger size="small">
                                        <template #icon><DeleteOutlined /></template>
                                    </a-button>
                                </a-popconfirm>
                            </a-space>
                        </div>

                        <div class="address-details" style="font-size: 13px;">
                            <div class="d-flex align-items-center gap-2 text-secondary mb-1">
                                <PhoneOutlined style="font-size: 12px;" />
                                <span>{{ address.phone }}</span>
                            </div>
                            <div class="d-flex align-items-start gap-2 text-secondary">
                                <EnvironmentOutlined style="font-size: 12px; margin-top: 3px;" />
                                <div>
                                    <div>{{ address.address_line1 }}</div>
                                    <div v-if="address.address_line2">{{ address.address_line2 }}</div>
                                    <div>{{ address.city }}, {{ address.state }}</div>
                                    <div class="fw-medium text-dark">{{ address.country }}</div>
                                </div>
                            </div>
                        </div>

                        <div v-if="!address.is_default" class="mt-3 text-end">
                            <a-button type="link" danger size="small" class="p-0" @click="setDefault(address.id)">
                                {{ t('set_as_default') }}
                            </a-button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Add/Edit Modal -->
            <a-modal 
                v-model:open="modalOpen" 
                :title="modalMode === 'add' ? t('new_address_title') : t('edit_address_title')"
                @ok="submitForm" 
                :confirm-loading="saving" 
                centered
                :ok-text="t('save_label')"
            >
                <a-form layout="vertical" class="mt-3">
                    <a-row :gutter="12">
                        <a-col :span="12">
                            <a-form-item :label="t('full_name_label')">
                                <a-input v-model:value="form.name" :placeholder="t('full_name_label')" />
                            </a-form-item>
                        </a-col>
                        <a-col :span="12">
                            <a-form-item :label="t('phone_label')">
                                <a-input v-model:value="form.phone" :placeholder="t('phone_label')" />
                            </a-form-item>
                        </a-col>
                    </a-row>

                    <a-form-item :label="t('address_label')">
                        <a-input v-model:value="form.address_line1" :placeholder="t('house_street_placeholder')" class="mb-2" />
                        <a-input v-model:value="form.address_line2" :placeholder="t('building_floor_placeholder')" />
                    </a-form-item>

                    <a-row :gutter="12">
                        <a-col :span="12">
                            <a-form-item :label="t('city_label')">
                                <a-input v-model:value="form.city" />
                            </a-form-item>
                        </a-col>
                        <a-col :span="12">
                            <a-form-item :label="t('state_label')">
                                <a-input v-model:value="form.state" />
                            </a-form-item>
                        </a-col>
                    </a-row>

                    <a-form-item>
                        <a-checkbox v-model:checked="form.is_default">{{ t('set_as_default') }}</a-checkbox>
                    </a-form-item>
                </a-form>
            </a-modal>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
    import {
        PlusOutlined, EditOutlined, DeleteOutlined,
        EnvironmentOutlined, PhoneOutlined, LeftOutlined
    } from '@ant-design/icons-vue';
    import AuthenticatedLayout from '@/Pages/Ecommerce/layout/Index.vue';
    import { ref, reactive, onMounted } from "vue";
    import { useI18n } from 'vue-i18n';
    import axios from "axios";

    const { t } = useI18n();

    const addresses = ref([]);
    const loading = ref(true);

    const loadAddresses = async () => {
        loading.value = true;
        try {
            const res = await axios.get('/user/addresses');
            if (res.data.success) {
                addresses.value = res.data.data;
            }
        } finally {
            loading.value = false;
        }
    };

    onMounted(loadAddresses);

    const modalOpen = ref(false);
    const modalMode = ref("add");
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

    const openAddModal = () => {
        modalMode.value = "add";
        Object.assign(form, {
            id: null, name: "", phone: "", address_line1: "",
            address_line2: "", city: "", state: "", postal_code: "",
            country: "Cambodia", is_default: false
        });
        modalOpen.value = true;
    };

    const editAddress = (address) => {
        modalMode.value = "edit";
        Object.assign(form, address);
        modalOpen.value = true;
    };

    const submitForm = () => {
        saving.value = true;
        const method = modalMode.value === "add" ? "post" : "put";
        const url = modalMode.value === "add" ? "/user/address" : `/user/address/${form.id}`;
        
        axios[method](url, form)
            .then(() => {
                modalOpen.value = false;
                loadAddresses();
            })
            .finally(() => saving.value = false);
    };

    const deleteAddress = (id) => {
        axios.delete(`/user/address/${id}`).then(loadAddresses);
    };

    const setDefault = (id) => {
        axios.post(`/user/address/${id}/default`).then(loadAddresses);
    };
</script>

<style scoped>
    .page-container {
        max-width: 800px;
        margin: 0 auto;
        min-height: 100vh;
        position: relative;
    }

    .sticky-top {
        position: sticky;
        top: 0;
        z-index: 1001;
    }

    .mobile-header {
        box-shadow: 0 2px 8px rgba(0,0,0,0.02);
    }

    .address-card {
        transition: all 0.2s;
        border-left-width: 4px !important;
    }

    @media (max-width: 768px) {
        .page-container {
            max-width: 100%;
        }
    }
</style>

