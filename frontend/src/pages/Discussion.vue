<script setup>
    import { ref, computed, onMounted } from 'vue'
    import { useRoute, useRouter } from 'vue-router'
    import axios from '../plugins/axios'
    import { auth } from '../plugins/userinfo'
    import ReportDialog from '../components/ReportDialog.vue'

    const route = useRoute()
    const router = useRouter()

    const discussion = ref(null)
    const messages = ref(null)
    const loadError = ref('')
    const replyText = ref('')
    const replyError = ref('')
    const replyFieldError = ref('')
    const isSending = ref(false)
    const reportTarget = ref(null)
    const editDialog = ref(false)
    const editTarget = ref(null)
    const editText = ref('')
    const editError = ref('')
    const isSavingEdit = ref(false)
    const deleteDialog = ref(false)
    const deleteTarget = ref(null)
    const deleteError = ref('')
    const isDeleting = ref(false)

    const isAdmin = computed(() => auth.user?.role === 'admin')

    const fieldErrors = {
        title: 'Nosaukumam jābūt no 1 līdz 100 rakstzīmēm.',
        content: 'Ziņojumam jābūt no 1 līdz 1000 rakstzīmēm.',
    }

    onMounted(async () => {
        try {
            await loadMessages(1)
        } catch (error) {
            loadError.value = error.response?.status === 404
                ? 'Diskusija netika atrasta'
                : 'Neizdevās ielādēt diskusiju. Mēģini vēlreiz.'
        }
    })

    function formatDateTime(value) {
        const date = new Date(value)
        const pad = number => String(number).padStart(2, '0')
        return `${pad(date.getDate())}.${pad(date.getMonth() + 1)}.${date.getFullYear()} ${pad(date.getHours())}:${pad(date.getMinutes())}`
    }

    function countText(count, one, many) {
        const single = count % 10 === 1 && count % 100 !== 11
        return `${count} ${single ? one : many}`
    }

    function getBrowserId() {
        let id = localStorage.getItem('browser_id')
        if (!id) {
            id = crypto.randomUUID()
            localStorage.setItem('browser_id', id)
        }
        return id
    }

    async function loadMessages(page) {
        const visitor_id = auth.user ? null : getBrowserId()
        const response = await axios.get(`/api/discussions/${route.params.id}`, { params: { page, visitor_id } })
        discussion.value = response.data.discussion
        messages.value = response.data.messages
    }

    async function changePage(page) {
        await loadMessages(page)
        window.scrollTo({ top: 0 })
    }

    async function sendReply() {
        replyError.value = ''
        replyFieldError.value = ''
        isSending.value = true

        try {
            await axios.post(`/api/discussions/${discussion.value.id}/messages`, { content: replyText.value })
        } catch (error) {
            if (error.response?.status === 422) {
                replyFieldError.value = fieldErrors.content
            } else {
                replyError.value = 'Neizdevās publicēt ziņojumu. Mēģini vēlreiz.'
            }
            return
        } finally {
            isSending.value = false
        }

        replyText.value = ''
        await loadMessages(Math.ceil((messages.value.total + 1) / messages.value.per_page))
    }

    function openEdit(url, item, field) {
        editTarget.value = { url, item, field }
        editText.value = item[field]
        editError.value = ''
        editDialog.value = true
    }

    async function saveEdit() {
        const { url, item, field } = editTarget.value
        isSavingEdit.value = true
        editError.value = ''
        try {
            await axios.put(url, { [field]: editText.value })
            item[field] = editText.value.trim()
            editDialog.value = false
        } catch (error) {
            editError.value = error.response?.status === 422
                ? fieldErrors[field]
                : 'Neizdevās saglabāt. Mēģini vēlreiz.'
        } finally {
            isSavingEdit.value = false
        }
    }

    function openDeleteDiscussion() {
        deleteTarget.value = {
            url: `/api/admin/discussions/${discussion.value.id}`,
            title: 'Dzēst diskusiju?',
            text: `Diskusija „${discussion.value.title}“ un visi tās ziņojumi tiks neatgriezeniski dzēsti.`,
            onDeleted: () => router.push(`/Game/${discussion.value.game.id}`),
        }
        deleteError.value = ''
        deleteDialog.value = true
    }

    function openDeleteMessage(message) {
        const { current_page, data } = messages.value
        deleteTarget.value = {
            url: `/api/admin/messages/${message.id}`,
            title: 'Dzēst ziņojumu?',
            text: `Lietotāja ${message.user.username} ziņojums tiks neatgriezeniski dzēsts.`,
            onDeleted: () => loadMessages(data.length === 1 && current_page > 1 ? current_page - 1 : current_page),
        }
        deleteError.value = ''
        deleteDialog.value = true
    }

    async function confirmDelete() {
        isDeleting.value = true
        deleteError.value = ''
        try {
            await axios.delete(deleteTarget.value.url)
        } catch {
            deleteError.value = 'Neizdevās dzēst. Mēģini vēlreiz.'
            return
        } finally {
            isDeleting.value = false
        }
        deleteDialog.value = false
        await deleteTarget.value.onDeleted()
    }
</script>


<template>
    <div class="discussion-page">
        <div class="discussion-wrapper">
            <div v-if="loadError" class="page-message">{{ loadError }}</div>

            <v-progress-linear v-else-if="!discussion" indeterminate color="white"></v-progress-linear>

            <template v-else>
                <router-link :to="`/Game/${discussion.game.id}`" class="game-link">← {{ discussion.game.title }}</router-link>

                <h1 class="discussion-title">{{ discussion.title }}</h1>
                <div class="discussion-meta">
                    <router-link :to="`/User/${discussion.user.id}/Profile`" class="author-link">{{ discussion.user.username }}</router-link>
                    <span>· {{ formatDateTime(discussion.created_at) }}</span>
                    <span>· {{ countText(messages.total, 'ziņojums', 'ziņojumi') }}</span>
                    <span>· {{ countText(discussion.views_count, 'skatījums', 'skatījumi') }}</span>
                    <span v-if="isAdmin && discussion.user.id !== auth.user.id" class="admin-actions">
                        <button class="btn-action" @click="openEdit(`/api/admin/discussions/${discussion.id}`, discussion, 'title')">Rediģēt</button>
                        <button class="btn-action btn-action-delete" @click="openDeleteDiscussion">Dzēst</button>
                    </span>
                    <button v-else-if="auth.user && discussion.user.id !== auth.user.id" class="btn-report" @click="reportTarget = { type: 'discussion', id: discussion.id }">
                        Ziņot
                    </button>
                </div>

                <div class="messages">
                    <div v-for="message in messages.data" :key="message.id" class="message">
                        <img v-if="message.user.avatar_url" :src="message.user.avatar_url" class="message-avatar" alt="Lietotāja attēls" @error="$event.target.src = 'https://placehold.co/150/212121/white?text=U'">
                        <div v-else class="message-avatar message-avatar-placeholder">
                            {{ message.user.username[0].toUpperCase() }}
                        </div>

                        <div class="message-body">
                            <div class="message-header">
                                <router-link :to="`/User/${message.user.id}/Profile`" class="author-link">
                                    {{ message.user.username }}
                                </router-link>
                                <span v-if="message.user.id === discussion.user.id" class="message-badge">autors</span>
                                <span class="message-date">{{ formatDateTime(message.created_at) }}</span>
                                <span v-if="isAdmin && message.user.id !== auth.user.id" class="admin-actions">
                                    <button class="btn-action" @click="openEdit(`/api/admin/messages/${message.id}`, message, 'content')">Rediģēt</button>
                                    <button class="btn-action btn-action-delete" @click="openDeleteMessage(message)">Dzēst</button>
                                </span>
                                <button v-else-if="auth.user && message.user.id !== auth.user.id" class="btn-report" @click="reportTarget = { type: 'discussion_message', id: message.id }">
                                    Ziņot
                                </button>
                            </div>
                            <div class="message-text">{{ message.content }}</div>
                        </div>
                    </div>
                </div>

                <v-pagination
                    v-if="messages.last_page > 1"
                    class="pagination"
                    density="compact"
                    :total-visible="7"
                    :length="messages.last_page"
                    :model-value="messages.current_page"
                    @update:model-value="changePage"
                ></v-pagination>

                <div v-if="auth.user && auth.user.email_verified" class="panel reply-form">
                    <v-textarea v-model="replyText" label="Tava atbilde..." maxlength="1000" counter variant="outlined" density="compact"
                        rows="3" no-resize color="white" :error-messages="replyFieldError">
                    </v-textarea>
                    <div class="form-actions">
                        <v-btn class="btn-send" size="small" :loading="isSending" @click="sendReply">
                            Atbildēt
                        </v-btn>
                    </div>
                    <div v-if="replyError" class="form-error">{{ replyError }}</div>
                </div>

                <div v-else-if="auth.user" class="reply-notice">
                    Apstiprini savu e-pasta adresi, lai izmantotu šo funkciju
                </div>

                <div v-else class="reply-notice">
                    <router-link :to="{ path: '/Login', query: { notice: 'discussion' } }" class="notice-link">Piesakies</router-link>, lai atbildētu diskusijā
                </div>
            </template>
        </div>

        <v-dialog max-width="480" v-model="editDialog">
            <v-card class="dialog">
                <v-card-title class="v-card-title">{{ editTarget?.field === 'title' ? 'Rediģēt tēmu' : 'Rediģēt ziņojumu' }}</v-card-title>
                <v-card-text class="v-card-text">
                    <v-text-field v-if="editTarget?.field === 'title'" v-model="editText" label="Nosaukums" maxlength="100" counter
                        variant="outlined" density="compact" color="white">
                    </v-text-field>
                    <v-textarea v-else v-model="editText" label="Ziņojums" maxlength="1000" counter variant="outlined" density="compact"
                        rows="5" no-resize color="white">
                    </v-textarea>
                    <div v-if="editError" class="form-error">{{ editError }}</div>
                </v-card-text>
                <v-card-actions>
                    <v-spacer></v-spacer>
                    <v-btn class="v-dialog-button" @click="editDialog = false">
                        <p class="v-btn-text">Atcelt</p>
                    </v-btn>
                    <v-btn class="v-dialog-button btn-save" :loading="isSavingEdit" @click="saveEdit">
                        <p class="v-btn-text">Saglabāt</p>
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <v-dialog max-width="400" v-model="deleteDialog">
            <v-card class="dialog">
                <v-card-title class="v-card-title">{{ deleteTarget?.title }}</v-card-title>
                <v-card-text class="v-card-text">
                    {{ deleteTarget?.text }}
                    <div v-if="deleteError" class="form-error">{{ deleteError }}</div>
                </v-card-text>
                <v-card-actions>
                    <v-spacer></v-spacer>
                    <v-btn class="v-dialog-button" @click="deleteDialog = false">
                        <p class="v-btn-text">Atcelt</p>
                    </v-btn>
                    <v-btn class="v-dialog-button btn-delete-confirm" :loading="isDeleting" @click="confirmDelete">
                        <p class="v-btn-text">Dzēst</p>
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <ReportDialog v-model="reportTarget" />
    </div>
</template>


<style scoped>

:deep(.v-field__outline) {
    --v-field-border-opacity: 0.2;
}

:deep(.v-field) {
    color: #eee;
}

:deep(.v-label) {
    color: #666;
}

:deep(.v-counter) {
    color: #555;
}

:deep(.v-input__details) {
    padding-top: 2px;
    padding-bottom: 6px;
}

.discussion-page {
    min-height: 100vh;
    background: #0a0a0a;
    color: #e8e8e8;
}

.discussion-wrapper {
    max-width: 800px;
    margin: 0 auto;
    padding: 40px 24px 60px;
}

.page-message {
    text-align: center;
    color: #888;
    font-size: 15px;
    padding: 80px 0;
}

.game-link {
    display: inline-block;
    margin-bottom: 16px;
    font-size: 13px;
    color: #888;
    text-decoration: none;
    overflow-wrap: anywhere;
    transition: color 0.15s;
}

.game-link:hover {
    color: #4a9eff;
}

.discussion-title {
    font-size: 26px;
    font-weight: 500;
    line-height: 1.25;
    color: #f5f5f5;
    margin: 0 0 8px;
    overflow-wrap: anywhere;
}

.discussion-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
    font-size: 13px;
    color: #8f8f8f;
    margin-bottom: 24px;
}

.author-link {
    color: #fff;
    text-decoration: none;
    transition: color 0.15s;
}

.author-link:hover {
    color: #4a9eff;
}

.messages {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.message {
    display: flex;
    gap: 12px;
    padding: 12px;
    background: #111;
    border: 1px solid #181818;
    border-radius: 10px;
    min-width: 0;
}

.message-avatar {
    flex: 0 0 auto;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    object-fit: cover;
}

.message-avatar-placeholder {
    background: #222;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    font-weight: 500;
    color: #666;
}

.message-body {
    flex: 1;
    min-width: 0;
}

.message-header {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px;
    font-size: 13px;
    font-weight: 500;
    margin-bottom: 4px;
}

.message-badge {
    font-size: 10px;
    font-weight: 400;
    color: #4a9eff;
    border: 1px solid rgba(74, 158, 255, 0.3);
    border-radius: 4px;
    padding: 1px 5px;
}

.message-date {
    margin-left: auto;
    font-size: 12px;
    font-weight: 400;
    color: gray;
}

.btn-report {
    background: transparent;
    border: none;
    padding: 0;
    font-size: 12px;
    font-weight: 400;
    color: #666;
    cursor: pointer;
    transition: color 0.15s;
}

.btn-report:hover {
    color: #bbb;
}

.discussion-meta .btn-report,
.discussion-meta .admin-actions {
    margin-left: auto;
}

.admin-actions {
    display: flex;
    gap: 10px;
}

.btn-action {
    background: transparent;
    border: none;
    padding: 0;
    font-size: 12px;
    font-weight: 400;
    color: #666;
    cursor: pointer;
    transition: color 0.15s;
}

.btn-action:hover {
    color: #bbb;
}

.btn-action-delete:hover {
    color: #ff5f5f;
}

.dialog {
    background-color: rgb(0, 0, 0);
    border-radius: 12px;
    border: 1px solid rgba(255, 255, 255, 0.14);
}

.v-card-title {
    color: white;
}

.v-card-text {
    color: #b8b8b8;
}

.v-dialog-button {
    background-color: rgb(0, 0, 0);
    border-radius: 10px;
    border: 1px solid rgba(255, 255, 255, 0.14);
    min-width: 70px;
}

.v-dialog-button:hover {
    background-color: rgba(255, 255, 255, 0.06);
    border-color: rgba(255, 255, 255, 0.25);
    transition: background-color 0.15s, border-color 0.15s;
}

.v-btn-text {
    color: white;
    font-size: 10px;
    margin: 0;
}

.btn-save {
    border-color: rgba(74, 158, 255, 0.3);
}

.btn-save:hover {
    background-color: rgba(74, 158, 255, 0.1);
    border-color: rgba(74, 158, 255, 0.5);
}

.btn-delete-confirm {
    border-color: rgba(255, 95, 95, 0.3);
}

.btn-delete-confirm:hover {
    background-color: rgba(255, 95, 95, 0.12);
    border-color: rgba(255, 95, 95, 0.6);
}

.message-text {
    font-size: 14px;
    line-height: 1.6;
    color: #bbb;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}

.pagination {
    margin-top: 12px;
}

.pagination :deep(.v-pagination__item .v-btn),
.pagination :deep(.v-pagination__prev .v-btn),
.pagination :deep(.v-pagination__next .v-btn) {
    color: #888;
    font-size: 12px;
}

.pagination :deep(.v-pagination__item--is-active .v-btn) {
    color: #4a9eff;
    background: rgba(74, 158, 255, 0.12);
}

.panel {
    background: #111;
    border: 1px solid #1f1f1f;
    border-radius: 12px;
    padding: 16px;
}

.reply-form {
    margin-top: 24px;
}

.form-actions {
    display: flex;
    justify-content: flex-end;
}

.form-error {
    font-size: 12px;
    margin-top: 6px;
    color: #ff5f5f;
}

.btn-send {
    background: #333;
    color: #fff;
    text-transform: none;
    font-size: 12px;
}

.reply-notice {
    margin-top: 24px;
    padding: 16px;
    text-align: center;
    font-size: 13px;
    color: #888;
    background: #111;
    border: 1px solid #181818;
    border-radius: 10px;
}

.notice-link {
    color: #4a9eff;
    text-decoration: none;
}

.notice-link:hover {
    text-decoration: underline;
}

@media (max-width: 600px) {
    .discussion-wrapper {
        padding: 20px 14px 40px;
    }

    .discussion-title {
        font-size: 22px;
    }
}

</style>
