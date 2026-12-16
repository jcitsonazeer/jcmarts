document.querySelectorAll('[data-gallery-preview]').forEach(input => {
    const preview = document.getElementById(input.dataset.galleryPreview);
    let previewUrl;

    input.addEventListener('change', () => {
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
            previewUrl = undefined;
        }

        const file = input.files[0];
        preview.hidden = !file;
        if (file) {
            previewUrl = URL.createObjectURL(file);
            preview.src = previewUrl;
        } else {
            preview.removeAttribute('src');
        }
    });
});

