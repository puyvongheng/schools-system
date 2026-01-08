<template>
    <AuthenticatedLayout title="Notifications">

        <div class="p-6">

            <h2 class="text-xl font-bold mb-4">📨 All Notifications</h2>

            <!-- FILTERS -->
            <a-card class="mb-4">

                <a-row :gutter="16">

                    <a-col :span="6">
                        <a-input v-model:value="filters.search" placeholder="Search..." allow-clear @change="filter" />
                    </a-col>

                    <a-col :span="6">
                        <a-select v-model:value="filters.category" allow-clear placeholder="Category" @change="filter">
                            <a-select-option value="student_registration">Student Registration</a-select-option>
                            <a-select-option value="payment">Payment</a-select-option>
                            <a-select-option value="system">System</a-select-option>
                        </a-select>
                    </a-col>

                    <a-col :span="6">
                        <a-select v-model:value="filters.tag" allow-clear placeholder="Tag" @change="filter">
                            <a-select-option value="student">Student</a-select-option>
                            <a-select-option value="admin">Admin</a-select-option>
                            <a-select-option value="urgent">Urgent</a-select-option>
                        </a-select>
                    </a-col>

                    <a-col :span="6">
                        <a-select v-model:value="filters.priority" allow-clear placeholder="Priority" @change="filter">
                            <a-select-option value="1">Normal</a-select-option>
                            <a-select-option value="2">High</a-select-option>
                        </a-select>
                    </a-col>

                    <a-col :span="6" class="mt-2">
                        <a-date-picker v-model:value="filters.expires_before" @change="filter"
                            placeholder="Expires Before" />
                    </a-col>

                    <a-col :span="6" class="mt-2">
                        <a-select v-model:value="filters.status" allow-clear placeholder="Read Status" @change="filter">
                            <a-select-option value="unread">Unread</a-select-option>
                            <a-select-option value="read">Read</a-select-option>
                        </a-select>
                    </a-col>

                </a-row>

            </a-card>

            <!-- LIST -->
            <a-list :data-source="items.data" item-layout="horizontal">

                <template #renderItem="{ item }">

                    <a-list-item class="notif-item" >
                        <a-list-item-meta>

                            <template #avatar>
                                <a-avatar :src="item.notification.avatar" />
                            </template>

                            <template #title>

                                <b>{{ item.notification.title }}</b>
                                <a-badge  v-if="!item.is_read" count="1" status="processing"   />

                                
                            </template>

                            <template #description>
                                <div v-html="item.notification.message" />
                                <!-- <small class="text-gray-500">{{ item.created_at }}</small> -->

                                           {{ timeAgo(item.created_at) }}

                            </template>

                        </a-list-item-meta>

                        <template #actions>
                            <a @click="openDetail(item.id)">View</a>
                            <a @click="deleteItem(item.id)" class="text-red-500">Delete</a>
                        </template>
                    </a-list-item>

                </template>

            </a-list>

            <!-- PAGINATION -->
            <a-pagination :total="items.total" :pageSize="items.per_page" :current="items.current_page"
                @change="pageChange" />

        </div>



        <a-modal v-model:open="detailModal" width="500px" :footer="null">
            <template #title>
                <span class="text-lg font-bold">
                    {{ selectedItem?.payload.title }}
                </span>
            </template>

            <div class="p-2">

                <p class="text-gray-500">{{ selectedItem?.payload.subtitle }}</p>

                <a-divider />

                <!-- Full message -->
                <div class="text-base leading-relaxed mb-4" v-html="selectedItem?.payload.message"></div>

                <!-- TAGS -->
                <div v-if="selectedItem?.payload.tags?.length">
                    <a-tag v-for="tag in selectedItem.payload.tags" :key="tag" color="purple">
                        #{{ tag }}
                    </a-tag>
                </div>

                <!-- META -->
                <div class="mt-3" v-if="selectedItem?.payload.meta">
                    <a-tag v-for="(v, k) in selectedItem.payload.meta" :key="k" color="blue">
                        {{ k }}: {{ v }}
                    </a-tag>
                </div>

                <a-divider />

                <div class="text-sm text-gray-500">
                    📅 {{ selectedItem?.time }}
                </div>

                <a-divider />

                <a-space>
                    <a-button type="primary" v-if="selectedItem?.payload.url" @click="go(selectedItem.payload.url)">
                        Open Link
                    </a-button>

                    <a-button danger @click="deleteItem(selectedItem.id)">
                        Delete
                    </a-button>
                </a-space>

            </div>
        </a-modal>


    </AuthenticatedLayout>
</template>

<script setup>
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

    import { router } from "@inertiajs/vue3";
    import { reactive , ref} from "vue";
    import { message } from "ant-design-vue";

    const props = defineProps({
        items: Object,
        filters: Object
    });

    const filters = reactive({ ...props.filters });

    const filter = () => {
        router.get("/notifications", filters, { preserveScroll: true });
    };

    const pageChange = (page) => {
        router.get("/notifications", { ...filters, page }, { preserveScroll: true });
    };

    // const openDetail = (id) => {
    //     router.get(`/notifications/${id}`);
    // };

    const timeAgo = (date) => {
        const seconds = Math.floor((new Date() - new Date(date)) / 1000);

        if (seconds < 60) return "មុននេះបន្តិច";
        const minutes = Math.floor(seconds / 60);
        if (minutes < 60) return `${minutes} នាទីមុន`;
        const hours = Math.floor(minutes / 60);
        if (hours < 24) return `${hours} ម៉ោងមុន`;
        const days = Math.floor(hours / 24);
        if (days === 1) return "ម្សិលមិញ";
        return `${days} ថ្ងៃមុន`;
    };



    const detailModal = ref(false);
    const selectedItem = ref(null);

    const openDetail = async (id) => {
        try {
            const res = await fetch(`/notifications/${id}`);
            if (!res.ok) throw new Error("Failed to load");

            const data = await res.json();
            selectedItem.value = data;
            detailModal.value = true;

        } catch (e) {
            console.error(e);
            message.error("❌ មិនអាចបើកព័ត៌មានបាន!");
        }
    };


    const deleteItem = (id) => {
        router.delete(`/api/notifications/${id}`, {
            onSuccess: () => message.success("Deleted"),
        });
    };
</script>

<style scoped>
 
</style>
