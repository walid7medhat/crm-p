<template>
    <!-- Lead Comments List: only show when there are comments -->
    <div v-if="groupedComments.length > 0" class=" bg-white p-3 radius-12 shadow-sm mt-3 ">
        <div class="modal-header-custom d-flex justify-content-between align-items-center pb-9 mb-3 border-bottom">
        <div class="d-flex align-items-center gap-2">
            <span class="modal-title">Lead Comments</span>
        </div>
        </div>
        <div class="activity-timeline">
            <div 
                v-for="(group, groupIndex) in groupedComments" 
                :key="groupIndex"
                class="activity-group"
            >
                <!-- Timeline Line -->
                <div 
                    class="timeline-line"
                    :class="{ 'last-group': groupIndex === groupedComments.length - 1 }"
                ></div>
                
                <!-- Date Header -->
                <div class="timeline-date-header">
                    <div class="timeline-indicator-wrapper">
                        <div 
                            class="timeline-icon timeline-icon-orange"
                        >
                            <iconify-icon 
                                icon="lucide:message-square-text" 
                                class="timeline-icon-content"
                            ></iconify-icon>
                        </div>
                    </div>
                    <div class="date-header-text">{{ group.dateLabel }}</div>
                </div>

                <!-- Comment Cards -->
                <div class="activity-cards-wrapper">
                    <div 
                        v-for="(comment, commentIndex) in group.comments" 
                        :key="comment.id || commentIndex"
                        class="comment-card-item"
                    >
                        <!-- Comment Header -->
                        <div class="comment-card-header">
                            <span class="comment-label">
                                Comment
                                <span v-if="comment.deletedAt" class="comment-deleted-badge">Soft deleted</span>
                            </span>
                            <div class="comment-header-right">
                                <button
                                    v-if="hasArabic(comment.comment)"
                                    type="button"
                                    class="comment-translate-btn"
                                    :class="{ active: stateFor(comment)?.visible && stateFor(comment)?.text }"
                                    :title="stateFor(comment)?.visible && stateFor(comment)?.text ? 'Hide translation' : 'Translate to English'"
                                    :disabled="stateFor(comment)?.loading"
                                    @click="toggleTranslation(comment)"
                                >
                                    <iconify-icon
                                        :icon="stateFor(comment)?.loading ? 'lucide:loader-2' : 'lucide:languages'"
                                        class="comment-translate-icon"
                                        :class="{ spinning: stateFor(comment)?.loading }"
                                    ></iconify-icon>
                                </button>
                                <span class="comment-time">{{ comment.time }}</span>
                                <div
                                    class="comment-avatar-hover-anchor"
                                    @mouseenter="activeHoverUserId = comment.id"
                                    @mouseleave="activeHoverUserId = null"
                                     @click="openPersonProfile(props.lead, comment.userId, $event)"
                                >
                                    <img 
                                        v-if="comment.userAvatar" 
                                        :src="comment.userAvatar" 
                                        class="comment-user-avatar"
                                        alt="User"
                                        :title="comment.userName"
                                    />
                                    <div v-else class="comment-user-avatar-placeholder">
                                        <iconify-icon icon="lucide:user" class="comment-avatar-icon"></iconify-icon>
                                    </div>
                                    <transition name="person-card-pop">
                                        <div v-if="activeHoverUserId === comment.id" class="person-hover-card">
                                            <div class="person-hover-head">
                                                <img
                                                    v-if="comment.userAvatar"
                                                    :src="comment.userAvatar"
                                                    alt=""
                                                    class="person-hover-avatar"
                                                />
                                                <div v-else class="person-hover-avatar person-hover-avatar-fallback">
                                                    <iconify-icon icon="lucide:user" class="comment-avatar-icon"></iconify-icon>
                                                </div>
                                                <div>
                                                    <div class="person-hover-name">{{ comment.userName || '—' }}</div>
                                                    <div class="person-hover-role">{{ comment.userRole || 'Team Member' }}</div>
                                                </div>
                                            </div>
                                            <div class="person-hover-line">
                                                <span>Reports To</span>
                                                <b>{{ comment.userParentName || 'Not specified' }}</b>
                                            </div>
                                            <div class="person-hover-line">
                                                <span>Branch</span>
                                                <b>{{ comment.userBranchName || 'Not specified' }}</b>
                                            </div>
                                        </div>
                                    </transition>
                                </div>
                            </div>
                        </div>

                        <!-- Comment Body -->
                        <div class="comment-card-body">
                            <div class="comment-content-wrapper">
                                <div class="comment-icon-square">
                                    <iconify-icon 
                                        icon="lucide:message-square-text" 
                                        class="comment-icon-content"
                                    ></iconify-icon>
                                </div>
                                <div
                                    class="comment-text bitrix-rich-text"
                                    v-html="formatCommentHtml(comment.comment)"
                                ></div>
                            </div>

                            <!-- English translation -->
                            <div
                                v-if="stateFor(comment)?.visible && (stateFor(comment).text || stateFor(comment).error)"
                                class="comment-translation"
                            >
                                <div class="comment-translation-label">
                                    <iconify-icon icon="lucide:languages"></iconify-icon>
                                    Translated to English
                                </div>
                                <div
                                    v-if="stateFor(comment).text"
                                    class="comment-translation-text bitrix-rich-text"
                                    dir="ltr"
                                    v-html="formatCommentHtml(stateFor(comment).text)"
                                ></div>
                                <div v-else class="comment-translation-error">{{ stateFor(comment).error }}</div>
                            </div>

                            <!-- Attachments Section -->
                            <div v-if="comment.attachments && comment.attachments.length > 0" class="comment-attachments">
                                <div 
                                    v-for="(attachment, attIndex) in comment.attachments" 
                                    :key="attIndex"
                                    class="attachment-item"
                                >
                                    <div class="attachment-left">
                                        <iconify-icon icon="lucide:file-text" class="attachment-file-icon"></iconify-icon>
                                        <div class="attachment-info">
                                            <div class="attachment-name">{{ attachment.file_name || attachment.name }}</div>
                                            <div class="attachment-size">{{ formatFileSize(attachment.file_size || attachment.size) }}</div>
                                        </div>
                                    </div>
                                    <div class="attachment-actions">
                                        <button class="attachment-action-btn" @click="downloadAttachment(attachment)">
                                            <iconify-icon icon="lucide:download" class="attachment-action-icon"></iconify-icon>
                                        </button>
                                        <button class="attachment-action-btn delete-btn" @click="deleteAttachment(comment, attachment, attIndex)">
                                            <iconify-icon icon="lucide:trash-2" class="attachment-action-icon delete-icon"></iconify-icon>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Replies -->
                        <div v-if="comment.replies.length > 0" class="comment-replies">
                            <div
                                v-for="reply in comment.replies"
                                :key="reply.id"
                                class="comment-reply-item"
                            >
                                <div class="comment-reply-head">
                                    <img
                                        v-if="reply.userAvatar"
                                        :src="reply.userAvatar"
                                        class="comment-reply-avatar"
                                        alt=""
                                        @click="openPersonProfile(props.lead, reply.userId, $event)"
                                    />
                                    <div
                                        v-else
                                        class="comment-reply-avatar comment-user-avatar-placeholder"
                                        @click="openPersonProfile(props.lead, reply.userId, $event)"
                                    >
                                        <iconify-icon icon="lucide:user" class="comment-avatar-icon"></iconify-icon>
                                    </div>
                                    <span class="comment-reply-name">{{ reply.userName || '—' }}</span>
                                    <span v-if="reply.userRole" class="comment-reply-role">{{ reply.userRole }}</span>
                                    <span class="comment-reply-time">{{ reply.dateLabel === 'TODAY' ? '' : reply.dateLabel + ' · ' }}{{ reply.time }}</span>
                                    <span v-if="reply.deletedAt" class="comment-deleted-badge">Soft deleted</span>
                                    <button
                                        v-if="canDeleteComment(reply)"
                                        class="comment-kebab-btn ms-auto"
                                        title="Delete reply"
                                        @click="deleteComment(reply)"
                                    >
                                        <iconify-icon icon="lucide:trash-2" class="kebab-icon delete-icon"></iconify-icon>
                                    </button>
                                </div>
                                <div
                                    class="comment-reply-text comment-text bitrix-rich-text"
                                    v-html="formatCommentHtml(reply.comment)"
                                ></div>
                            </div>
                        </div>

                        <!-- Reply box -->
                        <div v-if="replyingTo === comment.id" class="comment-reply-box">
                            <textarea
                                v-model="replyText"
                                class="comment-reply-input"
                                rows="2"
                                placeholder="Write a reply..."
                                :disabled="replySubmitting"
                                @keydown.enter.exact.prevent="submitReply(comment)"
                                @keydown.esc="cancelReply"
                            ></textarea>
                            <div class="comment-reply-actions">
                                <button class="btn-reply-cancel" :disabled="replySubmitting" @click="cancelReply">Cancel</button>
                                <button
                                    class="btn-reply-send"
                                    :disabled="replySubmitting || !replyText.trim()"
                                    @click="submitReply(comment)"
                                >
                                    {{ replySubmitting ? 'Sending...' : 'Reply' }}
                                </button>
                            </div>
                        </div>

                        <!-- Comment Footer -->
                        <div class="comment-card-footer">
                            <div class="comment-footer-right">
                                <button
                                    v-if="comment.canReply && comment.id && !String(comment.id).startsWith('temp')"
                                    class="icon-btn d-flex align-items-center gap-2"
                                    @click="startReply(comment)"
                                >
                                    <iconify-icon icon="lucide:reply" class="icon-btn-icon"></iconify-icon>
                                    <span class="icon-btn-text">Reply</span>
                                </button>
                                <button
                                    v-if="canDeleteComment(comment)"
                                    class="comment-kebab-btn"
                                    title="Delete comment"
                                    @click="deleteComment(comment)"
                                >
                                    <iconify-icon icon="lucide:trash-2" class="kebab-icon delete-icon"></iconify-icon>
                                </button>
                                <!-- <button class="comment-kebab-btn" @click="showCommentMenu(comment)">
                                    <iconify-icon icon="lucide:more-vertical" class="kebab-icon"></iconify-icon>
                                </button> -->
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Show Older Link -->
            <div v-if="hasNextPage" class="show-older-wrapper">
                <button 
                    class="show-older-link" 
                    @click="loadOlderComments"
                    :disabled="loadingOlder"
                >
                    <iconify-icon icon="lucide:chevron-down" class="show-older-icon"></iconify-icon>
                    <span v-if="loadingOlder">Loading...</span>
                    <span v-else>Show older</span>
                </button>
            </div>
        </div>
    </div>
      <ProfilePopup 
        v-model="showProfilePopup"
        :user-id="profileUserId"
        @update:model-value="closeProfilePopup"
    />
</template>

<script setup>
import { ref, computed, watch, getCurrentInstance } from 'vue'
import api from '@/plugins/axios'
import Swal from 'sweetalert2'
import ProfilePopup from '../shared/ProfilePopup.vue'
import { formatBitrixRichText } from '@/utils/bitrixRichText'
import { useCommentTranslation } from '@/composables/useCommentTranslation'

const instance = getCurrentInstance()
const $showNotification = (message, type = 'info') => {
    if (instance?.appContext?.config?.globalProperties?.$showNotification) {
        instance.appContext.config.globalProperties.$showNotification(message, type)
    } else if (window.$showNotification) {
        window.$showNotification(message, type)
    } else {
        console.log(`${type}: ${message}`)
    }
}

const formatCommentHtml = (text) => formatBitrixRichText(text)
const { stateFor, toggleTranslation, hasArabic } = useCommentTranslation()

const props = defineProps({
    leadId: {
        type: [Number, String],
        default: null
    },
     key: {  
        type: Number,
        default: 0
    }
})

const emit = defineEmits(['comments-loaded'])

const comments = ref([])
const activeHoverUserId = ref(null)
const loading = ref(false)
const loadingOlder = ref(false)
const nextPageUrl = ref(null)
const hasNextPage = computed(() => !!nextPageUrl.value)



const showProfilePopup = ref(false)
const profileUserId = ref(null)
const profileTriggerType = ref(null)


const openPersonProfile = (lead, userId, event) => {
    if (event) event.stopPropagation()
    
    if (!userId) {
        console.warn('No user ID provided')
        return
    }
    
    profileUserId.value = userId
    showProfilePopup.value = true
}


// Format date to match image format
const formatDateLabel = (dateString) => {
    const date = new Date(dateString)
    const today = new Date()
    today.setHours(0, 0, 0, 0)
    
    const commentDate = new Date(date)
    commentDate.setHours(0, 0, 0, 0)
    
    if (commentDate.getTime() === today.getTime()) {
        return 'TODAY'
    }
    
    const months = ['JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC']
    const day = date.getDate()
    const month = months[date.getMonth()]
    const year = date.getFullYear()
    
    return `${day} ${month}, ${year}`
}

// Format time to match image format (e.g., "10:10 AM")
const formatTime = (dateString) => {
    const date = new Date(dateString)
    const hours = date.getHours()
    const minutes = date.getMinutes()
    const ampm = hours >= 12 ? 'PM' : 'AM'
    const displayHours = hours % 12 || 12
    const displayMinutes = minutes < 10 ? `0${minutes}` : minutes
    
    return `${displayHours}:${displayMinutes} ${ampm}`
}

// Format file size
const formatFileSize = (bytes) => {
    if (!bytes) return '0 Bytes'
    const k = 1024
    const sizes = ['Bytes', 'KB', 'MB', 'GB']
    const i = Math.floor(Math.log(bytes) / Math.log(k))
    return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i]
}

// Download attachment
const downloadAttachment = (attachment) => {
    console.log('Download attachment:', attachment)
    // Add download logic here
    if (attachment.file_url) {
        window.open(attachment.file_url, '_blank')
    }
}

// Delete attachment
const deleteAttachment = async (comment, attachment, attachmentIndex) => {
    if (!comment.id || !attachment.id) {
        console.error('Comment ID or Attachment ID is missing')
        $showNotification('Comment ID or Attachment ID is missing', 'error')
        return
    }
    
    // Get confirmation function from instance
    const $showConfirmation = instance?.appContext?.config?.globalProperties?.$showConfirmation || 
                              window.$showConfirmation
    
    if (!$showConfirmation) {
        console.error('Confirmation modal not available')
        return
    }
    
    // Show confirmation dialog
    const confirmed = await $showConfirmation({
        title: 'Delete Attachment',
        message: 'Are you sure you want to delete this attachment? This action cannot be undone.',
        confirmText: 'Delete',
        cancelText: 'Cancel',
        type: 'danger'
    })
    
    if (!confirmed) {
        return
    }
    
    try {
        // Call API to delete attachment
        await api.delete(`/leads/comments/${comment.id}/attachments/${attachment.id}`)
        
        // Remove attachment from the comment's attachments array
        const commentIndex = comments.value.findIndex(c => c.id === comment.id)
        if (commentIndex !== -1) {
            comments.value[commentIndex].attachments.splice(attachmentIndex, 1)
        }
        
        // Show success notification
        $showNotification('Attachment deleted successfully', 'success')
    } catch (error) {
        console.error('Error deleting attachment:', error)
        
        // Show error notification
        const errorMessage = error.response?.data?.message || 'Failed to delete attachment. Please try again.'
        $showNotification(errorMessage, 'error')
    }
}

// Delete-comment button: super_admin on any comment; branch_admin only on comments
// they wrote (the server enforces the same rule).
const deleteAccess = (() => {
    try {
        const user = JSON.parse(localStorage.getItem('user') || '{}') || {}
        const roles = user.roles || []
        return {
            any: roles.includes('super_admin'),
            own: roles.includes('branch_admin'),
            userId: Number(user.id) || 0,
        }
    } catch {
        return { any: false, own: false, userId: 0 }
    }
})()

const canDeleteComment = (c) => {
    if (!c?.id || String(c.id).startsWith('temp')) return false
    if (deleteAccess.any) return true
    return deleteAccess.own && deleteAccess.userId > 0 && Number(c.userId) === deleteAccess.userId
}

/**
 * Ask soft vs hard delete. Resolves true = hard, false = soft, null = cancelled.
 */
const askDeleteType = async (alreadySoftDeleted = false) => {
    // Already soft deleted → the only thing left is a permanent delete.
    if (alreadySoftDeleted) {
        const result = await Swal.fire({
            title: 'Delete permanently?',
            text: 'This comment is already soft deleted. Hard delete removes it and its attachments permanently.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Hard delete',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#DC2626',
        })
        return result.isConfirmed ? true : null
    }

    const result = await Swal.fire({
        title: 'Delete comment',
        html: '<b>Soft delete</b>: hides the comment, it can be restored later.<br>'
            + '<b>Hard delete</b>: removes the comment and its attachments permanently.',
        icon: 'warning',
        showConfirmButton: true,
        showDenyButton: true,
        showCancelButton: true,
        confirmButtonText: 'Soft delete',
        denyButtonText: 'Hard delete',
        cancelButtonText: 'Cancel',
        confirmButtonColor: 'var(--color-primary)',
        denyButtonColor: '#DC2626',
    })
    if (result.isDenied) return true
    if (result.isConfirmed) return false
    return null
}

// Super admin / branch admin: delete any comment on the lead
const deleteComment = async (comment) => {
    const hard = await askDeleteType(!!comment.deletedAt)
    if (hard === null) return

    try {
        await api.delete(`/leads/comments/${comment.id}/admin-delete`, { params: hard ? { force: 1 } : {} })
        // A reply lives inside its parent's `replies`; a top-level comment in `comments`.
        const parent = comment.parentId ? comments.value.find(c => c.id === comment.parentId) : null
        const list = parent ? parent.replies : comments.value
        if (hard) {
            const idx = list.findIndex(c => c.id === comment.id)
            if (idx !== -1) list.splice(idx, 1)
        } else {
            // Admins still see soft-deleted comments (same as after a reload) — just flag it.
            const target = list.find(c => c.id === comment.id)
            if (target) target.deletedAt = new Date().toISOString()
        }
        emitCommentsLoaded()
        $showNotification(hard ? 'Comment permanently deleted' : 'Comment deleted (can be restored)', 'success')
    } catch (error) {
        console.error('Error deleting comment:', error)
        $showNotification(error.response?.data?.message || 'Failed to delete comment. Please try again.', 'error')
    }
}

// Show comment menu
const showCommentMenu = (comment) => {
    console.log('Show comment menu:', comment)
    // Add menu logic here
}

// ==================== Replies ====================
// Manager / any parent of the comment's author (and the author) can reply — the
// server decides and sends `can_reply` per comment.
const replyingTo = ref(null)
const replyText = ref('')
const replySubmitting = ref(false)

const startReply = (comment) => {
    if (replyingTo.value !== comment.id) {
        replyText.value = ''
    }
    replyingTo.value = comment.id
}

const cancelReply = () => {
    replyingTo.value = null
    replyText.value = ''
}

const submitReply = async (comment) => {
    const body = replyText.value.trim()
    if (!body || replySubmitting.value) return

    try {
        replySubmitting.value = true
        const formData = new FormData()
        formData.append('lead_id', props.leadId)
        formData.append('comment', body)
        formData.append('parent_id', comment.id)

        const response = await api.post('/leads/add/new/comments', formData, {
            headers: { 'Content-Type': 'multipart/form-data' }
        })
        const saved = response.data?.data
        if (saved) {
            const target = comments.value.find(c => c.id === comment.id)
            if (target) target.replies.push(transformComment(saved))
        }
        cancelReply()
        $showNotification('Reply added', 'success')
    } catch (error) {
        console.error('Error saving reply:', error)
        $showNotification(error.response?.data?.message || 'Failed to add reply. Please try again.', 'error')
    } finally {
        replySubmitting.value = false
    }
}

// Transform comment data
const transformComment = (comment) => {
    return {
        id: comment.id,
        parentId: comment.parent_id || null,
        canReply: !!comment.can_reply,
        replies: Array.isArray(comment.replies) ? comment.replies.map(transformComment) : [],
        comment: comment.comment,
        time: formatTime(comment.created_at),
        dateLabel: formatDateLabel(comment.created_at),
        userAvatar: comment.user_avatar,
         userId: comment.user_id,
        userName: comment.user_name,
        userRole: comment.user_position || (comment.user_role_name ? formatRoleName(comment.user_role_name) : null),
        userParentName: comment.user_parent_name || null,
        userBranchName: comment.user_branch_name || null,
        attachments: comment.attachments || [],
        mentions: comment.mentions || [],
        mentioned_users: comment.mentioned_users || [],
        created_at: comment.created_at,
        updated_at: comment.updated_at,
        deletedAt: comment.deleted_at || null
    }
}

const formatRoleName = (role) => {
    if (!role) return ''
    return String(role).replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase())
}

// Group comments by date
const groupedComments = computed(() => {
    const groups = {}
    
    comments.value.forEach(comment => {
        const dateKey = comment.dateLabel
        
        if (!groups[dateKey]) {
            groups[dateKey] = {
                dateLabel: dateKey,
                type: dateKey === 'TODAY' ? 'today' : 'past',
                comments: []
            }
        }
        
        groups[dateKey].comments.push(comment)
    })
    
    // Convert to array and sort by date (newest first)
    return Object.values(groups).sort((a, b) => {
        if (a.dateLabel === 'TODAY') return -1
        if (b.dateLabel === 'TODAY') return 1
        return new Date(b.dateLabel) - new Date(a.dateLabel)
    })
})

const emitCommentsLoaded = () => {
    emit('comments-loaded', comments.value.map((comment) => ({ comment: comment.comment })))
}

// Fetch comments from API (first page)
const fetchComments = async () => {
    if (!props.leadId) {
        return
    }
    
    try {
        loading.value = true
        const response = await api.get(`/leads/${props.leadId}/comments`)
        
        // Handle paginated response
        const responseData = response.data
        const commentsData = responseData.data || []
        
        // Transform comments to match the expected structure
        comments.value = commentsData.map(transformComment)
        
        // Store pagination info
        nextPageUrl.value = responseData.links?.next || null
        emitCommentsLoaded()
    } catch (error) {
        console.error('Error fetching comments:', error)
        comments.value = []
        nextPageUrl.value = null
    } finally {
        loading.value = false
    }
}

// Load older comments (next page)
const loadOlderComments = async () => {
    if (!nextPageUrl.value || loadingOlder.value) {
        return
    }
    
    try {
        loadingOlder.value = true
        
        // Handle both absolute and relative URLs
        let apiPath = nextPageUrl.value
        try {
            // If it's an absolute URL, extract the path after /api
            const url = new URL(nextPageUrl.value)
            let pathname = url.pathname
            
            // Remove /api prefix if it exists (since baseURL already includes /api)
            if (pathname.startsWith('/api')) {
                pathname = pathname.substring(4) // Remove '/api'
            }
            
            apiPath = pathname + url.search
        } catch (e) {
            // If it's already a relative path, use it as is
            apiPath = nextPageUrl.value
        }
        
        // Fetch next page
        const response = await api.get(apiPath)
        const responseData = response.data
        const commentsData = responseData.data || []
        
        // Transform and append new comments
        const newComments = commentsData.map(transformComment)
        comments.value = [...comments.value, ...newComments]
        
        // Update pagination info
        nextPageUrl.value = responseData.links?.next || null
        emitCommentsLoaded()
    } catch (error) {
        console.error('Error loading older comments:', error)
    } finally {
        loadingOlder.value = false
    }
}

// Watch for leadId changes - reset pagination and fetch first page
watch(() => props.leadId, (newLeadId) => {
    if (newLeadId) {
        // Reset pagination state
        comments.value = []
        nextPageUrl.value = null
        loadingOlder.value = false
        // Fetch first page
        fetchComments()
    } else {
        // Clear comments if no leadId
        comments.value = []
        nextPageUrl.value = null
    }
}, { immediate: true })

// Method to add a new comment to the list
const addComment = (newComment) => {
    if (!newComment) return

    if (newComment._removeTempId) {
        comments.value = comments.value.filter((c) => String(c.id) !== String(newComment._removeTempId))
        return
    }

    if (newComment._replaceTempId) {
        const idx = comments.value.findIndex((c) => String(c.id) === String(newComment._replaceTempId))
        const transformedComment = transformComment(newComment)
        if (idx !== -1) {
            comments.value.splice(idx, 1, transformedComment)
        } else {
            comments.value.unshift(transformedComment)
        }
        emitCommentsLoaded()
        return
    }

    // Transform the new comment to match the expected structure
    const transformedComment = transformComment(newComment)
    
    // Add to the beginning of the comments array (newest first)
    comments.value.unshift(transformedComment)
    emitCommentsLoaded()
}

// Expose the method for parent component to call
defineExpose({
    addComment
})
</script>

<style scoped>
/* Lead Activity Timeline Styles */
.lead-activity-section {
    margin-top: 20px;
}

.lead-activity-title {
    font-size: 14px;
    font-weight: 600;
    color: #0B0736;
    margin-bottom: 12px;
}

.activity-timeline {
    position: relative;
    max-height: none;
    overflow: visible;
    z-index: 1;
}

.activity-group {
    margin-bottom: 20px;
    position: relative;
    overflow: visible;
}

.timeline-date-header {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    margin-bottom: 12px;
    position: relative;
}

.timeline-indicator-wrapper {
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: center;
    width: 20px;
    flex-shrink: 0;
}

.modal-title {
    font-size: 14px;
    font-weight: 400;
    color: #0B0736;
}

.timeline-icon {
    width: 20px;
    height: 20px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 2;
    position: relative;
}

.timeline-icon-orange {
    background: var(--gradient-primary) !important;
}

.timeline-icon-content {
    font-size: 10px;
    color: #fff;
}

.timeline-line {
    position: absolute;
    top: 20px;
    left: 10px;
    width: 1px;
    background: #E5E7EB;
    bottom: 0;
    z-index: 1;
}

.date-header-text {
    font-size: 12px;
    font-weight: 500;
    color: #666666;
    padding-top: 2px;
}

.activity-cards-wrapper {
    margin-left: 32px;
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.comment-card-item {
    background: #fff;
    border-radius: 12px;
    box-shadow: 0px 2px 8px rgba(0, 0, 0, 0.08);
    padding: 12px;
    border: 1px solid #F4F4F4;
    overflow: visible;
}

.comment-card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
    overflow: visible;
}

.comment-label {
    font-size: 13px;
    font-weight: 400;
    color: #666666;
    font-family: var(--deal-font, 'Montserrat', sans-serif);
}

.comment-header-right {
    display: flex;
    align-items: center;
    gap: 8px;
    overflow: visible;
    position: relative;
    z-index: 2;
}

.comment-time {
    font-size: 12px;
    font-weight: 400;
    color: #999999;
    font-family: var(--deal-font, 'Montserrat', sans-serif);
}

.comment-user-avatar {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    object-fit: cover;
    border: 1px solid #E5E7EB;
}

.comment-user-avatar-placeholder {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: #F3F4F6;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1px solid #E5E7EB;
}

.comment-avatar-hover-anchor {
    position: relative;
    overflow: visible;
    z-index: 3;
}

.person-card-pop-enter-active,
.person-card-pop-leave-active {
    transition: opacity 0.14s ease, transform 0.14s ease;
}

.person-card-pop-enter-from,
.person-card-pop-leave-to {
    opacity: 0;
    transform: translateY(4px) scale(0.98);
}

.person-hover-card {
    position: absolute;
    bottom: calc(100% + 8px);
    right: 0;
    top: auto;
    left: auto;
    transform: none;
    width: 188px;
    z-index: 3000;
    border-radius: 11px;
    border: 1px solid #eadff0;
    background: #ffffff;
    box-shadow: 0 12px 28px rgba(76, 29, 110, 0.16);
    backdrop-filter: none;
    padding: 8px 9px 7px;
}

.person-hover-head {
    display: flex;
    align-items: center;
    gap: 7px;
    margin-bottom: 6px;
    min-width: 0;
}

.person-hover-avatar {
    width: 24px;
    height: 24px;
    border-radius: 999px;
    object-fit: cover;
    flex-shrink: 0;
    box-shadow: 0 0 0 2px #f4e9f8;
}

.person-hover-avatar-fallback {
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f1f5f9;
}

.person-hover-name {
    font-size: 12px;
    font-weight: 700;
    color: #1c1424;
    line-height: 1.15;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.person-hover-role {
    margin-top: 1px;
    font-size: 10px;
    font-weight: 600;
    color: var(--color-primary);
    line-height: 1.15;
}

.person-hover-line {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    font-size: 10px;
    padding-top: 4px;
    margin-top: 4px;
    border-top: 1px solid #f3eaf6;
}

.person-hover-line span {
    color: #94a3b8;
    font-weight: 600;
    flex-shrink: 0;
}

.person-hover-line b {
    color: #1c1424;
    font-weight: 700;
    text-align: right;
    max-width: 108px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.comment-avatar-icon {
    font-size: 14px;
    color: #9CA3AF;
}

.icon-btn-icon {
    font-size: 16px;
    color: #979797;
}

.icon-btn-text {
    font-size: 13px;
    font-weight: 400;
    color: #979797;
    white-space: nowrap;
}

.comment-card-body {
    margin-bottom: 16px;
}

.comment-content-wrapper {
    display: flex;
    align-items: flex-start;
    gap: 12px;
}

.comment-icon-square {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    background: #FFF6E6;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.comment-icon-content {
    font-size: 16px;
    color: var(--color-primary);
}

.comment-text {
    font-size: 13px;
    font-weight: 400;
    color: #333333;
    line-height: 1.5;
    flex: 1;
    font-family: var(--deal-font, 'Montserrat', sans-serif);
    word-break: break-word;
    overflow-wrap: anywhere;
}

.comment-text.bitrix-rich-text :deep(.bitrix-rich-link),
.comment-text.bitrix-rich-text .bitrix-rich-link {
    color: #2563eb;
    text-decoration: underline;
    text-decoration-color: #2563eb;
    word-break: break-all;
}

.comment-text.bitrix-rich-text :deep(.bitrix-rich-link:hover),
.comment-text.bitrix-rich-text .bitrix-rich-link:hover {
    color: #1d4ed8;
    text-decoration: none;
}

.comment-attachments {
    margin-top: 12px;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.attachment-item {
    background: #fff;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    padding: 12px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.attachment-left {
    display: flex;
    align-items: center;
    gap: 12px;
    flex: 1;
}

.attachment-file-icon {
    font-size: 20px;
    color: #64748B;
    flex-shrink: 0;
}

.attachment-info {
    flex: 1;
}

.attachment-name {
    font-size: 13px;
    font-weight: 500;
    color: #333333;
    margin-bottom: 4px;
    font-family: var(--deal-font, 'Montserrat', sans-serif);
}

.attachment-size {
    font-size: 12px;
    font-weight: 400;
    color: #999999;
    font-family: var(--deal-font, 'Montserrat', sans-serif);
}

.attachment-actions {
    display: flex;
    align-items: center;
    gap: 8px;
}

.attachment-action-btn {
    background: transparent;
    border: none;
    padding: 4px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 4px;
    transition: all 0.2s;
}

.attachment-action-btn:hover {
    background: #F1F5F9;
}

.attachment-action-icon {
    font-size: 16px;
    color: #64748B;
}

.attachment-action-btn.delete-btn .attachment-action-icon.delete-icon {
    color: #DC2626;
}

.comment-card-footer {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    padding-top: 12px;
    border-top: 1px solid #F1F5F9;
}

.comment-footer-btn {
    background: #fff;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    padding: 6px 12px;
    display: flex;
    align-items: center;
    gap: 6px;
    cursor: pointer;
    font-size: 13px;
    font-weight: 400;
    color: #333333;
    transition: all 0.2s;
    font-family: var(--deal-font, 'Montserrat', sans-serif);
}

.comment-footer-btn:hover {
    background: #F8FAFC;
    border-color: #CBD5E1;
}

.footer-btn-icon {
    font-size: 14px;
    color: #3B82F6;
}

.footer-btn-icon.pin-icon {
    color: #3B82F6;
}

.comment-footer-right {
    display: flex;
    align-items: center;
    gap: 8px;
}

.comment-kebab-btn {
    background: transparent;
    border: none;
    padding: 4px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 4px;
    transition: all 0.2s;
}

.comment-kebab-btn:hover {
    background: #F1F5F9;
}

.kebab-icon {
    font-size: 16px;
    color: #64748B;
}

.kebab-icon.delete-icon {
    color: #DC2626;
}

.comment-translate-btn {
    background: transparent;
    border: none;
    padding: 3px;
    border-radius: 6px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background 0.2s;
}

.comment-translate-btn:hover:not(:disabled),
.comment-translate-btn.active {
    background: #F3EAF7;
}

.comment-translate-btn:disabled {
    cursor: wait;
}

.comment-translate-icon {
    font-size: 15px;
    color: var(--color-primary);
}

.comment-translate-icon.spinning {
    animation: comment-translate-spin 0.9s linear infinite;
}

@keyframes comment-translate-spin {
    to { transform: rotate(360deg); }
}

.comment-translation {
    margin: 10px 0 0 44px;
    padding: 8px 10px;
    border-left: 3px solid var(--color-primary);
    border-radius: 6px;
    background: #FAF7FC;
}

.comment-translation-label {
    display: flex;
    align-items: center;
    gap: 4px;
    font-size: 11px;
    font-weight: 500;
    color: var(--color-primary);
    margin-bottom: 4px;
}

.comment-translation-text {
    font-size: 13px;
    color: #333333;
    line-height: 1.5;
    text-align: left;
    word-break: break-word;
    overflow-wrap: anywhere;
    font-family: var(--deal-font, 'Montserrat', sans-serif);
}

.comment-translation-error {
    font-size: 12px;
    color: #DC2626;
}

.comment-deleted-badge {
    margin-left: 6px;
    padding: 1px 8px;
    border-radius: 999px;
    background: #FEE2E2;
    color: #B91C1C;
    font-size: 11px;
    font-weight: 500;
}

/* Replies */
.comment-replies {
    margin: 0 0 12px 44px;
    padding-left: 12px;
    border-left: 2px solid #F1F5F9;
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.comment-reply-item {
    background: #F8FAFC;
    border-radius: 10px;
    padding: 8px 10px;
}

.comment-reply-head {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
    margin-bottom: 4px;
}

.comment-reply-avatar {
    width: 22px;
    height: 22px;
    border-radius: 50%;
    object-fit: cover;
    cursor: pointer;
}

.comment-reply-name {
    font-size: 12px;
    font-weight: 600;
    color: #0B0736;
}

.comment-reply-role {
    font-size: 10px;
    font-weight: 600;
    color: var(--color-primary);
}

.comment-reply-time {
    font-size: 11px;
    color: #999999;
}

.comment-reply-text {
    font-size: 13px;
    padding-left: 28px;
}

.comment-reply-box {
    margin: 0 0 12px 44px;
    border: 1px solid #E2E8F0;
    border-radius: 10px;
    padding: 8px;
}

.comment-reply-input {
    width: 100%;
    border: none;
    outline: none;
    resize: vertical;
    font-size: 13px;
    color: #333333;
    font-family: var(--deal-font, 'Montserrat', sans-serif);
}

.comment-reply-actions {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    margin-top: 6px;
}

.btn-reply-cancel,
.btn-reply-send {
    border: none;
    padding: 4px 16px;
    border-radius: 100px;
    font-size: 13px;
    cursor: pointer;
}

.btn-reply-cancel {
    background: #F4F4F4;
    color: #0B0736;
}

.btn-reply-send {
    background: var(--gradient-primary);
    color: #ffffff;
}

.btn-reply-send:disabled,
.btn-reply-cancel:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.icon-btn {
    background: transparent;
    border: none;
    padding: 4px;
    border-radius: 8px;
    cursor: pointer;
}

.icon-btn:hover {
    background: #F1F5F9;
}

.show-older-wrapper {
    margin-left: 32px;
    margin-top: 6px;
    padding-top: 12px;
}

.show-older-link {
    background: transparent;
    border: none;
    display: flex;
    align-items: center;
    gap: 5px;
    cursor: pointer;
    font-size: 12px;
    font-weight: 400;
    color: #3B82F6;
    padding: 0;
    transition: all 0.2s;
}

.show-older-link:hover:not(:disabled) {
    color: #2563EB;
}

.show-older-link:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.show-older-icon {
    font-size: 12px;
    color: inherit;
}

@media (max-width: 768px) {
    .bg-white.p-3.radius-12.shadow-sm.mt-3,
    .lead-comment-list {
        margin-top: 0 !important;
        padding: 12px 10px !important;
        border-radius: 16px !important;
        border: 1px solid rgba(var(--color-primary-rgb), 0.12);
        background:
            radial-gradient(120% 80% at 0% 0%, rgba(var(--color-primary-rgb), 0.07) 0%, transparent 55%),
            linear-gradient(180deg, #ffffff 0%, #faf8fc 100%) !important;
        box-shadow:
            0 1px 0 rgba(255, 255, 255, 0.95) inset,
            0 10px 24px rgba(var(--color-primary-rgb), 0.1) !important;
    }

    .modal-header-custom {
        border-bottom: 0 !important;
        margin-bottom: 10px !important;
        padding-bottom: 0 !important;
    }

    .modal-title {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 13px !important;
        font-weight: 800 !important;
        color: var(--color-text-primary, #171717) !important;
    }

    .modal-title::before {
        content: '';
        width: 8px;
        height: 8px;
        border-radius: 3px;
        background: var(--gradient-primary);
        box-shadow: 0 0 0 3px rgba(var(--color-primary-rgb), 0.16);
        transform: rotate(45deg);
    }

    .comment-card-item {
        border-radius: 14px !important;
        border: 1px solid rgba(255, 255, 255, 0.75) !important;
        background: linear-gradient(145deg, #ffffff 0%, #f7f4fa 100%) !important;
        box-shadow:
            0 1px 0 rgba(255, 255, 255, 0.95) inset,
            0 8px 16px rgba(15, 23, 42, 0.06) !important;
        padding: 10px 12px !important;
    }

    .comment-label {
        font-weight: 800;
        color: var(--color-text-primary, #171717);
    }

    .comment-icon-square {
        border-radius: 10px !important;
        background: var(--gradient-primary) !important;
        box-shadow:
            0 1px 0 rgba(255, 255, 255, 0.3) inset,
            0 5px 12px rgba(var(--color-primary-rgb), 0.28) !important;
    }

    .timeline-icon.timeline-icon-orange {
        background: var(--gradient-primary) !important;
        box-shadow:
            0 0 0 3px rgba(var(--color-primary-rgb), 0.16),
            0 4px 10px rgba(var(--color-primary-rgb), 0.3);
    }

    .timeline-line {
        background: linear-gradient(
            180deg,
            rgba(var(--color-primary-rgb), 0.45) 0%,
            rgba(var(--color-primary-rgb), 0.12) 100%
        ) !important;
        width: 3px !important;
        box-shadow: 0 0 8px rgba(var(--color-primary-rgb), 0.2);
    }
}
</style>
