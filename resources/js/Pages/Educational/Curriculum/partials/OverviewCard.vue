<template>
    <a-card class="premium-overview-card" :bordered="false">
        <div class="card-header-modern">
            <div class="icon-gradient">
                <BookOutlined />
            </div>
            <div class="header-main">
                <a-typography-title :level="4" class="m-0 title-text">
                    {{ curriculum.name }}
                </a-typography-title>
                <a-tag :color="curriculum.is_active ? 'success' : 'error'" class="status-tag">
                    <template #icon>
                        <CheckCircleOutlined v-if="curriculum.is_active" />
                        <CloseCircleOutlined v-else />
                    </template>
                    {{ curriculum.is_active ? t('active') : t('inactive') }}
                </a-tag>
            </div>
        </div>

        <a-divider style="margin: 24px 0 20px 0;" />

        <div class="row g-3">
            <div class="col-12 col-md-6">
                <div class="info-card-item">
                    <div class="item-label">
                        <BankOutlined /> {{ t('major') }}
                    </div>
                    <div class="item-value">{{ curriculum.major_degree_level?.major?.name || 'N/A' }}</div>
                </div>
            </div>
            
            <div class="col-12 col-md-6">
                <div class="info-card-item">
                    <div class="item-label">
                        <TrophyOutlined /> {{ t('degree_level') }}
                    </div>
                    <div class="item-value">
                        <a-tag color="processing" class="m-0 px-2 rounded-sm border-none" style="font-size: 11px;">
                            {{ curriculum.major_degree_level?.degree_level?.name || 'N/A' }}
                        </a-tag>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-6">
                <div class="info-card-item">
                    <div class="item-label">
                        <CalendarOutlined /> {{ t('academic_year') }}
                    </div>
                    <div class="item-value">{{ curriculum.academic_year?.name || 'N/A' }}</div>
                </div>
            </div>

            <div class="col-12 col-md-6">
                <div class="info-card-item">
                    <div class="item-label">
                        <ClockCircleOutlined /> {{ t('semester') }}
                    </div>
                    <div class="item-value">{{ curriculum.semester?.name || 'N/A' }}</div>
                </div>
            </div>

            <div class="col-12 col-md-6">
                <div class="info-card-item">
                    <div class="item-label">
                        <AppstoreOutlined /> {{ t('year_level') }}
                    </div>
                    <div class="item-value">
                        <a-tag color="warning" class="m-0 px-2 rounded-sm border-none" style="font-size: 11px;">
                            {{ t('year') }} {{ curriculum.year_level }}
                        </a-tag>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-6">
                <div class="info-card-item">
                    <div class="item-label">
                        <AimOutlined /> {{ t('study_shift') }}
                    </div>
                    <div class="item-value">{{ curriculum.study_shift?.name || 'N/A' }}</div>
                </div>
            </div>

            <div class="col-12 col-md-6">
                <div class="info-card-item">
                    <div class="item-label">
                        <IdcardOutlined /> {{ t('group') }}
                    </div>
                    <div class="item-value">{{ curriculum.group || 'N/A' }}</div>
                </div>
            </div>

            <div class="col-12 col-md-6">
                <div class="info-card-item highlight">
                    <div class="item-label">
                        <UsergroupAddOutlined /> {{ t('capacity') }}
                    </div>
                    <div class="item-value vertical">
                        <div class="d-flex justify-content-between w-100 mb-1">
                            <span class="text-xs">{{ studentsCount }} / {{ curriculum.max_students || '∞' }}</span>
                            <span class="text-xs font-bold">{{ Math.min(100, Math.round((studentsCount / (curriculum.max_students || 1)) * 100)) }}%</span>
                        </div>
                        <a-progress 
                            :percent="studentsCount > 0 ? Math.min(100, Math.round((studentsCount / (curriculum.max_students || 1)) * 100)) : 0" 
                            size="small" 
                            :show-info="false"
                            :stroke-color="{ '0%': '#108ee9', '100%': '#87d068' }"
                        />
                    </div>
                </div>
            </div>
        </div>
    </a-card>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import { theme } from 'ant-design-vue'
import {
    BookOutlined, BankOutlined, TrophyOutlined, CalendarOutlined,
    ClockCircleOutlined, AppstoreOutlined, AimOutlined, IdcardOutlined,
    UsergroupAddOutlined, CheckCircleOutlined, CloseCircleOutlined
} from '@ant-design/icons-vue'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()

defineProps({
    curriculum: { type: Object, required: true },
    studentsCount: { type: Number, default: 0 }
})
</script>

<style scoped>
.premium-overview-card {
    border-radius: 20px;
    background: v-bind('token.colorBgContainer');
    border: 1px solid v-bind('token.colorBorderSecondary');
    box-shadow: 0 10px 25px -5px v-bind('token.colorFillAlter');
    transition: all 0.3s ease;
}

.card-header-modern {
    display: flex;
    align-items: center;
    gap: 20px;
}

.icon-gradient {
    width: 56px;
    height: 56px;
    background: linear-gradient(135deg, v-bind('token.colorPrimary'), v-bind('token.colorPrimaryActive'));
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 28px;
    box-shadow: 0 8px 16px v-bind('token.colorPrimaryHover + "40"');
}

.header-main {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.title-text {
    font-weight: 800;
    letter-spacing: -0.02em;
    color: v-bind('token.colorTextHeading');
}

.status-tag {
    width: fit-content;
    border-radius: 6px;
    padding: 0 10px;
    font-weight: 600;
    font-size: 11px;
    text-transform: uppercase;
}

.info-card-item {
    background: v-bind('token.colorFillQuaternary');
    padding: 12px 16px;
    border-radius: 14px;
    border: 1px solid transparent;
    transition: all 0.2s ease;
    height: 100%;
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.info-card-item:hover {
    border-color: v-bind('token.colorPrimaryHover + "40"');
    background: v-bind('token.colorFillTertiary');
    transform: translateY(-2px);
}

.info-card-item.highlight {
    background: v-bind('token.colorPrimary + "08"');
}

.item-label {
    display: flex;
    align-items: center;
    gap: 8px;
    color: v-bind('token.colorTextDescription');
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.item-label :deep(.anticon) {
    color: v-bind('token.colorPrimary');
    font-size: 14px;
}

.item-value {
    font-weight: 700;
    color: v-bind('token.colorText');
    font-size: 14px;
    word-break: break-word;
}

.item-value.vertical {
    display: flex;
    flex-direction: column;
    width: 100%;
}

.text-xs {
    font-size: 10px;
    color: v-bind('token.colorTextDescription');
}

@media (max-width: 768px) {
    .card-header-modern {
        gap: 12px;
    }
    .icon-gradient {
        width: 44px;
        height: 44px;
        font-size: 20px;
    }
    .title-text {
        font-size: 18px !important;
    }
}
</style>
