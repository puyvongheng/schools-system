<template>
    <a-card title="សកម្មភាពថ្មីៗ" :bordered="true" class="transaction-card">

        <template #extra>


            <a-button type="link" size="small" @click="$inertia.visit(route('admin.applicants.index'))">
                <span class="inline-flex items-center gap-2">
                    <span>View all</span>
                </span>
            </a-button>


        </template>

        <a-list item-layout="horizontal" :data-source="payments">

            <template #renderItem="{ item }">
                <a-list-item>
                    <a-list-item-meta>
                        <template #avatar>
                            
                            <a-avatar style="background-color: #F1F1F1; color: #1890ff">
                                <template #icon>$</template>
                            </a-avatar>
                        </template>

                        <template #title>
                            <span class="invoice-title">{{ item.invoice }}</span>
                        </template>

                        <template #description>
                            <span class="payment-method">{{ item.method }}</span>
                        </template>
                    </a-list-item-meta>

                    <div class="amount">
                        +${{ item.amount }}
                    </div>
                </a-list-item>
            </template>

            <div v-if="payments.length === 0" class="empty-state">
                <a-empty description="No recent payments" />
            </div>

        </a-list>
    </a-card>
</template>

<script setup>
    defineProps({
        payments: {
            type: Array,
            default: () => [],
        },
    })
</script>

<style scoped>
    .transaction-card :deep(.ant-card-head) {
        border-bottom: none;
        padding: 10px 10px 1px 20px;
    }

  
    :deep(.ant-list-item) {
        padding: 8px 0;
    }



    /* តម្រូវតម្លៃលុយ */
    .amount {
        font-weight: 600;
        color: #52c41a;

    }

    .empty-state {
        text-align: center;
        padding: 20px 0;
    }
</style>





