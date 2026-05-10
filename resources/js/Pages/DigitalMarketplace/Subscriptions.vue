<template>
    <AuthenticatedLayout header-title="Subscriptions">
        <PageHeader title="💎 Active Subscriptions" @back="$inertia.visit(route('digital-marketplace.index'))">
            <template #subTitle>Manage your recurring plans and premium access.</template>
        </PageHeader>

        <div class="p-4 p-md-5">
            <a-row :gutter="[24, 24]" v-if="subscriptions.length > 0">
                <a-col v-for="sub in subscriptions" :key="sub.id" :xs="24" :md="12" :xl="8">
                    <a-card class="border-0 shadow-sm rounded-4 overflow-hidden subscription-card">
                        <div class="d-flex justify-content-between align-items-start mb-4">
                            <a-tag :color="sub.status === 'active' ? 'success' : 'error'" class="border-0 rounded-pill px-3 fw-bold uppercase" style="font-size: 10px;">
                                {{ sub.status }}
                            </a-tag>
                            <a-typography-title :level="4" class="m-0 fw-black text-uppercase">{{ sub.plan_name }}</a-typography-title>
                        </div>

                        <div class="mb-4">
                            <a-typography-text strong class="text-primary display-6">${{ sub.price }}</a-typography-text>
                            <a-typography-text type="secondary" class="ms-2">/ month</a-typography-text>
                        </div>

                        <a-card class="bg-light border-0 rounded-3 mb-4" :body-style="{ padding: '16px' }">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <a-typography-text type="secondary" class="uppercase small fw-bold">Started</a-typography-text>
                                <a-typography-text strong>{{ sub.start_date }}</a-typography-text>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <a-typography-text type="secondary" class="uppercase small fw-bold">Expires</a-typography-text>
                                <a-typography-text strong>{{ sub.end_date }}</a-typography-text>
                            </div>
                        </a-card>

                        <a-space class="w-100" size="middle">
                            <a-button type="primary" block size="large" class="rounded-pill fw-bold" style="flex: 2;">Manage Plan</a-button>
                            <a-button danger block size="large" class="rounded-pill fw-bold" ghost style="flex: 1;">Cancel</a-button>
                        </a-space>
                    </a-card>
                </a-col>
            </a-row>

            <div v-else class="text-center py-5">
                <a-card class="border-0 shadow-sm rounded-5 p-5 max-w-2xl mx-auto border-dashed">
                    <div class="display-1 mb-4">💎</div>
                    <a-typography-title :level="3" class="fw-black">No Active Subscriptions</a-typography-title>
                    <a-typography-paragraph type="secondary" class="fs-5 mb-5">
                        Upgrade to a PRO plan to unlock premium features and exclusive content.
                    </a-typography-paragraph>
                    <Link :href="route('digital-marketplace.index')">
                        <a-button type="primary" size="large" class="rounded-pill px-5 shadow-primary fw-bold" style="height: 56px;">
                            UPGRADE NOW
                        </a-button>
                    </Link>
                </a-card>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';

const props = defineProps({
    subscriptions: Array
});
</script>

<style scoped>
.fw-black { font-weight: 900; }
.uppercase { text-transform: uppercase; }

.subscription-card {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}
.subscription-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 20px 40px rgba(0,0,0,0.08) !important;
}

.shadow-primary {
    box-shadow: 0 10px 25px -10px rgba(var(--ant-color-primary-rgb), 0.6) !important;
}

.border-dashed {
    border: 2px dashed var(--ant-color-border-secondary) !important;
}
</style>






