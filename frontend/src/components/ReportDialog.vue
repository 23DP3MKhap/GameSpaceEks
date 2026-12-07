<script setup>
    import { ref, computed, watch } from 'vue'
    import axios from '../plugins/axios'
    import { auth } from '../plugins/userinfo'

    const target = defineModel()

    const reasons = [
        { value: 'spam', label: 'Surogātpasts (spams)' },
        { value: 'offensive', label: 'Aizskarošs saturs' },
        { value: 'inappropriate_image', label: 'Nepiemērots attēls' },
        { value: 'spoiler', label: 'Spoileris' },
        { value: 'other', label: 'Cits' },
    ]

    const reason = ref(null)
    const comment = ref('')
    const submitError = ref('')
    const isSending = ref(false)
    const isSent = ref(false)

    const canSubmit = computed(() => auth.user?.email_verified && !isSent.value)

    watch(target, (value) => {
        if (!value) return

        reason.value = null
        comment.value = ''
        submitError.value = ''
        isSent.value = false
    })

    async function submit() {
        submitError.value = ''
        isSending.value = true

        try {
            await axios.post('/api/reports', {
                target_type: target.value.type,
                target_id: target.value.id,
                reason: reason.value,
                comment: comment.value,
            })
        } catch (error) {
            submitError.value = error.response?.status === 409
                ? 'Tu jau esi iesniedzis sūdzību par šo saturu'
                : 'Neizdevās iesniegt sūdzību. Mēģini vēlreiz.'
            return
        } finally {
            isSending.value = false
        }

        isSent.value = true
    }
</script>


<template>
    <v-dialog :model-value="!!target" max-width="440" @update:model-value="target = null">
        <v-card class="dialog">
            <template v-if="!auth.user?.email_verified">
                <v-card-title>Iesniegt sūdzību</v-card-title>
                <v-card-text>Apstiprini savu e-pasta adresi, lai izmantotu šo funkciju</v-card-text>
            </template>

            <template v-else-if="isSent">
                <v-card-title>Sūdzība iesniegta</v-card-title>
                <v-card-text>Paldies! Administrators izskatīs tavu sūdzību.</v-card-text>
            </template>

            <template v-else>
                <v-card-title>Iesniegt sūdzību</v-card-title>
                <v-card-text>
                    <div class="field-label">Iemesls</div>
                    <div class="reasons">
                        <button
                            v-for="option in reasons"
                            :key="option.value"
                            type="button"
                            class="reason"
                            :class="{ active: reason === option.value }"
                            @click="reason = option.value"
                        >
                            {{ option.label }}
                        </button>
                    </div>

                    <v-textarea v-model="comment" label="Komentārs (neobligāts)" maxlength="250" counter variant="outlined" density="compact"
                        rows="3" no-resize color="white">
                    </v-textarea>

                    <div v-if="submitError" class="form-error">{{ submitError }}</div>
                </v-card-text>
            </template>

            <v-card-actions>
                <v-spacer></v-spacer>
                <v-btn class="v-dialog-button" @click="target = null">
                    <span class="v-btn-text">{{ canSubmit ? 'Atcelt' : 'Aizvērt' }}</span>
                </v-btn>
                <v-btn v-if="canSubmit" class="v-dialog-button btn-submit" :disabled="!reason" :loading="isSending" @click="submit">
                    <span class="v-btn-text">Iesniegt</span>
                </v-btn>
            </v-card-actions>
        </v-card>
    </v-dialog>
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

.dialog {
    background: #050505;
    border-radius: 14px;
    border: 1px solid rgba(255, 255, 255, 0.14);
    color: white;
    padding: 6px;
}

.v-card-title {
    color: white;
    font-size: 18px;
    font-weight: 500;
    padding-bottom: 6px;
}

.v-card-text {
    color: #b8b8b8;
    font-size: 12px;
    font-weight: 300;
    line-height: 1.6;
}

.field-label {
    font-size: 11px;
    color: #777;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    margin-bottom: 8px;
}

.reasons {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-bottom: 16px;
}

.reason {
    background: transparent;
    border: 1px solid #222;
    border-radius: 6px;
    color: #777;
    font-size: 12px;
    padding: 5px 10px;
    cursor: pointer;
    transition: color 0.15s, border-color 0.15s, background 0.15s;
}

.reason:hover {
    color: #bbb;
    border-color: #333;
}

.reason.active {
    color: #f5f5f5;
    border-color: #444;
    background: #161616;
}

.form-error {
    font-size: 12px;
    color: #ff5f5f;
}

.v-btn-text {
    color: white;
    font-size: 10px;
}

.v-dialog-button {
    background-color: #000;
    border-radius: 10px;
    border: 1px solid rgba(255, 255, 255, 0.14);
    min-width: 70px;
}

.v-dialog-button:hover {
    background-color: rgba(255, 255, 255, 0.06);
    border-color: rgba(255, 255, 255, 0.25);
}

.btn-submit {
    border-color: rgba(74, 158, 255, 0.3);
}

.btn-submit:hover {
    background-color: rgba(74, 158, 255, 0.1);
    border-color: rgba(74, 158, 255, 0.5);
}
</style>
