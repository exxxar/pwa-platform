import { defineStore } from 'pinia'
import axios from 'axios'

const emptyConfig = () => ({
  profile: { logo: null, title: '', subtitle: '', description: '' },
  buttons: [], quickButtonMode: 'combined', blocks: [],
  contacts: { phone: '', email: '', address: '', socials: [] },
  style: { theme: 'light', themeSchemeId: 'default', background: '#f4f6fb', surface: '#ffffff', textColor: '#172033', mutedColor: '#687386', accentColor: '#6257e8', accentCustom: false, backgroundCustom: false, surfaceCustom: false, textCustom: false, buttonStyle: 'rounded', backgroundImage: null },
  published: true,
})

export const useTaplinkStore = defineStore('taplink', {
  state: () => ({ config: emptyConfig(), links: [], loading: false, saving: false, error: null }),
  actions: {
    setInitial(config, links = []) {
      this.config = { ...emptyConfig(), ...(config || {}), profile: { ...emptyConfig().profile, ...(config?.profile || {}) }, contacts: { ...emptyConfig().contacts, ...(config?.contacts || {}) }, style: { ...emptyConfig().style, ...(config?.style || {}) } }
      this.links = Array.isArray(links) ? links : []
    },
    async load() {
      this.loading = true; this.error = null
      try {
        const [config, links] = await Promise.all([axios.get('/tap-links/config'), axios.get('/tap-links')])
        this.setInitial(config.data, links.data)
      } catch (error) { this.error = error.response?.data?.message || 'Не удалось загрузить настройки Taplink'; throw error }
      finally { this.loading = false }
    },
    async save() {
      this.saving = true; this.error = null
      try {
        const { data } = await axios.put('/tap-links/config', this.config)
        if (data.taplink) this.config = data.taplink
        return data
      } catch (error) { this.error = error.response?.data?.message || 'Не удалось сохранить страницу'; throw error }
      finally { this.saving = false }
    },
    async upload(file) {
      const body = new FormData(); body.append('file', file)
      const { data } = await axios.post('/tap-links/media', body, { headers: { 'Content-Type': 'multipart/form-data' } })
      return data.url
    },
    async createLink(payload) { const { data } = await axios.post('/tap-links', payload); this.links.push(data); return data },
    async updateLink(link) { const { data } = await axios.put(`/tap-links/${link.id}`, link); const i = this.links.findIndex(x => x.id === data.id); if (i !== -1) this.links.splice(i, 1, data); return data },
    async deleteLink(id) { await axios.delete(`/tap-links/${id}`); this.links = this.links.filter(x => x.id !== id) },
    async moveLink(id, direction) { const { data } = await axios.post(`/tap-links/${id}/move`, { direction }); this.links = data },
    addBlock(type) {
      const defaults = {
        slider: { title: 'Галерея', images: [] },
        faq: { title: 'Частые вопросы', items: [{ question: 'Как с вами связаться?', answer: 'Напишите нам удобным способом.' }] },
        feedback: { title: 'Оставить заявку', description: 'Оставьте контакты, и мы свяжемся с вами.' },
        text: { icon: '✨', image: null, title: 'Заголовок блока', text: 'Добавьте описание вашего предложения.' },
        advantages: { title: 'Почему выбирают нас', items: [{ icon: '✦', text: 'Индивидуальный подход' }] },
        services: { title: 'Наши услуги', items: [{ icon: '✦', title: 'Услуга', text: 'Краткое описание услуги' }] },
        stats: { title: 'Немного о нас', items: [{ title: 'Довольных клиентов', text: '1 200+' }] },
        pricing: { title: 'Стоимость услуг', items: [{ title: 'Базовый пакет', text: 'Что входит в услугу', price: 'от 3 000 ₽' }] },
        video: { title: 'Видео о нас', url: '', caption: '' },
        cta: { title: 'Готовы начать?', text: 'Оставьте заявку, и мы обсудим вашу задачу.', buttonText: 'Связаться', url: '' },
        quote: { title: 'Наша философия', text: 'Качество начинается с внимания к деталям.', author: 'Наша команда' },
        map: { title: 'Мы на карте', address: '', url: '' },
        button: { title: 'Полезная ссылка', buttonText: 'Перейти', url: '' },
        services: { title: 'Наши услуги', items: [{ icon: '✦', title: 'Услуга', text: 'Краткое описание услуги' }] },
        stats: { title: 'Немного о нас', items: [{ title: 'Довольных клиентов', text: '1 200+' }] },
        pricing: { title: 'Стоимость услуг', items: [{ title: 'Базовый пакет', text: 'Что входит в услугу', price: 'от 3 000 ₽' }] },
        video: { title: 'Видео о нас', url: '', caption: '' },
        cta: { title: 'Готовы начать?', text: 'Оставьте заявку, и мы обсудим вашу задачу.', buttonText: 'Связаться', url: '' },
        quote: { title: 'Наша философия', text: 'Качество начинается с внимания к деталям.', author: 'Наша команда' },
        map: { title: 'Мы на карте', address: '', url: '' },
        button: { title: 'Полезная ссылка', buttonText: 'Перейти', url: '' },
      }
      this.config.blocks.push({ id: `block_${Date.now()}_${Math.random().toString(36).slice(2, 7)}`, type, ...structuredClone(defaults[type]) })
    },
    removeBlock(id) { this.config.blocks = this.config.blocks.filter(block => block.id !== id) },
    moveBlock(id, direction) {
      const i = this.config.blocks.findIndex(block => block.id === id); const j = direction === 'up' ? i - 1 : i + 1
      if (i < 0 || j < 0 || j >= this.config.blocks.length) return
      const list = [...this.config.blocks]; [list[i], list[j]] = [list[j], list[i]]; this.config.blocks = list
    },
  },
})
