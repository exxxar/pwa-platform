<template>
    <transition name="modal-fade">
        <div class="modal-overlay" @click.self="$emit('close')">
            <div class="modal-container">
                <div class="modal-header">
                    <h3>{{ config.title }}</h3>
                    <button class="close-btn" @click="$emit('close')">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
                <div class="modal-body">
                    <p class="modal-subtitle">{{ config.subtitle }}</p>
                    <form @submit.prevent="submit">
                        <div class="form-group">
                            <label>{{ config.nameLabel }}</label>
                            <input type="text" v-model="form.name" required>
                        </div>
                        <div class="form-group">
                            <label>{{ config.phoneLabel }}</label>
                            <input type="tel" v-model="form.phone" required>
                        </div>
                        <div class="form-group">
                            <label>{{ config.messageLabel }}</label>
                            <textarea v-model="form.message" rows="4"></textarea>
                        </div>
                        <div class="personal-consent-group">
                            <label class="personal-consent-item">
                                <input v-model="form.personal_data_consent" type="checkbox" required>
                                <span>Я даю согласие {{ consentOperator }} на обработку моих персональных данных (ФИО, телефон, e-mail и иных сведений, которые я указываю) для обработки обращения, предоставления услуг и связи со мной. <a href="/personal-data-consent" target="_blank" rel="noopener noreferrer">Полный текст согласия</a>.</span>
                            </label>
                            <label class="personal-consent-item">
                                <input v-model="form.third_party_data_consent" type="checkbox" required>
                                <span>Я даю согласие на передачу моих персональных данных партнёрам, подрядчикам, исполнителям и сервисам связи, привлекаемым для обработки обращения и оказания услуг, в необходимом для этого объёме. <a href="/personal-data-consent#third-parties" target="_blank" rel="noopener noreferrer">Подробнее о передаче данных</a>.</span>
                            </label>
                        </div>
                        <button type="submit" class="submit-btn">
                            {{ config.submitText }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </transition>
</template>

<script>
export default {
    name: "ShopFeedbackModal",
    props: {
        config: Object,
    },
    emits: ['close', 'submit'],
    computed: {
        consentOperator() {
            const tenant = window.Tenant || {};
            return tenant.legal_name || tenant.company_name || tenant.name || 'организации';
        },
    },
    data() {
        return {
            form: {
                name: '',
                phone: '',
                message: '',
                personal_data_consent: false,
                third_party_data_consent: false,
            },
        };
    },
    methods: {
        submit() {
            this.$emit('submit', this.form);
            this.form = { name: '', phone: '', message: '', personal_data_consent: false, third_party_data_consent: false };
        },
    },
};
</script>

<style lang="scss" scoped>
.modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.6);
    backdrop-filter: blur(4px);
    z-index: 9999;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.modal-container {
    background: white;
    border-radius: 24px;
    width: 100%;
    max-width: 500px;
    max-height: 90vh;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    animation: modalSlideUp 0.3s ease;
}

@keyframes modalSlideUp {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

.modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 1.5rem;
    border-bottom: 1px solid rgba(0, 0, 0, 0.06);

    h3 {
        font-size: 1.5rem;
        font-weight: 700;
        margin: 0;
    }
}

.close-btn {
    background: transparent;
    border: none;
    font-size: 1.5rem;
    cursor: pointer;
    color: var(--gray);
}

.modal-body {
    padding: 1.5rem;
    overflow-y: auto;
}

.modal-subtitle {
    color: var(--gray);
    margin-bottom: 1.5rem;
}

.form-group {
    margin-bottom: 1.2rem;

    label {
        display: block;
        font-weight: 600;
        margin-bottom: 0.5rem;
    }

    input, textarea {
        width: 100%;
        padding: 0.8rem 1rem;
        border: 1px solid rgba(0, 0, 0, 0.1);
        border-radius: 12px;
        font-size: 1rem;
        transition: border-color 0.3s ease;

        &:focus {
            outline: none;
            border-color: var(--primary);
        }
    }
}

.submit-btn {
    width: 100%;
    background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
    color: white;
    border: none;
    padding: 1rem;
    border-radius: 12px;
    font-weight: 700;
    font-size: 1.1rem;
    cursor: pointer;
    transition: all 0.3s ease;

    &:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 20px rgba(39, 199, 189, 0.25);
    }
}

.modal-fade-enter-active, .modal-fade-leave-active {
    transition: opacity 0.3s ease;
}

.modal-fade-enter-from, .modal-fade-leave-to {
    opacity: 0;
}

/* Forma Premium visual system */
:root { --forma-ink:#10213a; --forma-muted:#718096; --forma-accent:#12b8a6; --forma-accent-dark:#0d9488; --forma-line:#e7edf2; --forma-surface:#ffffff; }

/* shared component-level finishing */
button { -webkit-tap-highlight-color:transparent; }
input, select, textarea { transition:border-color .2s ease, box-shadow .2s ease; }

.modal-container { border-radius:24px; box-shadow:0 25px 80px rgba(8,24,44,.22); }
.modal-container input, .modal-container textarea, .modal-container select { border-radius:12px; }
</style>

<style lang="scss">
.personal-consent-group { display:flex; flex-direction:column; gap:12px; margin:18px 0; padding:14px; border:1px solid #e3eaf0; border-radius:14px; background:#f7fafc; }
.personal-consent-item { display:flex; align-items:flex-start; gap:10px; color:#26364b; font-size:12px; line-height:1.55; cursor:pointer; }
.personal-consent-item input { flex:0 0 17px; width:17px; height:17px; margin-top:2px; accent-color:#12b8a6; }
.personal-consent-item a { color:#087f78; font-weight:700; text-decoration:underline; text-underline-offset:2px; }
</style>
