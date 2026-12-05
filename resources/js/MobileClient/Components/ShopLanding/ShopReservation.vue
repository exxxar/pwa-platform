<template>
    <section class="shop-reservation">
        <div class="container">
            <div class="reservation-wrapper">
                <div class="reservation-info">
                    <h2>Забронируйте столик</h2>
                    <p>Уютная атмосфера, быстрая подача и лучшие блюда. Оставьте заявку, и мы подтвердим бронь в течение 15 минут.</p>
                    <ul class="info-list">
                        <li><i class="fa-solid fa-clock"></i> Ежедневно с 10:00 до 23:00</li>
                        <li><i class="fa-solid fa-location-dot"></i> {{ address }}</li>
                        <li><i class="fa-solid fa-phone"></i> {{ phone }}</li>
                    </ul>
                </div>

                <form class="reservation-form" @submit.prevent="submitReservation">
                    <h3>Данные бронирования</h3>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Имя</label>
                            <input type="text" v-model="form.name" required placeholder="Ваше имя">
                        </div>
                        <div class="form-group">
                            <label>Телефон</label>
                            <input type="tel" v-model="form.phone" required placeholder="+7 (___) ___-__-__">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Дата</label>
                            <input type="date" v-model="form.date" required>
                        </div>
                        <div class="form-group">
                            <label>Время</label>
                            <input type="time" v-model="form.time" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Количество гостей</label>
                        <select v-model="form.guests">
                            <option v-for="n in 10" :key="n" :value="n">{{ n }} {{ pluralize(n, 'гость', 'гостя', 'гостей') }}</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Пожелания</label>
                        <textarea v-model="form.comment" rows="2" placeholder="Например: столик у окна, детский стульчик"></textarea>
                    </div>
                    <div class="personal-consent-group">
                        <label class="personal-consent-item">
                            <input v-model="form.personal_data_consent" type="checkbox" required>
                            <span>Я даю согласие {{ consentOperator }} на обработку моих персональных данных (ФИО, телефон, e-mail и иных сведений, которые я указываю) для обработки заявки, предоставления услуги и связи со мной. <a href="/personal-data-consent" target="_blank" rel="noopener noreferrer">Полный текст согласия</a>.</span>
                        </label>
                        <label class="personal-consent-item">
                            <input v-model="form.third_party_data_consent" type="checkbox" required>
                            <span>Я даю согласие на передачу моих персональных данных партнёрам, подрядчикам и сервисам связи, привлекаемым для организации и оказания услуги, в необходимом для этого объёме. <a href="/personal-data-consent#third-parties" target="_blank" rel="noopener noreferrer">Подробнее о передаче данных</a>.</span>
                        </label>
                    </div>
                    <button type="submit" class="submit-btn" :disabled="isSubmitting">
                        <span v-if="isSubmitting" class="spinner"></span>
                        <span v-else>Забронировать столик</span>
                    </button>
                </form>
            </div>
        </div>
    </section>
</template>

<script>
export default {
    name: "ShopReservation",
    props: {
        address: { type: String, default: 'г. Москва, ул. Примерная, 1' },
        phone: { type: String, default: '+7 (999) 123-45-67' }
    },
    computed: {
        consentOperator() {
            const tenant = window.Tenant || {};
            return tenant.legal_name || tenant.company_name || tenant.name || 'организации';
        },
    },
    data() {
        return {
            isSubmitting: false,
            form: {
                name: '',
                phone: '',
                date: new Date().toISOString().split('T')[0],
                time: '19:00',
                guests: 2,
                comment: '',
                personal_data_consent: false,
                third_party_data_consent: false
            }
        };
    },
    methods: {
        pluralize(count, one, two, five) {
            const n = Math.abs(count) % 100;
            const n1 = n % 10;
            if (n > 10 && n < 20) return five;
            if (n1 > 1 && n1 < 5) return two;
            if (n1 === 1) return one;
            return five;
        },
        async submitReservation() {
            this.isSubmitting = true;
            // Имитация отправки на сервер
            await new Promise(resolve => setTimeout(resolve, 1000));

            this.$notify?.({
                title: 'Заявка принята!',
                text: 'Мы перезвоним вам для подтверждения брони.',
                type: 'success'
            });

            this.form = { name: '', phone: '', date: new Date().toISOString().split('T')[0], time: '19:00', guests: 2, comment: '', personal_data_consent: false, third_party_data_consent: false };
            this.isSubmitting = false;
        }
    }
};
</script>

<style lang="scss" scoped>
.shop-reservation { padding: 80px 0; background: var(--dark); color: white; }
.reservation-wrapper { display: grid; grid-template-columns: 1fr 1fr; gap: 60px; align-items: center; }
@media (max-width: 992px) { .reservation-wrapper { grid-template-columns: 1fr; gap: 40px; } }

.reservation-info h2 { font-size: 2.5rem; font-weight: 900; margin-bottom: 1rem; }
.reservation-info p { color: rgba(255,255,255,0.7); font-size: 1.1rem; line-height: 1.6; margin-bottom: 2rem; }
.info-list { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 16px; }
.info-list li { display: flex; align-items: center; gap: 12px; font-size: 1.1rem; }
.info-list i { color: var(--primary); width: 24px; text-align: center; }

.reservation-form { background: white; padding: 2rem; border-radius: 24px; color: var(--dark); }
.reservation-form h3 { font-size: 1.5rem; font-weight: 700; margin-bottom: 1.5rem; }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
@media (max-width: 640px) { .form-row { grid-template-columns: 1fr; } }

.form-group { margin-bottom: 16px; }
.form-group label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 6px; }
.form-group input, .form-group select, .form-group textarea {
    width: 100%; padding: 12px; border: 1px solid rgba(0,0,0,0.1); border-radius: 12px;
    font-size: 1rem; background: var(--light);
    &:focus { outline: none; border-color: var(--primary); }
}

.submit-btn {
    width: 100%; background: var(--primary); color: white; border: none; padding: 14px;
    border-radius: 12px; font-weight: 700; font-size: 1.1rem; cursor: pointer; transition: 0.3s;
    display: flex; align-items: center; justify-content: center; gap: 8px;
    &:hover:not(:disabled) { background: var(--primary-dark); transform: translateY(-2px); }
    &:disabled { opacity: 0.7; cursor: not-allowed; }
}

.spinner { width: 20px; height: 20px; border: 2px solid rgba(255,255,255,0.3); border-top-color: white; border-radius: 50%; animation: spin 0.8s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }

/* Forma Premium visual system */
:root { --forma-ink:#10213a; --forma-muted:#718096; --forma-accent:#12b8a6; --forma-accent-dark:#0d9488; --forma-line:#e7edf2; --forma-surface:#ffffff; }

/* shared component-level finishing */
button { -webkit-tap-highlight-color:transparent; }
input, select, textarea { transition:border-color .2s ease, box-shadow .2s ease; }

.shop-reservation { padding:76px 0; }
.shop-reservation .reservation-wrapper { border-radius:28px; overflow:hidden; box-shadow:0 20px 55px rgba(16,33,58,.10); }
.shop-reservation input, .shop-reservation select, .shop-reservation textarea { border-radius:12px; border:1px solid #dfe8ed; }
.shop-reservation input:focus, .shop-reservation select:focus, .shop-reservation textarea:focus { border-color:#12b8a6; box-shadow:0 0 0 4px rgba(18,184,166,.12); outline:0; }
</style>

<style lang="scss">
.personal-consent-group { display:flex; flex-direction:column; gap:12px; margin:18px 0; padding:14px; border:1px solid #dfe8ed; border-radius:14px; background:#f7fafc; }
.personal-consent-item { display:flex; align-items:flex-start; gap:10px; color:#26364b; font-size:12px; line-height:1.55; cursor:pointer; }
.personal-consent-item input { flex:0 0 17px; width:17px; height:17px; margin-top:2px; accent-color:#12b8a6; }
.personal-consent-item a { color:#087f78; font-weight:700; text-decoration:underline; text-underline-offset:2px; }
</style>
