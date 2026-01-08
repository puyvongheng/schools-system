<script setup>
    import { Link } from '@inertiajs/vue3';

    defineProps({ applicant: Object });

    const getStatusColor = (status) => {
        switch (status) {
            case 'verified': return 'bg-green-100 text-green-800';
            case 'rejected': return 'bg-red-100 text-red-800';
            case 'admitted': return 'bg-blue-100 text-blue-800';
            case 'draft': return 'bg-gray-100 text-gray-800';
            default: return 'bg-yellow-100 text-yellow-800'; // Pending
        }
    };
</script>

<template>
    <div class="min-h-screen bg-gray-100 flex items-center justify-center p-4">
        <div class="max-w-2xl w-full bg-white rounded-2xl shadow-xl overflow-hidden">
            <div class="bg-blue-600 p-6 text-center">
                <div
                    class="w-20 h-20 bg-white rounded-full mx-auto flex items-center justify-center text-3xl mb-4 shadow">
                    🎓
                </div>
                <h2 class="text-2xl font-bold text-white">{{ applicant.full_name_en }}</h2>
                <p class="text-blue-200">Application ID: {{ applicant.app_no }}</p>
            </div>

            <div class="p-8">
                <!-- Status Badge -->
                <div class="flex justify-between items-center border-b pb-6 mb-6">
                    <span class="text-gray-600 font-medium">Status</span>
                    <span
                        :class="`px-4 py-2 rounded-full text-sm font-bold uppercase tracking-wider ${getStatusColor(applicant.status)}`">
                        {{ applicant.status }}
                    </span>
                </div>

                <!-- Details Grid -->
                <div class="grid grid-cols-2 gap-4 text-sm mb-6">
                    <div>
                        <p class="text-gray-500">Major</p>
                        <p class="font-semibold text-gray-800">{{ applicant.major_degree_level?.name_kh || 'N/A' }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500">Shift</p>
                        <p class="font-semibold text-gray-800">{{ applicant.shift?.name_kh || 'N/A' }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500">Submission Date</p>
                        <p class="font-semibold text-gray-800">{{ new Date(applicant.created_at).toLocaleDateString() }}
                        </p>
                    </div>
                </div>

                <!-- Actions -->
                <div class="space-y-3">
                    <div v-if="applicant.status === 'draft' || applicant.status === 'action_required'"
                        class="bg-orange-50 p-4 rounded-lg border border-orange-200 text-center">
                        <p class="text-orange-800 mb-2">You need to complete your application.</p>
                        <Link :href="route('educational.public-register.index', applicant.id)"
                            class="block w-full bg-orange-500 text-white py-2 rounded-lg font-bold hover:bg-orange-600 transition">
                            ✏️ Continue Editing
                        </Link>
                    </div>

                    <div v-else class="bg-blue-50 p-4 rounded-lg text-blue-800 text-center">
                        <p>Your application is under review. Please check back later.</p>
                    </div>

                    <Link href="/" class="block text-center text-gray-500 hover:text-gray-700 mt-4 text-sm">
                        ← Back to Home
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>