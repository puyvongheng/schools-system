<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import showMyWallet from './showMyWallet.vue';
import { Head, Link } from '@inertiajs/vue3';
import { 
    WalletOutlined, 
    ArrowLeftOutlined,
    HistoryOutlined,
    SwapOutlined
} from '@ant-design/icons-vue';
import { useI18n } from 'vue-i18n';
import { theme } from 'ant-design-vue';

const { t } = useI18n();
const { useToken } = theme;
const { token } = useToken();

const props = defineProps({
    wallet: Object
});
</script>

<template>
    <AuthenticatedLayout :headerTitle="t('wallet') || 'កាបូបលុយ'">
        <PageHeader 
            :title="t('wallet') || 'កាបូបលុយ'" 
            :sub-title="t('wallet_subtitle') || 'Manage your balance and top-up transactions'"
        >
            <template #extra>
                <Link href="/profile">
                    <a-button shape="round">
                        <template #icon><ArrowLeftOutlined /></template>
                        {{ t('back_to_profile') || 'Back to Profile' }}
                    </a-button>
                </Link>
            </template>
        </PageHeader>
        
        <Head :title="t('wallet') || 'Wallet'" />

        <div class="wallet-page-container">
            <a-row :gutter="[24, 24]">
                <!-- 💰 Main Balance Card -->
                <a-col :xs="24" :lg="16">
                    <a-card :bordered="false" class="balance-wrapper-card shadow-premium">
                        <showMyWallet />
                        
                        <a-divider />
                        
                        <div class="quick-stats flex gap-8">
                            <div class="stat">
                                <span class="text-xs text-gray-400 block uppercase font-bold">{{ t('total_topups') || 'Total Top-ups' }}</span>
                                <span class="text-xl font-bold">$0.00</span>
                            </div>
                            <div class="stat">
                                <span class="text-xs text-gray-400 block uppercase font-bold">{{ t('pending_topups') || 'Pending' }}</span>
                                <span class="text-xl font-bold text-orange-500">0</span>
                            </div>
                        </div>
                    </a-card>
                </a-col>

                <!-- 📜 Quick Actions / Recent Activity Placeholder -->
                <a-col :xs="24" :lg="8">
                    <a-card :bordered="false" class="shadow-premium h-full" :title="t('quick_actions') || 'Quick Actions'">
                        <a-space direction="vertical" class="w-full">
                            <a-button block size="large" type="dashed" class="action-btn">
                                <template #icon><HistoryOutlined /></template>
                                {{ t('transaction_history') || 'Transaction History' }}
                            </a-button>
                            <a-button block size="large" type="dashed" class="action-btn">
                                <template #icon><SwapOutlined /></template>
                                {{ t('transfer_funds') || 'Transfer Funds' }}
                            </a-button>
                        </a-space>
                        
                        <div class="mt-8 border-t pt-4">
                            <p class="text-xs text-gray-400 leading-relaxed">
                                {{ t('wallet_help_text') || 'Use your wallet balance to pay for courses, services, and physical products within the campus.' }}
                            </p>
                        </div>
                    </a-card>
                </a-col>
            </a-row>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.wallet-page-container {
    padding: 12px;
    max-width: 1400px;
    margin: 0 auto;
}

.balance-wrapper-card {
    border-radius: 24px;
    background: v-bind('token.colorBgContainer');
}

.shadow-premium {
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04);
}

.action-btn {
    display: flex;
    align-items: center;
    justify-content: flex-start;
    height: 56px;
    border-radius: 12px;
}

@media (max-width: 768px) {
    .wallet-page-container {
        padding: 8px;
    }
}
</style>






