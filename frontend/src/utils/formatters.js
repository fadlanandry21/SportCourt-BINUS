export const STATUS_META = {
  pending: { label: 'Menunggu Persetujuan', tone: 'pending' },
  confirmed: { label: 'Disetujui', tone: 'confirmed' },
  rejected: { label: 'Ditolak', tone: 'danger' },
  cancelled: { label: 'Dibatalkan', tone: 'muted' },
  expired: { label: 'Kedaluwarsa', tone: 'muted' },
  completed: { label: 'Booking Finished', tone: 'available' },
  no_show: { label: 'Tidak Hadir', tone: 'danger' },
  available: { label: 'Tersedia', tone: 'available' },
  booked: { label: 'Terpesan', tone: 'confirmed' },
  blocked: { label: 'Ditutup', tone: 'danger' },
}

export const DAY_NAMES = [
  'Minggu',
  'Senin',
  'Selasa',
  'Rabu',
  'Kamis',
  'Jumat',
  'Sabtu',
]

export function getStatusLabel(status) {
  return STATUS_META[status]?.label || status || '-'
}

export function getStatusTone(status) {
  return STATUS_META[status]?.tone || 'muted'
}

export function formatDate(value) {
  if (!value) return '-'
  const str = String(value).slice(0, 10)
  const parts = str.split('-')
  if (parts.length !== 3) return value
  const d = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]))
  return new Intl.DateTimeFormat('id-ID', {
    weekday: 'short',
    day: 'numeric',
    month: 'short',
    year: 'numeric',
  }).format(d)
}

export function formatDateTime(value) {
  if (!value) return '-'
  const d = new Date(value)
  if (Number.isNaN(d.getTime())) return value
  return new Intl.DateTimeFormat('id-ID', {
    timeZone: 'Asia/Jakarta',
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    hour12: false,
  }).format(d) + ' WIB'
}

export function formatTimeRange(start, end) {
  if (!start || !end) return '-'
  return `${String(start).slice(0, 5)} – ${String(end).slice(0, 5)} WIB`
}

export function todayIsoDate() {
  const now = new Date()
  const y = now.getFullYear()
  const m = String(now.getMonth() + 1).padStart(2, '0')
  const d = String(now.getDate()).padStart(2, '0')
  return `${y}-${m}-${d}`
}

export function extractErrorMessage(err, fallback = 'Terjadi kesalahan saat memproses permintaan.') {
  if (err?.response?.data?.message) {
    return err.response.data.message
  }
  if (err?.response?.data?.errors) {
    const firstKey = Object.keys(err.response.data.errors)[0]
    if (firstKey && Array.isArray(err.response.data.errors[firstKey])) {
      return err.response.data.errors[firstKey][0]
    }
  }
  return err?.message || fallback
}
