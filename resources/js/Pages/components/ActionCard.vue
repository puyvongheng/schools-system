<script setup>
import { Link } from '@inertiajs/vue3'
import * as Icons from '@ant-design/icons-vue'
import { theme } from 'ant-design-vue'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    title: String,
    description: String,
    icon: String,
    bgClass: String,
    href: String,
    bgColor: String, // Optional direct color
    size: {
        type: String,
        default: 'middle' // small, middle, large
    }
})

const isAntIcon = (iconName) => !!Icons[iconName]
</script>

<template>
    <Link v-if="href" :href="href" class="w-100 action-link">
        <a-card hoverable class="action-card" :class="'card-' + size">
            <div class="action-icon" :class="bgClass" :style="bgColor ? { background: bgColor } : {}">
                <template v-if="icon">
                    <component :is="Icons[icon]" v-if="isAntIcon(icon)" />
                    <i v-else :class="'fa-solid fa-' + icon + ' fa-fw'"></i>
                </template>
                <Icons.AppstoreOutlined v-else />
            </div>
            <div class="action-info">
                <h4>{{ title }}</h4>
                <p v-if="description">{{ description }}</p>
            </div>
        </a-card>
    </Link>
    <a-card v-else hoverable class="action-card" :class="'card-' + size">
        <div class="action-icon" :class="bgClass" :style="bgColor ? { background: bgColor } : {}">
            <template v-if="icon">
                <component :is="Icons[icon]" v-if="isAntIcon(icon)" />
                <i v-else :class="'fa-solid fa-' + icon + ' fa-fw'"></i>
            </template>
            <Icons.AppstoreOutlined v-else />
        </div>
        <div class="action-info">
            <h4>{{ title }}</h4>
            <p v-if="description">{{ description }}</p>
        </div>
    </a-card>
</template>

<style scoped>
.action-link {
    text-decoration: none;
    display: block;
}

.action-card {
    border-radius: 20px;
    border: 1px solid v-bind('token.colorBorderSecondary');
    transition: all 0.3s ease;
    height: 100%;
}

.action-card:hover {
    transform: translateY(-5px);
    border-color: v-bind('token.colorPrimary');
    box-shadow: 0 12px 24px rgba(0, 0, 0, 0.06);
}

.action-card :deep(.ant-card-body) {
    display: flex;
    gap: 16px;
    align-items: center;
    padding: 20px;
}

/* Size Variants */
.card-small :deep(.ant-card-body) {
    padding: 12px 16px;
    gap: 12px;
}
.card-small .action-icon {
    width: 40px;
    height: 40px;
    border-radius: 12px;
    font-size: 18px;
}
.card-small .action-info h4 {
    font-size: 0.9rem;
}

.card-large :deep(.ant-card-body) {
    padding: 32px;
    gap: 24px;
}
.card-large .action-icon {
    width: 72px;
    height: 72px;
    border-radius: 20px;
    font-size: 32px;
}
.card-large .action-info h4 {
    font-size: 1.25rem;
}

.action-icon {
    width: 56px;
    height: 56px;
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    color: white;
    flex-shrink: 0;
}

.bg-primary { background: v-bind('token.colorPrimary'); }
.bg-success { background: v-bind('token.colorSuccess'); }
.bg-warning { background: v-bind('token.colorWarning'); }
.bg-info { background: v-bind('token.colorInfo'); }
.bg-secondary { background: #722ed1; }

.action-info h4 {
    margin: 0 0 4px;
    font-weight: 800;
    font-size: 1rem;
    color: v-bind('token.colorTextHeading');
}

.action-info p {
    margin: 0;
    font-size: 12px;
    color: v-bind('token.colorTextDescription');
}
</style>






