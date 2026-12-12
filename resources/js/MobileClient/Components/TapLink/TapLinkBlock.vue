<template>
  <section v-if="block.type === 'slider'" class="tl-section">
    <div class="tl-section-heading"><span class="tl-kicker">ГАЛЕРЕЯ</span><h2>{{ block.title }}</h2></div>
    <div v-if="block.images?.length" class="tl-slider"><img v-for="(image, i) in block.images" :key="i" :src="image" :alt="`${block.title} ${i + 1}`"></div>
  </section>
  <section v-else-if="block.type === 'faq'" class="tl-section">
    <div class="tl-section-heading"><span class="tl-kicker">ВОПРОСЫ И ОТВЕТЫ</span><h2>{{ block.title }}</h2></div>
    <details v-for="(item, i) in block.items" :key="i" class="tl-faq"><summary>{{ item.question }}</summary><p>{{ item.answer }}</p></details>
  </section>
  <section v-else-if="block.type === 'feedback'" class="tl-section tl-feedback">
    <div class="tl-section-heading"><span class="tl-kicker">ОБРАТНАЯ СВЯЗЬ</span><h2>{{ block.title }}</h2><p>{{ block.description }}</p></div>
    <form @submit.prevent="sendFeedback"><input v-model="name" required placeholder="Ваше имя"><input v-model="contact" required placeholder="Телефон или мессенджер"><textarea v-model="message" placeholder="Сообщение (необязательно)"></textarea><button class="tl-primary" type="submit">Отправить заявку <span>↗</span></button><small>Форма подготовлена для подключения к CRM.</small></form>
  </section>
  <section v-else-if="block.type === 'text'" class="tl-text-block"><div class="tl-feature-icon">{{ block.icon || '✦' }}</div><div><h3>{{ block.title }}</h3><p>{{ block.text }}</p></div><img v-if="block.image" :src="block.image" :alt="block.title"></section>
  <section v-else-if="block.type === 'advantages'" class="tl-section"><div class="tl-section-heading"><span class="tl-kicker">НАШИ ПРЕИМУЩЕСТВА</span><h2>{{ block.title }}</h2></div><div class="tl-advantages"><article v-for="(item, i) in block.items" :key="i"><span>{{ item.icon || '✦' }}</span><p>{{ item.text }}</p></article></div></section>
  <section v-else-if="block.type === 'services'" class="tl-section"><div class="tl-section-heading"><span class="tl-kicker">ЧТО МЫ ПРЕДЛАГАЕМ</span><h2>{{ block.title }}</h2></div><div class="tl-advantages tl-services"><article v-for="(item, i) in block.items" :key="i"><span>{{ item.icon || '✦' }}</span><h3>{{ item.title }}</h3><p>{{ item.text }}</p></article></div></section>
  <section v-else-if="block.type === 'stats'" class="tl-section"><div class="tl-section-heading"><span class="tl-kicker">В ЦИФРАХ</span><h2>{{ block.title }}</h2></div><div class="tl-advantages tl-stats"><article v-for="(item, i) in block.items" :key="i"><strong>{{ item.text }}</strong><p>{{ item.title }}</p></article></div></section>
  <section v-else-if="block.type === 'pricing'" class="tl-section"><div class="tl-section-heading"><span class="tl-kicker">СТОИМОСТЬ</span><h2>{{ block.title }}</h2></div><div class="tl-advantages tl-pricing"><article v-for="(item, i) in block.items" :key="i"><h3>{{ item.title }}</h3><p>{{ item.text }}</p><strong>{{ item.price }}</strong></article></div></section>
  <section v-else-if="block.type === 'video'" class="tl-section"><div class="tl-section-heading"><span class="tl-kicker">ВИДЕО</span><h2>{{ block.title }}</h2><p>{{ block.caption }}</p></div><div v-if="videoEmbed" class="tl-video"><iframe :src="videoEmbed" title="Видео" loading="lazy" allowfullscreen></iframe></div><a v-else-if="block.url" :href="block.url" @click="$emit('track-click', {title: block.title, url: block.url})" target="_blank" rel="noopener">Открыть видео ↗</a></section>
  <section v-else-if="block.type === 'cta'" class="tl-section tl-cta"><div><span class="tl-kicker">СЛЕДУЮЩИЙ ШАГ</span><h2>{{ block.title }}</h2><p>{{ block.text }}</p></div><a v-if="block.url" class="tl-primary" :href="block.url" @click="$emit('track-click', {title: block.buttonText || block.title, url: block.url})" target="_blank" rel="noopener">{{ block.buttonText || 'Подробнее' }} ↗</a></section>
  <section v-else-if="block.type === 'quote'" class="tl-section tl-quote"><span>“</span><blockquote>{{ block.text }}</blockquote><small>{{ block.author }}</small></section>
  <section v-else-if="block.type === 'map'" class="tl-section"><div class="tl-section-heading"><span class="tl-kicker">КАК НАС НАЙТИ</span><h2>{{ block.title }}</h2><p>{{ block.address }}</p></div><a v-if="block.url" :href="block.url" @click="$emit('track-click', {title: block.title || 'Карта', url: block.url})" target="_blank" rel="noopener" class="tl-primary">Открыть карту ↗</a><p v-else>{{ block.address }}</p></section>
  <section v-else-if="block.type === 'button'" class="tl-section tl-single-button"><h2>{{ block.title }}</h2><a v-if="block.url" class="tl-primary" :href="block.url" @click="$emit('track-click', {title: block.buttonText || block.title, url: block.url})" target="_blank" rel="noopener">{{ block.buttonText || 'Перейти' }} ↗</a></section>
</template>

<script>
export default {
  name: 'TapLinkBlock',
  props: { block: { type: Object, required: true }, contacts: { type: Object, default: () => ({}) } },
  data: () => ({ name: '', contact: '', message: '' }),
  computed: { videoEmbed() { const url = this.block.url || ''; const yt = url.match(/(?:youtube\.com\/watch\?v=|youtu\.be\/)([\w-]{6,})/); if (yt) return `https://www.youtube-nocookie.com/embed/${yt[1]}`; const rt = url.match(/rutube\.ru\/video\/([\w-]+)/); if (rt) return `https://rutube.ru/play/embed/${rt[1]}`; return '' } },
  methods: {
    sendFeedback() {
      const recipient = this.contacts.email
      if (!recipient) { window.alert('Форма будет подключена к системе обработки заявок.'); return }
      const subject = encodeURIComponent('Заявка с Taplink')
      const body = encodeURIComponent(`Имя: ${this.name}\nКонтакт: ${this.contact}\nСообщение: ${this.message}`)
      window.location.href = `mailto:${recipient}?subject=${subject}&body=${body}`
    },
  },
}
</script>
