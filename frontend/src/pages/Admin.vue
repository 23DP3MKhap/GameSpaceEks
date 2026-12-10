<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import axios from '../plugins/axios'
import { auth } from '../plugins/userinfo'
import { useRouter } from 'vue-router'

const router = useRouter()

const users = ref(emptyPage())
const games = ref(emptyPage())
const reviews = ref(emptyPage())
const reports = ref(emptyPage())
const accessDenied = ref(false)

const reportStatus = ref('new')

const reportTypes = {
    review: 'Atsauksme',
    discussion: 'Diskusijas tēma',
    discussion_message: 'Diskusijas ziņojums',
    user: 'Profils',
    list: 'Saraksts',
}

const reportReasons = {
    spam: 'Surogātpasts',
    offensive: 'Aizskarošs saturs',
    inappropriate_image: 'Nepiemērots attēls',
    spoiler: 'Spoileris',
    other: 'Cits',
}

const reportPreviews = {
    review: (target) => `${target.title}: ${target.content}`,
    discussion: (target) => target.title,
    discussion_message: (target) => target.content,
    user: (target) => target.bio || 'Bez apraksta',
    list: (target) => target.description ? `${target.title}: ${target.description}` : target.title,
}

const reportLinks = {
    review: (target) => `/Game/${target.game_id}`,
    discussion: (target) => `/Discussion/${target.id}`,
    discussion_message: (target) => `/Discussion/${target.discussion_id}`,
    user: (target) => `/User/${target.id}/Profile`,
    list: (target) => `/List/${target.id}`,
}

const decisionNotice = 'Sūdzību iesniedzējiem tiks nosūtīts e-pasts ar lēmumu.'

const userSearch = ref('')
const userStatus = ref(null)
const userPhrase = computed(() => userSearch.value.trim())

let searchTimeout = null

const editUserDialog = ref(false)
const editGameDialog = ref(false)
const editReviewDialog = ref(false)

const editingUser = ref({})
const editingGame = ref({})
const editingReview = ref({})

const userError = ref('')
const gameError = ref('')
const reviewError = ref('')

const confirmDialog = ref(false)
const confirmAction = ref(null)
const confirmMessage = ref('')
const confirmError = ref('')

onMounted(async () => {
    if (!auth.user || auth.user.role !== 'admin') {
        accessDenied.value = true
        return
    }
    await Promise.all([loadReports(), loadUsers(), loadGames(), loadReviews()])
})

watch(userPhrase, () => {
    clearTimeout(searchTimeout)
    searchTimeout = setTimeout(() => loadUsers(1), 500)
})

watch(userStatus, () => loadUsers(1))

watch(reportStatus, () => loadReports(1))

function emptyPage() {
    return { data: [], total: 0, current_page: 1, last_page: 1 }
}

async function loadPage(url, table, page, filters = {}) {
    const { data } = await axios.get(url, { params: { page, ...filters } })
    if (page > data.last_page) {
        return loadPage(url, table, data.last_page, filters)
    }
    table.value = data
}

async function loadUsers(page = users.value.current_page) {
    await loadPage('/api/admin/users', users, page, { search: userPhrase.value, status: userStatus.value })
}

async function loadGames(page = games.value.current_page) {
    await loadPage('/api/admin/games', games, page)
}

async function loadReviews(page = reviews.value.current_page) {
    await loadPage('/api/admin/reviews', reviews, page)
}

async function loadReports(page = reports.value.current_page) {
    await loadPage('/api/admin/reports', reports, page, { status: reportStatus.value })
}

function reportAuthor(report) {
    return report.target_type === 'user' ? report.target : report.target?.user
}

function openEditUser(user) {
    editingUser.value = { ...user }
    userError.value = ''
    editUserDialog.value = true
}

async function saveUser() {
    userError.value = ''
    try {
        await axios.put(`/api/admin/users/${editingUser.value.id}`, editingUser.value)
    } catch (error) {
        userError.value = error.response?.status === 403
            ? error.response.data.message
            : 'Neizdevās saglabāt. Pārbaudi ievadītos datus.'
        return
    }
    editUserDialog.value = false
    await Promise.all([loadUsers(), loadReviews()])
}

function openEditGame(game) {
    editingGame.value = { ...game }
    gameError.value = ''
    editGameDialog.value = true
}

async function saveGame() {
    gameError.value = ''
    try {
        await axios.put(`/api/admin/games/${editingGame.value.id}`, editingGame.value)
    } catch {
        gameError.value = 'Neizdevās saglabāt. Pārbaudi ievadītos datus.'
        return
    }
    editGameDialog.value = false
    await Promise.all([loadGames(), loadReviews()])
}

function openEditReview(review) {
    editingReview.value = { ...review }
    reviewError.value = ''
    editReviewDialog.value = true
}

async function saveReview() {
    reviewError.value = ''
    try {
        await axios.put(`/api/admin/reviews/${editingReview.value.id}`, editingReview.value)
    } catch (error) {
        reviewError.value = error.response?.status === 422
            ? 'Virsrakstam jābūt no 1 līdz 50 rakstzīmēm, tekstam no 10 līdz 500 rakstzīmēm.'
            : 'Neizdevās saglabāt. Mēģini vēlreiz.'
        return
    }
    editReviewDialog.value = false
    await loadReviews()
}

function confirm(message, action) {
    confirmMessage.value = message
    confirmAction.value = action
    confirmError.value = ''
    confirmDialog.value = true
}

async function runConfirm() {
    confirmError.value = ''
    try {
        await confirmAction.value()
    } catch (error) {
        confirmError.value = [403, 409].includes(error.response?.status)
            ? error.response.data.message
            : 'Neizdevās izpildīt darbību.'
        return
    }
    confirmDialog.value = false
}

async function deleteUser(id) {
    await axios.delete(`/api/admin/users/${id}`)
    await Promise.all([loadUsers(), loadReviews()])
}

async function setBanned(id, banned) {
    await axios.post(`/api/admin/users/${id}/${banned ? 'ban' : 'unban'}`)
    await loadUsers()
}

async function setHidden(id, hidden) {
    await axios.post(`/api/admin/games/${id}/${hidden ? 'hide' : 'show'}`)
    await loadGames()
}

async function refreshGame(id) {
    await axios.post(`/api/admin/games/${id}/refresh`)
    await Promise.all([loadGames(), loadReviews()])
}

async function deleteGame(id) {
    await axios.delete(`/api/admin/games/${id}`)
    await Promise.all([loadGames(), loadReviews()])
}

async function deleteReview(id) {
    await axios.delete(`/api/admin/reviews/${id}`)
    await loadReviews()
}

async function deleteUserCollection(userId) {
    await axios.delete(`/api/admin/users/${userId}/collection`)
}

async function deleteUserAvatar(user) {
    await axios.delete(`/api/admin/users/${user.id}/avatar`)
    user.avatar_url = null
    await loadUsers()
}

async function resolveReports(report, decision) {
    await axios.post('/api/admin/reports/resolve', {
        target_type: report.target_type,
        target_id: report.target_id,
        decision,
    })
    await Promise.all([loadReports(), loadUsers(), loadReviews()])
}
</script>

<template>
    <div class="page">
        <div v-if="accessDenied" class="wrapper">
            <h1 class="admin-title">Piekļuve liegta</h1>
        </div>
        <div v-else class="wrapper">
            <h1 class="admin-title">Administratora Panelis</h1>

            <v-expansion-panels variant="accordion" class="panels">

                <v-expansion-panel>
                    <v-expansion-panel-title class="panel-title">
                        Sūdzības <span class="count">{{ reports.total }}</span>
                    </v-expansion-panel-title>
                    <v-expansion-panel-text class="panel-text">
                        <div class="filters">
                            <div class="edit-field">
                                <label for="report-status" class="edit-label">Statuss</label>
                                <select id="report-status" v-model="reportStatus" class="edit-input">
                                    <option value="new">Jaunas</option>
                                    <option value="approved">Apstiprinātas</option>
                                    <option value="rejected">Noraidītas</option>
                                </select>
                            </div>
                        </div>
                        <div v-if="reports.total === 0" class="empty-state">Nav sūdzību</div>
                        <div v-else class="table-wrap">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Veids</th>
                                        <th>Saturs</th>
                                        <th>Autors</th>
                                        <th>Sūdzības</th>
                                        <th>Iemesli</th>
                                        <th v-if="reportStatus === 'new'">Darbības</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="report in reports.data" :key="`${report.target_type}:${report.target_id}`">
                                        <td>{{ reportTypes[report.target_type] }}</td>
                                        <td class="content-cell">
                                            <a v-if="report.target" class="user-link" @click="router.push(reportLinks[report.target_type](report.target))">
                                                {{ reportPreviews[report.target_type](report.target) }}
                                            </a>
                                            <span v-else class="muted">Saturs jau dzēsts</span>
                                        </td>
                                        <td>{{ reportAuthor(report)?.username || '-' }}</td>
                                        <td>{{ report.reports_count }}</td>
                                        <td>
                                            <div v-for="(count, reason) in report.reasons" :key="reason">
                                                {{ reportReasons[reason] }}<span v-if="count > 1" class="muted"> × {{ count }}</span>
                                            </div>
                                            <div v-for="(comment, index) in report.comments" :key="index" class="report-comment">
                                                “{{ comment }}”
                                            </div>
                                        </td>
                                        <td v-if="reportStatus === 'new'" class="actions">
                                            <button v-if="!report.target" class="btn-edit" @click="confirm(`Saturs jau ir dzēsts. Apstiprināt sūdzības? ${decisionNotice}`, () => resolveReports(report, 'delete_content'))">Apstiprināt</button>
                                            <button v-else-if="report.target_type === 'user'" class="btn-delete" @click="confirm(`Notīrīt lietotāja ${report.target.username} profila aprakstu un attēlu? ${decisionNotice}`, () => resolveReports(report, 'delete_content'))">Notīrīt profilu</button>
                                            <button v-else class="btn-delete" @click="confirm(`Dzēst saturu (${reportTypes[report.target_type].toLowerCase()})? ${decisionNotice}`, () => resolveReports(report, 'delete_content'))">Dzēst saturu</button>
                                            <button v-if="report.target" class="btn-warn" @click="confirm(`Bloķēt lietotāju ${reportAuthor(report).username}? ${decisionNotice}`, () => resolveReports(report, 'ban_author'))">Bloķēt autoru</button>
                                            <button class="btn-edit" @click="confirm(`Noraidīt sūdzības? ${decisionNotice}`, () => resolveReports(report, 'reject'))">Noraidīt</button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <v-pagination
                            v-if="reports.last_page > 1"
                            class="pagination"
                            density="compact"
                            :total-visible="7"
                            :length="reports.last_page"
                            :model-value="reports.current_page"
                            @update:model-value="loadReports"
                        ></v-pagination>
                    </v-expansion-panel-text>
                </v-expansion-panel>

                <v-expansion-panel>
                    <v-expansion-panel-title class="panel-title">
                        Lietotāji <span class="count">{{ users.total }}</span>
                    </v-expansion-panel-title>
                    <v-expansion-panel-text class="panel-text">
                        <div class="filters">
                            <div class="edit-field filter-search">
                                <label for="user-search" class="edit-label">Segvārds vai e-pasts</label>
                                <input id="user-search" v-model="userSearch" class="edit-input" maxlength="50" placeholder="Piemēram, anna">
                            </div>
                            <div class="edit-field">
                                <label for="user-status" class="edit-label">Statuss</label>
                                <select id="user-status" v-model="userStatus" class="edit-input">
                                    <option :value="null">Visi</option>
                                    <option value="active">Aktīvs</option>
                                    <option value="banned">Bloķēts</option>
                                </select>
                            </div>
                        </div>
                        <div v-if="users.total === 0" class="empty-state">Neviens lietotājs neatbilst meklēšanai</div>
                        <div v-else class="table-wrap">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Vārds</th>
                                        <th>E-pasts</th>
                                        <th>Loma</th>
                                        <th>Statuss</th>
                                        <th>Darbības</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="user in users.data" :key="user.id">
                                        <td>
                                            <a class="user-link" @click="router.push(`/User/${user.id}/Profile`)">
                                                {{ user.id }}
                                            </a>
                                        </td>
                                        <td>{{ user.username }}</td>
                                        <td>{{ user.email }}</td>
                                        <td>
                                            <span class="badge" :class="user.role === 'admin' ? 'role-admin' : 'role-user'">
                                                {{ user.role }}
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge" :class="user.is_banned ? 'status-banned' : 'status-active'">
                                                {{ user.is_banned ? 'Bloķēts' : 'Aktīvs' }}
                                            </span>
                                        </td>
                                        <td class="actions">
                                            <button class="btn-edit" @click="openEditUser(user)">Rediģēt</button>
                                            <button class="btn-warn" @click="confirm(`Notīrīt kolekciju lietotājam ${user.username}`, () => deleteUserCollection(user.id))">Notīrīt Kolekciju</button>
                                            <button v-if="user.is_banned" class="btn-edit" @click="confirm(`Atbloķēt lietotāju ${user.username}`, () => setBanned(user.id, false))">Atbloķēt</button>
                                            <button v-else class="btn-warn" @click="confirm(`Bloķēt lietotāju ${user.username}`, () => setBanned(user.id, true))">Bloķēt</button>
                                            <button class="btn-delete" @click="confirm(`Dzēst lietotāju ${user.username}`, () => deleteUser(user.id))">Dzēst</button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <v-pagination
                            v-if="users.last_page > 1"
                            class="pagination"
                            density="compact"
                            :total-visible="7"
                            :length="users.last_page"
                            :model-value="users.current_page"
                            @update:model-value="loadUsers"
                        ></v-pagination>
                    </v-expansion-panel-text>
                </v-expansion-panel>

                <v-expansion-panel>
                    <v-expansion-panel-title class="panel-title">
                        Spēles <span class="count">{{ games.total }}</span>
                    </v-expansion-panel-title>
                    <v-expansion-panel-text class="panel-text">
                        <div class="table-wrap">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nosaukums</th>
                                        <th>Izstrādātājs</th>
                                        <th>Izdevējs</th>
                                        <th>Statuss</th>
                                        <th>Darbības</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="game in games.data" :key="game.id">
                                        <td>{{ game.id }}</td>
                                        <td>{{ game.title }}</td>
                                        <td>{{ game.developer || '-' }}</td>
                                        <td>{{ game.publisher || '-' }}</td>
                                        <td>
                                            <span class="badge" :class="game.is_hidden ? 'status-banned' : 'status-active'">
                                                {{ game.is_hidden ? 'Paslēpta' : 'Redzama' }}
                                            </span>
                                        </td>
                                        <td class="actions">
                                            <button class="btn-edit" @click="openEditGame(game)">Rediģēt</button>
                                            <button class="btn-edit" @click="confirm(`Atjaunināt spēles ${game.title} datus no IGDB? Manuāli veiktās izmaiņas tiks pārrakstītas.`, () => refreshGame(game.id))">Atjaunināt</button>
                                            <button v-if="game.is_hidden" class="btn-edit" @click="confirm(`Rādīt spēli ${game.title} katalogā?`, () => setHidden(game.id, false))">Rādīt</button>
                                            <button v-else class="btn-warn" @click="confirm(`Paslēpt spēli ${game.title} no kataloga?`, () => setHidden(game.id, true))">Paslēpt</button>
                                            <button class="btn-delete" @click="confirm(`Dzēst spēli ${game.title}? Tiks dzēsti arī visi ar to saistītie kolekciju ieraksti, atsauksmes, sarakstu ieraksti un diskusijas.`, () => deleteGame(game.id))">Dzēst</button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <v-pagination
                            v-if="games.last_page > 1"
                            class="pagination"
                            density="compact"
                            :total-visible="7"
                            :length="games.last_page"
                            :model-value="games.current_page"
                            @update:model-value="loadGames"
                        ></v-pagination>
                    </v-expansion-panel-text>
                </v-expansion-panel>

                <v-expansion-panel>
                    <v-expansion-panel-title class="panel-title">
                        Atsauksmes <span class="count">{{ reviews.total }}</span>
                    </v-expansion-panel-title>
                    <v-expansion-panel-text class="panel-text">
                        <div class="table-wrap">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Lietotājs</th>
                                        <th>Spēle</th>
                                        <th>Virsraksts</th>
                                        <th>Saturs</th>
                                        <th>Darbības</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="review in reviews.data" :key="review.id">
                                        <td>{{ review.id }}</td>
                                        <td>{{ review.user?.username || '-' }}</td>
                                        <td>{{ review.game?.title || '-' }}</td>
                                        <td>{{ review.title }}</td>
                                        <td class="content-cell">{{ review.content }}</td>
                                        <td class="actions">
                                            <button class="btn-edit" @click="openEditReview(review)">Rediģēt</button>
                                            <button class="btn-delete" @click="confirm(`Dzēst atsauksmi no ${review.user?.username}?`, () => deleteReview(review.id))">Dzēst</button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <v-pagination
                            v-if="reviews.last_page > 1"
                            class="pagination"
                            density="compact"
                            :total-visible="7"
                            :length="reviews.last_page"
                            :model-value="reviews.current_page"
                            @update:model-value="loadReviews"
                        ></v-pagination>
                    </v-expansion-panel-text>
                </v-expansion-panel>

            </v-expansion-panels>
        </div>

        <v-dialog max-width="480" v-model="editUserDialog">
            <v-card class="dialog">
                <v-card-title class="v-card-title">Rediģēt Lietotāju</v-card-title>
                <v-card-text class="v-card-text">
                    <div class="edit-field">
                        <label class="edit-label">Vārds</label>
                        <input class="edit-input" maxlength="20" v-model="editingUser.username">
                    </div>
                    <div class="edit-field">
                        <label class="edit-label">E-pasts</label>
                        <input class="edit-input" maxlength="50" v-model="editingUser.email">
                    </div>
                    <div class="edit-field">
                        <label class="edit-label">Biogrāfija</label>
                        <textarea class="edit-input edit-textarea" maxlength="250" v-model="editingUser.bio"></textarea>
                    </div>
                    <div v-if="editingUser.avatar_url" class="edit-field">
                        <label class="edit-label">Profila attēls</label>
                        <div class="edit-avatar">
                            <img :src="editingUser.avatar_url" class="edit-avatar-img" alt="Profila attēls">
                            <button class="btn-delete" @click="confirm(`Noņemt profila attēlu lietotājam ${editingUser.username}`, () => deleteUserAvatar(editingUser))">Noņemt attēlu</button>
                        </div>
                    </div>
                    <div class="edit-field">
                        <label class="edit-label">Loma</label>
                        <select class="edit-input" v-model="editingUser.role">
                            <option value="user">Lietotājs</option>
                            <option value="admin">Administrators</option>
                        </select>
                    </div>
                    <div v-if="userError" class="form-error">{{ userError }}</div>
                </v-card-text>
                <v-card-actions>
                    <v-spacer></v-spacer>
                    <v-btn class="v-dialog-button" @click="editUserDialog = false">
                        <p class="v-btn-text">Atcelt</p>
                    </v-btn>
                    <v-btn class="v-dialog-button btn-save" @click="saveUser">
                        <p class="v-btn-text">Saglabāt</p>
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <v-dialog max-width="480" v-model="editGameDialog">
            <v-card class="dialog">
                <v-card-title class="v-card-title">Rediģēt Spēli</v-card-title>
                <v-card-text class="v-card-text">
                    <div class="edit-field">
                        <label class="edit-label">Nosaukums</label>
                        <input class="edit-input" maxlength="100" v-model="editingGame.title">
                    </div>
                    <div class="edit-field">
                        <label class="edit-label">Izstrādātājs</label>
                        <input class="edit-input" maxlength="50" v-model="editingGame.developer">
                    </div>
                    <div class="edit-field">
                        <label class="edit-label">Izdevējs</label>
                        <input class="edit-input" maxlength="50" v-model="editingGame.publisher">
                    </div>
                    <div class="edit-field">
                        <label class="edit-label">Iznākšanas Datums</label>
                        <input class="edit-input" type="date" v-model="editingGame.release_date">
                    </div>
                    <div class="edit-field">
                        <label class="edit-label">Vāka URL</label>
                        <input class="edit-input" maxlength="250" v-model="editingGame.cover_url">
                    </div>
                    <div class="edit-field">
                        <label class="edit-label">Apraksts</label>
                        <textarea class="edit-input edit-textarea" maxlength="1000" v-model="editingGame.description"></textarea>
                    </div>
                    <div v-if="gameError" class="form-error">{{ gameError }}</div>
                </v-card-text>
                <v-card-actions>
                    <v-spacer></v-spacer>
                    <v-btn class="v-dialog-button" @click="editGameDialog = false">
                        <p class="v-btn-text">Atcelt</p>
                    </v-btn>
                    <v-btn class="v-dialog-button btn-save" @click="saveGame">
                        <p class="v-btn-text">Saglabāt</p>
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <v-dialog max-width="480" v-model="editReviewDialog">
            <v-card class="dialog">
                <v-card-title class="v-card-title">Rediģēt Atsauksmi</v-card-title>
                <v-card-text class="v-card-text">
                    <div class="edit-field">
                        <label class="edit-label">Virsraksts</label>
                        <input class="edit-input" maxlength="50" v-model="editingReview.title">
                    </div>
                    <div class="edit-field">
                        <label class="edit-label">Saturs</label>
                        <textarea class="edit-input edit-textarea" maxlength="500" v-model="editingReview.content"></textarea>
                    </div>
                    <div v-if="reviewError" class="form-error">{{ reviewError }}</div>
                </v-card-text>
                <v-card-actions>
                    <v-spacer></v-spacer>
                    <v-btn class="v-dialog-button" @click="editReviewDialog = false">
                        <p class="v-btn-text">Atcelt</p>
                    </v-btn>
                    <v-btn class="v-dialog-button btn-save" @click="saveReview">
                        <p class="v-btn-text">Saglabāt</p>
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <v-dialog max-width="400" v-model="confirmDialog">
            <v-card class="dialog">
                <v-card-title class="v-card-title">Apstiprināt</v-card-title>
                <v-card-text class="v-card-text">
                    {{ confirmMessage }}
                    <div v-if="confirmError" class="form-error">{{ confirmError }}</div>
                </v-card-text>
                <v-card-actions>
                    <v-spacer></v-spacer>
                    <v-btn class="v-dialog-button" @click="confirmDialog = false">
                        <p class="v-btn-text">Atcelt</p>
                    </v-btn>
                    <v-btn class="v-dialog-button btn-delete-confirm" @click="runConfirm">
                        <p class="v-btn-text">Apstiprināt</p>
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </div>
</template>

<style scoped>
.page {
    min-height: 100vh;
    background: #0a0a0a;
    color: #e8e8e8;
}

.wrapper {
    max-width: 1100px;
    margin: 0 auto;
    padding: 40px 24px;
}

.admin-title {
    font-size: 22px;
    font-weight: 500;
    color: #f5f5f5;
    margin-bottom: 24px;
}

.panels {
    background: transparent;
}

.panel-title {
    background: #111 !important;
    color: #eee !important;
    font-size: 13px;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.08em;
}

.count {
    margin-left: 10px;
    font-size: 11px;
    color: #555;
}

.panel-text {
    background: #0d0d0d !important;
    color: #ccc !important;
}

.filters {
    display: flex;
    gap: 12px;
    margin-bottom: 8px;
}

.filter-search {
    flex: 1;
    max-width: 320px;
}

.empty-state {
    padding: 24px 12px;
    font-size: 12px;
    color: #555;
}

.table-wrap {
    overflow-x: auto;
}

.table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12px;
}

.table th {
    text-align: left;
    padding: 10px 12px;
    color: #555;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    border-bottom: 1px solid #1a1a1a;
}

.table td {
    padding: 10px 12px;
    color: #ccc;
    border-bottom: 1px solid #111;
}

.table tr:hover td {
    background: #141414;
}

.content-cell {
    max-width: 200px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.muted {
    color: #555;
}

.report-comment {
    max-width: 240px;
    margin-top: 4px;
    font-size: 11px;
    color: #777;
    overflow-wrap: anywhere;
}

.pagination {
    margin-top: 16px;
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

.actions {
    display: flex;
    gap: 8px;
    align-items: center;
}

.user-link {
    color: #4a9eff;
    cursor: pointer;
    font-size: 12px;
    text-decoration: none;
}

.user-link:hover {
    text-decoration: underline;
}

.btn-edit {
    background: transparent;
    border: 1px solid #2a2a2a;
    border-radius: 5px;
    color: #888;
    font-size: 11px;
    padding: 3px 10px;
    cursor: pointer;
    transition: color 0.15s, border-color 0.15s;
}

.btn-edit:hover {
    color: #fff;
    border-color: #444;
}

.btn-warn {
    background: transparent;
    border: 1px solid rgba(255, 180, 0, 0.2);
    border-radius: 5px;
    color: #ffb400;
    font-size: 11px;
    padding: 3px 10px;
    cursor: pointer;
    opacity: 0.7;
    transition: opacity 0.15s;
}

.btn-warn:hover {
    opacity: 1;
}

.btn-delete {
    background: transparent;
    border: 1px solid rgba(255, 85, 85, 0.2);
    border-radius: 5px;
    color: #ff5555;
    font-size: 11px;
    padding: 3px 10px;
    cursor: pointer;
    opacity: 0.7;
    transition: opacity 0.15s;
}

.btn-delete:hover {
    opacity: 1;
}

.badge {
    font-size: 10px;
    padding: 2px 7px;
    border-radius: 4px;
    font-weight: 500;
}

.role-admin {
    background: rgba(74, 158, 255, 0.12);
    color: #4a9eff;
    border: 1px solid rgba(74, 158, 255, 0.2);
}

.role-user {
    background: rgba(255, 255, 255, 0.05);
    color: #666;
    border: 1px solid rgba(255, 255, 255, 0.08);
}

.status-active {
    background: rgba(80, 200, 120, 0.12);
    color: #50c878;
    border: 1px solid rgba(80, 200, 120, 0.2);
}

.status-banned {
    background: rgba(255, 85, 85, 0.12);
    color: #ff5555;
    border: 1px solid rgba(255, 85, 85, 0.2);
}

.dialog {
    background-color: #000;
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
    background-color: #000;
    border-radius: 10px;
    border: 1px solid rgba(255, 255, 255, 0.14);
    min-width: 70px;
}

.v-btn-text {
    color: white;
    font-size: 10px;
    margin: 0;
}

.btn-save {
    border-color: rgba(74, 158, 255, 0.3);
    color: #4a9eff;
}

.btn-delete-confirm {
    border-color: rgba(255, 85, 85, 0.3);
    color: #ff5555;
}

.edit-field {
    display: flex;
    flex-direction: column;
    gap: 5px;
    margin-bottom: 14px;
}

.edit-label {
    font-size: 11px;
    color: #555;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.edit-input {
    background: rgba(255, 255, 255, 0.04);
    border: 1px solid #222;
    border-radius: 6px;
    color: #eee;
    font-size: 13px;
    padding: 8px 10px;
    outline: none;
    transition: border-color 0.15s;
    font-family: inherit;
}

.edit-input:focus {
    border-color: #444;
}

.edit-textarea {
    resize: none;
    min-height: 80px;
}

.edit-avatar {
    display: flex;
    align-items: center;
    gap: 12px;
}

.edit-avatar-img {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    object-fit: cover;
}

.form-error {
    font-size: 12px;
    margin-top: 6px;
    color: #ff5f5f;
}
</style>