<script setup>
import { useGenerateImageVariant } from '@/@core/composable/useGenerateImageVariant'
import { useAuthStore } from '@/stores/auth'
import authV2LoginIllustrationBorderedDark from '@images/pages/auth-v2-login-illustration-bordered-dark.png'
import authV2LoginIllustrationBorderedLight from '@images/pages/auth-v2-login-illustration-bordered-light.png'
import authV2LoginIllustrationDark from '@images/pages/auth-v2-login-illustration-dark.png'
import authV2LoginIllustrationLight from '@images/pages/auth-v2-login-illustration-light.png'
import authV2LoginMaskDark from '@images/pages/auth-v2-login-mask-dark.png'
import authV2LoginMaskLight from '@images/pages/auth-v2-login-mask-light.png'
import { VNodeRenderer } from '@layouts/components/VNodeRenderer'
import { themeConfig } from '@themeConfig'

definePage({
  meta: {
    layout: 'blank',
    public: true,
  },
})

const authStore = useAuthStore()
const router = useRouter()
const route = useRoute()

const loading = ref(false)
const errorMessage = ref('')
const successMessage = ref('')
const email = ref('')

const authV2LoginMask = useGenerateImageVariant(authV2LoginMaskLight, authV2LoginMaskDark)
const authV2LoginIllustration = useGenerateImageVariant(authV2LoginIllustrationLight, authV2LoginIllustrationDark, authV2LoginIllustrationBorderedLight, authV2LoginIllustrationBorderedDark, true)

onMounted(async () => {
  const { id, hash } = route.params
  
  if (id && hash) {
    loading.value = true
    try {
      await authStore.verifyEmail(id, hash)
      successMessage.value = 'Email verificado exitosamente. Redirigiendo al login...'
      setTimeout(() => router.push('/login'), 2000)
    } catch (error) {
      errorMessage.value = error.data?.error || 'Error al verificar el email'
    } finally {
      loading.value = false
    }
  }
})

const handleResendVerification = async () => {
  loading.value = true
  errorMessage.value = ''
  successMessage.value = ''

  try {
    await authStore.resendVerification(email.value)
    successMessage.value = 'Email de verificación enviado. Por favor revisa tu correo.'
  } catch (error) {
    errorMessage.value = error.data?.error || 'Error al enviar el email'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <RouterLink to="/">
    <div class="app-logo auth-logo">
      <VNodeRenderer :nodes="themeConfig.app.logo" />
      <h1 class="app-logo-title">
        {{ themeConfig.app.title }}
      </h1>
    </div>
  </RouterLink>

  <VRow
    no-gutters
    class="auth-wrapper"
  >
    <VCol
      md="8"
      class="d-none d-md-flex align-center justify-center position-relative"
    >
      <div class="d-flex align-center justify-center pa-10">
        <img
          :src="authV2LoginIllustration"
          class="auth-illustration w-100"
          alt="auth-illustration"
        >
      </div>
      <VImg
        :src="authV2LoginMask"
        class="d-none d-md-flex auth-footer-mask"
        alt="auth-mask"
      />
    </VCol>

    <VCol
      cols="12"
      md="4"
      class="auth-card-v2 d-flex align-center justify-center"
      style="background-color: rgb(var(--v-theme-surface));"
    >
      <VCard
        flat
        :max-width="500"
        class="mt-12 mt-sm-0 pa-5 pa-lg-7"
      >
        <VCardText>
          <h4 class="text-h4 mb-1">
            Verificar Email ✉️
          </h4>
          <p class="mb-0">
            Verifica tu dirección de correo electrónico
          </p>
        </VCardText>

        <VCardText>
          <VAlert
            v-if="errorMessage"
            type="error"
            class="mb-4"
          >
            {{ errorMessage }}
          </VAlert>
          <VAlert
            v-if="successMessage"
            type="success"
            class="mb-4"
          >
            {{ successMessage }}
          </VAlert>
          <VAlert
            v-if="loading && !errorMessage && !successMessage"
            type="info"
            class="mb-4"
          >
            Verificando tu email...
          </VAlert>

          <VForm
            v-if="!route.params.id"
            @submit.prevent="handleResendVerification"
          >
            <VRow>
              <VCol cols="12">
                <p class="mb-4">
                  ¿No recibiste el email de verificación? Ingresa tu correo para reenviarlo.
                </p>
                <VTextField
                  v-model="email"
                  label="Email"
                  type="email"
                  placeholder="juan@email.com"
                  :disabled="loading"
                />
              </VCol>

              <VCol cols="12">
                <VBtn
                  block
                  type="submit"
                  :loading="loading"
                >
                  Reenviar Email de Verificación
                </VBtn>
              </VCol>

              <VCol
                cols="12"
                class="text-center"
              >
                <RouterLink
                  class="text-primary d-inline-block"
                  to="/login"
                >
                  <div class="d-flex align-center">
                    <VIcon
                      icon="ri-arrow-left-s-line"
                      class="flip-in-rtl"
                    />
                    <span>Volver al inicio de sesión</span>
                  </div>
                </RouterLink>
              </VCol>
            </VRow>
          </VForm>

          <div
            v-else
            class="text-center"
          >
            <RouterLink to="/login">
              <VBtn>
                Ir al Login
              </VBtn>
            </RouterLink>
          </div>
        </VCardText>
      </VCard>
    </VCol>
  </VRow>
</template>

<style lang="scss">
@use "@core-scss/template/pages/page-auth";
</style>
