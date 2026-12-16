<script setup>
import { ref } from 'vue';
import CostCalculator from '@/MobileClient/Components/CostCalculator.vue';

const props = defineProps({
    // Ссылки можно передать из родительского компонента,
    // чтобы не привязывать форму к конкретным URL.
    privacyPolicyUrl: {
        type: String,
        default: '/privacy-policy',
    },
    personalDataConsentUrl: {
        type: String,
        default: '/personal-data-consent',
    },
    // Необязательный async-обработчик для сохранения лида на сервере.
    // Должен завершиться успешно до перехода в калькулятор.
    saveContacts: {
        type: Function,
        default: null,
    },
});

const emit = defineEmits(['contacts-submitted']);

const showCalculator = ref(false);
const showHelpModal = ref(false);
const savedContact = ref(null);
const isSubmitting = ref(false);
const submitError = ref('');

const contactForm = ref({
    name: '',
    phone: '',
    email: '',
    personalDataConsent: false,
    marketingConsent: false,
});

function formatRussianPhone(value) {
    let digits = String(value || '').replace(/\D/g, '');

    if (digits.startsWith('8') || digits.startsWith('7')) {
        digits = digits.slice(1);
    }

    digits = digits.slice(0, 10);

    if (!digits.length) return '';

    const part1 = digits.slice(0, 3);
    const part2 = digits.slice(3, 6);
    const part3 = digits.slice(6, 8);
    const part4 = digits.slice(8, 10);

    let result = '+7';
    if (part1.length) result += ` (${part1}`;
    if (part1.length === 3) result += ')';
    if (part2.length) result += ` ${part2}`;
    if (part3.length) result += `-${part3}`;
    if (part4.length) result += `-${part4}`;

    return result;
}

function handlePhoneInput(event) {
    const input = event.target;
    const cursor = input.selectionStart ?? input.value.length;
    const digitsBeforeCursor = input.value.slice(0, cursor).replace(/\D/g, '').length;
    const formatted = formatRussianPhone(input.value);

    contactForm.value.phone = formatted;
    input.value = formatted;

    // Keep the caret near the same digit while the mask inserts punctuation.
    let nextCursor = 0;
    let seenDigits = 0;
    while (nextCursor < formatted.length && seenDigits < digitsBeforeCursor) {
        if (/\d/.test(formatted[nextCursor])) seenDigits++;
        nextCursor++;
    }
    if (digitsBeforeCursor === 0) nextCursor = Math.min(formatted.length, 2);

    requestAnimationFrame(() => input.setSelectionRange(nextCursor, nextCursor));
}

async function continueToCalculator() {
    submitError.value = '';

    if (!contactForm.value.personalDataConsent) {
        submitError.value = 'Для продолжения необходимо дать согласие на обработку персональных данных.';
        return;
    }

    const payload = {
        name: contactForm.value.name.trim(),
        phone: contactForm.value.phone.trim(),
        email: contactForm.value.email.trim(),
        consents: {
            personal_data: contactForm.value.personalDataConsent,
            marketing: contactForm.value.marketingConsent,
        },
        source: 'app_calculator',
        submitted_at: new Date().toISOString(),
    };

    isSubmitting.value = true;

    try {
        // Если передан серверный обработчик, сначала сохраняем лид.
        // При ошибке не переводим пользователя в калькулятор.
        if (props.saveContacts) {
            const result = await props.saveContacts(payload);
            if (result?.success === false) {
                throw new Error(result.message || 'Сервер не подтвердил сохранение контакта');
            }
        }

        savedContact.value = payload;
        emit('contacts-submitted', payload);

        showCalculator.value = true;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    } catch (error) {
        console.error('Не удалось сохранить контактные данные:', error);
        submitError.value = 'Не удалось отправить данные. Проверьте соединение и попробуйте ещё раз.';
    } finally {
        isSubmitting.value = false;
    }
}
</script>

<template>
    <div v-if="!showCalculator" class="app-builder" @keydown.esc="showHelpModal = false">
        <header class="builder-header">
            <div class="header-inner">
                <div class="brand">
                    <div class="brand-mark">
                        <i class="fa-solid fa-cube"></i>
                    </div>
                    <div>
                        <strong>MY<span>PWA</span></strong>
                        <small>Конструктор приложений</small>
                    </div>
                </div>

                <div class="header-progress">
                    <span>Создание приложения</span>
                    <div class="progress-track">
                        <div class="progress-value"></div>
                    </div>
                    <small>Шаг 1 из 5</small>
                </div>

                <button
                    type="button"
                    class="header-help"
                    aria-haspopup="dialog"
                    :aria-expanded="showHelpModal"
                    @click="showHelpModal = true"
                >
                    <i class="fa-regular fa-circle-question"></i>
                    <span>Нужна помощь?</span>
                </button>
            </div>
        </header>

        <div
            v-if="showHelpModal"
            class="help-modal-backdrop"
            role="presentation"
            @click.self="showHelpModal = false"
            @keydown.esc="showHelpModal = false"
        >
            <section
                class="help-modal"
                role="dialog"
                aria-modal="true"
                aria-labelledby="help-modal-title"
                aria-describedby="help-modal-description"
            >
                <div class="help-modal-header">
                    <div class="help-modal-heading">
                        <span class="help-modal-icon"><i class="fa-regular fa-circle-question"></i></span>
                        <div>
                            <span class="help-modal-eyebrow">МЫ ПОМОЖЕМ РАЗОБРАТЬСЯ</span>
                            <h2 id="help-modal-title">Как создать приложение?</h2>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="help-modal-close"
                        aria-label="Закрыть окно помощи"
                        @click="showHelpModal = false"
                    >
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <p id="help-modal-description" class="help-modal-lead">
                    Процесс состоит из нескольких простых шагов. Необязательно заранее знать,
                    какие именно функции нужны вашему бизнесу — конфигурацию можно подобрать в калькуляторе.
                </p>

                <div class="help-steps">
                    <article class="help-step">
                        <span class="help-step-number">01</span>
                        <div>
                            <strong>Оставьте контакты</strong>
                            <p>Укажите имя и телефон. Электронную почту можно добавить по желанию. Контакты сохраняются перед переходом к настройке.</p>
                        </div>
                    </article>
                    <article class="help-step">
                        <span class="help-step-number">02</span>
                        <div>
                            <strong>Соберите конфигурацию</strong>
                            <p>В калькуляторе выберите подходящие возможности и параметры приложения для вашего бизнеса.</p>
                        </div>
                    </article>
                    <article class="help-step">
                        <span class="help-step-number">03</span>
                        <div>
                            <strong>Посмотрите расчёт</strong>
                            <p>Система рассчитает стоимость выбранной конфигурации. Расчёт не обязывает вас оформлять заказ.</p>
                        </div>
                    </article>
                </div>

                <div class="help-modal-note">
                    <i class="fa-solid fa-lightbulb"></i>
                    <span>Можно начать с примерной конфигурации и вернуться к настройкам позже.</span>
                </div>

                <div class="help-modal-actions">
                    <button type="button" class="help-modal-primary" @click="showHelpModal = false">
                        Понятно, продолжить
                        <i class="fa-solid fa-arrow-right"></i>
                    </button>
                </div>
            </section>
        </div>

        <main class="builder-main">
            <div class="builder-intro">
                <div class="eyebrow">
                    <span class="eyebrow-dot"></span>
                    ВАШ БИЗНЕС — ВАШЕ ПРИЛОЖЕНИЕ
                </div>

                <h1>
                    Давайте<br>
                    <span>знакомиться.</span>
                </h1>

                <p>
                    Оставьте контакты, чтобы мы могли сохранить ваш запрос и связаться с вами.
                    После этого вы сможете спокойно собрать конфигурацию приложения и рассчитать стоимость.
                </p>
            </div>

            <div class="builder-layout">
                <section class="contact-section">
                    <div class="section-heading">
                        <div>
                            <h2>Как с вами связаться?</h2>
                            <p>Заполните контактные данные — это займёт меньше минуты.</p>
                        </div>
                        <span class="optional-label">ШАГ 1</span>
                    </div>

                    <form class="contact-form" @submit.prevent="continueToCalculator">
                        <div class="form-field">
                            <label for="contact-name">Ваше имя <span>*</span></label>
                            <input
                                id="contact-name"
                                v-model="contactForm.name"
                                type="text"
                                autocomplete="name"
                                placeholder="Как к вам обращаться?"
                                maxlength="120"
                                required
                            >
                        </div>

                        <div class="form-field">
                            <label for="contact-phone">Телефон <span>*</span></label>
                            <input
                                id="contact-phone"
                                :value="contactForm.phone"
                                @input="handlePhoneInput"
                                type="tel"
                                inputmode="tel"
                                autocomplete="tel"
                                placeholder="+7 (999) 123-45-67"
                                maxlength="18"
                                minlength="18"
                                pattern="\+7 \(\d{3}\) \d{3}-\d{2}-\d{2}"
                                title="Введите номер в формате +7 (999) 123-45-67"
                                required
                            >
                            <small>Используем, чтобы связаться по вашему запросу.</small>
                        </div>

                        <div class="form-field">
                            <label for="contact-email">Электронная почта <span class="field-optional">необязательно</span></label>
                            <input
                                id="contact-email"
                                v-model="contactForm.email"
                                type="email"
                                autocomplete="email"
                                placeholder="name@example.ru"
                                maxlength="190"
                            >
                        </div>

                        <div class="consent-panel">
                            <label class="consent-item">
                                <input
                                    v-model="contactForm.personalDataConsent"
                                    type="checkbox"
                                    required
                                >
                                <span class="custom-checkbox"></span>
                                <span class="consent-copy">
                                    Даю <a :href="personalDataConsentUrl" target="_blank" rel="noopener noreferrer">согласие на обработку персональных данных</a>
                                    для обработки моего обращения и связи со мной. <b>*</b>
                                </span>
                            </label>

                            <label class="consent-item consent-optional">
                                <input
                                    v-model="contactForm.marketingConsent"
                                    type="checkbox"
                                >
                                <span class="custom-checkbox"></span>
                                <span class="consent-copy">
                                    Согласен(на) получать новости, специальные предложения и рекламные сообщения.
                                    Согласие добровольное, его можно отозвать.
                                </span>
                            </label>
                        </div>

                        <p v-if="submitError" class="form-error" role="alert">{{ submitError }}</p>

                        <div class="form-note">
                            <i class="fa-solid fa-lock"></i>
                            Ознакомьтесь с <a :href="privacyPolicyUrl" target="_blank" rel="noopener noreferrer">политикой обработки персональных данных</a>.
                            Данные используются для обработки вашего обращения.
                        </div>

                        <button
                            type="submit"
                            class="continue-button form-submit"
                            :disabled="isSubmitting"
                        >
                            {{ isSubmitting ? 'Сохраняем данные...' : 'Перейти к калькулятору' }}
                            <i v-if="!isSubmitting" class="fa-solid fa-arrow-right"></i>
                            <i v-else class="fa-solid fa-spinner fa-spin"></i>
                        </button>
                    </form>
                </section>

                <aside class="builder-aside">
                    <div class="preview-card">
                        <div class="preview-top">
                            <span class="preview-label">ВАШ БУДУЩИЙ ПРОДУКТ</span>
                            <span class="live-dot"></span>
                        </div>

                        <div class="preview-visual">
                            <div class="preview-glow"></div>
                            <div class="phone-mockup">
                                <div class="phone-camera"></div>
                                <div class="phone-screen">
                                    <div class="mock-logo"><i class="fa-solid fa-cube"></i></div>
                                    <div class="mock-line"></div>
                                    <div class="mock-line short"></div>
                                    <div class="mock-banner"></div>
                                    <div class="mock-products"><div></div><div></div><div></div></div>
                                    <div class="mock-nav">
                                        <i class="fa-solid fa-house"></i>
                                        <i class="fa-solid fa-heart"></i>
                                        <i class="fa-solid fa-user"></i>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="preview-description">
                            <div class="preview-status">
                                <span class="status-dot"></span>
                                Можно начать настройку
                            </div>
                            <h3>Приложение вашей мечты</h3>
                            <p>Подберём необходимые функции и создадим удобный цифровой инструмент для вашего бизнеса.</p>
                        </div>
                    </div>

                    <div class="benefits">
                        <div class="benefit-item">
                            <div class="benefit-icon"><i class="fa-solid fa-shield-halved"></i></div>
                            <div><strong>Контакты сохраняются сразу</strong><span>Даже если вы не закончите расчёт</span></div>
                        </div>
                        <div class="benefit-item">
                            <div class="benefit-icon"><i class="fa-solid fa-sliders"></i></div>
                            <div><strong>Расчёт без обязательств</strong><span>Сначала соберите нужную конфигурацию</span></div>
                        </div>
                        <div class="benefit-item">
                            <div class="benefit-icon"><i class="fa-solid fa-gift"></i></div>
                            <div><strong>7 дней тестирования</strong><span>Попробуйте приложение бесплатно</span></div>
                        </div>
                    </div>
                </aside>
            </div>
        </main>

        <footer class="site-footer">
            <div class="site-footer-inner">
                <div class="site-footer-brand">
                    <div class="footer-brand-mark"><i class="fa-solid fa-cube"></i></div>
                    <div>
                        <strong>MY<span>PWA</span></strong>
                        <small>Конструктор приложений для бизнеса</small>
                    </div>
                </div>

                <p class="site-footer-copy">Создавайте цифровые инструменты, которые помогают бизнесу расти.</p>

                <nav class="site-footer-links" aria-label="Правовая информация">
                    <a :href="privacyPolicyUrl" target="_blank" rel="noopener noreferrer">Политика конфиденциальности</a>
                    <a :href="personalDataConsentUrl" target="_blank" rel="noopener noreferrer">Обработка персональных данных</a>
                </nav>

                <div class="site-footer-bottom">
                    <span>© {{ new Date().getFullYear() }} mypwa. Все права защищены.</span>
                    <span><i class="fa-solid fa-shield-halved"></i> Ваши данные защищены</span>
                </div>
            </div>
        </footer>
    </div>

    <CostCalculator v-else :initial-contact="savedContact" />
</template>

<style scoped>

* {
    box-sizing: border-box;
}

.app-builder {
    --accent: #635bff;
    --accent-dark: #5047e5;
    --text: #20243a;
    --muted: #85899d;
    --border: #e9eaf2;

    min-height: 100vh;
    display: flex;
    flex-direction: column;
    background:
        radial-gradient(ellipse at 75% 15%, rgba(99,91,255,.07), transparent 35%),
        #f7f8fc;
    color: var(--text);
    font-family: inherit;
}

.builder-header {
    height: 82px;
    background: rgba(255,255,255,.88);
    border-bottom: 1px solid var(--border);
    backdrop-filter: blur(16px);
}

.header-inner {
    max-width: 1440px;
    height: 100%;
    padding: 0 42px;
    margin: auto;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.brand {
    display: flex;
    align-items: center;
    gap: 12px;
}

.brand-mark {
    width: 43px;
    height: 43px;
    display: grid;
    place-items: center;
    color: white;
    background: linear-gradient(135deg, #817aff, #5047e5);
    border-radius: 14px;
    box-shadow: 0 5px 15px rgba(99,91,255,.24);
    font-size: 19px;
}

.brand strong {
    display: block;
    font-size: 19px;
    letter-spacing: 1px;
    font-weight: 900;
}

.brand strong span {
    color: var(--accent);
}

.brand small {
    display: block;
    font-size: 11px;
    color: var(--muted);
    margin-top: 2px;
}

.header-progress {
    width: 220px;
    display: grid;
    grid-template-columns: 1fr auto;
    gap: 7px 12px;
    font-size: 11px;
    color: #777c90;
}

.header-progress small {
    text-align: right;
}

.progress-track {
    height: 5px;
    border-radius: 10px;
    background: #e9e9f2;
    grid-column: 1 / -1;
    grid-row: 2;
    overflow: hidden;
}

.progress-value {
    width: 20%;
    height: 100%;
    background: var(--accent);
    border-radius: inherit;
}

.header-help {
    display: flex;
    gap: 9px;
    align-items: center;
    color: #73788d;
    font-size: 13px;
}

.header-help {
    border: 0;
    padding: 10px 13px;
    border-radius: 10px;
    background: #f3f2ff;
    cursor: pointer;
    font: inherit;
    transition: background .2s ease, color .2s ease;
}

.header-help:hover {
    color: #5147d5;
    background: #eae8ff;
}

.header-help:focus-visible,
.help-modal button:focus-visible {
    outline: 3px solid rgba(99,91,255,.25);
    outline-offset: 3px;
}

/* Help dialog */
.help-modal-backdrop {
    position: fixed;
    z-index: 1000;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 24px;
    overflow-y: auto;
    background: rgba(22, 23, 43, .58);
    backdrop-filter: blur(7px);
    animation: help-fade-in .18s ease both;
}

.help-modal {
    width: min(100%, 590px);
    max-height: min( calc(100svh - 48px), 760px );
    overflow-y: auto;
    padding: 28px;
    border: 1px solid rgba(255,255,255,.75);
    border-radius: 22px;
    background: #fff;
    color: #252940;
    box-shadow: 0 28px 90px rgba(18, 19, 43, .28);
    animation: help-modal-in .22s ease both;
}

.help-modal-header,
.help-modal-heading {
    display: flex;
    align-items: center;
}

.help-modal-header {
    justify-content: space-between;
    gap: 16px;
}

.help-modal-heading { gap: 13px; }

.help-modal-icon {
    width: 46px;
    height: 46px;
    flex: 0 0 46px;
    display: grid;
    place-items: center;
    border-radius: 14px;
    color: #6258e8;
    background: #f0efff;
    font-size: 19px;
}

.help-modal-eyebrow {
    display: block;
    margin-bottom: 5px;
    color: #7771d9;
    font-size: 9px;
    font-weight: 800;
    letter-spacing: 1.15px;
}

.help-modal h2 {
    margin: 0;
    color: #252940;
    font-size: 23px;
    line-height: 1.2;
    letter-spacing: -.6px;
}

.help-modal-close {
    width: 36px;
    height: 36px;
    flex: 0 0 36px;
    display: grid;
    place-items: center;
    border: 0;
    border-radius: 10px;
    color: #777d91;
    background: #f4f5f9;
    cursor: pointer;
    font-size: 15px;
}

.help-modal-close:hover { color: #292d43; background: #e9eaf2; }

.help-modal-lead {
    margin: 20px 0 22px;
    color: #74798d;
    font-size: 13px;
    line-height: 1.7;
}

.help-steps {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.help-step {
    display: grid;
    grid-template-columns: 42px minmax(0, 1fr);
    gap: 13px;
    padding: 15px;
    border: 1px solid #ececf4;
    border-radius: 13px;
    background: #fcfcfe;
}

.help-step-number {
    width: 38px;
    height: 38px;
    display: grid;
    place-items: center;
    border-radius: 11px;
    color: #6258e8;
    background: #f0efff;
    font-size: 11px;
    font-weight: 850;
}

.help-step strong {
    display: block;
    margin: 1px 0 5px;
    color: #30344a;
    font-size: 13px;
}

.help-step p {
    margin: 0;
    color: #7d8295;
    font-size: 11px;
    line-height: 1.6;
}

.help-modal-note {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    margin-top: 16px;
    padding: 13px 14px;
    border-radius: 11px;
    color: #69658f;
    background: #f5f4ff;
    font-size: 11px;
    line-height: 1.55;
}

.help-modal-note i { margin-top: 1px; color: #756ce5; }

.help-modal-actions {
    display: flex;
    justify-content: flex-end;
    margin-top: 22px;
}

.help-modal-primary {
    min-height: 44px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    padding: 0 18px;
    border: 0;
    border-radius: 10px;
    color: #fff;
    background: linear-gradient(135deg, #756dff, #554ce8);
    box-shadow: 0 6px 16px rgba(99,91,255,.2);
    font: inherit;
    font-size: 12px;
    font-weight: 750;
    cursor: pointer;
}

.help-modal-primary:hover { filter: brightness(1.04); }

@keyframes help-fade-in { from { opacity: 0; } to { opacity: 1; } }
@keyframes help-modal-in {
    from { opacity: 0; transform: translateY(10px) scale(.985); }
    to { opacity: 1; transform: translateY(0) scale(1); }
}

.header-help i {
    color: var(--accent);
    font-size: 17px;
}

.builder-main {
    width: 100%;
    flex: 1 0 auto;
    max-width: 1320px;
    margin: 0 auto;
    padding: 65px 35px 50px;
}

.builder-intro {
    max-width: 700px;
    margin-bottom: 54px;
}

.eyebrow {
    display: flex;
    align-items: center;
    gap: 9px;
    font-size: 10px;
    letter-spacing: 1.8px;
    font-weight: 800;
    color: var(--accent);
    margin-bottom: 22px;
}

.eyebrow-dot,
.live-dot,
.status-dot {
    width: 7px;
    height: 7px;
    background: #635bff;
    border-radius: 50%;
}

.builder-intro h1 {
    font-size: clamp(42px, 5vw, 64px);
    line-height: 1.08;
    letter-spacing: -3px;
    font-weight: 850;
    margin: 0 0 22px;
}

.builder-intro h1 span {
    color: var(--accent);
}

.builder-intro p {
    color: #777d91;
    font-size: 16px;
    line-height: 1.8;
    max-width: 620px;
    margin: 0;
}

.builder-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 340px;
    gap: 45px;
    align-items: start;
}

.section-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    margin-bottom: 22px;
}

.section-heading h2 {
    font-size: 21px;
    font-weight: 800;
    margin: 0 0 7px;
}

.section-heading p {
    font-size: 13px;
    color: var(--muted);
    margin: 0;
}

.optional-label {
    flex-shrink: 0;
    font-size: 9px;
    letter-spacing: 1px;
    color: #8d8ba8;
    background: #efeffb;
    padding: 8px 11px;
    border-radius: 7px;
    font-weight: 800;
}

.business-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 13px;
}

.business-card {
    position: relative;
    min-height: 175px;
    padding: 20px;
    background: white;
    border: 1px solid var(--border);
    border-radius: 17px;
    text-align: left;
    cursor: pointer;
    transition: .22s ease;
    overflow: hidden;
}

.business-card:hover {
    transform: translateY(-3px);
    border-color: #c9c5ff;
    box-shadow: 0 12px 30px rgba(43,42,90,.06);
}

.business-card.active {
    border: 1.5px solid var(--accent);
    background: linear-gradient(145deg, #fff, #f8f7ff);
    box-shadow: 0 8px 28px rgba(99,91,255,.10);
}

.card-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 19px;
}

.business-icon {
    width: 45px;
    height: 45px;
    display: grid;
    place-items: center;
    border-radius: 13px;
    background: #f0efff;
    color: var(--accent);
    font-size: 19px;
    transition: .2s;
}

.business-card.active .business-icon {
    color: white;
    background: var(--accent);
}

.selection-indicator {
    width: 22px;
    height: 22px;
    display: grid;
    place-items: center;
    border-radius: 50%;
    border: 1.5px solid #e4e5ee;
    color: transparent;
    font-size: 10px;
}

.business-card.active .selection-indicator {
    color: white;
    border-color: var(--accent);
    background: var(--accent);
}

.card-content {
    display: flex;
    flex-direction: column;
    gap: 8px;
    max-width: 90%;
}

.card-content strong {
    font-size: 15px;
    font-weight: 750;
}

.card-content span {
    font-size: 11px;
    line-height: 1.55;
    color: var(--muted);
}

.card-number {
    position: absolute;
    right: 17px;
    bottom: 12px;
    color: #eff0f5;
    font-size: 24px;
    font-weight: 900;
}

.business-card.active .card-number {
    color: #e7e5ff;
}

.custom-business {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-top: 15px;
    padding: 16px 19px;
    border: 1px dashed #c9c6eb;
    border-radius: 14px;
    color: #5f5a9e;
    cursor: pointer;
    background: rgba(255,255,255,.5);
}

.custom-icon {
    width: 37px;
    height: 37px;
    display: grid;
    place-items: center;
    border-radius: 11px;
    background: #efedff;
    color: var(--accent);
}

.custom-business div:nth-child(2) {
    display: flex;
    flex-direction: column;
    gap: 4px;
    flex: 1;
}

.custom-business strong {
    font-size: 12px;
}

.custom-business span {
    font-size: 10px;
    color: #8988a7;
}

.custom-business > i {
    font-size: 12px;
}

.preview-card {
    background: #24243e;
    color: white;
    border-radius: 22px;
    overflow: hidden;
    box-shadow: 0 20px 50px rgba(32,32,65,.14);
}

.preview-top {
    padding: 20px 22px 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.preview-label {
    color: #a7a5c9;
    font-size: 9px;
    letter-spacing: 1.5px;
    font-weight: 800;
}

.live-dot {
    background: #70d9a5;
    box-shadow: 0 0 12px #70d9a5;
}

.preview-visual {
    height: 225px;
    position: relative;
    display: flex;
    justify-content: center;
    align-items: center;
    overflow: hidden;
}

.preview-glow {
    position: absolute;
    width: 210px;
    height: 210px;
    border-radius: 50%;
    background: #635bff;
    filter: blur(75px);
    opacity: .45;
}

.phone-mockup {
    position: relative;
    width: 117px;
    height: 205px;
    padding: 7px;
    background: #11111f;
    border: 2px solid #69698c;
    border-radius: 23px;
    box-shadow: 0 20px 35px rgba(0,0,0,.4);
    transform: rotate(-5deg);
}

.phone-camera {
    position: absolute;
    z-index: 2;
    top: 10px;
    left: 50%;
    transform: translateX(-50%);
    width: 32px;
    height: 8px;
    background: #11111f;
    border-radius: 10px;
}

.phone-screen {
    height: 100%;
    background: white;
    border-radius: 17px;
    padding: 22px 9px 8px;
    overflow: hidden;
}

.mock-logo {
    width: 24px;
    height: 24px;
    background: #635bff;
    color: white;
    display: grid;
    place-items: center;
    border-radius: 7px;
    font-size: 10px;
    margin-bottom: 9px;
}

.mock-line {
    width: 70%;
    height: 5px;
    border-radius: 5px;
    background: #25243d;
    margin-bottom: 5px;
}

.mock-line.short {
    width: 45%;
    background: #d7d8e2;
}

.mock-banner {
    height: 65px;
    background: linear-gradient(135deg, #c2bcff, #635bff);
    border-radius: 7px;
    margin-top: 10px;
}

.mock-products {
    display: flex;
    gap: 5px;
    margin-top: 9px;
}

.mock-products div {
    height: 29px;
    flex: 1;
    background: #eeeefa;
    border-radius: 5px;
}

.mock-nav {
    display: flex;
    justify-content: space-around;
    margin-top: 12px;
    color: #635bff;
    font-size: 9px;
}

.preview-description {
    padding: 0 22px 23px;
}

.preview-status {
    display: flex;
    align-items: center;
    gap: 7px;
    font-size: 10px;
    color: #aaa9c8;
    margin-bottom: 10px;
}

.status-dot {
    width: 6px;
    height: 6px;
    background: #70d9a5;
}

.preview-description h3 {
    font-size: 19px;
    font-weight: 800;
    margin: 0 0 8px;
}

.preview-description p {
    font-size: 11px;
    line-height: 1.7;
    color: #b0afc9;
    margin: 0;
}

.benefits {
    padding: 21px 5px;
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.benefit-item {
    display: flex;
    align-items: center;
    gap: 13px;
}

.benefit-icon {
    width: 37px;
    height: 37px;
    display: grid;
    place-items: center;
    border-radius: 11px;
    background: #eeedff;
    color: var(--accent);
    font-size: 14px;
}

.benefit-item div:last-child {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.benefit-item strong {
    font-size: 12px;
}

.benefit-item span {
    font-size: 10px;
    color: var(--muted);
}

.site-footer {
    flex: 0 0 auto;
    margin-top: 30px;
    background: #202039;
    color: #fff;
}

.site-footer-inner {
    max-width: 1320px;
    margin: 0 auto;
    padding: 30px 35px 18px;
}

.site-footer-brand {
    display: flex;
    align-items: center;
    gap: 11px;
}

.footer-brand-mark {
    width: 38px;
    height: 38px;
    display: grid;
    place-items: center;
    border-radius: 11px;
    color: #fff;
    background: linear-gradient(135deg, #817aff, #5047e5);
}

.site-footer-brand strong {
    display: block;
    font-size: 16px;
    letter-spacing: 1px;
}

.site-footer-brand strong span { color: #918bff; }
.site-footer-brand small {
    display: block;
    margin-top: 3px;
    color: #a7a5c9;
    font-size: 10px;
}

.site-footer-copy {
    margin: 15px 0 18px;
    color: #b0afc9;
    font-size: 12px;
    line-height: 1.6;
}

.site-footer-links {
    display: flex;
    flex-wrap: wrap;
    gap: 12px 24px;
    padding-bottom: 18px;
    border-bottom: 1px solid rgba(255,255,255,.1);
}

.site-footer-links a {
    color: #d0cfe2;
    font-size: 11px;
    text-decoration: none;
    transition: color .2s ease;
}

.site-footer-links a:hover { color: #fff; }

.site-footer-bottom {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    padding-top: 15px;
    color: #85849f;
    font-size: 10px;
}

.site-footer-bottom i { color: #70d9a5; margin-right: 5px; }

.footer-inner {
    max-width: 1320px;
    min-height: 78px;
    padding: 12px 35px;
    margin: auto;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
}

.footer-hint {
    color: #85899d;
    font-size: 11px;
    display: flex;
    gap: 8px;
    align-items: center;
}

.footer-hint i {
    color: #4ab88a;
}

.footer-actions {
    display: flex;
    align-items: center;
    gap: 20px;
}

.selected-hint {
    color: #777d91;
    font-size: 11px;
}

.selected-hint i {
    color: #36ae7c;
    margin-right: 5px;
}

.continue-button {
    border: 0;
    border-radius: 12px;
    padding: 14px 23px;
    background: linear-gradient(135deg, #756dff, #554ce8);
    color: white;
    font-size: 12px;
    font-weight: 750;
    display: flex;
    align-items: center;
    gap: 15px;
    cursor: pointer;
    box-shadow: 0 6px 16px rgba(99,91,255,.23);
    transition: .2s;
}

.continue-button:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 9px 22px rgba(99,91,255,.32);
}

.continue-button:disabled {
    opacity: .4;
    cursor: not-allowed;
    box-shadow: none;
}

@media (max-width: 1000px) {
    .builder-layout {
        grid-template-columns: 1fr;
    }

    .builder-aside {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }

    .benefits {
        justify-content: center;
    }
}

@media (max-width: 650px) {
    .header-inner {
        padding: 0 18px;
    }

    .header-progress {
        display: none;
    }

    .header-help {
        display: inline-flex;
        padding: 8px 10px;
        gap: 7px;
        font-size: 11px;
    }

    .header-help i { font-size: 15px; }

    .builder-main {
        padding: 42px 18px 30px;
    }

    .builder-intro {
        margin-bottom: 35px;
    }

    .builder-intro h1 {
        letter-spacing: -2px;
    }

    .builder-intro p {
        font-size: 14px;
    }

    .business-grid {
        grid-template-columns: 1fr;
    }

    .business-card {
        min-height: 140px;
    }

    .builder-aside {
        grid-template-columns: 1fr;
    }

    .footer-inner {
        padding: 12px 18px;
    }

    .footer-hint,
    .selected-hint {
        display: none;
    }

    .footer-actions {
        width: 100%;
    }

    .continue-button {
        width: 100%;
        justify-content: center;
    }

    .section-heading {
        align-items: flex-start;
    }

    .optional-label {
        display: none;
    }
}

.contact-form {
    display: flex;
    flex-direction: column;
    gap: 20px;
    padding: 28px;
    background: #fff;
    border: 1px solid #e9eaf2;
    border-radius: 20px;
    box-shadow: 0 14px 40px rgba(32, 36, 58, .045);
}
.form-field { display: flex; flex-direction: column; gap: 8px; }
.form-field label { color: #292d43; font-size: 13px; font-weight: 750; }
.form-field label > span:first-child { color: #e05268; }
.form-field .field-optional { margin-left: 8px; color: #999daf; font-size: 10px; font-weight: 500; }
.form-field input {
    width: 100%; min-height: 50px; padding: 0 15px;
    color: #252940; background: #fbfbfe; border: 1px solid #e5e6ef;
    border-radius: 11px; outline: none; font: inherit; font-size: 14px;
    transition: border-color .2s, box-shadow .2s, background .2s;
}
.form-field input:focus { background: #fff; border-color: #817aff; box-shadow: 0 0 0 4px rgba(99,91,255,.10); }
.form-field input::placeholder { color: #adb0bf; }
.form-field small { color: #9296a8; font-size: 11px; }
.consent-panel {
    display: flex; flex-direction: column; gap: 15px;
    padding: 18px; background: #f8f8fc; border: 1px solid #ececf4; border-radius: 13px;
}
.consent-item { position: relative; display: grid; grid-template-columns: 18px 1fr; gap: 11px; align-items: start; cursor: pointer; }
.consent-item input { position: absolute; width: 1px; height: 1px; opacity: 0; }
.custom-checkbox {
    width: 18px; height: 18px; margin-top: 1px; border: 1.5px solid #c9cada;
    border-radius: 5px; background: #fff; transition: .18s; position: relative;
}
.consent-item input:checked + .custom-checkbox { background: #635bff; border-color: #635bff; }
.consent-item input:checked + .custom-checkbox::after {
    content: ''; position: absolute; left: 5px; top: 2px; width: 5px; height: 9px;
    border: solid #fff; border-width: 0 2px 2px 0; transform: rotate(45deg);
}
.consent-item input:focus-visible + .custom-checkbox { outline: 3px solid rgba(99,91,255,.2); }
.consent-copy { color: #686d82; font-size: 11px; line-height: 1.65; }
.consent-copy a { color: #5b53e8; text-decoration: underline; text-underline-offset: 2px; }
.consent-copy b { color: #e05268; }
.consent-optional { padding-top: 14px; border-top: 1px solid #e8e8f0; }
.form-note { display: flex; align-items: center; gap: 9px; color: #8a8ea1; font-size: 11px; line-height: 1.5; }
.form-note i { color: #45ad83; }
.form-error { margin: -8px 0 0; color: #c83e54; font-size: 12px; }
.form-submit { width: 100%; justify-content: center; min-height: 52px; }
.form-submit:disabled { opacity: .65; cursor: wait; transform: none; }
@media (max-width: 650px) {
    .contact-form { padding: 19px; gap: 17px; }
    .consent-panel { padding: 15px; }
}

/* =========================================================
   CONTACT FORM — REFINED RESPONSIVE LAYOUT
   Visual-only overrides; form logic and data flow are intact.
   ========================================================= */

.app-builder {
    --accent: #6258e8;
    --accent-dark: #5147d5;
    --text: #202338;
    --muted: #737991;
    --border: #e7e9f1;
    min-height: 100vh;
    padding-bottom: 36px;
    background:
        radial-gradient(ellipse at 82% 0%, rgba(98, 88, 232, .075), transparent 34%),
        #f5f6fa;
}

.builder-header {
    height: 72px;
    background: rgba(255,255,255,.92);
    border-bottom: 1px solid #e9eaf0;
}

.header-inner {
    max-width: 1180px;
    padding: 0 28px;
}

.brand-mark {
    width: 40px;
    height: 40px;
    border-radius: 12px;
}

.header-progress {
    width: 190px;
}

.builder-main {
    max-width: 1180px;
    padding: 48px 28px 44px;
}

.builder-intro {
    max-width: 760px;
    margin: 0 auto 30px;
    text-align: center;
}

.eyebrow {
    justify-content: center;
    margin-bottom: 14px;
    font-size: 10px;
    letter-spacing: 1.5px;
}

.builder-intro h1 {
    font-size: clamp(34px, 4vw, 48px);
    line-height: 1.12;
    letter-spacing: -1.8px;
    margin: 0 0 13px;
    font-weight: 800;
}

.builder-intro p {
    max-width: 650px;
    margin: 0 auto;
    color: #70768b;
    font-size: 15px;
    line-height: 1.65;
}

.builder-layout {
    max-width: 1000px;
    margin: 0 auto;
    grid-template-columns: minmax(0, 1fr) 290px;
    gap: 22px;
    align-items: stretch;
}

.contact-section {
    min-width: 0;
    padding: 30px;
    background: #fff;
    border: 1px solid #e9eaf1;
    border-radius: 20px;
    box-shadow: 0 12px 38px rgba(31, 35, 65, .055);
}

.section-heading {
    align-items: flex-start;
    margin-bottom: 24px;
}

.section-heading h2 {
    margin: 0 0 6px;
    color: #24283d;
    font-size: 21px;
    line-height: 1.25;
    letter-spacing: -.35px;
}

.section-heading p {
    color: #81869a;
    font-size: 13px;
    line-height: 1.5;
}

.optional-label {
    padding: 7px 10px;
    color: #6258d9;
    background: #f0efff;
    border-radius: 8px;
    font-size: 9px;
}

.contact-form {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px 16px;
}

.form-field {
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.form-field:nth-child(3) {
    grid-column: 1 / -1;
}

.form-field label {
    color: #373b50;
    font-size: 12px;
    font-weight: 700;
}

.form-field label > span:first-child:not(.field-optional) {
    color: #e05b69;
}

.form-field .field-optional {
    margin-left: 5px;
    color: #9a9eae;
    font-size: 10px;
    font-weight: 500;
}

.form-field input {
    width: 100%;
    min-width: 0;
    height: 48px;
    padding: 0 14px;
    border: 1px solid #dfe2eb;
    border-radius: 11px;
    outline: none;
    background: #fbfcfe;
    color: #25293d;
    font: inherit;
    font-size: 13px;
    transition: border-color .18s ease, box-shadow .18s ease, background .18s ease;
}

.form-field input::placeholder {
    color: #a4a8b7;
}

.form-field input:hover {
    border-color: #c8c9dc;
}

.form-field input:focus {
    border-color: #766de9;
    background: #fff;
    box-shadow: 0 0 0 3px rgba(98, 88, 232, .11);
}

.form-field small {
    color: #9297a8;
    font-size: 10px;
    line-height: 1.4;
}

.consent-panel {
    grid-column: 1 / -1;
    display: flex;
    flex-direction: column;
    gap: 13px;
    margin-top: 2px;
    padding: 17px 18px;
    border: 1px solid #e9eaf1;
    border-radius: 13px;
    background: #fafbfe;
}

.consent-item {
    display: grid;
    grid-template-columns: 18px minmax(0, 1fr);
    align-items: start;
    gap: 11px;
    margin: 0;
    cursor: pointer;
}

.consent-item input {
    position: absolute;
    width: 1px;
    height: 1px;
    opacity: 0;
    pointer-events: none;
}

.custom-checkbox {
    width: 18px;
    height: 18px;
    display: block;
    margin-top: 1px;
    border: 1.5px solid #c8ccda;
    border-radius: 5px;
    background: #fff;
    transition: .16s ease;
}

.consent-item input:checked + .custom-checkbox {
    border-color: #6258e8;
    background: #6258e8;
    box-shadow: inset 0 0 0 3px #fff;
}

.consent-item input:focus-visible + .custom-checkbox {
    outline: 3px solid rgba(98, 88, 232, .2);
    outline-offset: 2px;
}

.consent-copy {
    color: #656b80;
    font-size: 11px;
    line-height: 1.55;
}

.consent-copy a,
.form-note a {
    color: #554bd2;
    font-weight: 650;
    text-decoration: underline;
    text-decoration-color: rgba(85, 75, 210, .35);
    text-underline-offset: 2px;
}

.consent-copy a:hover,
.form-note a:hover {
    text-decoration-color: currentColor;
}

.consent-copy b {
    color: #df5968;
}

.consent-optional .consent-copy {
    color: #858a9b;
}

.form-error {
    grid-column: 1 / -1;
    margin: 0;
    padding: 11px 13px;
    border: 1px solid #f2c9ce;
    border-radius: 9px;
    background: #fff6f7;
    color: #b63d4b;
    font-size: 12px;
    line-height: 1.45;
}

.form-note {
    grid-column: 1 / -1;
    display: flex;
    align-items: flex-start;
    gap: 8px;
    margin-top: -3px;
    color: #8a8fa0;
    font-size: 10px;
    line-height: 1.55;
}

.form-note i {
    flex: 0 0 auto;
    margin-top: 1px;
    color: #55a886;
}

.form-submit {
    grid-column: 1 / -1;
    width: 100%;
    min-height: 50px;
    justify-content: center;
    border-radius: 11px;
    font-size: 13px;
    font-weight: 700;
}

.form-submit:disabled {
    opacity: .65;
    cursor: wait;
}

.builder-aside {
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.preview-card {
    border-radius: 18px;
    background: linear-gradient(145deg, #292747, #202039);
    box-shadow: 0 12px 32px rgba(32, 32, 65, .12);
}

.preview-top {
    padding: 20px 20px 0;
}

.preview-visual {
    display: none;
}

.preview-description {
    padding: 19px 20px 21px;
}

.preview-status {
    font-size: 10px;
}

.preview-description h3 {
    font-size: 18px;
    line-height: 1.25;
}

.preview-description p {
    font-size: 11px;
    line-height: 1.65;
}

.benefits {
    padding: 5px 2px;
    gap: 15px;
}

.benefit-item {
    align-items: flex-start;
    gap: 11px;
}

.benefit-icon {
    flex: 0 0 36px;
    width: 36px;
    height: 36px;
}

.benefit-item strong {
    color: #373b50;
    font-size: 11px;
    line-height: 1.35;
}

.benefit-item span {
    color: #858a9b;
    font-size: 10px;
    line-height: 1.4;
}

.builder-footer {
    display: none;
}

/* Tablet */
@media (max-width: 900px) {
    .builder-main {
        padding: 38px 22px 40px;
    }

    .builder-layout {
        max-width: 680px;
        grid-template-columns: minmax(0, 1fr);
        gap: 18px;
    }

    .builder-aside {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        align-items: center;
        gap: 18px;
    }

    .benefits {
        padding: 8px 0;
    }
}

/* Mobile */
@media (max-width: 600px) {
    .app-builder {
        min-height: 100svh;
        padding-bottom: max(24px, env(safe-area-inset-bottom));
        background: #f5f6fa;
    }

    .builder-header {
        height: 62px;
    }

    .header-inner {
        padding: 0 17px;
    }

    .brand {
        gap: 10px;
    }

    .brand-mark {
        width: 36px;
        height: 36px;
        border-radius: 11px;
        font-size: 16px;
    }

    .brand strong {
        font-size: 16px;
    }

    .brand small {
        font-size: 10px;
    }

    .builder-main {
        padding: 30px 15px 28px;
    }

    .builder-intro {
        margin: 0 auto 23px;
        text-align: left;
    }

    .eyebrow {
        justify-content: flex-start;
        margin-bottom: 11px;
        font-size: 9px;
        letter-spacing: 1.15px;
    }

    .builder-intro h1 {
        font-size: clamp(34px, 10vw, 43px);
        line-height: 1.08;
        letter-spacing: -1.5px;
        margin-bottom: 11px;
    }

    .builder-intro p {
        font-size: 13px;
        line-height: 1.6;
    }

    .builder-layout {
        gap: 17px;
    }

    .contact-section {
        padding: 21px 17px 18px;
        border-radius: 16px;
        box-shadow: 0 7px 24px rgba(31, 35, 65, .045);
    }

    .section-heading {
        margin-bottom: 19px;
    }

    .section-heading h2 {
        font-size: 19px;
    }

    .section-heading p {
        font-size: 11px;
        line-height: 1.5;
    }

    .optional-label {
        padding: 6px 8px;
        font-size: 8px;
    }

    .contact-form {
        grid-template-columns: minmax(0, 1fr);
        gap: 15px;
    }

    .form-field:nth-child(3),
    .consent-panel,
    .form-error,
    .form-note,
    .form-submit {
        grid-column: 1;
    }

    .form-field {
        gap: 7px;
    }

    .form-field label {
        font-size: 12px;
    }

    .form-field input {
        height: 47px;
        padding: 0 13px;
        border-radius: 10px;
        font-size: 16px; /* prevents iOS zoom on focus */
    }

    .form-field small {
        font-size: 10px;
    }

    .consent-panel {
        gap: 14px;
        margin-top: 1px;
        padding: 14px 12px;
        border-radius: 11px;
    }

    .consent-item {
        grid-template-columns: 18px minmax(0, 1fr);
        gap: 9px;
    }

    .consent-copy {
        font-size: 10px;
        line-height: 1.5;
    }

    .form-note {
        font-size: 9px;
        line-height: 1.5;
    }

    .form-submit {
        min-height: 49px;
        padding: 13px 15px;
        font-size: 12px;
    }

    .builder-aside {
        display: flex;
        flex-direction: column;
        gap: 12px;
        padding: 13px;
        border: 1px solid #e9eaf2;
        border-radius: 18px;
        background: rgba(255,255,255,.72);
        box-shadow: 0 8px 24px rgba(32,36,58,.045);
    }

    .preview-card {
        width: 100%;
        border-radius: 15px;
    }

    .preview-top {
        padding: 16px 17px 0;
    }

    .preview-visual {
        height: 176px;
        display: flex;
        padding-top: 5px;
    }

    .phone-mockup {
        width: 96px;
        height: 166px;
    }

    .preview-glow {
        width: 145px;
        height: 145px;
    }

    .preview-description {
        padding: 13px 17px 17px;
    }

    .preview-description h3 {
        font-size: 16px;
    }

    .preview-description p {
        font-size: 10px;
    }

    .benefits {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 7px;
        padding: 2px 0 0;
    }

    .benefit-item {
        min-width: 0;
        min-height: 88px;
        flex-direction: column;
        align-items: flex-start;
        justify-content: flex-start;
        gap: 7px;
        padding: 10px 8px;
        border: 1px solid #ececf4;
        border-radius: 11px;
        background: #fff;
    }

    .benefit-item div:last-child {
        gap: 0;
    }

    .benefit-item strong {
        font-size: 9px;
        line-height: 1.35;
    }

    .benefit-item span {
        display: none;
    }

    .benefit-icon {
        flex-basis: 33px;
        width: 33px;
        height: 33px;
        border-radius: 9px;
        font-size: 12px;
    }
}

@media (max-width: 360px) {
    .builder-main {
        padding-right: 11px;
        padding-left: 11px;
    }

    .contact-section {
        padding-right: 13px;
        padding-left: 13px;
    }

    .optional-label {
        display: none;
    }
}

@media (max-width: 650px) {
    .site-footer { margin-top: 22px; }

    .site-footer-inner { padding: 23px 18px 16px; }

    .site-footer-copy { max-width: 340px; font-size: 11px; }

    .site-footer-links { flex-direction: column; gap: 11px; }

    .site-footer-bottom { flex-direction: column; gap: 8px; font-size: 9px; }
}

@media (max-width: 380px) {
    .builder-aside { padding: 10px; }
    .benefits { gap: 5px; }
    .benefit-item { padding: 8px 6px; min-height: 84px; }
    .benefit-item strong { font-size: 8px; }
}



@media (max-width: 600px) {
    .help-modal-backdrop { align-items: flex-end; padding: 12px; }
    .help-modal {
        width: 100%;
        max-height: calc(100svh - 24px);
        padding: 21px 17px 17px;
        border-radius: 20px;
    }
    .help-modal h2 { font-size: 20px; }
    .help-modal-lead { margin: 16px 0 17px; font-size: 12px; }
    .help-step { grid-template-columns: 34px minmax(0, 1fr); gap: 10px; padding: 12px; }
    .help-step-number { width: 32px; height: 32px; border-radius: 9px; font-size: 10px; }
    .help-step strong { font-size: 12px; }
    .help-step p { font-size: 10px; }
    .help-modal-actions { margin-top: 17px; }
    .help-modal-primary { width: 100%; }
}

@media (prefers-reduced-motion: reduce) {
    .help-modal-backdrop,
    .help-modal { animation: none; }
}
</style>
