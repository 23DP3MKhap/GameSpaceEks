<script setup>
    import { ref, computed, watch } from 'vue'
    import axios from '../plugins/axios'

    const search = ref('')
    const result = ref(null)
    const isLoading = ref(false)
    const loadError = ref('')

    let timeout = null
    let lastRequestId = 0

    const phrase = computed(() => search.value.trim())

    const foundText = computed(() => {
        const count = result.value.total
        return isSingular(count) ? `Atrasts ${count} saraksts` : `Atrasti ${count} saraksti`
    })

    watch(phrase, (value) => {
        clearTimeout(timeout)
        lastRequestId++

        if (value.length < 2) {
            result.value = null
            loadError.value = ''
            isLoading.value = false
            return
        }

        isLoading.value = true
        timeout = setTimeout(() => loadLists(1), 500)
    })

    function isSingular(count) {
        return count % 10 === 1 && count % 100 !== 11
    }

    function gamesText(count) {
        return `${count} ${isSingular(count) ? 'spēle' : 'spēles'}`
    }

    function changePage(page) {
        window.scrollTo({ top: 0 })
        loadLists(page)
    }

    async function loadLists(page) {
        const requestId = ++lastRequestId
        isLoading.value = true

        try {
            const response = await axios.get('/api/lists/search', { params: { q: phrase.value, page } })

            if (requestId !== lastRequestId) return

            result.value = response.data
            loadError.value = ''
        } catch {
            if (requestId === lastRequestId) {
                loadError.value = 'Neizdevās ielādēt sarakstus. Mēģini vēlreiz.'
            }
        } finally {
            if (requestId === lastRequestId) {
                isLoading.value = false
            }
        }
    }
</script>


<template>
    <div class="lists-page">
        <div class="lists-wrapper">
            <h1 class="page-title">Publiskie saraksti</h1>

            <div class="search-field">
                <label for="list-search" class="search-label">Saraksta nosaukums</label>
                <input id="list-search" v-model="search" type="text" maxlength="100" placeholder="Piemēram, šausmu" class="search-input">
            </div>

            <v-progress-linear v-if="isLoading" indeterminate color="white" class="search-progress"></v-progress-linear>

            <div v-if="phrase.length === 0" class="page-hint">Ievadi saraksta nosaukumu, lai atrastu publiskos sarakstus.</div>
            <div v-else-if="phrase.length < 2" class="page-hint">Ievadi vismaz 2 rakstzīmes.</div>
            <div v-else-if="loadError" class="page-hint hint-error">{{ loadError }}</div>

            <template v-else-if="result">
                <div class="page-hint">{{ result.total ? foundText : 'Neviens saraksts netika atrasts.' }}</div>

                <div class="lists-grid">
                    <router-link v-for="list in result.data" :key="list.id" :to="`/List/${list.id}`" class="list-entry">
                        <span class="list-entry-title">{{ list.title }}</span>
                        <div v-if="list.description" class="list-entry-description">{{ list.description }}</div>
                        <div class="list-entry-meta">
                            <span class="list-entry-author">{{ list.user.username }}</span>
                            <span>{{ gamesText(list.games_count) }}</span>
                        </div>
                    </router-link>
                </div>

                <v-pagination v-if="result.last_page > 1" :model-value="result.current_page" :length="result.last_page"
                    :total-visible="7" class="lists-pagination" @update:model-value="changePage">
                </v-pagination>
            </template>
        </div>
    </div>
</template>


<style scoped>

.lists-page {
    min-height: 100vh;
    background: #0a0a0a;
    color: #e8e8e8;
}

.lists-wrapper {
    max-width: 960px;
    margin: 0 auto;
    padding: 40px 24px 60px;
}

.page-title {
    font-size: 28px;
    font-weight: 500;
    line-height: 1.2;
    color: #f5f5f5;
    margin: 0 0 24px;
}

.search-field {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.search-label {
    font-size: 11px;
    color: #8f8f8f;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.search-input {
    width: 100%;
    background: #111;
    border: 1px solid #1f1f1f;
    border-radius: 10px;
    padding: 10px 14px;
    color: white;
    font-size: 14px;
    outline: none;
}

.search-input::placeholder {
    color: #666;
}

.search-input:focus {
    border-color: #333;
}

.search-progress {
    margin-top: 12px;
}

.page-hint {
    font-size: 13px;
    color: #8f8f8f;
    margin: 16px 0;
}

.hint-error {
    color: #ff5f5f;
}

.lists-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
    gap: 8px;
}

.list-entry {
    display: flex;
    flex-direction: column;
    gap: 6px;
    min-width: 0;
    padding: 14px 16px;
    background: #111;
    border: 1px solid #181818;
    border-radius: 10px;
    text-decoration: none;
    transition: border-color 0.15s, background 0.15s;
}

.list-entry:hover {
    background: #141414;
    border-color: #2a2a2a;
}

.list-entry-title {
    font-size: 14px;
    color: #efefef;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.list-entry-description {
    font-size: 12px;
    color: #8f8f8f;
    line-height: 1.5;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    overflow-wrap: anywhere;
}

.list-entry-meta {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    margin-top: auto;
    font-size: 11px;
    color: #8f8f8f;
}

.list-entry-author {
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.lists-pagination {
    margin-top: 24px;
}

@media (max-width: 600px) {
    .lists-wrapper {
        padding: 20px 14px 40px;
    }

    .page-title {
        font-size: 22px;
    }
}

</style>
