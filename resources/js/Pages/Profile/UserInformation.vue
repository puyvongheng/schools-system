<template>
    <a-spin :spinning="loading" size="large">
        <div v-if="userInfo" class="font-['Kantumruy_Pro']">
            <div class="space-y-8">
                <!-- 📋 Basic Details -->
                <div class="space-y-6">
                    <h3 class="text-lg font-black text-slate-900 dark:text-white m-0 border-l-4 border-primary pl-4" :style="{ borderColor: token.colorPrimary }">
                        ព័ត៌មានលម្អិត
                    </h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div v-for="field in basicFields" :key="field.label" class="space-y-1.5">
                            <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ field.label }}</div>
                            <div class="text-sm font-bold text-slate-900 dark:text-white">{{ field.value || '—' }}</div>
                        </div>

                        <div class="space-y-1.5">
                            <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">ភេទ</div>
                            <div class="text-sm font-bold text-slate-900 dark:text-white">{{ genderText }}</div>
                        </div>

                        <div class="space-y-1.5">
                            <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">ស្ថានភាពសិស្ស/គ្រូ</div>
                            <div class="flex gap-2">
                                <div v-if="userInfo.student" class="inline-flex items-center px-3 py-1 rounded-full bg-emerald-500/10 text-emerald-500 text-[10px] font-black">
                                    សិស្ស
                                </div>
                                <div v-if="userInfo.teacher" class="inline-flex items-center px-3 py-1 rounded-full bg-blue-500/10 text-blue-500 text-[10px] font-black">
                                    គ្រូបង្រៀន
                                </div>
                                <div v-if="!userInfo.student && !userInfo.teacher" class="text-sm font-bold text-slate-400">—</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 📚 Student Info -->
                <div v-if="userInfo.student" class="space-y-6 pt-6 border-t dark:border-slate-800">
                    <h3 class="text-lg font-black text-slate-900 dark:text-white m-0 border-l-4 border-emerald-500 pl-4">
                        ព័ត៌មានសិស្ស
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-1.5">
                            <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">School</div>
                            <div class="text-sm font-bold text-slate-900 dark:text-white">{{ userInfo.student.school || '—' }}</div>
                        </div>
                    </div>
                </div>

                <!-- 📚 Teacher Info -->
                <div v-if="userInfo.teacher" class="space-y-6 pt-6 border-t dark:border-slate-800">
                    <h3 class="text-lg font-black text-slate-900 dark:text-white m-0 border-l-4 border-blue-500 pl-4">
                        ព័ត៌មានគ្រូបង្រៀន
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-1.5">
                            <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">School</div>
                            <div class="text-sm font-bold text-slate-900 dark:text-white">{{ userInfo.teacher.school || '—' }}</div>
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






