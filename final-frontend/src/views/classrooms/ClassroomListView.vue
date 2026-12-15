<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import AppHeader from '@/components/AppHeader.vue'
import api, { ApiError } from '@/services/api.js'

const router = useRouter()

const building = ref('')
const keyword = ref('')
const page = ref(1)
const perPage = ref(10)
const items = ref([])
const pagination = reactive({ total: 0, total_pages: 1 })
const loading = ref(false)
const message = ref('')

const pageNumbers = computed(() => {
  const total = Math.max(1, pagination.total_pages)
  const windowSize = 7
  const start = Math.max(1, Math.min(page.value - Math.floor(windowSize / 2), total - windowSize + 1))
  const end = Math.min(total, start + windowSize - 1)
  return Array.from({ length: end - start + 1 }, (_, index) => start + index)
})

function stt(index) {
  return (page.value - 1) * perPage.value + index + 1
}

function redirectToLogin() {
  if (router.resolve('/login').matched.length > 0) {
    router.push('/login')
  }
}

function handleError(error) {
  if (error instanceof ApiError && (error.status === 401 || error.status === 403)) {
    redirectToLogin()
    return true
  }
  return false
}

async function load() {
  loading.value = true
  message.value = ''
  try {
    const data = await api.get('classrooms.php', {
      building: building.value,
      q: keyword.value,
      page: page.value,
      per_page: perPage.value,
    })
    items.value = data.items
    Object.assign(pagination, data.pagination)
  } catch (error) {
    if (!handleError(error)) {
      message.value = error.message
      items.value = []
    }
  } finally {
    loading.value = false
  }
}

function search() {
  page.value = 1
  load()
}

function changePerPage() {
  page.value = 1
  load()
}

function goPage(target) {
  if (target < 1 || target > pagination.total_pages || target === page.value) return
  page.value = target
  load()
}

async function remove(item) {
  if (!window.confirm(`Bạn có chắc chắn muốn xóa phòng học ${item.name}?`)) return
  message.value = ''
  try {
    await api.delete('classrooms.php', { id: item.id })
    if (items.value.length === 1 && page.value > 1) {
      page.value -= 1
    }
    await load()
  } catch (error) {
    if (!handleError(error)) {
      message.value = error.message
    }
  }
}

function edit(item) {
  router.push({ name: 'classroom-edit', params: { id: item.id } })
}

onMounted(load)
</script>

<template>
  <div class="page">
    <div class="topbar">
      <h1>Phòng học</h1>
      <div style="display: flex; align-items: center; gap: 16px">
        <router-link class="btn" :to="{ name: 'classroom-create' }">Thêm mới</router-link>
        <AppHeader />
      </div>
    </div>

    <div class="blk">
      <h3>PHÒNG HỌC &gt; TÌM KIẾM</h3>

      <div class="fr">
        <label for="building">Tòa nhà</label>
        <div class="ctl">
          <select id="building" v-model="building">
            <option value="">-- Chọn --</option>
            <option value="A5">A5</option>
            <option value="T3">T3</option>
            <option value="T4">T4</option>
            <option value="T5">T5</option>
          </select>
        </div>
      </div>

      <div class="fr">
        <label for="keyword">Từ khóa</label>
        <div class="ctl">
          <input id="keyword" v-model="keyword" type="text" @keyup.enter="search">
        </div>
      </div>

      <div class="btns">
        <button type="button" class="btn pri" :disabled="loading" @click="search">Tìm kiếm</button>
      </div>

      <div v-if="message" class="alert error">{{ message }}</div>

      <p class="count">Số phòng học tìm thấy: {{ pagination.total }}</p>

      <table class="lst">
        <thead>
          <tr>
            <th>STT</th>
            <th>Tên phòng học</th>
            <th>Tòa nhà</th>
            <th>Mô tả chi tiết</th>
            <th>Thao tác</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="loading">
            <td colspan="5" class="center">Đang tải…</td>
          </tr>
          <tr v-else-if="items.length === 0">
            <td colspan="5" class="center">Không có phòng học phù hợp.</td>
          </tr>
          <template v-else>
            <tr v-for="(item, index) in items" :key="item.id">
              <td class="center">{{ stt(index) }}</td>
              <td>{{ item.name }}</td>
              <td>{{ item.building }}</td>
              <td>{{ item.description }}</td>
              <td class="act">
                <button type="button" class="btn" @click="remove(item)">Xóa</button>
                <button type="button" class="btn" @click="edit(item)">Sửa</button>
              </td>
            </tr>
          </template>
        </tbody>
      </table>

      <div v-if="pagination.total > 0" class="pg">
        <label>
          Tổng {{ pagination.total }} bản ghi · Trang {{ page }}/{{ pagination.total_pages }}
          <select v-model.number="perPage" @change="changePerPage">
            <option :value="10">10 dòng / trang</option>
            <option :value="20">20 dòng / trang</option>
          </select>
        </label>
        <div class="pn">
          <button type="button" :disabled="page <= 1" @click="goPage(page - 1)">‹</button>
          <button
            v-for="number in pageNumbers"
            :key="number"
            type="button"
            :class="{ on: number === page }"
            @click="goPage(number)"
          >
            {{ number }}
          </button>
          <button type="button" :disabled="page >= pagination.total_pages" @click="goPage(page + 1)">›</button>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
/* Style chung lấy từ src/assets/main.css; ở đây chỉ bố cục riêng của màn này. */
.page {
  max-width: 1180px;
  margin: 0 auto;
  padding: 18px 24px 40px;
}
.topbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 18px;
  padding: 12px 20px;
  background: #fff;
  border: 1px solid var(--line);
  border-radius: 8px;
  box-shadow: 0 1px 4px rgba(43, 138, 219, 0.12);
}
.topbar h1 {
  margin: 0;
  font-size: 17px;
  color: var(--sky-d);
}
table.lst td.center {
  text-align: center;
}
.pg {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 8px;
  margin-top: 10px;
  font-size: 13px;
}
.pg select {
  width: auto;
}
.pg .pn {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
}
.pg .pn button {
  min-width: 30px;
  height: 28px;
  font-size: 13px;
  color: var(--sky-d);
  background: #fff;
  border: 1px solid var(--line);
  border-radius: 3px;
  cursor: pointer;
}
.pg .pn button:hover:not(:disabled) {
  background: var(--sky-l);
}
.pg .pn button.on {
  color: #fff;
  background: var(--sky);
  border-color: var(--sky);
}
.pg .pn button:disabled {
  color: #9db6c9;
  cursor: default;
}
</style>
