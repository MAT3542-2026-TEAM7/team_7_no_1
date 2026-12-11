<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import api, { ApiError } from '@/services/api.js'

const router = useRouter()
const keyword = ref('')
const appliedKeyword = ref('')
const perPage = ref(10)
const page = ref(1)
const items = ref([])
const pagination = ref({ total: 0, total_pages: 1 })
const loading = ref(false)
const message = ref('')

const foundLabel = computed(() => `Số loại thiết bị tìm thấy: ${pagination.value.total}`)

async function load() {
  loading.value = true
  message.value = ''
  try {
    const data = await api.get('device_types.php', {
      q: appliedKeyword.value,
      page: page.value,
      per_page: perPage.value,
    })
    items.value = data.items
    pagination.value = data.pagination
  } catch (error) {
    message.value = error instanceof ApiError ? error.message : 'Có lỗi xảy ra, vui lòng thử lại.'
  } finally {
    loading.value = false
  }
}

function search() {
  appliedKeyword.value = keyword.value
  page.value = 1
  load()
}

function changePerPage() {
  page.value = 1
  load()
}

async function remove(item) {
  if (!window.confirm(`Bạn có chắc chắn muốn xóa loại thiết bị ${item.name}?`)) return
  message.value = ''
  try {
    await api.delete('device_types.php', { id: item.id })
    await load()
  } catch (error) {
    message.value = error instanceof ApiError ? error.message : 'Có lỗi xảy ra, vui lòng thử lại.'
  }
}

onMounted(load)
</script>

<template>
  <main class="device-types">
    <section class="blk">
      <h1>LOẠI THIẾT BỊ &gt; TÌM KIẾM</h1>
      <button class="btn" type="button" @click="router.push('/admin/device-types/new')">Đăng ký loại thiết bị</button>
    </section>

    <form class="filters blk" @submit.prevent="search">
      <label class="fr">
        Từ khóa
        <input class="ctl" v-model="keyword" placeholder="Mã hoặc tên loại thiết bị" />
      </label>
      <button class="btn" type="submit">Tìm kiếm</button>
      <label class="fr">
        Hiển thị
        <select class="ctl" v-model.number="perPage" @change="changePerPage">
          <option :value="10">10 dòng</option>
          <option :value="20">20 dòng</option>
        </select>
      </label>
    </form>

    <p class="found">{{ foundLabel }}</p>
    <p v-if="message" class="field-error" role="alert">{{ message }}</p>
    <p v-if="loading">Đang tải...</p>
    <table v-else class="lst">
      <thead><tr><th>STT</th><th>Mã loại</th><th>Tên loại</th><th>Giờ mượn tối đa</th><th>Số thiết bị</th><th>Thao tác</th></tr></thead>
      <tbody>
        <tr v-for="(item, index) in items" :key="item.id">
          <td>{{ (pagination.page - 1) * pagination.per_page + index + 1 }}</td>
          <td>{{ item.code }}</td><td>{{ item.name }}</td><td>{{ item.max_hours }}</td><td>{{ item.device_count }}</td>
          <td class="btns"><button class="btn" type="button" @click="remove(item)">Xóa</button><button class="btn" type="button" disabled title="Chức năng sửa có ở mốc T4">Sửa</button></td>
        </tr>
        <tr v-if="items.length === 0"><td colspan="6">Không có loại thiết bị phù hợp.</td></tr>
      </tbody>
    </table>

    <nav v-if="pagination.total_pages > 1" aria-label="Phân trang">
      <button class="btn" type="button" :disabled="page <= 1" @click="page--; load()">Trước</button>
      <span>Trang {{ pagination.page }} / {{ pagination.total_pages }}</span>
      <button class="btn" type="button" :disabled="page >= pagination.total_pages" @click="page++; load()">Sau</button>
    </nav>
  </main>
</template>

<style scoped>
.device-types { max-width: 1100px; margin: 2rem auto; padding: 0 1rem; } .blk, .filters, nav, .btns { display: flex; gap: 1rem; align-items: end; flex-wrap: wrap; } .blk h1 { margin-right: auto; } .fr { display: grid; gap: .35rem; } .ctl, .btn { padding: .45rem .65rem; } table { width: 100%; border-collapse: collapse; margin-top: 1rem; } th, td { border: 1px solid #ccc; padding: .55rem; text-align: left; } .found { font-weight: 600; } .field-error { color: #b00020; } nav { margin-top: 1rem; align-items: center; }
</style>
