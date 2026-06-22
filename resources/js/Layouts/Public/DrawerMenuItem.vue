<template>
    <Link :href="href" @click="$emit('click')">
        <Btn
            size="large"
            :type="active ? 'primary' : 'default'"
            class="group relative overflow-hidden flex items-center justify-between px-5 py-3 rounded-[24px] transition-all duration-300 active:scale-[0.98] w-full"
         
        >
            <div
                class="absolute inset-0 opacity-0 group-hover:opacity-100 transition-opacity duration-500 pointer-events-none"
             
            />

            <div class="flex items-center min-w-0 relative z-10">
                <a-typography-text
                    strong
                    class="!text-[14px]"
                    :class="[
                        active
                            ? '!text-white'
                            : '!text-slate-800 dark:!text-slate-100'
                    ]"
                >
                    {{ title }}
                </a-typography-text>
            </div>
<!-- 
            <div
                class="relative z-10 transition-all duration-300 group-hover:translate-x-1"
                :class="[
                    active
                        ? 'text-white/80'
                        : 'text-slate-400 dark:text-slate-500'
                ]"
            >
                <RightOutlined class="text-[14px]" />
            </div> -->
        </Btn>
    </Link>
</template>

<script setup>
import { Link } from '@inertiajs/vue3';
import { RightOutlined } from '@ant-design/icons-vue';
// 💡 Import Component Btn ចូលមកប្រើប្រាស់
import Btn from '../../Pages/components/buttons/Btn.vue';

defineProps({
    href: {
        type: String,
        required: true
    },
    active: {
        type: Boolean,
        default: false
    },
    title: {
        type: String,
        required: true
    }
});

defineEmits(['click']);
</script>