<template>
    <a-spin :spinning="loading" size="large">
        <div v-if="userInfo">
            <a-row :gutter="[16, 16]">


                <!-- 📋 Details -->
                <a-col :xs="24">
                    <a-descriptions column="1" title="ព័ត៌មានលម្អិត">
                        <!-- <a-descriptions-item label="ឈ្មោះ">{{ userInfo.full_name || '—' }}</a-descriptions-item> -->
                        <a-descriptions-item label="first_name">{{ userInfo.first_name || '—' }}</a-descriptions-item>
                        <a-descriptions-item label="last_name">{{ userInfo.last_name || '—' }}</a-descriptions-item>

                        <a-descriptions-item label="latin_first_name">{{ userInfo.latin_first_name || '—'
                            }}</a-descriptions-item>
                        <a-descriptions-item label="latin_last_name">{{ userInfo.latin_last_name || '—' }}</a-descriptions-item>



                        <a-descriptions-item label="អ៊ីមែល">{{ userInfo.email || '—' }}</a-descriptions-item>
                        <a-descriptions-item label="ភេទ">{{ genderText }}</a-descriptions-item>
                        <a-descriptions-item label="ថ្ងៃខែឆ្នាំកំណើត">{{ userInfo.dob || '—' }}</a-descriptions-item>

                        <a-descriptions-item label="ទីកន្លែងកំណើត">
                            {{ userInfo.birth_address?.name || '—' }}
                        </a-descriptions-item>

                        <a-descriptions-item label="អាសយដ្ឋានបច្ចុប្បន្ន">
                            {{ userInfo.current_address?.name || '—' }}
                        </a-descriptions-item>

                        <a-descriptions-item label="ស្ថានភាពសិស្ស">
                            <a-tag :color="userInfo.student ? 'green' : 'default'">
                                {{ userInfo.student ? 'សិស្ស' : '—' }}
                            </a-tag>
                        </a-descriptions-item>
                        <a-descriptions-item label="ស្ថានភាពគ្រូ">
                            <a-tag :color="userInfo.teacher ? 'blue' : 'default'">
                                {{ userInfo.teacher ? 'គ្រូបង្រៀន' : '—' }}
                            </a-tag>
                        </a-descriptions-item>
                    </a-descriptions>
                </a-col>
            </a-row>




            <!-- 📚 If student -->
            <div v-if="userInfo.student" class="mt-6">
                <h3 class="text-lg font-semibold mb-2">ព័ត៌មានសិស្ស</h3>
                <a-descriptions :column="2">
                    <a-descriptions-item label="school">{{ userInfo.student.school || '—' }}</a-descriptions-item>

                </a-descriptions>
            </div>

            <!-- 📚 If teacher -->
            <div v-if="userInfo.teacher" class="mt-6">
                <h3 class="text-lg font-semibold mb-2">ព័ត៌មានគ្រូបង្រៀន</h3>
                <a-descriptions bordered :column="2">
                    <a-descriptions-item label="school">{{ userInfo.teacher.school || '—' }}</a-descriptions-item>
                </a-descriptions>
            </div>

        </div>
        <template v-else>
            <a-empty description="មិនមានព័ត៌មានសម្រាប់បង្ហាញ" />
        </template>
    </a-spin>
</template>

<script setup>
    import { ref, computed, onMounted, watch } from 'vue'
    import { message } from 'ant-design-vue'
    import axios from 'axios'

    // ✅ Get `id` from parent
    const props = defineProps({
        id: {
            type: [String, Number],
            required: true
        }
    })

    const loading = ref(true)
    const userInfo = ref(null)

    // 🧩 Fetch user information by ID
    const fetchUserInfo = async (userId) => {
        if (!userId) return
        loading.value = true
        try {
            const res = await axios.get(`/user-information/${userId}`)
            userInfo.value = res.data.data
        } catch (err) {
            message.error('មិនអាចទាញព័ត៌មានបានទេ')
            console.error(err)
        } finally {
            loading.value = false
        }
    }

 

    const genderText = computed(() => {
        const g = userInfo.value?.gender
        if (g === 'male') return 'ប្រុស'
        if (g === 'female') return 'ស្រី'
        if (g === 'other') return 'ផ្សេងៗ'
        return 'មិនមាន'
    })

    // 🚀 Fetch on mount and when id changes
    onMounted(() => fetchUserInfo(props.id))
    watch(() => props.id, (newId) => fetchUserInfo(newId))
</script>

<style scoped>
    .text-gray-500 {
        color: #6b7280;
    }

    .shadow-sm {
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
    }
</style>
