<template>
    <div class="cost-calculator">
        <!-- ========================================== -->
        <!-- ПРОГРЕСС-БАР -->
        <!-- ========================================== -->
        <div class="stepper-progress">
            <div class="progress-line">
                <div class="progress-fill" :style="{ width: progressPercent + '%' }"></div>
            </div>
            <div class="steps-indicators">
                <div
                    v-for="(step, index) in steps"
                    :key="index"
                    class="step-dot"
                    :class="{
                        'is-active': currentStep === index,
                        'is-completed': currentStep > index
                    }"
                    @click="goToStep(index)"
                >
                    <div class="dot-inner">
                        <i v-if="currentStep > index" class="fa-solid fa-check"></i>
                        <span v-else>{{ index + 1 }}</span>
                    </div>
                    <span class="dot-label">{{ step.shortLabel }}</span>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- КОНТЕНТ ШАГОВ -->
        <!-- ========================================== -->
        <div class="calculator-body">
            <transition :name="transitionName" mode="out-in">

                <!-- ШАГ 0: Тип бизнеса и названия -->
                <div v-if="currentStep === 0" key="step-0" class="step-content">
                    <div class="step-header">
                        <div class="step-icon"><i class="fa-solid fa-briefcase"></i></div>
                        <h2>Какой у вас бизнес?</h2>
                        <p>Выберите категорию и задайте имя вашему будущему приложению</p>
                    </div>

                    <div class="naming-card mb-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label-modern">Название приложения <span class="text-danger">*</span></label>
                                <div class="input-icon-wrapper">
                                    <i class="fa-solid fa-signature input-icon"></i>
                                    <input
                                        type="text"
                                        v-model="formData.customName"
                                        class="form-control modern-input"
                                        placeholder="Например: Кофейня У Ежа"
                                        @input="autoGenerateSystemName"
                                    >
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label-modern">Системное имя (URL) <span class="text-danger">*</span></label>
                                <div class="url-input-group">
                                    <span class="url-prefix">https://</span>
                                    <input
                                        type="text"
                                        v-model="formData.systemName"
                                        class="form-control modern-input url-input"
                                        placeholder="coffee-u-ezha"
                                    >
                                    <span class="url-suffix">.mypwa.ru</span>
                                </div>
                                <small class="form-hint">Только английские буквы, цифры и дефис</small>
                            </div>
                        </div>
                    </div>

                    <div class="business-grid" v-if="config.business_types">
                        <button
                            v-for="biz in config.business_types"
                            :key="biz.id"
                            class="business-card"
                            :class="{
                                'is-selected': formData.businessType === biz.id,
                                'is-disabled': !biz.enabled
                            }"
                            @click="selectBusiness(biz.id, biz.enabled)"
                            :disabled="!biz.enabled"
                        >
                            <div v-if="!biz.enabled" class="disabled-overlay">
                                <i class="fa-solid fa-lock"></i>
                                <span>Скоро</span>
                            </div>
                            <div class="biz-icon" :style="{ background: biz.gradient }">
                                <i :class="biz.icon"></i>
                            </div>
                            <div class="biz-info">
                                <strong>{{ biz.name }}</strong>
                                <span>{{ biz.description }}</span>
                            </div>
                            <div class="biz-check"><i class="fa-solid fa-circle-check"></i></div>
                        </button>
                    </div>
                </div>

                <!-- ШАГ 1: Функционал -->
                <div v-else-if="currentStep === 1" key="step-1" class="step-content">
                    <div class="step-header">
                        <div class="step-icon"><i class="fa-solid fa-puzzle-piece"></i></div>
                        <h2>Какие функции нужны?</h2>
                        <p>Отметьте всё, что хотите включить в приложение</p>
                    </div>
                    <div class="features-grid">
                        <label
                            v-for="feature in config.features"
                            :key="feature.id"
                            class="feature-card"
                            :class="{ 'is-selected': formData.features.includes(feature.id) }"
                        >
                            <input type="checkbox" :value="feature.id" v-model="formData.features" class="hidden-checkbox">
                            <div class="feature-icon"><i :class="feature.icon"></i></div>
                            <div class="feature-info">
                                <strong>{{ feature.name }}</strong>
                                <span class="feature-price">+{{ formatPrice(feature.price) }}</span>
                            </div>
                            <div class="feature-check"><i class="fa-solid fa-check"></i></div>
                        </label>
                    </div>
                </div>

                <!-- ШАГ 2: Интеграции -->
                <div v-else-if="currentStep === 2" key="step-2" class="step-content">
                    <div class="step-header">
                        <div class="step-icon"><i class="fa-solid fa-plug"></i></div>
                        <h2>Нужны ли интеграции?</h2>
                        <p>Подключение к внешним сервисам и системам</p>
                    </div>
                    <div class="integrations-list">
                        <label
                            v-for="integration in config.integrations"
                            :key="integration.id"
                            class="integration-card"
                            :class="{ 'is-selected': formData.integrations.includes(integration.id) }"
                        >
                            <input type="checkbox" :value="integration.id" v-model="formData.integrations" class="hidden-checkbox">
                            <div class="integration-icon" :style="{ background: integration.color }">
                                <i :class="integration.icon"></i>
                            </div>
                            <div class="integration-info">
                                <strong>{{ integration.name }}</strong>
                                <span>{{ integration.description }}</span>
                            </div>
                            <div class="integration-price">+{{ formatPrice(integration.price) }}</div>
                            <div class="integration-check"><i class="fa-solid fa-check"></i></div>
                        </label>
                    </div>
                </div>

                <!-- ШАГ 3: Дизайн и товары -->
                <div v-else-if="currentStep === 3" key="step-3" class="step-content">
                    <div class="step-header">
                        <div class="step-icon"><i class="fa-solid fa-palette"></i></div>
                        <h2>Дизайн и каталог</h2>
                        <p>Выберите стиль оформления и размер каталога</p>
                    </div>

                    <div class="selection-block">
                        <h3>Уровень дизайна</h3>
                        <div class="radio-cards">
                            <label
                                v-for="design in config.design_options"
                                :key="design.id"
                                class="radio-card"
                                :class="{ 'is-selected': formData.design === design.id }"
                            >
                                <input type="radio" name="design" :value="design.id" v-model="formData.design" class="hidden-radio">
                                <div class="radio-icon"><i :class="design.icon"></i></div>
                                <div class="radio-info">
                                    <strong>{{ design.name }}</strong>
                                    <span>{{ design.description }}</span>
                                </div>
                                <div class="radio-price">{{ design.price > 0 ? '+' + formatPrice(design.price) : 'Бесплатно' }}</div>
                            </label>
                        </div>
                    </div>

                    <div class="selection-block">
                        <h3>Количество товаров в каталоге</h3>
                        <div class="radio-cards compact">
                            <label
                                v-for="catalog in config.catalog_options"
                                :key="catalog.id"
                                class="radio-card compact"
                                :class="{ 'is-selected': formData.catalog === catalog.id }"
                            >
                                <input type="radio" name="catalog" :value="catalog.id" v-model="formData.catalog" class="hidden-radio">
                                <strong>{{ catalog.name }}</strong>
                                <span class="radio-price">{{ catalog.price > 0 ? '+' + formatPrice(catalog.price) : 'Включено' }}</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- ШАГ 4: Данные клиента -->
                <div v-else-if="currentStep === 4" key="step-4" class="step-content">
                    <div class="step-header">
                        <div class="step-icon"><i class="fa-solid fa-user-tie"></i></div>
                        <h2>Для кого создаем приложение?</h2>
                        <p>Укажите контактные данные клиента. На них будет создан аккаунт суперадмина.</p>
                    </div>
                    <div class="client-data-card">
                        <!-- Honeypot: обычный пользователь это поле не видит и не заполняет -->
                        <div class="bot-trap" aria-hidden="true">
                            <label for="company_website">Не заполняйте это поле</label>
                            <input id="company_website" type="text" v-model="formData.website" name="company_website" tabindex="-1" autocomplete="off">
                        </div>
                        <div class="row g-4">
                            <div class="col-md-6">
                                <label class="form-label-modern">Имя клиента / Компания <span class="text-danger">*</span></label>
                                <div class="input-icon-wrapper">
                                    <i class="fa-solid fa-user input-icon"></i>
                                    <input type="text" v-model="formData.clientName" class="form-control modern-input" placeholder="Иван Иванов или ООО 'Ромашка'">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label-modern">Телефон клиента <span class="text-danger">*</span></label>
                                <div class="input-icon-wrapper">
                                    <i class="fa-solid fa-phone input-icon"></i>
                                    <input type="tel" v-model="formData.clientPhone" class="form-control modern-input" placeholder="+7 (999) 000-00-00">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label-modern">Email клиента <span class="text-danger">*</span></label>
                                <div class="input-icon-wrapper">
                                    <i class="fa-solid fa-envelope input-icon"></i>
                                    <input
                                        type="email"
                                        v-model="formData.clientEmail"
                                        class="form-control modern-input"
                                        placeholder="client@example.com"
                                    >
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="admin-password-panel">
                                    <div class="admin-password-heading">
                                        <div>
                                            <strong>Пароль суперадминистратора</strong>
                                            <span>Выберите, как будет создан пароль для первого входа клиента.</span>
                                        </div>
                                    </div>
                                    <div class="password-mode-switch" role="radiogroup" aria-label="Способ создания пароля">
                                        <label class="password-mode-option" :class="{ 'is-active': formData.adminPasswordMode === 'default' }">
                                            <input type="radio" value="default" v-model="formData.adminPasswordMode">
                                            <span class="mode-radio"></span>
                                            <span class="mode-copy">
                                                <strong>Установить по умолчанию</strong>
                                                <small>Пароль сформирует сервер по стандартным правилам.</small>
                                            </span>
                                        </label>
                                        <label class="password-mode-option" :class="{ 'is-active': formData.adminPasswordMode === 'custom' }">
                                            <input type="radio" value="custom" v-model="formData.adminPasswordMode">
                                            <span class="mode-radio"></span>
                                            <span class="mode-copy">
                                                <strong>Создать пароль админа</strong>
                                                <small>Задать пароль самостоятельно.</small>
                                            </span>
                                        </label>
                                    </div>
                                    <div v-if="formData.adminPasswordMode === 'custom'" class="password-fields">
                                        <div>
                                            <label class="form-label-modern">Пароль <span class="text-danger">*</span></label>
                                            <input type="password" v-model="formData.adminPassword" class="form-control modern-input" autocomplete="new-password" minlength="12" placeholder="Минимум 12 символов">
                                        </div>
                                        <div>
                                            <label class="form-label-modern">Повторите пароль <span class="text-danger">*</span></label>
                                            <input type="password" v-model="formData.adminPassword_confirmation" class="form-control modern-input" autocomplete="new-password" minlength="12" placeholder="Повторите пароль">
                                        </div>
                                    </div>
                                    <div class="info-alert">
                                        <i class="fa-solid fa-shield-halved"></i>
                                        <span>Не используйте общий пароль вроде <strong>admin123</strong>. При стандартном режиме пароль должен безопасно сформировать сервер.</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ШАГ 5: Выбор тарифа -->
                <div v-else-if="currentStep === 5" key="step-5" class="step-content">
                    <div class="step-header">
                        <div class="step-icon" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); box-shadow: 0 8px 24px rgba(16, 185, 129, 0.3);">
                            <i class="fa-solid fa-credit-card"></i>
                        </div>
                        <h2>Выберите тариф обслуживания</h2>
                        <p>Стоимость разработки — отдельно. Тариф — это доступ к платформе и хостингу вашего приложения.</p>
                    </div>

                    <div class="plans-grid">
                        <button
                            v-for="plan in config.payment_plans"
                            :key="plan.id"
                            class="plan-card"
                            :class="{ 'is-selected': formData.paymentPlan === plan.id, 'is-popular': plan.popular }"
                            :style="formData.paymentPlan === plan.id ? { borderColor: plan.card_border } : {}"
                            @click="formData.paymentPlan = plan.id"
                        >
                            <div v-if="plan.badge" class="plan-badge" :style="{ background: plan.badge_color }">{{ plan.badge }}</div>
                            <div class="plan-icon" :style="{ background: plan.badge_color || 'linear-gradient(135deg, #64748b 0%, #475569 100%)' }">
                                <i :class="plan.icon"></i>
                            </div>
                            <div class="plan-info">
                                <h3 class="plan-name">{{ plan.name }}</h3>
                                <p class="plan-desc">{{ plan.description }}</p>
                                <p class="plan-details">{{ plan.details }}</p>
                            </div>
                            <div class="plan-price-block">
                                <template v-if="plan.price === 0"><span class="plan-price free">0 ₽</span></template>
                                <template v-else-if="plan.price"><span class="plan-price">{{ formatPrice(plan.price) }}</span></template>
                                <template v-else><span class="plan-price custom-label">Своя</span></template>
                            </div>
                            <div class="plan-check"><i class="fa-solid fa-circle-check"></i></div>
                        </button>
                    </div>

                    <transition name="slide-down">
                        <div v-if="formData.paymentPlan === 'custom'" class="custom-amount-card">
                            <h4><i class="fa-solid fa-sliders me-2"></i>Укажите сумму пополнения</h4>
                            <div class="custom-amount-input-group">
                                <input type="number" v-model.number="formData.customAmount" class="form-control custom-amount-input" min="500" step="100" placeholder="1000">
                                <span class="custom-amount-suffix">₽</span>
                            </div>
                            <div class="custom-amount-presets">
                                <button v-for="preset in [500, 1000, 3000, 5000, 10000]" :key="preset" class="preset-btn" :class="{ 'is-active': formData.customAmount === preset }" @click="formData.customAmount = preset">
                                    {{ formatPrice(preset) }}
                                </button>
                            </div>
                            <small class="form-hint">Минимальная сумма: 500 ₽. Средства расходуются по тарифу 10 ₽/день.</small>
                        </div>
                    </transition>
                </div>

                <!-- ШАГ 6: Результат -->
                <div v-else-if="currentStep === 6" key="step-6" class="step-content result-step">
                    <div class="result-hero result-hero-premium">
                        <div class="result-icon result-icon-premium">
                            <i class="fa-solid fa-rocket"></i>
                            <span class="result-icon-spark"><i class="fa-solid fa-sparkles"></i></span>
                        </div>
                        <div class="result-eyebrow"><i class="fa-solid fa-wand-magic-sparkles"></i> ВАША КОНФИГУРАЦИЯ СОБРАНА</div>
                        <h2>Ваше приложение готово к запуску!</h2>
                        <p>Вы собрали основу цифрового продукта для своего бизнеса. Ниже — выбранные возможности, состав работ и прозрачный расчёт стоимости.</p>
                    </div>

                    <section class="result-options-panel">
                        <div class="result-section-heading">
                            <div>
                                <span class="result-section-kicker">ВАШ ВЫБОР</span>
                                <h3>Что войдёт в приложение</h3>
                                <p>Все выбранные возможности собраны в единую систему.</p>
                            </div>
                            <span class="result-options-count">{{ formData.features.length + formData.integrations.length + (formData.design ? 1 : 0) + (formData.catalog ? 1 : 0) + formData.services.length }} опций</span>
                        </div>

                        <div class="result-option-groups">
                            <div v-if="formData.features.length" class="result-option-group">
                                <div class="result-option-group-title"><i class="fa-solid fa-cubes"></i><span>Функциональность</span></div>
                                <div class="result-option-grid">
                                    <article v-for="item in config.features.filter(x => formData.features.includes(x.id))" :key="'rf-' + item.id" class="result-option-card">
                                        <span class="result-option-icon"><i :class="item.icon || 'fa-solid fa-check'"></i></span>
                                        <span class="result-option-copy"><strong>{{ item.name }}</strong><small>{{ item.description || 'Дополнительная возможность, расширяющая сценарии работы вашего приложения.' }}</small></span>
                                        <i class="fa-solid fa-check result-option-check"></i>
                                    </article>
                                </div>
                            </div>

                            <div v-if="formData.integrations.length" class="result-option-group">
                                <div class="result-option-group-title"><i class="fa-solid fa-plug"></i><span>Интеграции и сервисы</span></div>
                                <div class="result-option-grid">
                                    <article v-for="item in config.integrations.filter(x => formData.integrations.includes(x.id))" :key="'ri-' + item.id" class="result-option-card">
                                        <span class="result-option-icon"><i :class="item.icon || 'fa-solid fa-link'"></i></span>
                                        <span class="result-option-copy"><strong>{{ item.name }}</strong><small>{{ item.description || 'Связь с внешним сервисом для автоматизации обмена данными и рабочих процессов.' }}</small></span>
                                        <i class="fa-solid fa-check result-option-check"></i>
                                    </article>
                                </div>
                            </div>

                            <div class="result-option-grid result-option-grid-compact">
                                <article v-if="config.design_options.find(x => x.id === formData.design)" class="result-option-card">
                                    <span class="result-option-icon design"><i class="fa-solid fa-palette"></i></span>
                                    <span class="result-option-copy"><strong>Дизайн: {{ config.design_options.find(x => x.id === formData.design).name }}</strong><small>{{ config.design_options.find(x => x.id === formData.design).description || 'Визуальное оформление интерфейса в выбранном стиле.' }}</small></span>
                                    <i class="fa-solid fa-check result-option-check"></i>
                                </article>
                                <article v-if="config.catalog_options.find(x => x.id === formData.catalog)" class="result-option-card">
                                    <span class="result-option-icon catalog"><i class="fa-solid fa-list"></i></span>
                                    <span class="result-option-copy"><strong>Каталог: {{ config.catalog_options.find(x => x.id === formData.catalog).name }}</strong><small>Структура каталога и объём товарных позиций под масштаб вашего бизнеса.</small></span>
                                    <i class="fa-solid fa-check result-option-check"></i>
                                </article>
                            </div>

                            <div v-if="formData.services.length" class="result-option-group">
                                <div class="result-option-group-title"><i class="fa-solid fa-layer-group"></i><span>Дополнительные услуги</span></div>
                                <div class="result-option-grid">
                                    <article v-for="item in config.additional_services.filter(x => formData.services.includes(x.id))" :key="'rs-' + item.id" class="result-option-card">
                                        <span class="result-option-icon service"><i :class="item.icon || 'fa-solid fa-star'"></i></span>
                                        <span class="result-option-copy"><strong>{{ item.name }}</strong><small>{{ item.description || 'Дополнительная услуга для комфортного запуска и дальнейшего развития проекта.' }}</small></span>
                                        <i class="fa-solid fa-check result-option-check"></i>
                                    </article>
                                </div>
                            </div>
                        </div>
                    </section>

                    <div class="result-card">
                        <div class="result-total">
                            <span class="result-label">Итого к оплате</span>
                            <div class="result-price">
                                <span class="price-value">{{ animatedTotal.toLocaleString('ru-RU') }}</span>
                                <span class="price-currency">₽</span>
                            </div>
                            <span class="result-subtitle">
                                Разработка: {{ formatPrice(totalPrice) }}
                                <template v-if="planPrice > 0"> + Тариф: {{ formatPrice(planPrice) }}</template>
                                <template v-else> + Тестовый период: 10 дней бесплатно</template>
                            </span>
                        </div>

                        <div class="result-breakdown">
                            <div class="breakdown-title">Из чего складывается цена:</div>
                            <div class="breakdown-list">
                                <div class="breakdown-item">
                                    <span>Базовая разработка ({{ selectedBusiness?.name }})</span>
                                    <strong>{{ formatPrice(basePrice) }}</strong>
                                </div>
                                <div v-if="featuresTotal > 0" class="breakdown-item">
                                    <span>Доп. функции ({{ formData.features.length }})</span>
                                    <strong>+{{ formatPrice(featuresTotal) }}</strong>
                                </div>
                                <div v-if="integrationsTotal > 0" class="breakdown-item">
                                    <span>Интеграции ({{ formData.integrations.length }})</span>
                                    <strong>+{{ formatPrice(integrationsTotal) }}</strong>
                                </div>
                                <div v-if="designTotal > 0" class="breakdown-item">
                                    <span>Дизайн</span>
                                    <strong>+{{ formatPrice(designTotal) }}</strong>
                                </div>
                                <div v-if="catalogTotal > 0" class="breakdown-item">
                                    <span>Каталог товаров</span>
                                    <strong>+{{ formatPrice(catalogTotal) }}</strong>
                                </div>
                                <div v-if="servicesTotal > 0" class="breakdown-item">
                                    <span>Доп. услуги</span>
                                    <strong>+{{ formatPrice(servicesTotal) }}</strong>
                                </div>
                                <div v-if="deadlineMultiplier > 1" class="breakdown-item urgency">
                                    <span>Ускоренный срок (×{{ deadlineMultiplier }})</span>
                                    <strong>+{{ formatPrice(urgencyFee) }}</strong>
                                </div>
                                <div class="breakdown-item plan-line">
                                    <span>
                                        <i class="fa-solid fa-credit-card me-1"></i>
                                        Тариф: {{ selectedPlan?.name }}
                                        <template v-if="formData.paymentPlan === 'free'">(10 дней бесплатно)</template>
                                    </span>
                                    <strong :class="{ 'text-success': planPrice === 0 }">
                                        {{ planPrice === 0 ? 'Бесплатно' : '+' + formatPrice(planPrice) }}
                                    </strong>
                                </div>
                            </div>
                        </div>

                        <div class="result-stats">
                            <div class="stat-block">
                                <i class="fa-solid fa-clock"></i>
                                <div>
                                    <strong>{{ selectedDeadline?.days }}</strong>
                                    <span>дней запуска</span>
                                </div>
                            </div>
                            <div class="stat-block savings">
                                <i class="fa-solid fa-piggy-bank"></i>
                                <div>
                                    <strong>~500 000 ₽</strong>
                                    <span>экономия vs нативное приложение</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-if="!createdTenant" class="result-actions">
                        <button
                            class="action-btn primary"
                            @click="goToPayment"
                            :disabled="isLoading || isLoadingConfig"
                        >
                            <i class="fa-solid fa-credit-card"></i>
                            <span>Перейти к оплате</span>
                        </button>

                        <button
                            class="action-btn trial"
                            @click="openTrialConfirmModal"
                            :disabled="isLoading || isLoadingConfig"
                        >
                            <i class="fa-solid fa-rocket"></i>
                            <span>
            {{ isLoading ? 'Создаём приложение...' : 'Создать бесплатно на тестовый период' }}
        </span>
                        </button>

                        <button class="action-btn outline" @click="sendToEmail" :disabled="isLoading">
                            <i class="fa-solid fa-envelope"></i>
                            <span>Отправить расчёт на email</span>
                        </button>

                        <button class="action-btn ghost" @click="resetCalculator" :disabled="isLoading">
                            <i class="fa-solid fa-rotate-left"></i>
                            <span>Рассчитать заново</span>
                        </button>
                    </div>
                    <div v-else class="created-tenant-result">
                        <div class="created-tenant-icon"><i class="fa-solid fa-check"></i></div>
                        <div class="created-tenant-copy">
                            <h3>Приложение успешно создано</h3>
                            <p>{{ createdTenant.name }} <span v-if="createdTenant.slug">· {{ createdTenant.slug }}</span></p>

                            <div v-if="createdTenant.admin" class="created-admin-card">
                                <h4><i class="fa-solid fa-user-shield"></i> Доступ суперадминистратора</h4>
                                <div class="created-admin-row">
                                    <span>Имя</span>
                                    <strong>{{ createdTenant.admin.name || formData.clientName }}</strong>
                                </div>
                                <div class="created-admin-row">
                                    <span>Email для входа</span>
                                    <strong>{{ createdTenant.admin.email || formData.clientEmail }}</strong>
                                </div>
                                <div v-if="createdTenant.admin.temporary_password" class="created-admin-password">
                                    <span>Временный пароль</span>
                                    <code>{{ createdTenant.admin.temporary_password }}</code>
                                    <small>Сохраните пароль и передайте его клиенту. После передачи рекомендуется сменить его.</small>
                                </div>
                                <p v-else class="created-tenant-hint">
                                    Сервер не вернул временный пароль. Возможно, пользователь уже существовал. Используйте действующие данные для входа или выполните сброс пароля.
                                </p>
                            </div>
                            <p v-else class="created-tenant-hint">
                                Приложение создано, но сервер не вернул данные суперадминистратора.
                            </p>

                            <a v-if="createdTenant.url" class="action-btn primary open-created-tenant" :href="createdTenant.url" target="_blank" rel="noopener noreferrer">
                                <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                <span>Перейти к созданной системе</span>
                            </a>
                            <p v-else class="created-tenant-hint">Адрес приложения не вернулся от сервера. Откройте карточку тенанта в списке приложений.</p>
                            <button class="action-btn outline" @click="$router.push({ name: 'AgentTenants' })">
                                <i class="fa-solid fa-list"></i>
                                <span>К списку приложений</span>
                            </button>
                        </div>
                    </div>
                </div>

            </transition>
        </div>

        <!-- ========================================== -->
        <!-- НИЖНЯЯ ПАНЕЛЬ С ИТОГОМ -->
        <!-- ========================================== -->
        <div v-if="currentStep < 6" class="calculator-footer">
            <div class="footer-summary">
                <div class="summary-info">
                    <span class="summary-label">Предварительная стоимость:</span>
                    <span class="summary-value">{{ formatPrice(grandTotal) }}</span>
                </div>
                <div class="summary-meta">
                    <span>Срок: {{ selectedDeadline?.days }} дн.</span>
                </div>
            </div>
            <div class="footer-actions">
                <button class="nav-btn back" :disabled="currentStep === 0" @click="prevStep">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Назад</span>
                </button>
                <button class="nav-btn next" @click="nextStep">
                    <span>{{ currentStep === 5 ? 'Рассчитать' : 'Далее' }}</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </button>
            </div>
        </div>

        <!-- Подтверждение бесплатного тестового запуска -->
        <transition name="trial-modal">
            <div
                v-if="showTrialConfirmModal"
                class="trial-modal-overlay"
                role="presentation"
                tabindex="-1"
                @click.self="closeTrialConfirmModal"
                @keydown.esc="closeTrialConfirmModal"
            >
                <section
                    class="trial-modal"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="trial-modal-title"
                    aria-describedby="trial-modal-description"
                >
                    <button
                        type="button"
                        class="trial-modal-close"
                        aria-label="Закрыть окно"
                        :disabled="isLoading"
                        @click="closeTrialConfirmModal"
                    >
                        <i class="fa-solid fa-xmark"></i>
                    </button>

                    <div class="trial-modal-icon">
                        <i class="fa-solid fa-rocket"></i>
                    </div>
                    <div class="trial-modal-eyebrow">ТЕСТОВЫЙ ЗАПУСК</div>
                    <h2 id="trial-modal-title">Создать приложение?</h2>
                    <p id="trial-modal-description" class="trial-modal-description">
                        Проверьте выбранную конфигурацию и запустите приложение на тестовый период.
                    </p>

                    <div class="trial-modal-summary">
                        <div class="trial-modal-summary-row">
                            <span><i class="fa-solid fa-calendar-days"></i> Тестовый период</span>
                            <strong>10 дней</strong>
                        </div>
                        <div class="trial-modal-summary-row">
                            <span><i class="fa-solid fa-wallet"></i> К оплате сейчас</span>
                            <strong class="trial-modal-free">0 ₽</strong>
                        </div>
                        <div class="trial-modal-summary-row">
                            <span><i class="fa-solid fa-store"></i> Тип бизнеса</span>
                            <strong>{{ selectedBusiness?.name || 'По выбранной конфигурации' }}</strong>
                        </div>
                    </div>

                    <div class="trial-modal-note">
                        <i class="fa-solid fa-circle-info"></i>
                        <span>Сейчас списания не будет. После тестового периода вы сможете выбрать тариф и решить, продолжать ли использование.</span>
                    </div>

                    <div class="trial-modal-actions">
                        <button
                            type="button"
                            class="trial-modal-confirm"
                            :disabled="isLoading"
                            @click="confirmTrialTenant"
                        >
                            <i v-if="isLoading" class="fa-solid fa-spinner fa-spin"></i>
                            <i v-else class="fa-solid fa-check"></i>
                            {{ isLoading ? 'Создаём приложение…' : 'Да, создать приложение' }}
                        </button>
                        <button
                            type="button"
                            class="trial-modal-cancel"
                            :disabled="isLoading"
                            @click="closeTrialConfirmModal"
                        >Вернуться к расчёту</button>
                    </div>
                </section>
            </div>
        </transition>
    </div>
</template>

<script>
import axios from 'axios';

export default {
    name: 'CostCalculator',
    props: {
        initialContact: {
            type: Object,
            default: () => ({}),
        },
    },
    emits: ['submit', 'send-email'],

    data() {
        return {
            currentStep: 0,
            transitionName: 'slide-left',
            animatedTotal: 0,
            animationFrame: null,
            isLoadingConfig: true,
            isLoading: false,
            showTrialConfirmModal: false,
            createdTenant: null,
            lastGeneratedSystemName: '',
            formStartedAt: Date.now(),
            turnstileToken: '',
            turnstileWidgetId: null,
            turnstileScriptLoading: false,
            turnstileReady: false,

            config: {
                business_types: [],
                features: [],
                integrations: [],
                design_options: [],
                catalog_options: [],
                additional_services: [],
                deadlines: [],
                payment_plans: []
            },

            formData: {
                customName: '',
                systemName: '',
                clientName: '',
                clientPhone: '',
                clientEmail: '',
                website: '', // honeypot против простых ботов
                adminPasswordMode: 'default',
                adminPassword: '',
                adminPassword_confirmation: '',
                businessType: null,
                features: [],
                integrations: [],
                design: 'template',
                catalog: 'small',
                services: [],
                deadline: 'standard',
                paymentPlan: 'free',
                customAmount: 1000,
            },

            steps: [
                { shortLabel: 'Бизнес' },
                { shortLabel: 'Функции' },
                { shortLabel: 'Интеграции' },
                { shortLabel: 'Дизайн' },
                { shortLabel: 'Клиент' },
                { shortLabel: 'Оплата' },
                { shortLabel: 'Итог' },
            ],
        };
    },

    computed: {
        turnstileEnabled() {
            return import.meta.env.VITE_TURNSTILE_ENABLED === 'true';
        },
        turnstileSiteKey() {
            return import.meta.env.VITE_TURNSTILE_SITE_KEY || '';
        },
        progressPercent() {
            return (this.currentStep / (this.steps.length - 1)) * 100;
        },
        selectedBusiness() {
            return this.config.business_types.find(b => b.id === this.formData.businessType);
        },
        selectedDeadline() {
            return this.config.deadlines.find(d => d.id === this.formData.deadline);
        },
        selectedPlan() {
            return this.config.payment_plans.find(p => p.id === this.formData.paymentPlan);
        },
        basePrice() {
            return this.selectedBusiness?.basePrice || 5000;
        },
        featuresTotal() {
            return this.config.features.filter(f => this.formData.features.includes(f.id)).reduce((sum, f) => sum + f.price, 0);
        },
        integrationsTotal() {
            return this.config.integrations.filter(i => this.formData.integrations.includes(i.id)).reduce((sum, i) => sum + i.price, 0);
        },
        designTotal() {
            return this.config.design_options.find(d => d.id === this.formData.design)?.price || 0;
        },
        catalogTotal() {
            return this.config.catalog_options.find(c => c.id === this.formData.catalog)?.price || 0;
        },
        servicesTotal() {
            return this.config.additional_services.filter(s => this.formData.services.includes(s.id) && !s.recurring).reduce((sum, s) => sum + s.price, 0);
        },
        monthlyServicesTotal() {
            return this.config.additional_services.filter(s => this.formData.services.includes(s.id) && s.recurring).reduce((sum, s) => sum + s.price, 0);
        },
        subtotal() {
            return this.basePrice + this.featuresTotal + this.integrationsTotal + this.designTotal + this.catalogTotal + this.servicesTotal;
        },
        deadlineMultiplier() {
            return this.selectedDeadline?.multiplier || 1.0;
        },
        urgencyFee() {
            if (this.deadlineMultiplier <= 1) return 0;
            return Math.round(this.subtotal * (this.deadlineMultiplier - 1));
        },
        totalPrice() {
            return Math.round(this.subtotal * this.deadlineMultiplier);
        },
        monthlyTotal() {
            return this.monthlyServicesTotal;
        },
        planPrice() {
            if (this.formData.paymentPlan === 'custom') {
                return Math.max(500, this.formData.customAmount || 0);
            }
            return this.selectedPlan?.price || 0;
        },
        planBalance() {
            if (this.formData.paymentPlan === 'custom') {
                return Math.max(500, this.formData.customAmount || 0);
            }
            return this.selectedPlan?.balance || 0;
        },
        grandTotal() {
            return this.totalPrice + this.planPrice;
        },
    },

    watch: {
        grandTotal(newValue) {
            this.animateNumber(newValue);
        },
        currentStep(newStep) {
            if (newStep === 6 && this.turnstileEnabled) {
                this.$nextTick(() => this.renderTurnstile());
            }
        },
    },

    async mounted() {
        await this.fetchCalculatorConfig();
        this.loadFromStorage();

        // Контакты, собранные до запуска калькулятора, имеют приоритет
        // над ранее сохранёнными в localStorage значениями.
        if (this.initialContact) {
            this.formData.clientName = this.initialContact.name || this.formData.clientName;
            this.formData.clientPhone = this.initialContact.phone || this.formData.clientPhone;
            this.formData.clientEmail = this.initialContact.email || this.formData.clientEmail;
        }

        this.animatedTotal = this.grandTotal;

        if (this.turnstileEnabled) {
            this.loadTurnstileScript();
        }
    },

    methods: {
        openTrialConfirmModal() {
            if (
                !this.formData.clientName?.trim() ||
                !this.formData.clientPhone?.trim() ||
                !this.formData.clientEmail?.trim()
            ) {
                this.currentStep = 4;
                this.$notify?.({
                    title: 'Не заполнены данные',
                    text: 'Укажите имя, телефон и email клиента.',
                    type: 'warning'
                });
                return;
            }

            if (this.turnstileEnabled && !this.turnstileToken) {
                this.$notify?.({
                    title: 'Проверка безопасности',
                    text: 'Подтвердите, что вы не робот.',
                    type: 'warning'
                });
                return;
            }

            this.showTrialConfirmModal = true;
        },

        closeTrialConfirmModal() {
            if (this.isLoading) return;
            this.showTrialConfirmModal = false;
        },

        async confirmTrialTenant() {
            if (this.isLoading) return;

            this.isLoading = true;

            try {
                const payload = {
                    formData: {
                        ...this.formData,
                        adminPassword: this.formData.adminPassword || '',
                        adminPassword_confirmation:
                            this.formData.adminPassword_confirmation || ''
                    },
                    creation_mode: 'trial',
                    total: this.grandTotal,
                    monthly: this.monthlyTotal,
                    planPrice: this.planPrice,
                    planBalance: this.planBalance,
                    turnstile_token: this.turnstileToken
                };

                const response = await axios.post('/agent/tenants', payload);

                if (!response.data.success) {
                    throw new Error(
                        response.data.message || 'Не удалось создать приложение.'
                    );
                }

                this.createdTenant = response.data.data;
                this.showTrialConfirmModal = false;
                localStorage.removeItem('calculator_form');

                this.$notify?.({
                    title: 'Приложение создано!',
                    text: 'Тестовое приложение успешно запущено.',
                    type: 'success'
                });
            } catch (error) {
                console.error('Ошибка создания тестового приложения:', error);
                this.$notify?.({
                    title: 'Ошибка',
                    text: error.response?.data?.message ||
                        error.message ||
                        'Не удалось создать приложение.',
                    type: 'error'
                });
            } finally {
                this.isLoading = false;
                this.resetTurnstile();
            }
        },
        goToPayment() {
            if (!this.formData.clientName?.trim() ||
                !this.formData.clientPhone?.trim() ||
                !this.formData.clientEmail?.trim()) {
                this.currentStep = 4;
                this.$notify?.({
                    title: 'Не заполнены данные',
                    text: 'Укажите имя, телефон и email клиента.',
                    type: 'warning'
                });
                return;
            }

            const business = this.selectedBusiness;
            const plan = this.selectedPlan;
            const deadline = this.selectedDeadline;

            const features = this.config.features
                .filter(item => this.formData.features.includes(item.id))
                .map(item => ({
                    id: item.id,
                    name: item.name,
                    description: item.description,
                    price: item.price
                }));

            const integrations = this.config.integrations
                .filter(item => this.formData.integrations.includes(item.id))
                .map(item => ({
                    id: item.id,
                    name: item.name,
                    description: item.description,
                    price: item.price
                }));

            const design = this.config.design_options.find(
                item => item.id === this.formData.design
            );

            const catalog = this.config.catalog_options.find(
                item => item.id === this.formData.catalog
            );

            const services = this.config.additional_services
                .filter(item => this.formData.services.includes(item.id))
                .map(item => ({
                    id: item.id,
                    name: item.name,
                    description: item.description,
                    price: item.price,
                    recurring: !!item.recurring
                }));

            const order = {
                createdAt: new Date().toISOString(),

                project: {
                    name: this.formData.customName,
                    slug: this.formData.systemName,
                    businessType: this.formData.businessType,
                    businessName: business?.name || ''
                },

                client: {
                    name: this.formData.clientName,
                    phone: this.formData.clientPhone,
                    email: this.formData.clientEmail
                },

                configuration: {
                    features,
                    integrations,
                    design: design ? {
                        id: design.id,
                        name: design.name,
                        description: design.description,
                        price: design.price
                    } : null,
                    catalog: catalog ? {
                        id: catalog.id,
                        name: catalog.name,
                        price: catalog.price
                    } : null,
                    services,
                    deadline: {
                        id: this.formData.deadline,
                        name: deadline?.name || '',
                        days: deadline?.days || null,
                        multiplier: this.deadlineMultiplier
                    }
                },

                tariff: {
                    id: this.formData.paymentPlan,
                    name: plan?.name || 'Индивидуальный',
                    price: this.planPrice,
                    balance: this.planBalance
                },

                calculation: {
                    basePrice: this.basePrice,
                    featuresTotal: this.featuresTotal,
                    integrationsTotal: this.integrationsTotal,
                    designTotal: this.designTotal,
                    catalogTotal: this.catalogTotal,
                    servicesTotal: this.servicesTotal,
                    urgencyFee: this.urgencyFee,
                    developmentTotal: this.totalPrice,
                    planPrice: this.planPrice,
                    monthlyTotal: this.monthlyTotal,
                    grandTotal: this.grandTotal
                },

                // Только для отображения. Сервер будет пересчитывать стоимость.
                total: this.grandTotal,

                // Сохраняем выбранные настройки, но не пароли.
                formData: {
                    ...this.formData,
                    adminPassword: '',
                    adminPassword_confirmation: ''
                }
            };

            try {
                sessionStorage.setItem('calculator_payment_order', JSON.stringify(order));

                window.location.href="/payment"
            } catch (error) {
                console.error('Ошибка сохранения заказа:', error);

                this.$notify?.({
                    title: 'Ошибка',
                    text: 'Не удалось подготовить заказ. Попробуйте ещё раз.',
                    type: 'error'
                });
            }
        },
        loadTurnstileScript() {
            if (!this.turnstileEnabled || !this.turnstileSiteKey) return;

            if (window.turnstile) {
                this.turnstileReady = true;
                if (this.currentStep === 6) this.renderTurnstile();
                return;
            }

            if (this.turnstileScriptLoading) return;
            this.turnstileScriptLoading = true;

            const existingScript = document.querySelector('script[data-turnstile-script]');
            if (existingScript) {
                existingScript.addEventListener('load', () => {
                    this.turnstileReady = true;
                    if (this.currentStep === 6) this.renderTurnstile();
                }, { once: true });
                existingScript.addEventListener('error', () => {
                    this.turnstileScriptLoading = false;
                    this.$notify?.({ title: 'Turnstile', text: 'Не удалось загрузить проверку безопасности.', type: 'error' });
                }, { once: true });
                return;
            }

            const script = document.createElement('script');
            script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
            script.async = true;
            script.defer = true;
            script.dataset.turnstileScript = 'true';
            script.onload = () => {
                this.turnstileReady = true;
                this.turnstileScriptLoading = false;
                if (this.currentStep === 6) this.renderTurnstile();
            };
            script.onerror = () => {
                this.turnstileScriptLoading = false;
                this.$notify?.({ title: 'Turnstile', text: 'Не удалось загрузить проверку безопасности.', type: 'error' });
            };
            document.head.appendChild(script);
        },

        renderTurnstile() {
            if (
                !this.turnstileEnabled ||
                !this.turnstileSiteKey ||
                !this.turnstileReady ||
                !window.turnstile ||
                !this.$refs.turnstileContainer ||
                this.turnstileWidgetId !== null
            ) return;

            this.turnstileWidgetId = window.turnstile.render(this.$refs.turnstileContainer, {
                sitekey: this.turnstileSiteKey,
                callback: (token) => {
                    this.turnstileToken = token || '';
                },
                'expired-callback': () => {
                    this.turnstileToken = '';
                },
                'error-callback': () => {
                    this.turnstileToken = '';
                },
                theme: 'auto',
            });
        },

        resetTurnstile() {
            this.turnstileToken = '';
            if (window.turnstile && this.turnstileWidgetId !== null) {
                try {
                    window.turnstile.reset(this.turnstileWidgetId);
                } catch (error) {
                    console.warn('Не удалось сбросить Turnstile:', error);
                }
            }
        },

        async fetchCalculatorConfig() {
            try {
                const response = await axios.get('/calculator/config');
                if (response.data.success) {
                    this.config = response.data.data;
                }
            } catch (error) {
                console.error('Ошибка загрузки конфигурации:', error);
                this.$notify?.({ title: 'Ошибка', text: 'Не удалось загрузить данные калькулятора', type: 'error' });
            } finally {
                this.isLoadingConfig = false;
            }
        },

        autoGenerateSystemName() {
            if (!this.formData.systemName || this.formData.systemName === this.lastGeneratedSystemName) {
                const ru = 'а-б-в-г-д-е-ё-ж-з-и-й-к-л-м-н-о-п-р-с-т-у-ф-х-ц-ч-ш-щ-ъ-ы-ь-э-ю-я'.split('-');
                const en = 'a-b-v-g-d-e-e-zh-z-i-y-k-l-m-n-o-p-r-s-t-u-f-h-ts-ch-sh-shch-y-y-y-e-yu-ya'.split('-');
                let str = this.formData.customName.toLowerCase();
                ru.forEach((letter, i) => { str = str.split(letter).join(en[i]); });
                str = str.replace(/[^a-z0-9]/g, '-').replace(/-+/g, '-').replace(/^-|-$/g, '');
                this.formData.systemName = str;
                this.lastGeneratedSystemName = str;
            }
        },

        selectBusiness(id, enabled) {
            if (!enabled) {
                this.$notify?.({ title: 'Недоступно', text: 'Этот тип бизнеса временно недоступен', type: 'info' });
                return;
            }
            this.formData.businessType = id;
        },

        nextStep() {
            if (this.currentStep === 0) {
                if (!this.formData.businessType) {
                    this.$notify?.({ title: 'Внимание', text: 'Выберите тип бизнеса', type: 'warning' });
                    return;
                }
                const selectedBiz = this.config.business_types.find(b => b.id === this.formData.businessType);
                if (selectedBiz && !selectedBiz.enabled) {
                    this.$notify?.({ title: 'Ошибка', text: 'Выбранный тип бизнеса недоступен', type: 'error' });
                    return;
                }
                if (!this.formData.customName.trim() || !this.formData.systemName.trim()) {
                    this.$notify?.({ title: 'Внимание', text: 'Заполните название и системное имя', type: 'warning' });
                    return;
                }
                if (!/^[a-z0-9-]+$/.test(this.formData.systemName)) {
                    this.$notify?.({ title: 'Ошибка', text: 'Системное имя: только латиница, цифры и дефис', type: 'error' });
                    return;
                }
            }

            if (this.currentStep === 4) {
                if (!this.formData.clientName.trim() || !this.formData.clientPhone.trim() || !this.formData.clientEmail.trim()) {
                    this.$notify?.({ title: 'Внимание', text: 'Укажите имя, телефон и email клиента', type: 'warning' });
                    return;
                }
                const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailPattern.test(this.formData.clientEmail)) {
                    this.$notify?.({ title: 'Ошибка', text: 'Укажите корректный email клиента', type: 'warning' });
                    return;
                }
                if (this.formData.adminPasswordMode === 'custom') {
                    if ((this.formData.adminPassword || '').length < 12) {
                        this.$notify?.({ title: 'Внимание', text: 'Пароль должен содержать не менее 12 символов', type: 'warning' });
                        return;
                    }
                    if (this.formData.adminPassword !== this.formData.adminPassword_confirmation) {
                        this.$notify?.({ title: 'Ошибка', text: 'Пароли не совпадают', type: 'warning' });
                        return;
                    }
                }
            }

            if (this.currentStep === 5) {
                if (this.formData.paymentPlan === 'custom') {
                    if (!this.formData.customAmount || this.formData.customAmount < 500) {
                        this.$notify?.({ title: 'Внимание', text: 'Минимальная сумма пополнения: 500 ₽', type: 'warning' });
                        return;
                    }
                }
            }

            if (this.currentStep < this.steps.length - 1) {
                this.transitionName = 'slide-left';
                this.currentStep++;
                this.saveToStorage();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        },

        prevStep() {
            if (this.currentStep > 0) {
                this.transitionName = 'slide-right';
                this.currentStep--;
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        },

        goToStep(index) {
            if (index <= this.currentStep) {
                this.transitionName = index > this.currentStep ? 'slide-left' : 'slide-right';
                this.currentStep = index;
            }
        },

        animateNumber(target) {
            if (this.animationFrame) cancelAnimationFrame(this.animationFrame);
            const start = this.animatedTotal;
            const diff = target - start;
            const duration = 400;
            const startTime = performance.now();

            const step = (currentTime) => {
                const elapsed = currentTime - startTime;
                const progress = Math.min(elapsed / duration, 1);
                const easeOut = 1 - Math.pow(1 - progress, 3);
                this.animatedTotal = Math.round(start + diff * easeOut);
                if (progress < 1) this.animationFrame = requestAnimationFrame(step);
            };
            this.animationFrame = requestAnimationFrame(step);
        },

        formatPrice(price) {
            return new Intl.NumberFormat('ru-RU').format(price || 0) + ' ₽';
        },

        saveToStorage() {
            try {
                // Пароль администратора нельзя сохранять в localStorage даже в виде черновика.
                const safeFormData = {
                    ...this.formData,
                    adminPassword: '',
                    adminPassword_confirmation: '',
                };
                localStorage.setItem('calculator_form', JSON.stringify(safeFormData));
            } catch (e) {}
        },

        loadFromStorage() {
            try {
                const saved = localStorage.getItem('calculator_form');
                if (saved) {
                    const parsed = JSON.parse(saved);
                    delete parsed.adminPassword;
                    delete parsed.adminPassword_confirmation;
                    this.formData = { ...this.formData, ...parsed };
                }
            } catch (e) {}
        },

        async submitOrder() {
            if (this.isLoading || this.createdTenant) return;

            if (!this.formData.clientName?.trim() || !this.formData.clientPhone?.trim() || !this.formData.clientEmail?.trim()) {
                this.currentStep = 4;
                this.$notify?.({ title: 'Не заполнены данные клиента', text: 'Укажите имя, телефон и email клиента.', type: 'warning' });
                return;
            }

            if (this.formData.adminPasswordMode === 'custom') {
                if ((this.formData.adminPassword || '').length < 12 ||
                    this.formData.adminPassword !== this.formData.adminPassword_confirmation) {
                    this.currentStep = 4;
                    this.$notify?.({ title: 'Проверьте пароль', text: 'Пароль должен содержать минимум 12 символов, а оба поля должны совпадать.', type: 'warning' });
                    return;
                }
            }

            this.isLoading = true;
            const payload = {
                formData: { ...this.formData },
                website: this.formData.website || '',
                formElapsedSeconds: Math.max(0, Math.floor((Date.now() - this.formStartedAt) / 1000)),
                total: this.totalPrice,
                monthly: this.monthlyTotal,
                planPrice: this.planPrice,
                planBalance: this.planBalance,
            };

            if (this.turnstileEnabled) {
                if (!this.turnstileToken) {
                    this.isLoading = false;
                    this.$notify?.({ title: 'Проверка безопасности', text: 'Подтвердите, что вы не робот.', type: 'warning' });
                    return;
                }
                payload.turnstileToken = this.turnstileToken;
            }

            try {
                const response = await axios.post('/tenants', payload);
                const body = response?.data || {};
                if (body.success !== true || !body.data) {
                    throw new Error(body.message || 'Сервер не подтвердил создание приложения.');
                }

                const tenant = body.data;
                const returnedUrl = tenant.url || tenant.app_url || tenant.system_url || tenant.domain || null;
                const fallbackUrl = tenant.slug ? `https://${tenant.slug}.mypwa.ru` : null;

                this.createdTenant = {
                    id: tenant.id || null,
                    name: tenant.name || this.formData.customName,
                    slug: tenant.slug || this.formData.systemName || null,
                    url: returnedUrl || fallbackUrl,
                    admin: tenant.admin ? {
                        userId: tenant.admin.user_id || null,
                        name: tenant.admin.name || this.formData.clientName,
                        email: tenant.admin.email || this.formData.clientEmail,
                        temporary_password: tenant.admin.temporary_password || null,
                    } : null,
                };
                this.formData.adminPassword = '';
                this.formData.adminPassword_confirmation = '';

                localStorage.removeItem('calculator_form');
                this.$notify?.({
                    title: 'Приложение создано',
                    text: `«${this.createdTenant.name}» успешно создано.`,
                    type: 'success'
                });
            } catch (error) {
                if (this.turnstileEnabled) this.resetTurnstile();
                const validationErrors = error.response?.data?.errors;
                const firstValidationError = validationErrors ? Object.values(validationErrors).flat()[0] : null;
                const msg = firstValidationError || error.response?.data?.message || error.message || 'Не удалось создать приложение.';
                console.error('Ошибка создания приложения:', error.response?.data || error);
                this.$notify?.({ title: 'Ошибка создания', text: msg, type: 'error' });
            } finally {
                this.isLoading = false;
            }
        },

        async sendToEmail() {
            // Если email не заполнен в форме, запрашиваем его через prompt
            let email = this.formData.clientEmail;
            if (!email) {
                email = prompt('Пожалуйста, введите Email клиента для отправки предложения:');
                if (!email || !email.includes('@')) {
                    this.$notify?.({ title: 'Ошибка', text: 'Некорректный Email', type: 'error' });
                    return;
                }
                // Сохраняем введенный email в форму
                this.formData.clientEmail = email;
            }

            this.isLoading = true;
            try {
                const payload = {
                    formData: this.formData,
                    clientEmail: email,
                    total: this.totalPrice,
                    monthly: this.monthlyTotal,
                    planPrice: this.planPrice,
                };

                const response = await axios.post('/calculator/send-estimate', payload);

                if (response.data.success) {
                    this.$notify?.({
                        title: 'Успех',
                        text: `Предложение отправлено на ${email} и в Telegram`,
                        type: 'success'
                    });
                }
            } catch (error) {
                console.error('Ошибка отправки:', error);
                const msg = error.response?.data?.message || 'Не удалось отправить предложение. Проверьте настройки почты.';
                this.$notify?.({ title: 'Ошибка', text: msg, type: 'error' });
            } finally {
                this.isLoading = false;
            }
        },

        resetCalculator() {
            this.formData = {
                customName: '', systemName: '', clientName: '', clientPhone: '', clientEmail: '', website: '',
                adminPasswordMode: 'default', adminPassword: '', adminPassword_confirmation: '',
                businessType: null, features: [], integrations: [],
                design: 'template', catalog: 'small', services: [],
                deadline: 'standard', paymentPlan: 'free', customAmount: 1000
            };
            this.createdTenant = null;
            this.resetTurnstile();
            this.formStartedAt = Date.now();
            this.currentStep = 0;
            localStorage.removeItem('calculator_form');
        },
    }
};
</script>

<style lang="scss" scoped>
@use 'sass:color';

$primary: #667eea;
$primary-dark: #5a67d8;
$primary-light: #7c8cf5;
$success: #10b981;
$warning: #f59e0b;
$danger: #ef4444;
$text: #1f2937;
$text-muted: #6b7280;
$border: #e2e8f0;
$bg: #f9fafb;
$card-bg: #ffffff;

.cost-calculator {
    max-width: 900px;
    margin: 0 auto;
    padding: 20px;
    padding-bottom: 160px;
}

// ==========================================
// ПРОГРЕСС-БАР
// ==========================================
.stepper-progress {
    position: sticky;
    top: 0;
    z-index: 10;
    background: $card-bg;
    padding: 20px 16px 16px;
    border-radius: 20px;
    margin-bottom: 24px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
    border: 1px solid $border;
}

.progress-line {
    position: absolute;
    top: 40px;
    left: 40px;
    right: 40px;
    height: 3px;
    background: $border;
    border-radius: 2px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    background: linear-gradient(90deg, $primary 0%, $primary-light 100%);
    border-radius: 2px;
    transition: width 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}

.steps-indicators {
    display: flex;
    justify-content: space-between;
    position: relative;
    z-index: 1;
}

.step-dot {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
    cursor: pointer;
    transition: all 0.3s;
}

.dot-inner {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: $card-bg;
    border: 2px solid $border;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 0.9rem;
    color: $text-muted;
    transition: all 0.3s;
}

.step-dot.is-active .dot-inner {
    background: linear-gradient(135deg, $primary 0%, $primary-light 100%);
    border-color: $primary;
    color: white;
    transform: scale(1.1);
    box-shadow: 0 4px 12px rgba($primary, 0.4);
}

.step-dot.is-completed .dot-inner {
    background: $success;
    border-color: $success;
    color: white;
}

.dot-label {
    font-size: 0.7rem;
    color: $text-muted;
    font-weight: 500;
    text-align: center;
    max-width: 70px;
}

.step-dot.is-active .dot-label {
    color: $primary;
    font-weight: 700;
}

// ==========================================
// КОНТЕНТ ШАГОВ
// ==========================================
.calculator-body {
    min-height: 400px;
}

.step-content {
    animation: fadeIn 0.4s ease;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.step-header {
    text-align: center;
    margin-bottom: 32px;
}

.step-icon {
    width: 72px;
    height: 72px;
    margin: 0 auto 16px;
    background: linear-gradient(135deg, $primary 0%, $primary-light 100%);
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.8rem;
    color: white;
    box-shadow: 0 8px 24px rgba($primary, 0.3);
}

.step-header h2 {
    font-size: 1.8rem;
    font-weight: 800;
    margin: 0 0 8px;
    color: $text;
}

.step-header p {
    font-size: 1rem;
    color: $text-muted;
    margin: 0;
}

// ==========================================
// ПОЛЯ ВВОДА (ПРЕМИАЛЬНЫЕ)
// ==========================================
.naming-card, .client-data-card {
    background: #ffffff;
    border: 1px solid $border;
    border-radius: 16px;
    padding: 24px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
    max-width: 700px;
    margin: 0 auto 24px;
}

.form-label-modern {
    font-size: 0.85rem;
    font-weight: 600;
    color: #334155;
    margin-bottom: 8px;
    display: block;
}

.input-icon-wrapper {
    position: relative;
}

.input-icon {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    font-size: 1rem;
    transition: color 0.2s;
    pointer-events: none;
}

.modern-input {
    width: 100%;
    padding: 12px 14px 12px 42px;
    border: 1px solid $border;
    border-radius: 10px;
    font-size: 0.95rem;
    color: $text;
    background-color: #ffffff;
    transition: all 0.2s ease;

    &:focus {
        border-color: $primary;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        outline: none;
    }
}

.input-icon-wrapper:focus-within .input-icon {
    color: $primary;
}

.url-input-group {
    display: flex;
    align-items: stretch;
    border: 1px solid $border;
    border-radius: 10px;
    overflow: hidden;
    background: #ffffff;
    transition: all 0.2s ease;

    &:focus-within {
        border-color: $primary;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }
}

.url-prefix, .url-suffix {
    display: flex;
    align-items: center;
    padding: 0 12px;
    background: #f8fafc;
    color: #64748b;
    font-size: 0.85rem;
    font-weight: 500;
    white-space: nowrap;
}

.url-prefix { border-right: 1px solid $border; }
.url-suffix { border-left: 1px solid $border; }

.url-input {
    flex: 1;
    border: none !important;
    padding: 12px 14px !important;
    box-shadow: none !important;
    text-align: center;
    font-weight: 600;
    color: $primary;

    &::placeholder {
        color: #cbd5e1;
        font-weight: 400;
    }
}

.form-hint {
    display: block;
    margin-top: 6px;
    font-size: 0.75rem;
    color: #94a3b8;
}

.info-alert {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 16px;
    background: rgba(59, 130, 246, 0.06);
    border: 1px solid rgba(59, 130, 246, 0.15);
    border-radius: 12px;
    color: #1e40af;
    font-size: 0.9rem;
    line-height: 1.5;

    i { margin-top: 3px; font-size: 1.1rem; }
}

// ==========================================
// КАРТОЧКИ ВЫБОРА
// ==========================================
.business-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
    gap: 12px;
}

.business-card {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 16px;
    background: $card-bg;
    border: 2px solid $border;
    border-radius: 16px;
    cursor: pointer;
    transition: all 0.3s;
    text-align: left;
    width: 100%;
    position: relative;

    &:hover {
        border-color: $primary;
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
    }

    &.is-selected {
        border-color: $primary;
        background: rgba($primary, 0.05);
        box-shadow: 0 8px 24px rgba($primary, 0.2);
    }

    &.is-disabled {
        opacity: 0.5;
        cursor: not-allowed;
        filter: grayscale(70%);
        pointer-events: none;

        &:hover { transform: none; box-shadow: none; border-color: $border; }
        .biz-icon { filter: grayscale(100%); }
    }
}

.disabled-overlay {
    position: absolute;
    inset: 0;
    background: rgba(255, 255, 255, 0.85);
    backdrop-filter: blur(2px);
    border-radius: 16px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 8px;
    z-index: 10;
    pointer-events: auto;

    i { font-size: 1.5rem; color: #64748b; }
    span { font-size: 0.85rem; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; }
}

.biz-icon {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.3rem;
    color: white;
    flex-shrink: 0;
}

.biz-info {
    flex: 1;
    min-width: 0;
    strong { display: block; font-size: 0.95rem; margin-bottom: 2px; color: $text; }
    span { font-size: 0.8rem; color: $text-muted; }
}

.biz-check {
    color: $primary;
    font-size: 1.2rem;
    opacity: 0;
    transition: opacity 0.3s;
    .is-selected & { opacity: 1; }
}

.features-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 12px;
}

.feature-card, .integration-card, .radio-card {
    position: relative;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px;
    background: $card-bg;
    border: 2px solid $border;
    border-radius: 14px;
    cursor: pointer;
    transition: all 0.3s;

    &:hover { border-color: $primary; transform: translateY(-2px); }
    &.is-selected { border-color: $primary; background: rgba($primary, 0.05); }
}

.hidden-checkbox, .hidden-radio {
    position: absolute;
    opacity: 0;
    pointer-events: none;
}

.feature-icon, .radio-icon {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    background: rgba($primary, 0.1);
    color: $primary;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1rem;
    flex-shrink: 0;
    transition: all 0.3s;
    .is-selected & { background: $primary; color: white; }
}

.feature-info, .radio-info {
    flex: 1;
    min-width: 0;
    strong { display: block; font-size: 0.9rem; margin-bottom: 2px; color: $text; }
    .feature-price, .radio-price { font-size: 0.8rem; color: $primary; font-weight: 600; }
    span { font-size: 0.8rem; color: $text-muted; }
}

.feature-check, .integration-check {
    width: 22px;
    height: 22px;
    border-radius: 50%;
    background: $primary;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.7rem;
    opacity: 0;
    transform: scale(0);
    transition: all 0.3s;
    .is-selected & { opacity: 1; transform: scale(1); }
}

.integrations-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.integration-card {
    gap: 16px;
    padding: 16px;
    border-radius: 16px;
    &:hover { transform: translateX(4px); }
}

.integration-icon {
    width: 52px;
    height: 52px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.4rem;
    color: white;
    flex-shrink: 0;
}

.integration-info {
    flex: 1;
    min-width: 0;
    strong { display: block; font-size: 1rem; margin-bottom: 2px; color: $text; }
    span { font-size: 0.85rem; color: $text-muted; }
}

.integration-price {
    font-size: 0.95rem;
    font-weight: 700;
    color: $primary;
    flex-shrink: 0;
}

.selection-block {
    margin-bottom: 32px;
    h3 { font-size: 1.1rem; font-weight: 700; margin: 0 0 16px; color: $text; }
}

.radio-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 12px;
    &.compact { grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); }
}

.radio-card.compact {
    flex-direction: column;
    text-align: center;
    padding: 14px;
    strong { font-size: 0.9rem; }
}

// ==========================================
// ТАРИФНЫЕ ПЛАНЫ
// ==========================================
.plans-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}

.plan-card {
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    padding: 32px 20px 24px;
    background: #ffffff;
    border: 2px solid $border;
    border-radius: 20px;
    cursor: pointer;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    overflow: visible;

    &:hover { transform: translateY(-4px); box-shadow: 0 12px 32px rgba(0, 0, 0, 0.08); }
    &.is-selected { box-shadow: 0 12px 32px rgba(59, 130, 246, 0.15); transform: translateY(-4px); }

    &.is-popular {
        border-color: $primary;
        &::before {
            content: '';
            position: absolute;
            inset: -2px;
            border-radius: 22px;
            background: linear-gradient(135deg, $primary 0%, #8b5cf6 100%);
            z-index: -1;
            opacity: 0;
            transition: opacity 0.3s;
        }
        &.is-selected::before { opacity: 1; }
    }
}

.plan-badge {
    position: absolute;
    top: -12px;
    left: 50%;
    transform: translateX(-50%);
    padding: 5px 16px;
    border-radius: 20px;
    color: white;
    font-size: 0.7rem;
    font-weight: 700;
    white-space: nowrap;
    letter-spacing: 0.3px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.plan-icon {
    width: 56px;
    height: 56px;
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.4rem;
    color: white;
    margin-bottom: 16px;
    box-shadow: 0 6px 16px rgba(0, 0, 0, 0.15);
}

.plan-info {
    flex: 1;
    margin-bottom: 16px;
    .plan-name { font-size: 1.15rem; font-weight: 800; color: $text; margin: 0 0 6px; }
    .plan-desc { font-size: 0.85rem; color: $text-muted; margin: 0 0 8px; line-height: 1.4; }
    .plan-details { font-size: 0.75rem; color: #94a3b8; margin: 0; }
}

.plan-price-block { margin-bottom: 8px; }

.plan-price {
    font-size: 1.8rem;
    font-weight: 900;
    color: $text;
    &.free {
        background: linear-gradient(135deg, $success 0%, #059669 100%);
        -webkit-background-clip: text;
        background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    &.custom-label { font-size: 1.3rem; color: #8b5cf6; }
}

.plan-check {
    color: $primary;
    font-size: 1.5rem;
    opacity: 0;
    transform: scale(0);
    transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    .is-selected & { opacity: 1; transform: scale(1); }
}

.custom-amount-card {
    background: linear-gradient(135deg, rgba(139, 92, 246, 0.04) 0%, rgba(139, 92, 246, 0.01) 100%);
    border: 1px solid rgba(139, 92, 246, 0.2);
    border-radius: 16px;
    padding: 24px;
    max-width: 500px;
    margin: 0 auto;
    h4 { font-size: 1rem; font-weight: 700; color: $text; margin: 0 0 16px; }
}

.custom-amount-input-group {
    display: flex;
    align-items: stretch;
    border: 2px solid $border;
    border-radius: 12px;
    overflow: hidden;
    background: #ffffff;
    margin-bottom: 16px;
    transition: all 0.2s;
    &:focus-within { border-color: #8b5cf6; box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.1); }
}

.custom-amount-input {
    flex: 1;
    border: none !important;
    padding: 14px 16px !important;
    font-size: 1.3rem !important;
    font-weight: 700 !important;
    color: $text;
    text-align: center;
    background: transparent;
    box-shadow: none !important;
    &:focus { outline: none; }
    &::-webkit-inner-spin-button, &::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
    -moz-appearance: textfield;
}

.custom-amount-suffix {
    display: flex;
    align-items: center;
    padding: 0 20px;
    background: #f8fafc;
    color: #64748b;
    font-size: 1.1rem;
    font-weight: 700;
    border-left: 1px solid $border;
}

.custom-amount-presets {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    justify-content: center;
    margin-bottom: 12px;
}

.preset-btn {
    padding: 8px 16px;
    background: #ffffff;
    border: 1px solid $border;
    border-radius: 10px;
    font-size: 0.85rem;
    font-weight: 600;
    color: #475569;
    cursor: pointer;
    transition: all 0.2s;
    &:hover { border-color: #8b5cf6; color: #8b5cf6; background: rgba(139, 92, 246, 0.05); }
    &.is-active { background: #8b5cf6; border-color: #8b5cf6; color: white; box-shadow: 0 4px 12px rgba(139, 92, 246, 0.3); }
}

// ==========================================
// РЕЗУЛЬТАТ
// ==========================================
.result-step { text-align: center; }
.result-hero { margin-bottom: 32px; }

.result-icon {
    width: 80px;
    height: 80px;
    margin: 0 auto 20px;
    background: linear-gradient(135deg, $success 0%, #34d399 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    color: white;
    box-shadow: 0 12px 32px rgba($success, 0.3);
    animation: celebrate 0.6s ease;
}

@keyframes celebrate {
    0% { transform: scale(0) rotate(-180deg); }
    50% { transform: scale(1.2) rotate(10deg); }
    100% { transform: scale(1) rotate(0); }
}

.result-card {
    background: $card-bg;
    border-radius: 24px;
    padding: 32px 24px;
    box-shadow: 0 12px 40px rgba(0, 0, 0, 0.08);
    border: 1px solid $border;
    margin-bottom: 24px;
}

.result-total {
    padding-bottom: 24px;
    border-bottom: 1px solid $border;
    margin-bottom: 24px;
    .result-label { display: block; font-size: 0.9rem; color: $text-muted; margin-bottom: 8px; }
    .result-price { display: flex; align-items: baseline; justify-content: center; gap: 4px; margin-bottom: 8px; }
    .price-value {
        font-size: 3rem;
        font-weight: 900;
        background: linear-gradient(135deg, $primary 0%, $primary-light 100%);
        -webkit-background-clip: text;
        background-clip: text;
        -webkit-text-fill-color: transparent;
        line-height: 1;
    }
    .price-currency { font-size: 1.5rem; font-weight: 700; color: $primary; }
    .result-subtitle { font-size: 0.9rem; color: $text-muted; }
}

.result-breakdown { text-align: left; margin-bottom: 24px; }
.breakdown-title { font-size: 0.85rem; font-weight: 700; color: $text-muted; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 12px; }
.breakdown-list { display: flex; flex-direction: column; gap: 8px; }

.breakdown-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 14px;
    background: $bg;
    border-radius: 10px;
    font-size: 0.9rem;
    span { color: $text-muted; }
    strong { color: $text; font-weight: 700; }
    &.urgency {
        background: rgba($warning, 0.1);
        span, strong { color: color.adjust($warning, $lightness: -15%); }
    }
    &.plan-line { background: rgba(59, 130, 246, 0.06); border: 1px solid rgba(59, 130, 246, 0.15); }
}

.result-stats { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }

.stat-block {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 16px;
    background: $bg;
    border-radius: 14px;
    text-align: left;
    i { font-size: 1.5rem; color: $primary; }
    strong { display: block; font-size: 1.1rem; color: $text; margin-bottom: 2px; }
    span { font-size: 0.75rem; color: $text-muted; }
    &.savings {
        background: rgba($success, 0.1);
        i { color: $success; }
    }
}

.result-actions { display: flex; flex-direction: column; gap: 10px; }

.action-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    padding: 16px;
    border-radius: 14px;
    font-weight: 700;
    font-size: 1rem;
    cursor: pointer;
    transition: all 0.3s;
    border: none;
    &.primary {
        background: linear-gradient(135deg, $primary 0%, $primary-light 100%);
        color: white;
        box-shadow: 0 8px 24px rgba($primary, 0.3);
        &:hover { transform: translateY(-2px); box-shadow: 0 12px 32px rgba($primary, 0.4); }
    }
    &.outline {
        background: $card-bg;
        color: $primary;
        border: 2px solid $primary;
        &:hover { background: rgba($primary, 0.05); }
    }
    &.ghost {
        background: transparent;
        color: $text-muted;
        &:hover { color: $primary; }
    }
}

// ==========================================
// НИЖНЯЯ ПАНЕЛЬ
// ==========================================
.calculator-footer {
    position: fixed;
    bottom: 0;
    left: 0;
    right: 0;
    background: $card-bg;
    border-top: 1px solid $border;
    padding: 16px 20px;
    box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.08);
    z-index: 1030;
    backdrop-filter: blur(10px);
}

.footer-summary {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
    max-width: 900px;
    margin-left: auto;
    margin-right: auto;
}

.summary-info { display: flex; flex-direction: column; }
.summary-label { font-size: 0.75rem; color: $text-muted; margin-bottom: 2px; }
.summary-value { font-size: 1.5rem; font-weight: 800; color: $primary; }
.summary-meta { font-size: 0.85rem; color: $text-muted; }

.footer-actions { display: flex; gap: 10px; max-width: 900px; margin: 0 auto; }

.nav-btn {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 14px;
    border-radius: 12px;
    font-weight: 700;
    font-size: 0.95rem;
    cursor: pointer;
    transition: all 0.3s;
    border: none;
    &.back {
        background: $bg;
        color: $text;
        border: 1px solid $border;
        &:hover:not(:disabled) { background: $border; }
        &:disabled { opacity: 0.4; cursor: not-allowed; }
    }
    &.next {
        background: linear-gradient(135deg, $primary 0%, $primary-light 100%);
        color: white;
        box-shadow: 0 4px 16px rgba($primary, 0.3);
        &:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba($primary, 0.4); }
    }
}

// ==========================================
// АНИМАЦИИ И АДАПТИВ
// ==========================================
.slide-left-enter-active, .slide-left-leave-active, .slide-right-enter-active, .slide-right-leave-active {
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}
.slide-left-enter-from { opacity: 0; transform: translateX(40px); }
.slide-left-leave-to { opacity: 0; transform: translateX(-40px); }
.slide-right-enter-from { opacity: 0; transform: translateX(-40px); }
.slide-right-leave-to { opacity: 0; transform: translateX(40px); }

.slide-down-enter-active, .slide-down-leave-active { transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
.slide-down-enter-from, .slide-down-leave-to { opacity: 0; transform: translateY(-12px); max-height: 0; }

@media (max-width: 640px) {
    .cost-calculator { padding: 12px; padding-bottom: 180px; }
    .step-header h2 { font-size: 1.4rem; }
    .step-icon { width: 60px; height: 60px; font-size: 1.5rem; }
    .dot-label { font-size: 0.65rem; max-width: 50px; }
    .dot-inner { width: 34px; height: 34px; font-size: 0.8rem; }
    .business-grid, .features-grid { grid-template-columns: 1fr; }
    .price-value { font-size: 2.2rem; }
    .result-stats { grid-template-columns: 1fr; }
    .footer-summary { flex-direction: column; align-items: flex-start; gap: 4px; }
    .summary-value { font-size: 1.3rem; }

    .plans-grid { grid-template-columns: 1fr; }
    .plan-card { flex-direction: row; text-align: left; padding: 20px; gap: 16px; }
    .plan-icon { margin-bottom: 0; width: 48px; height: 48px; font-size: 1.2rem; }
    .plan-price { font-size: 1.4rem; }
    .custom-amount-presets { gap: 6px; }
    .preset-btn { padding: 6px 12px; font-size: 0.8rem; }
}


/* ==========================================
   MODERN VISUAL LAYER — UI ONLY
   Стилизация без изменения логики компонента
========================================== */
.cost-calculator {
    --ui-primary: #6258e8;
    --ui-primary-dark: #5146d5;
    --ui-primary-soft: #f0efff;
    --ui-ink: #172033;
    --ui-muted: #788196;
    --ui-line: #e8eaf2;
    --ui-surface: #ffffff;
    --ui-canvas: #f6f7fb;
    max-width: 1080px;
    padding: 28px 28px 176px;
    color: var(--ui-ink);
    font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
}

.cost-calculator button,
.cost-calculator input {
    font: inherit;
}

.stepper-progress {
    top: 12px;
    padding: 22px 24px 18px;
    margin-bottom: 30px;
    border: 1px solid rgba(226, 229, 239, .9);
    border-radius: 22px;
    background: rgba(255,255,255,.92);
    box-shadow: 0 12px 36px rgba(28, 35, 65, .07);
    backdrop-filter: blur(18px);
}

.progress-line {
    top: 42px;
    left: 52px;
    right: 52px;
    height: 4px;
    background: #eceef5;
}

.progress-fill {
    background: linear-gradient(90deg, #6258e8, #9b75f5);
    box-shadow: 0 0 12px rgba(98,88,232,.25);
}

.step-dot { gap: 9px; }
.dot-inner {
    width: 42px;
    height: 42px;
    border: 2px solid #e6e8f0;
    background: #fff;
    color: #8b93a5;
    font-size: .88rem;
    box-shadow: 0 3px 8px rgba(26,35,60,.04);
}
.step-dot.is-active .dot-inner {
    background: linear-gradient(145deg, #7167f0, #5146d5);
    border-color: #6258e8;
    box-shadow: 0 7px 18px rgba(98,88,232,.28);
    transform: translateY(-2px);
}
.step-dot.is-completed .dot-inner {
    background: #16a879;
    border-color: #16a879;
}
.dot-label {
    color: #9299aa;
    font-size: .72rem;
    letter-spacing: .01em;
}
.step-dot.is-active .dot-label { color: #5146d5; }

.calculator-body {
    min-height: 420px;
    padding: 4px 2px 24px;
}
.step-content { animation: modernFade .32s ease both; }
@keyframes modernFade {
    from { opacity: 0; transform: translateY(8px); }
    to { opacity: 1; transform: translateY(0); }
}

.step-header { margin-bottom: 34px; }
.step-icon {
    width: 66px;
    height: 66px;
    margin-bottom: 20px;
    border-radius: 21px;
    background: linear-gradient(145deg, #7167f0, #5146d5);
    box-shadow: 0 12px 28px rgba(98,88,232,.22);
    font-size: 1.55rem;
}
.step-header h2 {
    color: #182238;
    font-size: clamp(1.55rem, 3vw, 2rem);
    font-weight: 780;
    letter-spacing: -.045em;
}
.step-header p {
    color: #81899b;
    font-size: .98rem;
    line-height: 1.6;
}

.naming-card,
.client-data-card {
    max-width: 820px;
    padding: 26px;
    margin-bottom: 28px;
    border: 1px solid #e9ebf3;
    border-radius: 20px;
    background: #fff;
    box-shadow: 0 8px 26px rgba(30, 39, 70, .045);
}
.form-label-modern {
    margin-bottom: 9px;
    color: #485168;
    font-size: .82rem;
    font-weight: 700;
}
.modern-input {
    min-height: 48px;
    padding: 12px 15px 12px 43px;
    border: 1px solid #e3e6ef;
    border-radius: 12px;
    background: #fbfcfe;
    color: #202a40;
    font-size: .92rem;
    box-shadow: none;
}
.modern-input:focus {
    border-color: #8178ef;
    background: #fff;
    box-shadow: 0 0 0 4px rgba(98,88,232,.10);
}
.input-icon { color: #9aa2b4; }
.input-icon-wrapper:focus-within .input-icon { color: #6258e8; }
.url-input-group {
    min-height: 48px;
    border: 1px solid #e3e6ef;
    border-radius: 12px;
    background: #fbfcfe;
}
.url-input-group:focus-within {
    border-color: #8178ef;
    box-shadow: 0 0 0 4px rgba(98,88,232,.10);
}
.url-prefix, .url-suffix {
    background: #f3f4f9;
    color: #858da0;
    font-size: .78rem;
}
.url-input { color: #5146d5; }
.form-hint { color: #969daf; }

.business-grid,
.features-grid {
    gap: 14px;
}
.business-card,
.feature-card,
.integration-card,
.radio-card {
    border: 1px solid #e7e9f1;
    border-radius: 17px;
    background: #fff;
    box-shadow: 0 4px 14px rgba(28,35,65,.025);
    transition: border-color .2s ease, box-shadow .2s ease, transform .2s ease, background .2s ease;
}
.business-card {
    min-height: 92px;
    padding: 17px;
    gap: 15px;
}
.business-card:hover,
.feature-card:hover,
.integration-card:hover,
.radio-card:hover {
    border-color: #b9b4fa;
    background: #fdfdff;
    box-shadow: 0 10px 24px rgba(48,43,120,.075);
    transform: translateY(-2px);
}
.business-card.is-selected,
.feature-card.is-selected,
.integration-card.is-selected,
.radio-card.is-selected {
    border-color: #756bed;
    background: #f6f5ff;
    box-shadow: 0 0 0 3px rgba(98,88,232,.09), 0 8px 20px rgba(48,43,120,.05);
}
.biz-icon {
    width: 50px;
    height: 50px;
    border-radius: 15px;
    box-shadow: 0 5px 12px rgba(20,25,50,.10);
}
.biz-info strong,
.feature-info strong,
.integration-info strong,
.radio-info strong {
    color: #202a40;
    font-size: .92rem;
    font-weight: 720;
}
.biz-info span,
.feature-info span,
.integration-info span,
.radio-info span {
    color: #858da0;
    line-height: 1.45;
}
.biz-check { color: #6258e8; }

.feature-card { min-height: 82px; padding: 15px; }
.feature-icon,
.radio-icon {
    width: 42px;
    height: 42px;
    border-radius: 13px;
    background: #f0efff;
    color: #6258e8;
}
.feature-check,
.integration-check {
    background: #6258e8;
    box-shadow: 0 4px 10px rgba(98,88,232,.22);
}
.integrations-list { gap: 13px; }
.integration-card { min-height: 86px; padding: 17px 19px; }
.integration-icon {
    width: 48px;
    height: 48px;
    border-radius: 15px;
}
.integration-price,
.feature-info .feature-price,
.radio-price { color: #6258e8; }

.selection-block { margin-bottom: 34px; }
.selection-block h3 {
    margin-bottom: 15px;
    color: #263149;
    font-size: 1rem;
    font-weight: 750;
    letter-spacing: -.015em;
}
.radio-cards { gap: 14px; }
.radio-card { padding: 17px; }
.radio-card.compact { min-height: 76px; }

.plans-grid { gap: 18px; }
.plan-card {
    min-height: 270px;
    padding: 30px 22px 24px;
    border: 1px solid #e6e8f0;
    border-radius: 21px;
    background: #fff;
    box-shadow: 0 6px 20px rgba(28,35,65,.04);
}
.plan-card:hover {
    border-color: #c4c0fb;
    box-shadow: 0 15px 32px rgba(40,36,100,.09);
    transform: translateY(-3px);
}
.plan-card.is-selected {
    border: 2px solid #7167e9 !important;
    background: linear-gradient(180deg, #faf9ff 0%, #fff 100%);
    box-shadow: 0 12px 30px rgba(98,88,232,.13);
}
.plan-icon {
    width: 54px;
    height: 54px;
    border-radius: 17px;
    box-shadow: 0 7px 16px rgba(30,35,60,.12);
}
.plan-info .plan-name {
    color: #202a40;
    font-size: 1.12rem;
    font-weight: 780;
}
.plan-info .plan-desc { color: #687287; }
.plan-info .plan-details { color: #9aa1b0; }
.plan-price { color: #202a40; letter-spacing: -.04em; }
.plan-badge { box-shadow: 0 5px 14px rgba(30,35,60,.15); }
.plan-check { color: #6258e8; }

.custom-amount-card {
    border: 1px solid #e5e1ff;
    border-radius: 20px;
    background: linear-gradient(145deg, #faf9ff, #fff);
    box-shadow: 0 8px 24px rgba(75,65,160,.05);
}
.custom-amount-input-group {
    border: 1px solid #e5e7f0;
    border-radius: 13px;
}
.custom-amount-input-group:focus-within {
    border-color: #8178ef;
    box-shadow: 0 0 0 4px rgba(98,88,232,.10);
}
.custom-amount-suffix { background: #f4f3fb; }
.preset-btn {
    border: 1px solid #e5e7f0;
    border-radius: 10px;
}
.preset-btn.is-active {
    background: #6258e8;
    border-color: #6258e8;
    box-shadow: 0 5px 13px rgba(98,88,232,.22);
}

.info-alert {
    border: 1px solid #e0e7ff;
    border-radius: 14px;
    background: #f5f7ff;
    color: #465a94;
}

.result-hero { margin-bottom: 28px; }
.result-icon {
    width: 76px;
    height: 76px;
    border-radius: 24px;
    background: linear-gradient(145deg, #20bd91, #0d9b72);
    box-shadow: 0 12px 28px rgba(16,185,129,.22);
}
.result-card {
    overflow: hidden;
    border: 1px solid #e7e9f1;
    border-radius: 24px;
    background: #fff;
    box-shadow: 0 12px 36px rgba(28,35,65,.07);
}
.result-total {
    padding: 30px 24px;
    background: linear-gradient(135deg, #f7f6ff, #f1f0ff);
}
.result-label,
.result-subtitle { color: #737b91; }
.result-price { color: #5146d5; }
.price-value { font-weight: 850; letter-spacing: -.055em; }
.result-breakdown { padding: 25px 28px; }
.breakdown-title {
    color: #273149;
    font-weight: 750;
}
.breakdown-item {
    padding: 13px 0;
    border-bottom: 1px solid #f0f1f5;
    color: #737c90;
}
.breakdown-item strong { color: #273149; }
.result-stats {
    padding: 18px 24px 24px;
    gap: 14px;
}
.stat-block {
    border: 1px solid #eceef4;
    border-radius: 16px;
    background: #fafbfe;
}
.stat-block i { color: #6258e8; }
.result-actions { gap: 12px; }
.action-btn {
    min-height: 50px;
    border-radius: 13px;
    font-weight: 700;
    transition: transform .2s ease, box-shadow .2s ease;
}
.action-btn:hover { transform: translateY(-2px); }
.action-btn.primary {
    background: linear-gradient(135deg, #7167f0, #5146d5);
    box-shadow: 0 8px 18px rgba(98,88,232,.22);
}
.action-btn.outline {
    border: 1px solid #dcdff0;
    color: #5146d5;
    background: #fff;
}
.action-btn.ghost { color: #788196; }

.calculator-footer {
    position: fixed;
    z-index: 20;
    right: 0;
    bottom: 0;
    left: 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 24px;
    padding: 17px max(28px, calc((100vw - 1024px) / 2));
    border-top: 1px solid rgba(228,230,239,.9);
    background: rgba(255,255,255,.94);
    box-shadow: 0 -10px 34px rgba(28,35,65,.07);
    backdrop-filter: blur(18px);
}
.footer-summary { gap: 7px; }
.summary-label { color: #858da0; font-size: .8rem; }
.summary-value {
    color: #5146d5;
    font-size: 1.45rem;
    font-weight: 820;
    letter-spacing: -.04em;
}
.summary-meta { color: #9299a9; font-size: .8rem; }
.footer-actions { gap: 10px; }
.nav-btn {
    min-height: 46px;
    padding: 0 20px;
    border-radius: 12px;
    font-weight: 700;
}
.nav-btn.back {
    border: 1px solid #e3e6ef;
    background: #fff;
    color: #687287;
}
.nav-btn.next {
    background: linear-gradient(135deg, #7167f0, #5146d5);
    box-shadow: 0 7px 16px rgba(98,88,232,.2);
}
.nav-btn.next:hover { box-shadow: 0 10px 22px rgba(98,88,232,.28); }

.cost-calculator button:focus-visible,
.cost-calculator input:focus-visible {
    outline: 3px solid rgba(98,88,232,.22);
    outline-offset: 2px;
}

@media (max-width: 760px) {
    .cost-calculator { padding: 14px 14px 190px; }
    .stepper-progress {
        top: 6px;
        padding: 16px 10px 13px;
        border-radius: 17px;
        margin-bottom: 22px;
    }
    .progress-line { top: 34px; left: 30px; right: 30px; }
    .dot-inner { width: 34px; height: 34px; }
    .dot-label { max-width: 48px; font-size: .62rem; }
    .step-header { margin-bottom: 25px; }
    .step-header h2 { font-size: 1.48rem; }
    .step-header p { font-size: .88rem; }
    .naming-card, .client-data-card { padding: 18px; border-radius: 17px; }
    .business-grid, .features-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .business-card { align-items: flex-start; padding: 13px; gap: 10px; }
    .biz-icon { width: 42px; height: 42px; border-radius: 13px; }
    .biz-info strong { font-size: .84rem; }
    .biz-info span { font-size: .72rem; }
    .integration-card { gap: 12px; padding: 14px; }
    .calculator-footer {
        align-items: stretch;
        flex-direction: column;
        gap: 12px;
        padding: 13px 16px calc(13px + env(safe-area-inset-bottom));
    }
    .footer-summary {
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
    }
    .summary-value { font-size: 1.2rem; }
    .footer-actions { display: grid; grid-template-columns: .8fr 1.2fr; }
    .nav-btn { justify-content: center; padding: 0 12px; }
    .result-breakdown { padding: 20px 17px; }
    .result-total { padding: 25px 16px; }
}

@media (max-width: 420px) {
    .business-grid, .features-grid { grid-template-columns: 1fr; }
    .business-card { align-items: center; }
    .plans-grid { grid-template-columns: 1fr; }
    .plan-card { min-height: auto; }
    .dot-label { max-width: 40px; font-size: .58rem; }
    .stepper-progress { padding-left: 6px; padding-right: 6px; }
}


.admin-password-panel {
    display: flex; flex-direction: column; gap: 16px; padding: 20px;
    border: 1px solid $border; border-radius: 16px; background: #fbfcff;
}
.admin-password-heading strong, .admin-password-heading span { display: block; }
.admin-password-heading strong { color: $text; font-size: 1rem; margin-bottom: 4px; }
.admin-password-heading span { color: $text-muted; font-size: .85rem; }
.password-mode-switch { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
.password-mode-option {
    display: flex; align-items: flex-start; gap: 10px; padding: 14px;
    border: 1px solid $border; border-radius: 12px; background: #fff; cursor: pointer; transition: .2s ease;
}
.password-mode-option.is-active { border-color: $primary; background: rgba($primary, .055); box-shadow: 0 0 0 2px rgba($primary, .08); }
.password-mode-option input { position: absolute; opacity: 0; pointer-events: none; }
.mode-radio { width: 18px; height: 18px; flex: 0 0 18px; margin-top: 2px; border: 2px solid #aab3c4; border-radius: 50%; position: relative; }
.password-mode-option.is-active .mode-radio { border-color: $primary; }
.password-mode-option.is-active .mode-radio::after { content: ''; position: absolute; inset: 3px; border-radius: 50%; background: $primary; }
.mode-copy strong, .mode-copy small { display: block; }
.mode-copy strong { color: $text; font-size: .88rem; margin-bottom: 4px; }
.mode-copy small { color: $text-muted; font-size: .75rem; line-height: 1.4; }
.password-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }

/* Модальное окно подтверждения тестового запуска */
.trial-modal-overlay {
    position: fixed;
    inset: 0;
    z-index: 2000;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    overflow-y: auto;
    background: rgba(15, 23, 42, .62);
    backdrop-filter: blur(7px);
}
.trial-modal {
    position: relative;
    width: min(100%, 490px);
    padding: 34px;
    border: 1px solid rgba(255,255,255,.7);
    border-radius: 24px;
    background: #fff;
    box-shadow: 0 28px 90px rgba(15,23,42,.28);
    text-align: center;
}
.trial-modal-close {
    position: absolute;
    top: 16px;
    right: 16px;
    display: grid;
    width: 36px;
    height: 36px;
    place-items: center;
    border: 0;
    border-radius: 50%;
    color: #788196;
    background: #f3f5f9;
    cursor: pointer;
}
.trial-modal-close:hover { color: #273149; background: #e9edf5; }
.trial-modal-icon {
    display: grid;
    width: 64px;
    height: 64px;
    margin: 0 auto 17px;
    place-items: center;
    border-radius: 20px;
    color: #fff;
    background: linear-gradient(135deg, #7167f0, #5146d5);
    box-shadow: 0 10px 24px rgba(98,88,232,.25);
    font-size: 1.45rem;
}
.trial-modal-eyebrow {
    margin-bottom: 8px;
    color: #6258e8;
    font-size: .72rem;
    font-weight: 850;
    letter-spacing: .13em;
}
.trial-modal h2 {
    margin: 0 0 9px;
    color: #273149;
    font-size: 1.55rem;
    font-weight: 850;
    letter-spacing: -.035em;
}
.trial-modal-description {
    max-width: 370px;
    margin: 0 auto 22px;
    color: #788196;
    font-size: .93rem;
    line-height: 1.55;
}
.trial-modal-summary {
    padding: 7px 16px;
    border: 1px solid #eceef5;
    border-radius: 15px;
    background: #fafbfe;
    text-align: left;
}
.trial-modal-summary-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    padding: 12px 0;
    border-bottom: 1px solid #eceef5;
    font-size: .88rem;
}
.trial-modal-summary-row:last-child { border-bottom: 0; }
.trial-modal-summary-row span { color: #788196; }
.trial-modal-summary-row span i { width: 18px; margin-right: 5px; color: #6258e8; text-align: center; }
.trial-modal-summary-row strong { color: #273149; text-align: right; }
.trial-modal-summary-row .trial-modal-free { color: #159568; font-size: 1.05rem; }
.trial-modal-note {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    margin: 16px 0 22px;
    padding: 12px 14px;
    border-radius: 12px;
    color: #52627b;
    background: #f0f5ff;
    font-size: .81rem;
    line-height: 1.5;
    text-align: left;
}
.trial-modal-note i { margin-top: 2px; color: #6258e8; }
.trial-modal-actions { display: grid; gap: 9px; }
.trial-modal-confirm,
.trial-modal-cancel {
    min-height: 49px;
    border: 0;
    border-radius: 12px;
    font: inherit;
    font-weight: 750;
    cursor: pointer;
    transition: transform .18s ease, opacity .18s ease, background .18s ease;
}
.trial-modal-confirm {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    color: #fff;
    background: linear-gradient(135deg, #7167f0, #5146d5);
    box-shadow: 0 8px 18px rgba(98,88,232,.2);
}
.trial-modal-confirm:hover:not(:disabled) { transform: translateY(-1px); }
.trial-modal-cancel { color: #68738a; background: transparent; }
.trial-modal-cancel:hover:not(:disabled) { color: #5146d5; background: #f6f6fc; }
.trial-modal-confirm:disabled,
.trial-modal-cancel:disabled,
.trial-modal-close:disabled { opacity: .6; cursor: not-allowed; }
.trial-modal-enter-active,
.trial-modal-leave-active { transition: opacity .2s ease; }
.trial-modal-enter-active .trial-modal,
.trial-modal-leave-active .trial-modal { transition: transform .2s ease, opacity .2s ease; }
.trial-modal-enter-from,
.trial-modal-leave-to { opacity: 0; }
.trial-modal-enter-from .trial-modal,
.trial-modal-leave-to .trial-modal { transform: translateY(12px) scale(.98); opacity: 0; }
@media (max-width: 520px) {
    .trial-modal-overlay { align-items: flex-end; padding: 12px; }
    .trial-modal { padding: 29px 20px 22px; border-radius: 22px; }
    .trial-modal h2 { font-size: 1.35rem; }
    .trial-modal-summary-row { font-size: .82rem; }
}

.created-tenant-result {
    display: flex; gap: 18px; align-items: flex-start; padding: 24px; margin-top: 24px;
    border: 1px solid rgba($success, .25); border-radius: 18px; background: rgba($success, .055); text-align: left;
}
.created-tenant-icon {
    width: 48px; height: 48px; flex: 0 0 48px; display: grid; place-items: center;
    border-radius: 50%; color: #fff; background: $success; font-size: 1.25rem;
}
.created-tenant-copy { min-width: 0; }
.created-tenant-copy h3 { margin: 0 0 6px; color: $text; font-size: 1.15rem; font-weight: 800; }
.created-tenant-copy p { margin: 0 0 14px; color: $text-muted; overflow-wrap: anywhere; }
.created-tenant-copy .action-btn { display: inline-flex; align-items: center; justify-content: center; gap: 9px; text-decoration: none; margin: 0 8px 8px 0; }
.created-tenant-copy .open-created-tenant { color: #fff; }
.created-tenant-hint { font-size: .85rem; }
.created-admin-card {
    margin: 18px 0;
    padding: 18px;
    border: 1px solid rgba($success, .22);
    border-radius: 14px;
    background: rgba(255,255,255,.72);
}
.created-admin-card h4 {
    margin: 0 0 14px;
    font-size: 1rem;
    font-weight: 800;
    color: $text;
}
.created-admin-card h4 i { margin-right: 7px; color: $success; }
.created-admin-row {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    padding: 8px 0;
    border-bottom: 1px solid rgba(0,0,0,.06);
}
.created-admin-row span,
.created-admin-password > span { color: $text-muted; font-size: .85rem; }
.created-admin-row strong { text-align: right; overflow-wrap: anywhere; }
.created-admin-password { display: grid; gap: 7px; padding-top: 12px; }
.created-admin-password code {
    display: block;
    padding: 11px 13px;
    border-radius: 8px;
    background: #f1f5f9;
    color: #172033;
    font-size: 1rem;
    font-weight: 700;
    overflow-wrap: anywhere;
    user-select: all;
}
.created-admin-password small { color: $text-muted; line-height: 1.5; }
@media (max-width: 600px) {
    .password-mode-switch, .password-fields { grid-template-columns: 1fr; }
    .admin-password-panel { padding: 15px; }
    .created-tenant-result { padding: 18px; gap: 12px; }
    .created-tenant-icon { width: 40px; height: 40px; flex-basis: 40px; }
    .created-tenant-copy .action-btn { width: 100%; margin-right: 0; }
}

.turnstile-wrap {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    width: 100%;
    padding: 14px;
    border: 1px solid $border;
    border-radius: 14px;
    background: #fbfcff;
}
.turnstile-container {
    min-height: 65px;
    display: flex;
    justify-content: center;
    width: 100%;
}
.turnstile-hint {
    color: $text-muted;
    font-size: .78rem;
    text-align: center;
}
.turnstile-error {
    color: $danger;
    font-size: .85rem;
    text-align: center;
}

.bot-trap {
    position: absolute !important;
    left: -10000px !important;
    top: auto !important;
    width: 1px !important;
    height: 1px !important;
    overflow: hidden !important;
}


/* ==========================================
   RESPONSIVE REFINEMENT
   Финальная адаптация для телефонов и планшетов
========================================== */
@media (max-width: 760px) {
    .cost-calculator {
        width: 100%;
        max-width: 100%;
        margin: 0;
        padding: 10px 8px calc(154px + env(safe-area-inset-bottom));
        overflow: visible;
    }

    /* Шаги не сжимаются в семь узких колонок:
       индикаторы можно прокручивать горизонтально. */
    .stepper-progress {
        position: sticky;
        top: 0;
        margin: 0 0 18px;
        padding: 12px 12px 10px;
        border-radius: 15px;
        overflow: hidden;
    }

    .progress-line {
        position: relative;
        top: auto;
        left: auto;
        right: auto;
        height: 4px;
        margin: 0 0 12px;
        border-radius: 10px;
    }

    .steps-indicators {
        display: flex;
        justify-content: flex-start;
        align-items: flex-start;
        gap: 8px;
        width: 100%;
        overflow-x: auto;
        overflow-y: hidden;
        padding: 2px 1px 5px;
        scrollbar-width: thin;
        scrollbar-color: #d7d9e8 transparent;
        -webkit-overflow-scrolling: touch;
    }

    .step-dot {
        flex: 0 0 62px;
        min-width: 62px;
        gap: 6px;
        cursor: default;
    }

    .dot-inner {
        width: 38px;
        height: 38px;
        flex: 0 0 38px;
        font-size: .82rem;
        transform: none !important;
    }

    .dot-label {
        display: block;
        width: 100%;
        max-width: none;
        min-height: 26px;
        padding: 0 1px;
        font-size: .68rem;
        line-height: 1.15;
        white-space: normal;
        overflow-wrap: anywhere;
        text-align: center;
    }

    .calculator-body {
        min-height: 0;
        padding: 0 2px 18px;
    }

    .step-header {
        margin: 8px 0 22px;
        padding: 0 6px;
    }

    .step-header h2 {
        font-size: clamp(1.3rem, 5vw, 1.55rem);
        line-height: 1.2;
        letter-spacing: -.035em;
    }

    .step-header p {
        max-width: 520px;
        margin: 7px auto 0;
        font-size: .88rem;
        line-height: 1.45;
    }

    .step-icon {
        width: 54px;
        height: 54px;
        margin-bottom: 13px;
        border-radius: 16px;
        font-size: 1.35rem;
    }

    .naming-card,
    .client-data-card {
        width: 100%;
        max-width: none;
        margin: 0 0 18px;
        padding: 16px 14px;
        border-radius: 15px;
    }

    .naming-card .row,
    .client-data-card .row {
        --bs-gutter-x: 12px;
        --bs-gutter-y: 14px;
    }

    .business-grid,
    .features-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 9px;
    }

    .business-card {
        min-width: 0;
        min-height: 88px;
        padding: 11px;
        gap: 9px;
        border-width: 1px;
        border-radius: 13px;
    }

    .biz-icon {
        width: 38px;
        height: 38px;
        flex: 0 0 38px;
        border-radius: 11px;
        font-size: 1.05rem;
    }

    .biz-info strong {
        font-size: .82rem;
        line-height: 1.25;
        overflow-wrap: anywhere;
    }

    .biz-info span {
        display: block;
        font-size: .7rem;
        line-height: 1.3;
    }

    .biz-check {
        font-size: 1rem;
    }

    .feature-card {
        min-width: 0;
        gap: 9px;
        padding: 11px 9px;
        border-width: 1px;
        border-radius: 12px;
    }

    .feature-icon,
    .radio-icon {
        width: 34px;
        height: 34px;
        flex: 0 0 34px;
        font-size: .9rem;
    }

    .feature-info strong,
    .radio-info strong {
        font-size: .8rem;
        line-height: 1.25;
    }

    .feature-info .feature-price,
    .radio-info .radio-price {
        font-size: .73rem;
    }

    .feature-check,
    .integration-check {
        width: 19px;
        height: 19px;
        flex: 0 0 19px;
    }

    .integrations-list {
        gap: 9px;
    }

    .integration-card {
        min-width: 0;
        min-height: 76px;
        gap: 11px;
        padding: 12px;
        border-width: 1px;
        border-radius: 13px;
    }

    .integration-icon {
        width: 42px;
        height: 42px;
        flex: 0 0 42px;
        border-radius: 12px;
        font-size: 1.15rem;
    }

    .integration-info strong {
        font-size: .88rem;
        line-height: 1.25;
    }

    .integration-info span {
        display: block;
        font-size: .75rem;
        line-height: 1.35;
    }

    .integration-price {
        font-size: .8rem;
    }

    .selection-block {
        margin-bottom: 23px;
    }

    .selection-block h3 {
        margin-bottom: 11px;
        font-size: .95rem;
    }

    .radio-cards,
    .radio-cards.compact {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 9px;
    }

    .radio-card {
        min-width: 0;
        gap: 9px;
        padding: 12px;
        border-width: 1px;
        border-radius: 12px;
    }

    .radio-card.compact {
        min-height: 70px;
        padding: 11px 8px;
        gap: 6px;
    }

    .radio-card.compact strong {
        font-size: .8rem;
        line-height: 1.25;
    }

    .plans-grid {
        grid-template-columns: 1fr;
        gap: 11px;
        margin: 0 0 18px;
    }

    .plan-card {
        min-height: 0;
        display: grid;
        grid-template-columns: 44px minmax(0, 1fr) auto;
        align-items: center;
        gap: 11px;
        padding: 15px 13px;
        border-radius: 15px;
        text-align: left;
    }

    .plan-card:hover,
    .plan-card.is-selected {
        transform: none;
    }

    .plan-icon {
        width: 42px;
        height: 42px;
        margin: 0;
        border-radius: 12px;
        font-size: 1.05rem;
    }

    .plan-info {
        min-width: 0;
        margin: 0;
    }

    .plan-info .plan-name {
        margin-bottom: 3px;
        font-size: .95rem;
    }

    .plan-info .plan-desc {
        margin-bottom: 3px;
        font-size: .75rem;
        line-height: 1.35;
    }

    .plan-info .plan-details {
        font-size: .68rem;
        line-height: 1.3;
    }

    .plan-price-block {
        margin: 0;
        text-align: right;
    }

    .plan-price {
        font-size: 1.15rem;
        white-space: nowrap;
    }

    .plan-price.custom-label {
        font-size: 1rem;
    }

    .plan-check {
        position: absolute;
        top: 7px;
        right: 7px;
        font-size: .95rem;
    }

    .plan-badge {
        top: -8px;
        left: auto;
        right: 12px;
        transform: none;
        padding: 3px 9px;
        font-size: .62rem;
    }

    .custom-amount-card {
        padding: 16px 13px;
        border-radius: 15px;
    }

    .custom-amount-presets {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 7px;
    }

    .preset-btn {
        min-height: 38px;
        padding: 7px 8px;
        font-size: .78rem;
    }

    .admin-password-panel {
        gap: 13px;
        padding: 14px;
        border-radius: 13px;
    }

    .password-mode-switch,
    .password-fields {
        grid-template-columns: 1fr;
        gap: 8px;
    }

    .password-mode-option {
        padding: 12px;
    }

    .info-alert {
        gap: 9px;
        padding: 12px;
        font-size: .8rem;
    }

    .calculator-footer {
        display: block;
        padding: 10px 12px calc(10px + env(safe-area-inset-bottom));
    }

    .footer-summary {
        display: flex;
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin: 0 auto 9px;
    }

    .summary-label {
        font-size: .68rem;
        line-height: 1.2;
    }

    .summary-value {
        font-size: 1.12rem;
        line-height: 1.2;
    }

    .summary-meta {
        font-size: .72rem;
        white-space: nowrap;
    }

    .footer-actions {
        display: grid;
        grid-template-columns: minmax(0, .8fr) minmax(0, 1.2fr);
        gap: 8px;
    }

    .nav-btn {
        min-height: 44px;
        padding: 0 10px;
        border-radius: 11px;
        font-size: .88rem;
    }

    .result-card {
        border-radius: 17px;
    }

    .result-total {
        padding: 22px 14px;
    }

    .result-total .price-value,
    .price-value {
        font-size: clamp(2rem, 9vw, 2.6rem);
    }

    .result-subtitle {
        display: block;
        font-size: .78rem;
        line-height: 1.45;
    }

    .result-breakdown {
        padding: 17px 13px;
    }

    .breakdown-item {
        align-items: flex-start;
        gap: 10px;
        padding: 10px 0;
        font-size: .78rem;
        line-height: 1.35;
    }

    .breakdown-item strong {
        flex: 0 0 auto;
        font-size: .8rem;
        text-align: right;
    }

    .result-stats {
        grid-template-columns: 1fr;
        gap: 8px;
        padding: 12px 13px 16px;
    }

    .stat-block {
        padding: 12px;
    }

    .created-tenant-result {
        display: block;
        padding: 16px 13px;
        border-radius: 15px;
    }

    .created-tenant-icon {
        margin-bottom: 12px;
    }

    .created-admin-card {
        padding: 13px;
    }

    .created-admin-row {
        flex-direction: column;
        gap: 3px;
    }

    .created-admin-row strong {
        text-align: left;
    }

    .turnstile-wrap {
        padding: 10px;
        overflow: hidden;
    }

    .action-btn {
        width: 100%;
        min-height: 46px;
        padding: 12px;
        font-size: .9rem;
    }
}

@media (max-width: 390px) {
    .cost-calculator {
        padding-right: 6px;
        padding-left: 6px;
    }

    .stepper-progress {
        padding-right: 9px;
        padding-left: 9px;
    }

    .step-dot {
        flex-basis: 58px;
        min-width: 58px;
    }

    .dot-inner {
        width: 36px;
        height: 36px;
        flex-basis: 36px;
    }

    .business-grid,
    .features-grid {
        grid-template-columns: 1fr;
    }

    .business-card {
        min-height: 72px;
        align-items: center;
    }

    .radio-cards,
    .radio-cards.compact {
        grid-template-columns: 1fr;
    }

    .plan-card {
        grid-template-columns: 38px minmax(0, 1fr) auto;
        gap: 9px;
        padding: 13px 10px;
    }

    .plan-icon {
        width: 38px;
        height: 38px;
    }

    .summary-meta {
        font-size: .67rem;
    }
}

@media (prefers-reduced-motion: reduce) {
    .cost-calculator *,
    .cost-calculator *::before,
    .cost-calculator *::after {
        scroll-behavior: auto !important;
        animation-duration: .01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: .01ms !important;
    }
}



/* ==========================================
   PREMIUM RESULT STEP — refreshed summary
   ========================================== */
.result-step { text-align: left; }
.result-hero-premium {
    position: relative;
    max-width: 760px;
    margin: 0 auto 30px;
    padding: 18px 22px 4px;
    text-align: center;
}
.result-icon-premium {
    position: relative;
    width: 92px;
    height: 92px;
    margin: 0 auto 19px;
    border: 7px solid rgba(255,255,255,.82);
    border-radius: 28px;
    background: linear-gradient(145deg, #6558e8 0%, #8b5cf6 52%, #b18aff 100%);
    color: #fff;
    font-size: 2.25rem;
    box-shadow: 0 15px 34px rgba(98,88,232,.25), inset 0 1px 0 rgba(255,255,255,.3);
    animation: resultRocketIn .65s cubic-bezier(.2,.8,.2,1) both;
}
.result-icon-spark {
    position: absolute;
    top: -9px;
    right: -11px;
    display: grid;
    place-items: center;
    width: 29px;
    height: 29px;
    border: 3px solid #fff;
    border-radius: 50%;
    background: #f7b84b;
    color: #fff;
    font-size: .75rem;
}
.result-eyebrow, .result-section-kicker {
    color: #7669df;
    font-size: .69rem;
    font-weight: 850;
    letter-spacing: .13em;
}
.result-eyebrow { display: inline-flex; align-items: center; gap: 7px; margin-bottom: 10px; }
.result-hero-premium h2 { margin: 0 0 10px; color: #202944; font-size: clamp(1.55rem, 3vw, 2.15rem); font-weight: 850; letter-spacing: -.045em; }
.result-hero-premium p { max-width: 620px; margin: 0 auto; color: #727b91; font-size: .98rem; line-height: 1.65; }
@keyframes resultRocketIn { from { opacity: 0; transform: translateY(14px) scale(.86) rotate(-8deg); } to { opacity: 1; transform: translateY(0) scale(1) rotate(0); } }
.result-options-panel {
    margin: 0 0 24px;
    padding: 25px;
    border: 1px solid #e8eaf3;
    border-radius: 23px;
    background: linear-gradient(145deg, #fff 0%, #fafaff 100%);
    box-shadow: 0 10px 30px rgba(35,42,75,.045);
}
.result-section-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 15px; margin-bottom: 21px; }
.result-section-heading h3 { margin: 5px 0 4px; color: #252e48; font-size: 1.25rem; font-weight: 820; letter-spacing: -.025em; }
.result-section-heading p { margin: 0; color: #858da0; font-size: .86rem; }
.result-options-count { flex: 0 0 auto; padding: 7px 11px; border: 1px solid #e6e3ff; border-radius: 999px; background: #f3f1ff; color: #6258d8; font-size: .75rem; font-weight: 750; }
.result-option-groups { display: flex; flex-direction: column; gap: 20px; }
.result-option-group-title { display: flex; align-items: center; gap: 8px; margin-bottom: 10px; color: #47516a; font-size: .86rem; font-weight: 800; }
.result-option-group-title i { color: #7669df; }
.result-option-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
.result-option-card { display: flex; align-items: flex-start; gap: 11px; min-width: 0; padding: 13px; border: 1px solid #eceef5; border-radius: 15px; background: #fff; transition: border-color .2s, transform .2s, box-shadow .2s; }
.result-option-card:hover { transform: translateY(-2px); border-color: #d9d4ff; box-shadow: 0 7px 18px rgba(75,65,160,.07); }
.result-option-icon { flex: 0 0 36px; display: grid; place-items: center; width: 36px; height: 36px; border-radius: 11px; background: #f0efff; color: #695ee0; font-size: .95rem; }
.result-option-icon.design { background: #fff3e8; color: #df8b3c; }
.result-option-icon.catalog { background: #eaf7f2; color: #249b73; }
.result-option-icon.service { background: #eef4ff; color: #5482d5; }
.result-option-copy { display: flex; flex: 1; flex-direction: column; gap: 4px; min-width: 0; }
.result-option-copy strong { color: #303951; font-size: .84rem; font-weight: 780; line-height: 1.35; }
.result-option-copy small { color: #858da0; font-size: .76rem; line-height: 1.45; }
.result-option-check { flex: 0 0 auto; margin: 2px 0 0 auto; color: #2eae83; font-size: .82rem; }
.result-option-grid-compact { margin-top: 0; }
@media (max-width: 700px) {
    .result-hero-premium { margin-bottom: 22px; padding: 8px 4px 0; }
    .result-icon-premium { width: 78px; height: 78px; border-radius: 24px; font-size: 1.9rem; }
    .result-hero-premium p { font-size: .87rem; line-height: 1.55; }
    .result-options-panel { padding: 17px 13px; border-radius: 17px; }
    .result-section-heading { gap: 8px; margin-bottom: 16px; }
    .result-section-heading h3 { font-size: 1.08rem; }
    .result-section-heading p { font-size: .77rem; }
    .result-options-count { padding: 6px 8px; font-size: .68rem; }
    .result-option-grid { grid-template-columns: 1fr; gap: 8px; }
    .result-option-card { padding: 11px; border-radius: 13px; }
    .result-option-copy small { font-size: .74rem; }
}
@media (prefers-reduced-motion: reduce) {
    .result-icon-premium { animation: none; }
    .result-option-card { transition: none; }
}

</style>
