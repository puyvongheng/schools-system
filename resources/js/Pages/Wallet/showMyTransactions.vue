<template>
   <br>

    <a-spin :spinning="loading" size="large">

        <div v-if="transactions.length === 0 && !loading"
            class="text-center text-gray-500 mt-20 p-8 bg-gray-50 rounded-2xl">
            <p class="text-xl font-medium">{{ $t('no_transactions_found') }}</p>
            <p class="text-sm mt-2">{{ $t('first_payment_check') }}</p>
        </div>
        <a-row :gutter="[0, 12]">
            <a-col :span="24" v-for="tx in transactions" :key="tx.id">
               <a-card>

                  <a-row align="middle" justify="space-between">

                        <!-- LEFT SIDE (Avatar + Method + Status) -->
                        <a-col :xs="24" :sm="16" :md="16" :lg="16">
                            <a-row align="middle" :gutter="[12, 12]">

                                <!-- Avatar -->
                                <a-col :xs="4" :sm="4" :md="4" :lg="3">
                                    <a-avatar :src="getPaymentIconSource(tx.payment_method?.icon)"
                                        :alt="tx.payment_method?.name" :size="48"
>
                                        <template #icon>
                                            <i class="fas fa-money-check-alt"></i>
                                        </template>
                                    </a-avatar>
                                </a-col>

                                <!-- Text content -->
                                <a-col :xs="20" :sm="20" :md="20" :lg="21">
                                   <a-typography-title :level="4">
                                        {{ tx.payment_method?.name || $t('service_payment') }}
                                   </a-typography-title>

                                    <a-typography-text type="secondary">
                                    </a-typography-text>

                                    <a-row align="middle" class="text-xs md:text-sm mt-1">
                                        <span :class="[
                                            'w-2 h-2 rounded-full mr-2',
                                            `bg-${getStatusColor(tx.status)}-500`
                                        ]"></span>

                                        <span class="text-gray-500 font-medium capitalize">
                                            {{ tx.status }}
                                        </span>

                                        <span class="text-gray-400 mx-2">·</span>

                                        <span class="text-gray-400 text-xs">
                                            {{ formatRelativeTime(tx.created_at) }}
                                        </span>
                                    </a-row>
                                </a-col>

                            </a-row>
                        </a-col>

                        <!-- RIGHT SIDE (Amount + Reference) -->
                        <a-col :xs="24" :sm="8" :md="8" :lg="8" class="text-right">
                            <p class="text-xl md:text-2xl font-extrabold"
                                :class="tx.type === 'credit' ? 'text-green-600' : 'text-gray-900'">
                                {{ tx.type === 'credit' ? '+' : '-' }}
                                {{ Number(tx.amount).toFixed(2) }}
                                <span class="text-lg font-semibold">$</span>
                            </p>

                             <p class="text-gray-400 text-xs mt-1">
                                {{ $t('reference') }}: <span class="font-mono">{{ tx.reference.slice(0, 25) }}...</span>
                             </p>
                        </a-col>

                    </a-row>


                </a-card>
            </a-col>
        </a-row>

        <div class="mt-10 flex justify-center">
            <a-pagination v-model:current="pagination.current" :total="pagination.total" :pageSize="pagination.pageSize"
                show-less-items size="large" @change="handlePageChange" />
        </div>

    </a-spin>

</template>

<script setup>
    import { ref, onMounted } from "vue";
    import { useI18n } from "vue-i18n";
    const { t } = useI18n();
    import axios from "axios";

    // NOTE: You would typically use a library like 'date-fns' or 'moment' for robust date formatting. 
    // This is a simplified function for the demo.
    function formatRelativeTime(dateString) {
        if (!dateString) return 'N/A';
        const date = new Date(dateString);
        const now = new Date();
        const diffInSeconds = Math.floor((now - date) / 1000);

        if (diffInSeconds < 60) return t('time_just_now');
        const diffInMinutes = Math.floor(diffInSeconds / 60);
        if (diffInMinutes < 60) return t('n_min_ago', { n: diffInMinutes });
        const diffInHours = Math.floor(diffInMinutes / 60);
        if (diffInHours < 24) return t('n_hour_ago', { n: diffInHours });
        const diffInDays = Math.floor(diffInHours / 24);
        if (diffInDays < 7) return t('n_day_ago', { n: diffInDays });

        // Fallback to MM/DD/YYYY
        return date.toLocaleDateString();
    }

    const loading = ref(false);
    const transactions = ref([]);

    const pagination = ref({
        current: 1,
        total: 0,
        pageSize: 3,
    });

    // --- ICON & STYLE UTILITIES ---

    const getPaymentIconSource = (icon) => {
        if (!icon) return 'data:image/svg+xml;base64,...'; // Default SVG/Base64 placeholder

        // Check if the icon is a full URL (STARTS WITH HTTP/HTTPS)
        if (icon.startsWith('http')) {
            return icon;
        }

        // Otherwise, assume it's a local file path
        return `/images/payment/${icon}`;
    };

    const getStatusColor = (status) => {
        const colorMap = {
            completed: 'green',
            pending: 'yellow',
            failed: 'red',
            cancelled: 'red',
            refunded: 'blue'
        };
        return colorMap[status] || 'gray';
    };

    // --- API FETCH LOGIC ---

    async function fetchTransactions(page = 1) {
        loading.value = true;
        transactions.value = [];

        try {
            const { data } = await axios.get("/wallet/transactions", {
                params: { page, per_page: pagination.value.pageSize }
            });

            transactions.value = data.data;
            pagination.value.total = data.total;
            pagination.value.current = data.current_page;

        } catch (error) {
            console.error("Failed to load transactions:", error);
        }

        loading.value = false;
    }

    function handlePageChange(page) {
        fetchTransactions(page);
    }

    onMounted(() => {
        fetchTransactions();
    });
</script>







