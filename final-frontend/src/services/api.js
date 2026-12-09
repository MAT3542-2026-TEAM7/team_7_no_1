// Lớp gọi API dùng chung.
// C sở hữu tệp này (xem docs/QUY_UOC.md); bản dưới đây do B tạo tạm để màn
// phòng học chạy được trong lúc chờ bản chính thức. Khi C merge, giữ nguyên
// chữ ký api.get / api.post / api.delete / api.assetUrl để các màn không phải sửa.

const BASE_URL = (import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000').replace(/\/+$/, '')

export class ApiError extends Error {
  constructor(message, status = 0, errors = {}) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.errors = errors
  }
}

function buildUrl(endpoint, params) {
  const url = new URL(`${BASE_URL}/app/controller/${endpoint}`)
  if (params) {
    for (const [key, value] of Object.entries(params)) {
      if (value !== '' && value !== null && value !== undefined) {
        url.searchParams.set(key, String(value))
      }
    }
  }
  return url
}

async function request(method, endpoint, { params, body } = {}) {
  const options = {
    method,
    credentials: 'include',
    headers: { Accept: 'application/json' },
  }

  if (body instanceof FormData) {
    options.body = body
  } else if (body !== undefined) {
    options.headers['Content-Type'] = 'application/json'
    options.body = JSON.stringify(body)
  }

  let response
  try {
    response = await fetch(buildUrl(endpoint, params), options)
  } catch {
    throw new ApiError('Không kết nối được máy chủ API.', 0)
  }

  let payload = null
  try {
    payload = await response.json()
  } catch {
    payload = null
  }

  if (!response.ok || !payload?.success) {
    throw new ApiError(
      payload?.message || 'Có lỗi xảy ra, vui lòng thử lại.',
      response.status,
      payload?.errors || {},
    )
  }
  return payload.data
}

export const api = {
  get: (endpoint, params) => request('GET', endpoint, { params }),
  post: (endpoint, body, params) => request('POST', endpoint, { body, params }),
  delete: (endpoint, params) => request('DELETE', endpoint, { params }),

  /** Ảnh lưu trong final-api/web/<folder>; DB chỉ lưu tên tệp. */
  assetUrl(folder, fileName) {
    if (!fileName) return ''
    return `${BASE_URL}/web/${folder}/${encodeURIComponent(fileName)}`
  },
}

export default api
