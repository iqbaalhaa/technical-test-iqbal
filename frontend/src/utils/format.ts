const dateTime = new Intl.DateTimeFormat('id-ID', {
  day: '2-digit',
  month: 'short',
  year: 'numeric',
  hour: '2-digit',
  minute: '2-digit',
})

const dateOnly = new Intl.DateTimeFormat('id-ID', {
  day: '2-digit',
  month: 'short',
  year: 'numeric',
})

export function formatDateTime(value: string | null | undefined): string {
  return value ? dateTime.format(new Date(value)) : '-'
}

export function formatDate(value: string | null | undefined): string {
  return value ? dateOnly.format(new Date(value)) : '-'
}

export function formatNumber(value: number): string {
  return value.toLocaleString('id-ID')
}

/**
 * Menyimpan berkas yang diterima sebagai blob.
 *
 * Dokumen berada pada disk privat, sehingga tidak dapat dibuka lewat tautan
 * biasa; berkasnya diambil melalui lapisan HTTP yang menyertakan token, lalu
 * disimpan dari sisi peramban.
 */
export function saveBlob(blob: Blob, fileName: string): void {
  const url = URL.createObjectURL(blob)
  const anchor = document.createElement('a')

  anchor.href = url
  anchor.download = fileName
  document.body.appendChild(anchor)
  anchor.click()
  anchor.remove()

  URL.revokeObjectURL(url)
}
