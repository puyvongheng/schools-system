<template>
    <div class="review-container">

        <!-- 📊 1. RATING SUMMARY & BREAKDOWN -->
        <a-card class="summary-card" :bordered="false">
            <a-row :gutter="24" align="middle">
                <!-- Left: Big Score -->
                <a-col :xs="24" :sm="8" class="text-center">
                    <div class="rating-score">
                        <span class="score-num">{{ avgRating.toFixed(1) }}</span>
                        <span class="score-total">/ 5.0</span>
                    </div>
                    <a-rate :value="avgRating" disabled allow-half class="large-stars" />
                    <div class="total-reviews">{{ comments.length }} Ratings</div>
                </a-col>

                <!-- Right: Progress Bars -->
                <a-col :xs="24" :sm="16">
                    <div v-for="star in [5, 4, 3, 2, 1]" :key="star" class="star-row">
                        <span class="star-label">{{ star }} Star</span>
                        <a-progress 
                            :percent="getStarPercent(star)" 
                            :show-info="false" 
                            stroke-color="#faad14" 
                            trail-color="#f0f0f0"
                            size="small"
                        />
                        <span class="star-count">{{ getStarCount(star) }}</span>
                    </div>
                </a-col>
            </a-row>

            <!-- Filters -->
            <div class="filter-bar">
                <span class="filter-label">Filter:</span>
                <a-radio-group v-model:value="currentFilter" button-style="solid" size="small">
                    <a-radio-button value="all">All</a-radio-button>
                    <a-radio-button value="5">5 Star ({{ getStarCount(5) }})</a-radio-button>
                    <a-radio-button value="image">With Media</a-radio-button>
                </a-radio-group>
            </div>
        </a-card>

        <!-- ✍️ 2. WRITE REVIEW FORM (Only if eligible) -->
        <a-card v-if="eligibility.can_review" class="write-review-card" :bordered="false">
            <div class="form-layout">
                <a-avatar :src="userAvatar" size="large" />
                <div class="form-content">
                    <div class="rating-input">
                        <span>Your Rating:</span>
                        <a-rate v-model:value="newComment.rating" />
                    </div>

                    <a-textarea 
                        v-model:value="newComment.text" 
                        rows="3" 
                        placeholder="Share your experience with this product..." 
                        class="review-textarea"
                    />

                    <!-- Image Upload -->
                    <div class="upload-area">
                        <a-upload 
                            list-type="picture-card" 
                            v-model:file-list="newComment.images"
                            :before-upload="() => false" 
                            multiple
                        >
                            <div v-if="newComment.images.length < 5">
                                <camera-outlined />
                                <div style="margin-top: 8px">Add Photo</div>
                            </div>
                        </a-upload>
                    </div>

                    <div class="form-actions">
                        <a-button type="primary" @click="submitComment" :disabled="!newComment.rating" :loading="submitting">
                            Submit Review
                        </a-button>
                    </div>
                </div>
            </div>
        </a-card>

        <!-- 🚫 NOT ELIGIBLE BOX -->
        <a-card v-else class="not-eligible-card" :bordered="false">
            <a-result
                status="info"
                :title="eligibility.kh_reason || 'ទាល់តែបានទិញពីមុនទើបអាច Rating បាន'"
                sub-title="Only customers who have purchased this product can leave a review."
            >
                <template #icon>
                    <lock-outlined style="color: #faad14" />
                </template>
            </a-result>
        </a-card>

        <!-- 💬 3. COMMENT LIST -->
        <div class="comments-list">
            <a-empty v-if="filteredComments.length === 0" description="No reviews match your filter" />

            <div v-for="comment in filteredComments" :key="comment.id" class="comment-item">
                <div class="comment-avatar">
                    <a-avatar :src="comment.avatar" :size="40">{{ comment.user.charAt(0) }}</a-avatar>
                </div>

                <div class="comment-body">
                    <!-- Header -->
                    <div class="comment-header">
                        <div class="user-info">
                            <span class="username">{{ comment.user }}</span>
                            <span v-if="comment.verified" class="verified-badge">
                                <check-circle-filled /> Verified Purchase
                            </span>
                        </div>
                        <span class="comment-time">{{ comment.time }}</span>
                    </div>

                    <!-- Rating -->
                    <div v-if="!editingComment || editingComment !== comment.id">
                        <a-rate :value="comment.rating" disabled class="mini-stars" />
                    </div>

                    <!-- 📝 EDIT FORM -->
                    <div v-if="editingComment === comment.id" class="edit-box">
                        <a-rate v-model:value="editForm.rating" allow-half />
                        <a-textarea v-model:value="editForm.text" rows="3" class="mt-2" />
                        <div class="edit-actions">
                            <a-button size="small" @click="cancelEdit">Cancel</a-button>
                            <a-button type="primary" size="small" @click="saveEdit(comment.id)">Save</a-button>
                        </div>
                    </div>

                    <!-- 📄 DISPLAY CONTENT -->
                    <div v-else>
                        <p class="comment-text" v-html="formatMentions(comment.text)"></p>
                        
                        <!-- Review Images (Lightbox) -->
                        <div v-if="comment.images.length" class="review-images">
                            <a-image-preview-group>
                                <a-image 
                                    v-for="(img, index) in comment.images" 
                                    :key="index"
                                    :src="img" 
                                    class="review-thumb"
                                    width="80px"
                                />
                            </a-image-preview-group>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="comment-actions">
                        <span class="action-btn" :class="{ active: comment.action === 'liked' }" @click="toggleLike(comment)">
                            <component :is="comment.action === 'liked' ? LikeFilled : LikeOutlined" />
                            {{ comment.likes || 0 }}
                        </span>
                        
                        <span class="divider">•</span>
                        
                        <span class="action-btn" @click="openReply(comment)">Reply</span>

                        <template v-if="comment.user === currentUser">
                            <span class="divider">•</span>
                            <a-dropdown>
                                <a class="action-more"><more-outlined /></a>
                                <template #overlay>
                                    <a-menu>
                                        <a-menu-item @click="startEdit(comment)">Edit</a-menu-item>
                                        <a-menu-item danger @click="deleteComment(comment.id)">Delete</a-menu-item>
                                    </a-menu>
                                </template>
                            </a-dropdown>
                        </template>
                    </div>

                    <!-- ↩️ REPLY INPUT -->
                    <div v-if="replyTo === comment.id" class="reply-input-box">
                        <a-textarea v-model:value="replyText" placeholder="Write a reply..." :rows="2" />
                        <div class="reply-actions">
                            <a-button size="small" @click="cancelReply">Cancel</a-button>
                            <a-button type="primary" size="small" @click="submitReply(comment.id)">Post Reply</a-button>
                        </div>
                    </div>

                    <!-- 📥 NESTED REPLIES (Seller/User) -->
                    <div v-if="comment.replies.length" class="replies-container">
                        <div v-for="reply in comment.replies" :key="reply.id" class="reply-item" :class="{ 'seller-reply': reply.isSeller }">
                            <div class="reply-header">
                                <span class="reply-user">{{ reply.user }}</span>
                                <a-tag v-if="reply.isSeller" color="blue" class="seller-tag">Seller</a-tag>
                                <span class="reply-time">{{ reply.time }}</span>
                            </div>
                            <p class="reply-text">{{ reply.text }}</p>
                        </div>
                    </div>

                </div>
            </div>
        </div>

    </div>
</template>

<script setup>
import { ref, computed, onMounted } from "vue";
import { 
    LikeOutlined, LikeFilled, CameraOutlined, 
    CheckCircleFilled, MoreOutlined, LockOutlined 
} from "@ant-design/icons-vue";
import { message } from "ant-design-vue";
import axios from "axios";

const props = defineProps({
    productId: Number,
    currentUserId: Number
});

const currentUser = "Current User";
const userAvatar = `https://i.pravatar.cc/150?u=99`;

// Mention Options
const mentionOptions = ref([
    { value: "Seller", label: "Seller" },
    { value: "Support", label: "Support" },
]);

// -------------------------
// 📊 DATA & STATE
// -------------------------
const currentFilter = ref('all');
const comments = ref([]);
const eligibility = ref({ can_review: false, reason: '', kh_reason: '' });
const submitting = ref(false);

onMounted(() => {
    fetchReviews();
    checkEligibility();
});

const checkEligibility = async () => {
    try {
        const res = await axios.get(`/products/${props.productId}/review-eligibility`);
        eligibility.value = res.data;
    } catch (e) {
        eligibility.value = { can_review: false, reason: 'unauthorized' };
    }
};

const fetchReviews = async () => {
    try {
        const res = await axios.get(`/products/${props.productId}/reviews`);
        const raw = res.data.data || [];
        comments.value = raw.map(r => ({
            id: r.id,
            user: r.user?.name || "Anonymous",
            avatar: r.user?.profile_photo_url || `https://ui-avatars.com/api/?name=${r.user?.name}&background=random`,
            rating: r.rating,
            verified: r.is_verified_purchase,
            text: r.comment,
            time: new Date(r.created_at).toLocaleDateString(), 
            images: r.images ? JSON.parse(r.images) : [],
            likes: 0,
            action: null,
            replies: []
        }));
    } catch (error) {
        console.error(error);
    }
};

// -------------------------
// 🧮 COMPUTED LOGIC
// -------------------------
const avgRating = computed(() => {
    if (!comments.value.length) return 0;
    const total = comments.value.reduce((sum, c) => sum + Number(c.rating), 0);
    return total / comments.value.length;
});

const getStarCount = (star) => comments.value.filter(c => Math.round(c.rating) === star).length;

const getStarPercent = (star) => {
    if (!comments.value.length) return 0;
    return (getStarCount(star) / comments.value.length) * 100;
};

const filteredComments = computed(() => {
    if (currentFilter.value === '5') return comments.value.filter(c => Math.round(c.rating) === 5);
    if (currentFilter.value === 'image') return comments.value.filter(c => c.images.length > 0);
    return comments.value;
});

const formatMentions = (text) => {
    return text.replace(/@(\w+)/g, `<span style="color:#1890ff; font-weight:500;">@$1</span>`);
};

// -------------------------
// ⚡ ACTIONS
// -------------------------
const newComment = ref({ text: "", rating: 5, images: [] });
const submitComment = async () => {
    if (!newComment.value.rating) return message.warning("Please select a rating");
    
    submitting.value = true;
    const formData = new FormData();
    formData.append("product_id", props.productId);
    formData.append("rating", newComment.value.rating);
    formData.append("comment", newComment.value.text || '');

    // Note: Image upload logic needs backend integration with file storage
    // For now, we'll just handle the text/rating
    
    try {
        const res = await axios.post("/products/reviews", {
            product_id: props.productId,
            rating: newComment.value.rating,
            comment: newComment.value.text
        });
        
        message.success("Review posted!");
        fetchReviews(); // Refresh list
        checkEligibility(); // Refresh eligibility (now it should be false because already reviewed)
        
        // Reset
        newComment.value = { text: "", rating: 5, images: [] };
    } catch (error) {
        message.error(error.response?.data?.message || "Failed to post review.");
    } finally {
        submitting.value = false;
    }
};

const toggleLike = async (comment) => {
    try {
        const res = await axios.post(`/reviews/${comment.id}/like`);
        if (res.data.liked) {
            comment.action = "liked";
            comment.likes++;
        } else {
            comment.action = null;
            comment.likes--;
        }
    } catch (error) {
        message.error("Login to like this review");
    }
};

// Reply Logic
const replyTo = ref(null);
const replyText = ref("");
const openReply = (c) => replyTo.value = c.id;
const cancelReply = () => replyTo.value = null;
const submitReply = async (commentId) => {
    if (!replyText.value) return message.warning("Please write something");
    
    try {
        await axios.post("/reviews/reply", {
            review_id: commentId,
            reply: replyText.value
        });
        
        message.success("Reply posted!");
        replyText.value = "";
        replyTo.value = null;
        fetchReviews(); // Refresh
    } catch (error) {
        message.error("Failed to post reply. Please login.");
    }
};

// Edit/Delete Logic
const editingComment = ref(null);
const editForm = ref({ text: "", rating: 0 });

const startEdit = (c) => {
    editingComment.value = c.id;
    editForm.value = { text: c.text, rating: c.rating };
};
const cancelEdit = () => editingComment.value = null;
const saveEdit = (id) => {
    const c = comments.value.find(c => c.id === id);
    c.text = editForm.value.text;
    c.rating = editForm.value.rating;
    editingComment.value = null;
    message.success("Review updated");
};
const deleteComment = (id) => {
    comments.value = comments.value.filter(c => c.id !== id);
    message.success("Review deleted");
};
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

.review-container {
    max-width: 800px;
    margin: 0 auto;
    font-family: 'Inter', sans-serif;
    color: #333;
}

.not-eligible-card {
    border-radius: 12px;
    margin-bottom: 24px;
    background: v-bind('isDarkMode ? "rgba(30,41,59,0.3)" : "#fafafa"') !important;
    border: 1px dashed #ddd !important;
}

/* 📊 Summary Card */
.summary-card {
    margin-bottom: 20px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.03);
}
.rating-score {
    margin-bottom: 5px;
}
.score-num {
    font-size: 42px;
    font-weight: 700;
    color: #333;
    line-height: 1;
}
.score-total {
    font-size: 16px;
    color: #999;
}
.total-reviews {
    color: #666;
    margin-top: 5px;
    font-size: 13px;
}
.star-row {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 4px;
    font-size: 13px;
}
.star-label { min-width: 45px; color: #666; }
.star-count { min-width: 30px; text-align: right; color: #999; }

.filter-bar {
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid #f0f0f0;
    display: flex;
    align-items: center;
    gap: 15px;
}
.filter-label { font-weight: 600; font-size: 13px; }

/* ✍️ Write Review */
.write-review-card {
    border-radius: 12px;
    margin-bottom: 24px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.03);
}
.form-layout {
    display: flex;
    gap: 16px;
}
.form-content {
    flex: 1;
}
.rating-input {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 12px;
    font-weight: 500;
}
.review-textarea {
    margin-bottom: 12px;
    border-radius: 8px;
}
.upload-area :deep(.ant-upload-select-picture-card) {
    width: 80px;
    height: 80px;
    border-radius: 8px;
    background: #fafafa;
}
.form-actions {
    text-align: right;
    margin-top: 10px;
}

/* 💬 Comment Item */
.comment-item {
    display: flex;
    gap: 16px;
    padding: 20px 0;
    border-bottom: 1px solid #f0f0f0;
}
.comment-item:last-child { border-bottom: none; }

.comment-avatar { flex-shrink: 0; }
.comment-body { flex: 1; }

.comment-header {
    display: flex;
    justify-content: space-between;
    margin-bottom: 4px;
}
.username {
    font-weight: 600;
    font-size: 14px;
    margin-right: 8px;
}
.verified-badge {
    color: #52c41a;
    font-size: 11px;
    display: inline-flex;
    align-items: center;
    gap: 3px;
}
.comment-time {
    color: #999;
    font-size: 12px;
}
.mini-stars { font-size: 12px; margin-bottom: 6px; }

.comment-text {
    font-size: 14px;
    line-height: 1.5;
    color: #444;
    margin-bottom: 10px;
}

/* Images */
.review-images {
    display: flex;
    gap: 8px;
    margin-bottom: 10px;
}
.review-thumb :deep(.ant-image-img) {
    border-radius: 6px;
    object-fit: cover;
    height: 80px;
    border: 1px solid #eee;
}

/* Actions */
.comment-actions {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 13px;
    color: #666;
}
.action-btn {
    cursor: pointer;
    transition: color 0.2s;
    display: flex;
    align-items: center;
    gap: 4px;
}
.action-btn:hover { color: #1890ff; }
.action-btn.active { color: #1890ff; }
.divider { color: #ddd; margin: 0 4px; }
.action-more { color: #999; }

/* Replies */
.reply-input-box {
    margin-top: 12px;
    background: #f9f9f9;
    padding: 10px;
    border-radius: 8px;
}
.reply-actions {
    margin-top: 8px;
    text-align: right;
    display: flex;
    justify-content: flex-end;
    gap: 8px;
}

.replies-container {
    margin-top: 12px;
    border-left: 2px solid #eee;
    padding-left: 16px;
}
.reply-item {
    background: #f9f9f9;
    padding: 10px 12px;
    border-radius: 8px;
    margin-bottom: 8px;
    font-size: 13px;
}
.reply-item.seller-reply {
    background: #f0f7ff; /* Light blue for seller */
    border: 1px solid #d6e4ff;
}
.reply-header {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 4px;
}
.reply-user { font-weight: 600; }
.seller-tag { font-size: 10px; line-height: 18px; }
.reply-time { font-size: 11px; color: #999; margin-left: auto; }
</style>
