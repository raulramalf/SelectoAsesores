<script setup>
import PublicLayout from '@/Layouts/PublicLayout.vue'
import PageHero from '@/Components/Public/PageHero.vue'
import { ref, computed } from 'vue'

const props = defineProps({ noticias: { type: Array, default: () => [] } })
const filtroActivo = ref('Todas')
const busqueda = ref('')
const filtros = ['Todas', 'IRPF', 'IVA', 'Sociedades', 'Autónomos', 'BOE']

const noticiasFiltradas = computed(() => props.noticias.filter(n => {
    const matchFiltro = filtroActivo.value === 'Todas' || n.fuente === filtroActivo.value
    const matchBusqueda = n.title.toLowerCase().includes(busqueda.value.toLowerCase())
    return matchFiltro && matchBusqueda
}))
</script>

<template>
    <PublicLayout>

        <PageHero etiqueta="Actualidad fiscal">
            <template #titulo>Noticias y <em>novedades tributarias</em></template>
            <template #lead>
                Los últimos cambios en legislación fiscal y novedades de la AEAT, revisados antes de publicarse.
            </template>
        </PageHero>

        <section class="sx-section sx-tone-light">
            <div class="sx-container">
                <div class="sx-news-bar">
                    <div class="sx-news-tabs" role="group" aria-label="Filtrar por tema">
                        <button v-for="f in filtros" :key="f" type="button" class="sx-news-tab"
                            :aria-pressed="filtroActivo === f" @click="filtroActivo = f">{{ f }}</button>
                    </div>
                    <label class="sx-news-search">
                        <span class="sr-only">Buscar noticias</span>
                        <input v-model="busqueda" type="search" placeholder="Buscar noticias…" />
                    </label>
                </div>

                <div v-if="noticiasFiltradas.length > 0" class="sx-news-grid">
                    <article v-for="noticia in noticiasFiltradas" :key="noticia.id" class="sx-news-item">
                        <a v-if="noticia.image" :href="noticia.source_url" target="_blank" rel="noopener noreferrer" class="sx-news-item__img" tabindex="-1" aria-hidden="true">
                            <img :src="noticia.image" :alt="noticia.title" loading="lazy" />
                        </a>
                        <span class="sx-kicker">{{ noticia.source }}</span>
                        <h2><a :href="noticia.source_url" target="_blank" rel="noopener noreferrer">{{ noticia.title }}</a></h2>
                        <p>{{ noticia.summary }}</p>
                        <div class="sx-news-item__foot">
                            <time>{{ noticia.published_at }}</time>
                            <a :href="noticia.source_url" target="_blank" rel="noopener noreferrer" class="sx-link">Leer original</a>
                        </div>
                    </article>
                </div>

                <div v-else class="sx-news-empty">
                    <h2 class="sx-title sx-title--sm">Sin novedades por ahora</h2>
                    <p class="sx-lead">Todavía no hemos publicado novedades revisadas. Cuando las haya, las verás aquí.</p>
                </div>
            </div>
        </section>

    </PublicLayout>
</template>
