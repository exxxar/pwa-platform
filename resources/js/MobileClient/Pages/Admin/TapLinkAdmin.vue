<template>
    <section class="tl-links-admin tl-editor-card">
        <div class="tl-links-head">
            <div>
                <span class="tl-kicker">УПРАВЛЕНИЕ ССЫЛКАМИ</span>
                <h2>Дополнительные ссылки</h2>
                <p>Создавайте отдельные ссылки, управляйте их видимостью и порядком отображения.</p>
            </div>
            <button type="button" class="tl-links-primary" @click="openModal()"><i class="fa-solid fa-plus"></i> Добавить ссылку</button>
        </div>

        <div v-if="isLoading" class="tl-links-state"><span class="tl-links-spinner"></span>Загружаем ссылки…</div>
        <div v-else-if="!links.length" class="tl-links-empty">
            <span><i class="fa-solid fa-link-slash"></i></span>
            <strong>Ссылок пока нет</strong>
            <p>Добавьте первую ссылку — она появится в этом списке.</p>
        </div>
        <div v-else class="tl-links-list">
            <article v-for="(link, index) in links" :key="link.id" class="tl-link-card" :class="{'is-inactive': !link.is_active}">
                <div class="tl-link-main">
                    <div class="tl-link-icon" :style="{backgroundColor: link.icon_bg || '#6257e8'}"><i :class="link.icon || 'fa-solid fa-link'"></i></div>
                    <div class="tl-link-copy"><strong>{{ link.title || 'Без названия' }}</strong><a :href="link.url" target="_blank" rel="noopener noreferrer">{{ link.url }}</a></div>
                    <label class="tl-link-switch"><input type="checkbox" :checked="!!link.is_active" @change="toggleActive(link)"><span></span><small>{{ link.is_active ? 'Вкл' : 'Выкл' }}</small></label>
                </div>
                <div class="tl-link-actions">
                    <button type="button" :disabled="index === 0" title="Переместить вверх" @click="moveLink(link, 'up')"><i class="fa-solid fa-arrow-up"></i></button>
                    <button type="button" :disabled="index === links.length - 1" title="Переместить вниз" @click="moveLink(link, 'down')"><i class="fa-solid fa-arrow-down"></i></button>
                    <i class="tl-link-action-divider"></i>
                    <button type="button" title="Редактировать" @click="openModal(link)"><i class="fa-solid fa-pen"></i></button>
                    <button type="button" class="is-danger" title="Удалить" @click="deleteLink(link.id)"><i class="fa-solid fa-trash"></i></button>
                </div>
            </article>
        </div>

        <transition name="tl-link-modal">
            <div v-if="showModal" class="tl-link-modal-backdrop" @click.self="closeModal">
                <div class="tl-link-modal" role="dialog" aria-modal="true" :aria-label="isEditing ? 'Редактирование ссылки' : 'Новая ссылка'">
                    <header class="tl-link-modal-head"><div><span class="tl-kicker">TAPLINK STUDIO</span><h3>{{ isEditing ? 'Редактировать ссылку' : 'Новая ссылка' }}</h3></div><button type="button" @click="closeModal" aria-label="Закрыть">×</button></header>
                    <form @submit.prevent="saveLink" class="tl-link-modal-body">
                        <label class="tl-link-field"><span>Название ссылки</span><input v-model.trim="form.title" required maxlength="120" placeholder="Например: Наш Telegram"></label>
                        <label class="tl-link-field"><span>Адрес (URL)</span><input v-model.trim="form.url" type="url" required placeholder="https://example.com"></label>
                        <div class="tl-link-form-row">
                            <label class="tl-link-field tl-link-icon-field"><span>Иконка Font Awesome</span><div class="tl-link-icon-input"><input v-model="form.icon" readonly placeholder="fa-solid fa-link"><button type="button" @click="showIconPicker = !showIconPicker" title="Выбрать иконку"><i class="fa-solid fa-icons"></i></button><span :style="{backgroundColor: form.icon_bg}"><i :class="form.icon || 'fa-solid fa-link'"></i></span></div></label>
                            <label class="tl-link-field tl-link-color-field"><span>Цвет</span><div class="tl-link-color"><input v-model="form.icon_bg" type="color"><code>{{ form.icon_bg }}</code></div></label>
                        </div>
                        <div v-if="showIconPicker" class="tl-link-icon-picker">
                            <input v-model="iconSearchQuery" type="search" placeholder="Поиск: telegram, phone…">
                            <div class="tl-link-icon-grid"><button v-for="icon in filteredIcons" :key="icon" type="button" :class="{'is-selected': form.icon === icon}" :title="icon" @click="selectIcon(icon)"><i :class="icon"></i></button></div>
                            <small>Выберите иконку для этой ссылки.</small>
                        </div>
                        <footer class="tl-link-modal-actions"><button type="button" class="tl-links-secondary" @click="closeModal">Отмена</button><button type="submit" class="tl-links-primary" :disabled="isSaving">{{ isSaving ? 'Сохраняем…' : (isEditing ? 'Сохранить' : 'Добавить ссылку') }}</button></footer>
                    </form>
                </div>
            </div>
        </transition>
        <div v-if="notice" class="tl-links-notice">{{ notice }}</div>
    </section>
</template>

<script>
import axios from 'axios'

export default {
    name: 'TapLinkLinksAdmin',
    data() {
        return {
            links: [], isLoading: false, isSaving: false, showModal: false, showIconPicker: false,
            iconSearchQuery: '', isEditing: false, notice: '', noticeTimer: null,
            form: {id: null, title: '', url: '', icon: 'fa-solid fa-link', icon_bg: '#6257e8'},
            availableIcons: [
                'fa-brands fa-telegram','fa-brands fa-whatsapp','fa-brands fa-vk','fa-brands fa-instagram','fa-brands fa-youtube','fa-brands fa-tiktok','fa-brands fa-facebook','fa-brands fa-x-twitter','fa-brands fa-github','fa-brands fa-discord','fa-brands fa-odnoklassniki',
                'fa-solid fa-globe','fa-solid fa-link','fa-solid fa-phone','fa-solid fa-envelope','fa-solid fa-location-dot','fa-solid fa-clock','fa-solid fa-star','fa-solid fa-heart','fa-solid fa-bolt','fa-solid fa-cart-shopping','fa-solid fa-bag-shopping','fa-solid fa-gift','fa-solid fa-file-pdf','fa-solid fa-image','fa-solid fa-video','fa-solid fa-music','fa-solid fa-calendar','fa-solid fa-user','fa-solid fa-comments','fa-solid fa-share-nodes','fa-solid fa-qrcode','fa-solid fa-map','fa-solid fa-house','fa-solid fa-briefcase','fa-solid fa-credit-card','fa-solid fa-truck','fa-solid fa-car','fa-solid fa-utensils','fa-solid fa-calendar-check','fa-solid fa-paper-plane'
            ]
        }
    },
    computed: {
        filteredIcons() {
            const q = this.iconSearchQuery.trim().toLowerCase()
            return q ? this.availableIcons.filter(icon => icon.toLowerCase().includes(q)) : this.availableIcons
        }
    },
    mounted() { this.fetchLinks() },
    beforeUnmount() { if (this.noticeTimer) clearTimeout(this.noticeTimer) },
    methods: {
        notify(message) {
            this.notice = message
            if (this.noticeTimer) clearTimeout(this.noticeTimer)
            this.noticeTimer = setTimeout(() => { this.notice = '' }, 2600)
        },
        async fetchLinks() {
            this.isLoading = true
            try {
                const response = await axios.get('/admin/tap-links')
                this.links = Array.isArray(response.data) ? response.data : (response.data?.data || [])
            } catch (error) {
                console.error('Ошибка загрузки ссылок:', error)
                this.notify('Не удалось загрузить ссылки')
            } finally { this.isLoading = false }
        },
        openModal(link = null) {
            this.showIconPicker = false
            this.iconSearchQuery = ''
            this.isEditing = !!link
            this.form = link
                ? {id: link.id, title: link.title || '', url: link.url || '', icon: link.icon || 'fa-solid fa-link', icon_bg: link.icon_bg || '#6257e8'}
                : {id: null, title: '', url: '', icon: 'fa-solid fa-link', icon_bg: '#6257e8'}
            this.showModal = true
        },
        closeModal() { this.showModal = false; this.showIconPicker = false },
        selectIcon(icon) { this.form.icon = icon; this.showIconPicker = false; this.iconSearchQuery = '' },
        async saveLink() {
            this.isSaving = true
            try {
                if (this.isEditing) await axios.put(`/admin/tap-links/${this.form.id}`, {...this.form})
                else await axios.post('/admin/tap-links', {...this.form})
                this.closeModal()
                await this.fetchLinks()
                this.notify(this.isEditing ? 'Ссылка обновлена' : 'Ссылка добавлена')
            } catch (error) {
                console.error('Ошибка сохранения ссылки:', error)
                this.notify(error.response?.data?.message || 'Не удалось сохранить ссылку')
            } finally { this.isSaving = false }
        },
        async deleteLink(id) {
            if (!window.confirm('Удалить эту ссылку?')) return
            try { await axios.delete(`/admin/tap-links/${id}`); await this.fetchLinks(); this.notify('Ссылка удалена') }
            catch (error) { console.error('Ошибка удаления ссылки:', error); this.notify('Не удалось удалить ссылку') }
        },
        async toggleActive(link) {
            const next = !link.is_active
            try { await axios.put(`/admin/tap-links/${link.id}`, {...link, is_active: next}); await this.fetchLinks() }
            catch (error) { console.error('Ошибка статуса ссылки:', error); this.notify('Не удалось изменить статус') }
        },
        async moveLink(link, direction) {
            try { const response = await axios.post(`/admin/tap-links/${link.id}/move`, {direction}); this.links = Array.isArray(response.data) ? response.data : (response.data?.data || []) }
            catch (error) { console.error('Ошибка сортировки ссылок:', error); this.notify('Не удалось изменить порядок') }
        }
    }
}
</script>

<style scoped>
.tl-links-admin{margin:22px 0 28px;padding:22px;background:var(--tl-surface,#fff);border:1px solid var(--tl-border,#e5e9ef);border-radius:17px;color:var(--tl-text,#172033);box-shadow:var(--tl-shadow,0 8px 24px rgba(20,30,50,.04));overflow:visible}
.tl-links-head{display:flex;align-items:center;justify-content:space-between;gap:18px;margin-bottom:19px}.tl-links-head h2{font:800 20px Manrope,sans-serif;color:var(--tl-text);margin:6px 0}.tl-links-head p{font:12px/1.6 'DM Sans',sans-serif;color:var(--tl-muted);margin:0;max-width:620px}
.tl-links-primary,.tl-links-secondary{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:40px;padding:10px 15px;border-radius:10px;font:700 11px 'DM Sans',sans-serif;cursor:pointer;transition:.18s}.tl-links-primary{border:1px solid var(--tl-accent);background:var(--tl-accent);color:#fff;white-space:nowrap}.tl-links-primary:hover{filter:brightness(1.07);transform:translateY(-1px)}.tl-links-primary:disabled{opacity:.55;cursor:wait;transform:none}.tl-links-secondary{border:1px solid var(--tl-border);background:var(--tl-input-bg,var(--tl-surface));color:var(--tl-text)}
.tl-links-list{display:grid;gap:9px}.tl-link-card{display:flex;align-items:center;justify-content:space-between;gap:14px;padding:13px 14px;border:1px solid var(--tl-border);border-radius:13px;background:var(--tl-input-bg,var(--tl-surface));transition:border-color .2s,transform .2s,opacity .2s}.tl-link-card:hover{border-color:var(--tl-accent-border);transform:translateY(-1px)}.tl-link-card.is-inactive{opacity:.58}.tl-link-main{display:flex;align-items:center;gap:12px;min-width:0;flex:1}.tl-link-icon{width:44px;height:44px;flex:0 0 44px;border-radius:13px;display:grid;place-items:center;color:#fff;font-size:18px;box-shadow:inset 0 1px 0 #ffffff35}.tl-link-copy{min-width:0;display:grid;gap:4px}.tl-link-copy strong{font:800 13px Manrope,sans-serif;color:var(--tl-text);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.tl-link-copy a{font:11px 'DM Sans',sans-serif;color:var(--tl-muted);text-decoration:none;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.tl-link-copy a:hover{color:var(--tl-accent)}
.tl-link-switch{display:flex;align-items:center;gap:7px;flex:0 0 auto;cursor:pointer}.tl-link-switch input{position:absolute;opacity:0;width:1px;height:1px}.tl-link-switch>span{width:34px;height:19px;border-radius:30px;background:var(--tl-border);position:relative;transition:.2s}.tl-link-switch>span:after{content:'';position:absolute;left:3px;top:3px;width:13px;height:13px;border-radius:50%;background:#fff;box-shadow:0 1px 3px #0003;transition:.2s}.tl-link-switch input:checked+span{background:#18a878}.tl-link-switch input:checked+span:after{transform:translateX(15px)}.tl-link-switch small{font:700 9px 'DM Sans',sans-serif;color:var(--tl-muted);text-transform:uppercase;min-width:23px}
.tl-link-actions{display:flex;align-items:center;gap:5px;padding-left:12px;border-left:1px solid var(--tl-border)}.tl-link-actions button{width:31px;height:31px;border:1px solid var(--tl-border);border-radius:8px;background:var(--tl-surface);color:var(--tl-muted);cursor:pointer;transition:.18s}.tl-link-actions button:hover:not(:disabled){border-color:var(--tl-accent-border);background:var(--tl-accent-soft);color:var(--tl-accent)}.tl-link-actions button:disabled{opacity:.3;cursor:not-allowed}.tl-link-actions button.is-danger:hover{border-color:#ef444455;background:#ef444415;color:#e05262}.tl-link-action-divider{width:1px;height:20px;background:var(--tl-border);margin:0 3px}
.tl-links-state,.tl-links-empty{display:flex;align-items:center;justify-content:center;gap:10px;padding:34px 15px;color:var(--tl-muted);font:12px 'DM Sans',sans-serif}.tl-links-empty{flex-direction:column;text-align:center;gap:7px}.tl-links-empty>span{width:52px;height:52px;border-radius:16px;background:var(--tl-accent-soft);color:var(--tl-accent);display:grid;place-items:center;font-size:20px}.tl-links-empty strong{font:800 14px Manrope;color:var(--tl-text)}.tl-links-empty p{margin:0;font-size:11px}.tl-links-spinner{width:18px;height:18px;border:2px solid var(--tl-border);border-top-color:var(--tl-accent);border-radius:50%;animation:tl-link-spin .7s linear infinite}@keyframes tl-link-spin{to{transform:rotate(360deg)}}
.tl-link-modal-backdrop{position:fixed;inset:0;z-index:1200;padding:18px;display:grid;place-items:center;background:rgba(9,15,28,.62);backdrop-filter:blur(7px)}.tl-link-modal{width:min(100%,520px);max-height:min(90vh,760px);overflow:auto;border:1px solid var(--tl-border);border-radius:19px;background:var(--tl-surface);color:var(--tl-text);box-shadow:0 28px 90px #0004}.tl-link-modal-head{display:flex;align-items:center;justify-content:space-between;padding:20px 22px;border-bottom:1px solid var(--tl-border);background:var(--tl-input-bg,var(--tl-surface))}.tl-link-modal-head h3{font:800 19px Manrope;margin:5px 0 0;color:var(--tl-text)}.tl-link-modal-head>button{width:33px;height:33px;border:1px solid var(--tl-border);border-radius:9px;background:var(--tl-surface);color:var(--tl-text);font-size:22px;cursor:pointer}.tl-link-modal-body{padding:21px 22px}.tl-link-field{display:grid;gap:7px;margin-bottom:15px;min-width:0}.tl-link-field>span{font:700 10px 'DM Sans',sans-serif;color:var(--tl-muted);text-transform:uppercase;letter-spacing:.06em}.tl-link-field input{width:100%;min-width:0;height:42px;padding:10px 12px;border:1px solid var(--tl-border);border-radius:9px;background:var(--tl-input-bg,var(--tl-surface));color:var(--tl-text);font:12px 'DM Sans',sans-serif;outline:none}.tl-link-field input:focus{border-color:var(--tl-accent);box-shadow:0 0 0 3px var(--tl-accent-soft)}.tl-link-field input::placeholder{color:var(--tl-muted);opacity:.7}.tl-link-form-row{display:grid;grid-template-columns:minmax(0,1fr) 112px;gap:12px}.tl-link-icon-input{display:flex;gap:6px;align-items:center}.tl-link-icon-input input{flex:1}.tl-link-icon-input button,.tl-link-icon-input>span{width:42px;height:42px;flex:0 0 42px;border:1px solid var(--tl-border);border-radius:9px;display:grid;place-items:center;background:var(--tl-surface);color:var(--tl-accent);cursor:pointer}.tl-link-icon-input>span{color:#fff;font-size:17px;cursor:default}.tl-link-color{height:42px;display:flex;align-items:center;gap:7px;padding:4px 8px;border:1px solid var(--tl-border);border-radius:9px;background:var(--tl-input-bg,var(--tl-surface))}.tl-link-color input{width:31px;height:31px;padding:0;border:0;background:transparent;cursor:pointer}.tl-link-color code{font:10px 'DM Sans',sans-serif;color:var(--tl-muted)}
.tl-link-icon-picker{margin:0 0 15px;padding:12px;border:1px solid var(--tl-border);border-radius:12px;background:var(--tl-input-bg,var(--tl-surface))}.tl-link-icon-picker>input{width:100%;height:36px;margin-bottom:10px;padding:8px 10px;border:1px solid var(--tl-border);border-radius:8px;background:var(--tl-surface);color:var(--tl-text);font:11px 'DM Sans'}.tl-link-icon-grid{display:grid;grid-template-columns:repeat(8,minmax(0,1fr));gap:6px;max-height:160px;overflow:auto}.tl-link-icon-grid button{height:36px;border:1px solid var(--tl-border);border-radius:8px;background:var(--tl-surface);color:var(--tl-muted);cursor:pointer}.tl-link-icon-grid button:hover,.tl-link-icon-grid button.is-selected{border-color:var(--tl-accent);background:var(--tl-accent-soft);color:var(--tl-accent)}.tl-link-icon-picker>small{display:block;margin-top:8px;color:var(--tl-muted);font-size:9px}.tl-link-modal-actions{display:flex;gap:9px;margin-top:20px;padding-top:17px;border-top:1px solid var(--tl-border)}.tl-link-modal-actions>*{flex:1}.tl-links-notice{position:fixed;right:22px;bottom:22px;z-index:1300;padding:11px 15px;border:1px solid var(--tl-border);border-radius:10px;background:var(--tl-surface);color:var(--tl-text);box-shadow:0 10px 30px #0002;font:700 11px 'DM Sans'}
.tl-link-modal-enter-active,.tl-link-modal-leave-active{transition:opacity .2s ease}.tl-link-modal-enter-active .tl-link-modal,.tl-link-modal-leave-active .tl-link-modal{transition:transform .2s ease}.tl-link-modal-enter-from,.tl-link-modal-leave-to{opacity:0}.tl-link-modal-enter-from .tl-link-modal,.tl-link-modal-leave-to .tl-link-modal{transform:translateY(12px) scale(.98)}
@media(max-width:650px){.tl-links-admin{padding:16px;margin:17px 0}.tl-links-head{align-items:stretch;flex-direction:column}.tl-links-head>.tl-links-primary{width:100%}.tl-link-card{align-items:stretch;flex-direction:column}.tl-link-main{gap:9px}.tl-link-icon{width:39px;height:39px;flex-basis:39px}.tl-link-copy strong{font-size:12px}.tl-link-copy a{max-width:calc(100vw - 160px)}.tl-link-switch{gap:5px}.tl-link-actions{justify-content:flex-end;padding:10px 0 0;border-left:0;border-top:1px solid var(--tl-border)}.tl-link-form-row{grid-template-columns:1fr}.tl-link-color-field{max-width:160px}.tl-link-modal-head,.tl-link-modal-body{padding:17px}.tl-link-icon-grid{grid-template-columns:repeat(6,minmax(0,1fr))}.tl-links-notice{left:12px;right:12px;bottom:12px;text-align:center}}
</style>
