<script setup lang="ts">
import { ref, onMounted, computed, watch } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/services/api'
import type { CasinoGame } from '@/interfaces'
import RequiresLogin from '@/components/RequiresLogin.vue'
import HeaderMobile from '@/components/HeaderMobile.vue'
import GameListSection from '@/components/GameListSection.vue'
// @ts-ignore
import ProvidersSection from '@/components/ProvidersSection.vue'
import Button from '@/components/Button.vue'
import fullscreenIcon from '@/assets/icons/fullscreen.svg?url'
import ExclamationIcon from '@/assets/icons/exclamation.svg?component'
import { titleCase, upperOnlyFirstLetter } from '@/helpers/capitilize'
import { trans } from 'laravel-vue-i18n'
import useAuthStore from '@/store/auth'

const route = useRoute()
const auth = useAuthStore()
const gameSlug = computed(() => route.params.provider + '/' + route.params.game)

const game = ref({} as CasinoGame)
const relatedGames = ref([])
const isMobile = ref(false)
const isLoading = ref(false)
const error = ref<string | null>(null)
const desktopCanvas = ref<HTMLElement | null>(null)
const mobileCanvas = ref<HTMLElement | null>(null)

const mobileMediaQuery = window.matchMedia("(max-width: 760px)")

onMounted(async () => {
  isMobile.value = mobileMediaQuery.matches
  mobileMediaQuery.addEventListener('change', evt => {
    isMobile.value = evt.matches

    getGameInfos()
  })

  getGameInfos()
  checkRisk()
})

watch([gameSlug, () => auth.isAuthenticated], () => {
  getGameInfos()
})

async function getGameInfos() {
  isLoading.value = true

  const platform = isMobile.value ? 'MOBILE' : 'WEB'

  await api.post(`/casino/start-game?slug=${gameSlug.value}&platform=${platform}`)
    .then(res => {
      game.value = res.data

      if (!res.data.gameURL.startsWith('http')) {
        error.value = trans('front.game-unavailable');
      }
    })
    .then(() => getRelatedGames())
    .then(() => {
      if ('fbq' in window) fbq('track', 'PageView', {
        content_name: game.value.name,
      })
    })

    .finally(() => {
      isLoading.value = false
    })
}

async function getRelatedGames() {
  await api.get('casino-games/filter?gameId=' + game.value.id)
    .then(res => {
      relatedGames.value = res.data.data
    })
}

async function checkRisk() {
  await api.get('/casino/gaming?gameId=' + game.value.id)
    .then(res => {
      if (res.data != '0') {
        window.notify('Ocorreu um erro ao realizar sua aposta.', 'error')
      }
    })

  setTimeout(() => checkRisk(), 3000)
}

function fullscreen() {
  const element = desktopCanvas.value!.querySelector('iframe')!
  if (element.requestFullscreen) element.requestFullscreen();
  // @ts-ignore
  else if (element.mozRequestFullScreen) element.mozRequestFullScreen(); // Para Firefox
  // @ts-ignore
  else if (element.webkitRequestFullscreen) element.webkitRequestFullscreen(); // Para Chrome, Safari e Opera
  // @ts-ignore
  else if (element.msRequestFullscreen) element.msRequestFullscreen(); // Para IE/Edge
}

const providerName = computed(() => {
  const providers: Record<string, string> = {
    'PG Soft': 'PGSoft',
    'Pragmatic Play': 'Pragmatic Play',
    'pragmatic slot': 'Pragmatic',
  }
  return providers[game.value?.provider_name] ?? upperOnlyFirstLetter(game.value?.provider_name ?? '')
})
</script>

<template>
  <RequiresLogin>

    <div
      v-if="isMobile"
      id="mobile-game-screen"
      class="absolute z-[200] top-0 left-0 right-0 bottom-0 bg-background flex flex-col"
    >
      <HeaderMobile />

      <div ref="mobileCanvas" class="bg-black rounded-t-lg w-full flex-[1_1_auto]">
        <div v-if="isLoading || error" class="h-full w-full flex justify-center items-center">
          <Spinner v-if="isLoading" />
          <div v-else-if="error" class="text-rose-500 text-2xl text-center">
            <ExclamationIcon class="size-8 text-rose-500 mb-4 mx-auto" />
            {{ error }}
          </div>
        </div>

        <iframe
          v-else
          :src="game?.gameURL"
          class="w-full h-full"
          frameborder="0"
        />
      </div>
    </div>

    <div
      v-else
      id="desktop-game-screen"
      class="border border-[#fdffff1a] rounded-lg w-full flex flex-col min-h-[400px] max-h-[800px]"
      :style="{
        '--top': (desktopCanvas?.getBoundingClientRect().top! + 20) + 'px',
        'height': 'calc(100vh - var(--top, 100px))',
      }"
    >
      <div ref="desktopCanvas" class="bg-black rounded-t-lg w-full flex-[1_1_auto] overflow-hidden">
        <div v-if="isLoading || error" class="h-full w-full flex justify-center items-center">
          <Spinner v-if="isLoading" />
          <div v-else-if="error" class="text-rose-500 text-2xl text-center">
            <ExclamationIcon class="size-10 text-rose-500 mb-4 mx-auto" />
            {{ error }}
          </div>
        </div>

        <iframe
          v-else
          :src="game?.gameURL"
          class="h-full w-full"
          frameborder="0"
        />
      </div>

      <div class="flex justify-between items-center py-5 px-6">
        <div>
          <h1 class="text-xl font-medium mb-0.5">{{ titleCase(game?.name ?? '') }}</h1>
          <div class="text-base">{{ providerName }}</div>
        </div>

        <div>
          <Button outlined class="p-1" @click="fullscreen">
            <img :src="fullscreenIcon" class="icon size-6">
          </Button>
        </div>
      </div>
    </div>

    <GameListSection
      v-if="relatedGames.length > 0"
      :name="$t('front.related')"
      :games="relatedGames"
    />

    <ProvidersSection />

  </RequiresLogin>
</template>
