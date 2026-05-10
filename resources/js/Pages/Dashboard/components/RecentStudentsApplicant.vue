

<template>
    <a-card title="សកម្មភាពបេក្ខជនថ្មីៗ" :bordered="true" class="recent-card">
       <template #extra>

         
     <a-button type="link" size="small" @click="$inertia.visit(route('admin.applicants.index'))"
                >
                  View all
                
            </a-button>


        </template>


        <a-list item-layout="horizontal" :data-source="applicants">

            <template #renderItem="{ item }">
                <a-list-item>
                    <a-list-item-meta>
                        <template #avatar>
                            <a-avatar style="background-color: #f0f5ff; color: #2f54eb">
                                {{ item.name_en ? item.name_en.charAt(0).toUpperCase() : 'U' }}
                            </a-avatar>
                        </template>

                        <template #title>
                            <span class="applicant-name">{{ item.name_en || 'Unknown' }}</span>
                            <span v-if="item.name_kh" class="applicant-name-kh">
                                ({{ item.name_kh }})
                            </span>
                        </template>

                        <template #description>
                            <span class="info-text">
                                {{ item.major || 'N/A' }}
                                <span v-if="item.degree"> · {{ item.degree }}</span>
                                <span class="date-text"> · {{ item.date }}</span>
                            </span>
                        </template>
                    </a-list-item-meta>

                    <div class="status-col">
                        <a-tag :color="statusColor(item.status)" class="status-tag">
                            {{ item.status }}
                        </a-tag>
                    </div>
                </a-list-item>
            </template>

            <div v-if="!applicants.length" class="empty-wrapper">
                <a-empty description="មិនមានបេក្ខជនថ្មីៗទេ" />
            </div>

        </a-list>
    </a-card>
</template>

<script setup>

    import {
        RightOutlined,
        FullscreenOutlined
    
    } from '@ant-design/icons-vue'
    defineProps({
        applicants: {
            type: Array,
            required: true,
            default: () => [],
        },
    })

    const statusColor = (status) => {
        const map = {
            verified: 'success',
            pending: 'processing', // ពណ៌ខៀវ (Processing) សមជាង Warning សម្រាប់ Pending
            rejected: 'error',
            review: 'warning',
        }
        return map[status] || 'default'
    }
</script>

<style scoped>

  
  

 :deep(.ant-card-head) {
        border-bottom: none;
        padding: 10px 20px 1px 20px;
    }


    :deep(.ant-list-item) {
        padding: 8px 0;
    }


    /* Status Alignment */
    .status-tag {
        text-transform: capitalize;
        margin: 0;
    }

    /* Empty State */
    .empty-wrapper {
        padding: 32px 0;
        text-align: center;
    }
</style>





