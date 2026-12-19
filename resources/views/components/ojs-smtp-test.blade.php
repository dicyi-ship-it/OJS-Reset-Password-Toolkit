@props(['sample' => null])

<div id="uji-smtp" x-data
    @if (! session('smtp_status') && (request()->boolean('smtp') || $errors->hasAny(['smtp', 'smtp_email', 'smtp_subject', 'smtp_message'])))
        x-init="$nextTick(() => $refs.smtpDialog.showModal())"
    @endif
>
    <button class="button secondary" type="button" aria-haspopup="dialog" aria-controls="smtp-dialog" @click="$refs.smtpDialog.showModal()">
        <x-ojs-icon name="mail" /> Uji SMTP
    </button>

    <dialog id="smtp-dialog" class="smtp-dialog" x-ref="smtpDialog" aria-labelledby="smtp-dialog-title">
        <header class="smtp-dialog-header">
            <div class="panel-title">
                <span class="section-icon blue"><x-ojs-icon name="mail" /></span>
                <div>
                    <h2 id="smtp-dialog-title">Uji SMTP</h2>
                    <p>{{ config('mail.from.address') }}</p>
                </div>
            </div>
            <button class="button secondary" type="button" @click="$refs.smtpDialog.close()">Tutup</button>
        </header>
        <form class="smtp-dialog-form" method="post" action="{{ route('admin.ojs-reviewers.test-smtp') }}">
            @csrf
            <div class="smtp-dialog-body">
                @error('smtp')
                    <p class="feedback feedback-error" role="alert">{{ $message }}</p>
                @enderror
                <p class="smtp-dialog-source">{{ $sample['source'] ?? 'Belum ada contoh email reviewer. Isi subjek dan pesan uji sendiri.' }}</p>
                <div class="field">
                    <label for="smtp-email">Alamat email tujuan</label>
                    <input id="smtp-email" name="smtp_email" type="email" maxlength="254" value="{{ old('smtp_email') }}" autofocus required>
                    @error('smtp_email')
                        <p class="feedback feedback-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <div class="field">
                    <label for="smtp-subject">Subjek email</label>
                    <input id="smtp-subject" name="smtp_subject" maxlength="180" value="{{ old('smtp_subject', $sample['subject'] ?? 'Uji SMTP OJS Toolkit') }}" required>
                    @error('smtp_subject')
                        <p class="feedback feedback-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <div class="field">
                    <label for="smtp-message">Isi pesan uji</label>
                    <textarea id="smtp-message" name="smtp_message" rows="12" maxlength="4000" required>{{ old('smtp_message', $sample['body'] ?? '') }}</textarea>
                    @error('smtp_message')
                        <p class="feedback feedback-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            </div>
            <footer class="smtp-dialog-footer">
                <button class="button primary" type="submit">Kirim email uji</button>
            </footer>
        </form>
    </dialog>
</div>
