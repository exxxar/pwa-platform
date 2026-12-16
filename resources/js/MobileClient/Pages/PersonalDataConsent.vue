<template>
    <div class="privacy-policy-page">
        <div class="container py-4">
            <div class="policy-header text-center mb-4">
                <div class="policy-icon mx-auto mb-3">
                    <i class="fa-solid fa-file-signature"></i>
                </div>
                <h1 class="fw-bold">Согласие на обработку персональных данных</h1>
                <p class="text-muted">Редакция от {{ lastUpdate }}</p>
            </div>

            <div class="policy-content">
                <section class="policy-section">
                    <h2><i class="fa-solid fa-circle-info"></i> 1. Сведения об операторе</h2>
                    <p>
                        Я, субъект персональных данных, настоящим даю согласие на обработку моих персональных
                        данных оператору:
                    </p>
                    <p>
                        <strong>{{ operatorName }}</strong>
                        <span v-if="operatorAddress">, адрес: {{ operatorAddress }}</span>
                        <span v-if="operatorInn">, ИНН: {{ operatorInn }}</span>.
                    </p>
                    <p v-if="operatorEmail || operatorPhone">
                        Контакты оператора:
                        <span v-if="operatorEmail"> {{ operatorEmail }}</span>
                        <span v-if="operatorPhone">, {{ operatorPhone }}</span>.
                    </p>
                    <p v-else class="text-warning">
                        Реквизиты и контактные данные оператора необходимо заполнить до публикации этого документа.
                    </p>
                </section>

                <section class="policy-section">
                    <h2><i class="fa-solid fa-bullseye"></i> 2. Цели обработки</h2>
                    <p>Согласие предоставляется для следующих целей:</p>
                    <ul>
                        <li>создание и обслуживание учётной записи пользователя;</li>
                        <li>приём, обработка, подтверждение и исполнение заказов;</li>
                        <li>организация оплаты, доставки и оказания заказанных услуг;</li>
                        <li>обратная связь по заказам, обращениям и вопросам обслуживания;</li>
                        <li>предоставление функций приложения и обеспечение его корректной работы;</li>
                        <li>предотвращение мошенничества, спама и иных злоупотреблений, обеспечение безопасности.</li>
                    </ul>
                    <p>
                        Настоящее согласие не распространяется на рекламные и маркетинговые рассылки.
                        Для таких сообщений, если согласие требуется законом, запрашивается отдельное согласие.
                    </p>
                </section>

                <section class="policy-section">
                    <h2><i class="fa-solid fa-database"></i> 3. Перечень персональных данных</h2>
                    <p>В зависимости от используемых функций могут обрабатываться:</p>
                    <ul>
                        <li>фамилия, имя и отчество, если они предоставлены пользователем;</li>
                        <li>номер телефона и адрес электронной почты;</li>
                        <li>сведения об учётной записи: идентификатор, логин, роль и настройки;</li>
                        <li>сведения о заказах, покупках, выбранных товарах и услугах;</li>
                        <li>адрес доставки и комментарии к заказу;</li>
                        <li>сведения о платежах: сумма, статус, дата и идентификатор операции;</li>
                        <li>технические данные: IP-адрес, сведения о браузере и устройстве, cookie-файлы,
                            дата и время обращений, журналы событий;</li>
                        <li>иные сведения, которые пользователь самостоятельно направляет оператору.</li>
                    </ul>
                    <p>
                        Полные реквизиты банковских карт не должны собираться или храниться оператором в рамках
                        этого согласия, если обработка выполняется платёжным провайдером.
                    </p>
                </section>

                <section class="policy-section">
                    <h2><i class="fa-solid fa-gears"></i> 4. Действия с персональными данными</h2>
                    <p>
                        Согласие предоставляется на совершение следующих действий (операций) с персональными
                        данными: сбор, запись, систематизация, накопление, хранение, уточнение (обновление,
                        изменение), извлечение, использование, передача (предоставление, доступ) в случаях,
                        предусмотренных законом и необходимых для заявленных целей, блокирование, удаление
                        и уничтожение.
                    </p>
                    <p>
                        Обработка может осуществляться с использованием средств автоматизации, без использования
                        таких средств либо смешанным способом.
                    </p>
                </section>

                <section class="policy-section">
                    <h2><i class="fa-solid fa-share-nodes"></i> 5. Лица, привлекаемые к обработке</h2>
                    <p>
                        Для достижения указанных целей оператор может поручать обработку или передавать необходимые
                        данные платёжным организациям, службам доставки, поставщикам хостинга и технической
                        инфраструктуры, сервисам уведомлений и иным исполнителям, участвующим в предоставлении
                        функций приложения.
                    </p>
                    <p>
                        Такие лица должны привлекаться на законном основании и в объёме, необходимом для выполнения
                        соответствующей задачи. Фактический перечень получателей и порученных обработчиков
                        определяется оператором и должен быть отражён в его документации.
                    </p>
                </section>

                <section class="policy-section">
                    <h2><i class="fa-solid fa-clock"></i> 6. Срок действия и порядок отзыва</h2>
                    <p>
                        Согласие действует с момента его предоставления до достижения целей обработки либо до
                        его отзыва субъектом персональных данных, если иное основание или срок хранения не
                        предусмотрены законодательством Российской Федерации.
                    </p>
                    <p>
                        Согласие может быть отозвано путём направления оператору заявления по контактам,
                        указанным в разделе 1 настоящего документа. После получения отзыва оператор прекращает
                        обработку и уничтожает персональные данные в сроки и порядке, предусмотренные
                        Федеральным законом № 152-ФЗ, если отсутствуют иные законные основания для продолжения
                        обработки или хранения.
                    </p>
                </section>

                <section class="policy-section">
                    <h2><i class="fa-solid fa-scale-balanced"></i> 7. Подтверждение согласия</h2>
                    <p>
                        Предоставляя согласие посредством отдельного действия в интерфейсе приложения
                        (установки отметки в соответствующем поле и отправки формы), субъект подтверждает,
                        что ознакомился с настоящим документом и предоставляет согласие на указанные в нём
                        цели, перечень данных и операции с ними.
                    </p>
                    <p>
                        Согласие не должно быть заранее отмечено. Отказ от предоставления согласия может
                        сделать невозможным использование функций, для которых обработка соответствующих
                        персональных данных необходима.
                    </p>
                </section>

                <section class="policy-section">
                    <h2><i class="fa-solid fa-file-shield"></i> 8. Связанные документы</h2>
                    <p>
                        Порядок обработки и защиты персональных данных также описан в
                        <router-link to="/privacy-policy">Политике обработки персональных данных</router-link>.
                        Политика содержит общую информацию об обработке и не заменяет настоящее согласие.
                    </p>
                </section>
            </div>

            <div class="text-center mt-4 mb-5">
                <button @click="goBack" class="btn btn-primary btn-lg px-5">
                    <i class="fa-solid fa-arrow-left me-2"></i>
                    Вернуться назад
                </button>
            </div>
        </div>
    </div>
</template>

<script>
export default {
    name: "PersonalDataConsent",

    computed: {
        tenantSettings() {
            return window.Tenant?.settings || {};
        },

        privacySettings() {
            return this.tenantSettings.privacy || {};
        },

        operatorName() {
            return this.privacySettings.operatorName
                || window.Tenant?.legal_name
                || '[Укажите ФИО / наименование оператора]';
        },

        operatorAddress() {
            return this.privacySettings.operatorAddress
                || window.Tenant?.legal_address
                || this.tenantSettings.address
                || '';
        },

        operatorInn() {
            return this.privacySettings.operatorInn
                || window.Tenant?.inn
                || '';
        },

        operatorEmail() {
            return this.privacySettings.operatorEmail
                || this.tenantSettings.email
                || '';
        },

        operatorPhone() {
            return this.privacySettings.operatorPhone
                || this.tenantSettings.phones?.[0]
                || '';
        },

        lastUpdate() {
            return '15 декабря 2026 года';
        },
    },

    methods: {
        goBack() {
            if (window.history.length > 1) {
                this.$router.back();
            } else {
                this.$router.push('/menu');
            }
        },
    },
};
</script>

<style scoped>
.privacy-policy-page {
    min-height: 100vh;
    background: var(--bs-body-bg);
    padding-bottom: 40px;
}

.policy-header {
    padding: 30px 0;
}

.policy-icon {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--bs-primary) 0%, var(--bs-primary-hover, var(--bs-primary)) 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 8px 20px rgba(var(--bs-primary-rgb), 0.3);
}

.policy-icon i {
    font-size: 2.5rem;
    color: white;
}

.policy-header h1 {
    font-size: 1.8rem;
    color: var(--bs-body-color);
}

.policy-section {
    background: var(--bs-body-bg);
    border: 1px solid var(--bs-border-color);
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 20px;
    transition: all 0.2s ease;
}

.policy-section:hover {
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
    border-color: var(--bs-primary);
}

.policy-section h2 {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 1.2rem;
    font-weight: 700;
    color: var(--bs-primary);
    margin-bottom: 16px;
    padding-bottom: 12px;
    border-bottom: 2px solid var(--bs-border-color);
}

.policy-section h2 i {
    font-size: 1.3rem;
}

.policy-section p,
.policy-section li {
    color: var(--bs-body-color);
    line-height: 1.7;
}

.policy-section p {
    margin-bottom: 12px;
}

.policy-section ul {
    padding-left: 20px;
    margin-bottom: 12px;
}

.policy-section li {
    margin-bottom: 8px;
}

.policy-section strong {
    color: var(--bs-primary);
}

.contact-info {
    background: rgba(var(--bs-primary-rgb), 0.05);
    border-left: 4px solid var(--bs-primary);
    padding: 16px;
    border-radius: 8px;
    margin-top: 12px;
}
</style>
