<template>
    <a-card class="detail-card" :bordered="false">
        <div class="card-header">
            <div class="icon-box">
                <BookOutlined />
            </div>
            <div class="header-text">
                <TypographyTitle :level="4" style="margin: 0;">{{ curriculum.name }}</TypographyTitle>
                <a-tag :color="curriculum.is_active ? 'green' : 'red'">
                    {{ curriculum.is_active ? t('active') : t('inactive') }}
                </a-tag>
            </div>
        </div>

        <a-divider style="margin: 16px 0;" />

        <div class="info-grid">
            <div class="info-item">
                <span class="label"><BankOutlined class="info-icon" /> {{ t('major') }}</span>
                <span class="value">{{ curriculum.major_degree_level?.major?.name || 'N/A' }}</span>
            </div>
            <div class="info-item">
                <span class="label"><TrophyOutlined class="info-icon" /> {{ t('degree_level') }}</span>
                <span class="value">
                    <a-tag color="blue" style="margin:0">{{ curriculum.major_degree_level?.degree_level?.name || 'N/A' }}</a-tag>
                </span>
            </div>
            <div class="info-item">
                <span class="label"><CalendarOutlined class="info-icon" /> {{ t('academic_year') }}</span>
                <span class="value">{{ curriculum.academic_year?.name || 'N/A' }}</span>
            </div>
            <div class="info-item">
                <span class="label"><ClockCircleOutlined class="info-icon" /> {{ t('semester') }}</span>
                <span class="value">{{ curriculum.semester?.name || 'N/A' }}</span>
            </div>
            <div class="info-item">
                <span class="label"><AppstoreOutlined class="info-icon" /> {{ t('year_level') }}</span>
                <span class="value">
                    <a-tag color="cyan" style="margin:0">{{ t('year') }} {{ curriculum.year_level }}</a-tag>
                </span>
            </div>
            <div class="info-item">
                <span class="label"><AimOutlined class="info-icon" /> {{ t('study_shift') }}</span>
                <span class="value">{{ curriculum.study_shift?.name || 'N/A' }}</span>
            </div>
            <div class="info-item">
                <span class="label"><IdcardOutlined class="info-icon" /> {{ t('group') }}</span>
                <span class="value">{{ curriculum.group || 'N/A' }}</span>
            </div>

            <div class="info-item style-capacity">
                <span class="label"><UsergroupAddOutlined class="info-icon" /> {{ t('capacity') }}</span>
                <span class="value">
                    <a-progress 
                        :percent="studentsCount > 0 ? Math.min(100, Math.round((studentsCount / (curriculum.max_students || 1)) * 100)) : 0" 
                        size="small" 
                        :show-info="false" 
                        style="width: 60px; margin-right: 8px;" 
                    />
                    {{ studentsCount }} / {{ curriculum.max_students || '∞' }}
                </span>
            </div>
        </div>
    </a-card>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import { TypographyTitle } from 'ant-design-vue'
import {
    BookOutlined, BankOutlined, TrophyOutlined, CalendarOutlined,
    ClockCircleOutlined, AppstoreOutlined, AimOutlined, IdcardOutlined,
    UsergroupAddOutlined
} from '@ant-design/icons-vue'

const { t } = useI18n()
defineProps({
    curriculum: { type: Object, required: true },
    studentsCount: { type: Number, default: 0 }
})
</script>

<style scoped>
.detail-card {
    border-radius: 16px;
    box-shadow: 0 8px 30px rgba(0,0,0,0.04);
    backdrop-filter: blur(20px);
    border: 1px solid rgba(255, 255, 255, 0.6);
}
.card-header {
    display: flex;
    align-items: center;
    gap: 16px;
}
.icon-box {
    width: 48px;
    height: 48px;
    background: linear-gradient(135deg, #1890ff, #096dd9);
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 24px;
    box-shadow: 0 6px 16px rgba(24, 144, 255, 0.25);
}
.info-grid {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.info-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 12px;
    border-radius: 10px;
}
.label {
    color: #595959;
    font-size: 13px;
    display: flex;
    align-items: center;
}
.info-icon {
    margin-right: 8px;
    color: #1890ff;
}
.value {
    font-weight: 500;
}
.style-capacity .value {
    display: flex;
    align-items: center;
}
</style>
