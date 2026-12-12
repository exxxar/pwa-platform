<template>
  <div class="tl-editor">
    <div class="tl-editor-head"><div><span class="tl-kicker">КОНСТРУКТОР</span><h2>Настройте свою страницу</h2><p>Изменения можно сразу увидеть во вкладке «Страница».</p><span class="tl-save-state" :class="{ busy: saving }"><i></i>{{ saving ? 'Сохраняем изменения…' : 'Не забудьте сохранить изменения' }}</span></div></div>

    <details open class="tl-editor-card"><summary>Профиль и описание</summary><div class="tl-editor-grid">
      <label class="tl-upload">Логотип <input type="file" accept="image/*" @change="upload($event, 'profile.logo')"><img v-if="config.profile.logo" :src="config.profile.logo" alt="Логотип"></label>
      <label>Название<input v-model="config.profile.title" placeholder="Название компании"></label>
      <label>Подзаголовок<input v-model="config.profile.subtitle" placeholder="Короткая фраза о вас"></label>
      <label class="wide">Описание<textarea v-model="config.profile.description" rows="3" placeholder="Расскажите о себе"></textarea></label>
    </div></details>

    <details open class="tl-editor-card"><summary>Кнопки и быстрые ссылки</summary><div class="tl-link-list">
      <div v-for="(link, i) in store.links" :key="link.id" class="tl-link-edit"><span class="tl-link-number">{{ String(i + 1).padStart(2, '0') }}</span><input v-model="link.title" aria-label="Название"><input v-model="link.url" aria-label="Ссылка"><button @click="store.updateLink(link)">✓</button><button @click="store.moveLink(link.id, 'up')" :disabled="i === 0">↑</button><button @click="store.moveLink(link.id, 'down')" :disabled="i === store.links.length - 1">↓</button><button class="danger" @click="store.deleteLink(link.id)">×</button></div>
      <div class="tl-new-link"><input v-model="newLink.title" placeholder="Название кнопки"><input v-model="newLink.url" placeholder="https:// или https://t.me/..."><button class="tl-secondary" @click="addLink">Добавить ссылку +</button></div>
    </div></details>

    <details open class="tl-editor-card"><summary>Контакты и социальные сети</summary><div class="tl-editor-grid"><label>Телефон<input v-model="config.contacts.phone" placeholder="+7..."></label><label>Email<input v-model="config.contacts.email" type="email" placeholder="hello@example.com"></label><label class="wide">Адрес<input v-model="config.contacts.address" placeholder="Город, улица, дом"></label><label>Telegram<input v-model="config.contacts.telegram" placeholder="https://t.me/..."></label><label>ВКонтакте<input v-model="config.contacts.vk" placeholder="https://vk.com/..."></label><label>Instagram<input v-model="config.contacts.instagram" placeholder="https://instagram.com/..."></label></div></details>

    <details open class="tl-editor-card"><summary>Контент страницы — {{ config.blocks.length }} блок(ов)</summary><div class="tl-add-blocks"><button v-for="item in blockTypes" :key="item.type" @click="store.addBlock(item.type)"><b>{{ item.icon }}</b><span>{{ item.label }}</span><i>+</i></button></div>
      <div v-for="(block, index) in config.blocks" :key="block.id" class="tl-block-editor"><div class="tl-block-editor-title"><strong>{{ blockTitle(block.type) }}</strong><div><button @click="store.moveBlock(block.id, 'up')" :disabled="index === 0">↑</button><button @click="store.moveBlock(block.id, 'down')" :disabled="index === config.blocks.length - 1">↓</button><button class="danger" @click="store.removeBlock(block.id)">Удалить</button></div></div>
        <label v-if="block.title !== undefined">Заголовок<input v-model="block.title"></label>
        <template v-if="block.type === 'text'"><label>Иконка<input v-model="block.icon" placeholder="✦ или эмодзи"></label><label>Текст<textarea v-model="block.text" rows="3"></textarea></label><label>URL картинки<input v-model="block.image" placeholder="https://..."></label></template>
        <template v-else-if="block.type === 'slider'"><label>Изображения — по одному URL в строке<textarea :value="(block.images || []).join('\n')" rows="3" @input="block.images = $event.target.value.split('\n').map(x => x.trim()).filter(Boolean)"></textarea></label></template>
        <template v-else-if="block.type === 'faq'"><div v-for="(item, i) in block.items" :key="i" class="tl-repeat-row"><input v-model="item.question" placeholder="Вопрос"><input v-model="item.answer" placeholder="Ответ"><button @click="block.items.splice(i, 1)">×</button></div><button class="tl-secondary" @click="block.items.push({ question: '', answer: '' })">Добавить вопрос +</button></template>
        <template v-else-if="block.type === 'feedback'"><label>Описание<textarea v-model="block.description" rows="2"></textarea></label></template>
        <template v-else-if="block.type === 'advantages'">
          <div v-for="(item, i) in block.items" :key="i" class="tl-repeat-row"><input v-model="item.icon" class="icon-input" placeholder="✦"><input v-model="item.text" placeholder="Преимущество"><button @click="block.items.splice(i, 1)">×</button></div>
          <button class="tl-secondary" @click="block.items.push({ icon: '✦', text: '' })">Добавить преимущество +</button>
        </template>
        <template v-else-if="block.type === 'services' || block.type === 'stats' || block.type === 'pricing'">
          <div v-for="(item, i) in block.items" :key="i" class="tl-repeat-row tl-repeat-rich">
            <input v-if="block.type === 'services'" v-model="item.icon" class="icon-input" placeholder="Иконка">
            <input v-model="item.title" placeholder="Название / показатель">
            <input v-model="item.text" placeholder="Описание / значение">
            <input v-if="block.type === 'pricing'" v-model="item.price" placeholder="Цена">
            <button @click="block.items.splice(i, 1)">×</button>
          </div>
          <button class="tl-secondary" @click="block.items.push(block.type === 'stats' ? { title: 'Показатель', text: '100+' } : block.type === 'pricing' ? { title: 'Услуга', text: 'Описание', price: 'от 0 ₽' } : { icon: '✦', title: 'Новый элемент', text: 'Краткое описание' })">Добавить элемент +</button>
        </template>
        <template v-else-if="block.type === 'video'"><label>Ссылка на видео<input v-model="block.url" placeholder="https://youtube.com/... или https://rutube.ru/..."></label><label>Подпись<input v-model="block.caption" placeholder="Короткая подпись"></label></template>
        <template v-else-if="block.type === 'cta'"><label>Текст кнопки<input v-model="block.buttonText"></label><label>Ссылка кнопки<input v-model="block.url" placeholder="https://..."></label><label>Подпись<textarea v-model="block.text" rows="2"></textarea></label></template>
        <template v-else-if="block.type === 'quote'"><label>Цитата<textarea v-model="block.text" rows="3"></textarea></label><label>Автор<input v-model="block.author" placeholder="Имя или источник"></label></template>
        <template v-else-if="block.type === 'map'"><label>Адрес или место<input v-model="block.address" placeholder="Город, улица, дом"></label><label>Ссылка на карту<input v-model="block.url" placeholder="https://maps.google.com/..."></label></template>
        <template v-else-if="block.type === 'button'"><label>Текст кнопки<input v-model="block.buttonText"></label><label>Ссылка<input v-model="block.url" placeholder="https://..."></label></template>
      </div>
    </details>

    <details open class="tl-editor-card"><summary>Оформление страницы</summary>
      <div class="tl-appearance-grid">
        <ThemeSchemePicker v-model="config.style.themeSchemeId" @scheme-change="applyScheme" />
        <ThemeColorPicker :model-value="config.style.accentColor" @update:modelValue="setAccent" />
      </div>
      <div class="tl-editor-grid tl-appearance-options">
        <label>Фон страницы<input v-model="config.style.background" type="color"></label>
        <label>Цвет текста<input v-model="config.style.textColor" type="color"></label>
        <label>Цвет карточек<input v-model="config.style.surface" type="color"></label>
        <label>Стиль кнопок<select v-model="config.style.buttonStyle"><option value="rounded">Скруглённые</option><option value="pill">Капсулы</option><option value="square">Прямые</option></select></label>
        <label>Расположение кнопок<select v-model="config.style.buttonLayout"><option value="grid">Сетка</option><option value="list">Список</option><option value="compact">Компактно</option></select></label>
        <label>Фоновая картинка<input type="file" accept="image/*" @change="upload($event, 'style.backgroundImage')"></label>
      </div>
    </details>
    <div class="tl-editor-bottom"><label class="tl-publish"><input v-model="config.published" type="checkbox"> Страница опубликована</label><span class="tl-editor-save-hint">Кнопка сохранения закреплена внизу экрана</span></div>

    <section class="tl-demo-templates">
      <div class="tl-demo-head"><span class="tl-kicker">БЫСТРЫЙ СТАРТ</span><h3>Готовые варианты Taplink</h3><button type="button" class="tl-reset-template" @click="showResetModal = true">↺ Сбросить шаблон</button><p>Выберите направление — мы соберём демонстрационную страницу с примером текста, кнопками и контентными блоками. После применения замените примеры на свои данные.</p></div>
      <div class="tl-demo-grid">
        <article v-for="demo in demoTemplates" :key="demo.id" class="tl-demo-card">
          <div class="tl-demo-icon">{{ demo.icon }}</div><div class="tl-demo-copy"><strong>{{ demo.name }}</strong><p>{{ demo.description }}</p><small>{{ demo.tags }}</small></div>
          <button type="button" @click="openDemoModal(demo)">Посмотреть и выбрать <span>↗</span></button>
        </article>
      </div>
      <p class="tl-demo-note">Выберите готовую структуру, затем отредактируйте добавленные компоненты и сохраните страницу.</p>
    </section>

    <div v-if="selectedDemo" class="tl-demo-modal-backdrop" @click.self="selectedDemo = null" @keydown.esc="selectedDemo = null">
      <section class="tl-demo-modal" role="dialog" aria-modal="true" :aria-label="`Шаблон ${selectedDemo.name}`">
        <button class="tl-demo-modal-close" type="button" aria-label="Закрыть" @click="selectedDemo = null">×</button>
        <div class="tl-demo-modal-visual"><span>{{ selectedDemo.icon }}</span><div><small>ГОТОВЫЙ ШАБЛОН</small><h3>{{ selectedDemo.name }}</h3><p>{{ selectedDemo.description }}</p></div></div>
        <div class="tl-demo-modal-body"><strong>Что будет добавлено на страницу</strong><ul><li>Профиль и описание под выбранное направление</li><li>Готовые кнопки и контакты для редактирования</li><li>{{ selectedDemo.config.blocks.length }} контентных секций, которые появятся в редакторе</li><li>Подходящий акцентный цвет и оформление</li></ul><p class="tl-demo-warning">Текущие профиль, кнопки, контакты и блоки будут заменены. Перед применением сохраните важные изменения.</p></div>
        <div class="tl-demo-modal-actions"><button type="button" class="tl-demo-cancel" @click="selectedDemo = null">Отмена</button><button type="button" class="tl-demo-apply" @click="applySelectedDemo">Применить шаблон</button></div>
      </section>
    </div>
    <div v-if="showResetModal" class="tl-demo-modal-backdrop" @click.self="showResetModal = false">
      <section class="tl-demo-modal" role="dialog" aria-modal="true" aria-label="Сброс шаблона">
        <button class="tl-demo-modal-close" type="button" aria-label="Закрыть" @click="showResetModal = false">×</button>
        <div class="tl-demo-modal-visual"><span>↺</span><div><small>СБРОС НАСТРОЕК</small><h3>Вернуть пустой шаблон?</h3><p>Страница останется доступной для дальнейшего заполнения.</p></div></div>
        <div class="tl-demo-modal-body"><strong>Будут очищены:</strong><ul><li>Профиль и контактные данные</li><li>Кнопки и контентные блоки</li><li>Настройки оформления вернутся к стандартным</li></ul><p class="tl-demo-warning">Это действие нельзя отменить после сохранения. Внешние ссылки, добавленные отдельно в списке ссылок, не удаляются.</p></div>
        <div class="tl-demo-modal-actions"><button type="button" class="tl-demo-cancel" @click="showResetModal = false">Отмена</button><button type="button" class="tl-demo-apply" @click="resetTemplate">Сбросить шаблон</button></div>
      </section>
    </div>
  </div>
</template>

<script>
import { useTaplinkStore } from '../../Stores/taplink'
import ThemeColorPicker from './ThemeColorPicker.vue'
import ThemeSchemePicker from './ThemeSchemePicker.vue'
import { getThemeScheme } from './themeSchemes'
export default {
  name: 'TapLinkEditor',
  components: { ThemeColorPicker, ThemeSchemePicker },
  props: { saving: Boolean },
  emits: ['save', 'accent-change'],
  data: () => ({
    newLink: { title: '', url: '' },
    selectedDemo: null,
    showResetModal: false,
    blockTypes: [{ type: 'text', icon: 'T', label: 'Текст' }, { type: 'slider', icon: '▧', label: 'Галерея' }, { type: 'faq', icon: '?', label: 'Вопросы и ответы' }, { type: 'feedback', icon: '✉', label: 'Форма заявки' }, { type: 'advantages', icon: '✓', label: 'Преимущества' }, { type: 'services', icon: '▦', label: 'Услуги / карточки' }, { type: 'stats', icon: '№', label: 'Цифры и факты' }, { type: 'pricing', icon: '₽', label: 'Цены' }, { type: 'video', icon: '▶', label: 'Видео' }, { type: 'cta', icon: '↗', label: 'Призыв к действию' }, { type: 'quote', icon: '“', label: 'Цитата' }, { type: 'map', icon: '⌖', label: 'Адрес / карта' }, { type: 'button', icon: '☷', label: 'Одна кнопка' }],
    demoTemplates: [
      { id: 'food', icon: '🍽️', name: 'Общепит', description: 'Кафе, ресторан, доставка, кофейня', tags: 'Меню · Бронь · Доставка', config: { title: 'Вкусное место', subtitle: 'Готовим с душой каждый день', description: 'Завтраки, авторские блюда и уютная атмосфера. Загляните к нам или закажите любимое домой.', phone: '+7 (900) 000-00-00', email: 'hello@example.com', address: 'Ваш город, ваша улица, 10', accent: '#D97736', buttons: [{ title: 'Посмотреть меню', url: '#menu', icon: '🍴' }, { title: 'Заказать доставку', url: 'https://example.com', icon: '🛵' }, { title: 'Забронировать стол', url: 'https://example.com', icon: '📅' }], blocks: [{ type: 'services', title: 'Что у нас есть', items: [{ icon: '☕', title: 'Завтраки', text: 'Каждый день с 09:00' }, { icon: '🍝', title: 'Основное меню', text: 'Любимые блюда и сезонные новинки' }, { icon: '🛵', title: 'Доставка', text: 'Привезём горячим и вовремя' }] }, { type: 'slider', title: 'Атмосфера и блюда', images: [] }, { type: 'pricing', title: 'Популярное в меню', items: [{ title: 'Завтрак дня', text: 'Сытный завтрак и напиток', price: 'от 490 ₽' }, { title: 'Обед', text: 'Первое, горячее и напиток', price: 'от 650 ₽' }] }, { type: 'map', title: 'Ждём вас в гости', address: 'Ваш город, ваша улица, 10', url: '' }, { type: 'feedback', title: 'Забронировать стол', description: 'Оставьте контакты — подтвердим бронь.' }] } },
      { id: 'beauty', icon: '💅', name: 'Бьюти', description: 'Салон красоты, мастер, студия', tags: 'Услуги · Портфолио · Запись', config: { title: 'Студия красоты', subtitle: 'Время для себя', description: 'Бережный уход, профессиональные мастера и внимание к деталям. Подберём процедуру именно для вас.', phone: '+7 (900) 000-00-00', email: 'hello@example.com', address: 'Ваш город, ваша улица, 5', accent: '#C46B91', buttons: [{ title: 'Записаться онлайн', url: 'https://example.com', icon: '📅' }, { title: 'Работы мастера', url: '#portfolio', icon: '✨' }, { title: 'Прайс-лист', url: '#prices', icon: '₽' }], blocks: [{ type: 'services', title: 'Наши направления', items: [{ icon: '💇', title: 'Волосы', text: 'Стрижки, окрашивание и уход' }, { icon: '💅', title: 'Ногтевой сервис', text: 'Маникюр и педикюр' }, { icon: '🧖', title: 'Уход', text: 'Процедуры для лица и тела' }] }, { type: 'slider', title: 'Наши работы', images: [] }, { type: 'pricing', title: 'Популярные услуги', items: [{ title: 'Маникюр', text: 'С покрытием гель-лак', price: 'от 1 800 ₽' }, { title: 'Стрижка', text: 'Подбор формы и укладка', price: 'от 2 000 ₽' }] }, { type: 'advantages', title: 'Почему к нам возвращаются', items: [{ icon: '✦', text: 'Опытные мастера' }, { icon: '♡', text: 'Качественные материалы' }, { icon: '✓', text: 'Индивидуальный подход' }] }, { type: 'feedback', title: 'Записаться на процедуру', description: 'Напишите, какая услуга вас интересует.' }] } },
      { id: 'auto', icon: '🚗', name: 'Автосервис', description: 'СТО, детейлинг, шиномонтаж', tags: 'Услуги · Цены · Запись', config: { title: 'Автосервис №1', subtitle: 'Ваш автомобиль в надёжных руках', description: 'Диагностика, ремонт и обслуживание автомобилей. Согласуем стоимость до начала работ.', phone: '+7 (900) 000-00-00', email: 'service@example.com', address: 'Ваш город, Промышленная, 12', accent: '#E05A42', buttons: [{ title: 'Записаться на сервис', url: 'https://example.com', icon: '🔧' }, { title: 'Рассчитать стоимость', url: 'https://example.com', icon: '🧾' }, { title: 'Как нас найти', url: '#location', icon: '📍' }], blocks: [{ type: 'services', title: 'Работы и услуги', items: [{ icon: '🔍', title: 'Диагностика', text: 'Проверка основных систем автомобиля' }, { icon: '🛠️', title: 'Ремонт', text: 'Ремонт ходовой, двигателя и тормозов' }, { icon: '🛞', title: 'Шиномонтаж', text: 'Сезонная замена и балансировка' }] }, { type: 'stats', title: 'Работаем на результат', items: [{ title: 'Лет опыта', text: '10+' }, { title: 'Автомобилей', text: '5 000+' }, { title: 'Гарантия', text: 'До 12 мес.' }] }, { type: 'pricing', title: 'Ориентировочные цены', items: [{ title: 'Диагностика', text: 'Первичная проверка', price: 'от 1 000 ₽' }, { title: 'Замена масла', text: 'Работа без расходников', price: 'от 900 ₽' }] }, { type: 'map', title: 'Приезжайте к нам', address: 'Ваш город, Промышленная, 12', url: '' }, { type: 'feedback', title: 'Записаться на ремонт', description: 'Укажите марку авто и удобное время.' }] } },
      { id: 'medical', icon: '🩺', name: 'Врач / больница', description: 'Частная практика, клиника, медцентр', tags: 'Специалисты · Приём · Контакты', config: { title: 'Медицинский центр', subtitle: 'Забота о вашем здоровье', description: 'Команда специалистов, внимательное отношение и понятный маршрут пациента. Информация на странице носит ознакомительный характер.', phone: '+7 (900) 000-00-00', email: 'clinic@example.com', address: 'Ваш город, Медицинская, 3', accent: '#269A91', buttons: [{ title: 'Записаться на приём', url: 'https://example.com', icon: '📅' }, { title: 'Наши специалисты', url: '#doctors', icon: '👩‍⚕️' }, { title: 'Подготовка к приёму', url: 'https://example.com', icon: '📋' }], blocks: [{ type: 'services', title: 'Направления', items: [{ icon: '🩺', title: 'Терапия', text: 'Первичный приём и консультации' }, { icon: '🦷', title: 'Диагностика', text: 'Обследования по назначению врача' }, { icon: '❤️', title: 'Профилактика', text: 'Плановые осмотры и рекомендации' }] }, { type: 'advantages', title: 'Наш подход', items: [{ icon: '✓', text: 'Внимание к каждому пациенту' }, { icon: '✦', text: 'Команда специалистов' }, { icon: '♡', text: 'Комфортная атмосфера' }] }, { type: 'faq', title: 'Перед посещением', items: [{ question: 'Как записаться?', answer: 'Выберите удобный способ связи и оставьте заявку.' }, { question: 'Что взять с собой?', answer: 'Паспорт и имеющиеся медицинские документы, если они относятся к вопросу обращения.' }] }, { type: 'map', title: 'Адрес клиники', address: 'Ваш город, Медицинская, 3', url: '' }, { type: 'feedback', title: 'Запись на консультацию', description: 'Оставьте контактные данные. Администратор свяжется с вами.' }] } },
      { id: 'tutor', icon: '📚', name: 'Репетитор', description: 'Преподаватель, курсы, подготовка к экзаменам', tags: 'Предметы · Формат · Отзывы', config: { title: 'Репетитор Анна', subtitle: 'Учимся понимать, а не зубрить', description: 'Индивидуальные занятия онлайн и очно. Составим программу под вашу цель и темп обучения.', phone: '+7 (900) 000-00-00', email: 'study@example.com', address: 'Онлайн и очно — ваш город', accent: '#4779C8', buttons: [{ title: 'Записаться на пробное занятие', url: 'https://example.com', icon: '🎓' }, { title: 'Программа обучения', url: '#program', icon: '📖' }, { title: 'Отзывы учеников', url: '#reviews', icon: '⭐' }], blocks: [{ type: 'services', title: 'Чем могу помочь', items: [{ icon: '📝', title: 'Подготовка к экзаменам', text: 'План занятий и разбор типовых заданий' }, { icon: '💬', title: 'Разговорная практика', text: 'Развиваем уверенность и словарный запас' }, { icon: '📚', title: 'Школьная программа', text: 'Закрываем пробелы и закрепляем темы' }] }, { type: 'stats', title: 'Результаты в цифрах', items: [{ title: 'Лет преподавания', text: '8+' }, { title: 'Учеников', text: '150+' }, { title: 'Формат', text: '1:1' }] }, { type: 'pricing', title: 'Форматы занятий', items: [{ title: 'Индивидуально', text: 'Занятие 60 минут', price: 'от 1 500 ₽' }, { title: 'Пакет 8 занятий', text: 'Регулярные занятия по плану', price: 'от 10 000 ₽' }] }, { type: 'quote', title: 'Мой принцип', text: 'Хороший результат начинается с понятной цели и регулярной практики.', author: 'Анна, преподаватель' }, { type: 'feedback', title: 'Записаться на занятие', description: 'Напишите предмет, класс или вашу цель.' }] } },
      { id: 'blogger', icon: '📸', name: 'Блогер', description: 'Автор, творческий проект, личный бренд', tags: 'Соцсети · Контент · Сотрудничество', config: { title: 'Имя Фамилия', subtitle: 'Создаю, рассказываю, вдохновляю', description: 'Здесь собраны мои проекты, полезные материалы и площадки, где можно следить за новыми публикациями.', phone: '', email: 'hello@example.com', address: '', accent: '#8B67D5', buttons: [{ title: 'Мой Telegram', url: 'https://t.me/yourname', icon: '✈️' }, { title: 'Смотреть видео', url: 'https://youtube.com', icon: '▶️' }, { title: 'Сотрудничество', url: 'mailto:hello@example.com', icon: '🤝' }], blocks: [{ type: 'text', title: 'Обо мне', icon: '✦', text: 'Расскажите о своей теме, аудитории и том, что люди найдут на ваших площадках.' }, { type: 'slider', title: 'Мои проекты', images: [] }, { type: 'services', title: 'Чем могу быть полезен', items: [{ icon: '🎙️', title: 'Контент', text: 'Публикации, видео и авторские материалы' }, { icon: '🤝', title: 'Коллаборации', text: 'Совместные проекты и интеграции' }, { icon: '💡', title: 'Идеи', text: 'Подборки, инструкции и личный опыт' }] }, { type: 'stats', title: 'Моя аудитория', items: [{ title: 'Подписчиков', text: '25K+' }, { title: 'Публикаций', text: '300+' }] }, { type: 'cta', title: 'Есть идея для проекта?', text: 'Открыт к интересным предложениям и сотрудничеству.', buttonText: 'Написать мне', url: 'mailto:hello@example.com' }] } },
      { id: 'expert', icon: '🧠', name: 'Коуч / психолог / эксперт', description: 'Консультации, сопровождение, экспертные услуги', tags: 'Метод · Форматы · Консультация', config: { title: 'Имя Фамилия', subtitle: 'Помогаю двигаться к ясным решениям', description: 'Индивидуальная работа, консультации и сопровождение. Расскажите о своей специализации, подходе и формате взаимодействия.', phone: '+7 (900) 000-00-00', email: 'hello@example.com', address: 'Онлайн-консультации', accent: '#4C8A78', buttons: [{ title: 'Записаться на консультацию', url: 'https://example.com', icon: '📅' }, { title: 'Обо мне и подходе', url: '#about', icon: '🌿' }, { title: 'Задать вопрос', url: 'mailto:hello@example.com', icon: '💬' }], blocks: [{ type: 'text', title: 'Обо мне', icon: '✦', text: 'Опишите образование, опыт, специализацию и принципы работы. Укажите только подтверждённые квалификации.' }, { type: 'services', title: 'Форматы работы', items: [{ icon: '💬', title: 'Разовая консультация', text: 'Обсуждение запроса и возможных следующих шагов' }, { icon: '🌱', title: 'Сопровождение', text: 'Регулярная работа с согласованными целями' }, { icon: '🎯', title: 'Экспертная сессия', text: 'Разбор конкретной задачи или ситуации' }] }, { type: 'pricing', title: 'Форматы и стоимость', items: [{ title: 'Первая встреча', text: 'Знакомство и обсуждение запроса', price: 'от 2 000 ₽' }, { title: 'Индивидуальная сессия', text: 'Продолжительность 60 минут', price: 'от 3 500 ₽' }] }, { type: 'faq', title: 'Частые вопросы', items: [{ question: 'Как проходит встреча?', answer: 'Онлайн или очно — формат и длительность согласуются заранее.' }, { question: 'Можно ли перенести запись?', answer: 'Да, условия переноса лучше согласовать при записи.' }] }, { type: 'quote', title: 'Мой подход', text: 'Без универсальных рецептов: бережно исследуем запрос и ищем подходящие именно вам решения.', author: 'Ваш эксперт' }, { type: 'feedback', title: 'Записаться на встречу', description: 'Кратко опишите запрос — я свяжусь с вами.' }] } },
    ],
  }),
  computed: { store() { return useTaplinkStore() }, config() { return this.store.config } },
  methods: {
    blockTitle(type) { return ({ slider: 'Галерея изображений', faq: 'Вопросы и ответы', feedback: 'Форма обратной связи', text: 'Текстовый блок', advantages: 'Преимущества', services: 'Карточки услуг', stats: 'Цифры и факты', pricing: 'Прайс-лист', video: 'Видео', cta: 'Призыв к действию', quote: 'Цитата', map: 'Адрес и карта', button: 'Кнопка-ссылка' })[type] || 'Блок' },
    setAccent(color) { this.config.style.accentColor = color; this.config.style.accentCustom = true; this.$emit('accent-change', color) },
    applyScheme(scheme) {
      if (!scheme) return
      const palette = scheme.light
      this.config.style = { ...this.config.style, accentColor: palette.primary, accentCustom: false, background: palette['body-bg'], backgroundCustom: false, surface: palette['secondary-bg'], surfaceCustom: false, textColor: palette['body-color'], textCustom: false, mutedColor: palette['secondary-color'] }
      this.$emit('accent-change', palette.primary)
    },
    resetTemplate() {
      this.config.profile = { logo: null, title: '', subtitle: '', description: '' }
      this.config.contacts = { phone: '', email: '', address: '', telegram: '', vk: '', instagram: '', socials: [] }
      this.config.buttons = []
      this.config.quickButtonMode = 'combined'
      this.config.blocks = []
      this.config.style = { ...this.config.style, themeSchemeId: 'default', accentColor: '#6257e8', accentCustom: false, background: '#f4f6fb', backgroundCustom: false, surface: '#ffffff', surfaceCustom: false, textColor: '#172033', textCustom: false, mutedColor: '#687386', buttonStyle: 'rounded', buttonLayout: 'grid', backgroundImage: null, coverMode: 'preset', coverPreset: 'aurora', coverCss: '' }
      this.$emit('accent-change', '#6257e8')
      this.showResetModal = false
      window.scrollTo({ top: 0, behavior: 'smooth' })
    },
    openDemoModal(demo) { this.selectedDemo = demo },
    applySelectedDemo() {
      const demo = this.selectedDemo
      if (!demo) return
      const payload = JSON.parse(JSON.stringify(demo.config))
      this.config.profile = { ...this.config.profile, title: payload.title, subtitle: payload.subtitle, description: payload.description, logo: null }
      this.config.contacts = { ...this.config.contacts, phone: payload.phone, email: payload.email, address: payload.address, telegram: '', vk: '', instagram: '' }
      this.config.buttons = payload.buttons.map((item, index) => ({ ...item, id: `demo_${demo.id}_${index}` }))
      this.config.quickButtonMode = 'template'
      this.config.blocks = payload.blocks.map((block, index) => ({ ...block, id: `demo_${demo.id}_block_${index}` }))
      this.config.style = { ...this.config.style, accentColor: payload.accent, accentCustom: true, themeSchemeId: 'default', background: '#f4f6fb', surface: '#ffffff', textColor: '#172033', mutedColor: '#687386', backgroundCustom: true, surfaceCustom: true, textCustom: true, buttonStyle: 'rounded', buttonLayout: 'grid', backgroundImage: null, coverMode: 'preset', coverPreset: 'aurora', coverCss: '' }
      this.$emit('accent-change', payload.accent)
      this.selectedDemo = null
      // Шаблон должен сразу сохраниться через родительский store; страница
      // уже обновляется реактивно, без перезагрузки браузера.
      this.$emit('save')
      window.scrollTo({ top: 0, behavior: 'smooth' })
    },
    async addLink() { if (!this.newLink.title.trim() || !this.newLink.url.trim()) return; await this.store.createLink({ ...this.newLink }); this.newLink = { title: '', url: '' } },
    async upload(event, path) { const file = event.target.files?.[0]; if (!file) return; try { const url = await this.store.upload(file); const keys = path.split('.'); this.config[keys[0]][keys[1]] = url } catch (e) { window.alert(e.response?.data?.message || 'Не удалось загрузить изображение') } finally { event.target.value = '' } },
  },
}
</script>
