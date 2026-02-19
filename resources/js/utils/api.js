import { ofetch } from 'ofetch'

const API_URL = import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api'

export const $api = ofetch.create({
  baseURL: API_URL,
  
  onRequest({ options }) {
    const token = localStorage.getItem('token')
    if (token) {
      options.headers = {
        ...options.headers,
        Authorization: `Bearer ${token}`,
      }
    }
  },

  onResponseError({ response }) {
    if (response.status === 401) {
      localStorage.removeItem('token')
      window.location.href = '/login'
    }
  },
})
