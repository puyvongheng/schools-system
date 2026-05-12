<template>
    <a-spin :spinning="loading" size="large">
        <div v-if="userInfo">
            <div class="space-y-8">
                <!-- 📋 Basic Details -->
                <div class="space-y-6">
                    <a-typography-title :level="3" class="!text-lg !text-slate-900 dark:!text-white !m-0 !border-l-4 !border-primary !pl-4" :style="{ borderColor: token.colorPrimary }">
                        ព័ត៌មានលម្អិត
                    </a-typography-title>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div v-for="field in basicFields" :key="field.label" class="space-y-1.5">
                            <a-typography-text class="!text-[10px] !text-slate-400 !block">{{ field.label }}</a-typography-text>
                            <a-typography-text class="!text-sm !text-slate-900 dark:!text-white !block">{{ field.value || '—' }}</a-typography-text>
                        </div>

                        <div class="space-y-1.5">
                            <a-typography-text class="!text-[10px] !text-slate-400 !block">ភេទ</a-typography-text>
                            <a-typography-text class="!text-sm !text-slate-900 dark:!text-white !block">{{ genderText }}</a-typography-text>
                        </div>

                        <div class="space-y-1.5">
                            <a-typography-text class="!text-[10px] !text-slate-400 !block">ស្ថានភាពសិស្ស/គ្រូ</a-typography-text>
                            <div class="flex gap-2">
                                <div v-if="userInfo.student" class="inline-flex items-center px-3 py-1 rounded-full bg-emerald-500/10 text-emerald-500 text-[10px]">
                                    សិស្ស
                                </div>
                                <div v-if="userInfo.teacher" class="inline-flex items-center px-3 py-1 rounded-full bg-blue-500/10 text-blue-500 text-[10px]">
                                    គ្រូបង្រៀន
                                </div>
                                <a-typography-text v-if="!userInfo.student && !userInfo.teacher" class="!text-sm !text-slate-400">—</a-typography-text>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 📚 Student Info -->
                <div v-if="userInfo.student" class="space-y-6 pt-6 border-t dark:border-slate-800">
                    <a-typography-title :level="3" class="!text-lg !text-slate-900 dark:!text-white !m-0 !border-l-4 !border-emerald-500 !pl-4">
                        ព័ត៌មានសិស្ស
                    </a-typography-title>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-1.5">
                            <a-typography-text class="!text-[10px] !text-slate-400 !block">School</a-typography-text>
                            <a-typography-text class="!text-sm !text-slate-900 dark:!text-white !block">{{ userInfo.student.school || '—' }}</a-typography-text>
                        </div>
                    </div>
                </div>

                <!-- 📚 Teacher Info -->
                <div v-if="userInfo.teacher" class="space-y-6 pt-6 border-t dark:border-slate-800">
                    <a-typography-title :level="3" class="!text-lg !text-slate-900 dark:!text-white !m-0 !border-l-4 !border-blue-500 !pl-4">
                        ព័ត៌មានគ្រូបង្រៀន
                    </a-typography-title>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-1.5">
                            <a-typography-text class="!text-[10px] !text-slate-400 !block">School</a-typography-text>
                            <a-typography-text class="!text-sm !text-slate-900 dark:!text-white !block">{{ userInfo.teacher.school || '—' }}</a-typography-text>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <template v-else>
            <div class="py-20 flex flex-col items-center justify-center gap-4 opacity-50">
                <a-empty description="មិនមានព័ត៌មានសម្រាប់បង្ហាញ" />
            </div>
        </template>
    </a-spin>
</template>

<script setup>
    import { ref, computed, onMounted, watch } from 'vue'
    import { message, theme } from 'ant-design-vue'
    import axios from 'axios'

    const { useToken } = theme;
    const { token } = useToken();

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

    const basicFields = computed(() => [
        { label: 'First Name', value: userInfo.value?.first_name },
        { label: 'Last Name', value: userInfo.value?.last_name },
        { label: 'Latin First Name', value: userInfo.value?.latin_first_name },
        { label: 'Latin Last Name', value: userInfo.value?.latin_last_name },
        { label: 'អ៊ីមែល', value: userInfo.value?.email },
        { label: 'ថ្ងៃខែឆ្នាំកំណើត', value: userInfo.value?.dob },
        { label: 'ទីកន្លែងកំណើត', value: userInfo.value?.birth_address?.name },
        { label: 'អាសយដ្ឋានបច្ចុប្បន្ន', value: userInfo.value?.current_address?.name },
    ])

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
</style>






