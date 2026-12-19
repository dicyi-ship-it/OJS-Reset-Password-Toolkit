document.addEventListener('alpine:init', () => Alpine.data('reviewerAcknowledgment', () => ({
    previewUrl: '',
    sendUrl: '',
    preview: null,
    note: '',
    previewedNote: '',
    confirmed: false,
    loading: false,
    sending: false,
    sent: false,
    attempted: false,
    error: '',
    message: '',
    searchStatus: '',
    searchRequest: null,

    async filterReviews() {
        this.searchRequest?.abort()
        const controller = new AbortController()
        this.searchRequest = controller
        const form = this.$refs.reviewSearch
        const url = new URL(form.action)
        url.search = new URLSearchParams(new FormData(form)).toString()
        this.searchStatus = 'Mencari review…'

        try {
            const response = await fetch(url, { signal: controller.signal })
            if (!response.ok || response.redirected) throw new Error()
            const html = await response.text()
            if (controller.signal.aborted) return

            const result = new DOMParser().parseFromString(html, 'text/html')
            const results = result.querySelector('[x-ref="reviewResults"]')
            const count = result.querySelector('[x-ref="reviewCount"]')
            if (!results || !count) throw new Error()

            this.$refs.reviewResults.replaceChildren(...results.childNodes)
            this.$refs.reviewCount.textContent = count.textContent
            history.replaceState(history.state, '', url)
            this.searchStatus = 'Pencarian selesai. ' + count.textContent + '.'
        } catch (error) {
            if (error.name !== 'AbortError') this.searchStatus = 'Pencarian gagal. Periksa koneksi atau muat ulang halaman.'
        }
    },

    async request(url, payload) {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify(payload),
        });

        if (response.status === 419) throw new Error('Sesi berakhir. Muat ulang halaman dan masuk kembali.')
        if (response.status === 429) throw new Error('Terlalu banyak permintaan. Tunggu sebelum mencoba lagi.')
        if (response.redirected || response.status === 401) throw new Error('Sesi berakhir. Masuk kembali.')
        const data = await response.json()
        if (!response.ok) throw new Error(data.message || 'Permintaan tidak dapat diproses.')
        return data
    },

    openReviewerPreview(button) {
        this.previewUrl = button.dataset.previewUrl
        this.sendUrl = button.dataset.sendUrl
        this.preview = null
        this.note = this.previewedNote = this.error = this.message = ''
        this.sent = this.confirmed = this.attempted = false
        this.$refs.previewDialog.showModal()
        this.load()
    },

    async load() {
        if (this.loading || this.sending) return
        this.loading = true
        this.error = ''
        this.confirmed = false
        const note = this.note
        try {
            this.preview = await this.request(this.previewUrl, { custom_note: note })
            this.previewedNote = note
        } catch (error) {
            this.preview = null
            this.error = error instanceof SyntaxError || error instanceof TypeError ? 'Preview belum dapat dimuat.' : error.message
        } finally {
            this.loading = false
        }
    },

    get canSend() {
        return this.preview && !this.preview.blocked && this.preview.valid_email && this.preview.smtp_ready
            && (!this.preview.ack_date || this.confirmed) && this.note === this.previewedNote
            && !this.loading && !this.sending && !this.attempted
    },

    async send() {
        if (!this.canSend) return
        this.sending = this.attempted = true
        this.error = ''
        try {
            const result = await this.request(this.sendUrl, {
                custom_note: this.note,
                resend_confirm: this.confirmed,
                revision: this.preview.revision,
                ack_date: this.preview.ack_date,
            })
            this.sent = true
            this.message = result.message
        } catch (error) {
            this.error = error instanceof SyntaxError || error instanceof TypeError
                ? 'Hasil pengiriman belum terkonfirmasi. Tutup dialog dan periksa riwayat.'
                : error.message
        } finally {
            this.sending = false
            this.$refs.previewDialog.scrollTop = 0
        }
    },

    close() {
        if (this.loading || this.sending) return
        this.$refs.previewDialog.close()
        this.preview = null
        if (this.attempted) location.reload()
    },
})))
