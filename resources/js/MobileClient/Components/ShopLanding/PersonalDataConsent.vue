<template>
    <main class="personal-consent-page">
        <article class="personal-consent-document">
            <a class="back-link" href="javascript:history.back()">← Вернуться назад</a>
            <p class="eyebrow">ПРАВОВАЯ ИНФОРМАЦИЯ</p>
            <h1>Согласие на обработку персональных данных</h1>
            <p class="lead">
                Настоящая страница содержит информацию о согласии, которое пользователь предоставляет
                при отправке заявки, оформлении заказа или бронировании.
            </p>

            <section>
                <h2>1. Оператор и состав данных</h2>
                <p>
                    Оператором персональных данных является <strong>{{ operatorName }}</strong>.
                    Пользователь предоставляет данные, которые указывает в соответствующей форме:
                    фамилию, имя, отчество (при наличии), номер телефона, адрес электронной почты,
                    адреса и иные сведения, необходимые для обработки обращения и оказания запрошенных услуг.
                </p>
            </section>

            <section>
                <h2>2. Цели и действия по обработке</h2>
                <p>
                    Данные обрабатываются для приёма и рассмотрения обращений, обратной связи,
                    подготовки, заключения и исполнения договоров, предоставления услуг, оформления
                    и сопровождения заказов, а также информирования пользователя о ходе исполнения заявки.
                </p>
                <p>
                    Обработка может включать сбор, запись, систематизацию, накопление, хранение,
                    уточнение, использование, передачу в предусмотренных настоящим согласием случаях,
                    обезличивание, блокирование и удаление персональных данных.
                </p>
            </section>

            <section id="third-parties">
                <h2>3. Передача данных третьим лицам</h2>
                <p>
                    Пользователь даёт согласие на передачу данных партнёрам, подрядчикам, исполнителям,
                    организациям, обеспечивающим доставку или выполнение заказа, платёжным и коммуникационным
                    сервисам, а также иным лицам, которых Оператор привлекает для обработки обращения
                    и оказания услуг. Передача осуществляется только в объёме, необходимом для достижения
                    указанных целей и выполнения соответствующих задач.
                </p>
            </section>

            <section>
                <h2>4. Срок действия и отзыв согласия</h2>
                <p>
                    Согласие действует до достижения целей обработки либо до его отзыва, если иное
                    основание обработки не предусмотрено законодательством Российской Федерации.
                    Пользователь вправе отозвать согласие, направив обращение Оператору по контактам,
                    указанным на странице организации. После получения отзыва Оператор прекращает
                    обработку и уничтожает данные при отсутствии иных законных оснований для их хранения
                    и обработки.
                </p>
            </section>

            <section class="notice">
                <strong>Важно.</strong> Перед публикацией заполните и проверьте наименование и реквизиты
                оператора, адрес для обращений, сроки хранения и конкретный перечень привлекаемых
                обработчиков. Этот текст является универсальным шаблоном и требует юридической проверки
                с учётом фактических процессов организации.
            </section>
        </article>
    </main>
</template>

<script>
export default {
    name: 'PersonalDataConsent',
    computed: {
        operatorName() {
            const tenant = window.Tenant || {};
            return tenant.legal_name || tenant.company_name || tenant.name || 'Оператор персональных данных';
        },
    },
};
</script>

<style lang="scss" scoped>
.personal-consent-page { min-height:100vh; padding:48px 20px; background:#f3f6fa; color:#18263a; }
.personal-consent-document { max-width:860px; margin:0 auto; padding:clamp(24px,5vw,56px); border:1px solid #e1e8ef; border-radius:24px; background:#fff; box-shadow:0 20px 60px rgba(16,33,58,.07); }
.back-link { color:#087f78; font-size:13px; font-weight:700; text-decoration:none; }
.eyebrow { margin:32px 0 10px; color:#0d9488; font-size:11px; font-weight:800; letter-spacing:.14em; }
h1 { margin:0 0 16px; font-size:clamp(28px,5vw,42px); line-height:1.12; letter-spacing:-.04em; }
.lead { color:#65748a; font-size:16px; line-height:1.7; }
section { margin-top:30px; }
h2 { margin:0 0 10px; font-size:19px; }
section p { color:#43536a; font-size:14px; line-height:1.8; }
.notice { padding:18px; border:1px solid #cce9e5; border-radius:14px; background:#f0fbf9; color:#43536a; font-size:13px; line-height:1.7; }
@media(max-width:600px) { .personal-consent-page { padding:14px; } .personal-consent-document { border-radius:16px; } }
</style>
