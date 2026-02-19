<script setup>
import { onMounted, ref, watch } from 'vue'
import L from 'leaflet'
import 'leaflet/dist/leaflet.css'

const props = defineProps({
  latitude: { type: Number, default: 0 },
  longitude: { type: Number, default: 0 },
  editable: { type: Boolean, default: false },
})

const emit = defineEmits(['update:coordinates', 'update:address'])

const mapContainer = ref(null)
let map = null
let marker = null

const getAddress = async (lat, lng) => {
  try {
    const response = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&addressdetails=1`)
    const data = await response.json()
    return data.display_name || ''
  } catch (error) {
    console.error('Error getting address:', error)
    return ''
  }
}

onMounted(() => {
  map = L.map(mapContainer.value).setView([props.latitude || 0, props.longitude || 0], props.latitude ? 6 : 2)

  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap contributors'
  }).addTo(map)

  if (props.latitude && props.longitude) {
    marker = L.marker([props.latitude, props.longitude]).addTo(map)
  }

  if (props.editable) {
    map.on('click', async (e) => {
      const { lat, lng } = e.latlng
      
      if (marker) {
        marker.setLatLng([lat, lng])
      } else {
        marker = L.marker([lat, lng]).addTo(map)
      }
      
      emit('update:coordinates', { latitude: lat, longitude: lng })
      
      const address = await getAddress(lat, lng)
      if (address) {
        emit('update:address', address)
      }
    })
  }
})

watch(() => [props.latitude, props.longitude], ([lat, lng]) => {
  if (map && lat && lng && marker) {
    marker.setLatLng([lat, lng])
  }
})
</script>

<template>
  <div ref="mapContainer" style="height: 400px; width: 100%;" />
</template>
