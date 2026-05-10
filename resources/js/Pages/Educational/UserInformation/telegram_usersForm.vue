<template>
    <a-card :title="t('telegram_user')" :bordered="false" class="w-full">
        <a-form layout="vertical">

            <!-- TELEGRAM ID -->
            <a-form-item :label="t('telegram_id')" :validate-status="form.errors.telegram_id ? 'error' : ''"
                :help="form.errors.telegram_id">
                <a-input-group compact class="w-full flex">
                    <a-input v-model:value="form.telegram_id" :placeholder="t('telegram_id')" style="width: calc(100% - 100px)" />
                    <a-tooltip :title="'Connect via Bot ' + bot_username">
                        <a-button type="primary" class="bg-blue-500" @click="handleConnect" style="width: 100px">
                             ភ្ជាប់ (Link)
                        </a-button>
                    </a-tooltip>
                </a-input-group>
                <div class="mt-2 text-xs text-gray-400">
                    <InfoCircleOutlined /> ចុចប៊ូតុង <b>ភ្ជាប់</b> ដើម្បីបើក Telegram Bot និងភ្ជាប់ដោយស្វ័យប្រវត្តិ។
                </div>
            </a-form-item>

            <!-- USERNAME -->
            <a-form-item :label="t('username')" :validate-status="form.errors.username ? 'error' : ''"
                :help="form.errors.username">
                <a-input v-model:value="form.username" :placeholder="t('username')" />
            </a-form-item>

            <!-- FIRST & LAST NAME -->
            <a-row :gutter="16">
                <a-col :xs="24" :md="12">
                    <a-form-item :label="t('first_name')" :validate-status="form.errors.first_name ? 'error' : ''"
                        :help="form.errors.first_name">
                        <a-input v-model:value="form.first_name" :placeholder="t('first_name')" />
                    </a-form-item>
                </a-col>

                <a-col :xs="24" :md="12">
                    <a-form-item :label="t('last_name')" :validate-status="form.errors.last_name ? 'error' : ''"
                        :help="form.errors.last_name">
                        <a-input v-model:value="form.last_name" :placeholder="t('last_name')" />
                    </a-form-item>
                </a-col>
            </a-row>

            <!-- ACTIONS -->
            <div class="flex gap-2 justify-end pt-4 border-t">
                <a-button @click="$emit('cancel')">{{ t('cancel') }}</a-button>
                <a-button type="primary" :loading="form.processing" @click="submit">
                    {{ mode === 'update' ? t('save') : t('create_new') }}
                </a-button>
            </div>

        </a-form>
    </a-card>
</template>

<script setup>
    import { InfoCircleOutlined } from '@ant-design/icons-vue'
    import { computed, onMounted, watch, ref } from 'vue'
    import { useForm } from '@inertiajs/vue3'
    import axios from 'axios'
    import { message } from 'ant-design-vue'
    import { useI18n } from 'vue-i18n'

    const props = defineProps({
        userInformationId: { type: Number, required: true },
        mode: { type: String, default: 'update' }
    })
    
    const emit = defineEmits(['saved', 'cancel', 'updatesuccess'])
    const { t } = useI18n()

    const bot_username = ref('tscbot_koy_bot')
    const user_id = ref(null)

    const form = useForm({
        telegram_id: '',
        username: '',
        first_name: '',
        last_name: '',
    })

    const loadTelegramUser = async () => {
        if (!props.userInformationId) return

        try {
            const { data } = await axios.get(`/userinformation/${props.userInformationId}/telegram-user`)
            const userData = data.data || data
            
            if (userData) {
                form.telegram_id = userData.telegram_id
                form.username = userData.username
                form.first_name = userData.first_name
                form.last_name = userData.last_name
            }
            
            user_id.value = data.user_id
            bot_username.value = data.bot_username || 'tscbot_koy_bot'
        } catch (err) {
            // Ignore error if it doesn't exist yet
        }
    }

    const handleConnect = () => {
        if (!user_id.value) {
            message.warning('រកមិនឃើញគណនីអ្នកប្រើប្រាស់ (No User account linked to this profile)');
            return;
        }
        const connectUrl = `https://t.me/${bot_username.value}?start=link_${btoa(user_id.value)}`;
        window.open(connectUrl, '_blank');
    };

    onMounted(loadTelegramUser)
    watch(() => props.userInformationId, loadTelegramUser)

    function submit() {
        form.post(`/userinformation/${props.userInformationId}/telegram-user`, {
            preserveScroll: true,
            onSuccess: () => {
                message.success(t('msg_op_success') || 'Telegram User Info Updated');
                emit('saved');
                emit('updatesuccess');
            },
            onError: () => {
                message.error(t('msg_op_failed') || 'Operation Failed');
            }
        })
    }
</script>






