<template>
    <Link :href="href" @click="$emit('click')">

        <div
            class="group relative overflow-hidden flex items-center justify-between px-4 py-3.5 rounded-[28px] transition-all duration-300 active:scale-[0.98]"
            :class="[
                active
                    ? `
                        bg-gradient-to-r 
                        from-blue-500 
                        via-indigo-500 
                        to-blue-600 
                        text-white 
                      `
                    : `
                        dark:bg-[#141414]/90
                        backdrop-blur-xl
                        border
                        border-slate-200/70
                      `
            ]"
        >

            <!-- Glow Background -->
            <div
                class="absolute inset-0 opacity-0 group-hover:opacity-100 transition-opacity duration-500 pointer-events-none"
                :class="[
                    active
                        ? 'bg-white/[0.03]'
                        : `
                            bg-gradient-to-r
                            from-blue-500/[0.03]
                            to-indigo-500/[0.04]
                            dark:from-blue-400/[0.04]
                            dark:to-indigo-400/[0.05]
                          `
                ]"
            />

            <!-- Left -->
            <div class="flex items-center gap-4 min-w-0 relative z-10">

                <!-- Icon -->
                <div
                    class="relative flex items-center justify-center w-12 h-12 rounded-2xl transition-all duration-300 shrink-0"
               
                >

                

                    <component
                        :is="icon"
                        class="relative z-10 text-[20px] transition-colors duration-300"
                        :class="[
                            active
                                ? 'text-white'
                                : 'text-blue-600 dark:text-blue-400'
                        ]"
                    />
                </div>

                <!-- Text -->
                <div class="flex flex-col min-w-0">

                    <a-typography-text
                        strong
                        class="!text-[15px]"
                        :class="[
                            active
                                ? '!text-white'
                                : '!text-slate-800 dark:!text-slate-100'
                        ]"
                    >
                        {{ title }}
                    </a-typography-text>

                    <a-typography-paragraph
                        :ellipsis="{ rows: 1 }"
                        class="!mb-0 !text-[11px] !leading-relaxed "
                        :class="[
                            active
                                ? '!text-white/70'
                                : '!text-slate-500 dark:!text-slate-400'
                        ]"
                    >
                        {{ subtitle }}
                    </a-typography-paragraph>

                </div>

            </div>

            <!-- Right Arrow -->
            <div
                class="relative z-10 transition-all duration-300 group-hover:translate-x-1"
                :class="[
                    active
                        ? 'text-white/80'
                        : 'text-slate-400 dark:text-slate-500'
                ]"
            >
                <RightOutlined class="text-[16px]" />
            </div>

        </div>

    </Link>
</template>

<script setup>
import { Link } from '@inertiajs/vue3';
import { RightOutlined } from '@ant-design/icons-vue';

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
    },

    subtitle: {
        type: String,
        required: true
    },

    icon: {
        type: [Object, Function],
        required: true
    }
});

defineEmits(['click']);
</script>