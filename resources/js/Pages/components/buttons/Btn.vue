<script setup>
import { computed } from 'vue';
import { Button, Tooltip } from 'ant-design-vue';
import { Link, router } from '@inertiajs/vue3';

const props = defineProps({
    // Ant Design Button Props
    type: { type: String, default: 'default' },
    size: { type: String, default: 'middle' },
    danger: { type: Boolean, default: false },
    loading: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    shape: { type: String },
    ghost: { type: Boolean, default: false },
    block: { type: Boolean, default: false },
    
    // Custom Props
    text: { type: String },
    href: { type: String },           // Raw URL
    routeName: { type: String },      // Laravel Route Name
    routeParams: { type: [Object, Array, String, Number] },
    goBack: { type: Boolean, default: false },
    
    // Premium Styling
    gradient: { type: String },       // 'primary', 'success', 'warning', 'danger', 'info' or custom CSS
    tooltip: { type: String },
    tooltipColor: { type: String },
    
    // Icon
    iconName: { type: Object },       // Ant Design Icon Component
    
    // Custom Color
    color: { type: String },          // Custom background color (e.g. #ff0000 or blue)
});

const emit = defineEmits(['click']);

const hasNavigation = computed(() => props.href || props.routeName || props.goBack);

function handleClick(e) {
    if (props.disabled || props.loading) return;
    
    if (props.goBack) {
        if (window.history.length > 1) {
            window.history.back();
        } else {
            router.get('/');
        }
        return;
    }
    
    if (props.routeName) {
        router.get(route(props.routeName, props.routeParams));
        return;
    }
    
    if (props.href) {
        router.get(props.href);
        return;
    }
    
    emit('click', e);
}

const gradientClass = computed(() => {
    if (!props.gradient) return '';
    return `btn-gradient-${props.gradient}`;
});

const buttonClass = computed(() => [
    'btn-premium',
    gradientClass.value,
    { 'btn-with-text': !!props.text || !!useSlots().default }
]);

import { useSlots } from 'vue';
const slots = useSlots();
</script>

<template>
    <!-- <Tooltip :title="tooltip" :color="tooltipColor" v-if="tooltip">
        <Button
            :type="type"
            :size="size"
            :danger="danger"
            :loading="loading"
            :disabled="disabled"
            :shape="shape"
            :ghost="ghost"
            :block="block"
            :class="buttonClass"
            :style="color ? { backgroundColor: color, borderColor: color, color: 'white' } : {}"
            @click="handleClick"
        >
            <template #icon v-if="slots.icon || iconName">
                <slot name="icon">
                    <component :is="iconName" v-if="iconName" />
                </slot>
            </template>
            <slot>{{ text }}</slot>
        </Button>
    </Tooltip>
    
    <Button
        v-else
        :type="type"
        :size="size"
        :danger="danger"
        :loading="loading"
        :disabled="disabled"
        :shape="shape"
        :ghost="ghost"
        :block="block"
        :class="buttonClass"
        :style="color ? { backgroundColor: color, borderColor: color, color: 'white' } : {}"
        @click="handleClick"
    >
        <template #icon v-if="slots.icon || iconName">
            <slot name="icon">
                <component :is="iconName" v-if="iconName" />
            </slot>
        </template>
        <slot>{{ text }}</slot>
    </Button> -->


     <Button
        :type="type"
        :size="size"
        :danger="danger"
        :loading="loading"
        :disabled="disabled"
        :shape="shape"
        :ghost="ghost"
        :block="block"
        :class="buttonClass"
        :style="color ? { backgroundColor: color, borderColor: color, color: 'white' } : {}"
        @click="handleClick"
    >
        <template #icon v-if="slots.icon || iconName">
            <slot name="icon">
                <component :is="iconName" v-if="iconName" />
            </slot>
        </template>
        <slot>{{ text }}</slot>
    </Button>
</template>

<style scoped>
.btn-premium {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    font-weight: 500;
}


.btn-premium:not(:disabled):hover {
    transform: translateY(-1px) scale(1.02);
}

.btn-premium:not(:disabled):active {
    transform: scale(0.96);
}

/* Gradients */
.btn-gradient-primary {
    background: linear-gradient(135deg, #2d9bd9, #253982) !important;
    border: none !important;
    color: white !important;
}

.btn-gradient-success {
    background: linear-gradient(135deg, #52c41a, #73d13d) !important;
    border: none !important;
    color: white !important;
}

.btn-gradient-warning {
    background: linear-gradient(135deg, #faad14, #ffc53d) !important;
    border: none !important;
    color: white !important;
}

.btn-gradient-danger {
    background: linear-gradient(135deg, #ff4d4f, #ff7875) !important;
    border: none !important;
    color: white !important;
}

.btn-gradient-info {
    background: linear-gradient(135deg, #13c2c2, #36cfc9) !important;
    border: none !important;
    color: white !important;
}

.btn-gradient-purple {
    background: linear-gradient(135deg, #722ed1, #9254de) !important;
    border: none !important;
    color: white !important;
}

.btn-premium.ant-btn-sm {
    padding: 0 8px;
}

:deep(.anticon) + span {
    margin-left: 6px;
}

/* បន្ថែម Transition ឱ្យ Icon */
.btn-premium :deep(.anticon) {
    transition: transform 0.3s ease;
}

/* នៅពេល Hover ឱ្យវាបង្វិល 45 ដឺក្រេ */
.btn-premium:not(:disabled):hover :deep(.anticon) {
    transform: rotate(12deg);
}
</style>






