
<template>
    <div class="payment-page">
        <div class="payment-container">

            <div class="payment-header">
                <div class="payment-header-icon">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>
                <h1>Оплата заказа</h1>
                <p>Проверьте состав заказа и выберите удобный способ оплаты.</p>
            </div>

            <div v-if="!order" class="payment-empty">
                <i class="fa-solid fa-file-circle-exclamation"></i>
                <h3>Заказ не найден</h3>
                <p>Вернитесь в калькулятор и сформируйте расчёт заново.</p>
                <button class="payment-main-btn" @click="window.history.back()">
                    Вернуться к назад
                </button>
            </div>

            <template v-else>
                <div class="payment-layout">

                    <section class="payment-main">
                        <div class="payment-section">
                            <div class="section-heading">
                                <span class="section-number">01</span>
                                <div>
                                    <h2>Ваш проект</h2>
                                    <p>Информация о создаваемом приложении</p>
                                </div>
                            </div>

                            <div class="project-card">
                                <div class="project-icon">
                                    <i class="fa-solid fa-rocket"></i>
                                </div>
                                <div>
                                    <h3>{{ order.project.name }}</h3>
                                    <span>{{ order.project.businessName }}</span>
                                    <div class="project-url">
                                        {{ order.project.slug }}.mypwa.ru
                                    </div>
                                </div>
                            </div>

                            <div class="client-info">
                                <div>
                                    <i class="fa-solid fa-user"></i>
                                    {{ order.client.name }}
                                </div>
                                <div>
                                    <i class="fa-solid fa-phone"></i>
                                    {{ order.client.phone }}
                                </div>
                                <div>
                                    <i class="fa-solid fa-envelope"></i>
                                    {{ order.client.email }}
                                </div>
                            </div>
                        </div>

                        <div class="payment-section">
                            <div class="section-heading">
                                <span class="section-number">02</span>
                                <div>
                                    <h2>Состав заказа</h2>
                                    <p>Выбранные услуги и возможности</p>
                                </div>
                            </div>

                            <div class="order-groups">
                                <div v-if="order.configuration.features.length">
                                    <h4>Функциональность</h4>
                                    <div
                                        v-for="item in order.configuration.features"
                                        :key="item.id"
                                        class="order-item"
                                    >
                                        <div>
                                            <strong>{{ item.name }}</strong>
                                            <small>{{ item.description }}</small>
                                        </div>
                                        <span>{{ money(item.price) }}</span>
                                    </div>
                                </div>

                                <div v-if="order.configuration.integrations.length">
                                    <h4>Интеграции</h4>
                                    <div
                                        v-for="item in order.configuration.integrations"
                                        :key="item.id"
                                        class="order-item"
                                    >
                                        <div>
                                            <strong>{{ item.name }}</strong>
                                            <small>{{ item.description }}</small>
                                        </div>
                                        <span>{{ money(item.price) }}</span>
                                    </div>
                                </div>

                                <div v-if="order.configuration.design">
                                    <h4>Дизайн</h4>
                                    <div class="order-item">
                                        <div>
                                            <strong>{{ order.configuration.design.name }}</strong>
                                            <small>{{ order.configuration.design.description }}</small>
                                        </div>
                                        <span>{{ money(order.configuration.design.price) }}</span>
                                    </div>
                                </div>

                                <div v-if="order.configuration.catalog">
                                    <h4>Каталог</h4>
                                    <div class="order-item">
                                        <strong>{{ order.configuration.catalog.name }}</strong>
                                        <span>{{ money(order.configuration.catalog.price) }}</span>
                                    </div>
                                </div>

                                <div v-if="order.configuration.services.length">
                                    <h4>Дополнительные услуги</h4>
                                    <div
                                        v-for="item in order.configuration.services"
                                        :key="item.id"
                                        class="order-item"
                                    >
                                        <div>
                                            <strong>{{ item.name }}</strong>
                                            <small>{{ item.description }}</small>
                                        </div>
                                        <span>
                                            {{ money(item.price) }}
                                            <small v-if="item.recurring"> / мес.</small>
                                        </span>
                                    </div>
                                </div>

                                <div class="order-item">
                                    <div>
                                        <strong>Срок реализации</strong>
                                        <small>{{ order.configuration.deadline.days }} дней</small>
                                    </div>
                                    <span>×{{ order.configuration.deadline.multiplier }}</span>
                                </div>

                                <div class="order-item">
                                    <div>
                                        <strong>Тариф: {{ order.tariff.name }}</strong>
                                        <small>Доступ к платформе и хостингу</small>
                                    </div>
                                    <span>{{ money(order.tariff.price) }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="payment-section">
                            <div class="section-heading">
                                <span class="section-number">03</span>
                                <div>
                                    <h2>Способ оплаты</h2>
                                    <p>Выберите платёжный сервис</p>
                                </div>
                            </div>

                            <div class="providers-grid">
                                <button
                                    v-for="provider in providers"
                                    :key="provider.id"
                                    class="provider-card"
                                    :class="{ selected: selectedProvider === provider.id }"
                                    @click="selectedProvider = provider.id"
                                >
                                    <div class="provider-logo" :class="provider.logoClass">
                                        {{ provider.short }}
                                    </div>
                                    <div class="provider-info">
                                        <strong>{{ provider.name }}</strong>
                                        <span>{{ provider.description }}</span>
                                    </div>
                                    <i class="fa-solid fa-circle-check provider-check"></i>
                                </button>
                            </div>

                            <div class="payment-notice">
                                <i class="fa-solid fa-lock"></i>
                                <span>
                                    Оплата будет проходить на защищённой странице выбранного
                                    платёжного сервиса. Сейчас доступен выбор сервиса;
                                    подключение платёжных запросов будет следующим этапом.
                                </span>
                            </div>

                            <button
                                class="payment-main-btn"
                                :disabled="!selectedProvider"
                                @click="continuePayment"
                            >
                                <i class="fa-solid fa-arrow-right"></i>
                                Выбрать {{ selectedProviderName }}
                            </button>
                        </div>
                    </section>

                    <aside class="payment-sidebar">
                        <div class="total-card">
                            <span class="total-label">Итого к оплате</span>
                            <div class="total-value">{{ money(order.calculation.grandTotal) }}</div>

                            <div class="total-divider"></div>

                            <div class="total-row">
                                <span>Разработка</span>
                                <strong>{{ money(order.calculation.developmentTotal) }}</strong>
                            </div>

                            <div class="total-row">
                                <span>Тариф</span>
                                <strong>{{ money(order.calculation.planPrice) }}</strong>
                            </div>

                            <div v-if="order.calculation.monthlyTotal > 0" class="total-row">
                                <span>Дополнительно / мес.</span>
                                <strong>{{ money(order.calculation.monthlyTotal) }}</strong>
                            </div>

                            <div class="total-divider"></div>

                            <div class="total-final">
                                <span>К оплате сейчас</span>
                                <strong>{{ money(order.calculation.grandTotal) }}</strong>
                            </div>

                            <div class="total-note">
                                <i class="fa-solid fa-circle-info"></i>
                                Ежемесячные услуги могут оплачиваться отдельно.
                            </div>
                        </div>

                        <button class="back-calculator" @click="$router.push('/calculator')">
                            <i class="fa-solid fa-arrow-left"></i>
                            Вернуться к расчёту
                        </button>
                    </aside>
                </div>
            </template>
        </div>
    </div>
</template>

<script>
export default {
    name: 'PaymentSelection',

    data() {
        return {
            order: null,
            selectedProvider: null,

            providers: [
                {
                    id: 'tbank',
                    name: 'Т-Банк',
                    short: 'Т',
                    description: 'Интернет-эквайринг',
                    logoClass: 'tbank'
                },
                {
                    id: 'psb',
                    name: 'ПСБ',
                    short: 'ПСБ',
                    description: 'Промсвязьбанк',
                    logoClass: 'psb'
                },
                {
                    id: 'sber',
                    name: 'Сбер',
                    short: 'СБЕР',
                    description: 'СберБизнес',
                    logoClass: 'sber'
                },
                {
                    id: 'vtb',
                    name: 'ВТБ',
                    short: 'ВТБ',
                    description: 'Интернет-эквайринг',
                    logoClass: 'vtb'
                },
                {
                    id: 'yookassa',
                    name: 'ЮKassa',
                    short: 'Ю',
                    description: 'Платёжный сервис',
                    logoClass: 'yookassa'
                }
            ]
        };
    },

    computed: {
        selectedProviderName() {
            return this.providers.find(p => p.id === this.selectedProvider)?.name || 'сервис';
        }
    },

    mounted() {
        try {
            const saved = sessionStorage.getItem('calculator_payment_order');
            if (saved) {
                this.order = JSON.parse(saved);
            }
        } catch (error) {
            console.error('Ошибка загрузки заказа:', error);
        }
    },

    methods: {
        money(value) {
            return new Intl.NumberFormat('ru-RU').format(value || 0) + ' ₽';
        },

        continuePayment() {
            if (!this.selectedProvider) return;

            // Пока только выбор платёжного сервиса.
            // На следующем этапе здесь будет запрос на сервер
            // для создания платёжной сессии.

            this.$notify?.({
                title: 'Способ оплаты выбран',
                text: `${this.selectedProviderName}. Подключение оплаты будет выполнено следующим этапом.`,
                type: 'info'
            });
        }
    }
};
</script>

<style lang="scss" scoped>
.payment-page {
    min-height: 100vh;
    padding: 45px 20px 80px;
    background: #f5f7fb;
    color: #1e293b;
}

.payment-container {
    max-width: 1120px;
    margin: 0 auto;
}

.payment-header {
    text-align: center;
    margin-bottom: 36px;

    h1 {
        font-size: 32px;
        font-weight: 800;
        margin: 14px 0 8px;
    }

    p {
        color: #64748b;
    }
}

.payment-header-icon {
    width: 64px;
    height: 64px;
    margin: auto;
    border-radius: 20px;
    display: grid;
    place-items: center;
    background: #e8edff;
    color: #596be0;
    font-size: 25px;
}

.payment-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 330px;
    gap: 24px;
    align-items: start;
}

.payment-main,
.payment-sidebar {
    min-width: 0;
}

.payment-section,
.total-card {
    background: #fff;
    border: 1px solid #e7eaf0;
    border-radius: 18px;
    padding: 25px;
    margin-bottom: 20px;
}

.section-heading {
    display: flex;
    gap: 14px;
    align-items: center;
    margin-bottom: 22px;

    h2 {
        font-size: 19px;
        font-weight: 750;
        margin: 0 0 4px;
    }

    p {
        margin: 0;
        color: #94a3b8;
        font-size: 13px;
    }
}

.section-number {
    font-size: 14px;
    font-weight: 800;
    color: #6879e8;
    background: #eef0ff;
    border-radius: 10px;
    padding: 10px;
}

.project-card {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 18px;
    border-radius: 14px;
    background: #f8f9ff;

    h3 {
        margin: 0 0 5px;
        font-size: 18px;
        font-weight: 750;
    }

    span {
        color: #64748b;
    }
}

.project-icon {
    width: 52px;
    height: 52px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    border-radius: 15px;
    background: #667eea;
    color: #fff;
    font-size: 22px;
}

.project-url {
    color: #6879e8;
    font-size: 13px;
    margin-top: 5px;
}

.client-info {
    display: flex;
    flex-wrap: wrap;
    gap: 15px 25px;
    margin-top: 18px;
    color: #64748b;
    font-size: 13px;

    i {
        margin-right: 6px;
        color: #8793a7;
    }
}

.order-groups {
    h4 {
        font-size: 13px;
        color: #64748b;
        font-weight: 750;
        text-transform: uppercase;
        letter-spacing: .04em;
        margin: 22px 0 8px;
    }
}

.order-item {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 20px;
    padding: 12px 0;
    border-bottom: 1px solid #f0f2f6;

    &:last-child {
        border-bottom: 0;
    }

    strong {
        display: block;
        font-size: 14px;
    }

    span {
        font-weight: 700;
        white-space: nowrap;
        font-size: 14px;
    }

    small {
        display: block;
        color: #94a3b8;
        font-size: 12px;
        margin-top: 4px;
        font-weight: 400;
    }
}

.providers-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
}

.provider-card {
    position: relative;
    min-width: 0;
    display: flex;
    align-items: center;
    gap: 12px;
    text-align: left;
    padding: 15px;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    background: #fff;
    cursor: pointer;
    transition: .2s;

    &:hover {
        border-color: #9aa8f5;
        transform: translateY(-2px);
    }

    &.selected {
        border: 2px solid #667eea;
        background: #f7f8ff;
        padding: 14px;
    }
}

.provider-logo {
    width: 48px;
    height: 48px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    border-radius: 12px;
    font-weight: 850;
    font-size: 13px;
}

.tbank { background: #ffdd2d; color: #222; }
.psb { background: #e8f0ff; color: #2463b8; }
.sber { background: #e1f7e9; color: #159447; }
.vtb { background: #e7efff; color: #1762c4; }
.yookassa { background: #f1e8ff; color: #7136b5; }

.provider-info {
    min-width: 0;

    strong,
    span {
        display: block;
    }

    strong {
        font-size: 14px;
    }

    span {
        color: #94a3b8;
        font-size: 11px;
        margin-top: 4px;
    }
}

.provider-check {
    display: none;
    color: #667eea;
    margin-left: auto;
}

.provider-card.selected .provider-check {
    display: block;
}

.payment-notice {
    display: flex;
    gap: 12px;
    padding: 15px;
    margin: 20px 0;
    border-radius: 12px;
    background: #f1f5f9;
    color: #64748b;
    font-size: 12px;
    line-height: 1.6;

    i {
        color: #667eea;
        font-size: 17px;
    }
}

.payment-main-btn {
    width: 100%;
    border: 0;
    border-radius: 12px;
    padding: 16px 20px;
    background: linear-gradient(135deg, #667eea, #5968d9);
    color: #fff;
    font-weight: 750;
    cursor: pointer;
    transition: .2s;

    &:hover:not(:disabled) {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(102, 126, 234, .25);
    }

    &:disabled {
        opacity: .5;
        cursor: not-allowed;
    }

    i {
        margin-right: 8px;
    }
}

.payment-sidebar {
    position: sticky;
    top: 20px;
}

.total-card {
    padding: 24px;
}

.total-label {
    color: #64748b;
    font-size: 13px;
}

.total-value {
    font-size: 34px;
    font-weight: 850;
    margin-top: 8px;
    letter-spacing: -1px;
}

.total-divider {
    height: 1px;
    background: #e9edf3;
    margin: 20px 0;
}

.total-row,
.total-final {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    margin: 13px 0;
    font-size: 13px;
}

.total-row span {
    color: #64748b;
}

.total-final {
    align-items: center;

    strong {
        font-size: 19px;
        color: #5968d9;
    }
}

.total-note {
    display: flex;
    gap: 8px;
    color: #94a3b8;
    font-size: 11px;
    line-height: 1.5;
    margin-top: 20px;
}

.back-calculator {
    width: 100%;
    padding: 13px;
    border: 1px solid #dfe4ec;
    border-radius: 12px;
    background: #fff;
    color: #64748b;
    cursor: pointer;

    i {
        margin-right: 8px;
    }
}

.payment-empty {
    padding: 50px 20px;
    text-align: center;
    background: #fff;
    border-radius: 18px;

    > i {
        font-size: 40px;
        color: #94a3b8;
    }

    h3 {
        margin-top: 15px;
    }
}

@media (max-width: 850px) {
    .payment-layout {
        grid-template-columns: 1fr;
    }

    .payment-sidebar {
        position: static;
    }
}

@media (max-width: 520px) {
    .payment-page {
        padding: 25px 12px 50px;
    }

    .payment-section {
        padding: 17px;
    }

    .providers-grid {
        grid-template-columns: 1fr;
    }

    .payment-header h1 {
        font-size: 26px;
    }

    .total-value {
        font-size: 29px;
    }
}
</style>
