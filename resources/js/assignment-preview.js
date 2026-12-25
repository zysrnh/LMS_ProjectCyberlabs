export default function assignmentPreview(labels) {
    return {
        labels,
        fileName: '',
        fileSize: '',
        kind: '',
        previewUrl: '',
        error: '',
        submitting: false,
        selectFile(event) {
            this.releasePreview();
            this.error = '';
            const file = event.target.files?.[0];
            if (!file) return;
            if (!/\.(pdf|doc|docx|jpe?g|png)$/i.test(file.name)) {
                this.error = this.labels.invalid;
                event.target.value = '';
                return;
            }
            if (file.size > 10 * 1024 * 1024) {
                this.error = this.labels.tooLarge;
                event.target.value = '';
                return;
            }
            this.fileName = file.name;
            this.fileSize = `${(file.size / 1024 / 1024).toFixed(2)} MB`;
            this.kind = /\.(jpe?g|png)$/i.test(file.name) ? 'image'
                : /\.pdf$/i.test(file.name) ? 'pdf' : 'document';
            this.previewUrl = URL.createObjectURL(file);
        },
        clearFile() {
            this.$refs.submission.value = '';
            this.releasePreview();
            this.error = '';
        },
        releasePreview() {
            if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
            this.fileName = '';
            this.fileSize = '';
            this.kind = '';
            this.previewUrl = '';
        },
        submit(event) {
            if (!this.fileName || this.error) {
                event.preventDefault();
                return;
            }
            this.submitting = true;
        },
        destroy() {
            this.releasePreview();
        },
    };
}
