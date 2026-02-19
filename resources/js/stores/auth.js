import { defineStore } from 'pinia'
import { $api } from '@/utils/api'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null,
    token: localStorage.getItem('token') || null,
  }),

  getters: {
    isAuthenticated: state => !!state.token,
    currentUser: state => state.user,
  },

  actions: {
    async register(data) {
      return await $api('/auth/register', {
        method: 'POST',
        body: data,
      })
    },

    async login(credentials) {
      const response = await $api('/auth/login', {
        method: 'POST',
        body: credentials,
      })

      this.token = response.access_token
      this.user = response.user
      localStorage.setItem('token', response.access_token)
      
      return response
    },

    async refreshToken() {
      const response = await $api('/auth/refresh', { method: 'POST' })
      this.token = response.access_token
      localStorage.setItem('token', response.access_token)
      return response
    },

    async logout() {
      try {
        await $api('/auth/logout', { method: 'POST' })
      } catch (error) {
        console.error('Logout error:', error)
      } finally {
        this.token = null
        this.user = null
        localStorage.removeItem('token')
      }
    },

    async fetchUser() {
      if (!this.token) return
      try {
        const user = await $api('/auth/me')

        this.user = user
      } catch (error) {
        this.logout()
      }
    },

    async forgotPassword(email) {
      return await $api('/auth/forgot-password', {
        method: 'POST',
        body: { email },
      })
    },

    async resetPassword(data) {
      return await $api('/auth/reset-password', {
        method: 'POST',
        body: data,
      })
    },

    async verifyEmail(id, hash) {
      return await $api(`/auth/verify-email/${id}/${hash}`)
    },

    async resendVerification(email) {
      return await $api('/auth/resend-verification', {
        method: 'POST',
        body: { email },
      })
    },
  },
})
