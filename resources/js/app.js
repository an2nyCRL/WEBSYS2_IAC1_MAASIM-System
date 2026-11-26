import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.data('filePicker', () => ({
    fileName: '',
    fileSize: '',
    dragging: false,
    update(files) {
        const file = files?.[0];
        this.fileName = file?.name || '';
        this.fileSize = file ? `${(file.size / 1024 / 1024).toFixed(2)} MiB` : '';
    },
    drop(event) {
        this.dragging = false;
        const file = event.dataTransfer.files[0];
        if (!file) return;
        const transfer = new DataTransfer();
        transfer.items.add(file);
        this.$refs.fileInput.files = transfer.files;
        this.update(transfer.files);
    },
}));

Alpine.start();

document.addEventListener('submit', (event) => {
    const message = event.target.dataset.confirm;
    if (message && !window.confirm(message)) event.preventDefault();
});
