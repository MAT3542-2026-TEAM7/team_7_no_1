<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/services/api.js'

const props = defineProps({
  // Có thể truyền sẵn tài khoản từ màn cha; nếu không, header tự gọi API phiên hiện tại.
  user: { type: Object, default: null },
  role: { type: String, default: '' },
})

const router = useRouter()
const account = ref(props.user)
const open = ref(false)
const root = ref(null)

const isAdmin = computed(() => {
  const role = account.value?.role || props.role
  if (role) return role === 'admin'
  return Boolean(account.value?.admin || account.value?.login_id)
})

const displayName = computed(() => {
  const item = account.value
  return item?.name || item?.login_id || item?.email || 'Người dùng'
})

const loginTime = computed(() => {
  const item = account.value
  const value = item?.login_time || item?.last_login || item?.login_at || ''
  if (!value) return '—'
  const date = new Date(String(value).replace(' ', 'T'))
  if (Number.isNaN(date.getTime())) return String(value)
  const pad = (number) => String(number).padStart(2, '0')
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())} `
    + `${pad(date.getHours())}:${pad(date.getMinutes())}`
})

const avatarUrl = computed(() => api.assetUrl('avatar', account.value?.avatar))

function normalizeSession(payload) {
  if (!payload) return null
  const item = payload.admin || payload.user || payload.account || payload
  return {
    ...item,
    role: payload.role || (payload.admin ? 'admin' : item.role || ''),
    login_time: payload.login_time || item.login_time || item.last_login || '',
  }
}

function closeOnOutsideClick(event) {
  if (root.value && !root.value.contains(event.target)) {
    open.value = false
  }
}

function closeOnEscape(event) {
  if (event.key === 'Escape') open.value = false
}

function goProfile() {
  open.value = false
  router.push('/user/profile')
}

async function logout() {
  open.value = false
  try {
    await api.post('session.php', { action: 'logout' })
  } catch {
    // API phiên của A có thể dùng method khác; dù lỗi vẫn đưa người dùng về trang đăng nhập.
  }
  if (router.resolve('/login').matched.length > 0) {
    router.push('/login')
  } else {
    router.push('/')
  }
}

onMounted(async () => {
  document.addEventListener('click', closeOnOutsideClick)
  document.addEventListener('keydown', closeOnEscape)
  if (!account.value) {
    try {
      account.value = normalizeSession(await api.get('session.php'))
    } catch {
      account.value = null
    }
  }
})

onBeforeUnmount(() => {
  document.removeEventListener('click', closeOnOutsideClick)
  document.removeEventListener('keydown', closeOnEscape)
})
</script>

<template>
  <div ref="root" class="user">
    <div class="acc" :class="{ open }">
      <span class="av">
        <img v-if="avatarUrl" :src="avatarUrl" :alt="displayName">
        <svg v-else viewBox="0 0 40 40" aria-hidden="true">
          <rect width="40" height="40" fill="#C9CED6" />
          <circle cx="20" cy="15.5" r="7.5" fill="#fff" fill-opacity=".85" />
          <path d="M5 40c1.2-9 7.6-13.5 15-13.5S33.8 31 35 40z" fill="#fff" fill-opacity=".85" />
        </svg>
      </span>
      <button type="button" class="nm" :aria-expanded="open" @click.stop="open = !open">
        {{ displayName }}
      </button>
      <div v-if="open" class="dd">
        <div class="dd-t">Đăng nhập lúc: {{ loginTime }}</div>
        <a v-if="!isAdmin && router.resolve('/user/profile').matched.length" @click="goProfile">My Profile</a>
        <a @click="logout">Logout</a>
      </div>
    </div>
  </div>
</template>
